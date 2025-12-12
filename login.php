<?php
session_start();
require 'db.php';

$login_error = '';
$logged_in = isset($_SESSION['user']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');  
    $password = trim($_POST['password'] ?? '');

    // =====================
// BUILT-IN ADMIN ACCOUNT
// =====================
if ($username === "Admin" && $password === "admin") {

    $_SESSION['user'] = [
        'username' => 'Admin',
        'name' => 'Administrator',
        'school_name' => '',
        'office_name' => '',
        'role' => 'admin'
    ];

    header("Location: dashboard_admin.php");
    exit;
}
    // Password must be "admin"
    if ($password !== 'admin') {
        $login_error = "Invalid password!";
    } else {

        // CHECK BEIS SCHOOL ID (schools table)
        $stmt = $pdo->prepare("
            SELECT school_id, beis_school_id, name 
            FROM depedcn_core_alpha_db.schools
            WHERE beis_school_id = ?
        ");
        $stmt->execute([$username]);
        $school = $stmt->fetch(PDO::FETCH_ASSOC);

        // CHECK OFFICE CODE (offices table)
        $stmt2 = $pdo->prepare("
            SELECT office_id, office_code, name
            FROM depedcn_core_alpha_db.offices
            WHERE office_code = ?
        ");
        $stmt2->execute([$username]);
        $office = $stmt2->fetch(PDO::FETCH_ASSOC);

        // LOGIN SUCCESS – SCHOOL
        if ($school) {

            $_SESSION['user'] = [
                'type' => 'school',
                'school_id' => $school['school_id'],
                'beis_school_id' => $school['beis_school_id'],
                'school_name' => $school['name']
            ];

            header("Location: dashboard.php");
            exit;
        }

        // LOGIN SUCCESS – OFFICE
        if ($office) {

            $_SESSION['user'] = [
                'type' => 'office',
                'office_id' => $office['office_id'],
                'office_code' => $office['office_code'],
                'office_name' => $office['name']
            ];

            header("Location: dashboard.php");
            exit;
        }


        // NO MATCH FOUND
        $login_error = "Invalid Username or Password!";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DepEd ICT Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body {
        background-color: #0a1a4a;      /* Dark Blue Background */
        height: 100vh;
        margin: 0;
        display: flex;
        justify-content: center;
        align-items: center;           /* Centers Login Box */
    }
    .login-card {
        max-width: 400px;
        width: 100%;
        border-radius: 12px;
    }
</style>

</head>
<body>

<div class="card p-4 shadow-lg login-card">
    <h4 class="text-center mb-3 text-dark">Sign in to start your session</h4>

    <?php if ($login_error): ?>
        <div class="alert alert-danger"><?= $login_error ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="login" value="1">

        <div class="mb-3">
            <input type="text" 
                   name="username" 
                   class="form-control" 
                   placeholder="Enter Username" 
                   required>
        </div>

        <div class="mb-3">
            <input type="password" 
                   name="password" 
                   class="form-control" 
                   placeholder="Enter Password" 
                   required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Log in</button>
    </form>

    <div class="mt-3 text-center">
        <a href="forgot_password.php">Forgot Password?</a>
    </div>
</div>

</body>
</html>
