<?php
// LOGOUT PAGE 
// Logout is a POST form with a CSRF token, so another website cannot log the user out with a simple link or image.
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store'); // never cache this page
$pageTitle = 'Log Out';
$isAuthPage = true; // the view uses the smaller account-page layout
$authenticatedUser = null;
$errorMessage = null;
$token = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';  

try {
    startSpaSession(); // run the 20-minute session timeout and keep the login state consistent
    if (!in_array($method, ['GET', 'POST'], true)) { // GET shows the confirmation, POST logs out; nothing else is allowed
        http_response_code(405);
        header('Allow: GET, POST');
        $errorMessage = 'Please use the logout confirmation form.';
    } else {
        $token = csrfToken(); // give the view a CSRF token for the logout form
        if ($method === 'POST') { // the logout form was submitted
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) { // CSRF token is missing or invalid
                http_response_code(403);
                $errorMessage = 'Your form expired. Please confirm logout again.';
            } else { // The CSRF token is valid, so log out.
                endAuthenticatedSession(); // empty the session, delete the cookie, destroy the session on the server
                header('Location: index.php?page=login&logged_out=1', true, 303); // the login page shows "You have been logged out."
                exit;
            }
        }
        // Session logout must still work when the database is unavailable.
        $authenticatedUser = currentUser(); // runs AFTER the logout code above, so a database error here cannot block logging out
    }
} catch (PDOException $error) { // database connection or query failed
    error_log('Spa logout database error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Account services are temporarily unavailable. Please try again shortly.';
} catch (RuntimeException $error) { // session could not be started or fully closed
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
