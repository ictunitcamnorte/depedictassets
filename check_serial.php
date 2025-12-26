<?php
session_start();
require 'db.php';

$serial_number = trim($_GET['serial_number'] ?? '');
$asset_id = $_GET['asset_id'] ?? null; // For editing, exclude the current asset

if (empty($serial_number)) {
    echo json_encode(['unique' => true]);
    exit;
}

try {
    if ($asset_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$DB_ICT}.ict_assets WHERE serial_number = ? AND id != ?");
        $stmt->execute([$serial_number, $asset_id]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$DB_ICT}.ict_assets WHERE serial_number = ?");
        $stmt->execute([$serial_number]);
    }
    
    $count = $stmt->fetchColumn();
    
    header('Content-Type: application/json');
    echo json_encode(['unique' => ($count == 0)]);
} catch (PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
