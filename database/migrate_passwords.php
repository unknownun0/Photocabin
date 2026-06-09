<?php
/**
 * Migration: Hash existing plaintext passwords
 *
 * Run this once after deploying the password_hash update:
 *   php database/migrate_passwords.php
 *
 * It finds all users with plaintext passwords (detected by
 * missing the $2y$ bcrypt prefix) and re-hashes them in place.
 */

$db = mysqli_connect('localhost', 'root', '', 'thephotocabin_v2');
if (!$db) {
    die('DB connection failed: ' . mysqli_connect_error() . "\n");
}

$result = mysqli_query($db, "SELECT id, password FROM users");
$count = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $pw = $row['password'];
    // If it doesn't look like a bcrypt hash, assume plaintext
    if (strpos($pw, '$2y$') !== 0 && strpos($pw, '$2a$') !== 0 && strpos($pw, '$2b$') !== 0) {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $id = (int) $row['id'];
        mysqli_query($db, "UPDATE users SET password = '" . mysqli_real_escape_string($db, $hash) . "' WHERE id = $id");
        echo "Migrated user id=$id\n";
        $count++;
    }
}

echo "Done. $count password(s) hashed.\n";
