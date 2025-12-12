<?php
session_start();
require 'db.php';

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

// --- COUNT WORKSTATION PROFILES BASED ON LOGIN ---
try {
    if ($userRole === 'admin') {
        // Admin sees all
        $stmtProfiles = $pdo->query("SELECT COUNT(id) AS total FROM depedcn_ict_db.workstation_profiles");
        $totalProfiles = $stmtProfiles->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } else {
        // Filter by school or office
        $query = "SELECT COUNT(a.id) AS total FROM depedcn_ict_db.workstation_profiles a
                  LEFT JOIN depedcn_core_alpha_db.schools s ON a.school_id = s.school_id
                  LEFT JOIN depedcn_core_alpha_db.offices o ON a.office_id = o.office_id
                  WHERE 1=0"; // default none

        $params = [];

        if (!empty($userSchool)) {
            $query = "SELECT COUNT(a.id) AS total
                      FROM depedcn_ict_db.workstation_profiles a
                      LEFT JOIN depedcn_core_alpha_db.schools s ON a.school_id = s.school_id
                      WHERE s.name = :school";
            $params['school'] = $userSchool;
        } elseif (!empty($userOffice)) {
            $query = "SELECT COUNT(a.id) AS total
                      FROM depedcn_ict_db.workstation_profiles a
                      LEFT JOIN depedcn_core_alpha_db.offices o ON a.office_id = o.office_id
                      WHERE o.name = :office";
            $params['office'] = $userOffice;
        }

        $stmtProfiles = $pdo->prepare($query);
        $stmtProfiles->execute($params);
        $totalProfiles = $stmtProfiles->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    }
} catch (PDOException $e) {
    $totalProfiles = 0;
    error_log("Workstation profiles count error: " . $e->getMessage());
}

// --- FETCH LOGGED-IN USER PROFILE ID ---
$profileID = null;

