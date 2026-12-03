<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../models/services.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = null;
try {
    startSpaSession();
    $authenticatedUser = currentUser(); // null when logged out
} catch (RuntimeException $error) {
    error_log('Website session error: ' . $error->getMessage());
    http_response_code(503);
    exit('The website is temporarily unavailable. Please try again shortly.');
}

$catalog = [];
$services = [];
$categories = [];
$featuredService = null;
$catalogError = null;
$query = '';
$selectedCategory = 'all';

try {
    [$query, $selectedCategory] = serviceSearchCriteria($_GET);
    $catalog = fetchServices();
    $categories = fetchCategories();
    $services = $query === '' && $selectedCategory === 'all' ? $catalog : fetchServices($query, $selectedCategory);

    foreach ($catalog as $service) {
        if ((int) $service['is_featured'] === 1) {
            $featuredService = $service;
            break;
        }
    }
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $catalogError = $error->getMessage();
} catch (PDOException $error) {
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
