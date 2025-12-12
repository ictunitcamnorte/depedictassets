<?php
// /includes/db.php
// Use PDO with exceptions, prepared statements.

$DB_CORE = 'depedcn_core_alpha_db';
$DB_ICT  = 'depedcn_ict_db';

$host = '127.0.0.1';
$dbuser = 'root';
$dbpass = ''; // change to your password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbuser, $dbpass, $options);
    // NOTE: we will specify DB in queries using fully qualified names (db.table)
} catch (PDOException $e) {
    http_response_code(500);
    echo "DB Connection failed: " . htmlspecialchars($e->getMessage());
    exit;
}

function uuid_v4() {
    // simple PHP UUID v4 generator
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}
