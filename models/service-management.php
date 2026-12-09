<?php
// SERVICE MANAGEMENT admin-only: access check, flash messages, form validation, and add / edit / delete services.

require_once __DIR__ . '/services.php';
require_once __DIR__ . '/../auth/auth.php';

// Returns the logged-in administrator. Everyone else is stopped here (login page or 403).
function requireManagementAccess(): array
{
    try {
        return requireAdministrator();
    } catch (PDOException | RuntimeException $error) { // database or session failed
        error_log('Service management access error: ' . $error->getMessage());
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Service management is temporarily unavailable. Please try again shortly.');
    }
}

// Admin flash messages separate from the login messages (auth_flash).
function setManagementFlash(string $message): void
{
    $_SESSION['management_flash'] = $message;
}

// Read the message once, then delete it.
function pullManagementFlash(): ?string
{
    $message = $_SESSION['management_flash'] ?? null;
    unset($_SESSION['management_flash']);

    return is_string($message) ? $message : null;
}

// The image files an admin can choose for a service.
function availableServiceImages(): array
{
    $directory = __DIR__ . '/../public/images';
    $images = [];

    foreach (scandir($directory) ?: [] as $filename) { // every name in the folder
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (is_file($directory . '/' . $filename) // a file, not a folder
            && in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) // an image
            && strcasecmp($filename, 'logo.png') !== 0) { // but not the site logo
            $images[] = $filename;
        }
    }

    return $images;
}

// Checks the add/edit form. Returns ['values' => what was typed, 'errors' => one message per bad field].
function validateServiceInput(array $input, array $categories, array $images): array
{
    $values = [
        'name' => '',
        'slug' => '',
        'category_id' => '',
        'short_description' => '',
        'description' => '',
        'price' => '',
        'duration_min_minutes' => '',
        'duration_max_minutes' => '',
        'image' => '',
        'is_featured' => '0',
    ];
    $errors = [];

    // 1. Every field present, a single value, valid text and not empty.
    foreach ($values as $field => $default) {
        if (!array_key_exists($field, $input)) {
            if ($field !== 'is_featured') { // an unticked checkbox sends nothing, so it is optional
                $errors[$field] = 'This field is required.';
            }
            continue;
        }

        // Browser form fields are strings. Integer values are also safe to preserve.
        if (!is_string($input[$field]) && !is_int($input[$field])) { // e.g. name[]=x would be an array
            $errors[$field] = 'Enter a single valid value.';
            continue;
        }

        $values[$field] = trim((string) $input[$field]);
        if (!mb_check_encoding($values[$field], 'UTF-8')) {
            $errors[$field] = 'Enter valid text.';
        } elseif ($values[$field] === '') {
            $errors[$field] = 'This field is required.';
        }
    }

    // 2. Text lengths (same limits as the database columns).
    $limits = ['name' => 150, 'slug' => 150, 'short_description' => 255, 'description' => 10000];
    foreach ($limits as $field => $limit) {
        if (!isset($errors[$field]) && mb_strlen($values[$field], 'UTF-8') > $limit) {
            $errors[$field] = 'Use no more than ' . $limit . ' characters.';
        }
    }

    // 3. Slug format, e.g. "hot-stone-massage".
    if (!isset($errors['slug'])
        && !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $values['slug'])) {
        $errors['slug'] = 'Use lowercase letters, numbers, and single hyphens between words.';
    }

    // 4. Category must be one that exists.
    $categoryIds = array_map(static fn (array $category): string => (string) $category['id'], $categories); // e.g. ['1', '2', '3']
    if (!isset($errors['category_id']) && !in_array($values['category_id'], $categoryIds, true)) {
        $errors['category_id'] = 'Choose an existing category.';
    }

    // 5. Image must be a plain filename from the list (blocks paths like ../../config/database.php).
    if (!isset($errors['image'])
        && ($values['image'] !== basename($values['image']) || !in_array($values['image'], $images, true))) {
        $errors['image'] = 'Choose one of the available service images.';
    }

    // 6. Whole numbers, with maximums taken from the column types.
    $integerLimits = [
        'price' => 9999999999, // DECIMAL(10,0)
        'duration_min_minutes' => 65535, // SMALLINT UNSIGNED
        'duration_max_minutes' => 65535,
    ];
    foreach ($integerLimits as $field => $maximum) {
        if (!isset($errors[$field]) && !validManagementInteger($values[$field], $maximum)) {
            $errors[$field] = 'Enter a whole number from 1 to ' . number_format($maximum) . '.';
        }
    }

    // 7. Maximum duration cannot be shorter than the minimum.
    if (!isset($errors['duration_min_minutes']) && !isset($errors['duration_max_minutes'])
        && (int) $values['duration_max_minutes'] < (int) $values['duration_min_minutes']) {
        $errors['duration_max_minutes'] = 'Maximum duration must be at least the minimum duration.';
    }

    // 8. Featured is only '0' or '1'.
    if (!isset($errors['is_featured']) && !in_array($values['is_featured'], ['0', '1'], true)) {
        $errors['is_featured'] = 'Choose a valid featured setting.';
    }

    return ['values' => $values, 'errors' => $errors];
}

