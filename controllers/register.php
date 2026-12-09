<?php
// REGISTER PAGE – GET shows the sign-up form, POST creates a customer account.
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store'); // never cache this page
$pageTitle = 'Create an Account';
$isAuthPage = true; // the view uses the smaller account-page layout
$authenticatedUser = null;
$values = ['full_name' => '', 'email' => '']; // refilled into the form after an error (passwords never are)
$errors = []; // error messages for each field
$errorMessage = null;
$token = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$serviceQuery = validServiceSlug($_GET['service'] ?? null) ? '&service=' . rawurlencode($_GET['service']) : ''; // keep ?service= so login can return to that booking form

try {
    startSpaSession(); // run the 20-minute session timeout
    $authenticatedUser = currentUser();
    if ($authenticatedUser !== null) { // already logged in, no need to register
        header('Location: index.php?page=dashboard', true, 303);
        exit;
    }
    if (!in_array($method, ['GET', 'POST'], true)) { // only GET or POST is allowed
        http_response_code(405);
        header('Allow: GET, POST');
        $errorMessage = 'Please open the registration page using its navigation link.';
    } else {
        $token = csrfToken(); // CSRF token for the hidden form field
        if ($method === 'POST') { // the form was submitted
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) { // CSRF token is missing or invalid
                http_response_code(403);
                $errorMessage = 'Your form expired. Please try submitting it again.';
            } else {
                $validation = validateRegistrationInput($_POST); // checks name, email, password length and confirmation
                $values = $validation['values'];
                $errors = $validation['errors'];
                if ($errors === [] && findUserByEmail($values['email']) !== null) { // email already registered
                    $errors['email'] = 'An account with this email already exists. Please log in.';
                }
                if ($errors !== []) { // show the form again with the errors
                    http_response_code(422);
                } else {
                    // Public registration always creates a customer, regardless of submitted fields.
                    createUser($values, $validation['password'], 'customer'); // the password is hashed inside createUser()
                    setAuthFlash('Registration successful. Please log in.');
                    header('Location: index.php?page=login' . $serviceQuery, true, 303); // Post/Redirect/Get
                    exit;
                }
            }
        }
    }
} catch (PDOException $error) { // database error
    error_log('Spa registration database error: ' . $error->getMessage());
    if ((int) ($error->errorInfo[1] ?? 0) === 1062) { // 1062 = duplicate key: the same email was registered at the same moment
        http_response_code(422);
        $errors['email'] = 'An account with this email already exists. Please log in.';
    } else {
        http_response_code(503);
        $errorMessage = 'Account registration is temporarily unavailable. Please try again shortly.';
    }
} catch (RuntimeException $error) { // session or password hashing failed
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
