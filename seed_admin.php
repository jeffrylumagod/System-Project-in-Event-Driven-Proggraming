<?php

require_once __DIR__ . '/db.php';

$adminUsername = 'admin';
$adminEmail    = 'admin@ecocollect.local';
$adminPassword = 'Jeffry@123'; 

$stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
$stmt->execute(['username' => $adminUsername]);

if ($stmt->fetch()) {
    echo 'Admin account already exists. Nothing to do. You can delete this file now.';
} else {
    $passwordHash = password_hash($adminPassword, PASSWORD_DEFAULT);

    $insert = $pdo->prepare(
        'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password_hash, :role)'
    );
    $insert->execute([
        'username'      => $adminUsername,
        'email'         => $adminEmail,
        'password_hash' => $passwordHash,
        'role'          => 'admin',
    ]);

    echo 'Admin account created successfully.<br>';
    echo 'Username: <strong>' . htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') . '</strong><br>';
    echo 'Password: <strong>' . htmlspecialchars($adminPassword, ENT_QUOTES, 'UTF-8') . '</strong><br><br>';
    echo 'Log in at <a href="login.php">login.php</a>, then delete this seed_admin.php file and change the password.';
}
