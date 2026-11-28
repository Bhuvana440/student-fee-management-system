<?php
require_once __DIR__ . '/db.php';

$reg_number = trim($_GET['reg_number'] ?? '');
if ($reg_number === '') {
    sendJson(['error' => 'No reg_number provided'], 400);
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT reg_number, name, branch, semester, student_type, fee_type,
               amount, PaidAmount, due_amount, utr_number, phone, verification_status, uploaded_at
        FROM utr_slips
        WHERE reg_number = ?
    ");
    $stmt->execute([$reg_number]);
    $row = $stmt->fetch();

    if ($row) {
        sendJson($row);
    } else {
        sendJson(['error' => 'No student found'], 404);
    }
} catch (Throwable $e) {
    sendJson(['error' => 'Database error while fetching student'], 500);
}
