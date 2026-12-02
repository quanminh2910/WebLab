<?php

require_once __DIR__ . '/database.php';

// Server-side validation for the Contact form. Returns cleaned values and any errors.
function validateContactInput(array $input): array
{
    $values = [];
    foreach (['name', 'email', 'message'] as $field) {
        $value = $input[$field] ?? '';
        $values[$field] = is_string($value) ? trim($value) : '';
    }
    $errors = [];

    if ($values['name'] === '') {
        $errors['name'] = 'Enter your name.';
    } elseif (mb_strlen($values['name'], 'UTF-8') > 100) {
        $errors['name'] = 'Use no more than 100 characters for your name.';
    }

    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) {
        $errors['email'] = 'Enter a valid email address.';
    }

    $length = mb_strlen($values['message'], 'UTF-8');
    if ($length < 10 || $length > 2000) {
        $errors['message'] = 'Write a message between 10 and 2000 characters.';
    }

    return ['values' => $values, 'errors' => $errors];
}

function saveContactMessage(array $values): void
{
    $statement = databaseConnection()->prepare(
        'INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)'
    );
    $statement->execute([$values['name'], $values['email'], $values['message']]);
}

function fetchContactMessages(): array
{
    return databaseConnection()
        ->query('SELECT id, name, email, message, created_at FROM contact_messages ORDER BY created_at DESC, id DESC')
        ->fetchAll();
}
