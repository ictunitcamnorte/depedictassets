<?php
session_start();
require 'db.php';

if (!isset($_GET['id'])) {
    header("Location: asset_main.php");
    exit;
}

$id = $_GET['id'];

// Get user info
$userType = $_SESSION['user']['type'] ?? '';
$userRole = $_SESSION['user']['role'] ?? '';
$userSchoolId = $_SESSION['user']['school_id'] ?? null;
$userOfficeId = $_SESSION['user']['office_id'] ?? null;
$isAdmin = ($userRole === 'admin' || ($_SESSION['user']['username'] ?? '') === 'Admin');

// Fetch user's district if school user
$userDistrictId = null;
if ($userType === 'school' && $userSchoolId && !$isAdmin) {
    try {
        $stmt = $pdo->prepare("SELECT district_id FROM `{$DB_CORE}`.schools WHERE school_id = ?");
        $stmt->execute([$userSchoolId]);
        $userDistrictId = $stmt->fetchColumn();
    } catch (PDOException $e) {}
}

$stmt = $pdo->prepare("SELECT * FROM $DB_ICT.ict_assets WHERE id = ?");
$stmt->execute([$id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) {
    header("Location: asset_main.php");
    exit;
}

// Fetch Workstation Profile ID for this asset
$assetWorkstationId = null;
if ($asset['school_id']) {
    $stmt = $pdo->prepare("SELECT id FROM {$DB_ICT}.workstation_profiles WHERE school_id = ? LIMIT 1");
    $stmt->execute([$asset['school_id']]);
    $assetWorkstationId = $stmt->fetchColumn();
} elseif ($asset['office_id']) {
    $stmt = $pdo->prepare("SELECT id FROM {$DB_ICT}.workstation_profiles WHERE office_id = ? LIMIT 1");
    $stmt->execute([$asset['office_id']]);
    $assetWorkstationId = $stmt->fetchColumn();
}

// Determine School or Office
$school_or_office_val = $asset['office_id'] ? 'Office' : 'School';

// Fetch schools if district is set
$schools_list = [];
if ($asset['district_id']) {
    $stmt = $pdo->prepare("SELECT school_id, name FROM $DB_CORE.schools WHERE district_id = ? ORDER BY name ASC");
    $stmt->execute([$asset['district_id']]);
    $schools_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Subclassifications if classification is set
$subclassifications_list = [];
if ($asset['classification_id']) {
    $stmt = $pdo->prepare("SELECT subclassification_id, subclassification_name FROM $DB_ICT.asset_subclassification WHERE classification_id = ? ORDER BY subclassification_name ASC");
    $stmt->execute([$asset['classification_id']]);
    $subclassifications_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Categories if subclassification is set
$categories_list = [];
if ($asset['subclassification_id']) {
    $stmt = $pdo->prepare("SELECT category_id, category_name FROM $DB_ICT.asset_category WHERE subclassification_id = ? ORDER BY category_name ASC");
    $stmt->execute([$asset['subclassification_id']]);
    $categories_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch all classifications
$classifications = $pdo->query("SELECT classification_id, classification_name FROM $DB_ICT.asset_classification ORDER BY classification_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Determine Donation Checkbox
$is_donation_checked = !empty($asset['donor']) ? 'checked' : '';

// Determine Custodian Checkbox
// Logic: if accountable_officer is set but custodian is different? Or is_custodian field?
// In add file: <input type="checkbox" id="is_custodian" name="is_custodian" value="1"> Not the Custodian/End User
// If $asset['custodian'] is set, it means "Not the Custodian/End User" was likely checked.
$is_custodian_checked = !empty($asset['custodian']) ? 'checked' : '';

// Determine Warranty Checkbox
$is_warranty_checked = $asset['is_warranty'] ? 'checked' : '';

// Determine DCP Checkbox
$is_dcp_checked = $asset['is_dcp'] ? 'checked' : '';

?>

<!doctype html>
<html lang="en">
  <head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <title>Asset Details</title>

    <style>
    /* Style for disabled fields to look like normal text but clearly inactive */
    input:disabled,
    select:disabled,
    textarea:disabled {
        background-color: #fff !important; /* Keep white background */
        color: #212529 !important;      /* Keep normal text color */
        opacity: 1 !important;
        border: 1px solid #ced4da;      /* Keep normal border */
        cursor: default;
    }
    
    /* View Mode: Hide checkboxes */
    body:not(.editing-mode) input[type="checkbox"].asset-field {
        display: none;
    }
    
    /* View Mode: Hide unchecked checkbox groups */
    body:not(.editing-mode) .checkbox-wrapper.unchecked {
        display: none;
    }

    /* View Mode: Hide file inputs and edit-only helpers */
    body:not(.editing-mode) input[type="file"].asset-field,
    body:not(.editing-mode) .edit-only {
        display: none;
    }
    
    /* Edit Mode: Hide N/A placeholders for files */
    body.editing-mode .view-only-na {
        display: none;
    }
</style>
</head>
<body style="background-color: #f8f8f8;">

<div class="container mt-4">
    <?php include('message.php'); ?>
    <div class="row">
    <div class="col-md-12">

                <div class="card">
                    <div class="card-header">
                     
                            <button type="button" class="btn btn-secondary float-end rounded-pill" onclick="confirmBack()"><i class="bi bi-arrow-left"></i> Back</button>
                       
                    </div>
                    <div class="card-body" style="max-height: calc(100vh - 110px); overflow-y: auto;">
                        <form action="code.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="asset_id" value="<?= htmlspecialchars($asset['id']) ?>">

                        <div class="row g-3">
                        <?php if ($isAdmin): ?>
<!-- School/Office -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-2">   
                                <label><b>School/Office</b></label>
                                <select name="school_or_office" id="school_or_office" class="form-select asset-field" disabled>
                                    <option value="School" <?= $school_or_office_val == 'School' ? 'selected' : '' ?>>School</option>
                                    <option value="Office" <?= $school_or_office_val == 'Office' ? 'selected' : '' ?>>Office</option>
                                </select>
                            </div>

<!-- Select District -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3" id="district_div" style="<?= $school_or_office_val == 'School' ? 'display:block;' : 'display:none;' ?>">   
                                <label><b>District</b></label>
                                <select name="district_id" id="district_id" class="form-select asset-field" disabled>
                                    <option value="">-- Select a District --</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT district_id, district_name FROM `{$DB_CORE}`.districts ORDER BY district_name ASC");
                                        foreach ($stmt as $row) {
                                            $selected = ($asset['district_id'] == $row['district_id']) ? 'selected' : '';
                                            echo '<option value="' . htmlspecialchars($row['district_id']) . '" '.$selected.'>' 
                                                . htmlspecialchars($row['district_name']) . '</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Districts</option>';
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Select Office -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-4" id="office_div" style="<?= $school_or_office_val == 'Office' ? 'display:block;' : 'display:none;' ?>"> 
                                <label><b>Office</b></label>
                                <select name="office_id" id="office_id" class="form-select asset-field" disabled>
                                    <option value="">-- Select an Office --</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT office_id, name FROM `{$DB_CORE}`.offices ORDER BY name ASC");
                                        foreach ($stmt as $row) {
                                            $selected = ($asset['office_id'] == $row['office_id']) ? 'selected' : '';
                                            echo '<option value="' . htmlspecialchars($row['office_id']) . '" '.$selected.'>'
                                                . htmlspecialchars($row['name']) . '</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Offices</option>';
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Select School -------------------------------------------------------------------------------------------------------------->                          
                            <div class="col-md-4" id="school_div" style="<?= $school_or_office_val == 'School' ? 'display:block;' : 'display:none;' ?>">   
                                <label><b>School</b></label>
                                <select name="school_id" id="school_id" class="form-select asset-field" disabled>
                                    <option value="">-- Select a School --</option>
                                    <?php
                                    foreach ($schools_list as $row) {
                                        $selected = ($asset['school_id'] == $row['school_id']) ? 'selected' : '';
                                        echo '<option value="' . htmlspecialchars($row['school_id']) . '" '.$selected.'>' . htmlspecialchars($row['name']) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <!-- Non-admin users: Hidden inputs with their profile data -->
                            <input type="hidden" name="school_or_office" value="<?= $school_or_office_val ?>">
                            <input type="hidden" name="district_id" value="<?= $asset['district_id'] ?>">
                            <input type="hidden" name="school_id" value="<?= $asset['school_id'] ?>">
                            <input type="hidden" name="office_id" value="<?= $asset['office_id'] ?>">
                            
                            <div class="col-md-12">
                                <div class="alert alert-info py-2 mb-0">
                                    Asset associated with: <strong><?= htmlspecialchars($asset['school_id'] ? ($pdo->query("SELECT name FROM `{$DB_CORE}`.schools WHERE school_id = '{$asset['school_id']}'")->fetchColumn() ?: 'School') : ($pdo->query("SELECT name FROM `{$DB_CORE}`.offices WHERE office_id = '{$asset['office_id']}'")->fetchColumn() ?: 'Office')) ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>

<!-- Hide/Show School/Office Drop-downs -------------------------------------------------------------------------------------------------------------->
                            <?php if ($isAdmin): ?>
                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const schoolOfficeSelect = document.getElementById("school_or_office");
                                const districtDiv = document.getElementById("district_div");
                                const districtSelect = document.getElementById("district_id");
                                const officeSelect = document.getElementById("office_id");
                                const schoolDiv = document.getElementById("school_div");
                                const schoolSelect = document.getElementById("school_id");
                                const officeDiv = document.getElementById("office_div");

                                const schoolsByDistrict = <?php
                                    $schoolsArr = [];
                                    try {
                                        $stmt = $pdo->query("SELECT school_id, name, district_id FROM `{$DB_CORE}`.schools ORDER BY name ASC");
                                        foreach ($stmt as $row) {
                                            $schoolsArr[$row['district_id']][] = [
                                                'school_id' => $row['school_id'],
                                                'name' => $row['name']
                                            ];
                                        }
                                    } catch (PDOException $e) {
                                    }
                                    echo json_encode($schoolsArr);
                                ?>;

                                function toggleDropdowns() {
                                    if (schoolOfficeSelect.value === "School") {
                                        districtDiv.style.display = "block";
                                        officeDiv.style.display = "none";
                                        // officeSelect.selectedIndex = 0; // Don't reset on initial load
                                        schoolDiv.style.display = "block";
                                    } else {
                                        districtDiv.style.display = "none";
                                        schoolDiv.style.display = "none";
                                        officeDiv.style.display = "block";
                                        // schoolSelect.innerHTML = '<option value="">-- Select a School --</option>'; // Don't reset
                                        // districtSelect.selectedIndex = 0; // Don't reset
                                    }
                                }

                                function populatePersonnel(params) {
                                    const accountableSelect = document.getElementById('accountable_officer');
                                    const custodianSelect = document.getElementById('custodian');
                                    const currentAccountable = accountableSelect.value;
                                    const currentCustodian = custodianSelect.value;
                                    
                                    let url = 'get_personnel.php?';
                                    if (params.school_id) url += `school_id=${params.school_id}`;
                                    else if (params.office_id) url += `office_id=${params.office_id}`;
                                    else {
                                        accountableSelect.innerHTML = '<option value="">-- Select Accountable Officer --</option>';
                                        custodianSelect.innerHTML = '<option value="">-- Select Custodian/End User --</option>';
                                        return;
                                    }

                                    fetch(url)
                                        .then(response => response.json())
                                        .then(data => {
                                            const options = data.map(p => `<option value="${p.id}">${p.fullname}</option>`).join('');
                                            accountableSelect.innerHTML = '<option value="">-- Select Accountable Officer --</option>' + options;
                                            custodianSelect.innerHTML = '<option value="">-- Select Custodian/End User --</option>' + options;
                                            
                                            // Restore selections if they still exist in the new list
                                            accountableSelect.value = currentAccountable;
                                            custodianSelect.value = currentCustodian;
                                        })
                                        .catch(err => console.error(err));
                                }

                                function populateSchools(districtId) {
                                    // Keep selected value if any
                                    const currentSchoolId = schoolSelect.value;
                                    schoolSelect.innerHTML = '<option value="">-- Select a School --</option>';
                                    if(districtId && schoolsByDistrict[districtId]) {
                                        schoolsByDistrict[districtId].forEach(school => {
                                            const option = document.createElement("option");
                                            option.value = school.school_id;
                                            option.textContent = school.name;
                                            if (school.school_id == currentSchoolId) {
                                                option.selected = true;
                                            }
                                            schoolSelect.appendChild(option);
                                        });
                                    }
                                }

                                districtSelect.addEventListener("change", function() {
                                    populateSchools(this.value);
                                });

                                schoolSelect.addEventListener("change", function() {
                                    if(this.value) populatePersonnel({school_id: this.value});
                                });

                                officeSelect.addEventListener("change", function() {
                                    if(this.value) populatePersonnel({office_id: this.value});
                                });

                                schoolOfficeSelect.addEventListener("change", function() {
                                    toggleDropdowns();
                                    // Reset values when switching types manually
                                    if (!this.disabled) { // Only if user interacting
                                        if (this.value === "School") {
                                            officeSelect.value = "";
                                        } else {
                                            districtSelect.value = "";
                                            schoolSelect.value = "";
                                        }
                                        populatePersonnel({});
                                    }
                                });
                                
                                // Initial population of personnel based on current asset's school/office
                                <?php if ($asset['school_id']): ?>
                                    populatePersonnel({school_id: '<?= $asset['school_id'] ?>'});
                                <?php elseif ($asset['office_id']): ?>
                                    populatePersonnel({office_id: '<?= $asset['office_id'] ?>'});
                                <?php endif; ?>
                            });
                            </script>
                            <?php endif; ?>

                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const serialInput = document.getElementById('serial_number');
                                const serialError = document.getElementById('serial_error');
                                const saveBtn = document.getElementById('saveBtn');
                                const assetId = "<?= $asset['id'] ?>";

                                serialInput.addEventListener('blur', function() {
                                    const serial = this.value.trim();
                                    if (serial === "" || serial.toLowerCase() === "n/a") {
                                        serialError.style.display = 'none';
                                        this.classList.remove('is-invalid');
                                        if (saveBtn) saveBtn.disabled = false;
                                        return;
                                    }

                                    fetch(`check_serial.php?serial_number=${encodeURIComponent(serial)}&asset_id=${assetId}`)
                                        .then(response => response.json())
                                        .then(data => {
                                            if (!data.unique) {
                                                serialError.style.display = 'block';
                                                this.classList.add('is-invalid');
                                                if (saveBtn) saveBtn.disabled = true;
                                            } else {
                                                serialError.style.display = 'none';
                                                this.classList.remove('is-invalid');
                                                if (saveBtn) saveBtn.disabled = false;
                                            }
                                        })
                                        .catch(err => console.error(err));
                                });
                            });
                            </script>

<!-- Property Number -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Property Number</b></label>
                                <input type="text" name="property_number" id="property_number" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['property_number'] ?? '') ?>" placeholder="e.g. 2025-000789">
                            </div>
<!-- Serial Number -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Serial Number</b></label>
                                <input type="text" name="serial_number" id="serial_number" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['serial_number'] ?? '') ?>" placeholder="e.g. SN-2025-001">
                                <div id="serial_error" class="text-danger small" style="display:none;">Serial number already exists.</div>
                            </div>

<!-- Asset Name -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Asset Name</b></label>
                                <input type="text" name="asset_name" id="asset_name" list="asset_names" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['asset_name'] ?? '') ?>" placeholder="e.g. Laptop, Projector">
                                <datalist id="asset_names">
                                    <?php
                                    try {                                   
                                        $sql = "SELECT DISTINCT asset_name FROM {$DB_ICT}.ict_assets ORDER BY asset_name ASC";
                                        $stmt = $pdo->query($sql);
                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($results as $row) {
                                            echo '<option value="' . htmlspecialchars($row['asset_name']) . '">';
                                        }
                                    } catch (PDOException $e) { }
                                    ?>
                                </datalist>  
                            </div>

<!-- Unit of Measurement -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Measurement Unit</b></label>
                                <select name="measurement_unit" id="measurement_unit" class="form-select asset-field" disabled>
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'measurement_unit'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                $selected = ($asset['measurement_unit'] == $value) ? 'selected' : '';
                                                echo "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) { }
                                    ?>
                                </select>
                            </div>
<!-- Manufacturer -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Manufacturer</b></label>
                                <input type="text" name="manufacturer" id="manufacturer" list="manufacturers" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['manufacturer'] ?? '') ?>" placeholder="e.g. Dell, Sony">
                                <datalist id="manufacturers">
                                    <?php
                                    try {
                                        $sql = "SELECT DISTINCT manufacturer FROM {$DB_ICT}.ict_assets ORDER BY manufacturer ASC";
                                        $stmt = $pdo->query($sql);
                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($results as $row) {
                                            echo '<option value="' . htmlspecialchars($row['manufacturer']) . '">';
                                        }
                                    } catch (PDOException $e) { }
                                    ?>
                                </datalist>
                            </div>

