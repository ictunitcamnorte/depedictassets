<?php
session_start();
date_default_timezone_set('Asia/Manila');
require 'db.php'; 
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

// ---------------- ADD PROFILE ---------------------------------------------------------------------------------------------------------
if (isset($_POST['save_profile'])) {

    // Basic fields
    $school_or_office = $_POST['school_or_office'] ?? null;
    $school_id = !empty($_POST['school']) ? $_POST['school'] : null;
    $office_id = !empty($_POST['office']) ? $_POST['office'] : null;
    $beis_school_id = $_POST['beis_school_id'] ?? null;
    $gps_latitude = $_POST['gps_latitude'] ?? null;
    $gps_longitude = $_POST['gps_longitude'] ?? null;
    $municipality = $_POST['municipality'] ?? null;
    $barangay = $_POST['barangay'] ?? null;
    $address = $_POST['address'] ?? null;
    $uacs = $_POST['uacs'] ?? null;
    $head_id = $_POST['head_id'] ?? null;
    $contact_no1 = $_POST['contact_no1'] ?? null;
    $contact_no2 = $_POST['contact_no2'] ?? null;
    $enrollment = $_POST['enrollment'] ?? null;
    $num_classrooms = $_POST['num_classrooms'] ?? null;
    $num_teachers = $_POST['num_teachers'] ?? null;
    $transactions = $_POST['transactions'] ?? null;
    $support_network = isset($_POST['support_network']) ? 1 : 0;
            $support_bandwidth = isset($_POST['support_bandwidth']) ? 1 : 0;
    $password = $_POST['password'] ?? '';

    // Handle School/Office toggle
    if ($school_or_office === 'School') {
        $office_id = null;
    } elseif ($school_or_office === 'Office') {
        $school_id = null;
    } else {
        $school_id = null;
        $office_id = null;
    }

    // Check required field
    if (!empty($school_id) || !empty($office_id)) {
        try {

            // ---------------- CHECK FOR EXISTING ACCOUNT ----------------
            if ($school_or_office === 'School') {
                $checkStmt = $pdo->prepare("
                    SELECT COUNT(*) FROM $DB_ICT.workstation_profiles
                    WHERE school_id = :school_id OR beis_school_id = :beis_school_id
                ");
                $checkStmt->execute([
                    ':school_id' => $school_id,
                    ':beis_school_id' => $beis_school_id
                ]);
            } else { // Office
                $checkStmt = $pdo->prepare("
                    SELECT COUNT(*) FROM $DB_ICT.workstation_profiles
                    WHERE office_id = :office_id
                ");
                $checkStmt->execute([
                    ':office_id' => $office_id
                ]);
            }

            $exists = $checkStmt->fetchColumn();

            if ($exists > 0) {
    $_SESSION['message'] = "Error There is an existing profile";

    if (!empty($_POST['form_source']) && $_POST['form_source'] === "user") {
        header("Location: profile_add_user.php"); // probably the correct page for user
    } else {
        header("Location: profile_add.php"); // admin version
    }
    exit; // make sure exit comes **after** header
}

            // ---------------- INSERT NEW PROFILE ----------------
            $profile_id = uuid_v4(); // Generate UUID

            $stmt = $pdo->prepare("
                INSERT INTO $DB_ICT.workstation_profiles (
                    id, 
                    school_id,
                    office_id,
                    beis_school_id,
                    password,
                    gps_latitude, 
                    gps_longitude,
                    municipality,
                    barangay,
                    address,
                    uacs,
                    head_id, 
                    contact_no1,
                    contact_no2, 
                    enrollment,
                    num_classrooms,
                    num_teachers,
                    transactions,
                    support_network,
                    support_bandwidth,
                    added_by,
                    created_at
                ) VALUES (
                    :id, 
                    :school_id,
                    :office_id,
                    :beis_school_id,
                    :password,
                    :gps_latitude,
                    :gps_longitude,
                    :municipality,
                    :barangay,
                    :address,
                    :uacs,
                    :head_id, 
                    :contact_no1,
                    :contact_no2, 
                    :enrollment, 
                    :num_classrooms, 
                    :num_teachers,
                    :transactions,
                    :support_network,
                    :support_bandwidth,
                    :added_by,
                    :created_at
                )
            ");

            // DETERMINE CURRENT USER - Similar to Asset Module
            $userRole   = $_SESSION['user']['role'] ?? '';
            $userSchool = $_SESSION['user']['school_name'] ?? '';
            $userOffice = $_SESSION['user']['office_name'] ?? '';
            $userName   = $_SESSION['user']['username'] ?? '';

            $currentUser = "User";
            if ($userRole === 'admin' || $userName === 'Admin') {
                $currentUser = "Admin";
            } elseif (!empty($userSchool)) {
                $currentUser = $userSchool;
            } elseif (!empty($userOffice)) {
                $currentUser = $userOffice;
            }

            $stmt->execute([
                ':id' => $profile_id,
                ':school_id' => $school_id ?: null,
                ':office_id' => $office_id ?: null,
                ':beis_school_id' => $beis_school_id ?: null,
                ':password' => $password,
                ':gps_latitude' => $gps_latitude,
                ':gps_longitude' => $gps_longitude,
                ':municipality' => $municipality,
                ':barangay' => $barangay,
                ':address' => $address,
                ':uacs' => $uacs,
                ':head_id' => $head_id,
                ':contact_no1' => $contact_no1,
                ':contact_no2' => $contact_no2,
                ':enrollment' => $enrollment,
                ':num_classrooms' => $num_classrooms,
                ':num_teachers' => $num_teachers,
                ':transactions' => $transactions,
                ':support_network' => $support_network,
                ':support_bandwidth' => $support_bandwidth,
                ':added_by' => $currentUser,
                ':created_at' => date('Y-m-d H:i:s')
            ]);

            $_SESSION['message'] = "Profile has been added successfully.";

            // -------------- REDIRECTION FIX --------------
            if (!empty($_POST['form_source']) && $_POST['form_source'] === "user") {
                header("Location: profile_main_user.php");
            } else {
                header("Location: profile_main.php");
            }
            exit;

        } catch (PDOException $e) {
            $_SESSION['message'] = "Database Error: " . $e->getMessage();
            
            if (!empty($_POST['form_source']) && $_POST['form_source'] === "user") {
                header("Location: profile_add_user.php");
            } else {
                header("Location: profile_add.php");
            }
            exit;
        }

    } else {
        $_SESSION['message'] = "Error: Missing School or Office ID.";

        if (!empty($_POST['form_source']) && $_POST['form_source'] === "user") {
            header("Location: profile_add_user.php");
        } else {
            header("Location: profile_add.php");
        }
        exit;
    }
}

// ---------------- DELETE Profile ---------------------------------------------------------------------------------------------------------
// ---------------- DELETE Profile ---------------------------------------------------------------------------------------------------------
if (isset($_POST['delete_profile'])) {
    $profile_id = $_POST['delete_profile'] ?? null;

    if ($profile_id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM $DB_ICT.workstation_profiles WHERE id = :id");
            $stmt->execute([':id' => $profile_id]);

            $_SESSION['message'] = "Profile Deleted Successfully";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error deleting profile: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "Invalid Profile ID.";
    }

    header("Location: profile_main.php");
    exit;
}

// ---------------- DELETE BULK Profiles ------------------------------------------------------------------------------------------------
if (isset($_POST['delete_bulk_profiles'])) {
    $ids = $_POST['ids'] ?? [];

    if (!empty($ids) && is_array($ids)) {
        try {
            // Create placeholders for IN clause
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            $sql = "DELETE FROM $DB_ICT.workstation_profiles WHERE id IN ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($ids);

            $_SESSION['message'] = "Selected Profiles Deleted Successfully";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error deleting profiles: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "No profiles selected for deletion.";
    }

    header("Location: profile_main.php");
    exit;
}


// ---------------- ADD ASSET ---------------------------------------------------------------------------------------------------------
if (isset($_POST['save_asset'])) {
    // Determine the current user identity
    $userRole   = $_SESSION['user']['role'] ?? '';
    $userSchool = $_SESSION['user']['school_name'] ?? '';
    $userOffice = $_SESSION['user']['office_name'] ?? '';
    $userName   = $_SESSION['user']['username'] ?? '';

    $currentUser = "User";
    if ($userRole === 'admin' || $userName === 'Admin') {
        $currentUser = "Admin";
    } elseif (!empty($userSchool)) {
        $currentUser = $userSchool;
    } elseif (!empty($userOffice)) {
        $currentUser = $userOffice;
    }


    $school_or_office = $_POST['school_or_office'] ?? null; // CHECKED
    $district_id = !empty($_POST['district_id']) ? $_POST['district_id'] : null; // CHECKED
    $school_id = !empty($_POST['school_id']) ? $_POST['school_id'] : null; // CHECKED
    $office_id = !empty($_POST['office_id']) ? $_POST['office_id'] : null; // CHECKED

        // Handle which dropdown was selected
    if ($school_or_office === 'School') {
        $district_id = $_POST['district_id'] ?? null;
        $school_id = $_POST['school_id'] ?? null;
        $office_id = null; // make sure office_id is empty
    } elseif ($school_or_office === 'Office') {
        $district_id = null; // no district if office selected
        $office_id = $_POST['office_id'] ?? null;
        $school_id = null; // make sure school_id is empty
    } else {
        $district_id = null;
        $school_id = null;
        $office_id = null;
    }

    $property_number = trim($_POST['property_number'] ?? ''); // CHECKED
    $serial_number = trim($_POST['serial_number'] ?? ''); // CHECKED
    $asset_name = $_POST['asset_name'] ?? null; // CHECKED
    $measurement_unit = $_POST['measurement_unit'] ?? null; // CHECKED
    $manufacturer = $_POST['manufacturer'] ?? null; // CHECKED
    $model = $_POST['model'] ?? null; // CHECKED
    $specification = $_POST['specification'] ?? null; // CHECKED
    $classification_id = !empty($_POST['classification']) ? $_POST['classification'] : null; // CHECKED
    $subclassification_id = !empty($_POST['subclassification']) ? $_POST['subclassification'] : null; // CHECKED
    $category_id = !empty($_POST['category']) ? $_POST['category'] : null; // CHECKED
    $glsl = trim($_POST['glsl'] ?? ''); // CHECKED
    $uacs = trim($_POST['uacs'] ?? ''); // CHECKED
    $acquisition_cost = trim($_POST['acquisition_cost'] ?? ''); // CHECKED
    $acquisition_date = $_POST['acquisition_date'] ?? null; // CHECKED
    $estimated_life = trim($_POST['estimated_life'] ?? ''); // CHECKED
    $reference = trim($_POST['reference'] ?? ''); // CHECKED
    
    $supporting_document = null; // CHECKED 
    // Check if a file was uploaded Part 1
    if (isset($_FILES['supporting_document']) && $_FILES['supporting_document']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/supporting_document/'; // folder where files are stored
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true); // create folder if not exists
        }

        $fileTmpPath = $_FILES['supporting_document']['tmp_name'];
        $fileName = basename($_FILES['supporting_document']['name']);
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);

        // create a unique file name
        $newFileName = uniqid('doc_') . '.' . $fileExtension;
        $destination = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destination)) {
            $supporting_document = $destination; // save path to DB
        } else {
            $_SESSION['message'] = "Failed to move uploaded file.";
            header("Location: asset_add.php");
            exit;
        }
    }

    $supporting_document_no = trim($_POST['supporting_document_no'] ?? ''); // CHECKED
    $acquisition_mode = $_POST['acquisition_mode'] ?? null; // CHECKED
    $acquisition_source = $_POST['acquisition_source'] ?? null; // CHECKED
    $source_of_fund = $_POST['source_of_fund'] ?? null; // CHECKED
    $donor = $_POST['donor'] ?? null; // CHECKED
    //$transaction_type = $_POST['transaction_type'] ?? null; // CHECKED
    $accountable_officer = $_POST['accountable_officer'] ?? null; // CHECKED
    $custodian = $_POST['custodian'] ?? null; // CHECKED
    $received_date = $_POST['received_date'] ?? null; // CHECKED
    
    $supporting_document_2 = null; // CHECKED
    // Check if a file was uploaded Part 2
    if (isset($_FILES['supporting_document_2']) && $_FILES['supporting_document_2']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/supporting_document_2/'; // folder where files are stored
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true); // create folder if not exists
        }

        $fileTmpPath = $_FILES['supporting_document_2']['tmp_name'];
        $fileName = basename($_FILES['supporting_document_2']['name']);
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);

        // create a unique file name
        $newFileName = uniqid('doc_') . '.' . $fileExtension;
        $destination = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destination)) {
            $supporting_document_2 = $destination; // save path to DB
        } else {
            $_SESSION['message'] = "Failed to move uploaded file.";
            header("Location: asset_add.php");
            exit;
        }
    }
    
    $supporting_document_no_2 = trim($_POST['supporting_document_no_2'] ?? ''); // CHECKED
    $equipment_location = $_POST['equipment_location'] ?? null; // CHECKED
    $equipment_condition = $_POST['equipment_condition'] ?? null; // CHECKED
    $supplier_distributor = $_POST['supplier_distributor'] ?? null; // CHECKED
    $supplier_contact = $_POST['supplier_contact'] ?? null; // CHECKED
    $is_warranty = isset($_POST['is_warranty']) ? 1 : 0; // CHECKED
    $end_of_warranty = $_POST['end_of_warranty'] ?? null; // CHECKED
    $is_dcp = isset($_POST['is_dcp']) ? 1 : 0; // CHECKED
    $dcp_batch_no = trim($_POST['dcp_batch_no'] ?? ''); // CHECKED
    $dcp_package_name = trim($_POST['dcp_package_name'] ?? ''); // CHECKED
    $dcp_target_delivery = $_POST['dcp_target_delivery'] ?? null; // CHECKED
    $remarks = trim($_POST['remarks'] ?? ''); // CHECKED
    
    // Date Format   
    foreach (['acquisition_date', 'received_date', 'end_of_warranty', 'dcp_target_delivery'] as $dateField) {
        if (!empty($$dateField)) {
            $$dateField = date('Y/m/d', strtotime($$dateField));
        }
    }
    // Check Serial Number Uniqueness
    if (!empty($serial_number) && strtolower($serial_number) !== 'n/a') {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM $DB_ICT.ict_assets WHERE serial_number = ?");
        $checkStmt->execute([$serial_number]);
        if ($checkStmt->fetchColumn() > 0) {
            $_SESSION['message'] = "Error: Serial Number '$serial_number' already exists.";
            header("Location: asset_add.php");
            exit;
        }
    }

    if (!empty($school_id) || !empty($office_id)) {
        try {
            // Generate UUID (function from db.php)
            $asset_id = uuid_v4();

            $stmt = $pdo->prepare("
                INSERT INTO $DB_ICT.ict_assets (id, 
                district_id,
                school_id, 
                office_id, 
                property_number,
                serial_number,
                asset_name, 
                measurement_unit,
                manufacturer, 
                model,
                specification,
                classification_id,
                subclassification_id,
                category_id,
                glsl,
                uacs,
                acquisition_cost,
                acquisition_date,
                estimated_life,
                reference,
                supporting_document,
                supporting_document_no,
                acquisition_mode,
                acquisition_source,
                source_of_fund,
                donor,
                accountable_officer, 
                custodian,
                received_date,
                supporting_document_2,
                supporting_document_no_2,
                equipment_location,
                equipment_condition,
                supplier_distributor,
                supplier_contact,
                is_warranty,
                end_of_warranty,
                is_dcp,
                dcp_batch_no,
                dcp_package_name,
                dcp_target_delivery,
                remarks,
                added_by,
                created_at)
                
                VALUES (:id, 
                :district_id,
                :school_id, 
                :office_id,
                :property_number, 
                :serial_number, 
                :asset_name, 
                :measurement_unit,
                :manufacturer, 
                :model,
                :specification, 
                :classification_id,
                :subclassification_id,
                :category_id,
                :glsl,
                :uacs,
                :acquisition_cost,
                :acquisition_date,
                :estimated_life,
                :reference,
                :supporting_document,
                :supporting_document_no,
                :acquisition_mode,
                :acquisition_source,
                :source_of_fund, 
                :donor,
                :accountable_officer, 
                :custodian,
                :received_date,
                :supporting_document_2,
                :supporting_document_no_2,
                :equipment_location,
                :equipment_condition,
                :supplier_distributor,
                :supplier_contact,
                :is_warranty,
                :end_of_warranty,
                :is_dcp,
                :dcp_batch_no,
                :dcp_package_name,
                :dcp_target_delivery,
                :remarks,
                :added_by,
                :created_at)
            ");

            $stmt->execute([
                ':id' => $asset_id,
                ':district_id' => !empty($district_id) ? $district_id : null,
                ':school_id' => !empty($school_id) ? $school_id : null,
                ':office_id' => !empty($office_id) ? $office_id : null,
                ':property_number' => $property_number,
                ':serial_number' => $serial_number,
                ':asset_name' => $asset_name,
                ':measurement_unit' => $measurement_unit,
                ':manufacturer' => $manufacturer,
                ':model' => $model,
                ':specification' => $specification,
                ':classification_id' => $classification_id,
                ':subclassification_id' => $subclassification_id,
                ':category_id' => $category_id,
                ':glsl' => $glsl,
                ':uacs' => $uacs,
                ':acquisition_cost' => $acquisition_cost,
                ':acquisition_date' => $acquisition_date,
                ':estimated_life' => $estimated_life,
                ':reference' => $reference,
                ':supporting_document' => $supporting_document,
                ':supporting_document_no' => $supporting_document_no,
                ':acquisition_mode' => $acquisition_mode,
                ':acquisition_source' => $acquisition_source,
                ':source_of_fund' => $source_of_fund,
                ':donor' => $donor,
                ':accountable_officer' => $accountable_officer,
                ':custodian' => $custodian,
                ':received_date' => $received_date,
                ':supporting_document_2' => $supporting_document_2,
                ':supporting_document_no_2' => $supporting_document_no_2,
                ':equipment_location' => $equipment_location,
                ':equipment_condition' => $equipment_condition,
                ':supplier_distributor' => $supplier_distributor,
                ':supplier_contact' => $supplier_contact,
                ':is_warranty' => $is_warranty,
                ':end_of_warranty' => $end_of_warranty,
                ':is_dcp' => $is_dcp,
                ':dcp_batch_no' => $dcp_batch_no,
                ':dcp_package_name' => $dcp_package_name,
                ':dcp_target_delivery' => $dcp_target_delivery,
                ':remarks' => $remarks,
                ':added_by' => $currentUser,
                ':created_at' => date('Y-m-d H:i:s')
            ]); 

            $_SESSION['message'] = "Asset Added Successfully";
            header("Location: asset_main.php");
            exit;

        } catch (PDOException $e) {
            $_SESSION['message'] = "Database Error: " . $e->getMessage();
            header("Location: asset_add.php");
            exit;
        }

    } else {
        $_SESSION['message'] = "Kalabasa";
        header("Location: asset_add.php");
        exit;
    }
}