if ($logged_in && $userRole !== 'admin') {
    try {
        if (!empty($userSchool)) {
            $stmt = $pdo->prepare("SELECT a.id 
                                   FROM depedcn_ict_db.workstation_profiles a
                                   LEFT JOIN depedcn_core_alpha_db.schools s ON a.school_id = s.school_id
                                   WHERE s.name = :school LIMIT 1");
            $stmt->execute(['school' => $userSchool]);
            $profileID = $stmt->fetchColumn();
        } elseif (!empty($userOffice)) {
            $stmt = $pdo->prepare("SELECT a.id 
                                   FROM depedcn_ict_db.workstation_profiles a
                                   LEFT JOIN depedcn_core_alpha_db.offices o ON a.office_id = o.office_id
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
    $profileLink = 'profile_main_user.php';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DepEd ICT Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { font-family:'Segoe UI',sans-serif; margin:0; min-height:100vh; display:flex; background:#f4f6f9; }

/* SIDEBAR */
#sidebar { width:240px; background-color:#1f2a44; color:#fff; flex-shrink:0; display:flex; flex-direction:column; height:100vh; position:fixed; transition:width .25s ease; z-index:1050; }
#sidebar .brand { display:flex; align-items:center; gap:8px; padding:14px 18px; border-bottom:1px solid rgba(255,255,255,.04); }
#sidebar .brand img { width:36px; height:36px; }
#sidebar .brand .title { font-weight:700; font-size:1rem; }
#sidebar .nav-links { padding:8px 0; display:flex; flex-direction:column; gap:4px; }
#sidebar .nav-links a { color:#dfe7f6; padding:10px 18px; display:flex; gap:10px; text-decoration:none; font-weight:600; transition:.12s; }
#sidebar .nav-links a:hover { background:rgba(255,255,255,.05); border-radius:6px; color:white; }
#sidebar.collapsed { width:64px; }
#sidebar.collapsed .text, #sidebar.collapsed .brand .title { display:none; }

/* TOPBAR */
#topbar { position:fixed; left:0; right:0; height:56px; background:white; border-bottom:1px solid #e6e9ef; display:flex; justify-content:space-between; align-items:center; padding:0 18px; z-index:1040; margin-left:240px; transition:margin-left .25s ease; }
#topbar.collapsed { margin-left:64px; }

/* MAIN CONTENT */
.main-content { margin-left:240px; padding:78px 28px 28px; width:calc(100% - 240px); transition:margin-left .25s ease, width .25s ease; }
.main-content.collapsed { margin-left:64px; width:calc(100% - 64px); }

/* DASHBOARD CARDS */
.card-stat { color:#fff; padding:20px; border-radius:12px; text-align:center; font-weight:600; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.card-blue { background:#007bff; }
.card-green { background:#28a745; }
.card-yellow { background:#ffc107; color:#000; }

.table-custom { background:white; padding:18px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.05); }

/* Top-right user indicator */
.user-indicator .btn { background-color: #18345e; color: #fff; border: none; padding: 8px 15px; border-radius: 8px; font-weight: 600; }
.user-indicator .dropdown-menu { right: 0; left: auto; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<div id="sidebar">
    <?php
$dashboard_link = ($_SESSION['user']['role'] ?? '') === 'admin' ? 'dashboard_admin.php' : 'dashboard.php';
?>
<a href="<?= $dashboard_link ?>" class="brand" style="text-decoration: none; color: inherit;">
    <img src="depedlogo-removebg-preview.png" alt="logo">
    <div class="title">DepEd ICT</div>
</a>

<nav class="nav-links">
    <a href="<?= $profileLink ?>">
        <i class="bi bi-pc-display"></i> <span class="text">Workstation Profile</span>
    </a>
    <a href="assets.php"><i class="bi bi-box-seam"></i> <span class="text">DepEd Assets</span></a>
    <a href="internet_connections.php"><i class="bi bi-wifi"></i> <span class="text">Internet Connections</span></a>
    <?php if (!$logged_in): ?>
    <a href="login.php"><i class="bi bi-person-circle"></i> <span class="text">Log in</span></a>
    <?php endif; ?>
</nav>
</div>

<!-- TOPBAR -->
<header id="topbar" class="d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center">
        <button id="sidebarToggleSmall" class="btn btn-sm btn-light me-2" style="font-weight:700;">☰</button>
        <span class="page-title" style="font-size:14px; font-weight:700;"> DASHBOARD </span>
    </div>

    <div class="user-indicator dropdown">
        <button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <?= $username ?>
        </button>
        <?php if ($logged_in): ?>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
        </ul>
        <?php endif; ?>
    </div>
</header>

<!-- MAIN CONTENT -->
<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <h2 class="mb-4">Dashboard Overview</h2>

        <!-- Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card-stat card-blue">
                    Total Workstation Profile <h2><?= $totalProfiles ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-stat card-green">
                    Total DepEd Assets <h2>1</h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-stat card-yellow">
                    Total Internet Connections <h2>3</h2>
                </div>
            </div>
        </div>

        <!-- Cleaner Ratings -->
        <div class="table-custom mb-4">
            <h4>Cleaner Ratings</h4>
            <table class="table">
                <thead>
                    <tr><th>Cleaner</th><th>Rating</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <tr><td>Darrel Bustamante</td><td>4.55</td><td>Excellent</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Upcoming Schedules -->
        <div class="table-custom">
            <h4>Upcoming Schedules</h4>
            <table class="table">
                <thead>
                    <tr><th>Cleaner</th><th>Date</th><th>Location</th></tr>
                </thead>
                <tbody>
                    <tr><td>Darrel Bustamante</td><td>Dec 01, 2025</td><td>Ground Floor - main Building</td></tr>
                    <tr><td>Darrel Bustamante</td><td>Dec 02, 2025</td><td>Ground Floor - main Building</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
    const sidebar = document.getElementById('sidebar');
    const topbar = document.getElementById('topbar');
    const main = document.getElementById('mainContent');

    document.getElementById('sidebarToggleSmall').addEventListener('click', function(){
        sidebar.classList.toggle('collapsed');
        topbar.classList.toggle('collapsed');
        main.classList.toggle('collapsed');
    });
})();
</script>
</body>
</html>
