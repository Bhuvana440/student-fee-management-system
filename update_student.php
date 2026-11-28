<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo "Unauthorized: please log in first.";
    exit();
}

require_once __DIR__ . '/db.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo "Method not allowed.";
    exit();
}

$reg_number = trim($_POST['reg_number'] ?? '');
$utr_number = trim($_POST['utr_number'] ?? '');
$amountRaw = $_POST['amount'] ?? '';
$paidRaw = $_POST['paid_amount'] ?? '';

if ($reg_number === '' || !is_numeric($amountRaw)) {
    http_response_code(400);
    echo "Invalid registration number or amount.";
    exit();
}

$amount = max(0.0, (float) $amountRaw);

try {
    $pdo = getDB();
    $curStmt = $pdo->prepare("SELECT PaidAmount FROM utr_slips WHERE reg_number = ?");
    $curStmt->execute([$reg_number]);
    $existing = $curStmt->fetch();

    if (!$existing) {
        http_response_code(404);
        echo "Student record not found for {$reg_number}.";
        exit();
    }

    $paidAmount = is_numeric($paidRaw) ? max(0.0, (float) $paidRaw) : (float) $existing['PaidAmount'];
    $dueAmount = max(0.0, $amount - $paidAmount);
    $status = $utr_number !== '' ? 'Verified' : ($paidAmount > 0 ? 'Submitted' : 'Pending');

    $stmt = $pdo->prepare("
        UPDATE utr_slips
        SET utr_number = ?, amount = ?, PaidAmount = ?, due_amount = ?, verification_status = ?
        WHERE reg_number = ?
    ");
    $stmt->execute([$utr_number !== '' ? $utr_number : null, $amount, $paidAmount, $dueAmount, $status, $reg_number]);

    echo "Record updated for {$reg_number} (Due: " . number_format($dueAmount, 2) . ", Status: {$status}).";
} catch (Throwable $e) {
    http_response_code(500);
    echo "Error updating record: " . $e->getMessage();
}
