<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../models/services.php';
require_once __DIR__ . '/../includes/view.php';
// returns the logged-in user's row from the database, or null if nobody is logged in
// or if the stored ID is invalid or the account no longer exists
function currentUser(): ?array
{
    startSpaSession();
    
    $storedId = $_SESSION['user_id'] ?? null; // may be null, string, or int
    $id = (is_string($storedId) || is_int($storedId))
        ? filter_var($storedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]])
        : false; // validate the user ID

    if ($id === false) {
        unset($_SESSION['user_id']);
        return null;
    }

    // Read the current database role each time; deleted accounts lose access immediately.
    
    $statement = databaseConnection()->prepare(
        'SELECT id, full_name, email, role, created_at FROM users WHERE id = :id LIMIT 1'
    ); // use a prepared statement to prevent SQL injection

    $statement->execute(['id' => $id]); // use a prepared statement to prevent SQL injection

    $user = $statement->fetch(); // returns false if no row was found, or an associative array if a row was found

    if ($user === false) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}
// authenticated user only redirect to login if not authenticated
function requireAuthenticatedUser(): array
{
    startSpaSession();
    header('Cache-Control: no-store'); // prevent caching of authenticated pages
    $user = currentUser();

    if ($user === null) { // not authenticated, redirect to login
        header('Location: index.php?page=login', true, 302);
        exit;
    }

    return $user;
}
// authenticated user with admin role only, redirect to access denied if not admin
function requireAdministrator(): array
{
    $user = requireAuthenticatedUser();
    if ($user['role'] !== 'admin') { // not an admin, show access denied
        http_response_code(403);
        render('access_denied', ['authenticatedUser' => $user]);
        exit;
    }

    return $user;
}
// checks a registration form (name, email, password, confirmation). It returns the cleaned values plus a list of error messages
function validateRegistrationInput(array $input): array
{
    $values = ['full_name' => '', 'email' => ''];
    $errors = [];

    foreach ($values as $field => $default) {
        if (!isset($input[$field]) || !is_string($input[$field])) { // check if the field is set and is a string
            $errors[$field] = 'Enter a single valid value.';
            continue;
        }
        $values[$field] = trim($input[$field]); // trim whitespace from the input
        if ($values[$field] === '') {
            $errors[$field] = 'This field is required.';
        } elseif (!mb_check_encoding($values[$field], 'UTF-8')) { // reject garbage or malformed UTF-8 input
            $errors[$field] = 'Enter valid text.';
        }
    }

    $values['email'] = strtolower($values['email']);
    // check if the name have errors yet
    if (!isset($errors['full_name']) && mb_strlen($values['full_name'], 'UTF-8') > 100) { // validate name length
        $errors['full_name'] = 'Use no more than 100 characters for your name.';
    }
    // check if the email have errors yet
    if (!isset($errors['email'])
        && (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL))) { // validate email format and length
        $errors['email'] = 'Enter a valid email address of no more than 254 characters.';
    }

    // Keep passwords separate from values so they wont be refill in the form.
    $password = isset($input['password']) && is_string($input['password']) ? $input['password'] : ''; // default to empty string if not set or not a string
    if (!isset($input['password']) || !is_string($input['password']) || $password === '') {
        $errors['password'] = 'Enter a password.';
    } elseif (!mb_check_encoding($password, 'UTF-8') || str_contains($password, "\0")) { // reject garbage or malformed UTF-8 input and null characters
        $errors['password'] = 'Use valid text without null characters for your password.';
    } elseif (mb_strlen($password, 'UTF-8') < 8 || strlen($password) > 72) { // validate password length (8-72 bytes)
        $errors['password'] = 'Use at least 8 characters and no more than 72 bytes for your password.';
    }
    // check if the password confirmation have errors yet
    if (!isset($input['password_confirmation']) || !is_string($input['password_confirmation'])
        || $input['password_confirmation'] === '') { // check if the password confirmation is set and is a string
        $errors['password_confirmation'] = 'Confirm your password.';
    } elseif ($input['password_confirmation'] !== $password) {
        $errors['password_confirmation'] = 'The passwords must match exactly.';
    }

    return ['values' => $values, 'password' => $password, 'errors' => $errors]; // return the cleaned values, password, and errors
}
// find a user by email address, returning the row or null if not found
function findUserByEmail(string $email): ?array
{
    // This result includes the hash for login verification; never render it publicly.
    $statement = databaseConnection()->prepare(
        'SELECT id, full_name, email, password_hash, role, created_at
         FROM users WHERE email = :email LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $user = $statement->fetch(); // returns false if no row was found, or an associative array if a row was found

    return $user === false ? null : $user; // turn false into null
}
// hash a user's password
function hashUserPassword(string $password): string
{
    if (str_contains($password, "\0")) { // the algorithm cannot handle null characters
        throw new RuntimeException('A password must not contain null characters.');
    }

    try {
        $hash = password_hash($password, PASSWORD_DEFAULT); //default hsashing algorithm
    } catch (Throwable $error) {
        throw new RuntimeException('The password could not be secured. Please try again.', 0, $error);
    }
    if ($hash === false) {
        throw new RuntimeException('The password could not be secured. Please try again.');
    }
    return $hash;
}
// create a new user in the database and return the new user's ID
function createUser(array $values, string $password, string $role = 'customer'): int
{
    if (!in_array($role, ['admin', 'customer'], true)) { // check the role if its in the list
        throw new RuntimeException('An invalid account role was supplied.');
    }
    // sql injection prevention method
    $statement = databaseConnection()->prepare( // prepare the sql row in the table with placeholders
        'INSERT INTO users (full_name, email, password_hash, role)
         VALUES (:full_name, :email, :password_hash, :role)'
    );
    $statement->execute([ // insert the values into the placeholders
        'full_name' => $values['full_name'],
        'email' => $values['email'],
        'password_hash' => hashUserPassword($password),
        'role' => $role,
    ]);

    return (int) databaseConnection()->lastInsertId();
}

function authenticateUser(string $email, string $password): ?array
{
    $user = findUserByEmail($email);
    // Verify a dummy hash too, so an unknown email still goes through password verification
    $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi';
    if (!password_verify($password, $hash) || $user === null) { // pass matches the hash?
        return null;
    }
    // check if the hash need to renew
    $hashInfo = password_get_info($hash);
    // Keep higher-cost hashes and other algorithms if this PHP installation defaults to bcrypt.
    $canUpgrade = PASSWORD_DEFAULT !== PASSWORD_BCRYPT // if the PHP's default algorithm is no longer bcrypt, swithed to another algo
        || ($hashInfo['algo'] === PASSWORD_BCRYPT && $hashInfo['options']['cost'] < PASSWORD_BCRYPT_DEFAULT_COST); // if the hash is bcrypt and the cost is lower than the default cost
    if ($canUpgrade && password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        // Another login or a password change may have updated this row since we read it.
        $update = databaseConnection()->prepare(
            'UPDATE users SET password_hash = ? WHERE id = ? AND BINARY password_hash = ?'
        );
        $update->execute([hashUserPassword($password), $user['id'], $hash]);
        if ($update->rowCount() === 0) {
            $latest = findUserByEmail($email);
            if ($latest === null || $latest['id'] !== $user['id'] || !password_verify($password, $latest['password_hash'])) {
                return null;
            }
            $user = $latest;
        }
    }
    unset($user['password_hash']);
    return $user;
}
// logs a user in. It's called after authenticateUser() (or right after registration) succeeds.
// It takes the user's row, checks the ID, gives the browser a brand-new session ID, and stores who is logged in.
function beginAuthenticatedSession(array $user): void
{
    startSpaSession();
    $id = isset($user['id']) && (is_string($user['id']) || is_int($user['id']))
        ? filter_var($user['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) // whole number between 1 and 4294967295
        : false; 
    if ($id === false) { // if checks fail, throw an exception
        throw new RuntimeException('A valid account is required to begin a session.');
    }
    if (!session_regenerate_id(true)) { // create a new session prevent session fixation attacks if failed, throw an exception
        throw new RuntimeException('A secure login session could not be created. Please try again.');
    }

    // Start the authenticated session with a fresh token on the next form.
    $_SESSION = ['user_id' => $id, 'last_activity' => time()];
}
// logs a user out. It clears the session data, deletes the session cookie, and destroys the session.
function endAuthenticatedSession(): void
{
    startSpaSession();
    $_SESSION = []; // clear the session data
    // Delete the session cookie by setting its expiration time in the past, and destroy the session.
    $parameters = session_get_cookie_params(); 
    $cookieExpired = setcookie(session_name(), '', [ 
        'expires' => time() - 42000,
        'path' => $parameters['path'],
        'domain' => $parameters['domain'],
        'secure' => $parameters['secure'],
        'httponly' => $parameters['httponly'],
        'samesite' => $parameters['samesite'] ?? 'Lax',
    ]);
    // Destroy the session data on the server side.
    $sessionDestroyed = session_destroy();

    if (!$cookieExpired || !$sessionDestroyed) { // if either the cookie deletion or session destruction fails, throw an exception
        throw new RuntimeException('Your session could not be fully closed. Please try again.');
    }
}
