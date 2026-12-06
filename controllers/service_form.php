<?php
// SERVICE FORM admin page to add a service (no ?id=) or edit one (?id=5) GET shows the form POST saves it
require_once __DIR__ . '/../models/service-management.php';
require_once __DIR__ . '/../includes/view.php';
$authenticatedUser = requireManagementAccess(); // administrators only
$token = csrfToken(); // CSRF token for the hidden form field

$isEdit = array_key_exists('id', $_GET); // ?id= in the URL → edit mode, otherwise add mode
$id = null;
$pageTitle = $isEdit ? 'Edit Service' : 'Add Service';
$pageError = null; // an error that replaces the whole form (bad link, missing service, database down)
$errors = []; // errors for single fields, shown next to each input
$categories = [];
$images = availableServiceImages(); // image files in public/images the admin can choose from
$values = array_fill_keys([ // start with every form field empty
    'name', 'slug', 'category_id', 'short_description', 'description', 'price',
    'duration_min_minutes', 'duration_max_minutes', 'image',
], ''); 
$values['is_featured'] = '0';

if ($isEdit) {
    $id = is_string($_GET['id'])
        ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]])
        : false; // false if the ID is not a valid positive integer
    if ($id === false) {
        http_response_code(400);
        $pageError = 'Invalid service link. Please choose a service from the management list.';
    }
}
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'POST'], true)) { // only GET, HEAD and POST are allowed
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    $pageError = 'This request method is not supported.';
}

// Load and process the form before rendering any HTML.
if ($pageError === null) {
    try {
        $categories = fetchCategories(); // for the category dropdown
        if ($isEdit) { // edit mode: fill the form with the current values
            $service = fetchServiceById($id);
            if ($service === null) {
                http_response_code(404);
                $pageError = 'This service no longer exists.';
            } else {
                foreach ($values as $field => $value) {
                    $values[$field] = (string) $service[$field];
                }
            }
        }

        if ($pageError === null && $_SERVER['REQUEST_METHOD'] === 'POST') { // the form was submitted
            $validation = validateServiceInput($_POST, $categories, $images); // checks every field; category and image must be from the lists
            $values = $validation['values']; // what the admin typed, so the form keeps it after an error
            $errors = $validation['errors'];
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) { // CSRF token is missing or invalid
                http_response_code(403);
                $errors['csrf_token'] = 'Your form could not be verified. Please try again using the form below.';
            } else {
                if ($errors === [] && serviceSlugExists($values['slug'], $isEdit ? $id : null)) { // the slug is used in URLs, so it must be unique (ignore this service itself when editing)
                    $errors['slug'] = 'This URL slug is already used by another service.';
                }
                if ($errors !== []) { // show the form again with the errors
                    http_response_code(422);
                } else {
                    if ($isEdit) {
                        if (!updateService($id, $values)) { // deleted by someone else while editing
                            http_response_code(404);
                            $pageError = 'This service no longer exists.';
                        } else {
                            setManagementFlash('Service updated successfully.');
                        }
                    } else {
                        createService($values); // INSERT a new service
                        setManagementFlash('Service created successfully.');
                    }
                    if ($pageError === null) { // saved, so go back to the list
                        header('Location: index.php?page=manage_services', true, 303); // Post/Redirect/Get
                        exit;
                    }
                }
            }
        }
    } catch (PDOException $error) { // database error
        error_log('Service form database error: ' . $error->getMessage());
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && (int) ($error->errorInfo[1] ?? 0) === 1062) { // 1062 = duplicate slug saved at the same moment
            http_response_code(422);
            $errors['slug'] = 'This URL slug is already used by another service.';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && (int) ($error->errorInfo[1] ?? 0) === 1452) { // 1452 = foreign key: the category was deleted meanwhile
            http_response_code(422);
            $errors['category_id'] = 'This category is no longer available. Please choose another category.';
        } else {
            http_response_code(503);
            $pageError = 'We cannot save or load this service right now. Please try again shortly.';
        }
    }
}

$breadcrumbs = ['My Account' => 'index.php?page=dashboard', 'Manage Services' => 'index.php?page=manage_services', $pageTitle => null];

// View: hand the data to views/service_form.php
render('service_form', [
    'authenticatedUser' => $authenticatedUser,
    'breadcrumbs'       => $breadcrumbs,
    'categories'        => $categories,
    'errors'            => $errors,
    'images'            => $images,
    'isEdit'            => $isEdit,
    'pageError'         => $pageError,
    'pageTitle'         => $pageTitle,
    'token'             => $token,
    'values'            => $values,
]);
