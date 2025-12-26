<?php
session_start();
require 'db.php';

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

if (isset($_GET['district_id_ajax'])) {
    $district_id = $_GET['district_id_ajax'];
    $stmt = $pdo->prepare("SELECT school_id, name FROM `{$DB_CORE}`.schools WHERE district_id = ? ORDER BY name ASC");
    $stmt->execute([$district_id]);
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($schools);
    exit; // Stop further page rendering
}
?>

<?php
// Fetch all classifications
$classifications = $pdo->query("SELECT classification_id, classification_name FROM `{$DB_ICT}`.asset_classification ORDER BY classification_name ASC")->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Add Asset</title>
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
                        <form action="code.php" method="POST" enctype="multipart/form-data" id="addAssetForm">

                        <div class="row g-3">
                        <?php if ($isAdmin): ?>
<!-- School/Office -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-2">   
                                <label><b>School/Office</b></label>
                                <select name="school_or_office" id="school_or_office" class="form-select">
                                    <option value="School" selected>School</option>
                                    <option value="Office">Office</option>
                                </select>
                            </div>

<!-- Select District -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3" id="district_div">   
                                <label><b>District</b></label>
                                <select name="district_id" id="district_id" class="form-select">
                                    <option value="">-- Select a District --</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT district_id, district_name FROM `{$DB_CORE}`.districts ORDER BY district_name ASC");
                                        foreach ($stmt as $row) {
                                            echo '<option value="' . htmlspecialchars($row['district_id']) . '">' 
                                                . htmlspecialchars($row['district_name']) . '</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Districts</option>';
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Select Office -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-4" id="office_div" style="display:none;"> 
                                <label><b>Office</b></label>
                                <select name="office_id" id="office_id" class="form-select">
                                    <option value="">-- Select an Office --</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT office_id, name FROM `{$DB_CORE}`.offices ORDER BY name ASC");
                                        foreach ($stmt as $row) {
                                            echo '<option value="' . htmlspecialchars($row['office_id']) . '">'
                                                . htmlspecialchars($row['name']) . '</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Offices</option>';
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Select School -------------------------------------------------------------------------------------------------------------->                          
                            <div class="col-md-4" id="school_div">   
                                <label><b>School</b></label>
                                <select name="school_id" id="school_id" class="form-select">
                                    <option value="">-- Select a School --</option>
                                    <!-- Options will be populated dynamically -->
                                </select>
                            </div>
                        <?php else: ?>
                            <!-- Non-admin users: Hidden inputs with their profile data -->
                            <input type="hidden" name="school_or_office" value="<?= ($userType === 'office') ? 'Office' : 'School' ?>">
                            <input type="hidden" name="district_id" value="<?= $userDistrictId ?>">
                            <input type="hidden" name="school_id" value="<?= $userSchoolId ?>">
                            <input type="hidden" name="office_id" value="<?= $userOfficeId ?>">
                            
                            <div class="col-md-12">
                                <div class="alert alert-info py-2 mb-0">
                                    Adding asset for: <strong><?= htmlspecialchars($_SESSION['user']['school_name'] ?? $_SESSION['user']['office_name'] ?? 'Your Account') ?></strong>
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

                                function populateSchools(districtId) {
                                    schoolSelect.innerHTML = '<option value="">-- Select a School --</option>';
                                    // Fetch schools via AJAX
                                    fetch(`asset_add.php?district_id_ajax=${districtId}`)
                                        .then(response => response.json())
                                        .then(data => {
                                            data.forEach(school => {
                                                const option = document.createElement('option');
                                                option.value = school.school_id;
                                                option.textContent = school.name;
                                                schoolSelect.appendChild(option);
                                            });
                                        })
                                        .catch(err => console.error(err));
                                }

                                function populatePersonnel(params) {
                                    const accountableSelect = document.getElementById('accountable_officer');
                                    const custodianSelect = document.getElementById('custodian');
                                    
                                    let url = 'get_personnel.php?';
                                    if (params.school_id) url += `school_id=${params.school_id}`;
                                    else if (params.office_id) url += `office_id=${params.office_id}`;
                                    else if (params.workstation_id) url += `workstation_id=${params.workstation_id}`;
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
                                        })
                                        .catch(err => console.error(err));
                                }

                                function toggleDropdowns() {
                                    if (schoolOfficeSelect.value === "School") {
                                        districtDiv.style.display = "block";
                                        officeDiv.style.display = "none";
                                        officeSelect.selectedIndex = 0;
                                        schoolDiv.style.display = "block";
                                        // Only populate if a district is selected
                                        if(districtSelect.value) {
                                            populateSchools(districtSelect.value);
                                        } else {
                                            schoolSelect.innerHTML = '<option value="">-- Select a School --</option>';
                                        }
                                    } else {
                                        districtDiv.style.display = "none";
                                        schoolDiv.style.display = "none";
                                        officeDiv.style.display = "block";
                                        schoolSelect.innerHTML = '<option value="">-- Select a School --</option>';
                                        districtSelect.selectedIndex = 0;
                                    }
                                    populatePersonnel({}); // Clear personnel when type changes
                                }

                                districtSelect.addEventListener("change", function() {
                                    populateSchools(this.value);
                                    populatePersonnel({}); // Clear
                                });

                                schoolSelect.addEventListener("change", function() {
                                    if(this.value) populatePersonnel({school_id: this.value});
                                    else populatePersonnel({});
                                });

                                officeSelect.addEventListener("change", function() {
                                    if(this.value) populatePersonnel({office_id: this.value});
                                    else populatePersonnel({});
                                });

                                schoolOfficeSelect.addEventListener("change", toggleDropdowns);

                                // Initialize
                                toggleDropdowns();
                            });
                            </script>
                            <?php else: ?>
                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                function populatePersonnel(params) {
                                    const accountableSelect = document.getElementById('accountable_officer');
                                    const custodianSelect = document.getElementById('custodian');
                                    
                                    let url = 'get_personnel.php?';
                                    if (params.school_id) url += `school_id=${params.school_id}`;
                                    else if (params.office_id) url += `office_id=${params.office_id}`;
                                    
                                    fetch(url)
                                        .then(response => response.json())
                                        .then(data => {
                                            const options = data.map(p => `<option value="${p.id}">${p.fullname}</option>`).join('');
                                            accountableSelect.innerHTML = '<option value="">-- Select Accountable Officer --</option>' + options;
                                            custodianSelect.innerHTML = '<option value="">-- Select Custodian/End User --</option>' + options;
                                        })
                                        .catch(err => console.error(err));
                                }
                                
                                // Initialize for non-admin
                                populatePersonnel({
                                    school_id: '<?= $userSchoolId ?>',
                                    office_id: '<?= $userOfficeId ?>'
                                });
                            });
                            </script>
                            <?php endif; ?>

                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const serialInput = document.getElementById('serial_number');
                                const serialError = document.getElementById('serial_error');
                                const saveBtn = document.getElementById('saveBtn') || document.querySelector('button[type="submit"]');

                                serialInput.addEventListener('blur', function() {
                                    const serial = this.value.trim();
                                    if (serial === "" || serial.toLowerCase() === "n/a") {
                                        serialError.style.display = 'none';
                                        this.classList.remove('is-invalid');
                                        if (saveBtn) saveBtn.disabled = false;
                                        return;
                                    }

                                    fetch(`check_serial.php?serial_number=${encodeURIComponent(serial)}`)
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
                                <input type="text" name="property_number" id="property_number" class="form-control" placeholder="e.g. 2025-000789">
                            </div>
<!-- Serial Number -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Serial Number</b></label>
                                <input type="text" name="serial_number" id="serial_number" class="form-control" placeholder="e.g. SN-2025-001">
                                <div id="serial_error" class="text-danger small" style="display:none;">Serial number already exists.</div>
                            </div>

<!-- Asset Name -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Asset Name</b></label>
                                <input type="text" name="asset_name" id="asset_name" list="asset_names" class="form-control" placeholder="e.g. Laptop, Projector">
                                <datalist id="asset_names">
                                    <?php
                                    try {                                   
                                        $sql = "SELECT DISTINCT asset_name FROM {$DB_ICT}.ict_assets ORDER BY asset_name ASC";
                                        $stmt = $pdo->query($sql);
                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                        if ($results) {
                                            foreach ($results as $row) {
                                                echo '<option value="' . htmlspecialchars($row['asset_name']) . '">';
                                            }
                                        } else {
                                            echo '<option disabled>Error Loading Asset Names</option>';
                                        }

                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                    }
                                    ?>
                                </datalist>  
                            </div>

<!-- Unit of Measurement -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Measurement Unit</b></label>
                                <select name="measurement_unit" id="measurement_unit" class="form-select">
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'measurement_unit'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                echo "<option value=\"" . htmlspecialchars($value) . "\">" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Measurement Units</option>';
                                    }
                                    ?>
                                </select>
                            </div>
<!-- Manufacturer -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Manufacturer</b></label>
                                <input type="text" name="manufacturer" id="manufacturer" list="manufacturers" class="form-control" placeholder="e.g. Dell, Sony">
                                <datalist id="manufacturers">
                                    <?php
                                    try {
                                        $sql = "SELECT DISTINCT manufacturer FROM {$DB_ICT}.ict_assets ORDER BY manufacturer ASC";
                                        $stmt = $pdo->query($sql);
                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        if ($results) {
                                            foreach ($results as $row) {
                                                echo '<option value="' . htmlspecialchars($row['manufacturer']) . '">';
                                            }
                                        } else {
                                            echo '<option disabled>Error Loading Manufacturers</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                    }
                                    ?>
                                </datalist>
                            </div>

<!-- Model -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Model</b></label>
                                <input type="text" name="model" id="model" list="models" class="form-control" placeholder="e.g. XPS 15, WH-1000XM5">
                                <datalist id="models">
                                    <?php
                                    try {
                                        $sql = "SELECT DISTINCT model FROM {$DB_ICT}.ict_assets ORDER BY model ASC";
                                        $stmt = $pdo->query($sql);
                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        if ($results) {
                                            foreach ($results as $row) {
                                                echo '<option value="' . htmlspecialchars($row['model']) . '">';
                                            }
                                        } else {
                                            echo '<option disabled>Error Loading Models</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                    }
                                    ?>
                                </datalist>
                            </div>
<!-- Specification -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-6">
                                <label><b>Specification</b></label>
                                <textarea name="specification" id="specification" class="form-control" rows="1" placeholder="e.g. Intel i7, 16GB RAM, 512GB SSD"></textarea>
                            </div>

<!-- Classification -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Classification</b></label>
                                <select name="classification" id="classification" class="form-select">
                                    <option value="">-- Select Classification --</option>
                                    <?php foreach($classifications as $cls): ?>
                                        <option value="<?= htmlspecialchars($cls['classification_id']) ?>"><?= htmlspecialchars($cls['classification_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

<!-- Sub Classification -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Subclassification</b></label>
                                <select name="subclassification" id="subclassification" class="form-select">
                                    <option value="">-- Select Subclassification --</option>
                                </select>
                            </div>

<!-- Category -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Category</b></label>
                                <select name="category" id="category" class="form-select">
                                    <option value="">-- Select Category --</option>
                                </select>
                            </div>

<!-- GL-SL Code (NGAS Code) -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>GL-SL Code (NGAS Code)</b></label>
                                <input type="text" name="glsl" id="glsl" class="form-control" placeholder="e.g. 101-001-001">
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
                                <input type="text" name="uacs" id="uacs" class="form-control" placeholder="e.g. 30101010">
                            </div>

<!-- Acquisition Cost -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Acquisition Cost (Value)</b></label>
                                <input type="text" name="acquisition_cost" id="acquisition_cost" class="form-control" placeholder="e.g. 15000.00">
                            </div>

<!-- Acquisition/Received Date -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Acquisition/Received Date</b></label>
                                <input type="date" name="acquisition_date" id="acquisition_date" class="form-control">
                                <small class="text-muted">(dd/mm/yyyy)</small>
                            </div>

<!-- Estimated Useful Life -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Estimated Userful Life (Years)</b></label>
                                <input type="text" name="estimated_life" id="estimated_life" class="form-control" placeholder="e.g. 5">
                            </div>

<!-- Reference Item Number -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Reference Item Number</b></label>
                                <input type="text" name="reference" id="reference" class="form-control" placeholder="e.g. REF-2025-001">
                            </div>

<!-- Supporting Documents Part 1 -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supporting Documents</b></label>
                                <input type="file" name="supporting_document" id="supporting_document" class="form-control">
                                <small for="is_donation" class="text-muted">(OR/SI/DR/IAR/RRSP)</small> 
                            </div>

<!-- Supporting Documents No. Part 1 -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supporting Document Number</b></label>
                                <input type="text" name="supporting_document_no" id="supporting_document_no" class="form-control" placeholder="e.g. 00012345">
                            </div>  

<!-- Acquisition Mode -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Acquisition Mode</b></label>
                                <select name="acquisition_mode" id="acquisition_mode" class="form-select">
                                    <option value="">-- Select Acquisition Mode --</option>
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'acquisition_mode'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                echo "<option value=\"" . htmlspecialchars($value) . "\">" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Acquisition Modes</option>';
                                    }
                                    ?>
                                </select>
                            </div>
<!-- Source of Acquisition -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Acquisition</b></label>
                                <select name="acquisition_source" id="acquisition_source" class="form-select">
                                    <option value="">-- Select Source of Acquisition --</option>
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'acquisition_source'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                echo "<option value=\"" . htmlspecialchars($value) . "\">" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Acquisition Sources</option>';
                                    }
                                    ?>
                                </select>
                                <input type="checkbox" name="is_donation" id="is_donation" class="form-check-input" value="1">
                                <small for="is_donation" class="text-muted">This is a donation</small>   
                            </div>

<!-- Source of Fund -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <div id="fund_section">
                                    <label><b>Source of Fund</b></label>
                                    <select name="source_of_fund" id="source_of_fund" class="form-select">
                                        <option value="">-- Select Source of Fund --</option>
                                        <?php
                                        try {
                                            $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'source_of_fund'");
                                            $row = $query->fetch(PDO::FETCH_ASSOC);

                                            if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                                $enum_values = str_getcsv($matches[1], ',', "'");
                                                foreach ($enum_values as $value) {
                                                    echo "<option value=\"" . htmlspecialchars($value) . "\">" . htmlspecialchars($value) . "</option>";
                                                }
                                            }
                                        } catch (PDOException $e) {
                                            echo '<option disabled>Error Loading Source of Funds</option>';
                                        }
                                        ?>
                                    </select>
                                </div>

<!-- Donor -------------------------------------------------------------------------------------------------------------->
                                <div id="donor_section" style="display:none;">
                                    <label><b>Donor</b></label>
                                    <input type="text" name="donor" id="donor" class="form-control" list="donors" placeholder="e.g. Department of Education">
                                    <datalist id="donors">
                                        <?php
                                        try {
                                            $sql = "SELECT DISTINCT donor FROM {$DB_ICT}.ict_assets ORDER BY donor ASC";
                                            $stmt = $pdo->query($sql);
                                            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                            if ($results) {
                                                foreach ($results as $row) {
                                                    echo '<option value="' . htmlspecialchars($row['donor']) . '">';
                                                }
                                            } else {
                                                echo '<option disabled>Error Loading Donors</option>';
                                            }
                                        } catch (PDOException $e) {
                                            echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                        }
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
                                        donorInput.value = '';
                                    }
                                }

                                donationCheckbox.addEventListener('change', toggleDonationFields);
                                document.addEventListener('DOMContentLoaded', toggleDonationFields);
                                </script>
                            </div>  

<!-- Accountable Officer -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">  
                                <label><b>Accountable Officer</b></label> 
                                <select name="accountable_officer" id="accountable_officer" class="form-select">
                                    <option value="">-- Select Accountable Officer --</option>
                                    <!-- Options will be populated dynamically -->
                                </select>
                                <small class="text-muted">
                                <input type="checkbox" id="is_custodian" name="is_custodian" value="1" class="form-check-input">
                                    Not the Custodian/End User
                                </small>
                            </div>

<!-- Custodian/End User -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3" id="custodian_field" style="display:none;">   
                                <label><b>Custodian/End User</b></label>
                                <select name="custodian" id="custodian" class="form-select">
                                    <option value="">-- Select Custodian/End User --</option>
                                    <!-- Options will be populated dynamically -->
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
                                    custodianSelect.value = ""; 
                                }
                            });
                            </script>

