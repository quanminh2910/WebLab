<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/staff.php';
require_once __DIR__ . '/../includes/view.php';

$specialists = [];
$errorMessage = null;
$authenticatedUser = null;
try {
    startSpaSession();
    $authenticatedUser = currentUser();
    $specialists = fetchSpecialists();
} catch (RuntimeException $error) { // PDOException is a RuntimeException
    error_log('Specialists page error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Our specialist profiles are temporarily unavailable. Please try again shortly.';
}

// View: hand the data to views/specialists.php
render('specialists', [
    'authenticatedUser' => $authenticatedUser,
    'errorMessage'      => $errorMessage,
    'specialists'       => $specialists,
]);
