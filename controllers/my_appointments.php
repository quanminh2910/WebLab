<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/appointments.php';
require_once __DIR__ . '/../includes/view.php';

$pageTitle = 'My Appointments';
$authenticatedUser = null;
$appointments = [];
$errorMessage = null;
$flashMessage = null;
$token = null;
$now = null;

try {
    $authenticatedUser = requireAuthenticatedUser();
    $userId = (int) $authenticatedUser['id'];
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST') {
        $id = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $errorMessage = 'Your cancellation form expired. Please try again.';
        } elseif (!$id || !cancelAppointment($userId, $id)) {
            http_response_code(409);
            $errorMessage = 'This appointment cannot be cancelled. You can cancel your own appointments before they start.';
        } else {
            setAuthFlash('Your appointment has been cancelled.');
            header('Location: index.php?page=my_appointments', true, 303);
            exit;
        }
    } elseif (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        $errorMessage = 'Use the appointment list to manage your bookings.';
    }
    $now = spaLocalNow();
    $token = csrfToken();
    $appointments = appointmentsForUser($userId, $now);
    $flashMessage = pullAuthFlash();
} catch (RuntimeException $error) {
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