<!-- Received Date -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Date assigned to Custodian/End User</b></label>
                                <input type="date" name="received_date" id="received_date" class="form-control"> 
                                <small class="text-muted">(dd/mm/yyyy)</small>
                            </div>

<!-- Supporting Documents Part 2 -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supporting Documents</b></label>
                                <input type="file" name="supporting_document_2" id="supporting_document_2" class="form-control">
                                <small class="text-muted">(PAR/ICS/RRSP/RS/WMR)</small>
                            </div>

<!-- Supporting Documents No. Part 2 -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supporting Document Number</b></label>
                                <input type="text" name="supporting_document_no_2" id="supporting_document_no_2" class="form-control" placeholder="e.g. 00012345">
                            </div>  

<!-- Equipment Location -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">  
                                <label><b>Equipment Location</b></label>
                                <input input type="text" name="equipment_location" id="equipment_location" class="form-control" list="locations" placeholder="e.g. Main Office, Room 101">
                                    <datalist id="locations">
                                    <?php
                                        try {
                                    
                                            $sql = "SELECT DISTINCT equipment_location FROM {$DB_ICT}.ict_assets ORDER BY equipment_location ASC";
                                            $stmt = $pdo->query($sql);

                                            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                            if ($results) {
                                                foreach ($results as $row) {
                                                    echo '<option value="' . htmlspecialchars($row['equipment_location']) . '">';
                                                }
                                            } else {
                                                echo '<option disabled>Error Loading Equipment Locations</option>';
                                            }

                                        } catch (PDOException $e) {
                                            echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                        }
                                        ?>
                                </datalist>
                            </div>

