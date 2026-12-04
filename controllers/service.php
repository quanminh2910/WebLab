<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/appointments.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit('Use the booking form to request an appointment.');
}
try {
    startSpaSession();
    $authenticatedUser = currentUser(); // null when logged out
} catch (RuntimeException $error) {
    error_log('Service page error: ' . $error->getMessage());
    http_response_code(503);
    exit('The website is temporarily unavailable. Please try again shortly.');
}

$service = null;
$errorTitle = null;
$errorMessage = null;
$serviceKey = $_GET['service'] ?? 'swedish-massage';

if (!validServiceSlug($serviceKey)) {
    http_response_code(400);
    $errorTitle = 'Invalid Service Link';
    $errorMessage = 'Please choose a service from our catalog.';
} else {
    try {
        $service = fetchServiceBySlug($serviceKey);

        if ($service === null) {
            http_response_code(404);
            $errorTitle = 'Service Not Found';
            $errorMessage = 'This service is no longer available. Please explore our other treatments.';
        }
    } catch (PDOException $error) {
        error_log('Spa service details database error: ' . $error->getMessage());
        http_response_code(503);
        $errorTitle = 'Service Temporarily Unavailable';
        $errorMessage = 'We cannot load this service right now. Please try again shortly.';
    }
}

$specialists = [];
$availabilityError = null;
$bookingError = null;
$today = spaLocalNow()->format('Y-m-d');
$selectedDate = $today;
$selectedStaff = null;
$bookingToken = null;
if ($service !== null) {
    try {
        $specialists = specialistsForService((int) $service['id']);
        $bookingToken = $authenticatedUser !== null ? csrfToken() : null;
        if ($method === 'POST') {
            if ($authenticatedUser === null) {
                header('Location: index.php?page=login&service=' . rawurlencode($serviceKey), true, 303);
                exit;
            }
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $bookingError = 'Your booking form expired. Select a time and try again.';
            } else {
                [$serviceId, $selectedStaff, $day] = availabilitySelection($_POST, spaLocalNow());
                $selectedDate = $day->format('Y-m-d');
                if ($serviceId !== (int) $service['id']) {
                    throw new InvalidArgumentException('Choose a time for the service on this page.');
                }
                $startTime = $_POST['start_time'] ?? null;
                bookAppointment((int) $authenticatedUser['id'], $serviceId, $selectedStaff, $day,
                    is_string($startTime) ? $startTime : '');
                setAuthFlash('Your appointment is confirmed.');
                header('Location: index.php?page=my_appointments', true, 303);
                exit;
            }
        }
    } catch (InvalidArgumentException $error) {
        http_response_code(400);
        $bookingError = $error->getMessage();
    } catch (DomainException $error) {
        http_response_code(409);
        $bookingError = $error->getMessage();
    } catch (RuntimeException $error) {
        error_log('Service availability or booking failed: ' . $error->getMessage());
        if ($method === 'POST') {
            http_response_code(503);
        }
        $availabilityError = 'Availability is temporarily unavailable. Please try again later.';
    }
}
$pageTitle = $service !== null ? $service['name'] . ' – ' . formatServiceDuration($service) : $errorTitle;
// Home → Services → Category → Service. The category link opens the catalog already filtered.
$breadcrumbs = $service !== null
    ? [
        'Services' => 'index.php?page=home#items',
        $service['category_name'] => 'index.php?page=home&category=' . rawurlencode($service['category_slug']) . '#items',
        $service['name'] => null,
    ]
    : ['Services' => 'index.php?page=home#items', $errorTitle => null];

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
