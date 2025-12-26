<?php
require 'db.php';

$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? '';

if ($type === 'subclassification' && $id) {
    $stmt = $pdo->prepare("SELECT subclassification_id, subclassification_name FROM $DB_ICT.asset_subclassification WHERE classification_id = :id ORDER BY subclassification_name ASC");
    $stmt->execute([':id' => $id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($results);
}

if ($type === 'category' && $id) {
    $stmt = $pdo->prepare("SELECT category_id, category_name FROM $DB_ICT.asset_category WHERE subclassification_id = :id ORDER BY category_name ASC");
    $stmt->execute([':id' => $id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($results);
}