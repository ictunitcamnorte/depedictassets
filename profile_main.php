<?php 
session_start();
require 'db.php'; 

// LOGIN-BASED FILTERING
$logged_in = isset($_SESSION['user']);
$limit_school = $_SESSION['user']['school_name'] ?? '';
$limit_office = $_SESSION['user']['office_name'] ?? '';

// USER INDICATOR LOGIC
$userRole   = $_SESSION['user']['role'] ?? '';
$userNameRaw = $_SESSION['user']['username'] ?? '';
$username = '';

if ($logged_in) {
    if ($userRole === 'admin' || $userNameRaw === 'Admin') {
        $username = "Admin";
    } elseif (!empty($limit_school)) {
        $username = htmlspecialchars($limit_school);
    } elseif (!empty($limit_office)) {
        $username = htmlspecialchars($limit_office);
    } else {
        $username = "User";
    }
}

?>
<!doctype html>
 <html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Workstation Profiles</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" />
<script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
<style>
body { font-family: 'Segoe UI', sans-serif; margin:0; min-height:100vh; display:flex; background:#f4f6f9; }
#sidebar { width:240px; background-color:#1f2a44; color:#fff; flex-shrink:0; display:flex; flex-direction:column; height:100vh; position:fixed; transition: width .25s ease; z-index:1050; }
#sidebar .brand { display:flex; align-items:center; gap:8px; padding:14px 18px; border-bottom:1px solid rgba(255,255,255,.04); }
#sidebar .brand img { width:36px; height:36px; border-radius:4px; }
#sidebar .brand .title { font-weight:700; font-size:1rem; color:#fff; }
#sidebar .nav-links { padding:8px 0; display:flex; flex-direction:column; gap:4px; }
#sidebar .nav-links a { color:#dfe7f6; padding:10px 18px; display:flex; gap:10px; align-items:center; text-decoration:none; font-weight:600; transition: background .12s ease; }
#sidebar .nav-links a:hover { background: rgba(255,255,255,0.03); border-radius:6px; color:#fff; }
#sidebar.collapsed { width:64px; }
#sidebar.collapsed .text, #sidebar.collapsed .brand .title { display:none; }

#topbar { position: fixed; left:0; right:0; height:56px; background:#fff; border-bottom:1px solid #e6e9ef; display:flex; align-items:center; justify-content:space-between; padding:0 18px; z-index:1040; margin-left:240px; transition: margin-left .25s ease; }
#topbar.collapsed { margin-left:64px; }
.main-content { margin-left:240px; padding:78px 28px 28px; transition: margin-left .25s ease; width:calc(100% - 240px); }
.main-content.collapsed { margin-left:64px; width:calc(100% - 64px); }

.table-responsive { max-height:700px; overflow-y:auto; }
#mainTable { width:100% !important; table-layout:fixed; border-collapse:separate; border-spacing:0; }
#mainTable td { word-wrap:break-word; white-space:normal; vertical-align:middle !important; text-align:center !important; }
#mainTable th { vertical-align:middle !important; text-align:center !important; }
.sticky-table-header th { position:sticky; top:0; background-color:#034f8a !important; color:white; z-index:20; }
.btn-sm-compact { padding:.25rem .5rem; font-size:.8rem; white-space: nowrap; }

/* User Indicator */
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
    </a>
    <nav class="nav-links">
        <a href="profile_main.php"><i class="bi bi-pc-display"></i><span class="text">Workstation Profiles</span></a>
        <a href="assets.php"><i class="bi bi-box-seam"></i><span class="text">DepEd Assets</span></a>
        <a href="internet_connections.php"><i class="bi bi-wifi"></i><span class="text">Internet Connections</span></a>
        <?php if (!$logged_in): ?>
            <a href="login.php"><i class="bi bi-person-circle"></i><span class="text">Log in</span></a>
        <?php endif; ?>
    </nav>
</div>

<!-- TOPBAR -->
<header id="topbar">
    <div class="d-flex align-items-center">
        <button id="sidebarToggleSmall" class="btn btn-sm btn-light me-2" style="font-weight:700;"> ☰ </button>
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
<?php include('message.php'); ?>
<div class="card mt-1">
    <div class="card-header d-flex align-items-center">
        <h2 class="mb-0">Workstation Profile List</h2>
        <?php if ($logged_in): ?>
            <a href="profile_add.php" class="btn btn-primary ms-auto">Add Profile</a>
        <?php endif; ?>
    </div>
    <div class="card-body">

        <!-- FILTER FORM -->
        <form method="GET" class="mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <select name="filter" id="filterSelect" class="form-select" required>
                        <option value="" disabled selected hidden>Select Filter</option>
                        <option value="head" <?= ($_GET['filter'] ?? '') == 'head' ? 'selected' : '' ?>>Head Name</option>
                        <option value="school" <?= ($_GET['filter'] ?? '') == 'school' ? 'selected' : '' ?>>School Name</option>
                        <option value="beis" <?= ($_GET['filter'] ?? '') == 'beis' ? 'selected' : '' ?>>BEIS School ID</option>
                        <option value="office" <?= ($_GET['filter'] ?? '') == 'office' ? 'selected' : '' ?>>Office Name</option>
                        <option value="code" <?= ($_GET['filter'] ?? '') == 'code' ? 'selected' : '' ?>>Office Code</option>
                        <option value="municipality" <?= ($_GET['filter'] ?? '') == 'municipality' ? 'selected' : '' ?>>Municipality</option>
                    </select>
                </div>

                <div class="col-md-5 d-none" id="searchControls">
                    <select id="dynamicDropdown" name="keyword" class="form-select d-none"></select>
                    <input type="text" id="searchBox" name="keyword" class="form-control" placeholder="Enter search keyword…" value="<?= htmlspecialchars($_GET['keyword'] ?? '') ?>">
                </div>

                <div class="col-md-3 d-flex gap-2 d-none" id="actionButtons">
                    <button class="btn btn-success w-50" type="submit">Search</button>
                    <a href="profile_main.php" class="btn btn-secondary w-50">Reset</a>
                </div>
            </div>
        </form>

        <!-- TABLE -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="mainTable">
                <thead class="sticky-table-header">
                    <tr>
                        <th>Head Name</th>
                        <th>School Name</th>
                        <th>BEIS School ID</th>
                        <th>Office Name</th>
                        <th>Office Code</th>
                        <th>Municipality</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $searchQuery = "";
                $params = [];
                $selectedFilter = $_GET['filter'] ?? '';
                $keywordInput   = $_GET['keyword'] ?? '';

                switch ($selectedFilter) {
                    case "head":
                        $searchQuery = "WHERE LOWER(TRIM(a.head_id)) LIKE LOWER(TRIM(:keyword))";
                        $params['keyword'] = "%" . trim($keywordInput) . "%";
                        break;
                    case "school":
                        $searchQuery = "WHERE s.name LIKE :keyword";
                        $params['keyword'] = "%" . $keywordInput . "%";
                        break;
                    case "beis":
                        $searchQuery = "WHERE s.beis_school_id LIKE :keyword";
                        $params['keyword'] = "%" . $keywordInput . "%";
                        break;
                    case "office":
                        $searchQuery = "WHERE o.name LIKE :keyword";
                        $params['keyword'] = "%" . $keywordInput . "%";
                        break;
                    case "code":
                        $searchQuery = "WHERE o.office_code LIKE :keyword";
                        $params['keyword'] = "%" . $keywordInput . "%";
                        break;
                    case "municipality":
                        $searchQuery = "WHERE LOWER(TRIM(a.municipality)) LIKE LOWER(TRIM(:keyword))";
                        $params['keyword'] = "%" . trim($keywordInput) . "%";
                        break;
                }

                $sql = "
                    SELECT 
                        a.id,
                        a.head_id,
                        s.name AS school_name,
                        o.name AS office_name,
                        s.beis_school_id,
                        o.office_code,
                        a.municipality
                    FROM depedcn_ict_db.workstation_profiles a
                    LEFT JOIN depedcn_core_alpha_db.schools s ON a.school_id = s.school_id
                    LEFT JOIN depedcn_core_alpha_db.offices o ON a.office_id = o.office_id
                    $searchQuery
                    ORDER BY a.head_id ASC
                ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($profiles)) {
                    echo '<tr><td colspan="7" class="text-center text-muted py-4">No records found.</td></tr>';
                } else {
                    foreach ($profiles as $profile) {
                        echo "<tr>
                            <td>" . htmlspecialchars($profile['head_id'] ?? '--------') . "</td>
                            <td>" . htmlspecialchars($profile['school_name'] ?? '--------') . "</td>
                            <td>" . htmlspecialchars($profile['beis_school_id'] ?? '--------') . "</td>
                            <td>" . htmlspecialchars($profile['office_name'] ?? '--------') . "</td>
                            <td>" . htmlspecialchars($profile['office_code'] ?? '--------') . "</td>
                            <td>" . htmlspecialchars($profile['municipality'] ?? '--------') . "</td>
                            <td>
                                <div class='d-flex justify-content-center gap-2'>
                                    <a href='profile_view.php?id=" . urlencode($profile['id']) . "' class='btn btn-sm btn-info px-3 btn-sm-compact'>View</a>
                                    <a href='qr_generate.php?id=" . urlencode($profile['id']) . "' class='btn btn-sm btn-dark px-3 btn-sm-compact'>QR Code</a>
                                    <form action='code.php' method='POST' class='d-inline'>
                                        <button type='submit' name='delete_profile' value='" . htmlspecialchars($profile['id']) . "' class='btn btn-sm btn-danger px-3 btn-sm-compact' onclick='return confirm(\"Are you sure?\")'>Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>";
                    }
                }
                ?>
                </tbody>
            </table>
        </div>

    </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar toggle
(function(){
    const sidebar = document.getElementById('sidebar');
    const topbar = document.getElementById('topbar');
    const mainContent = document.getElementById('mainContent');
    const sidebarToggleSmall = document.getElementById('sidebarToggleSmall');
    sidebarToggleSmall?.addEventListener('click', function(){
        sidebar.classList.toggle('collapsed');
        topbar.classList.toggle('collapsed');
        mainContent.classList.toggle('collapsed');
    });
})();

// Dynamic search controls
const filterSelect = document.getElementById("filterSelect");
const searchControls = document.getElementById("searchControls");
const actionButtons = document.getElementById("actionButtons");
const dynamicDropdown = document.getElementById("dynamicDropdown");
const searchBox = document.getElementById("searchBox");

function toggleSearchControls(){
    if(filterSelect.value !== ""){
        searchControls.classList.remove("d-none");
        actionButtons.classList.remove("d-none");
    } else {
        searchControls.classList.add("d-none");
        actionButtons.classList.add("d-none");
    }
}
toggleSearchControls();
filterSelect.addEventListener("change", toggleSearchControls);

function setupFilterDropdown(initialLoad=false){
    const filter = filterSelect.value;
    dynamicDropdown.innerHTML = "";
    dynamicDropdown.classList.add("d-none");
    searchBox.classList.remove("d-none");
    searchBox.setAttribute("name", "keyword");
    if(!filter) return;
    fetch("filter_loader.php?filter="+filter)
    .then(response => response.json())
    .then(data => {
        if(data.length>0){
            dynamicDropdown.classList.remove("d-none");
            searchBox.classList.add("d-none");
            searchBox.removeAttribute("name");
            dynamicDropdown.setAttribute("name","keyword");
            dynamicDropdown.innerHTML = `<option value="" disabled selected>Select option</option>`;
            data.forEach(item=>{
                let selected = (initialLoad && item===searchBox.value)?"selected":"";
                dynamicDropdown.innerHTML += `<option value="${item}" ${selected}>${item}</option>`;
            });
        } else {
            if(initialLoad) searchBox.value = "<?= htmlspecialchars($_GET['keyword'] ?? '') ?>";
            searchBox.setAttribute("name","keyword");
        }
    });
}
<?php if(!empty($_GET['keyword'])): ?>
document.addEventListener("DOMContentLoaded", function(){ setupFilterDropdown(true); });
<?php endif; ?>
filterSelect.addEventListener("change", ()=>{ setupFilterDropdown(false); });
</script>
</body>
</html>
