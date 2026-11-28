<?php
require_once __DIR__ . '/db.php';

$logFile = __DIR__ . '/error.log';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['error' => 'Invalid request method. Use POST.'], 405);
}

$reg_number = trim($_POST['reg_number'] ?? '');
$name = trim($_POST['name'] ?? '');
$branch = trim($_POST['branch'] ?? '');
$semester = trim($_POST['semester'] ?? '');
$student_type = trim($_POST['student_type'] ?? 'Day Scholar') ?: 'Day Scholar';
$fee_type = trim($_POST['fee_type'] ?? 'Tuition Fee') ?: 'Tuition Fee';
$phone = trim($_POST['phone'] ?? '');
$amountRaw = $_POST['amount'] ?? '';
$paidRaw = $_POST['PaidAmount'] ?? '';
$utr_numbers = $_POST['utr'] ?? [];
$manualUtr = trim($_POST['manual_utr'] ?? '');

if (!is_array($utr_numbers)) {
    $utr_numbers = [$utr_numbers];
}
if ($manualUtr !== '') {
    $utr_numbers = [$manualUtr];
}
$utr_numbers = array_values(array_filter(array_map('trim', $utr_numbers), fn($u) => $u !== '' && strcasecmp($u, 'Not found') !== 0));

$images = $_FILES['images'] ?? null;

if ($reg_number === '' || !is_numeric($paidRaw) || (float) $paidRaw <= 0) {
    sendJson(['error' => 'Please enter a valid Registration Number and positive Paid Amount.'], 400);
}
if (empty($utr_numbers)) {
    sendJson(['error' => 'Please extract or enter a valid UTR number before submitting.'], 400);
}
if (!$images || empty($images['tmp_name'][0]) || ($images['error'][0] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    sendJson(['error' => 'Please upload a valid payment slip image.'], 400);
}

$allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$paidAmount = (float) $paidRaw;

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    $stmtCheck = $pdo->prepare("SELECT amount, PaidAmount, phone FROM utr_slips WHERE reg_number = ?");
    $stmtCheck->execute([$reg_number]);
    $existing = $stmtCheck->fetch();

    $tmpPath = $images['tmp_name'][0];
    $imageType = mime_content_type($tmpPath) ?: ($images['type'][0] ?? 'image/png');
    if (!in_array($imageType, $allowedTypes, true)) {
        throw new RuntimeException("Unsupported image format ({$imageType}). Upload PNG, JPG, WEBP, or GIF.");
    }
    $imageData = file_get_contents($tmpPath);
    $now = date('Y-m-d H:i:s');
    $primaryUtr = $utr_numbers[0];

    if ($existing) {
        $totalAmount = is_numeric($amountRaw) && (float) $amountRaw > 0
            ? (float) $amountRaw
            : (float) $existing['amount'];
        $dueAmount = max(0.0, $totalAmount - $paidAmount);

        $stmtUpd = $pdo->prepare("
            UPDATE utr_slips
            SET name = COALESCE(NULLIF(?, ''), name),
                branch = COALESCE(NULLIF(?, ''), branch),
                semester = COALESCE(NULLIF(?, ''), semester),
                student_type = COALESCE(NULLIF(?, ''), student_type),
                fee_type = COALESCE(NULLIF(?, ''), fee_type),
                phone = COALESCE(NULLIF(?, ''), phone),
                amount = ?,
                utr_number = ?,
                image = ?,
                image_type = ?,
                PaidAmount = ?,
                due_amount = ?,
                verification_status = 'Submitted',
                uploaded_at = ?
            WHERE reg_number = ?
        ");
        $stmtUpd->execute([
            $name,
            $branch,
            $semester,
            $student_type,
            $fee_type,
            $phone,
            $totalAmount,
            $primaryUtr,
            $imageData,
            $imageType,
            $paidAmount,
            $dueAmount,
            $now,
            $reg_number,
        ]);
        $notifyPhone = $phone !== '' ? $phone : ($existing['phone'] ?? '');
    } else {
        if ($name === '' || $branch === '' || $semester === '' || !is_numeric($amountRaw) || (float) $amountRaw <= 0) {
            throw new RuntimeException("For new registration numbers, please fill in Name, Branch, Semester, and Total Fee Amount.");
        }
        $totalAmount = (float) $amountRaw;
        $dueAmount = max(0.0, $totalAmount - $paidAmount);

        $stmtIns = $pdo->prepare("
            INSERT INTO utr_slips
            (reg_number, name, branch, semester, student_type, fee_type, amount, PaidAmount, due_amount, utr_number, phone, image, image_type, verification_status, uploaded_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Submitted', ?)
        ");
        $stmtIns->execute([
            $reg_number,
            $name,
            $branch,
            $semester,
            $student_type,
            $fee_type,
            $totalAmount,
            $paidAmount,
            $dueAmount,
            $primaryUtr,
            $phone !== '' ? $phone : null,
            $imageData,
            $imageType,
            $now,
        ]);
        $notifyPhone = $phone;
    }

    $pdo->commit();

    // Optional SMS notification only if FAST2SMS_API_KEY env var is explicitly configured
    $smsStatus = 'skipped (no FAST2SMS_API_KEY configured)';
    $apiKey = getenv('FAST2SMS_API_KEY');
    if ($apiKey && !empty($notifyPhone) && function_exists('curl_init')) {
        $message = "Payment received from {$reg_number}: Paid {$paidAmount}, Due {$dueAmount}.";
        $ch = curl_init('https://www.fast2sms.com/dev/bulkV2');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_POSTFIELDS => json_encode([
                'route' => 'q',
                'message' => $message,
                'language' => 'english',
                'flash' => 0,
                'numbers' => $notifyPhone,
            ]),
            CURLOPT_HTTPHEADER => [
                "authorization: {$apiKey}",
                'Content-Type: application/json',
            ],
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        $smsStatus = $resp ? 'sent' : 'failed';
    }

    sendJson([
        'success' => 'Payment slip uploaded and recorded successfully!',
        'reg_number' => $reg_number,
        'name' => $name,
        'utr_number' => $primaryUtr,
        'total_amount' => $totalAmount,
        'paid_amount' => $paidAmount,
        'due_amount' => $dueAmount,
        'uploaded_at' => $now,
        'sms_status' => $smsStatus,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    @error_log('Upload error: ' . $e->getMessage() . "\n", 3, $logFile);
    sendJson(['error' => $e->getMessage()], 400);
}
