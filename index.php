<?php
// FRONT CONTROLLER – every request to the website enters through this one file.
//
//   index.php?page=specialists  →  controllers/specialists.php
//
// The controller asks the models for data, then calls render() to show a view (MVC).
// Only the page names listed here can be opened. Anything else gets the 404 page, so a
// visitor can never make PHP load some other file (e.g. ?page=../config/database).
const PAGES = [
    // Public pages
    'home', 'specialists', 'about', 'contact', 'service',
    // Account
    'login', 'register', 'logout', 'dashboard', 'my_appointments',
    // Administrator
    'manage_services', 'service_form', 'delete_service', 'manage_appointments',
    // AJAX endpoints (return HTML cards or JSON instead of a full page)
    'search_services', 'available_times', 'specialists_for_service',
];

$page = $_GET['page'] ?? 'home'; // read the page name from the query string, default to 'home' if not provided
if (!is_string($page) || !in_array($page, PAGES, true)) { // if the page name is not a string or not in the list of allowed pages, show 404
    $page = 'not_found';
}

define('CURRENT_PAGE', $page); // The menu uses this to highlight the open page.
require __DIR__ . '/controllers/' . $page . '.php';
