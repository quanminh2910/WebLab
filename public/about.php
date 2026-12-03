<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/view.php';

$authenticatedUser = null;
try {
    startSpaSession(); // Keeps the login state and session timeout consistent.
    $authenticatedUser = currentUser();
} catch (RuntimeException $error) {
    error_log('About page error: ' . $error->getMessage());
}

// View: hand the data to views/about.php
render('about', [
    'authenticatedUser' => $authenticatedUser,
]);