// ---------------- UPDATE ASSET DETAILS ---------------------------------------------------------------------------------------------------------
if (isset($_POST['update_asset'])) {
    // Determine the current user identity
    $userRole   = $_SESSION['user']['role'] ?? '';
    $userSchool = $_SESSION['user']['school_name'] ?? '';
    $userOffice = $_SESSION['user']['office_name'] ?? '';
    $userName   = $_SESSION['user']['username'] ?? '';

    $currentUser = "User";
    if ($userRole === 'admin' || $userName === 'Admin') {
        $currentUser = "Admin";
    } elseif (!empty($userSchool)) {
        $currentUser = $userSchool;
    } elseif (!empty($userOffice)) {
        $currentUser = $userOffice;
    }

    $asset_id = $_POST['asset_id'] ?? null;

    if (!$asset_id) {
        $_SESSION['message'] = "Invalid Asset ID.";
        header("Location: asset_main.php");
        exit;
    }

    $school_or_office = $_POST['school_or_office'] ?? null;
    $district_id = !empty($_POST['district_id']) ? $_POST['district_id'] : null;
    $school_id = !empty($_POST['school_id']) ? $_POST['school_id'] : null;
    $office_id = !empty($_POST['office_id']) ? $_POST['office_id'] : null;

    // Handle which dropdown was selected
    if ($school_or_office === 'School') {
        $office_id = null; 
    } elseif ($school_or_office === 'Office') {
        $district_id = null;
        $school_id = null;
    } else {
        $district_id = null;
        $school_id = null;
        $office_id = null;
    }

    $property_number = trim($_POST['property_number'] ?? '');
    $serial_number = trim($_POST['serial_number'] ?? '');
    $asset_name = $_POST['asset_name'] ?? null;
    $measurement_unit = $_POST['measurement_unit'] ?? null;
    $manufacturer = $_POST['manufacturer'] ?? null;
    $model = $_POST['model'] ?? null;
    $specification = $_POST['specification'] ?? null;
    $classification_id = !empty($_POST['classification']) ? $_POST['classification'] : null;
    $subclassification_id = !empty($_POST['subclassification']) ? $_POST['subclassification'] : null;
    $category_id = !empty($_POST['category']) ? $_POST['category'] : null;
    $glsl = trim($_POST['glsl'] ?? '');
    $uacs = trim($_POST['uacs'] ?? '');
    $acquisition_cost = trim($_POST['acquisition_cost'] ?? '');
    $acquisition_date = $_POST['acquisition_date'] ?? null;
    $estimated_life = trim($_POST['estimated_life'] ?? '');
    $reference = trim($_POST['reference'] ?? '');
    
    // File Upload 1 Logic
    $supporting_document_sql = "";
    $supporting_document_val = null;

    if (isset($_FILES['supporting_document']) && $_FILES['supporting_document']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/supporting_document/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileTmpPath = $_FILES['supporting_document']['tmp_name'];
        $fileName = basename($_FILES['supporting_document']['name']);
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        $newFileName = uniqid('doc_') . '.' . $fileExtension;
        $destination = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destination)) {
            $supporting_document_sql = ", supporting_document = :supporting_document";
            $supporting_document_val = $destination;
        }
    }

    $supporting_document_no = trim($_POST['supporting_document_no'] ?? '');
    $acquisition_mode = $_POST['acquisition_mode'] ?? null;
    $acquisition_source = $_POST['acquisition_source'] ?? null;
    $source_of_fund = $_POST['source_of_fund'] ?? null;
    $donor = $_POST['donor'] ?? null;
    $accountable_officer = $_POST['accountable_officer'] ?? null;
    $custodian = $_POST['custodian'] ?? null;
    $received_date = $_POST['received_date'] ?? null;

    // File Upload 2 Logic
    $supporting_document_2_sql = "";
    $supporting_document_2_val = null;

    if (isset($_FILES['supporting_document_2']) && $_FILES['supporting_document_2']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/supporting_document_2/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileTmpPath = $_FILES['supporting_document_2']['tmp_name'];
        $fileName = basename($_FILES['supporting_document_2']['name']);
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        $newFileName = uniqid('doc_') . '.' . $fileExtension;
        $destination = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destination)) {
            $supporting_document_2_sql = ", supporting_document_2 = :supporting_document_2";
            $supporting_document_2_val = $destination;
        }
    }

    $supporting_document_no_2 = trim($_POST['supporting_document_no_2'] ?? '');
    $equipment_location = $_POST['equipment_location'] ?? null;
    $equipment_condition = $_POST['equipment_condition'] ?? null;
    $supplier_distributor = $_POST['supplier_distributor'] ?? null;
    $supplier_contact = $_POST['supplier_contact'] ?? null;
    $is_warranty = isset($_POST['is_warranty']) ? 1 : 0;
    $end_of_warranty = $_POST['end_of_warranty'] ?? null;
    $is_dcp = isset($_POST['is_dcp']) ? 1 : 0;
    $dcp_batch_no = trim($_POST['dcp_batch_no'] ?? '');
    $dcp_package_name = trim($_POST['dcp_package_name'] ?? '');
    $dcp_target_delivery = $_POST['dcp_target_delivery'] ?? null;
    $remarks = trim($_POST['remarks'] ?? '');

    // Date Format
    foreach (['acquisition_date', 'received_date', 'end_of_warranty', 'dcp_target_delivery'] as $dateField) {
        if (!empty($$dateField)) {
            $$dateField = date('Y/m/d', strtotime($$dateField));
        }
    }
    // Check Serial Number Uniqueness
    if (!empty($serial_number) && strtolower($serial_number) !== 'n/a') {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM $DB_ICT.ict_assets WHERE serial_number = ? AND id != ?");
        $checkStmt->execute([$serial_number, $asset_id]);
        if ($checkStmt->fetchColumn() > 0) {
            $_SESSION['message'] = "Error: Serial Number '$serial_number' already exists.";
            header("Location: asset_view.php?id=" . $asset_id);
            exit;
        }
    }

    try {
        $query = "UPDATE $DB_ICT.ict_assets SET 
                district_id = :district_id,
                school_id = :school_id, 
                office_id = :office_id, 
                property_number = :property_number,
                serial_number = :serial_number,
                asset_name = :asset_name, 
                measurement_unit = :measurement_unit,
                manufacturer = :manufacturer, 
                model = :model,
                specification = :specification,
                classification_id = :classification_id,
                subclassification_id = :subclassification_id,
                category_id = :category_id,
                glsl = :glsl,
                uacs = :uacs,
                acquisition_cost = :acquisition_cost,
                acquisition_date = :acquisition_date,
                estimated_life = :estimated_life,
                reference = :reference,
                supporting_document_no = :supporting_document_no,
                acquisition_mode = :acquisition_mode,
                acquisition_source = :acquisition_source,
                source_of_fund = :source_of_fund,
                donor = :donor,
                accountable_officer = :accountable_officer, 
                custodian = :custodian,
                received_date = :received_date,
                supporting_document_no_2 = :supporting_document_no_2,
                equipment_location = :equipment_location,
                equipment_condition = :equipment_condition,
                supplier_distributor = :supplier_distributor,
                supplier_contact = :supplier_contact,
                is_warranty = :is_warranty,
                end_of_warranty = :end_of_warranty,
                is_dcp = :is_dcp,
                dcp_batch_no = :dcp_batch_no,
                dcp_package_name = :dcp_package_name,
                dcp_target_delivery = :dcp_target_delivery,
                remarks = :remarks,
                updated_by = :updated_by,
                updated_at = :updated_at
                $supporting_document_sql
                $supporting_document_2_sql
                WHERE id = :id";

        $stmt = $pdo->prepare($query);

        $params = [
            ':district_id' => $district_id,
            ':school_id' => $school_id,
            ':office_id' => $office_id,
            ':property_number' => $property_number,
            ':serial_number' => $serial_number,
            ':asset_name' => $asset_name,
            ':measurement_unit' => $measurement_unit,
            ':manufacturer' => $manufacturer,
            ':model' => $model,
            ':specification' => $specification,
            ':classification_id' => $classification_id,
            ':subclassification_id' => $subclassification_id,
            ':category_id' => $category_id,
            ':glsl' => $glsl,
            ':uacs' => $uacs,
            ':acquisition_cost' => $acquisition_cost,
            ':acquisition_date' => $acquisition_date,
            ':estimated_life' => $estimated_life,
            ':reference' => $reference,
            ':supporting_document_no' => $supporting_document_no,
            ':acquisition_mode' => $acquisition_mode,
            ':acquisition_source' => $acquisition_source,
            ':source_of_fund' => $source_of_fund,
            ':donor' => $donor,
            ':accountable_officer' => $accountable_officer,
            ':custodian' => $custodian,
            ':received_date' => $received_date,
            ':supporting_document_no_2' => $supporting_document_no_2,
            ':equipment_location' => $equipment_location,
            ':equipment_condition' => $equipment_condition,
            ':supplier_distributor' => $supplier_distributor,
            ':supplier_contact' => $supplier_contact,
            ':is_warranty' => $is_warranty,
            ':end_of_warranty' => $end_of_warranty,
            ':is_dcp' => $is_dcp,
            ':dcp_batch_no' => $dcp_batch_no,
            ':dcp_package_name' => $dcp_package_name,
            ':dcp_target_delivery' => $dcp_target_delivery,
            ':remarks' => $remarks,
            ':updated_by' => $currentUser,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $asset_id
        ];

        if ($supporting_document_val) {
            $params[':supporting_document'] = $supporting_document_val;
        }
        if ($supporting_document_2_val) {
            $params[':supporting_document_2'] = $supporting_document_2_val;
        }

        $stmt->execute($params);

        $_SESSION['message'] = "Asset Updated Successfully";
        header("Location: asset_view.php?id=" . $asset_id);
        exit;

    } catch (PDOException $e) {
        $_SESSION['message'] = "Database Error: " . $e->getMessage();
        header("Location: asset_view.php?id=" . $asset_id);
        exit;
    }
}

