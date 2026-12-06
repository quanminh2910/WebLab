<?php
// SPECIALISTS public page with every specialist's profile, the services they offer and their working hours.
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/staff.php';
require_once __DIR__ . '/../includes/view.php';

$specialists = [];
$errorMessage = null;
$authenticatedUser = null;
try {
    startSpaSession(); // run the 20-minute session timeout
    $authenticatedUser = currentUser(); // null when logged out
    $specialists = fetchSpecialists(); // profiles + their services + their weekly hours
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
