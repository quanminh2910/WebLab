<?php
// SERVICE DETAILS one service (?service=slug) with its booking form. GET shows it, POST books a time.
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/appointments.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store'); // never cache: availability and the CSRF token change
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) { // only GET, HEAD, POST are allowed
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit('Use the booking form to request an appointment.');
}
try {
    startSpaSession(); // run the 20-minute session timeout
    $authenticatedUser = currentUser(); // null when logged out
} catch (RuntimeException $error) { // the session could not start, so the page cannot work
    error_log('Service page error: ' . $error->getMessage());
    http_response_code(503);
    exit('The website is temporarily unavailable. Please try again shortly.');
}

// load the service from the slug in the URL.
$service = null;
$errorTitle = null;
$errorMessage = null;
$serviceKey = $_GET['service'] ?? 'swedish-massage'; // default service when no slug is given

if (!validServiceSlug($serviceKey)) { // only lowercase letters, numbers and dashes
    http_response_code(400);
    $errorTitle = 'Invalid Service Link';
    $errorMessage = 'Please choose a service from our catalog.';
} else { // valid slug, so try to load the service from the database
    try {
        $service = fetchServiceBySlug($serviceKey);

        if ($service === null) { // valid slug, but no such service
            http_response_code(404);
            $errorTitle = 'Service Not Found';
            $errorMessage = 'This service is no longer available. Please explore our other treatments.';
        }
    } catch (PDOException $error) { // database connection or query failed
        error_log('Spa service details database error: ' . $error->getMessage());
        http_response_code(503);
        $errorTitle = 'Service Temporarily Unavailable';
        $errorMessage = 'We cannot load this service right now. Please try again shortly.';
    }
}

// start the booking form only when the service exists
$specialists = [];
$availabilityError = null;
$bookingError = null;
$today = spaLocalNow()->format('Y-m-d');
$selectedDate = $today; // the date field starts at today
$selectedStaff = null;
$bookingToken = null;
if ($service !== null) { // service existload service specialists and handle the booking form
    try {
        $specialists = specialistsForService((int) $service['id']); // specialists who offer this service
        $bookingToken = $authenticatedUser !== null ? csrfToken() : null; // only logged-in users can book
        
        if ($method === 'POST') { // "Confirm appointment" was clicked
            if ($authenticatedUser === null) { // not logged in, go to login, then come back to this service
                header('Location: index.php?page=login&service=' . rawurlencode($serviceKey), true, 303);
                exit;
            }
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) { // CSRF token is missing or invalid
                http_response_code(403);
                $bookingError = 'Your booking form expired. Select a time and try again.';
            } 
            // check passes, book the appointment
            // availabilitySelection() validates the service, specialist and date
            // bookAppointment() re-checks the time inside a transaction so no double booking
            else { 
                [$serviceId, $selectedStaff, $day] = availabilitySelection($_POST, spaLocalNow()); // validate service, specialist and date
                $selectedDate = $day->format('Y-m-d');
                if ($serviceId !== (int) $service['id']) { // the form must book the service shown on this page
                    throw new InvalidArgumentException('Choose a time for the service on this page.');
                }

                $startTime = $_POST['start_time'] ?? null; 
                bookAppointment((int) $authenticatedUser['id'], $serviceId, $selectedStaff, $day,
                    is_string($startTime) ? $startTime : ''); // re-checks the slot inside a transaction (no double booking)
                setAuthFlash('Your appointment is confirmed.');
                header('Location: index.php?page=my_appointments', true, 303); // Post/Redirect/Get
                exit;
            }
        }
    } catch (InvalidArgumentException $error) { // invalid selection
        http_response_code(400);
        $bookingError = $error->getMessage();
    } catch (DomainException $error) { // the time was taken by someone else
        http_response_code(409);
        $bookingError = $error->getMessage();
    } catch (RuntimeException $error) { // database error: still show the service, just without booking
        error_log('Service availability or booking failed: ' . $error->getMessage());
        if ($method === 'POST') { // only a failed booking is an error response; a GET still shows the page
            http_response_code(503);
        }
        $availabilityError = 'Availability is temporarily unavailable. Please try again later.';
    }
}
$pageTitle = $service !== null ? $service['name'] . ' – ' . formatServiceDuration($service) : $errorTitle; //"Swedish Massage – 60 min"
// Home → Services → Category → Service. The category link opens the catalog already filtered.
$breadcrumbs = $service !== null
    ? [
        'Services' => 'index.php?page=home#items', // "Services" → index.php?page=home#items
        $service['category_name'] => 'index.php?page=home&category=' . rawurlencode($service['category_slug']) . '#items', // "Massage" → index.php?page=home&category=massage#items
        $service['name'] => null, // "Swedish Massage" → null
    ]
    : ['Services' => 'index.php?page=home#items', $errorTitle => null]; // "Services" → index.php?page=home#items, "Service Not Found" → null

// View: hand the data to views/item_details.php
render('item_details', [
    'authenticatedUser' => $authenticatedUser,
    'availabilityError' => $availabilityError,
    'bookingError'      => $bookingError,
    'bookingToken'      => $bookingToken,
    'breadcrumbs'       => $breadcrumbs,
    'errorMessage'      => $errorMessage,
    'errorTitle'        => $errorTitle,
    'method'            => $method,
    'pageTitle'         => $pageTitle,
    'selectedDate'      => $selectedDate,
    'selectedStaff'     => $selectedStaff,
    'service'           => $service,
    'serviceKey'        => $serviceKey,
    'specialists'       => $specialists,
    'today'             => $today,
]);