<!-- Equipment Condition -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Equipment Condition</b></label>
                                <select name="equipment_condition" id="equipment_condition" class="form-select">
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'equipment_condition'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                
                                                echo "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Equipment Conditions</option>';
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Supplier/Distributor Name -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supplier/Distributor Name</b></label>
                                <input type="text" name="supplier_distributor" id="supplier_distributor" class="form-control" list="supplier_distributor" placeholder="e.g. ABC Supplies Co.">
                                <datalist id="supplier_distributor">
                                    <?php
                                    try {
                                
                                        $sql = "SELECT DISTINCT supplier_distributor FROM {$DB_ICT}.ict_assets ORDER BY supplier_distributor ASC";
                                        $stmt = $pdo->query($sql);

                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                        if ($results) {
                                            foreach ($results as $row) {
                                                echo '<option value="' . htmlspecialchars($row['supplier_distributor']) . '">';
                                            }
                                        } else {
                                            echo '<option disabled>Error Loading Suppliers/Distributors</option>';
                                        }

                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                    }
                                        ?>
                                </datalist>
                            </div>

<!-- Supplier/Distributor Contact -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3">
                                <label><b>Supplier/Distributor Contact</b></label>
                                <input name="supplier_contact" id="supplier_contact" class="form-control" list="contacts" placeholder="e.g. 09123456789">
                                <datalist id="contacts">
                                    <?php
                                    try {
                                
                                        $sql = "SELECT DISTINCT dcp_supplier_contact FROM {$DB_ICT}.ict_assets ORDER BY dcp_supplier_contact ASC";
                                        $stmt = $pdo->query($sql);

                                        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                        if ($results) {
                                            foreach ($results as $row) {
                                                echo '<option value="' . htmlspecialchars($row['dcp_supplier_contact']) . '">';
                                            }
                                        } else {
                                            echo '<option disabled>No accountable officer found</option>';
                                        }

                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                    }
                                        ?>
                                </datalist>
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
<!-- Under Warranty -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-12">
                                <label>
                                <input type="checkbox" name="is_warranty" id="is_warranty" value="1" class="form-check-input">
                                    Under Warranty
                                </label>
                                <br>
                            </div>
     
