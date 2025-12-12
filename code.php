<?php
session_start();
require 'db.php'; 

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
                    support_bandwidth
                ) VALUES (
                    :id, 
                    :school_id,
                    :office_id,
                    :beis_school_id,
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
                    :support_bandwdith
                )
            ");

            $stmt->execute([
                ':id' => $profile_id,
                ':school_id' => $school_id ?: null,
                ':office_id' => $office_id ?: null,
                ':beis_school_id' => $beis_school_id ?: null,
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
                ':support_bandwidth' => $support_bandwidth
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
?>
