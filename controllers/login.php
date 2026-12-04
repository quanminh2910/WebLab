<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store');
$pageTitle = 'Log In';
$isAuthPage = true;
$authenticatedUser = null;
$email = '';
$errors = [];
$errorMessage = null;
$flashMessage = null;
$token = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$serviceQuery = validServiceSlug($_GET['service'] ?? null) ? '&service=' . rawurlencode($_GET['service']) : '';
$destination = $serviceQuery === '' ? 'index.php?page=dashboard' : 'index.php?page=service' . $serviceQuery . '#availability';

try {
    startSpaSession();
    $authenticatedUser = currentUser();
    if ($authenticatedUser !== null) {
        header('Location: ' . $destination, true, 303);
        exit;
    }
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        $errorMessage = 'Please open the login page using its navigation link.';
    } else {
        $token = csrfToken();
        $flashMessage = pullAuthFlash();
        if ($method === 'GET' && ($_GET['logged_out'] ?? null) === '1') {
            $flashMessage = 'You have been logged out.';
        }
        if ($method === 'POST') {
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $errorMessage = 'Your form expired. Please try submitting it again.';
            } else {
                $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors['email'] = 'Enter a valid email address.';
                }
                if ($password === '' || strlen($password) > 72 || str_contains($password, "\0")
                    || !mb_check_encoding($password, 'UTF-8')) {
                    $errors['password'] = 'Enter a valid password of no more than 72 bytes.';
                }
                if ($errors !== []) {
                    http_response_code(422);
                } else {
                    $user = authenticateUser($email, $password);
                    if ($user === null) {
                        http_response_code(401);
                        $errorMessage = 'Invalid email or password.';
                    } else {
                        beginAuthenticatedSession($user);
                        if ($serviceQuery === '') {
                            setAuthFlash('You are now logged in.');
                        }
                        header('Location: ' . $destination, true, 303);
                        exit;
                    }
                }
            }
        }
    }
} catch (PDOException $error) {
    error_log('Spa login database error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Login is temporarily unavailable. Please try again shortly.';
} catch (RuntimeException $error) {
    error_log('Spa login error: ' . $error->getMessage());
    http_response_code(500);
    $errorMessage = 'We could not complete your request. Please try again shortly.';
}

// View: hand the data to views/login.php
render('login', [
    'authenticatedUser' => $authenticatedUser,
    'email'             => $email,
    'errorMessage'      => $errorMessage,
    'errors'            => $errors,
    'flashMessage'      => $flashMessage,
    'isAuthPage'        => $isAuthPage,
    'pageTitle'         => $pageTitle,
    'serviceQuery'      => $serviceQuery,
    'token'             => $token,
]);
