<?php
require 'db.php';
session_start();


if (!isset($_GET['id'])) {
    $_SESSION['message'] = "Error: Profile ID not provided.";
    header("Location: profile_main_user.php");
    exit;
}

$id = $_GET['id'];

// --- DASHBOARD USER LOGIC ---
$logged_in = isset($_SESSION['user']);
$userRole   = $_SESSION['user']['role'] ?? '';
$userSchool = $_SESSION['user']['school_name'] ?? '';
$userOffice = $_SESSION['user']['office_name'] ?? '';
$userNameRaw   = $_SESSION['user']['username'] ?? '';
$username = '';

if ($logged_in) {
    if ($userRole === 'admin' || $userNameRaw === 'Admin') {
        $username = "Admin";
    } elseif (!empty($userSchool)) {
        $username = htmlspecialchars($userSchool);
    } elseif (!empty($userOffice)) {
        $username = htmlspecialchars($userOffice);
    } else {
        $username = "User";
    }
}

// --- FETCH LOGGED-IN USER PROFILE ID (FOR SIDEBAR) ---
$profileID = null;
if ($logged_in && $userRole !== 'admin') {
    try {
        if (!empty($userSchool)) {
            $stmt = $pdo->prepare("SELECT a.id FROM depedcn_ict_db.workstation_profiles a LEFT JOIN depedcn_core_alpha_db.schools s ON a.school_id = s.school_id WHERE s.name = :school LIMIT 1");
            $stmt->execute(['school' => $userSchool]);
            $profileID = $stmt->fetchColumn();
        } elseif (!empty($userOffice)) {
            $stmt = $pdo->prepare("SELECT a.id FROM depedcn_ict_db.workstation_profiles a LEFT JOIN depedcn_core_alpha_db.offices o ON a.office_id = o.office_id WHERE o.name = :office LIMIT 1");
            $stmt->execute(['office' => $userOffice]);
            $profileID = $stmt->fetchColumn();
        }
    } catch (PDOException $e) { /* ignore */ }
}

// Sidebar link logic
if (!$logged_in) {
    $profileLink = 'login.php';
} elseif ($userRole === 'admin') {
    $profileLink = 'profile_main.php';
} elseif ($profileID) {
    $profileLink = 'profile_view_user.php?id=' . $profileID;
} else {
    $profileLink = 'profile_main_user.php';
}