<!-- Model -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Model</b></label>
                                <input type="text" name="model" id="model" list="models" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['model'] ?? '') ?>" placeholder="e.g. XPS 15, WH-1000XM5">
                                <datalist id="models">
                                    <?php
                                    try {
                                        $sql = "SELECT DISTINCT model FROM {$DB_ICT}.ict_assets ORDER BY model ASC";
                                        $stmt = $pdo->query($sql);
                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($results as $row) {
                                            echo '<option value="' . htmlspecialchars($row['model']) . '">';
                                        }
                                    } catch (PDOException $e) { }
                                    ?>
                                </datalist>
                            </div>
<!-- Specification -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-6">
                                <label><b>Specification</b></label>
                                <textarea name="specification" id="specification" class="form-control asset-field" disabled rows="1" placeholder="e.g. Intel i7, 16GB RAM, 512GB SSD"><?= htmlspecialchars($asset['specification'] ?? '') ?></textarea>
                            </div>

<!-- Classification -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Classification</b></label>
                                <select name="classification" id="classification" class="form-select asset-field" disabled>
                                    <option value="">-- Select Classification --</option>
                                    <?php foreach($classifications as $cls): ?>
                                        <option value="<?= htmlspecialchars($cls['classification_id']) ?>" <?= ($asset['classification_id'] == $cls['classification_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cls['classification_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

<!-- Sub Classification -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Subclassification</b></label>
                                <select name="subclassification" id="subclassification" class="form-select asset-field" disabled>
                                    <option value="">-- Select Subclassification --</option>
                                    <?php foreach($subclassifications_list as $sub): ?>
                                        <option value="<?= htmlspecialchars($sub['subclassification_id']) ?>" <?= ($asset['subclassification_id'] == $sub['subclassification_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($sub['subclassification_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

<!-- Category -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Category</b></label>
                                <select name="category" id="category" class="form-select asset-field" disabled>
                                    <option value="">-- Select Category --</option>
                                    <?php foreach($categories_list as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat['category_id']) ?>" <?= ($asset['category_id'] == $cat['category_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['category_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

<!-- GL-SL Code (NGAS Code) -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>GL-SL Code (NGAS Code)</b></label>
                                <input type="text" name="glsl" id="glsl" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['glsl'] ?? '') ?>" placeholder="e.g. 101-001-001">
                            </div>

<!-- Classification, Sub-Classification, and Category Cascading Drop-Downs -------------------------------------------------------------------------------------------------------------->
                            <script>
                            document.addEventListener('DOMContentLoaded', function() {
                                const classification = document.getElementById('classification');
                                const subclassification = document.getElementById('subclassification');
                                const category = document.getElementById('category');

                                classification.addEventListener('change', function() {
                                    const clsId = this.value;
                                    subclassification.innerHTML = '<option value="">-- Select Sub Classification --</option>';
                                    category.innerHTML = '<option value="">-- Select Category --</option>';

                                    if (clsId) {
                                        fetch('subclass_cat_dropdowns.php?type=subclassification&id=' + clsId)
                                            .then(res => res.json())
                                            .then(data => {
                                                data.forEach(item => {
                                                    const option = document.createElement('option');
                                                    option.value = item.subclassification_id;
                                                    option.textContent = item.subclassification_name;
                                                    subclassification.appendChild(option);
                                                });
                                            });
                                    }
                                });

                                subclassification.addEventListener('change', function() {
                                    const subId = this.value;
                                    category.innerHTML = '<option value="">-- Select Category --</option>';

                                    if (subId) {
                                        fetch('subclass_cat_dropdowns.php?type=category&id=' + subId)
                                            .then(res => res.json())
                                            .then(data => {
                                                data.forEach(item => {
                                                    const option = document.createElement('option');
                                                    option.value = item.category_id;
                                                    option.textContent = item.category_name;
                                                    category.appendChild(option);
                                                });
                                            });
                                    }
                                });
                            });
                            </script>

<!-- UACS -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>UACS</b></label>
                                <input type="text" name="uacs" id="uacs" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['uacs'] ?? '') ?>" placeholder="e.g. 30101010">
                            </div>

<!-- Acquisition Cost -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Acquisition Cost (Value)</b></label>
                                <input type="text" name="acquisition_cost" id="acquisition_cost" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['acquisition_cost'] ?? '') ?>" placeholder="e.g. 15000.00">
                            </div>

<!-- Acquisition/Received Date -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Acquisition/Received Date</b></label>
                                <input type="date" name="acquisition_date" id="acquisition_date" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['acquisition_date'] ?? '') ?>">
                                <small class="text-muted">(dd/mm/yyyy)</small>
                            </div>

