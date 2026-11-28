<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
$loggedUser = htmlspecialchars((string) $_SESSION['username'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — UTR Slips Records</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background-color: #f4f6f8;
            color: #1f2937;
            margin: 0;
            padding: 24px 16px;
        }
        .wrap {
            max-width: 1120px;
            margin: 0 auto;
        }
        .topbar {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .topbar h2 { margin: 0; font-size: 1.3rem; }
        .actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .btn {
            display: inline-block;
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
        }
        .list-btn { background: #2563eb; color: #fff; }
        .upload-link { background: #f3f4f6; color: #1f2937; border: 1px solid #d1d5db; }
        .logout-btn { background: #dc2626; color: #fff; }
        .update-btn { background: #16a34a; color: #fff; padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        .update-btn:hover { background: #15803d; }
        .table-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 16px;
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background-color: #f9fafb; color: #374151; font-size: 0.78rem; text-transform: uppercase; }
        td input { width: 115px; padding: 5px 7px; border: 1px solid #d1d5db; border-radius: 4px; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 0.76rem; font-weight: 700; }
        .badge-Verified { background: #dcfce7; color: #166534; }
        .badge-Submitted { background: #dbeafe; color: #1e40af; }
        .badge-Pending { background: #fef3c7; color: #92400e; }
        .status-banner { margin-top: 10px; font-size: 0.9rem; font-weight: 600; color: #15803d; }
        .err-msg { color: #b91c1c; font-weight: 600; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="topbar">
            <div>
                <h2>UTR Slips &amp; Fee Verification Dashboard</h2>
                <small>Signed in as <strong><?php echo $loggedUser; ?></strong> &bull; Date: <span id="currentDate"></span></small>
            </div>
            <div class="actions">
                <button type="button" class="btn list-btn" id="refreshBtn">Refresh Records</button>
                <a class="btn upload-link" href="index.html">Student Upload Form</a>
                <a class="btn logout-btn" href="logout.php">Logout</a>
            </div>
        </div>

        <div class="table-card">
            <div id="studentTable">Loading student fee records...</div>
            <div id="adminStatus" class="status-banner" role="status" aria-live="polite"></div>
        </div>
    </div>

    <script>
        document.getElementById("currentDate").textContent = new Date().toISOString().split("T")[0];
        const statusEl = document.getElementById("adminStatus");

        function fetchStudents() {
            fetch("fetch_students.php")
                .then((res) => res.text())
                .then((html) => {
                    document.getElementById("studentTable").innerHTML = html;
                })
                .catch((err) => {
                    document.getElementById("studentTable").innerHTML = "<p class='err-msg'>Error loading records.</p>";
                    console.error(err);
                });
        }

        function updateStudent(regNumber) {
            const utrEl = document.getElementById(`utr_${regNumber}`);
            const amountEl = document.getElementById(`amount_${regNumber}`);
            const paidEl = document.getElementById(`paid_${regNumber}`);
            const formData = new URLSearchParams();
            formData.append("reg_number", regNumber);
            formData.append("utr_number", utrEl ? utrEl.value.trim() : "");
            formData.append("amount", amountEl ? amountEl.value : "0");
            formData.append("paid_amount", paidEl ? paidEl.value : "0");

            fetch("update_student.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: formData.toString()
            })
            .then((res) => res.text())
            .then((msg) => {
                statusEl.textContent = msg;
                fetchStudents();
            })
            .catch((err) => {
                statusEl.textContent = "Error updating record.";
                console.error(err);
            });
        }

        document.getElementById("studentTable").addEventListener("click", (e) => {
            const btn = e.target.closest("[data-update-reg]");
            if (btn) {
                updateStudent(btn.getAttribute("data-update-reg"));
            }
        });

        document.getElementById("refreshBtn").addEventListener("click", fetchStudents);
        fetchStudents();
    </script>
</body>
</html>
