<?php
require_once __DIR__ . '/db.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = getDB();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $users = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $slips = (int) $pdo->query("SELECT COUNT(*) FROM utr_slips")->fetchColumn();

    echo "Database connection successful!\n";
    echo "Driver: {$driver}\n";
    echo "Users seeded: {$users}\n";
    echo "Student fee records: {$slips}\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo "Database connection failed: " . $e->getMessage() . "\n";
}