<!-- Estimated Useful Life -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Estimated Userful Life (Years)</b></label>
                                <input type="text" name="estimated_life" id="estimated_life" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['estimated_life'] ?? '') ?>" placeholder="e.g. 5">
                            </div>

<!-- Reference Item Number -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Reference Item Number</b></label>
                                <input type="text" name="reference" id="reference" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['reference'] ?? '') ?>" placeholder="e.g. REF-2025-001">
                            </div>

<!-- Supporting Documents Part 1 -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supporting Documents</b></label>
                                <?php if (!empty($asset['supporting_document'])): ?>
                                    <div class="mb-1">
                                        <a href="<?= htmlspecialchars($asset['supporting_document']) ?>" target="_blank">View Current Document</a>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-1">
                                        <span class="view-only-na">N/A</span>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="supporting_document" id="supporting_document" class="form-control asset-field" disabled>
                                <small for="is_donation" class="text-muted edit-only">(OR/SI/DR/IAR/RRSP)</small> 
                            </div>

<!-- Supporting Documents No. Part 1 -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supporting Document Number</b></label>
                                <input type="text" name="supporting_document_no" id="supporting_document_no" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['supporting_document_no'] ?? '') ?>" placeholder="e.g. 00012345">
                            </div>  

<!-- Acquisition Mode -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Acquisition Mode</b></label>
                                <select name="acquisition_mode" id="acquisition_mode" class="form-select asset-field" disabled>
                                    <option value="">-- Select Acquisition Mode --</option>
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'acquisition_mode'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                $selected = ($asset['acquisition_mode'] == $value) ? 'selected' : '';
                                                echo "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) { }
                                    ?>
                                </select>
                            </div>
