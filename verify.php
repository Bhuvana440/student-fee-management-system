<?php
require_once __DIR__ . '/db.php';

$reg_number = trim($_GET['reg_number'] ?? '');
if ($reg_number === '') {
    sendJson(['error' => 'Missing Registration Number'], 400);
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT reg_number, name, amount, PaidAmount, due_amount, utr_number, verification_status, uploaded_at
        FROM utr_slips
        WHERE reg_number = ?
    ");
    $stmt->execute([$reg_number]);
    $data = $stmt->fetch();

    if (!$data) {
        sendJson(['error' => 'No records found.'], 404);
    }

    sendJson($data);
} catch (Throwable $e) {
    sendJson(['error' => 'Database error while verifying record.'], 500);
}
