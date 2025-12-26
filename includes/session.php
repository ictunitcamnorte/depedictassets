<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require __DIR__ . '/../db.php';
date_default_timezone_set('Asia/Manila');

// Detect if user is logged in
$logged_in = isset($_SESSION['user']);

$userRole   = $_SESSION['user']['role'] ?? '';
$userSchool = $_SESSION['user']['school_name'] ?? '';
$userOffice = $_SESSION['user']['office_name'] ?? '';
$userName   = $_SESSION['user']['username'] ?? '';

$username = ''; // REMOVE GUEST completely

if ($logged_in) {

    // If admin -> always show Admin
    if ($userRole === 'admin' || $userName === 'Admin') {
        $username = "Admin";
    }

    // If regular user with school
    elseif (!empty($userSchool)) {
        $username = htmlspecialchars($userSchool);
    }

    // If regular user with office
    elseif (!empty($userOffice)) {
        $username = htmlspecialchars($userOffice);
    }

    // Fallback for logged-in regular users with missing fields
    else {
        $username = "User";
    }
}


// --- FETCH LOGGED-IN USER PROFILE ID ---
$profileID = null;

if ($logged_in && $userRole !== 'admin') {
    try {
        if (!empty($userSchool)) {
            $stmt = $pdo->prepare("SELECT a.id 
                                   FROM depedcn_ict_db.workstation_profiles a
                                    LEFT JOIN $DB_CORE.schools s ON a.school_id = s.school_id
                                   WHERE s.name = :school LIMIT 1");
            $stmt->execute(['school' => $userSchool]);
            $profileID = $stmt->fetchColumn();
        } elseif (!empty($userOffice)) {
            $stmt = $pdo->prepare("SELECT a.id 
                                   FROM depedcn_ict_db.workstation_profiles a
                                   LEFT JOIN $DB_CORE.offices o ON a.office_id = o.office_id
                                   WHERE o.name = :office LIMIT 1");
            $stmt->execute(['office' => $userOffice]);
            $profileID = $stmt->fetchColumn();
        }
    } catch (PDOException $e) {
        error_log("Failed to fetch user profile ID: " . $e->getMessage());
        $profileID = null;
    }
}

// Determine sidebar link for Workstation Profile
if (!$logged_in) {
    $profileLink = 'login.php';
} elseif ($userRole === 'admin') {
    $profileLink = 'profile_main.php';
} elseif ($profileID) {
    $profileLink = 'profile_view_user.php?id=' . $profileID;
} else {
    $profileLink = 'dashboard.php';
}

// Determine sidebar link for DepEd Asset
// Determine sidebar link for DepEd Asset
// We use a wrapper page to keep the sidebar visible
$assetBasePath = './';

if (!$logged_in) {
    $assetLink = 'login.php';
} elseif ($userRole === 'admin') {
    $assetLink = 'assets_view.php';
} elseif ($profileID) {
    $assetLink = 'assets_view.php?id=' . $profileID;
} else {
    $assetLink = 'assets_view.php';
}
?>