<!-- Source of Acquisition -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Acquisition</b></label>
                                <select name="acquisition_source" id="acquisition_source" class="form-select asset-field" disabled>
                                    <option value="">-- Select Source of Acquisition --</option>
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'acquisition_source'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                $selected = ($asset['acquisition_source'] == $value) ? 'selected' : '';
                                                echo "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) { }
                                    ?>
                                </select>
                                <div class="checkbox-wrapper">
                                <input type="checkbox" name="is_donation" id="is_donation" class="form-check-input asset-field" disabled value="1" <?= $is_donation_checked ?>>
                                <small for="is_donation" class="text-muted">This is a donation</small>   
                                </div>
                            </div>

<!-- Source of Fund -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <div id="fund_section" style="<?= $is_donation_checked ? 'display:none;' : 'display:block;' ?>">
                                    <label><b>Source of Fund</b></label>
                                    <select name="source_of_fund" id="source_of_fund" class="form-select asset-field" disabled>
                                        <option value="">-- Select Source of Fund --</option>
                                        <?php
                                        try {
                                            $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'source_of_fund'");
                                            $row = $query->fetch(PDO::FETCH_ASSOC);

                                            if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                                $enum_values = str_getcsv($matches[1], ',', "'");
                                                foreach ($enum_values as $value) {
                                                    $selected = ($asset['source_of_fund'] == $value) ? 'selected' : '';
                                                    echo "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($value) . "</option>";
                                                }
                                            }
                                        } catch (PDOException $e) { }
                                        ?>
                                    </select>
                                </div>

