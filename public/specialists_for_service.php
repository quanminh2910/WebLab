<?php
// AJAX endpoint: returns the specialists who offer one service, as JSON.
// Used by the booking form on the Contact page when the customer changes the service.
require_once __DIR__ . '/../auth/session.php';
require_once __DIR__ . '/../includes/availability.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$serviceId = filter_var($_GET['service_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$serviceId) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose a service.']);
    exit;
}

try {
    echo json_encode(['specialists' => specialistsForService($serviceId)]);
} catch (RuntimeException $error) { // Includes PDOException
    error_log('Specialist lookup failed: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'Specialists could not be loaded. Please try again.']);
}
