<?php
$current_page = basename($_SERVER['PHP_SELF']);
$dashboard_link = 'dashboard.php';

// Default sidebar state: Expanded for everyone
$sidebarClass = '';
?>
<div id="sidebar" class="<?= $sidebarClass ?>">
    <div class="brand d-flex align-items-center justify-content-between px-3 py-3">
        <a href="<?= $dashboard_link ?>" class="d-flex align-items-center text-decoration-none text-white">
            <img src="DO_logo_REVISED_FINAL.png" alt="logo" class="sidebar-logo">
        </a>
        <button id="sidebarToggleInside" class="btn btn-link text-white p-0">
            <i class="bi bi-list fs-4"></i>
        </button>
    </div>

    <nav class="nav-links">
        <a href="<?= $dashboard_link ?>" class="<?= ($current_page == 'dashboard.php') ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Dashboard">
            <i class="bi bi-speedometer2"></i> <span class="text">Dashboard</span>
        </a>
        <a href="<?= $profileLink ?? 'profile_main.php' ?>" class="<?= ($current_page == 'profile_main.php' || $current_page == 'profile_view_user.php' || $current_page == 'profile_view.php' || $current_page == 'profile_add.php') ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="<?= ($_SESSION['user']['role'] ?? '') === 'admin' ? 'Workstation Profiles' : 'Workstation Profile' ?>">
            <i class="bi bi-pc-display"></i> <span class="text"><?= ($_SESSION['user']['role'] ?? '') === 'admin' ? 'Workstation Profiles' : 'Workstation Profile' ?></span>
        </a>
        <a href="<?= $assetLink ?? 'assets_view.php' ?>" class="<?= ($current_page == 'asset_main.php' || $current_page == 'assets_view.php' || $current_page == 'asset_add.php' || $current_page == 'asset_view.php') ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="DepEd Assets">
            <i class="bi bi-box-seam"></i> <span class="text">DepEd Assets</span>
        </a>
        <a href="internet_connections.php" class="<?= ($current_page == 'internet_connections.php') ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Internet Connections">
            <i class="bi bi-wifi"></i> <span class="text">Internet Connections</span>
        </a>
        <a href="reports.php" class="<?= ($current_page == 'reports.php') ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Reports">
            <i class="bi bi-file-earmark-text"></i> <span class="text">Reports</span>
        </a>
        <?php if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin'): ?>
        <a href="password_requests.php" class="<?= ($current_page == 'password_requests.php') ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Password Requests">
            <i class="bi bi-key"></i> <span class="text">Password Requests</span>
        </a>
        <?php endif; ?>
    </nav>
    
    <div style="margin-top: auto; padding: 10px 18px 20px;">
        <?php if (!isset($logged_in) || !$logged_in): ?>
        <nav class="nav-links">
            <a href="login.php" class="<?= ($current_page == 'login.php') ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Log in">
                <i class="bi bi-person-circle"></i> <span class="text">Log in</span>
            </a>
        </nav>
        <?php else: ?>
            <div class="sidebar-user-info text-white mb-2 ps-2" style="font-weight: 600;">
                <i class="bi bi-person-circle me-2"></i><?= $username ?? 'User' ?>
            </div>
            <nav class="nav-links">
                <a href="#" onclick="confirmLogout(); return false;" class="<?= ($current_page == 'logout.php') ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Log Out">
                    <i class="bi bi-box-arrow-right"></i> <span class="text">Log Out</span>
                </a>
            </nav>
        <?php endif; ?>
    </div>
</div>
