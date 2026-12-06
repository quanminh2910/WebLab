<?php
// MANAGE APPOINTMENTS
// admin list of all bookings, with filters,
// plus buttons to mark a booking as completed or cancelled.
require_once __DIR__ . '/../models/service-management.php';
require_once __DIR__ . '/../models/appointments.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = requireManagementAccess(); // Administrators only; customers receive 403.

$pageTitle = 'Manage Appointments';
$appointments = [];
$errorMessage = null;
$token = null;
$now = null; // current time; the view uses it to decide which buttons to show for each booking

// Filters arrive in the URL (GET), so a filtered list can be bookmarked or refreshed.
$statusFilter = $_GET['status'] ?? 'all';
if (!is_string($statusFilter) || !in_array($statusFilter, [...APPOINTMENT_STATUSES, 'all'], true)) { // const APPOINTMENT_STATUSES = ['booked', 'completed', 'cancelled']; if not == all
    $statusFilter = 'all';
}
$dateFilter = $_GET['date'] ?? '';
if (!is_string($dateFilter) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFilter)) { // must look like YYYY-MM-DD, otherwise no date filter
    $dateFilter = '';
}
$filterQuery = http_build_query(['status' => $statusFilter, 'date' => $dateFilter]); // e.g. "status=booked&date=2026-12-10", used to return to the same filtered list

try { // load the list of appointments 
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET'; 
    if ($method === 'POST') { // the admin clicked "Mark completed" or "Cancel"
        $id = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]); // false if not a positive integer
        $newStatus = $_POST['status'] ?? '';
        if (!validCsrfToken($_POST['csrf_token'] ?? null)) { // CSRF token is missing or invalid
            http_response_code(403);/
            $errorMessage = 'Your form expired. Please try again.';
        } elseif (!$id || !is_string($newStatus) || !in_array($newStatus, ['completed', 'cancelled'], true)) { // invalid ID, or a status other than completed/cancelled
            http_response_code(400);
            $errorMessage = 'Choose a valid appointment and status.';
        } elseif (!updateAppointmentStatus($id, $newStatus)) { // no row changed: not 'booked' any more, or the time rule failed
            http_response_code(409);
            $errorMessage = 'This appointment cannot be changed. Only booked appointments can be updated: '
                . 'mark a visit completed after it starts, or cancel it before it starts.';
        } else { // The status was updated, so go back to the same filtered list with a flash message.
            setManagementFlash('Appointment #' . $id . ' marked as ' . $newStatus . '.');
            header('Location: index.php?page=manage_appointments&' . $filterQuery, true, 303); // Post/Redirect/Get
            exit;
        }
    } elseif (!in_array($method, ['GET', 'HEAD'], true)) { // no other method is allowed
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        $errorMessage = 'Use the appointment list to manage bookings.';
    }
    // The list is loaded for GET and also after a failed POST, so the admin still sees the bookings under the error.
    $now = spaLocalNow(); // current time in Ho Chi Minh City
    $token = csrfToken(); // give the view a CSRF token for the status buttons
    $appointments = allAppointments($statusFilter, $dateFilter); // load bookings with customer, service and specialist names
} catch (RuntimeException $error) { // Includes PDOException
    error_log('Appointment management error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Appointments are temporarily unavailable. Please try again shortly.';
}
$flashMessage = pullManagementFlash(); // "Appointment #12 marked as completed." 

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
