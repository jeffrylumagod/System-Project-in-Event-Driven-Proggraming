<?php
 

function validatePasswordStrength(string $password, string $username = ''): array {
    $failures = [];

    if (strlen($password) < 8) {
        $failures[] = 'At least 8 characters';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $failures[] = 'At least one uppercase letter';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $failures[] = 'At least one lowercase letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $failures[] = 'At least one number';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $failures[] = 'At least one special character (e.g. ! @ # $ % ^ & *)';
    }
    if ($username !== '' && strcasecmp($password, $username) === 0) {
        $failures[] = 'Password must not be the same as your username';
    }

    return [
        'isStrong' => empty($failures),
        'failures' => $failures,
    ];
}
