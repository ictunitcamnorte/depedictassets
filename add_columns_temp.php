<?php
require 'db.php';

try {
    // Add columns if they don't exist
    $sql = "ALTER TABLE `$DB_ICT`.`workstation_profiles` 
            ADD COLUMN IF NOT EXISTS `added_by` VARCHAR(255) NULL,
            ADD COLUMN IF NOT EXISTS `created_at` DATETIME NULL,
            ADD COLUMN IF NOT EXISTS `updated_by` VARCHAR(255) NULL,
            ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NULL";

    $pdo->exec($sql);
    echo "Columns added successfully to workstation_profiles table.";

} catch (PDOException $e) {
    echo "Error adding columns: " . $e->getMessage();
}
?>
