<?php
require_once __DIR__ . '/../models/service-management.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = requireManagementAccess();

$pageTitle = 'Manage Services';
$services = [];
$errorMessage = null;
$flashMessage = pullManagementFlash();

if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    $errorMessage = 'Please open the service management page using its navigation link.';
} else {
    try {
        $services = fetchServices();
    } catch (PDOException $error) {
        error_log('Spa management list database error: ' . $error->getMessage());
        http_response_code(503);
        $errorMessage = 'We cannot load services right now. Please try again shortly.';
    }
}

$breadcrumbs = ['My Account' => 'index.php?page=dashboard', 'Manage Services' => null];

// View: hand the data to views/manage_services.php
render('manage_services', [
    'authenticatedUser' => $authenticatedUser,
    'breadcrumbs'       => $breadcrumbs,
    'errorMessage'      => $errorMessage,
    'flashMessage'      => $flashMessage,
    'pageTitle'         => $pageTitle,
    'services'          => $services,
]);
