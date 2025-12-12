<?php
require 'db.php';

$filter = $_GET['filter'] ?? '';

switch ($filter) {

    /* HEAD NAME */
    case "head":
        $sql = "
            SELECT DISTINCT head_id AS value
            FROM depedcn_ict_db.workstation_profiles
            WHERE head_id IS NOT NULL AND head_id <> ''
            ORDER BY value ASC
        ";
        break;

    /* SCHOOL NAME */
    case "school":
        $sql = "
            SELECT DISTINCT name AS value
            FROM depedcn_core_alpha_db.schools
            WHERE name IS NOT NULL AND name <> ''
            ORDER BY value ASC
        ";
        break;

    /* BEIS SCHOOL ID */
    case "beis":
        $sql = "
            SELECT DISTINCT beis_school_id AS value
            FROM depedcn_core_alpha_db.schools
            WHERE beis_school_id IS NOT NULL AND beis_school_id <> ''
            ORDER BY value ASC
        ";
        break;

    /* OFFICE NAME */
    case "office":
        $sql = "
            SELECT DISTINCT name AS value
            FROM depedcn_core_alpha_db.offices
            WHERE name IS NOT NULL AND name <> ''
            ORDER BY value ASC
        ";
        break;

    /* OFFICE CODE (THE ONE THAT SHOWED NO RESULTS) */
    case "code":
        $sql = "
            SELECT DISTINCT office_code AS value
            FROM depedcn_core_alpha_db.offices
            WHERE office_code IS NOT NULL AND office_code <> ''
            ORDER BY value ASC
        ";
        break;

    /* MUNICIPALITY */
    case "municipality":
        $sql = "
            SELECT DISTINCT municipality AS value
            FROM depedcn_ict_db.workstation_profiles
            WHERE municipality IS NOT NULL AND municipality <> ''
            ORDER BY value ASC
        ";
        break;

    default:
        echo json_encode([]);
        exit;
}

$stmt = $pdo->query($sql);
$data = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($data);
?>