<?php
require_once __DIR__ . '/../auth/session.php';
require_once __DIR__ . '/../models/availability.php';

header('Content-Type: application/json; charset=utf-8'); // The client expects JSON, not HTML.
header('Cache-Control: no-store'); // wont cache the response, so the client always gets the latest availability
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    echo json_encode(['error' => 'Use GET to check availability.']);
    exit;
} // It accepts only GET/HEAD,read only, otherwise 405

try { 
    $now = spaLocalNow(); // get the current date and time in the spa's timezone, for checking availability
    [$serviceId, $staffId, $day] = availabilitySelection($_GET, $now); // validate the query parameters and get the service ID, staff ID, and day for which to check availability
    refreshExistingSpaSession(); // refresh the session timeout if the user has an active session, so they don't get logged out while checking availability
    echo json_encode(['times' => availableStartTimes($serviceId, $staffId, $day, $now)]); // return the available start times for the given service, staff, and day as a JSON array
} catch (InvalidArgumentException $error) { // The client sent invalid parameters
    http_response_code(400);
    echo json_encode(['error' => $error->getMessage()]);
} catch (RuntimeException $error) { // time lookup failed, database error
    error_log('Availability lookup failed: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'Available times could not be loaded. Please try again.']);
}