// ✅ Fetch record
try {
    $sql = "
        SELECT 
            a.id,
            s.name AS school_name,
            s.beis_school_id,
            o.name AS office_name,
            o.office_code,
            a.gps_longitude,
            a.gps_latitude,
            a.municipality,
            a.barangay,
            a.address,
            a.head_id,
            a.contact_no1,
            a.contact_no2,
            a.enrollment,
            a.num_classrooms,
            a.num_teachers,
            a.uacs,
            a.support_network,
            a.support_bandwidth,
            a.transactions
        FROM depedcn_ict_db.workstation_profiles a
        LEFT JOIN depedcn_core_alpha_db.schools s ON a.school_id = s.school_id
        LEFT JOIN depedcn_core_alpha_db.offices o ON a.office_id = o.office_id
        WHERE a.id = :id
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        $_SESSION['message'] = "Profile not found.";
        header("Location: profile_main_user.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['message'] = "Database Error: " . $e->getMessage();
    header("Location: profile_main_user.php");
    exit;
}

// ✅ Handle update
if (isset($_POST['save_edit'])) {
    try {
        // Logic to prevent foreign key conflict
        $school_id = !empty($_POST['school_id']) ? $_POST['school_id'] : null;
        $office_id = !empty($_POST['office_id']) ? $_POST['office_id'] : null;

        // If an Office is selected, clear the school fields
        if (!empty($office_id)) {
            $school_id = null;
            $_POST['beis_school_id'] = null;
        }
            // --- EXISTING ACCOUNT CHECK ---
        $checkSql = "
            SELECT id FROM depedcn_ict_db.workstation_profiles
            WHERE 
                (school_id = :school_id OR office_id = :office_id)
                AND id != :id
            LIMIT 1
        ";
        $stmtCheck = $pdo->prepare($checkSql);
        $stmtCheck->execute([
            ':school_id' => $school_id,
            ':office_id' => $office_id,
            ':id' => $id
        ]);
        $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $_SESSION['message'] = "Error: A profile with the selected school or office already exists.";
            header("Location: {$_SERVER['PHP_SELF']}?id=$id");
            exit;
        }
        $update = $pdo->prepare("
        UPDATE depedcn_ict_db.workstation_profiles 
        SET 
            school_id = :school_id,
            beis_school_id = :beis_school_id,
            office_id = :office_id,
            gps_latitude = :gps_latitude,
            gps_longitude = :gps_longitude,
            municipality = :municipality,
            barangay = :barangay,
            address = :address,
            head_id = :head_id,
            contact_no1 = :contact_no1,
            contact_no2 = :contact_no2,
            enrollment = :enrollment,
            num_classrooms = :num_classrooms,
            num_teachers = :num_teachers,
            uacs = :uacs,
            support_network = :support_network,
            support_bandwidth = :support_bandwidth,
            transactions = :transactions
        WHERE id = :id
    ");

        $update->execute([
            ':school_id' => $school_id,
            ':beis_school_id' => $_POST['beis_school_id'] ?: null,
            ':office_id' => $office_id,
            ':gps_latitude' => $_POST['gps_latitude'],
            ':gps_longitude' => $_POST['gps_longitude'],
            ':municipality' => $_POST['municipality'],
            ':barangay' => $_POST['barangay'],
            ':address' => $_POST['address'],
            ':head_id' => $_POST['head_id'],
            ':contact_no1' => $_POST['contact_no1'],
            ':contact_no2' => $_POST['contact_no2'],
            ':enrollment' => $_POST['enrollment'],
            ':num_classrooms' => $_POST['num_classrooms'],
            ':num_teachers' => $_POST['num_teachers'],
            ':uacs' => $_POST['uacs'],
            ':support_network' => isset($_POST['support_network']) ? 1 : 0,
            ':support_bandwidth' => isset($_POST['support_bandwidth']) ? 1 : 0,
            ':transactions' => $_POST['transactions'],
            ':id' => $id
        ]);

        $_SESSION['message'] = "Profile updated successfully.";

        // 🔥 Reload SAME PAGE instead of going back to view page
        header("Location: {$_SERVER['PHP_SELF']}?id=$id&edit=1");
        exit;

    } catch (PDOException $e) {
        $_SESSION['message'] = "Update failed: " . $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profile Details</title>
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

    /* Your custom specific styles */
    .row { margin-bottom: 0.4rem !important; }
    label { margin-bottom: 2px !important; }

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
    <?php include('message.php'); ?>
    <div class="card shadow">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Profile Details</h2>
            <div>
                <button type="button" id="editBtn" class="btn btn-warning me-2">Edit</button>
                <a href="javascript:history.back()" class="btn btn-primary float-end">Back</a>
            </div>
        </div>

        <form method="POST">
        <div class="card-body">

<!-- SCHOOL / BEIS / OFFICE SECTION -->
<div class="row mb-3">

    <!-- SCHOOL -->
    <div class="col-md-6">
        <label class="form-label fw-bold">School Name</label>

        <!-- View mode -->
        <input 
            type="text" 
            id="school_text"
            class="form-control" 
            value="<?= htmlspecialchars($profile['school_name'] ?? '--------') ?>" 
            readonly
        >

        <!-- Edit mode -->
        <select 
            name="school_id" 
            id="school_select" 
            class="form-control d-none"
        >
            <option value="" selected hidden>--------</option>
            <?php
            $schools = $pdo->query("SELECT school_id, name, beis_school_id FROM depedcn_core_alpha_db.schools ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($schools as $school):
            ?>
                <option 
                    value="<?= htmlspecialchars($school['school_id']) ?>" 
                    data-beis="<?= htmlspecialchars($school['beis_school_id']) ?>"
                    <?= ($profile['school_name'] == $school['name']) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($school['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- BEIS SCHOOL ID -->
    <div class="col-md-6">
        <label class="form-label fw-bold">BEIS School ID</label>

        <!-- View mode -->
        <input 
            type="text" 
            id="beis_text"
            class="form-control" 
            value="<?= htmlspecialchars($profile['beis_school_id'] ?? '--------') ?>" 
            readonly
        >

        <!-- Edit mode -->
        <select 
            name="beis_school_id" 
            id="beis_select" 
            class="form-control d-none"
        >
            <option value="" selected hidden>--------</option>
            <?php foreach ($schools as $school): ?>
                <option 
                    value="<?= htmlspecialchars($school['beis_school_id']) ?>"
                    data-school="<?= htmlspecialchars($school['school_id']) ?>"
                    <?= ($profile['beis_school_id'] == $school['beis_school_id']) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($school['beis_school_id']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>


<div class="row mb-3">
    <!-- OFFICE -->
    <div class="col-md-6">
        <label class="form-label fw-bold">Office Name</label>

        <!-- View mode -->
        <input 
            type="text" 
            id="office_text"
            class="form-control" 
            value="<?= htmlspecialchars($profile['office_name'] ?? '--------') ?>" 
            readonly
        >

        <!-- Edit mode -->
        <select 
            name="office_id" 
            id="office_select" 
            class="form-control d-none"
        >
            <option value="" selected hidden>--------</option>
            <?php
            $offices = $pdo->query("SELECT office_id, name FROM depedcn_core_alpha_db.offices ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($offices as $office):
            ?>
                <option 
                    value="<?= htmlspecialchars($office['office_id']) ?>" 
                    <?= ($profile['office_name'] == $office['name']) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($office['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- OFFICE CODE -->
    <div class="col-md-6">
        <label class="form-label fw-bold">Office Code</label>

        <!-- View mode -->
        <input 
            type="text" 
            id="office_code_text" 
            class="form-control" 
            value="<?= htmlspecialchars($profile['office_code'] ?? '--------') ?>" 
            readonly
        >

        <!-- Edit mode -->
        <select id="office_code_select" class="form-control d-none">
    <option value="" selected hidden>--------</option>
    <?php
    $officeCodes = $pdo->query("SELECT office_id, office_code FROM depedcn_core_alpha_db.offices ORDER BY office_code ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($officeCodes as $oc):
    ?>
        <option 
            value="<?= htmlspecialchars($oc['office_code']) ?>" 
            data-office="<?= htmlspecialchars($oc['office_id']) ?>"
            <?= ($profile['office_code'] == $oc['office_code']) ? 'selected' : '' ?>
        >
            <?= htmlspecialchars($oc['office_code']) ?>
        </option>
    <?php endforeach; ?>
</select>
    </div>
</div>


            <!-- LOCATION -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Latitude</label>
                    <input type="text" name="gps_latitude" class="form-control" 
                        value="<?= htmlspecialchars($profile['gps_latitude']) ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Longitude</label>
                    <input type="text" name="gps_longitude" class="form-control" 
                        value="<?= htmlspecialchars($profile['gps_longitude']) ?>" readonly>
                </div>
            </div>

            <!-- MUNICIPALITY & BARANGAY -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Municipality</label>

                    <?php
                    // Fetch ENUM values dynamically from INFORMATION_SCHEMA (same as in profile_add.php)
                    try {
                        $db_name = str_replace('`', '', $DB_ICT); // e.g., depedcn_ict_db
                        $table_name = "workstation_profiles";
                        $column = "municipality";

                        $query = $pdo->prepare("
                            SELECT COLUMN_TYPE 
                            FROM INFORMATION_SCHEMA.COLUMNS 
                            WHERE TABLE_SCHEMA = :db_name 
                            AND TABLE_NAME = :table_name 
                            AND COLUMN_NAME = :column
                        ");
                        $query->execute([
                            'db_name' => $db_name,
                            'table_name' => $table_name,
                            'column' => $column
                        ]);
                        $result = $query->fetch(PDO::FETCH_ASSOC);

                        if ($result) {
                            preg_match("/^enum\('(.*)'\)$/", $result['COLUMN_TYPE'], $matches);
                            $enumValues = explode("','", $matches[1]);
                        } else {
                            $enumValues = [];
                        }
                    } catch (PDOException $e) {
                        $enumValues = [];
                    }
                    ?>

                    <!-- Read-only text (default view mode) -->
                    <input 
                        type="text" 
                        id="municipality_text"
                        class="form-control" 
                        value="<?= htmlspecialchars($profile['municipality']) ?>" 
                        readonly
                    >

                    <!-- Hidden dropdown (edit mode) -->
                    <select 
                        name="municipality" 
                        id="municipality_select" 
                        class="form-control d-none"
                        required
                    >
                        <option value="" disabled>Select Municipality</option>
                        <?php foreach ($enumValues as $value): ?>
                            <option value="<?= htmlspecialchars($value) ?>" 
                                <?= ($profile['municipality'] == $value) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($value) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Barangay</label>
                    <input type="text" name="barangay" class="form-control" 
                        value="<?= htmlspecialchars($profile['barangay']) ?>" readonly>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Address</label>
                <textarea name="address" class="form-control" rows="2" readonly><?= htmlspecialchars($profile['address']) ?></textarea>
            </div>

            <!-- HEAD INFO -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Head Name</label>
                    <input type="text" name="head_id" class="form-control" 
                        value="<?= htmlspecialchars($profile['head_id']) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Contact No. 1</label>
                    <input type="text" name="contact_no1" class="form-control" 
                        value="<?= htmlspecialchars($profile['contact_no1']) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Contact No. 2</label>
                    <input type="text" name="contact_no2" class="form-control" 
                        value="<?= htmlspecialchars($profile['contact_no2']) ?>" readonly>
                </div>
            </div>

            <!-- ADDITIONAL INFO -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Enrollment</label>
                    <input type="text" name="enrollment" class="form-control" 
                        value="<?= htmlspecialchars($profile['enrollment']) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Classroom Number</label>
                    <input type="text" name="num_classrooms" class="form-control" 
                        value="<?= htmlspecialchars($profile['num_classrooms']) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Teacher Number</label>
                    <input type="text" name="num_teachers" class="form-control" 
                        value="<?= htmlspecialchars($profile['num_teachers']) ?>" readonly>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">UACS</label>
                    <input type="text" name="uacs" class="form-control" 
                        value="<?= htmlspecialchars($profile['uacs']) ?>" readonly>
                </div>
            
            <!-- TRANSACTION TYPE -->
            <div class="mb-3">
    <label class="form-label fw-bold">Type of Transaction</label>

    <?php
    // Fetch ENUM values dynamically (same as in profile_add.php)
    try {
        $db_name = str_replace('`', '', $DB_ICT); // Example: depedcn_ict_db
        $table_name = "workstation_profiles";
        $column = "transactions";

        $query = $pdo->prepare("
            SELECT COLUMN_TYPE 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = :db_name 
            AND TABLE_NAME = :table_name 
            AND COLUMN_NAME = :column
        ");
        $query->execute([
            'db_name' => $db_name,
            'table_name' => $table_name,
            'column' => $column
        ]);
        $result = $query->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            preg_match("/^enum\('(.*)'\)$/", $result['COLUMN_TYPE'], $matches);
            $enumValues = explode("','", $matches[1]);
        } else {
            $enumValues = [];
        }
    } catch (PDOException $e) {
        $enumValues = [];
    }
    ?>

    <!-- Read-only input (shown initially) -->
    <input 
        type="text" 
        id="transactions_text"
        class="form-control" 
        value="<?= htmlspecialchars($profile['transactions']) ?>" 
        readonly
    >

    <!-- Hidden dropdown (same as in profile_add.php) -->
    <select 
        name="transactions" 
        id="transactions_select" 
        class="form-control d-none"
        required
    >
        <option value="" disabled>Select a Type of Transaction</option>
        <?php foreach ($enumValues as $value): ?>
            <option value="<?= htmlspecialchars($value) ?>" 
                <?= ($profile['transactions'] == $value) ? 'selected' : '' ?>>
                <?= htmlspecialchars($value) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<script>
const editBtn = document.getElementById("editBtn");
const saveBtn = document.getElementById("saveBtn");
const inputs = document.querySelectorAll("input, textarea, select");

editBtn.addEventListener("click", () => {
    // Enable editing for all form elements
    inputs.forEach(input => input.removeAttribute("readonly"));
    document.querySelectorAll("select").forEach(sel => sel.removeAttribute("disabled"));
    document.querySelectorAll("input[type=checkbox]").forEach(cb => cb.removeAttribute("disabled"));

    // Swap input to dropdown for Type of Transaction
    document.getElementById("transactions_text").classList.add("d-none");
    document.getElementById("transactions_select").classList.remove("d-none");

    editBtn.classList.add("d-none");
    saveBtn.classList.remove("d-none");
});
</script>

            <!-- SUPPORT INFO -->
<div class="row mb-3">
    <!-- Has Network Administrator -->
    <div class="col-md-6">
        <label class="form-label fw-bold">Support Has Network Administrator?</label>
        <div class="form-check">
            <input 
                type="checkbox" 
                class="form-check-input" 
                id="support_network" 
                name="support_network"
                value="1"
                <?= ($profile['support_network'] == 1) ? 'checked' : '' ?>
                disabled
            >
            <label class="form-check-label" for="support_network">
                Yes (Leave it unchecked if No)
            </label>
        </div>
    </div>

    <!-- Has Sufficient Bandwidth -->
    <div class="col-md-6">
        <label class="form-label fw-bold">Support Has Sufficient Bandwidth?</label>
        <div class="form-check">
            <input 
                type="checkbox" 
                class="form-check-input" 
                id="support_bandwidth" 
                name="support_bandwidth"
                value="1"
                <?= ($profile['support_bandwidth'] == 1) ? 'checked' : '' ?>
                disabled
            >
            <label class="form-check-label" for="support_bandwidth">
                Yes (Leave it unchecked if No)
            </label>
        </div>
    </div>
</div>

        </div>

        <!-- SAVE BUTTON -->
        <div class="card-footer">
            <button type="submit" name="save_edit" id="saveBtn" class="btn btn-success d-none">Save Changes</button>
        </div>
        </form>
    </div>
</div>


</div> <!-- End Container Fluid -->
</div> <!-- End Main Content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar Toggle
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

document.addEventListener("DOMContentLoaded", () => {
    const editBtn = document.getElementById("editBtn");
    const saveBtn = document.getElementById("saveBtn");
    const inputs = document.querySelectorAll("input, textarea, select");

    // Dropdown and text elements
    const transactionText = document.getElementById("transactions_text");
    const transactionSelect = document.getElementById("transactions_select");
    const municipalityText = document.getElementById("municipality_text");
    const municipalitySelect = document.getElementById("municipality_select");
    const schoolText = document.getElementById("school_text");
    const schoolSelect = document.getElementById("school_select");
    const beisText = document.getElementById("beis_text");
    const beisSelect = document.getElementById("beis_select");
    const officeText = document.getElementById("office_text");
    const officeSelect = document.getElementById("office_select");
    const officeCodeText = document.getElementById("office_code_text");
    const officeCodeSelect = document.getElementById("office_code_select");

    // === OFFICE NAME ↔ OFFICE CODE ===
    officeSelect?.addEventListener("change", () => {
        const officeID = officeSelect.value;

        // Update Office Code dropdown & text
        for (let option of officeCodeSelect.options) {
            option.selected = option.getAttribute("data-office") === officeID;
        }
        officeCodeText.value = officeCodeSelect.options[officeCodeSelect.selectedIndex]?.value || "--------";

        // Update Office text input
        officeText.value = officeSelect.options[officeSelect.selectedIndex]?.textContent || "--------";

        // Clear School & BEIS
        schoolSelect.value = "";
        beisSelect.value = "";
        schoolText.value = "--------";
        beisText.value = "--------";
    });

    officeCodeSelect?.addEventListener("change", () => {
        const officeID = officeCodeSelect.options[officeCodeSelect.selectedIndex].getAttribute("data-office");

        // Update Office dropdown & text
        for (let option of officeSelect.options) {
            option.selected = option.value === officeID;
        }
        officeText.value = officeSelect.options[officeSelect.selectedIndex]?.textContent || "--------";
        officeCodeText.value = officeCodeSelect.value;

        // Clear School & BEIS
        schoolSelect.value = "";
        beisSelect.value = "";
        schoolText.value = "--------";
        beisText.value = "--------";
    });

    // === SCHOOL ↔ BEIS ===
    schoolSelect?.addEventListener("change", () => {
        const beisID = schoolSelect.options[schoolSelect.selectedIndex].getAttribute("data-beis");

        for (let option of beisSelect.options) {
            option.selected = option.value === beisID;
        }
        beisText.value = beisID || "--------";

        // Clear Office
        officeSelect.value = "";
        officeText.value = "--------";
        officeCodeSelect.value = "";
        officeCodeText.value = "--------";
    });

    beisSelect?.addEventListener("change", () => {
        const schoolID = beisSelect.options[beisSelect.selectedIndex].getAttribute("data-school");

        for (let option of schoolSelect.options) {
            option.selected = option.value === schoolID;
        }
        schoolText.value = schoolSelect.options[schoolSelect.selectedIndex]?.textContent || "--------";

        // Clear Office
        officeSelect.value = "";
        officeText.value = "--------";
        officeCodeSelect.value = "";
        officeCodeText.value = "--------";
    });

    // === Enable edit mode ===
    editBtn.addEventListener("click", () => {
        inputs.forEach(input => {
            input.removeAttribute("readonly");
            input.removeAttribute("disabled");
        });

        // Swap text inputs with dropdowns
        const swapPairs = [
            [transactionText, transactionSelect],
            [municipalityText, municipalitySelect],
            [schoolText, schoolSelect],
            [beisText, beisSelect],
            [officeText, officeSelect],
            [officeCodeText, officeCodeSelect]
        ];
        swapPairs.forEach(([textEl, selectEl]) => {
            if (textEl && selectEl) {
                textEl.classList.add("d-none");
                selectEl.classList.remove("d-none");
            }
        });

        // Enable checkboxes
        document.querySelectorAll("input[type='checkbox']").forEach(cb => cb.removeAttribute("disabled"));

        // Show Save button
        editBtn.classList.add("d-none");
        saveBtn.classList.remove("d-none");
    });
});
</script>
</body>
</html>
