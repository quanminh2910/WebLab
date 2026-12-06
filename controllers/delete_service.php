<?php
require_once __DIR__ . '/../models/service-management.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = requireManagementAccess(); // The user must be logged in as an administrator to view this page. If not, requireManagementAccess() will redirect to the login page.
$token = csrfToken(); // give the view a CSRF token to include in the delete confirmation form

$service = null;
$errorTitle = null;
$errorMessage = null;
$formError = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET'; 
$serviceId = $_GET['id'] ?? null;

if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) { // Only GET, HEAD, and POST are allowed for this page. GET/HEAD shows the confirmation form, POST processes the deletion.
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    $errorTitle = 'Method Not Allowed';
    $errorMessage = 'Please use the service management page to select a service.';
} elseif (!is_string($serviceId) || !validManagementInteger($serviceId, 4294967295)) { // The service ID is missing or invalid. It must be a string that represents a valid unsigned 32-bit integer.
    http_response_code(400);
    $errorTitle = 'Invalid Service Link';
    $errorMessage = 'Choose an existing service from the management page.';
} else { // The service ID is valid, so try to fetch the service and process the deletion if the request method is POST.
    try {
        $service = fetchServiceById((int) $serviceId); // fetch the service from the database by its ID. If it doesn't exist, $service will be null.
        if ($service === null) { // The service ID is valid, but the service does not exist in the database.
            http_response_code(404);
            $errorTitle = 'Service Not Found';
            $errorMessage = 'This service is no longer available. Return to the service list.';
        } elseif ($method === 'POST') { 
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) { // The CSRF token is missing or invalid, so the delete confirmation form has expired.
                http_response_code(403);
                $errorTitle = 'Confirmation Expired';
                $errorMessage = 'Reopen the delete confirmation from the service list and try again.';
            } elseif (($_POST['confirm_delete'] ?? null) !== '1') { // did not check the confirmation checkbox
                http_response_code(422);
                $formError = 'Select the confirmation checkbox before deleting this service.';
            } elseif (deleteService((int) $serviceId)) { // The service was successfully deleted from the database with a flash message.
                setManagementFlash('Service deleted successfully.');
                header('Location: index.php?page=manage_services', true, 303);
                exit;
            } else { // service not found
                http_response_code(404);
                $errorTitle = 'Service Not Found';
                $errorMessage = 'This service has already been removed. Return to the service list.';
            }
        }
    } catch (PDOException $error) { // database connection or query failed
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
