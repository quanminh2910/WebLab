<?php
// AVAILABILITY validates a booking selection and works out a specialist's free time slots for one day.
// DateTimeImmutable methods like ->add() return a new object and never change the original
require_once __DIR__ . '/database.php';

// The current time in Ho Chi Minh City where the server's time zone is.
function spaLocalNow(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
}

// Validates service_id, staff_id and date from $_GET or $_POST. Returns [serviceId, staffId, day].
function availabilitySelection(array $input, DateTimeImmutable $now): array
{
    //set the range for the service and staff IDs to be positive integers that fit in a MySQL INT UNSIGNED column
    $idOptions = ['options' => ['min_range' => 1, 'max_range' => 4294967295]]; 

    $serviceId = filter_var($input['service_id'] ?? null, FILTER_VALIDATE_INT, $idOptions); 
    $staffId = filter_var($input['staff_id'] ?? null, FILTER_VALIDATE_INT, $idOptions); 
    if (!$serviceId || !$staffId) {
        throw new InvalidArgumentException('Choose a service and a specialist.'); // the controller turns this into 400
    }

    $date = $input['date'] ?? ''; // either empty or a string like "2026-12-10"
    if (!is_string($date) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date)) { // must look like YYYY-MM-DD
        throw new InvalidArgumentException('Choose a valid date.');
    }

    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $now->getTimezone()); // '!' sets the time to 00:00
    if (!$day || $day->format('Y-m-d') !== $date || $date < $now->format('Y-m-d')) { // a real date (not 2026-02-30) and not in the past
        throw new InvalidArgumentException('Choose today or a future date.');
    }
    return [$serviceId, $staffId, $day];
}

// Specialists who offer that one service (staff_services links staff and services)
function specialistsForService(int $serviceId): array
{
    $statement = databaseConnection()->prepare(
        'SELECT st.id, st.name FROM staff st
         JOIN staff_services ss ON ss.staff_id = st.id
         WHERE ss.service_id = ? ORDER BY st.name, st.id'
    );
    $statement->execute([$serviceId]);
    return $statement->fetchAll(); 
} //[["id" => 2, "name" => "Lan"], ["id" => 5, "name" => "Mai"]]

// Only the start times ["09:30", "10:00"] (used by the AJAX endpoint).
function availableStartTimes(int $serviceId, int $staffId, DateTimeImmutable $day, DateTimeImmutable $now): array
{
    return array_keys(availableSlotEnds($serviceId, $staffId, $day, $now));
}

// Each selectable start maps to the end time accounting for the full treatment.
// ['09:30' => '2026-12-10 11:00:00']. bookAppointment() uses this too, so shown and bookable times always match.
function availableSlotEnds(int $serviceId, int $staffId, DateTimeImmutable $day, DateTimeImmutable $now): array
{
    $db = databaseConnection();
    // The treatment length + the specialist's working hours on that weekday.
    $shift = $db->prepare(
        'SELECT s.duration_max_minutes, h.opens_at, h.closes_at
         FROM staff_services ss JOIN services s ON s.id = ss.service_id 
         LEFT JOIN staff_hours h ON h.staff_id = ss.staff_id AND h.weekday_number = ?
         WHERE ss.service_id = ? AND ss.staff_id = ?'
    ); // LEFT JOIN: still returns a row with NULL hours when the specialist does not work that day
    $shift->execute([$day->format('N'), $serviceId, $staffId]); // 'N' = weekday number, 1 (Monday) to 7 (Sunday)
    $hours = $shift->fetch();

    if (!$hours) { // no row = this specialist does not offer this service
        throw new InvalidArgumentException('Choose a specialist who offers this service.');
    }
    if ($hours['opens_at'] === null) { // offers the service but does not work this weekday
        return [];
    }

    // The specialist's working hours on that day, and the treatment duration.
    $date = $day->format('Y-m-d');
    $opens = new DateTimeImmutable($date . ' ' . $hours['opens_at'], $day->getTimezone()); // 2026-12-10 09:00 open time
    $closes = new DateTimeImmutable($date . ' ' . $hours['closes_at'], $day->getTimezone()); // 2026-12-10 18:00 close time
    
    // load the day existing booking
    // does The specialist's booked appointments that overlap their working hours that day.
    $bookings = $db->prepare(
        "SELECT starts_at, ends_at FROM appointments
         WHERE staff_id = ? AND status = 'booked' AND starts_at < ? AND ends_at > ?"
    );
    $bookings->execute([$staffId, $closes->format('Y-m-d H:i:s'), $opens->format('Y-m-d H:i:s')]);
    $busyPeriods = $bookings->fetchAll(); // ['starts_at' => '2026-12-10 09:30:00', 'ends_at' => '2026-12-10 11:00:00']

    // Allow enough time for the longest duration advertised for this treatment.
    $duration = new DateInterval('PT' . $hours['duration_max_minutes'] . 'M'); // PT90M = 90 minutes
    $step = new DateInterval('PT30M'); // a new slot every 30 minutes
    $times = [];
    for ($start = $opens; $start->add($duration) <= $closes; $start = $start->add($step)) { // the whole treatment must end before closing, interval by 30 minutes
        if ($start <= $now) { // skip times that have already passed today
            continue;
        }
        $startsAt = $start->format('Y-m-d H:i:s');
        $endsAt = $start->add($duration)->format('Y-m-d H:i:s');
        // check if this sot is busy
        foreach ($busyPeriods as $busy) {
            // Adjacent appointments may share an end/start time.
            if ($startsAt < $busy['ends_at'] && $endsAt > $busy['starts_at']) { // overlaps a booking
                continue 2; // skip this slot (continue the outer for loop)
            }
        }
        $times[$start->format('H:i')] = $endsAt; // free slot: start time → end time
    }
    return $times;
}
