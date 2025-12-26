<?php
session_start();
require 'db.php'; 

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);

    // Prepare queries to check both tables
    $queries = [
        "SELECT beis_school_id AS code, 'school' AS type FROM `{$DB_CORE}`.schools WHERE LOWER(REPLACE(REPLACE(TRIM(beis_school_id), '\n', ''), '\r', '')) = LOWER(:username) LIMIT 1",
        "SELECT office_code AS code, 'office' AS type FROM `{$DB_CORE}`.offices WHERE LOWER(REPLACE(REPLACE(TRIM(office_code), '\n', ''), '\r', '')) = LOWER(:username) LIMIT 1"
    ];

    $user = null;

    foreach ($queries as $sql) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) break; // stop if user found
    }

    if ($user) {
        $_SESSION['username'] = $user['code'];
        $_SESSION['type'] = $user['type'];
        header('Location: dashboard.php');
        exit;
    } else {
        $login_error = "User ID does not exist!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Asset Management System - Sign In</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            background: #f1f5f9;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            padding: 2rem;
            border-radius: 1rem;
            background: #ffffff;
            box-shadow: 0 6px 18px rgba(0,0,0,0.1);
        }
        .brand-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: #0f172a;
            text-align: center;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="brand-title">Sign In</div>
    <?php if($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form action="" method="POST">
        <div class="mb-3">
            <label>Office Code / School BEIS</label>
            <input type="text" class="form-control" id="username" name="username" required /><br>

            <label>Password</label>
            <input type="password" class="form-control" id="password" name="password" required />   
        </div>
        <button type="submit" class="btn btn-primary w-100">Sign In</button>
    </form>
</div>

</body>
</html>
