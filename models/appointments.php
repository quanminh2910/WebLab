<?php
// APPOINTMENTS booking, listing, cancelling and admin status changes

require_once __DIR__ . '/availability.php';

// Saves a booking. Throws InvalidArgumentException (400) or DomainException (409, the time was just taken).
function bookAppointment(int $userId, int $serviceId, int $staffId, DateTimeImmutable $day, string $startTime): void
{
    if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $startTime)) { // must be HH:MM, 00:00–23:59
        throw new InvalidArgumentException('Choose an available start time.');
    }

    $db = databaseConnection();
    $db->beginTransaction(); // everything below succeeds together or is undone together
    try {
        // Lock the specialist before the first availability read, across all their services.
        $lock = $db->prepare('SELECT id FROM staff WHERE id = ? FOR UPDATE'); // another booking for this specialist waits here until we commit
        $lock->execute([$staffId]);
        if (!$lock->fetchColumn()) { // the specialist does not exist
            throw new InvalidArgumentException('Choose a specialist who offers this service.');
        }

        $slots = availableSlotEnds($serviceId, $staffId, $day, spaLocalNow()); // recalculate free slots inside the lock
        if (!isset($slots[$startTime])) { // someone booked this time after the customer loaded the page
            throw new DomainException("$startTime is no longer available. Please choose another start time.");
        }
        $insert = $db->prepare(
            'INSERT INTO appointments (user_id, staff_id, service_id, starts_at, ends_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([$userId, $staffId, $serviceId, $day->format('Y-m-d') . ' ' . $startTime . ':00', $slots[$startTime]]); // the end time comes from the slot
        $db->commit(); // save and release the lock
    } catch (Throwable $error) { // any error: undo everything
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error; // pass it on so the controller can choose 400, 409 or 503
    }
}

// show The customer's own appointments: upcoming first (soonest first), then past ones (newest first).
function appointmentsForUser(int $userId, DateTimeImmutable $now): array
{
    $statement = databaseConnection()->prepare(
        "SELECT a.id, a.starts_at, a.ends_at, a.status, s.name AS service_name, st.name AS staff_name,
                (a.status = 'booked' AND a.starts_at > ?) AS upcoming
         FROM appointments a
         JOIN services s ON s.id = a.service_id
         JOIN staff st ON st.id = a.staff_id
         WHERE a.user_id = ?
         ORDER BY upcoming DESC, CASE WHEN upcoming THEN a.starts_at END ASC, a.starts_at DESC, a.id DESC"
    ); // upcoming = 1 or 0 for each row; the view shows Cancel only when it is 1
    $statement->execute([$now->format('Y-m-d H:i:s'), $userId]); 
    return $statement->fetchAll();
} // [["id" => 123, "starts_at" => "2026-12-10 09:30:00", "ends_at" => "2026-12-10 11:00:00", "status" => "booked", "service_name" => "Facial", "staff_name" => "Lan", "upcoming" => true], ...]

const APPOINTMENT_STATUSES = ['booked', 'completed', 'cancelled']; // the only allowed statuses 

// Administrator list. $status is 'all' or one of APPOINTMENT_STATUSES; $date is '' or 'Y-m-d'.
function allAppointments(string $status, string $date): array
{
    $sql = 'SELECT a.id, a.starts_at, a.ends_at, a.status,
                   u.full_name AS customer_name, u.email AS customer_email,
                   s.name AS service_name, st.name AS staff_name
            FROM appointments a
            JOIN users u ON u.id = a.user_id
            JOIN services s ON s.id = a.service_id
            JOIN staff st ON st.id = a.staff_id'; // JOINs turn IDs into names for the list
    $conditions = []; // fixed SQL pieces; the filter values only go in as ? parameters
    $parameters = [];
    if ($status !== 'all') { // filter by one of the allowed statuses
        $conditions[] = 'a.status = ?';
        $parameters[] = $status;
    }
    if ($date !== '') { // filter by a specific day ex 2026-12-10
        $conditions[] = 'DATE(a.starts_at) = ?'; // appointments on that day
        $parameters[] = $date;
    }
    // If both filters are applied, the WHERE clause will have two conditions joined by AND.
    // If neither filter is applied, there will be no WHERE clause and all appointments will be returned.
    if ($conditions !== []) { 
        $sql .= ' WHERE ' . implode(' AND ', $conditions); 
    }
    $statement = databaseConnection()->prepare($sql . ' ORDER BY a.starts_at DESC, a.id DESC'); // newest first
    $statement->execute($parameters);
    return $statement->fetchAll();
}

// Business rule: only booked appointments change status. A visit can be marked
// completed once it has started, and cancelled only before it starts.
function updateAppointmentStatus(int $appointmentId, string $newStatus): bool
{
    // check the visits
    $timeRule = match ($newStatus) { 
        'completed' => 'starts_at <= ?', // has started
        'cancelled' => 'starts_at > ?', // has not started
        default => throw new InvalidArgumentException('Choose a valid appointment status.'),
    };
    // update appointment status if the rules are met
    $statement = databaseConnection()->prepare(
        "UPDATE appointments SET status = ?
         WHERE id = ? AND status = 'booked' AND $timeRule"
    ); 
    $statement->execute([$newStatus, $appointmentId, spaLocalNow()->format('Y-m-d H:i:s')]); // only booked appointments can change status, and the time rule must be met
    return $statement->rowCount() === 1; // 0 rows = a rule was not met (the controller sends 409)
}

// Customer cancels their own booking, only before it starts.
function cancelAppointment(int $userId, int $appointmentId): bool
{
    $statement = databaseConnection()->prepare(
        "UPDATE appointments SET status = 'cancelled'
         WHERE id = ? AND user_id = ? AND status = 'booked' AND starts_at > ?"
    ); // user_id comes from the session, so nobody can cancel another person's booking
    $statement->execute([$appointmentId, $userId, spaLocalNow()->format('Y-m-d H:i:s')]);
    return $statement->rowCount() === 1; // 0 rows = not theirs, not booked, or already started
}
