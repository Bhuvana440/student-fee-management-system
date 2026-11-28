<?php
/**
 * Centralized Database Connection & Auto-Bootstrap Helper
 * Uses MySQL (image_upload_db) when MySQL is running, or seamlessly falls back
 * to SQLite (data/student_fee.sqlite) for zero-config local execution.
 */

if (!function_exists('getDB')) {
    function getDB(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $host = getenv('SFMS_DB_HOST') ?: '127.0.0.1';
        $port = getenv('SFMS_DB_PORT') ?: '3306';
        $user = getenv('SFMS_DB_USER') ?: 'root';
        $pass = getenv('SFMS_DB_PASS') !== false ? getenv('SFMS_DB_PASS') : '';
        $dbname = getenv('SFMS_DB_NAME') ?: 'image_upload_db';
        $forcedDriver = getenv('SFMS_DB_DRIVER') ?: 'auto';

        if ($forcedDriver !== 'sqlite') {
            try {
                $mysqlPdo = new PDO(
                    "mysql:host={$host};port={$port};charset=utf8mb4",
                    $user,
                    $pass,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 1,
                    ]
                );
                $mysqlPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $mysqlPdo->exec("USE `{$dbname}`");
                ensureSchemaAndSeed($mysqlPdo, 'mysql');
                $pdo = $mysqlPdo;
                return $pdo;
            } catch (PDOException $e) {
                if ($forcedDriver === 'mysql') {
                    throw $e;
                }
            }
        }

        $dataDir = __DIR__ . '/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $sqlitePath = $dataDir . '/student_fee.sqlite';
        $sqlitePdo = new PDO(
            "sqlite:" . $sqlitePath,
            null,
            null,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        ensureSchemaAndSeed($sqlitePdo, 'sqlite');
        $pdo = $sqlitePdo;
        return $pdo;
    }

    function getExistingColumns(PDO $pdo, string $driver, string $table): array
    {
        $cols = [];
        if ($driver === 'mysql') {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            foreach ($stmt->fetchAll() as $row) {
                $cols[strtolower($row['Field'])] = true;
            }
        } else {
            $stmt = $pdo->query("PRAGMA table_info(\"{$table}\")");
            foreach ($stmt->fetchAll() as $row) {
                $cols[strtolower($row['name'])] = true;
            }
        }
        return $cols;
    }

    function ensureColumn(PDO $pdo, string $driver, string $table, string $column, string $mysqlDef, string $sqliteDef): void
    {
        $cols = getExistingColumns($pdo, $driver, $table);
        if (!isset($cols[strtolower($column)])) {
            $def = $driver === 'mysql' ? $mysqlDef : $sqliteDef;
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$def}");
        }
    }

    function ensureSchemaAndSeed(PDO $pdo, string $driver): void
    {
        if ($driver === 'mysql') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    username VARCHAR(60) NOT NULL UNIQUE,
                    password VARCHAR(255) NOT NULL,
                    role VARCHAR(30) NOT NULL DEFAULT 'admin',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS utr_slips (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    reg_number VARCHAR(40) NOT NULL UNIQUE,
                    name VARCHAR(120) NOT NULL,
                    branch VARCHAR(60) NOT NULL,
                    semester VARCHAR(20) NOT NULL,
                    student_type VARCHAR(40) NOT NULL DEFAULT 'Day Scholar',
                    fee_type VARCHAR(60) NOT NULL DEFAULT 'Tuition Fee',
                    amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    PaidAmount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    due_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    utr_number VARCHAR(80) DEFAULT NULL,
                    phone VARCHAR(20) DEFAULT NULL,
                    image LONGBLOB DEFAULT NULL,
                    image_type VARCHAR(60) DEFAULT NULL,
                    verification_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
                    uploaded_at DATETIME DEFAULT NULL
                )
            ");
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS users (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    username TEXT NOT NULL UNIQUE,
                    password TEXT NOT NULL,
                    role TEXT NOT NULL DEFAULT 'admin',
                    created_at TEXT DEFAULT CURRENT_TIMESTAMP
                )
            ");
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS utr_slips (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    reg_number TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    branch TEXT NOT NULL,
                    semester TEXT NOT NULL,
                    student_type TEXT NOT NULL DEFAULT 'Day Scholar',
                    fee_type TEXT NOT NULL DEFAULT 'Tuition Fee',
                    amount REAL NOT NULL DEFAULT 0,
                    PaidAmount REAL NOT NULL DEFAULT 0,
                    due_amount REAL NOT NULL DEFAULT 0,
                    utr_number TEXT DEFAULT NULL,
                    phone TEXT DEFAULT NULL,
                    image BLOB DEFAULT NULL,
                    image_type TEXT DEFAULT NULL,
                    verification_status TEXT NOT NULL DEFAULT 'Pending',
                    uploaded_at TEXT DEFAULT NULL
                )
            ");
        }

        // Auto-migrate any older existing schema columns cleanly
        ensureColumn($pdo, $driver, 'users', 'role', "VARCHAR(30) NOT NULL DEFAULT 'admin'", "TEXT NOT NULL DEFAULT 'admin'");
        ensureColumn($pdo, $driver, 'utr_slips', 'PaidAmount', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00", "REAL NOT NULL DEFAULT 0");
        ensureColumn($pdo, $driver, 'utr_slips', 'due_amount', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00", "REAL NOT NULL DEFAULT 0");
        ensureColumn($pdo, $driver, 'utr_slips', 'verification_status', "VARCHAR(30) NOT NULL DEFAULT 'Pending'", "TEXT NOT NULL DEFAULT 'Pending'");
        ensureColumn($pdo, $driver, 'utr_slips', 'uploaded_at', "DATETIME DEFAULT NULL", "TEXT DEFAULT NULL");
        ensureColumn($pdo, $driver, 'utr_slips', 'phone', "VARCHAR(20) DEFAULT NULL", "TEXT DEFAULT NULL");

        // Ensure default admin & demo accounts exist
        $adminCheck = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $adminCheck->execute(['admin']);
        if ((int) $adminCheck->fetchColumn() === 0) {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
        }
        $demoCheck = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $demoCheck->execute(['demo']);
        if ((int) $demoCheck->fetchColumn() === 0) {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute(['demo', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
        }

        // Seed sample students if utr_slips table is empty
        $slipCount = (int) $pdo->query("SELECT COUNT(*) FROM utr_slips")->fetchColumn();
        if ($slipCount === 0) {
            $seed = [
                ['22FE1A0501', 'Aarav Sharma',  'CSE',      '4-1', 'Day Scholar', 'Tuition Fee', 65000.00, 0.00,     65000.00, null,           '9876543210', 'Pending',   null],
                ['22FE1A0502', 'Priya Nair',    'CSE',      '4-1', 'Hosteler',    'Hostel Fee',  48000.00, 48000.00, 0.00,     'UTR928374651', '9876543211', 'Verified',  '2026-11-20 10:30:00'],
                ['22FE1A0503', 'Rohan Verma',   'ECE',      '3-2', 'Day Scholar', 'Tuition Fee', 65000.00, 35000.00, 30000.00, 'UTR837465192', '9876543212', 'Submitted', '2026-11-24 14:15:00'],
                ['22FE1A4201', 'Ananya Reddy',  'CSM (AI)', '4-1', 'Day Scholar', 'Tuition Fee', 70000.00, 0.00,     70000.00, null,           '9876543213', 'Pending',   null],
                ['22FE1A4202', 'Karthik Rao',   'CSM (AI)', '4-1', 'Hosteler',    'Exam Fee',    4500.00,  4500.00,  0.00,     'UTR554433221', '9876543214', 'Verified',  '2026-11-25 09:45:00'],
            ];
            $stmt = $pdo->prepare("
                INSERT INTO utr_slips
                (reg_number, name, branch, semester, student_type, fee_type, amount, PaidAmount, due_amount, utr_number, phone, verification_status, uploaded_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($seed as $row) {
                $stmt->execute($row);
            }
        }
    }

    function sendJson(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }
}
