<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store');
$pageTitle = 'Create an Account';
$isAuthPage = true;
$authenticatedUser = null;
$values = ['full_name' => '', 'email' => ''];
$errors = [];
$errorMessage = null;
$token = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$serviceQuery = validServiceSlug($_GET['service'] ?? null) ? '&service=' . rawurlencode($_GET['service']) : '';

try {
    startSpaSession();
    $authenticatedUser = currentUser();
    if ($authenticatedUser !== null) {
        header('Location: index.php?page=dashboard', true, 303);
        exit;
    }
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        $errorMessage = 'Please open the registration page using its navigation link.';
    } else {
        $token = csrfToken();
        if ($method === 'POST') {
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $errorMessage = 'Your form expired. Please try submitting it again.';
            } else {
                $validation = validateRegistrationInput($_POST);
                $values = $validation['values'];
                $errors = $validation['errors'];
                if ($errors === [] && findUserByEmail($values['email']) !== null) {
                    $errors['email'] = 'An account with this email already exists. Please log in.';
                }
                if ($errors !== []) {
                    http_response_code(422);
                } else {
                    // Public registration always creates a customer, regardless of submitted fields.
                    createUser($values, $validation['password'], 'customer');
                    setAuthFlash('Registration successful. Please log in.');
                    header('Location: index.php?page=login' . $serviceQuery, true, 303);
                    exit;
                }
            }
        }
    }
} catch (PDOException $error) {
    error_log('Spa registration database error: ' . $error->getMessage());
    if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
        http_response_code(422);
        $errors['email'] = 'An account with this email already exists. Please log in.';
    } else {
        http_response_code(503);
        $errorMessage = 'Account registration is temporarily unavailable. Please try again shortly.';
    }
} catch (RuntimeException $error) {
    error_log('Spa registration error: ' . $error->getMessage());
    http_response_code(500);
    $errorMessage = 'We could not complete your request. Please try again shortly.';
}

// View: hand the data to views/register.php
render('register', [
    'authenticatedUser' => $authenticatedUser,
    'errorMessage'      => $errorMessage,
    'errors'            => $errors,
    'isAuthPage'        => $isAuthPage,
    'pageTitle'         => $pageTitle,
    'serviceQuery'      => $serviceQuery,
    'token'             => $token,
    'values'            => $values,
]);
