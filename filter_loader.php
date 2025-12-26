<?php
require 'db.php';

$filter = $_GET['filter'] ?? '';

switch ($filter) {

    /* HEAD NAME */
    case "head":
        $sql = "
            SELECT DISTINCT REPLACE(REPLACE(TRIM(head_id), '\n', ''), '\r', '') AS value
            FROM `{$DB_ICT}`.workstation_profiles
            WHERE head_id IS NOT NULL AND head_id <> ''
            ORDER BY value ASC
        ";
        break;

    /* SCHOOL NAME */
    case "school":
        $sql = "
            SELECT DISTINCT REPLACE(REPLACE(TRIM(name), '\n', ''), '\r', '') AS value
            FROM `{$DB_CORE}`.schools
            WHERE name IS NOT NULL AND name <> ''
            ORDER BY value ASC
        ";
        break;

    /* BEIS SCHOOL ID */
    case "beis":
        $sql = "
            SELECT DISTINCT REPLACE(REPLACE(TRIM(beis_school_id), '\n', ''), '\r', '') AS value
            FROM `{$DB_CORE}`.schools
            WHERE beis_school_id IS NOT NULL AND beis_school_id <> ''
            ORDER BY value ASC
        ";
        break;

    /* OFFICE NAME */
    case "office":
        $sql = "
            SELECT DISTINCT REPLACE(REPLACE(TRIM(name), '\n', ''), '\r', '') AS value
            FROM `{$DB_CORE}`.offices
            WHERE name IS NOT NULL AND name <> ''
            ORDER BY value ASC
        ";
        break;

    /* OFFICE CODE (THE ONE THAT SHOWED NO RESULTS) */
        $sql = "
            SELECT DISTINCT REPLACE(REPLACE(TRIM(office_code), '\n', ''), '\r', '') AS value
            FROM `{$DB_CORE}`.offices
            WHERE office_code IS NOT NULL AND office_code <> ''
            ORDER BY value ASC
        ";
        break;

    /* MUNICIPALITY */
    case "municipality":
        $sql = "
            SELECT DISTINCT REPLACE(REPLACE(TRIM(municipality), '\n', ''), '\r', '') AS value
            FROM `{$DB_ICT}`.workstation_profiles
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