// ---------------- DELETE ASSET ---------------------------------------------------------------------------------------------------------
if (isset($_POST['delete_asset'])) {
    $asset_id = $_POST['delete_asset'] ?? null;

    if ($asset_id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM $DB_ICT.ict_assets WHERE id = :id");
            $stmt->execute([':id' => $asset_id]);

            $_SESSION['message'] = "Asset Deleted Successfully";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error Deleting Asset: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "Invalid Asset ID.";
    }

    header("Location: asset_main.php");
    exit;
}

// ---------------- BULK DELETE ASSETS ---------------------------------------------------------------------------------------------------------
if (isset($_POST['bulk_delete_assets'])) {
    $asset_ids = $_POST['asset_ids'] ?? [];

    if (!empty($asset_ids) && is_array($asset_ids)) {
        try {
            // Create placeholders for the IN clause
            $placeholders = implode(',', array_fill(0, count($asset_ids), '?'));
            $stmt = $pdo->prepare("DELETE FROM $DB_ICT.ict_assets WHERE id IN ($placeholders)");
            $stmt->execute($asset_ids);

            $_SESSION['message'] = "Selected Asset/s Deleted Successfully";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error Deleting Assets: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "No assets selected for deletion.";
    }

    header("Location: asset_main.php");
    exit;
}





// ---------------- ADD INTERNET CONNECTIONS ---------------------------------------------------------------------------------------------------------
if (isset($_POST['save_isp'])) {
    // School or office
    $school_or_office = $_POST['school_or_office'] ?? null;
    // School id
    $school_id = !empty($_POST['school']) ? $_POST['school'] : null;
    // Office id
    $office_id = !empty($_POST['office']) ? $_POST['office'] : null;
    // Basic ISP info
    $is_isp_available = ($_POST['is_isp_available'] ?? '') === 'Yes' ? 1 : 0;
    // Available ISP
    $available_isp = $_POST['available_isp'] ?? [];
    $available_isp_other = trim($_POST['available_isp_other_text'] ?? '');
    // Signal type
    $signal_type = $_POST['signal_type'] ?? [];
    // Subscription info
    $have_isp_subscription = ($_POST['have_isp_subscription'] ?? '') === 'Yes' ? 1 : 0;  
    // Subscribed ISP and other
    $subscribed_isp = $_POST['subscribed_isp'] ?? [];
    $subscribed_isp_other_text = trim($_POST['subscribed_isp_other_text'] ?? ''); 
    // DICT recipient Y/N
    $is_dict_recipient = $_POST['is_dict_recipient'] ?? null;
    // DICT rating
    $dict_rating = null;
    if ($is_dict_recipient === 'Yes') {
        $dict_rating = $_POST['dict_rating'] ?? null;
    }
    // --- Retrieve electricity fields ---
    $have_electricity_source = $_POST['have_electricity_source'] ?? null;
    $specify_electricity_source = null;

    // Convert "1"/"0" to integer
    if ($have_electricity_source === '1') {
        $have_electricity_source = 1;
        $specify_electricity_source = $_POST['specify_electricity_source'] ?? null;
    } else {
        $have_electricity_source = 0;
        $specify_electricity_source = null;
    }
    // DICT no subscription remarks
    $no_subscription = $is_dict_recipient === 'No' ? ($_POST['no_subscription'] ?? null) : null;

    // Retrieve remarks
    $remarks = trim($_POST['remarks'] ?? null);

    // --- Ensure array format ---
    if (!is_array($available_isp)) $available_isp = [$available_isp];
    if (!is_array($signal_type)) $signal_type = [$signal_type];
    if (!is_array($subscribed_isp)) $subscribed_isp = [$subscribed_isp];

    // --- Handle "Other" for Available ISP ---
    if (in_array('Other', $available_isp) && !empty($available_isp_other)) {
        $available_isp[array_search('Other', $available_isp)] = $available_isp_other;
    }

    // --- Handle "Other" for Subscribed ISP ---
    foreach ($subscribed_isp as $index => $isp) {
        if (!is_valid_uuid($isp)) { // helper function to check UUID
            // Insert into isp_list and replace the value with the new UUID
            $newIspId = uuid_v4();
            $stmtNewIsp = $pdo->prepare("INSERT INTO $DB_ICT.isp_list (isp_id, isp_name) VALUES (:id, :name)");
            $stmtNewIsp->execute([':id' => $newIspId, ':name' => $isp]);
            $subscribed_isp[$index] = $newIspId;
        }
    }

    // --- Convert arrays to comma-separated strings for DB ---
    $available_isp_list = !empty($available_isp) ? implode(',', $available_isp) : null;
    $signal_list = !empty($signal_type) ? implode(',', $signal_type) : null;
    $isp_id_list = !empty($subscribed_isp) ? implode(',', $subscribed_isp) : null;

    if (!empty($school_id) || !empty($office_id)) {
        try {
            $internet_id = uuid_v4();

            $stmt = $pdo->prepare("
                INSERT INTO $DB_ICT.internet_connections (
                    id, 
                    school_id, 
                    office_id,
                    is_isp_available,
                    available_isp,
                    signal_type,
                    have_isp_subscription,
                    is_dict_recipient,
                    dict_rating,
                    no_subscription,
                    have_electricity_source,
                    specify_electricity_source,
                    remarks
                )
                VALUES (
                    :id, 
                    :school_id, 
                    :office_id,
                    :is_isp_available,
                    :available_isp,
                    :signal_type,
                    :have_isp_subscription,
                    :is_dict_recipient,
                    :dict_rating,
                    :no_subscription,
                    :have_electricity_source,
                    :specify_electricity_source,
                    :remarks
                )"
            );

            $stmt->execute([
                ':id' => $internet_id,
                ':school_id' => !empty($school_id) ? $school_id : null,
                ':office_id' => !empty($office_id) ? $office_id : null,
                ':is_isp_available' => $is_isp_available,
                ':available_isp' => $available_isp_list,
                ':signal_type' => $signal_list,
                ':have_isp_subscription' => $have_isp_subscription,
                ':is_dict_recipient' => $is_dict_recipient,
                ':dict_rating' => $dict_rating,
                ':no_subscription' => $no_subscription,
                ':have_electricity_source' => $have_electricity_source,
                ':specify_electricity_source' => $specify_electricity_source,
                ':remarks' => $remarks
            ]);
            
            // --- DEBUG: Check if usage_type is being posted correctly ---
            // echo "<pre>";
            // print_r($_POST['usage_type']);
            // echo "</pre>";

            // 2️⃣ Save all selected ISPs into the junction table
            if (!empty($subscribed_isp)) {
                $stmtIsp = $pdo->prepare("
                    INSERT INTO $DB_ICT.internet_connections 
                    (
                    internet_connection_id, 
                    school_id,
                    office_id,
                    isp_id, 
                    speed_mbps, 
                    bandwidth_cap_gb,
                    usage_type,
                    connection_type,
                    monthly_cost,
                    total_expenditure_ia,
                    coverage_area,
                    usage_number,
                    total_access_point
                    )

                    VALUES (
                    :connection_id,  
                    :school_id,
                    :office_id,
                    :isp_id,
                    :speed_mbps, 
                    :bandwidth_cap_gb,
                    :usage_type,
                    :connection_type,
                    :monthly_cost,
                    :total_expenditure_ia,
                    :coverage_area,
                    :usage_number,
                    :total_access_point
                    )
                ");
                foreach ($_POST['subscribed_isp'] as $formKey) {

                    // Check if it's a new ISP (not UUID)
                    $ispUuid = $formKey;
                    if (!is_valid_uuid($formKey)) {
                        $newIspId = uuid_v4();
                        $stmtNewIsp = $pdo->prepare("INSERT INTO $DB_ICT.isp_list (isp_id, isp_name) VALUES (:id, :name)");
                        $stmtNewIsp->execute([':id' => $newIspId, ':name' => $formKey]);
                        $ispUuid = $newIspId;
                    }

                    // Pull all values using the original form key
                    // Speed mbps
                    $speed = $_POST['speed_mbps'][$formKey] ?? null;
                    // Bandwidth capacity
                    $bandwidth = $_POST['bandwidth_cap_gb'][$formKey] ?? null;
                    // Usage Type
                    $usage_type_value = $_POST['usage_type'][$formKey] ?? null;
                    //Connection type
                    $connection_type_value = $_POST['connection_type'][$formKey] ?? null;
                    // Monthly cost
                    $monthly_cost = $_POST['monthly_cost'][$formKey] ?? 0;
                    // Total expenditure
                    $total_expenditure_ia = $_POST['total_expenditure_ia'][$formKey] ?? 0;
                    // Coverage area
                    $coverage_area = $_POST['coverage_area'][$formKey] ?? null;
                    // Usage number
                    $usage_number = $_POST['usage_number'][$formKey] ?? null;
                    // Total access point
                    $total_access_point = $_POST['total_access_point'][$formKey] ?? null;



                    // Insert into junction table
                    $stmtIsp->execute([
                        ':connection_id' => $internet_id,
                        ':school_id' => $school_id ?? null,
                        ':office_id' => $office_id ?? null,
                        ':isp_id' => $ispUuid,
                        ':speed_mbps' => $speed,
                        ':bandwidth_cap_gb' => $bandwidth,
                        ':usage_type' => $usage_type_value,
                        ':connection_type' => $connection_type_value,
                        ':monthly_cost' => $monthly_cost,
                        ':total_expenditure_ia' => $total_expenditure_ia,
                        ':coverage_area' => $coverage_area,
                        ':usage_number' => $usage_number,
                        'total_access_point'=> $total_access_point
                    ]);
                }

                // 5️⃣ [NEW] Compute total monthly ISP cost and update main table
                $sumCostStmt = $pdo->prepare("
                    SELECT SUM(monthly_cost) AS total_cost
                    FROM $DB_ICT.internet_connections
                    WHERE internet_connection_id = :id
                ");
                $sumCostStmt->execute([':id' => $internet_id]);

                $total_monthly_cost = $sumCostStmt->fetchColumn() ?? 0;

                $updateCost = $pdo->prepare("
                    UPDATE $DB_ICT.internet_connections
                    SET isp_monthly_cost = :total_cost
                    WHERE id = :id
                ");
                $updateCost->execute([
                    ':total_cost' => $total_monthly_cost,
                    ':id' => $internet_id
                ]);

            }

            // ✅ [ADDED] Calculate total ISP count
            $total_isp_number = count($subscribed_isp);

            // ✅ [ADDED] Update the total_isp_number column in the main table
            $updateCount = $pdo->prepare("
                UPDATE $DB_ICT.internet_connections 
                SET total_isp_number = :total_isp_number 
                WHERE id = :id
            ");
            $updateCount->execute([
                ':total_isp_number' => $total_isp_number,
                ':id' => $internet_id
            ]);

            $_SESSION['message'] = "ISP has been added successfully.";
            header("Location: i_connection_main.php");
            exit;

        } catch (PDOException $e) {
            $_SESSION['message'] = "❌ Database Error: " . $e->getMessage();
            header("Location: i_connection_add.php");
            exit;
        }

    } else {
        $_SESSION['message'] = "⚠️ Please select a School or Office.";
        header("Location: i_connection_add.php");
        exit;
    }
}


// ---------------- UPDATE INTERNET CONNECTION --------------------------------------------------------------------------------------------------
if (isset($_POST['save_edit'])) {
    $id = $_POST['update_connection'] ?? null;
    $connection_type = $_POST['connection_type'] ?? null;
    $speed_mbps = $_POST['speed_mbps'] ?? null;
    $isp_monthly_cost = $_POST['isp_monthly_cost'] ?? null;
    $remarks = $_POST['remarks'] ?? null;

    if (!$id) {
        $_SESSION['message'] = "Invalid connection ID.";
        header("Location: i_connection_main.php");
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE $DB_ICT.internet_connections 
            SET connection_type = :connection_type,
                speed_mbps = :speed_mbps,
                isp_monthly_cost = :isp_monthly_cost,
                remarks = :remarks
            WHERE id = :id
        ");
        $stmt->execute([
            ':connection_type' => $connection_type,
            ':speed_mbps' => $speed_mbps,
            ':isp_monthly_cost' => $isp_monthly_cost,
            ':remarks' => $remarks,
            ':id' => $id
        ]);

        $_SESSION['message'] = "✅ Internet connection updated successfully.";
        header("Location: i_connection_main.php");
        exit;

    } catch (PDOException $e) {
        $_SESSION['message'] = "❌ Database error while updating: " . $e->getMessage();
        header("Location: i_connection_main.php");
        exit;
    }
}

// ---------------- DELETE INTERNET CONNECTIVITY ---------------------------------------------------------------------------------------------------------
if (isset($_POST['delete_internet'])) {
    $internet_id = $_POST['delete_internet'] ?? null;

    if ($internet_id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM $DB_ICT.internet_connections WHERE id = :id");
            $stmt->execute([':id' => $internet_id]);

            $_SESSION['message'] = "Internet connection deleted successfully.";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error deleting record: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "Invalid record ID.";
    }

    header("Location: i_connection_main.php");
    exit;
}
?>