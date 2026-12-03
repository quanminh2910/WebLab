<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store');
$pageTitle = 'My Dashboard';
$isAuthPage = true;
$authenticatedUser = null;
$errorMessage = null;
$flashMessage = null;
$token = null;

try {
    startSpaSession();
    $authenticatedUser = requireAuthenticatedUser();
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        http_response_code(405);
        header('Allow: GET, HEAD');
        $errorMessage = 'Please open your dashboard using its navigation link.';
    } else {
        $token = csrfToken();
        $flashMessage = pullAuthFlash();
    }
} catch (PDOException $error) {
    error_log('Spa dashboard database error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Your dashboard is temporarily unavailable. Please try again shortly.';
} catch (RuntimeException $error) {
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