<!-- Donor -------------------------------------------------------------------------------------------------------------->
                                <div id="donor_section" style="<?= $is_donation_checked ? 'display:block;' : 'display:none;' ?>">
                                    <label><b>Donor</b></label>
                                    <input type="text" name="donor" id="donor" class="form-control asset-field" disabled list="donors" value="<?= htmlspecialchars($asset['donor'] ?? '') ?>" placeholder="e.g. Department of Education">
                                    <datalist id="donors">
                                        <?php
                                        try {
                                            $sql = "SELECT DISTINCT donor FROM {$DB_ICT}.ict_assets ORDER BY donor ASC";
                                            $stmt = $pdo->query($sql);
                                            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($results as $row) {
                                                echo '<option value="' . htmlspecialchars($row['donor']) . '">';
                                            }
                                        } catch (PDOException $e) { }
                                        ?>
                                    </datalist>
                                </div>
                                <script>
                                const donationCheckbox = document.getElementById('is_donation');
                                const fundSection = document.getElementById('fund_section');
                                const donorSection = document.getElementById('donor_section');
                                const donorInput = document.getElementById('donor');

                                function toggleDonationFields() {
                                    if (donationCheckbox.checked) {
                                        fundSection.style.display = 'none';
                                        donorSection.style.display = 'block';
                                    } else {
                                        fundSection.style.display = 'block';
                                        donorSection.style.display = 'none';
                                        // donorInput.value = ''; // Don't clear on toggle in view mode
                                    }
                                }

                                donationCheckbox.addEventListener('change', toggleDonationFields);
                                // document.addEventListener('DOMContentLoaded', toggleDonationFields); // Handled by PHP
                                </script>
                            </div>  

<!-- Accountable Officer -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">  
                                <label><b>Accountable Officer</b></label> 
                                <select name="accountable_officer" id="accountable_officer" class="form-select asset-field" disabled>
                                    <option value="">-- Select Accountable Officer --</option>
                                    <?php
                                    if ($assetWorkstationId) {
                                        try {
                                            $stmt = $pdo->prepare("SELECT id, firstname, middlename, lastname, suffix FROM $DB_ICT.personnel WHERE workstation_id = ? ORDER BY firstname ASC");
                                            $stmt->execute([$assetWorkstationId]);
                                            foreach ($stmt as $row) {
                                                $fullName = trim(htmlspecialchars($row['firstname'] . ' ' . $row['middlename'] . ' ' . $row['lastname'] . ' ' . $row['suffix']));
                                                $selected = ($asset['accountable_officer'] == $row['id']) ? 'selected' : '';
                                                echo '<option value="' . htmlspecialchars($row['id']) . '" '.$selected.'>' 
                                                        . $fullName . 
                                                    '</option>';
                                            }
                                        } catch (PDOException $e) { }
                                    } elseif ($asset['accountable_officer']) {
                                        // Fallback to show at least the current one if workstation_id lookup failed
                                        $stmt = $pdo->prepare("SELECT firstname, middlename, lastname, suffix FROM $DB_ICT.personnel WHERE id = ?");
                                        $stmt->execute([$asset['accountable_officer']]);
                                        if ($row = $stmt->fetch()) {
                                            $fullName = trim(htmlspecialchars($row['firstname'] . ' ' . $row['middlename'] . ' ' . $row['lastname'] . ' ' . $row['suffix']));
                                            echo '<option value="' . htmlspecialchars($asset['accountable_officer']) . '" selected>' . $fullName . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                                <div class="checkbox-wrapper">
                                <small class="text-muted">
                                <input type="checkbox" id="is_custodian" name="is_custodian" value="1" class="form-check-input asset-field" disabled <?= $is_custodian_checked ?>>
                                    Not the Custodian/End User
                                </small>
                                </div>
                            </div>

<!-- Custodian/End User -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3" id="custodian_field" style="<?= $is_custodian_checked ? 'display:block;' : 'display:none;' ?>">   
                                <label><b>Custodian/End User</b></label>
                                <select name="custodian" id="custodian" class="form-select asset-field" disabled>
                                    <option value="">-- Select Custodian/End User --</option>
                                    <?php
                                    if ($assetWorkstationId) {
                                        try {
                                            $stmt = $pdo->prepare("SELECT id, firstname, middlename, lastname, suffix FROM $DB_ICT.personnel WHERE workstation_id = ? ORDER BY firstname ASC");
                                            $stmt->execute([$assetWorkstationId]);
                                            foreach ($stmt as $row) {
                                                $fullName = trim(htmlspecialchars($row['firstname'] . ' ' . $row['middlename'] . ' ' . $row['lastname'] . ' ' . $row['suffix']));
                                                $selected = ($asset['custodian'] == $row['id']) ? 'selected' : '';
                                                echo '<option value="' . htmlspecialchars($row['id']) . '" '.$selected.'>' 
                                                        . $fullName . 
                                                    '</option>';
                                            }
                                        } catch (PDOException $e) { }
                                    } elseif ($asset['custodian']) {
                                        $stmt = $pdo->prepare("SELECT firstname, middlename, lastname, suffix FROM $DB_ICT.personnel WHERE id = ?");
                                        $stmt->execute([$asset['custodian']]);
                                        if ($row = $stmt->fetch()) {
                                            $fullName = trim(htmlspecialchars($row['firstname'] . ' ' . $row['middlename'] . ' ' . $row['lastname'] . ' ' . $row['suffix']));
                                            echo '<option value="' . htmlspecialchars($asset['custodian']) . '" selected>' . $fullName . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
  
                            </div>

                            <script>
                            // Toggle visibility of DCP fields
                            const custodianCheckbox = document.getElementById('is_custodian');
                            const custodianFields = document.getElementById('custodian_field');
                            const custodianSelect = document.getElementById('custodian');

                            custodianCheckbox.addEventListener('change', function() {
                                if (this.checked) {
                                    custodianFields.style.display = 'block';
                                } else {
                                    custodianFields.style.display = 'none';
                                    // custodianSelect.value = ""; 
                                }
                            });
                            </script>

<!-- Received Date -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Date assigned to Custodian/End User</b></label>
                                <input type="date" name="received_date" id="received_date" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['received_date'] ?? '') ?>"> 
                                <small class="text-muted">(dd/mm/yyyy)</small>
                            </div>

<!-- Supporting Documents Part 2 -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supporting Documents</b></label>
                                <?php if (!empty($asset['supporting_document_2'])): ?>
                                    <div class="mb-1">
                                        <a href="<?= htmlspecialchars($asset['supporting_document_2']) ?>" target="_blank">View Current Document</a>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-1">
                                        <span class="view-only-na">N/A</span>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="supporting_document_2" id="supporting_document_2" class="form-control asset-field" disabled>
                                <small class="text-muted edit-only">(PAR/ICS/RRSP/RS/WMR)</small>
                            </div>

<!-- Supporting Documents No. Part 2 -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supporting Document Number</b></label>
                                <input type="text" name="supporting_document_no_2" id="supporting_document_no_2" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['supporting_document_no_2'] ?? '') ?>" placeholder="e.g. 00012345">
                            </div>  

<!-- Equipment Location -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">  
                                <label><b>Equipment Location</b></label>
                                <input input type="text" name="equipment_location" id="equipment_location" class="form-control asset-field" disabled list="locations" value="<?= htmlspecialchars($asset['equipment_location'] ?? '') ?>" placeholder="e.g. Main Office, Room 101">
                                    <datalist id="locations">
                                    <?php
                                        try {
                                            $sql = "SELECT DISTINCT equipment_location FROM {$DB_ICT}.ict_assets ORDER BY equipment_location ASC";
                                            $stmt = $pdo->query($sql);
                                            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($results as $row) {
                                                echo '<option value="' . htmlspecialchars($row['equipment_location']) . '">';
                                            }
                                        } catch (PDOException $e) { }
                                        ?>
                                </datalist>
                            </div>

<!-- Equipment Condition -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Equipment Condition</b></label>
                                <select name="equipment_condition" id="equipment_condition" class="form-select asset-field" disabled>
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'equipment_condition'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                $selected = ($asset['equipment_condition'] == $value) ? 'selected' : '';
                                                echo "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) { }
                                    ?>
                                </select>
                            </div>

<!-- Supplier/Distributor Name -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supplier/Distributor Name</b></label>
                                <input type="text" name="supplier_distributor" id="supplier_distributor" class="form-control asset-field" disabled list="supplier_distributor_list" value="<?= htmlspecialchars($asset['supplier_distributor'] ?? '') ?>" placeholder="e.g. ABC Supplies Co.">
                                <datalist id="supplier_distributor_list">
                                    <?php
                                    try {
                                        $sql = "SELECT DISTINCT supplier_distributor FROM {$DB_ICT}.ict_assets ORDER BY supplier_distributor ASC";
                                        $stmt = $pdo->query($sql);
                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($results as $row) {
                                            echo '<option value="' . htmlspecialchars($row['supplier_distributor']) . '">';
                                        }
                                    } catch (PDOException $e) { }
                                        ?>
                                </datalist>
                            </div>

<!-- Supplier/Distributor Contact -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supplier/Distributor Contact</b></label>
                                <input name="supplier_contact" id="supplier_contact" class="form-control asset-field" disabled list="contacts" value="<?= htmlspecialchars($asset['supplier_contact'] ?? '') ?>" placeholder="e.g. 09123456789">
                                <datalist id="contacts">
                                    <?php
                                    try {
                                        $sql = "SELECT DISTINCT supplier_contact FROM {$DB_ICT}.ict_assets ORDER BY supplier_contact ASC";
                                        $stmt = $pdo->query($sql);
                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($results as $row) {
                                            echo '<option value="' . htmlspecialchars($row['supplier_contact']) . '">';
                                        }
                                    } catch (PDOException $e) { }
                                        ?>
                                </datalist>
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
<!-- Under Warranty -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-12">
                                <div class="checkbox-wrapper">
                                <label>
                                <input type="checkbox" name="is_warranty" id="is_warranty" value="1" class="form-check-input asset-field" disabled <?= $is_warranty_checked ?>>
                                    Under Warranty
                                </label>
                                </div>
                                <br>
                            </div>
     
<!-- End of Warranty -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3" id="warranty_field" style="<?= $is_warranty_checked ? 'display:block;' : 'display:none;' ?>">
                                <label><b>End of Warranty</b></label>
                                <input type="date" name="end_of_warranty" id="end_of_warranty" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['end_of_warranty'] ?? '') ?>">
                                <small class="text-muted">(dd/mm/yyyy)</small>
                            </div>
                            <script>
                            // Toggle visibility of DCP fields
                            const warrantyCheckbox = document.getElementById('is_warranty');
                            const warrantyFields = document.getElementById('warranty_field');  

                            warrantyCheckbox.addEventListener('change', function() {
                                if (this.checked) {
                                    warrantyFields.style.display = 'block';
                                } else {
                                    warrantyFields.style.display = 'none';
                                }
                            });
                            </script>
                        </div>

<!-- DepED Computerization Program Asset -------------------------------------------------------------------------------------------------------------->
                        <div class="row g-3 mt-1">
                            <div class="checkbox-wrapper">
                            <label>
                                <input type="checkbox" id="is_dcp" name="is_dcp" value="1" class="form-check-input asset-field" disabled <?= $is_dcp_checked ?>>
                                DepED Computerization Program Asset
                            </label>
                            </div>
                        </div>

<!-- Hide/Show DCP Fields -------------------------------------------------------------------------------------------------------------->                   
                        <div class="row g-3 mt-1">
<!-- DCP Batch No. -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-2 dcp-field" style="<?= $is_dcp_checked ? 'display:block;' : 'display:none;' ?>">
                                <label><b>DCP Batch Number</b></label>
                                <input type="text" name="dcp_batch_no" id="dcp_batch_no" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['dcp_batch_no'] ?? '') ?>" placeholder="e.g. 48">
                            </div>