// True if $value is a whole number from 1 to $maximum.
function validManagementInteger(string $value, int $maximum): bool
{
    if (!preg_match('/\A[0-9]+\z/', $value)) { // digits only (no minus sign, dot or spaces)
        return false;
    }

    // Compare digit strings before casting so very large submissions cannot overflow.
    $digits = ltrim($value, '0'); // "007" → "7"; "0" → "" (zero is not allowed)
    $limit = (string) $maximum;

    return $digits !== '' && (strlen($digits) < strlen($limit) // fewer digits than the limit → smaller
        || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) <= 0)); // same length → compare as text
}

// One service by ID (for the edit and delete pages), or null.
function fetchServiceById(int $id): ?array
{
    $statement = databaseConnection()->prepare(
        'SELECT s.*, c.name AS category_name, c.slug AS category_slug
         FROM services AS s
         INNER JOIN categories AS c ON c.id = s.category_id
         WHERE s.id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $id]);
    $service = $statement->fetch();

    return $service === false ? null : $service;
}

// Is this slug used by another service? When editing, $exceptId skips the service being edited.
function serviceSlugExists(string $slug, ?int $exceptId = null): bool
{
    $sql = 'SELECT id FROM services WHERE slug = :slug';
    $parameters = ['slug' => $slug];
    if ($exceptId !== null) {
        $sql .= ' AND id <> :except_id'; // <> means "not equal"
        $parameters['except_id'] = $exceptId;
    }
    $statement = databaseConnection()->prepare($sql . ' LIMIT 1');
    $statement->execute($parameters);

    return $statement->fetch() !== false; // found a row = the slug is taken
}

// Picks exactly the 10 columns that may be saved (extra form fields like id are ignored).
function serviceWriteParameters(array $values): array
{
    // Only these fixed columns can be written, regardless of submitted field names.
    return [
        'name' => $values['name'],
        'slug' => $values['slug'],
        'category_id' => $values['category_id'],
        'short_description' => $values['short_description'],
        'description' => $values['description'],
        'price' => $values['price'],
        'duration_min_minutes' => $values['duration_min_minutes'],
        'duration_max_minutes' => $values['duration_max_minutes'],
        'image' => $values['image'],
        'is_featured' => $values['is_featured'],
    ];
}

// Add a new service. Returns its new ID.
function createService(array $values): int
{
    $statement = databaseConnection()->prepare(
        'INSERT INTO services
            (name, slug, category_id, short_description, description, price,
             duration_min_minutes, duration_max_minutes, image, is_featured)
         VALUES
            (:name, :slug, :category_id, :short_description, :description, :price,
             :duration_min_minutes, :duration_max_minutes, :image, :is_featured)'
    );
    $statement->execute(serviceWriteParameters($values));

    return (int) databaseConnection()->lastInsertId(); // the AUTO_INCREMENT id MySQL just created
}

// Save changes to a service. Returns false only if the service no longer exists.
function updateService(int $id, array $values): bool
{
    $parameters = serviceWriteParameters($values);
    $parameters['id'] = $id;
    $statement = databaseConnection()->prepare(
        'UPDATE services SET
            name = :name, slug = :slug, category_id = :category_id,
            short_description = :short_description, description = :description, price = :price,
            duration_min_minutes = :duration_min_minutes, duration_max_minutes = :duration_max_minutes,
            image = :image, is_featured = :is_featured
         WHERE id = :id'
    );
    $statement->execute($parameters);

    // An unchanged record is still a successful update, not a missing service.
    return $statement->rowCount() > 0 || fetchServiceById($id) !== null; // MySQL counts changed rows, so "Save" with no edits gives 0
}

// Delete a service. Returns false if it was already gone.
// A service that still has appointments cannot be deleted: MySQL error 1451 (foreign key), handled in delete_service.php.
function deleteService(int $id): bool
{
    $statement = databaseConnection()->prepare('DELETE FROM services WHERE id = :id');
    $statement->execute(['id' => $id]);

    return $statement->rowCount() > 0;
}
