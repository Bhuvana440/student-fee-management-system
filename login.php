<?php
session_start();
require_once __DIR__ . '/db.php';

if (isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            $valid = false;
            if ($user) {
                $stored = $user['password'];
                if (password_verify($password, $stored)) {
                    $valid = true;
                } elseif (hash_equals($stored, md5($password))) {
                    // Support legacy MD5 hashes from database.sql and upgrade cleanly
                    $valid = true;
                    $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $upd->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
            }

            if ($valid) {
                session_regenerate_id(true);
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'] ?? 'admin';
                header("Location: index.php");
                exit();
            } else {
                $error = "Invalid username or password!";
            }
        } catch (Throwable $e) {
            $error = "Unable to connect to authentication database.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Student Fee Management</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background-color: #f4f6f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 16px;
        }
        .login-container {
            background-color: #fff;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            width: min(360px, 100%);
        }
        h2 { text-align: center; margin: 0 0 18px; color: #1f2937; }
        .input-group { margin-bottom: 14px; }
        .input-group label { display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 5px; }
        .input-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        .input-group input[type="submit"] {
            background-color: #16a34a;
            color: white;
            cursor: pointer;
            border: none;
            font-weight: 600;
            margin-top: 4px;
        }
        .input-group input[type="submit"]:hover { background-color: #15803d; }
        .error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 8px 10px;
            border-radius: 6px;
            font-size: 0.88rem;
            text-align: center;
            margin-bottom: 12px;
        }
        .hint {
            margin-top: 12px;
            padding: 10px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            font-size: 0.82rem;
            color: #4b5563;
            text-align: center;
        }
        .nav-link {
            display: block;
            text-align: center;
            margin-top: 14px;
            font-size: 0.88rem;
            color: #2563eb;
            text-decoration: none;
        }
        .nav-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Admin Login</h2>
        <?php if (!empty($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form action="login.php" method="POST">
            <div class="input-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autocomplete="username">
            </div>
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <div class="input-group">
                <input type="submit" value="Login">
            </div>
        </form>
        <div class="hint">
            Use your <strong>admin</strong> password, or demo login: <strong>demo</strong> / <strong>admin123</strong>
        </div>
        <a class="nav-link" href="index.html">&larr; Back to Student UTR Slip Form</a>
    </div>
</body>
</html>