<!-- DCP Package Name -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3 dcp-field" style="<?= $is_dcp_checked ? 'display:block;' : 'display:none;' ?>">
                                <label><b>DCP Package Name</b></label>
                                <input list="packages" name="dcp_package_name" id="dcp_package_name" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['dcp_package_name'] ?? '') ?>" placeholder="e.g. Laptop Package A, Smart TV Package">
                                <datalist id="packages">
                                    <?php
                                    try {
                                        $sql = "SELECT DISTINCT dcp_package_name FROM {$DB_ICT}.ict_assets ORDER BY dcp_package_name ASC";
                                        $stmt = $pdo->query($sql);
                                        foreach ($stmt as $row) {
                                            echo '<option value="' . htmlspecialchars($row['dcp_package_name']) . '">';
                                        }
                                    } catch (PDOException $e) { }
                                    ?>
                                </datalist>
                            </div>

<!-- DCP Target Delivery -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-2 dcp-field" style="<?= $is_dcp_checked ? 'display:block;' : 'display:none;' ?>">
                                <label><b>DCP Target Delivery</b></label>
                                <input type="date" name="dcp_target_delivery" id="dcp_target_delivery" class="form-control asset-field" disabled value="<?= htmlspecialchars($asset['dcp_target_delivery'] ?? '') ?>">
                                <small class="text-muted">(dd/mm/yyyy)</small>
                            </div>

