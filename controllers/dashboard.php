<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store'); // no caching for the dashboard, so the user always sees the latest data and is logged out after the session timeout
$pageTitle = 'My Dashboard'; 
// The dashboard is an authenticated page, so the user must be logged in to view it.
$isAuthPage = true;

$authenticatedUser = null;
$errorMessage = null;
$flashMessage = null;
$token = null;
// The user must be logged in to view the dashboard. If not, requireAuthenticatedUser() will redirect to the login page.
try {
    startSpaSession(); // run 20-minute session timeout and keep the login state consistent
    $authenticatedUser = requireAuthenticatedUser();  // ifnot logged in, redirect to login page with a 303 
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) { //read only, so GET or HEAD is allowed
        http_response_code(405);
        header('Allow: GET, HEAD');
        $errorMessage = 'Please open your dashboard using its navigation link.';
    } else { // The user is logged in and the request method is GET or HEAD, so show the dashboard.
        $token = csrfToken(); 
        $flashMessage = pullAuthFlash();
    }
} catch (PDOException $error) { // database connection or query failed
    error_log('Spa dashboard database error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Your dashboard is temporarily unavailable. Please try again shortly.';
} catch (RuntimeException $error) { // session or authentication failed
    error_log('Spa dashboard error: ' . $error->getMessage());
    http_response_code(500);
    $errorMessage = 'We could not load your dashboard. Please try again shortly.';
}

$breadcrumbs = ['My Account' => null]; 

// View: hand the data to views/dashboard.php
render('dashboard', [
    'authenticatedUser' => $authenticatedUser,
    'breadcrumbs'       => $breadcrumbs,
    'errorMessage'      => $errorMessage,
    'flashMessage'      => $flashMessage,
    'isAuthPage'        => $isAuthPage,
    'pageTitle'         => $pageTitle,
    'token'             => $token,
]);
