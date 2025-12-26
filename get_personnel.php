<?php
session_start();
require 'db.php';

$workstation_id = $_GET['workstation_id'] ?? null;
$school_id = $_GET['school_id'] ?? null;
$office_id = $_GET['office_id'] ?? null;

if (!$workstation_id) {
    if ($school_id) {
        $stmt = $pdo->prepare("SELECT id FROM {$DB_ICT}.workstation_profiles WHERE school_id = ? LIMIT 1");
        $stmt->execute([$school_id]);
        $workstation_id = $stmt->fetchColumn();
    } elseif ($office_id) {
        $stmt = $pdo->prepare("SELECT id FROM {$DB_ICT}.workstation_profiles WHERE office_id = ? LIMIT 1");
        $stmt->execute([$office_id]);
        $workstation_id = $stmt->fetchColumn();
    }
}

if (!$workstation_id) {
    echo json_encode([]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, firstname, middlename, lastname, suffix 
                           FROM {$DB_ICT}.personnel 
                           WHERE workstation_id = ? 
                           ORDER BY firstname ASC");
    $stmt->execute([$workstation_id]);
    $personnel = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format names
    foreach ($personnel as &$p) {
        $p['fullname'] = trim($p['firstname'] . ' ' . $p['middlename'] . ' ' . $p['lastname'] . ' ' . $p['suffix']);
    }

    header('Content-Type: application/json');
    echo json_encode($personnel);
} catch (PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
