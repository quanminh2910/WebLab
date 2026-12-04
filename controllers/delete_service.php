<?php
require_once __DIR__ . '/../models/service-management.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = requireManagementAccess();
$token = csrfToken();

$service = null;
$errorTitle = null;
$errorMessage = null;
$formError = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$serviceId = $_GET['id'] ?? null;

if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    $errorTitle = 'Method Not Allowed';
    $errorMessage = 'Please use the service management page to select a service.';
} elseif (!is_string($serviceId) || !validManagementInteger($serviceId, 4294967295)) {
    http_response_code(400);
    $errorTitle = 'Invalid Service Link';
    $errorMessage = 'Choose an existing service from the management page.';
} else {
    try {
        $service = fetchServiceById((int) $serviceId);
        if ($service === null) {
            http_response_code(404);
            $errorTitle = 'Service Not Found';
            $errorMessage = 'This service is no longer available. Return to the service list.';
        } elseif ($method === 'POST') {
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $errorTitle = 'Confirmation Expired';
                $errorMessage = 'Reopen the delete confirmation from the service list and try again.';
            } elseif (($_POST['confirm_delete'] ?? null) !== '1') {
                http_response_code(422);
                $formError = 'Select the confirmation checkbox before deleting this service.';
            } elseif (deleteService((int) $serviceId)) {
                setManagementFlash('Service deleted successfully.');
                header('Location: index.php?page=manage_services', true, 303);
                exit;
            } else {
                http_response_code(404);
                $errorTitle = 'Service Not Found';
                $errorMessage = 'This service has already been removed. Return to the service list.';
            }
        }
    } catch (PDOException $error) {
        error_log('Spa management delete database error: ' . $error->getMessage());
        if ((int) ($error->errorInfo[1] ?? 0) === 1451) {
            http_response_code(409);
            $errorTitle = 'Service Cannot Be Deleted';
            $errorMessage = 'Other records still use this service. Resolve those references before trying again.';
        } else {
            http_response_code(503);
            $errorTitle = 'Service Temporarily Unavailable';
            $errorMessage = 'We could not complete this request right now. Please try again shortly.';
        }
    }
}

$pageTitle = $errorTitle ?? 'Delete Service';
$breadcrumbs = ['My Account' => 'index.php?page=dashboard', 'Manage Services' => 'index.php?page=manage_services', $pageTitle => null];

// View: hand the data to views/delete_service.php
render('delete_service', [
    'authenticatedUser' => $authenticatedUser,
    'breadcrumbs'       => $breadcrumbs,
    'errorMessage'      => $errorMessage,
    'errorTitle'        => $errorTitle,
    'formError'         => $formError,
    'pageTitle'         => $pageTitle,
    'service'           => $service,
    'token'             => $token,
]);
