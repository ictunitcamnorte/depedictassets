<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SDO Camarines Norte</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { font-family:'Segoe UI',sans-serif; margin:0; min-height:100vh; display:flex; background:#f4f6f9; }

/* SIDEBAR */
/* SIDEBAR */
#sidebar { width:240px; background-color:#1f2a44; color:#fff; flex-shrink:0; display:flex; flex-direction:column; height:100vh; position:fixed; transition:width .25s ease; z-index:1050; }
#sidebar .brand { border-bottom:1px solid rgba(255,255,255,.04); flex-direction: column; gap: 10px; }
#sidebar .sidebar-logo { width: 100px; height: 100px; transition: all 0.25s ease; margin: 0 auto; }
#sidebar #sidebarToggleInside { margin: 0 auto; }
#sidebar .nav-links { padding:8px 0; display:flex; flex-direction:column; gap:4px; }
#sidebar .nav-links a { color:#dfe7f6; padding:10px 18px; display:flex; gap:10px; text-decoration:none; font-weight:600; transition:.12s; }
#sidebar .nav-links a:hover, #sidebar .nav-links a.active { background:rgba(255,255,255,.05); border-radius:6px; color:white; }
#sidebar .nav-links a.active { background:rgba(255,255,255,.2); }

/* Collapsed State */
#sidebar.collapsed { width:80px; } 
#sidebar.collapsed .sidebar-logo { width: 40px; height: 40px; }
#sidebar.collapsed .text { display:none; }
#sidebar.collapsed .sidebar-user-info { display:none; }
#sidebar.collapsed .brand { justify-content: center !important; padding: 10px 0 !important; }
#sidebar.collapsed .nav-links a { justify-content: center; }
#sidebar.collapsed #sidebarToggleInside { display: block; margin: 0 auto; }

#sidebar.collapsed .brand {
    flex-direction: column; 
    gap: 10px;
    padding: 10px 0;
}

/* TOPBAR */
#topbar { position:fixed; left:0; right:0; height:56px; background:white; border-bottom:1px solid #e6e9ef; display:flex; justify-content:space-between; align-items:center; padding:0 18px; z-index:1040; margin-left:240px; transition:margin-left .25s ease; }
#topbar.collapsed { margin-left:64px; }

/* MAIN CONTENT */
/* MAIN CONTENT */
.main-content { margin-left:240px; padding:28px; width:calc(100% - 240px); transition:margin-left .25s ease, width .25s ease; }
.main-content.collapsed { margin-left:80px; width:calc(100% - 80px); }

/* DASHBOARD CARDS */
.card-stat { 
    color:#fff; 
    padding:20px 15px; 
    border-radius:16px; 
    font-weight:600; 
    box-shadow:0 8px 24px rgba(0,0,0,0.12); 
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border: none;
    height: 100%;
}
.card-stat:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.15);
}
.card-stat .card-icon {
    font-size: 2.5rem;
    line-height: 1;
    opacity: 0.9;
}
.card-stat .card-title {
    font-size: 1rem;
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    opacity: 0.95;
    text-align: center;
}
.card-stat h2 {
    font-size: 2.5rem;
    margin: 0;
    font-weight: 800;
}
.card-blue { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); }
.card-green { background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); }
.card-yellow { background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color:#000; }

.table-custom { background:white; padding:18px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.05); }

/* Top-right user indicator */
.user-indicator .btn { background-color: #18345e; color: #fff; border: none; padding: 8px 15px; border-radius: 8px; font-weight: 600; }
.user-indicator .dropdown-menu { right: 0; left: auto; }

/* Additional Styles from Profile Page (General) */
.table-responsive { max-height:700px; overflow-y:auto; }
.btn-sm-compact { padding:.25rem .5rem; font-size:.8rem; white-space: nowrap; }

</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<!-- <?php include 'topbar.php'; ?> -->

<!-- MAIN CONTENT -->
<?php 
// Ensure $sidebarClass is available
if (!isset($sidebarClass)) {
    $sidebarClass = '';
}

// ADMIN AUTO-COLLAPSE/EXPAND LOGIC
$forceCollapse = false;
$forceExpand = false;
if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
    $page = basename($_SERVER['PHP_SELF']);
    
    // Auto-Collapse on Table Views
    if (strpos($page, 'profile_') === 0 || 
        strpos($page, 'asset') === 0 || 
        strpos($page, 'internet_connection') === 0 || 
        strpos($page, 'i_connection_') === 0) {
        
        $forceCollapse = true;
    }
    // Auto-Expand on Dashboard (Admin home)
    elseif ($page === 'dashboard.php') {
        $forceExpand = true;
    }
}
?>
<div class="main-content <?= $sidebarClass ?>" id="mainContent">
    <script>
        // Apply sidebar state immediately to prevent animation flash
        (function() {
            <?php if (isset($_SESSION['login_reset_sidebar'])): ?>
                // Force reset on login (Everyone defaults to Expanded/Big)
                localStorage.setItem('sidebarState', 'false'); 
                <?php unset($_SESSION['login_reset_sidebar']); ?>
            <?php endif; ?>

            const isCollapsed = localStorage.getItem('sidebarState');
            const sidebar = document.getElementById('sidebar');
            const main = document.getElementById('mainContent');
            
            // 1. Anti-flash: Apply stored state immediately
            if (isCollapsed === 'false') {
                if (sidebar) sidebar.classList.remove('collapsed');
                if (main) main.classList.remove('collapsed');
            } else if (isCollapsed === 'true') {
                if (sidebar) sidebar.classList.add('collapsed');
                if (main) main.classList.add('collapsed');
            }

            // 2. Auto-Collapse with Smooth Animation (Admin only)
            <?php if ($forceCollapse): ?>
                // If not already collapsed, animate it closing
                if (isCollapsed !== 'true') {
                    setTimeout(function() {
                        if (sidebar) sidebar.classList.add('collapsed');
                        if (main) main.classList.add('collapsed');
                        localStorage.setItem('sidebarState', 'true');
                    }, 50); // Short delay to allow browser to paint initial expanded state
                }
            <?php endif; ?>

            // 3. Auto-Expand with Smooth Animation (Admin only - Dashboard)
            <?php if ($forceExpand): ?>
                // If currently collapsed, animate it opening
                if (isCollapsed === 'true') {
                    setTimeout(function() {
                        if (sidebar) sidebar.classList.remove('collapsed');
                        if (main) main.classList.remove('collapsed');
                        localStorage.setItem('sidebarState', 'false');
                    }, 50); // Short delay to allow browser to paint initial collapsed state
                }
            <?php endif; ?>

        })();
    </script>
    <div class="container-fluid">
