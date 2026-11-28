<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo "<p class='err-msg'>Unauthorized. Please <a href='login.php'>log in</a>.</p>";
    exit();
}

require_once __DIR__ . '/db.php';

try {
    $pdo = getDB();
    $stmt = $pdo->query("
        SELECT reg_number, name, branch, fee_type, amount, PaidAmount, due_amount, utr_number, verification_status
        FROM utr_slips
        ORDER BY id ASC
    ");
    $rows = $stmt->fetchAll();

    if (!$rows) {
        echo "<p>No student fee records found.</p>";
        exit();
    }

    echo "<table>
            <thead>
              <tr>
                <th>Reg Number</th>
                <th>Name</th>
                <th>Branch</th>
                <th>Fee Type</th>
                <th>Total Fee</th>
                <th>Paid Amount</th>
                <th>Due Amount</th>
                <th>UTR Number</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>";

    foreach ($rows as $row) {
        $reg = htmlspecialchars((string) $row['reg_number'], ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8');
        $branch = htmlspecialchars((string) $row['branch'], ENT_QUOTES, 'UTF-8');
        $feeType = htmlspecialchars((string) $row['fee_type'], ENT_QUOTES, 'UTF-8');
        $amount = htmlspecialchars((string) number_format((float) $row['amount'], 2, '.', ''), ENT_QUOTES, 'UTF-8');
        $paid = htmlspecialchars((string) number_format((float) $row['PaidAmount'], 2, '.', ''), ENT_QUOTES, 'UTF-8');
        $due = htmlspecialchars((string) number_format((float) $row['due_amount'], 2, '.', ''), ENT_QUOTES, 'UTF-8');
        $utr = htmlspecialchars((string) ($row['utr_number'] ?? ''), ENT_QUOTES, 'UTF-8');
        $status = htmlspecialchars((string) ($row['verification_status'] ?? 'Pending'), ENT_QUOTES, 'UTF-8');

        echo "<tr>
                <td><strong>{$reg}</strong></td>
                <td>{$name}</td>
                <td>{$branch}</td>
                <td>{$feeType}</td>
                <td><input type='number' step='0.01' min='0' value='{$amount}' id='amount_{$reg}' aria-label='Total fee for {$reg}'></td>
                <td><input type='number' step='0.01' min='0' value='{$paid}' id='paid_{$reg}' aria-label='Paid amount for {$reg}'></td>
                <td>{$due}</td>
                <td><input type='text' value='{$utr}' id='utr_{$reg}' placeholder='Pending UTR' aria-label='UTR number for {$reg}'></td>
                <td><span class='badge badge-{$status}'>{$status}</span></td>
                <td><button type='button' class='update-btn' data-update-reg='{$reg}'>Verify &amp; Save</button></td>
              </tr>";
    }

    echo "</tbody></table>";
} catch (Throwable $e) {
    http_response_code(500);
    echo "<p class='err-msg'>Failed to load student records: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</p>";
}
