<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';

// The router sends unknown ?page= values here.
http_response_code(404);
$authenticatedUser = null;
try {
    $authenticatedUser = currentUser();
} catch (RuntimeException $error) {
    error_log('Not found page error: ' . $error->getMessage());
}

render('not_found', ['authenticatedUser' => $authenticatedUser]);
