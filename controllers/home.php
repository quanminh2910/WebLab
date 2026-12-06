<?php

require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/services.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = null;
//find out who is visiting. Logging in is optional on this page.
try {
    startSpaSession(); // run the 20-minute session timeout and keep the login state consistent
    $authenticatedUser = currentUser(); // null when logged out
} catch (RuntimeException $error) { // the session could not be started, so the website cannot work at all
    error_log('Website session error: ' . $error->getMessage());
    http_response_code(503);
    exit('The website is temporarily unavailable. Please try again shortly.');
}

$catalog = []; // every service (used to find the featured service)
$services = []; // the services that match the search/filter (the cards shown on the page)
$categories = []; // the category filter buttons
$featuredService = null;
$catalogError = null;
$query = ''; // the search text, e.g. ?q=massage
$selectedCategory = 'all'; // the chosen category, e.g. ?category=facial

// Step 2: load the catalog. This also works without JavaScript: the search form sends ?q=...&category=... as a normal GET request.
try {
    [$query, $selectedCategory] = serviceSearchCriteria($_GET); // read and validate the search text and category from the URL
    $catalog = fetchServices(); // all services
    $categories = fetchCategories(); // all categories for the filter buttons
    $services = $query === '' && $selectedCategory === 'all' ? $catalog : fetchServices($query, $selectedCategory); // no filter → reuse the full list, filter → run a second query

    foreach ($catalog as $service) { // find the first service marked as featured
        if ((int) $service['is_featured'] === 1) {
            $featuredService = $service;
            break; // stop at the first match
        }
    }
} catch (InvalidArgumentException $error) { // the search text or category is invalid (too long or not valid text)
    http_response_code(400);
    $catalogError = $error->getMessage();
} catch (PDOException $error) { // database connection or query failed
    error_log('Spa catalog database error: ' . $error->getMessage());
    http_response_code(503);
    $services = [];
    $categories = [];
    $catalogError = 'Our services are temporarily unavailable. Please try again shortly.';
}

// View: hand the data to views/index.php
render('index', [
    'authenticatedUser' => $authenticatedUser,
    'catalog'           => $catalog,
    'catalogError'      => $catalogError,
    'categories'        => $categories,
    'featuredService'   => $featuredService,
    'query'             => $query,
    'selectedCategory'  => $selectedCategory,
    'services'          => $services,
]);
