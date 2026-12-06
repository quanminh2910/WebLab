<?php
// SEARCH SERVICES (AJAX) called by script.js while the user types; returns only the service cards as HTML.
require_once __DIR__ . '/../auth/session.php';
require_once __DIR__ . '/../models/services.php';
require_once __DIR__ . '/../includes/view.php';

header('Content-Type: text/html; charset=utf-8'); // an HTML card, not a full page
header('Cache-Control: no-store'); // always fresh results
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) { // read only only GET or HEAD 
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Use GET to search the catalog.');
}

try {
    [$query, $category] = serviceSearchCriteria($_GET); // read and validate ?q= and ?category=
    refreshExistingSpaSession(); // keep a logged-in user's 20-minute timer fresh, then release the session lock
    $services = fetchServices($query, $category); // matching services from the database
} catch (InvalidArgumentException $error) { // invalid search text or category
    http_response_code(400);
    exit(escapeHtml($error->getMessage()));
} catch (RuntimeException $error) { // includes PDOException
    error_log('Service search failed: ' . $error->getMessage());
    http_response_code(503);
    exit('Service search is temporarily unavailable.');
}

render('partials/service_cards', ['services' => $services]); // same card template as the home page, so the cards look identical