<!-- End of Warranty -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3" id="warranty_field" style="display:none;">
                                <label><b>End of Warranty</b></label>
                                <input type="date" name="end_of_warranty" id="end_of_warranty" class="form-control">
                                <small class="text-muted">(dd/mm/yyyy)</small>
                            </div>
                            <script>
                            // Toggle visibility of DCP fields
                            const warrantyCheckbox = document.getElementById('is_warranty');
                            const warrantyFields = document.getElementById('warranty_field');  
                            const warrantySelects = document.getElementById('end_of_warranty');

                            warrantyCheckbox.addEventListener('change', function() {
                                if (this.checked) {
                                    warrantyFields.style.display = 'block';
                                } else {
                                    warrantyFields.style.display = 'none';
                                    warrantySelects.value = ""; 
                                }
                            });
                            </script>
                        </div>

<!-- DepED Computerization Program Asset -------------------------------------------------------------------------------------------------------------->
                        <div class="row g-3 mt-1">
                            <label>
                                <input type="checkbox" id="is_dcp" name="is_dcp" value="1" class="form-check-input">
                                DepED Computerization Program Asset
                            </label>
                        </div>

<!-- Hide/Show DCP Fields -------------------------------------------------------------------------------------------------------------->                   
                        <div class="row g-3 mt-1">
