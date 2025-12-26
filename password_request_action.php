<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    $_SESSION['message'] = "Unauthorized Access";
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = $_POST['request_id'] ?? null;
    $action = $_POST['action'] ?? null;

    if ($request_id && ($action === 'Approve' || $action === 'Disapprove')) {
        try {
            // Check if column updated_at exists, if not add it (Migration Hack)
            try {
                $pdo->query("SELECT updated_at FROM `{$DB_ICT}`.password_requests LIMIT 1");
            } catch (PDOException $e) {
                $pdo->exec("ALTER TABLE `{$DB_ICT}`.password_requests ADD COLUMN `updated_at` DATETIME DEFAULT NULL");
            }

            $current_status = 'Pending';
            if ($action === 'Approve') {
                $current_status = 'Approved';
                // Note: Email is sent via frontend JS opening a window, backend just records the approval
            } elseif ($action === 'Disapprove') {
                $current_status = 'Disapproved';
            }

            $stmt = $pdo->prepare("UPDATE `{$DB_ICT}`.password_requests SET status = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$current_status, $request_id])) {
                $_SESSION['message'] = "Request marked as " . $current_status;
            } else {
                $_SESSION['message'] = "Failed to update request.";
            }

        } catch (PDOException $e) {
            $_SESSION['message'] = "Error: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "Invalid Request";
    }
}

header("Location: password_requests.php");
exit;
