<?php
session_start();
require 'db.php';

$login_error = '';
$logged_in = isset($_SESSION['user']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');  
    $password = trim($_POST['password'] ?? '');

    // Check for Admin specifically first
    if ($username === "Admin") {
        if ($password === "admin") {
            $_SESSION['user'] = [
                'username' => 'Admin',
                'name' => 'Administrator',
                'school_name' => '',
                'office_name' => '',
                'role' => 'admin'
            ];
            $_SESSION['login_reset_sidebar'] = true;
            header("Location: dashboard.php");
            exit;
        } else {
            $login_error = "Incorrect Password!";
        }
    } else {
        // Not Admin, check DB
        
        // CHECK BEIS SCHOOL ID (schools table)
        $stmt = $pdo->prepare("
            SELECT school_id, beis_school_id, name 
            FROM `{$DB_CORE}`.schools
            WHERE LOWER(REPLACE(REPLACE(TRIM(beis_school_id), '\n', ''), '\r', '')) = LOWER(?)
        ");
        $stmt->execute([$username]);
        $school = $stmt->fetch(PDO::FETCH_ASSOC);

        // CHECK OFFICE CODE (offices table)
        $stmt2 = $pdo->prepare("
            SELECT office_id, office_code, name
            FROM `{$DB_CORE}`.offices
            WHERE LOWER(REPLACE(REPLACE(TRIM(office_code), '\n', ''), '\r', '')) = LOWER(?)
        ");
        $stmt2->execute([$username]);
        $office = $stmt2->fetch(PDO::FETCH_ASSOC);
        
        if ($school || $office) {
            $dbPassword = null;
            $profileExists = false;

            if ($school) {
                // Check Workstation Profile for School
                $stmtCheck = $pdo->prepare("SELECT id, password FROM `{$DB_ICT}`.workstation_profiles WHERE school_id = ? LIMIT 1");
                $stmtCheck->execute([$school['school_id']]);
                $profile = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if ($profile) {
                    $profileExists = true;
                    $dbPassword = $profile['password'];
                } else {
                     $login_error = "Access Denied: No Workstation Profile found for this school.";
                }

            } else {
                // Check Workstation Profile for Office
                $stmtCheck = $pdo->prepare("SELECT id, password FROM `{$DB_ICT}`.workstation_profiles WHERE office_id = ? LIMIT 1");
                $stmtCheck->execute([$office['office_id']]);
                $profile = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if ($profile) {
                    $profileExists = true;
                    $dbPassword = $profile['password'];
                } else {
                    $login_error = "Access Denied: No Workstation Profile found for this office.";
                }
            }

            // Verify Password if profile exists
            if ($profileExists) {
                // Determine valid password (stored password or fallback to 'admin' if empty/null for legacy support if desired, strict otherwise)
                // User instruction implies using the DB password.
                // NOTE: Passwords in DB are plain text per previous turn.
                
                $validPassword = (string)$dbPassword; // cast to string ensuring comparison works

                if ($password === $validPassword) {
                     // SET SESSION
                     if ($school) {
                        $_SESSION['user'] = [
                            'type' => 'school',
                            'school_id' => $school['school_id'],
                            'beis_school_id' => $school['beis_school_id'],
                            'school_name' => $school['name'],
                            'role' => 'user'
                        ];
                     } else {
                        $_SESSION['user'] = [
                            'type' => 'office',
                            'office_id' => $office['office_id'],
                            'office_code' => $office['office_code'],
                            'office_name' => $office['name'],
                            'role' => 'user'
                        ];
                     }
                     $_SESSION['login_reset_sidebar'] = true;
                     header("Location: dashboard.php");
                     exit;

                } else {
                    $login_error = "Incorrect Password!";
                }
            }

        } else {
            $login_error = "User ID does not exist!";
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SDO Camarines Norte | Log In</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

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
    .fade-out {
        opacity: 0;
        transition: opacity 1s ease-in-out;
    }
</style>

</head>
<body>

<div class="card p-4 shadow-lg login-card">
    <div class="text-center mb-3">
        <img src="DO_logo_REVISED_FINAL.png" alt="Logo" style="width: 100px;">
    </div>
    <h4 class="text-center mb-3 text-dark">Log In</h4>

    <?php if ($login_error): ?>
        <div class="alert alert-danger" id="loginAlert"><?= $login_error ?></div>
        <script>
            setTimeout(function() {
                var alert = document.getElementById('loginAlert');
                if (alert) {
                    alert.classList.add('fade-out');
                    setTimeout(function() {
                        alert.style.display = 'none'; 
                    }, 1000); // wait for fade out to finish
                }
            }, 1500);
        </script>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="login" value="1">

        <div class="mb-3">
            <input type="text" 
                   name="username" 
                   class="form-control" 
                   placeholder="User ID" 
                   value="<?= htmlspecialchars($username ?? '') ?>"
                   required>
        </div>

        <div class="mb-3 input-group">
            <input type="password" 
                   name="password" 
                   id="password"
                   class="form-control border-end-0" 
                   placeholder="Password" 
                   value="<?= htmlspecialchars($password ?? '') ?>"
                   required>
            <span class="input-group-text bg-white border-start-0" id="togglePassword" style="cursor: pointer;">
                <i class="fa fa-eye-slash"></i>
            </span>
        </div>

        <button type="submit" class="btn btn-primary w-100">Log In</button>

        <div class="text-center mt-3">
            <a href="forgot_password.php" class="text-decoration-none">Forgot Password?</a>
        </div>
    </form>


</div>

<script>
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');

    togglePassword.addEventListener('click', function (e) {
        // toggle the type attribute
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        // toggle the eye slash icon
        this.querySelector('i').classList.toggle('fa-eye-slash');
        this.querySelector('i').classList.toggle('fa-eye');
    });

    // Prevent form resubmission on refresh
    if ( window.history.replaceState ) {
        window.history.replaceState( null, null, window.location.href );
    }

    // Sidebar state is now handled by role-based defaults in header/sidebar

</script>

</body>
</html>