<!-- DCP Batch No. -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-2 dcp-field" style="display:none;">
                                <label><b>DCP Batch Number</b></label>
                                <input type="text" name="dcp_batch_no" id="dcp_batch_no" class="form-control" placeholder="e.g. 48">
                            </div>

<!-- DCP Package Name -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-3 dcp-field" style="display:none;">
                                <label><b>DCP Package Name</b></label>
                                <input list="packages" name="dcp_package_name" id="dcp_package_name" class="form-control" placeholder="e.g. Laptop Package A, Smart TV Package">
                                <datalist id="packages">
                                    <?php
                                    try {
                                        $sql = "SELECT DISTINCT dcp_package_name FROM {$DB_ICT}.ict_assets ORDER BY dcp_package_name ASC";
                                        $stmt = $pdo->query($sql);
                                        foreach ($stmt as $row) {
                                            echo '<option value="' . htmlspecialchars($row['dcp_package_name']) . '">';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading DCP Package Names</option>';
                                    }
                                    ?>
                                </datalist>
                            </div>

<!-- DCP Target Delivery -------------------------------------------------------------------------------------------------------------->
                            <div class="col-md-2 dcp-field" style="display:none;">
                                <label><b>DCP Target Delivery</b></label>
                                <input type="date" name="dcp_target_delivery" id="dcp_target_delivery" class="form-control">
                                <small class="text-muted">(dd/mm/yyyy)</small>
                            </div>

<!-- Remarks -------------------------------------------------------------------------------------------------------------->       
                            <div class="col-md-5">
                                <label><b>Remarks</b></label>
                                <textarea name="remarks" id="remarks" class="form-control" rows="1" placeholder="e.g. For repair, New item, Donated"></textarea>
                            </div>
                        </div>  

                        <script>
                            const dcpCheckbox = document.getElementById('is_dcp');
                            const dcpFields = document.querySelectorAll('.dcp-field');
                            const dcpSelects = document.getElementById('dcp_batch_no');
                            const dcpSelects2 = document.getElementById('dcp_package_name');
                            const dcpSelects3 = document.getElementById('dcp_target_delivery');

                            dcpCheckbox.addEventListener('change', function () {
                                if (this.checked) {
                                    dcpFields.forEach(field => field.style.display = 'block');
                                } else {
                                    dcpFields.forEach(field => field.style.display = 'none');
                                    dcpSelects.value = ""; 
                                    dcpSelects2.value = ""; 
                                    dcpSelects3.value = ""; 
                                }
                            });
                        </script>

<!-- Transaction Type -------------------------------------------------------------------------------------------------------------->
 <?php /*
                            <div class="mb-3">
                                <label for="transaction_type" style="font-weight:bold;">Transaction Type</label>
                                <select name="transaction_type" id="transaction_type" class="form-select">
                                    <option value="">-- Select Transaction Type --</option>
                                    <?php
                                    try {
                                        $query = $pdo->query("SHOW COLUMNS FROM $DB_ICT.ict_assets LIKE 'transaction_type'");
                                        $row = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($row && preg_match("/^enum\((.*)\)$/", $row['Type'], $matches)) {
                                            $enum_values = str_getcsv($matches[1], ',', "'");
                                            foreach ($enum_values as $value) {
                                                
                                                echo "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($value) . "</option>";
                                            }
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error Loading Transaction Types</option>';
                                    }
                                    ?>
                                </select>
                            </div>*/ ?>
      
<!-- Save Asset Button -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3 mt-3">
                                <input type="hidden" name="save_asset" value="1">
                                <button type="button" id="saveBtn" class="btn btn-primary rounded-pill" onclick="confirmAdd()"><i class="bi bi-save"></i> Save Asset</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/intercept_nav.js"></script>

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

    <script>
    function confirmAdd() {
        var form = document.getElementById('addAssetForm');
        if (!form) {
            console.error("Form 'addAssetForm' not found!");
            return;
        }

        var modalElement = document.getElementById('confirmationModal');
        var modalBody = document.getElementById('confirmationModalBody');
        var confirmBtn = document.getElementById('confirmationModalConfirmBtn');

        // Customize Modal
        document.getElementById('confirmationModalLabel').textContent = 'Save Asset?';
        modalBody.textContent = "Do you want to save this new asset?";
        // Keep the rounded-pill class when setting class
        confirmBtn.className = "btn btn-primary px-4 rounded-pill"; 
        confirmBtn.textContent = "Yes, Save it!";
        
        // Set Action
        confirmBtn.onclick = function() {
            if (typeof markPageClean === 'function') markPageClean();
            
            // Manually restore sidebar state before unload
            try {
                const sidebar = window.parent.document.getElementById('sidebar');
                if (sidebar) {
                    sidebar.style.filter = '';
                    sidebar.style.cursor = '';
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = '';
                    });
                }
            } catch (e) {}

            form.submit();
        };

        // Show Modal
        var myModal = new bootstrap.Modal(modalElement);
        myModal.show();
    }

    function showCustomModal(title, message, confirmText, confirmClass, callback) {
        var modalElement = document.getElementById('confirmationModal');
        var modalTitle = document.getElementById('confirmationModalLabel');
        var modalBody = document.getElementById('confirmationModalBody');
        var confirmBtn = document.getElementById('confirmationModalConfirmBtn');

        modalTitle.textContent = title;
        modalBody.textContent = message;
        confirmBtn.textContent = confirmText;
        // Ensure rounded-pill is added if not present in confirmClass, or reconstruct the class string
        // The user usually passes 'btn-danger', so we append 'px-4 rounded-pill'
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
        
        const form = document.getElementById('addAssetForm');
        if (!form) return false;
        
        const formData = new FormData(form);
        for (let pair of formData.entries()) {
            // Skip non-data fields or defaults
            if (['school_or_office', 'save_asset', 'district_id'].includes(pair[0])) continue;
            
            // If any value exists and is not empty string
            if (pair[1] && pair[1] instanceof File && pair[1].size > 0) return true;
            if (typeof pair[1] === 'string' && pair[1].trim() !== '') return true;
        }
        return false;
    }

    function markPageClean() {
        pageIsClean = true;
    }

    function confirmBack() {
        if (isPageDirty()) {
            showCustomModal(
                'Discard Changes?',
                "You have unsaved changes. Are you sure you want to go back?",
                'Yes, Go Back',
                'btn-danger',
                function() {
                    markPageClean();
                    window.location.href = 'asset_main.php';
                }
            );
        } else {
            window.location.href = 'asset_main.php';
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
                // We targeting ALL links in the sidebar
                const links = sidebar.querySelectorAll('a');
                
                links.forEach(link => {
                    // Remove any existing listeners to avoid duplicates (though difficult without named reference, 
                    // this function runs once on load).
                    
                    link.addEventListener('click', function(e) {
                         // Check if the sidebar is currently "disabled" by the modal (pointer-events: none)
                         // If it is, this click will likely not even fire, or we shouldn't interfere with the modal logic.
                         // However, if the modal is CLOSED, we want to intercept.
                         
                         if (isPageDirty()) {
                             // Use e.preventDefault() to stop navigation
                             e.preventDefault();
                             e.stopPropagation();
                             
                             const targetUrl = this.href;
                             
                             // Don't intercept if it's a javascript: void(0) or similar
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