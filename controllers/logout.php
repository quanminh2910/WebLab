<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store');
$pageTitle = 'Log Out';
$isAuthPage = true;
$authenticatedUser = null;
$errorMessage = null;
$token = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    startSpaSession();
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        $errorMessage = 'Please use the logout confirmation form.';
    } else {
        $token = csrfToken();
        if ($method === 'POST') {
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $errorMessage = 'Your form expired. Please confirm logout again.';
            } else {
                endAuthenticatedSession();
                header('Location: index.php?page=login&logged_out=1', true, 303);
                exit;
            }
        }
        // Session logout must still work when the database is unavailable.
        $authenticatedUser = currentUser();
    }
} catch (PDOException $error) {
    error_log('Spa logout database error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Account services are temporarily unavailable. Please try again shortly.';
} catch (RuntimeException $error) {
    error_log('Spa logout error: ' . $error->getMessage());
    http_response_code(500);
    $errorMessage = 'We could not complete your request. Please try again shortly.';
}

// View: hand the data to views/logout.php
render('logout', [
    'authenticatedUser' => $authenticatedUser,
    'errorMessage'      => $errorMessage,
    'isAuthPage'        => $isAuthPage,
    'pageTitle'         => $pageTitle,
    'token'             => $token,
]);
