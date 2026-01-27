<?php
// db.php — CablePay+ Database Connection

$DB_HOST = '127.0.0.1';
$DB_PORT = '3306';
$DB_NAME = 'cablepay';
$DB_USER = 'root';
$DB_PASS = 'Rakhul@kongu'; // ⬅️ replace with your actual MySQL password

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    // optional: to confirm it worked, uncomment the next line
    // echo "✅ Connected to CablePay+ database successfully!";
} catch (Exception $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}
