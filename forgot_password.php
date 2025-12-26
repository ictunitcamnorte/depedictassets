<?php
session_start();
require 'db.php';
date_default_timezone_set('Asia/Manila');

// --- Create Table if not exists (Dev Helper) ---
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `{$DB_ICT}`.`password_requests` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `entity_id` VARCHAR(255) NOT NULL,
        `type` ENUM('School', 'Office') NOT NULL,
        `email` VARCHAR(255) NOT NULL,
        `status` VARCHAR(50) DEFAULT 'Pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // If permission denied, we might fail here, but usually root can do it.
}

$error_msg = '';
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $user_id = trim($_POST['user_id'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($user_id) || empty($email)) {
        $error_msg = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Invalid email format.";
    } else {
        // Check DB for ID
        $type = '';
        $found = false;

        // Check School
        $stmt_school = $pdo->prepare("SELECT school_id, beis_school_id FROM `{$DB_CORE}`.schools WHERE LOWER(REPLACE(REPLACE(TRIM(beis_school_id), '\n', ''), '\r', '')) = LOWER(?)");
        $stmt_school->execute([$user_id]);
        $school = $stmt_school->fetch(PDO::FETCH_ASSOC);

        if ($school) {
            $type = 'School';
            $found = true;
        } else {
            // Check Office
            $stmt_office = $pdo->prepare("SELECT office_id, office_code FROM `{$DB_CORE}`.offices WHERE LOWER(REPLACE(REPLACE(TRIM(office_code), '\n', ''), '\r', '')) = LOWER(?)");
            $stmt_office->execute([$user_id]);
            $office = $stmt_office->fetch(PDO::FETCH_ASSOC);

            if ($office) {
                $type = 'Office';
                $found = true;
            }
        }

        if ($found) {
            // Check for existing request in the last 48 hours
            $stmt_check = $pdo->prepare("SELECT id FROM `{$DB_ICT}`.password_requests WHERE entity_id = ? AND created_at > (NOW() - INTERVAL 48 HOUR)");
            $stmt_check->execute([$user_id]);
            
            if ($stmt_check->rowCount() > 0) {
                 $error_msg = "You have already requested a password reset in the last 48 hours. Please wait.";
            } else {
                 // Insert Request
                try {
                    $stmt_insert = $pdo->prepare("INSERT INTO `{$DB_ICT}`.password_requests (entity_id, type, email) VALUES (?, ?, ?)");
                    $stmt_insert->execute([$user_id, $type, $email]);
                    $success_msg = "Permission to request submitted. Please wait for an email to be sent to you.";
                } catch (PDOException $e) {
                    $error_msg = "Error submitting request: " . $e->getMessage();
                }
            }
        } else {
            $error_msg = "School ID or Office Code not found.";
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SDO Camarines Norte | Forgot Password</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    body {
        background-color: #0a1a4a;
        height: 100vh;
        margin: 0;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    .card-box {
        max-width: 400px;
        width: 100%;
        border-radius: 12px;
    }
</style>
</head>
<body>

<div class="card p-4 shadow-lg card-box">
    <div class="text-center mb-3">
        <img src="DO_logo_REVISED_FINAL.png" alt="Logo" style="width: 100px;">
    </div>
    <h4 class="text-center mb-3 text-dark">Request Password</h4>

    <?php if ($error_msg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>
    <?php if ($success_msg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
        <div class="text-center mt-3">
             <a href="login.php" class="btn btn-primary w-100">Back to Log In</a>
        </div>
    <?php else: ?>
    
    <form method="POST">
        <input type="hidden" name="request_reset" value="1">

        <div class="mb-3">
            <input type="text" name="user_id" class="form-control" required placeholder="School BEIS ID or Office Code">
        </div>

        <div class="mb-3">
            <input type="email" name="email" class="form-control" required placeholder="example@deped.gov.ph">
        </div>

        <button type="submit" class="btn btn-primary w-100">Submit Request</button>
        
        <div class="text-center mt-3">
            <a href="login.php" class="text-decoration-none">Back to Log In</a>
        </div>
    </form>
    <?php endif; ?>
</div>

</body>
</html>
