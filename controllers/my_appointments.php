<?php
// MY APPOINTMENTS the logged-in customer's own bookings, with a Cancel button for upcoming ones.
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/appointments.php';
require_once __DIR__ . '/../includes/view.php';

$pageTitle = 'My Appointments';
$authenticatedUser = null;
$appointments = [];
$errorMessage = null;
$flashMessage = null;
$token = null;
$now = null; // current time; the view uses it to show the Cancel button only for future bookings

try {
    $authenticatedUser = requireAuthenticatedUser(); // not logged in then redirect to login page
    $userId = (int) $authenticatedUser['id']; 
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST') { // the customer clicked "Cancel"
        $id = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 4294967295]]); // false if not a valid positive integer
        if (!validCsrfToken($_POST['csrf_token'] ?? null)) { // CSRF token is missing or invalid
            http_response_code(403);
            $errorMessage = 'Your cancellation form expired. Please try again.';
        } elseif (!$id || !cancelAppointment($userId, $id)) { // invalid ID, not their booking, already cancelled, or already started
            http_response_code(409);
            $errorMessage = 'This appointment cannot be cancelled. You can cancel your own appointments before they start.';
        } else { // cancelled, so reload the list with a flash message
            setAuthFlash('Your appointment has been cancelled.');
            header('Location: index.php?page=my_appointments', true, 303); // Post/Redirect/Get
            exit;
        }
    } elseif (!in_array($method, ['GET', 'HEAD'], true)) { // only GET, HEAD and POST are allowed
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        $errorMessage = 'Use the appointment list to manage your bookings.';
    }
    // Load the list also for after a failed POST, so the bookings stay visible under the error
    $now = spaLocalNow();
    $token = csrfToken(); // CSRF token for the Cancel buttons
    $appointments = appointmentsForUser($userId, $now); // only this user's bookings
    $flashMessage = pullAuthFlash(); // "Your appointment is confirmed." after booking
} catch (RuntimeException $error) { // includes PDOException
    error_log('Spa appointments error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Your appointments are temporarily unavailable. Please try again shortly.';
}

$breadcrumbs = ['My Account' => 'index.php?page=dashboard', 'My Appointments' => null];

// View: hand the data to views/my_appointments.php
render('my_appointments', [
    'appointments'      => $appointments,
    'authenticatedUser' => $authenticatedUser,
    'breadcrumbs'       => $breadcrumbs,
    'errorMessage'      => $errorMessage,
    'flashMessage'      => $flashMessage,
    'now'               => $now,
    'pageTitle'         => $pageTitle,
    'token'             => $token,
]);
