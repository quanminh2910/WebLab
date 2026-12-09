<?php
// GET shows the form, POST checks the email and password.
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';
header('Cache-Control: no-store'); // never cache the login page
$pageTitle = 'Log In';
$isAuthPage = true; // the view uses the smaller account-page layout
$authenticatedUser = null;
$email = ''; // refilled into the form after an error 
$errors = []; // error messages for each field
$errorMessage = null;
$flashMessage = null;
$token = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
// If the visitor came from a service page (?service=hot-stone-massage), send them back there after login so they can book.
$serviceQuery = validServiceSlug($_GET['service'] ?? null) ? '&service=' . rawurlencode($_GET['service']) : ''; // redirect cannot point to another website
$destination = $serviceQuery === '' ? 'index.php?page=dashboard' : 'index.php?page=service' . $serviceQuery . '#availability'; // where to go after a successful login

try {
    startSpaSession(); // run the 20-minute session timeout and keep the login state consistent
    $authenticatedUser = currentUser();
    if ($authenticatedUser !== null) { // already logged in, so there is nothing to do here
        header('Location: ' . $destination, true, 303);
        exit;
    }
    if (!in_array($method, ['GET', 'POST'], true)) { // GET shows the form, POST submits it; nothing else is allowed
        http_response_code(405);
        header('Allow: GET, POST');
        $errorMessage = 'Please open the login page using its navigation link.';
    } else { 
        $token = csrfToken(); // give the view a CSRF token for the hidden form field
        $flashMessage = pullAuthFlash(); //"Registration successful. Please log in." or "Your session expired…" 
        if ($method === 'GET' && ($_GET['logged_out'] ?? null) === '1') { // logout redirects here with ?logged_out=1
            $flashMessage = 'You have been logged out.';
        }
        if ($method === 'POST') { // the login form was submitted
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) { // CSRF token is missing or invalid
                http_response_code(403);
                $errorMessage = 'Your form expired. Please try submitting it again.';
            } else { // The CSRF token is valid, so check the email and password.
                $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { // empty, too long or not an email address
                    $errors['email'] = 'Enter a valid email address.';
                }
                if ($password === '' || strlen($password) > 72 || str_contains($password, "\0") // bcrypt only uses the first 72 bytes
                    || !mb_check_encoding($password, 'UTF-8')) {
                    $errors['password'] = 'Enter a valid password of no more than 72 bytes.';
                }
                if ($errors !== []) { // the form has invalid fields, so show it again with the errors
                    http_response_code(422);


                } else { // the fields look valid, so check them against the database
                    $user = authenticateUser($email, $password); // returns the user, or null if the email or password is wrong
                    if ($user === null) { // the same message for a wrong email and a wrong password, so nobody can find out which emails are registered
                        http_response_code(401);
                        $errorMessage = 'Invalid email or password.';
                    } else { // correct email and password
                        beginAuthenticatedSession($user); // new session ID + store user_id in the session
                        if ($serviceQuery === '') { // no welcome message when returning to the booking form
                            setAuthFlash('You are now logged in.');
                        }
                        header('Location: ' . $destination, true, 303); 
                        exit;
                    }
                }
            }
        }
    }
} catch (PDOException $error) { // database connection or query failed
    error_log('Spa login database error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Login is temporarily unavailable. Please try again shortly.';
} catch (RuntimeException $error) { // session or authentication failed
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
