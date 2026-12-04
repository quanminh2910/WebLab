<?php
require_once __DIR__ . '/../models/service-management.php';
require_once __DIR__ . '/../models/appointments.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = requireManagementAccess(); // Administrators only; customers receive 403.

$pageTitle = 'Manage Appointments';
$appointments = [];
$errorMessage = null;
$token = null;
$now = null;

// Filters arrive in the URL (GET), so a filtered list can be bookmarked or refreshed.
$statusFilter = $_GET['status'] ?? 'all';
if (!is_string($statusFilter) || !in_array($statusFilter, [...APPOINTMENT_STATUSES, 'all'], true)) {
    $statusFilter = 'all';
}
$dateFilter = $_GET['date'] ?? '';
if (!is_string($dateFilter) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFilter)) {
    $dateFilter = '';
}
$filterQuery = http_build_query(['status' => $statusFilter, 'date' => $dateFilter]);

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST') {
        $id = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $newStatus = $_POST['status'] ?? '';
        if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $errorMessage = 'Your form expired. Please try again.';
        } elseif (!$id || !is_string($newStatus) || !in_array($newStatus, ['completed', 'cancelled'], true)) {
            http_response_code(400);
            $errorMessage = 'Choose a valid appointment and status.';
        } elseif (!updateAppointmentStatus($id, $newStatus)) {
            http_response_code(409);
            $errorMessage = 'This appointment cannot be changed. Only booked appointments can be updated: '
                . 'mark a visit completed after it starts, or cancel it before it starts.';
        } else {
            setManagementFlash('Appointment #' . $id . ' marked as ' . $newStatus . '.');
            header('Location: index.php?page=manage_appointments&' . $filterQuery, true, 303);
            exit;
        }
    } elseif (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        $errorMessage = 'Use the appointment list to manage bookings.';
    }
    $now = spaLocalNow();
    $token = csrfToken();
    $appointments = allAppointments($statusFilter, $dateFilter);
} catch (RuntimeException $error) { // Includes PDOException
    error_log('Appointment management error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Appointments are temporarily unavailable. Please try again shortly.';
}
$flashMessage = pullManagementFlash();

$breadcrumbs = ['My Account' => 'index.php?page=dashboard', 'Manage Appointments' => null];

// View: hand the data to views/manage_appointments.php
render('manage_appointments', [
    'appointments'      => $appointments,
    'authenticatedUser' => $authenticatedUser,
    'breadcrumbs'       => $breadcrumbs,
    'dateFilter'        => $dateFilter,
    'errorMessage'      => $errorMessage,
    'filterQuery'       => $filterQuery,
    'flashMessage'      => $flashMessage,
    'now'               => $now,
    'pageTitle'         => $pageTitle,
    'statusFilter'      => $statusFilter,
    'token'             => $token,
]);