<!-- Remarks -------------------------------------------------------------------------------------------------------------->       
                            <div class="col-md-5">
                                <label><b>Remarks</b></label>
                                <textarea name="remarks" id="remarks" class="form-control asset-field" disabled rows="1" placeholder="e.g. For repair, New item, Donated"><?= htmlspecialchars($asset['remarks'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- Audit Trail -------------------------------------------------------------------------------------------------------------->
                        <div class="row g-3 mt-1 small text-muted">
                            <div class="col-md-6">
                                <?php if (!empty($asset['added_by'] ?? '')): ?>
                                    <span><b>Added by:</b> <?= htmlspecialchars($asset['added_by'])?></span><?php if (!empty($asset['created_at'])): ?> <span>on <?= date('M d, Y h:i A', strtotime($asset['created_at'])) ?></span><?php endif; ?>
                                <?php endif; ?>
                                <br>
                                <?php if (!empty($asset['updated_by'] ?? '')): ?>
                                    <span><b>Last updated by:</b> <?= htmlspecialchars($asset['updated_by'])?></span><?php if (!empty($asset['updated_at'] ?? '')): ?> <span>on <?= date('M d, Y h:i A', strtotime($asset['updated_at'])) ?></span><?php endif; ?>
                                <?php endif; ?>
                            </div>
                            
                        </div>

                        <script>
                            const dcpCheckbox = document.getElementById('is_dcp');
                            const dcpFields = document.querySelectorAll('.dcp-field');

                            dcpCheckbox.addEventListener('change', function () {
                                if (this.checked) {
                                    dcpFields.forEach(field => field.style.display = 'block');
                                } else {
                                    dcpFields.forEach(field => field.style.display = 'none');
                                }
                            });
                        </script>
      
<!-- Buttons -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3 mt-3">
                                <button type="button" id="editBtn" class="btn btn-warning rounded-pill" onclick="enableEdit()"><i class="bi bi-pencil-square"></i> Edit Asset</button>
                                <button type="button" id="deleteBtn" class="btn btn-danger ms-2 rounded-pill" onclick="confirmDelete()"><i class="bi bi-trash"></i> Delete Asset</button>
                                <a href="asset_qr.php?id=<?= $asset['id'] ?>&origin=view" class="btn btn-dark ms-2 rounded-pill" id="qrBtn"><i class="bi bi-qr-code"></i> QR Code</a>
                                <input type="hidden" name="update_asset" value="1">
                                <button type="button" id="saveBtn" class="btn btn-primary rounded-pill" style="display:none;" onclick="confirmUpdate()"><i class="bi bi-save"></i> Save Changes</button>
                                <button type="button" id="cancelBtn" class="btn btn-secondary rounded-pill" style="display:none;" onclick="cancelEdit()"><i class="bi bi-x-circle"></i> Cancel</button>
                            </div>
                        </form>
                        
                        <form id="deleteForm" action="code.php" method="POST" style="display:none;">
                            <input type="hidden" name="delete_asset" value="<?= htmlspecialchars($asset['id']) ?>">
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Confirmation Modal (Styled like Logout) -->
    <div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-center" style="border-radius: 15px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <i class="bi bi-exclamation-circle text-warning" style="font-size: 3rem;"></i>
                    </div>
                    <h5 class="mb-3" id="confirmationModalLabel">Confirmation</h5>
                    <p class="text-muted mb-4" id="confirmationModalBody">Are you sure you want to proceed?</p>
                    
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary px-4 rounded-pill" id="confirmationModalConfirmBtn">Yes, Proceed</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/intercept_nav.js"></script>
    <script>
    function showCustomModal(title, message, confirmText, confirmClass, callback) {
        var modalElement = document.getElementById('confirmationModal');
        var modalTitle = document.getElementById('confirmationModalLabel');
        var modalBody = document.getElementById('confirmationModalBody');
        var confirmBtn = document.getElementById('confirmationModalConfirmBtn');

        modalTitle.textContent = title;
        modalBody.textContent = message;
        confirmBtn.textContent = confirmText;
        // Ensure rounded-pill is added if not present in confirmClass
        confirmBtn.className = "btn " + confirmClass + " px-4 rounded-pill";

        // Clone button to remove previous event listeners
        var newBtn = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newBtn, confirmBtn);
        confirmBtn = newBtn;

        confirmBtn.onclick = function() {
            var myModalInstance = bootstrap.Modal.getInstance(modalElement);
            if (myModalInstance) myModalInstance.hide();
            callback();
        };

        var myModal = new bootstrap.Modal(modalElement);
        myModal.show();
    }

    let pageIsClean = false;

    function isPageDirty() {
        if (pageIsClean) return false;
        return document.body.classList.contains('editing-mode');
    }

    function markPageClean() {
        pageIsClean = true;
        document.body.classList.remove('editing-mode');
    }

    function enableEdit() {
        document.body.classList.add('editing-mode');
        
        // Enable all inputs with class 'asset-field'
        const fields = document.querySelectorAll('.asset-field');
        fields.forEach(field => {
            field.disabled = false;
            
            // Restore empty values if they were set to N/A
            if (field.hasAttribute('data-was-empty')) {
                field.value = "";
                // Restore placeholder if saved
                if (field.hasAttribute('data-original-placeholder')) {
                    field.placeholder = field.getAttribute('data-original-placeholder');
                }
            }
        });

        // Restore Dropdowns
        const naSelects = document.querySelectorAll('select.is-na-placeholder');
        naSelects.forEach(select => {
            const selectedOption = select.options[select.selectedIndex];
            if (selectedOption && selectedOption.hasAttribute('data-orig-text')) {
                selectedOption.text = selectedOption.getAttribute('data-orig-text');
            }
            select.classList.remove('is-na-placeholder');
        });

        // Show Save/Cancel, Hide Edit, Delete and QR
        document.getElementById('editBtn').style.display = 'none';
        document.getElementById('deleteBtn').style.display = 'none';
        document.getElementById('qrBtn').style.display = 'none';
        document.getElementById('saveBtn').style.display = 'inline-block';
        document.getElementById('cancelBtn').style.display = 'inline-block';
    }

    function cancelEdit() {
        if (isPageDirty()) {
            showCustomModal(
                'Discard Changes?',
                "You have unsaved changes. Are you sure you want to cancel?",
                'Yes, Cancel',
                'btn-danger',
                function() {
                    markPageClean();
                    location.reload();
                }
            );
        } else {
            location.reload();
        }
    }
    
    document.addEventListener("DOMContentLoaded", function() {
        const fields = document.querySelectorAll('.asset-field');
        fields.forEach(field => {
            // Handle N/A for empty fields (Inputs and Textareas only)
            if (field.tagName === 'INPUT' || field.tagName === 'TEXTAREA') {
                // Skip checkboxes, radio, file, date (date might show N/A text if type changed or just left empty? Date inputs are tricky with text assignment)
                if (field.type !== 'checkbox' && field.type !== 'radio' && field.type !== 'file' && field.type !== 'date') {
                    if (!field.value.trim()) {
                        field.setAttribute('data-was-empty', 'true');
                        // Save placeholder
                        if (field.placeholder) {
                            field.setAttribute('data-original-placeholder', field.placeholder);
                            // Clear placeholder so N/A stands out? Or keep it?
                            // User said "placeholders will be back"
                            // If I set value to N/A, placeholder is hidden anyway.
                        }
                        field.value = "N/A";
                    }
                }
            }
        });

        // Handle Dropdowns N/A
        const selects = document.querySelectorAll('select.asset-field');
        selects.forEach(select => {
            if (select.value === "") {
                const selectedOption = select.options[select.selectedIndex];
                if (selectedOption) {
                    selectedOption.setAttribute('data-orig-text', selectedOption.text);
                    selectedOption.text = "N/A";
                    select.classList.add('is-na-placeholder');
                }
            }
        });

        // Handle Checkbox Wrappers
        const wrappers = document.querySelectorAll('.checkbox-wrapper');
        wrappers.forEach(wrapper => {
            const checkbox = wrapper.querySelector('input[type="checkbox"]');
            if (checkbox && !checkbox.checked) {
                wrapper.classList.add('unchecked');
            }
        });
    });

    function confirmUpdate() {
        var form = document.querySelector('form[action="code.php"]');
        if (!form) return;

        showCustomModal(
            'Save Changes?',
            "Do you want to save the changes made to this asset?",
            'Yes, Save',
            'btn-primary',
            function() {
                if (typeof markPageClean === 'function') markPageClean();
                form.submit();
            }
        );
    }

    function confirmDelete() {
        var form = document.getElementById('deleteForm');
        if (!form) return;

        showCustomModal(
            'Are you sure?',
            "You won't be able to revert this! Do you really want to delete this asset?",
            'Yes, Delete it!',
            'btn-danger',
            function() {
                form.submit();
            }
        );
    }

    function confirmBack() {
        const urlParams = new URLSearchParams(window.location.search);
        const origin = urlParams.get('origin');
        const backUrl = (origin === 'dashboard') ? 'dashboard.php' : 'asset_main.php';

        if (document.body.classList.contains('editing-mode')) {
            showCustomModal(
                'Discard Changes?',
                "You have unsaved changes. Are you sure you want to go back?",
                'Yes, Go Back',
                'btn-danger',
                function() {
                    markPageClean();
                    if (origin === 'dashboard') {
                        window.top.location.href = backUrl;
                    } else {
                        window.location.href = backUrl;
                    }
                }
            );
        } else {
            if (origin === 'dashboard') {
                window.top.location.href = backUrl;
            } else {
                window.location.href = backUrl;
            }
        }
    }

    // Sidebar Darkening & Click-to-Close Logic (Same as asset_main.php)
    const sidebarConfirmationModal = document.getElementById('confirmationModal');
    let sidebarClickHandler = null;

    if (sidebarConfirmationModal) {
        sidebarConfirmationModal.addEventListener('show.bs.modal', function () {
            try {
                const sidebar = window.parent.document.getElementById('sidebar');
                if (sidebar) {
                    sidebar.style.filter = 'brightness(0.5)';
                    sidebar.style.cursor = 'default';     // No pointer cursor
                    sidebar.style.transition = 'filter 0.3s ease';
                    
                    // Disable hover/branding/interaction on children links
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = 'none';
                    });

                    // Add click listener to close modal
                    sidebarClickHandler = function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        // Close the modal instance
                        const modalInstance = bootstrap.Modal.getInstance(sidebarConfirmationModal);
                        if (modalInstance) {
                            modalInstance.hide();
                        } else {
                            // Fallback if instance not retrieved normally
                             new bootstrap.Modal(sidebarConfirmationModal).hide();
                        }
                    };
                    sidebar.addEventListener('click', sidebarClickHandler, true);
                }
            } catch (e) {
                console.log('Sidebar not accessible (likely not in iframe or cross-origin):', e);
            }
        });

        sidebarConfirmationModal.addEventListener('hide.bs.modal', function () {
            try {
                const sidebar = window.parent.document.getElementById('sidebar');
                if (sidebar) {
                    sidebar.style.filter = '';
                    sidebar.style.cursor = '';
                    
                    // Re-enable pointer events on children
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = '';
                    });

                    // cleanup listener
                    if (sidebarClickHandler) {
                        sidebar.removeEventListener('click', sidebarClickHandler, true);
                        sidebarClickHandler = null;
                    }
                }
            } catch (e) {
                console.log('Sidebar not accessible:', e);
            }
        });
    }

    // Sidebar Navigation Guard
    function setupSidebarGuard() {
        try {
            const sidebar = window.parent.document.getElementById('sidebar');
            if (sidebar) {
                const links = sidebar.querySelectorAll('a');
                
                links.forEach(link => {
                    link.addEventListener('click', function(e) {
                         // Only guard if we are in EDITING MODE (dirty)
                         if (isPageDirty()) {
                             e.preventDefault();
                             e.stopPropagation();
                             
                             const targetUrl = this.href;
                             
                             if (!targetUrl || targetUrl.includes('javascript:') || targetUrl === '#' || targetUrl.includes('#')) {
                                 return;
                             }

                             showCustomModal(
                                'Discard Changes?',
                                "You have unsaved changes. Are you sure you want to leave this page?",
                                'Yes, Discard',
                                'btn-danger',
                                function() {
                                    markPageClean();
                                    // Use window.parent.location to navigate the top frame
                                    window.parent.location.href = targetUrl;
                                }
                            );
                         }
                    });
                });
            }
        } catch (e) {
            console.warn("Could not attach sidebar listeners (likely cross-origin):", e);
        }
    }
    
    // Initialize guard on load
    document.addEventListener('DOMContentLoaded', setupSidebarGuard);
    </script>
</body>
</html>
