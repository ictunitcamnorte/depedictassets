<?php
require 'includes/session.php';

if (!isset($_GET['id'])) {
    $_SESSION['message'] = "Error: Profile ID not provided.";
    header("Location: profile_main.php");
    exit;
}

$id = $_GET['id'];

// FETCH PROFILE
try {
    $sql = "
        SELECT 
            a.id,
            a.school_id,
            a.office_id,
            s.name AS school_name,
            s.beis_school_id,
            o.name AS office_name,
            o.office_code,
            a.password,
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
            a.transactions,
            a.added_by,
            a.created_at,
            a.updated_by,
            a.updated_at
        FROM `{$DB_ICT}`.workstation_profiles a
        LEFT JOIN `{$DB_CORE}`.schools s ON a.school_id = s.school_id
        LEFT JOIN `{$DB_CORE}`.offices o ON a.office_id = o.office_id
        WHERE a.id = :id
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        $_SESSION['message'] = "Profile not found.";
        header("Location: profile_main.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['message'] = "Database Error: " . $e->getMessage();
    header("Location: profile_main.php");
    exit;
}

// UPDATE LOGIC
if (isset($_POST['save_edit'])) {
    try {
        $school_id = !empty($_POST['school_id']) ? $_POST['school_id'] : null;
        $office_id = !empty($_POST['office_id']) ? $_POST['office_id'] : null;

        if (!empty($office_id)) {
            $school_id = null;
            $_POST['beis_school_id'] = null;
        }

        $checkSql = "
            SELECT id FROM `{$DB_ICT}`.workstation_profiles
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
        UPDATE `{$DB_ICT}`.workstation_profiles 
        SET 
            school_id = :school_id,
            beis_school_id = :beis_school_id,
            office_id = :office_id,
            password = :password,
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
            transactions = :transactions,
            updated_by = :updated_by,
            updated_at = :updated_at
        WHERE id = :id
    ");

        $update->execute([
            ':school_id' => $school_id,
            ':beis_school_id' => $_POST['beis_school_id'] ?: null,
            ':office_id' => $office_id,
            ':password' => $_POST['password'],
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
            ':updated_by' => (function() {
                // DETERMINE CURRENT USER
                $userRole   = $_SESSION['user']['role'] ?? '';
                $userSchool = $_SESSION['user']['school_name'] ?? '';
                $userOffice = $_SESSION['user']['office_name'] ?? '';
                $userName   = $_SESSION['user']['username'] ?? '';

                if ($userRole === 'admin' || $userName === 'Admin') {
                    return "Admin";
                } elseif (!empty($userSchool)) {
                    return $userSchool;
                } elseif (!empty($userOffice)) {
                    return $userOffice;
                }
                return "User";
            })(),
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id
        ]);

        $_SESSION['message'] = "Profile updated successfully.";
        header("Location: {$_SERVER['PHP_SELF']}?id=$id&edit=1");
        exit;

    } catch (PDOException $e) {
        $_SESSION['message'] = "Update failed: " . $e->getMessage();
    }
}

$isIframe = isset($_GET['iframe']) && $_GET['iframe'] == '1';

if ($isIframe) {
    require 'includes/header_clean.php';
} else {
    require 'includes/header.php';
}

// Determine user roles for view logic
$userRole = $_SESSION['user']['role'] ?? '';
$userType = $_SESSION['user']['type'] ?? '';
$isAdmin = ($userRole === 'admin' || ($_SESSION['user']['username'] ?? '') === 'Admin');
$isSchool = ($userType === 'school');
$isOffice = ($userType === 'office');
?>

<style>
    /* Custom styles */
    .row { margin-bottom: 0.4rem !important; }
    label { margin-bottom: 2px !important; }
</style>

    <?php include('message.php'); ?>
    <?php if ($isIframe) echo '<div class="container">'; ?>
    <div class="card shadow">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Profile Details</h2>
            <div>
                <button type="button" id="editBtn" class="btn btn-warning me-2">Edit</button>


                <?php
                $origin = $_GET['origin'] ?? '';
                if ($isIframe) {
                    $backLink = 'profile_content.php';
                } else {
                    $backLink = ($origin === 'dashboard') ? 'dashboard.php' : 'profile_main.php';
                }
                ?>
                <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-primary">Back</a>
            </div>
        </div>

        <form method="POST">
        <div class="card-body" style="max-height: calc(100vh - 110px); overflow-y: auto;">

<!-- SCHOOL / BEIS / OFFICE SECTION -->
<?php if ($isAdmin): ?>
    <div class="row mb-3">
        <!-- SCHOOL -->
        <div class="col-md-6">
            <label class="form-label fw-bold">School Name</label>
            <input type="text" id="school_text" class="form-control" value="<?= htmlspecialchars($profile['school_name'] ?? '--------') ?>" readonly>
            <select name="school_id" id="school_select" class="form-control d-none">
                <option value="" selected hidden>--------</option>
                <?php
                $schools = $pdo->query("SELECT school_id, name, beis_school_id FROM `{$DB_CORE}`.schools ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($schools as $school):
                ?>
                    <option value="<?= htmlspecialchars($school['school_id']) ?>" data-beis="<?= htmlspecialchars($school['beis_school_id']) ?>" <?= ($profile['school_id'] == $school['school_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($school['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- BEIS SCHOOL ID -->
        <div class="col-md-6">
            <label class="form-label fw-bold">BEIS School ID</label>
            <input type="text" id="beis_text" class="form-control" value="<?= htmlspecialchars($profile['beis_school_id'] ?? '--------') ?>" readonly>
            <select name="beis_school_id" id="beis_select" class="form-control d-none">
                <option value="" selected hidden>--------</option>
                <?php foreach ($schools as $school): ?>
                    <option value="<?= htmlspecialchars($school['beis_school_id']) ?>" data-school="<?= htmlspecialchars($school['school_id']) ?>" <?= ($profile['beis_school_id'] == $school['beis_school_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($school['beis_school_id']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
<?php elseif ($isSchool): ?>
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="alert alert-info py-2 mb-0">
                Profile associated with: <strong><?= htmlspecialchars($profile['school_name']) ?></strong> (BEIS ID: <?= htmlspecialchars($profile['beis_school_id']) ?>)
            </div>
            <!-- Hidden inputs to retain values if form is submitted (though these fields are likely not editable by school users) -->
            <input type="hidden" name="school_id" value="<?= $profile['school_id'] ?? '' ?>">
        </div>
    </div>
<?php endif; ?>

<?php if ($isAdmin): ?>
    <div class="row mb-3">
        <!-- OFFICE -->
        <div class="col-md-6">
            <label class="form-label fw-bold">Office Name</label>
            <input type="text" id="office_text" class="form-control" value="<?= htmlspecialchars($profile['office_name'] ?? '--------') ?>" readonly>
            <select name="office_id" id="office_select" class="form-control d-none">
                <option value="" selected hidden>--------</option>
                <?php
                $offices = $pdo->query("SELECT office_id, name FROM depedcn_core_alpha_db.offices ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($offices as $office):
                ?>
                    <option value="<?= htmlspecialchars($office['office_id']) ?>" <?= ($profile['office_id'] == $office['office_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($office['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- OFFICE CODE -->
        <div class="col-md-6">
            <label class="form-label fw-bold">Office Code</label>
            <input type="text" id="office_code_text" class="form-control" value="<?= htmlspecialchars($profile['office_code'] ?? '--------') ?>" readonly>
            <select id="office_code_select" class="form-control d-none">
                <option value="" selected hidden>--------</option>
                <?php
                $officeCodes = $pdo->query("SELECT office_id, office_code FROM `{$DB_CORE}`.offices ORDER BY office_code ASC")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($officeCodes as $oc):
                ?>
                    <option value="<?= htmlspecialchars($oc['office_code']) ?>" data-office="<?= htmlspecialchars($oc['office_id']) ?>" <?= ($profile['office_code'] == $oc['office_code']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($oc['office_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
<?php elseif ($isOffice): ?>
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="alert alert-info py-2 mb-0">
                Profile associated with: <strong><?= htmlspecialchars($profile['office_name']) ?></strong> (Code: <?= htmlspecialchars($profile['office_code']) ?>)
            </div>
            <input type="hidden" name="office_id" value="<?= $profile['office_id'] ?? '' ?>">
        </div>
    </div>
<?php endif; ?>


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

            <div class="mb-3">
                <label class="form-label fw-bold">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="password" class="form-control" value="<?= htmlspecialchars($profile['password'] ?? '') ?>" disabled required>
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                        <i class="bi bi-eye-slash" id="toggleIcon"></i>
                    </button>
                 </div>
            </div>

            <script>
            document.getElementById('togglePassword').addEventListener('click', function() {
                const passwordInput = document.getElementById('password');
                const icon = document.getElementById('toggleIcon');
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            });
            </script>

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
        <div class="card-footer d-flex justify-content-end gap-2">
            <button type="button" id="cancelBtn" class="btn btn-secondary d-none">Cancel</button>
            <button type="submit" name="save_edit" id="saveBtn" class="btn btn-success d-none">Save Changes</button>
        </div>
        </form>
        
        <!-- Profile Tracking Info -->
        <div class="card-footer bg-light text-muted small">
            <div class="row">
                <div class="col-md-6">
                    <i class="bi bi-clock-history me-1"></i>
                    Created: 
                    <?php if (!empty($profile['created_at'])): ?>
                        <?= date('M d, Y h:i A', strtotime($profile['created_at'])) ?>
                        <?= !empty($profile['added_by']) ? 'by ' . htmlspecialchars($profile['added_by']) : '' ?>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </div>
                <div class="col-md-6 text-md-end">
                    <i class="bi bi-pencil-square me-1"></i>
                    Last Updated: 
                    <?php if (!empty($profile['updated_at'])): ?>
                        <?= date('M d, Y h:i A', strtotime($profile['updated_at'])) ?>
                        <?= !empty($profile['updated_by']) ? 'by ' . htmlspecialchars($profile['updated_by']) : '' ?>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div> <!-- End Card -->
    </div> <!-- End Container Fluid -->

<script>
document.addEventListener("DOMContentLoaded", () => {
    const editBtn = document.getElementById("editBtn");
    const saveBtn = document.getElementById("saveBtn");
    const cancelBtn = document.getElementById("cancelBtn");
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

        // Show Save and Cancel buttons
        editBtn.classList.add("d-none");
        saveBtn.classList.remove("d-none");
        cancelBtn.classList.remove("d-none");
    });

    // === Cancel logic ===
    cancelBtn.addEventListener("click", () => {
        location.reload(); // Reload page to reset form state
    });
});
</script>


<?php 
if (isset($isIframe) && $isIframe) {
    require 'includes/footer_clean.php';
} else {
    require 'includes/footer.php';
}
?>