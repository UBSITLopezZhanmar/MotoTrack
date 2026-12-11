<?php

// Validate user information
function validate_user_fields(?int $existingId = null): array
{
    $v = [
        'username' => input('username'),
        'email' => strtolower(input('email')),
        'firstname' => input('firstname'),
        'lastname' => input('lastname'),
        'address' => input('address'),
    ];

    $err = [];

    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $v['username'])) {
        $err['username'] = 'Username must be 3–50 characters: letters, numbers, underscore or dot.';
    }

    if ($v['email'] === '' || strlen($v['email']) > 254 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $err['email'] = 'Enter a valid email address (max 254 characters).';
    }

    foreach (['firstname' => 'First name', 'lastname' => 'Last name'] as $k => $label) {
        if ($v[$k] === '' || mb_strlen($v[$k]) > 50) {
            $err[$k] = "$label is required (max 50 characters).";
        }
    }

    if ($v['address'] === '' || mb_strlen($v['address']) > 150) {
        $err['address'] = 'Address is required (max 150 characters).';
    }

    // Check if the username is already taken
    if (!isset($err['username'])) {
        $st = q(
            'SELECT user_id FROM users WHERE username = ? AND user_id <> ?',
            [$v['username'], (int) $existingId]
        );

        if ($st->fetch()) {
            $err['username'] = 'That username is already taken.';
        }
    }

    // Check if the email is already registered
    if (!isset($err['email'])) {
        $st = q(
            'SELECT user_id FROM users WHERE email = ? AND user_id <> ?',
            [$v['email'], (int) $existingId]
        );

        if ($st->fetch()) {
            $err['email'] = 'That email is already registered.';
        }
    }

    return [$v, $err];
}

// Return the error message for a field
function field_error(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<div class="error">' . e($errors[$key]) . '</div>'
        : '';
}

// Set the field class if there is an error
function field_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'field invalid' : 'field';
}