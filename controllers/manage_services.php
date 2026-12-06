<?php
// MANAGE SERVICES admin list of all services with Add / Edit / Delete links.
// This page only reads; adding and editing happen in service_form.php, deleting in delete_service.php.
require_once __DIR__ . '/../models/service-management.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = requireManagementAccess(); // The user must be logged in as an administrator. Not logged in → login page, customer → 403.

$pageTitle = 'Manage Services';
$services = [];
$errorMessage = null;
$flashMessage = pullManagementFlash(); // "Service deleted successfully." set by service_form.php or delete_service.php before redirecting here 

if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) { // only GET or HEAD is allowed
    http_response_code(405);
    header('Allow: GET, HEAD');
    $errorMessage = 'Please open the service management page using its navigation link.';
} else {
    try {
        $services = fetchServices(); // all services with their category names
    } catch (PDOException $error) { // database connection or query failed
        error_log('Spa management list database error: ' . $error->getMessage());
        http_response_code(503);
        $errorMessage = 'We cannot load services right now. Please try again shortly.';
    }
}

$breadcrumbs = ['My Account' => 'index.php?page=dashboard', 'Manage Services' => null]; // null = current page, shown without a link

// View: hand the data to views/manage_services.php
render('manage_services', [
    'authenticatedUser' => $authenticatedUser,
    'breadcrumbs'       => $breadcrumbs,
    'errorMessage'      => $errorMessage,
    'flashMessage'      => $flashMessage,
    'pageTitle'         => $pageTitle,
    'services'          => $services,
]);
