<?php
// APPOINTMENTS booking, listing, cancelling and admin status changes
// Used by: controllers/service.php and contact.php (book), my_appointments.php (list + cancel),
//          manage_appointments.php (admin list + mark completed / cancel)

require_once __DIR__ . '/availability.php'; // availableSlotEnds(), spaLocalNow() and databaseConnection()

// Saves a booking. Throws InvalidArgumentException (400) or DomainException (409, the time was just taken).
// $userId comes from the session, $serviceId/$staffId/$day were already checked by availabilitySelection(),
// $startTime is the radio button the customer picked, e.g. "11:00"
function bookAppointment(int $userId, int $serviceId, int $staffId, DateTimeImmutable $day, string $startTime): void
{
    if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $startTime)) { // must be HH:MM, 00:00–23:59
        throw new InvalidArgumentException('Choose an available start time.');
    }

    $db = databaseConnection(); // the same PDO connection for the lock, the check and the insert (a transaction only works on one connection)
    $db->beginTransaction(); // everything below succeeds together or is undone together
    try {
        // Lock the specialist before the first availability read, across all their services.
        $lock = $db->prepare('SELECT id FROM staff WHERE id = ? FOR UPDATE'); // another booking for this specialist waits here until we commit
        $lock->execute([$staffId]);
        if (!$lock->fetchColumn()) { // the specialist does not exist
            throw new InvalidArgumentException('Choose a specialist who offers this service.');
        }

        // ['10:00' => '2026-12-16 11:00:00', '12:00' => ...] the same function that showed the times on the page
        $slots = availableSlotEnds($serviceId, $staffId, $day, spaLocalNow()); // recalculate free slots inside the lock
        if (!isset($slots[$startTime])) { // someone booked this time after the customer loaded the page (or the POST was edited by hand)
            throw new DomainException("$startTime is no longer available. Please choose another start time.");
        }
        // status is not listed: the column default 'booked' is used
        $insert = $db->prepare(
            'INSERT INTO appointments (user_id, staff_id, service_id, starts_at, ends_at)
             VALUES (?, ?, ?, ?, ?)'
        ); // ? placeholders: the values are sent separately from the SQL (no SQL injection)
        $insert->execute([$userId, $staffId, $serviceId, $day->format('Y-m-d') . ' ' . $startTime . ':00', $slots[$startTime]]); // "2026-12-16 11:00:00"; the end time comes from the slot
        $db->commit(); // save and release the lock
    } catch (Throwable $error) { // any error: undo everything
        if ($db->inTransaction()) { // only roll back if the transaction is still open
            $db->rollBack(); // nothing is saved and the lock is released
        }
        throw $error; // pass it on so the controller can choose 400, 409 or 503
    }
}

// show The customer's own appointments: upcoming first (soonest first), then past ones (newest first).
function appointmentsForUser(int $userId, DateTimeImmutable $now): array
{
    // JOINs turn service_id and staff_id into names for the table on My Appointments
    $statement = databaseConnection()->prepare(
        "SELECT a.id, a.starts_at, a.ends_at, a.status, s.name AS service_name, st.name AS staff_name,
                (a.status = 'booked' AND a.starts_at > ?) AS upcoming
         FROM appointments a
         JOIN services s ON s.id = a.service_id
         JOIN staff st ON st.id = a.staff_id
         WHERE a.user_id = ?
         ORDER BY upcoming DESC, CASE WHEN upcoming THEN a.starts_at END ASC, a.starts_at DESC, a.id DESC"
    ); // upcoming = 1 or 0 for each row; the view shows Cancel only when it is 1
    // ORDER BY: upcoming rows (1) before past rows (0); upcoming ones soonest first; past ones newest first
    $statement->execute([$now->format('Y-m-d H:i:s'), $userId]); // fills the two ? in order: first the current time, then the user
    return $statement->fetchAll(); // every row, as an array of associative arrays
} // [["id" => 123, "starts_at" => "2026-12-10 09:30:00", "ends_at" => "2026-12-10 11:00:00", "status" => "booked", "service_name" => "Facial", "staff_name" => "Lan", "upcoming" => true], ...]

const APPOINTMENT_STATUSES = ['booked', 'completed', 'cancelled']; // the only allowed statuses (same as the ENUM in the database); manage_appointments.php checks the status filter against this list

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
    $parameters = []; // the values for the ? in the same order as $conditions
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
        $sql .= ' WHERE ' . implode(' AND ', $conditions); // "WHERE a.status = ? AND DATE(a.starts_at) = ?"
    }
    $statement = databaseConnection()->prepare($sql . ' ORDER BY a.starts_at DESC, a.id DESC'); // newest first
    $statement->execute($parameters); // [] when there is no filter, ['booked'] or ['booked', '2026-12-10'] otherwise
    return $statement->fetchAll();
}

// Business rule: only booked appointments change status. A visit can be marked
// completed once it has started, and cancelled only before it starts.
// Returns true if the row changed, false if a rule stopped it.
function updateAppointmentStatus(int $appointmentId, string $newStatus): bool
{
    // check the visits
    // $timeRule is one of two fixed strings written here, never user input, so it is safe to put into the SQL
    $timeRule = match ($newStatus) {
        'completed' => 'starts_at <= ?', // has started
        'cancelled' => 'starts_at > ?', // has not started
        default => throw new InvalidArgumentException('Choose a valid appointment status.'), // anything else (e.g. a hand-made POST with 'booked') is refused
    };
    // update appointment status if the rules are met
    // The rules are inside the WHERE, so the check and the update happen in one step (no gap for another request)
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
    // Same idea as above: ownership, status and time are all checked in the WHERE of one UPDATE
    $statement = databaseConnection()->prepare(
        "UPDATE appointments SET status = 'cancelled'
         WHERE id = ? AND user_id = ? AND status = 'booked' AND starts_at > ?"
    ); // user_id comes from the session, so nobody can cancel another person's booking
    $statement->execute([$appointmentId, $userId, spaLocalNow()->format('Y-m-d H:i:s')]); // the appointment, the logged-in user, the current time
    // The row is not deleted: it stays with status 'cancelled', and availableSlotEnds() only counts 'booked', so the time is free again
    return $statement->rowCount() === 1; // 0 rows = not theirs, not booked, or already started
}
