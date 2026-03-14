<?php
// ============================================================
//  HRMatrix — Database Configuration
//  Sirf yahan apna password change karo agar zarurat ho
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // XAMPP default
define('DB_PASS', '');              // XAMPP default (blank)
define('DB_NAME', 'hrmatrix');

// PDO Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die(json_encode([
        'error' => true,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]));
}
