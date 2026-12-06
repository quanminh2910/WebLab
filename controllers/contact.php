<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/appointments.php';
require_once __DIR__ . '/../includes/view.php';

$services = [];
$specialists = [];
$authenticatedUser = null;
$token = null;
$bookingError = null;
$selectedService = null;
$selectedStaff = null;
$today = spaLocalNow()->format('Y-m-d');
$selectedDate = $today;
// The user may be logged in or not; no authentication is required for this page.
try {
    startSpaSession();
    $authenticatedUser = currentUser();
    $services = fetchServices();
    // The user may submit a booking form, which is handled here. It will redirect to the login page if the user is not logged in.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { 
        // Same booking rules as the service page: login, CSRF token, valid selection,
        // and bookAppointment() re-checks the time inside a transaction (no double booking).
        if ($authenticatedUser === null) { // if not logged in, redirect to login page with a 303 See Other response
            header('Location: index.php?page=login', true, 303);
            exit;
        }
        // The user is logged in, so process the booking form.
        $selectedService = (int) ($_POST['service_id'] ?? 0);
        $selectedStaff = (int) ($_POST['staff_id'] ?? 0);
        if (!validCsrfToken($_POST['csrf_token'] ?? null)) {// CSRF token is missing or invalid
            http_response_code(403);
            $bookingError = 'Your booking form expired. Please choose a time again.';
        } else {// The CSRF token is valid, so try to book the appointment.
            try {
                [$serviceId, $staffId, $day] = availabilitySelection($_POST, spaLocalNow());
                $selectedDate = $day->format('Y-m-d');
                $startTime = $_POST['start_time'] ?? '';
                bookAppointment((int) $authenticatedUser['id'], $serviceId, $staffId, $day, is_string($startTime) ? $startTime : '');
                setAuthFlash('Your appointment is confirmed.');
                header('Location: index.php?page=my_appointments', true, 303);
                exit;
            } catch (InvalidArgumentException $error) {
                http_response_code(400);
                $bookingError = $error->getMessage();
            } catch (DomainException $error) { // The time was taken by someone else.
                http_response_code(409);
                $bookingError = $error->getMessage();
            }
        }
    }

    // The first service is selected by default; its specialists fill the second list.
    $selectedService = $selectedService ?: (int) ($services[0]['id'] ?? 0);
    $specialists = $selectedService ? specialistsForService($selectedService) : [];
    $token = $authenticatedUser !== null ? csrfToken() : null;
} catch (RuntimeException $error) { // Includes PDOException
    error_log('Contact page error: ' . $error->getMessage());
    http_response_code(503);
    $bookingError = 'Online booking is temporarily unavailable. Please call or email us instead.';
    $services = [];
}

// View: hand the data to views/contact.php
render('contact', [
    'authenticatedUser' => $authenticatedUser,
    'bookingError'      => $bookingError,
    'selectedDate'      => $selectedDate,
    'selectedService'   => $selectedService,
    'selectedStaff'     => $selectedStaff,
    'services'          => $services,
    'specialists'       => $specialists,
    'today'             => $today,
    'token'             => $token,
]);
