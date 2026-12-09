<?php
// NOT FOUND (404) shown when ?page= is not in the allow-list in index.php.
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';

// The router sends unknown ?page= values here.
http_response_code(404); // tell browsers and search engines this page does not exist
$authenticatedUser = null;
try {
    $authenticatedUser = currentUser(); // the header still shows "My Account" or "Log in"
} catch (RuntimeException $error) { // a database error must not hide the 404 page, so just log it
    error_log('Not found page error: ' . $error->getMessage());
}

render('not_found', ['authenticatedUser' => $authenticatedUser]); 
