<?php
require __DIR__ . '/vendor/autoload.php';
require 'db.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\BinaryWriter;
use Endroid\QrCode\Writer\Result\BinaryResult;

// Check if form was submitted
if (!isset($_POST['bulk_qr_btn']) || empty($_POST['asset_ids'])) {
    die("No assets selected. Please go back and select at least one asset.");
}

$asset_ids = $_POST['asset_ids'];

// Fetch asset details
// Use placeholders for IN clause
$placeholders = str_repeat('?,', count($asset_ids) - 1) . '?';
$sql = "SELECT asset_name, serial_number FROM depedcn_ict_db.ict_assets WHERE id IN ($placeholders) ORDER BY asset_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($asset_ids);
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($assets)) {
    die("No assets found for the selected IDs.");
}

// Initialize PDF
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

// Grid Configuration
$cols = 4;
$rows = 5;
$cellWidth = 45; // mm
$cellHeight = 55; // mm
$marginX = 15; // mm
$marginY = 10; // mm

$count = 0;

foreach ($assets as $asset) {
    // Add new page if grid is full
    if ($count > 0 && $count % ($cols * $rows) == 0) {
        $pdf->AddPage();
    }

    // Calculate position
    $pageIndex = $count % ($cols * $rows);
    $col = $pageIndex % $cols;
    $row = floor($pageIndex / $cols);

    $x = $marginX + ($col * $cellWidth);
    $y = $marginY + ($row * $cellHeight);

    // Prepare QR Data
    $assetName = $asset['asset_name'] ?? 'Unknown';
    $serialNumber = $asset['serial_number'] ?? 'No Serial';
    $qrContent = "Item Name: {$assetName} | Serial Number: {$serialNumber}";

    // Generate QR Code
    try {
        $result = (new Builder(
            writer: new BinaryWriter(),
            writerOptions: [],
            validateResult: false,
            data: $qrContent,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 300,
            margin: 0,
            roundBlockSizeMode: RoundBlockSizeMode::Margin
        ))->build();
        
        $matrix = $result->getMatrix();

        // Draw Cell Border (Optional, helpful for cutting)
        $pdf->SetDrawColor(200, 200, 200); // Light Gray
        $pdf->Rect($x, $y, $cellWidth, $cellHeight);

        // Draw QR Code (Matrix)
        $qrSize = 35;
        $qrX = $x + ($cellWidth - $qrSize) / 2; // Center horizontally
        $qrY = $y + 2; // Top padding
        
        $blockCount = $matrix->getBlockCount();
        $moduleSize = $qrSize / $blockCount;
        
        $pdf->SetFillColor(0, 0, 0); // Black
        
        for ($rowIndex = 0; $rowIndex < $blockCount; $rowIndex++) {
            for ($colIndex = 0; $colIndex < $blockCount; $colIndex++) {
                if ($matrix->getBlockValue($rowIndex, $colIndex) === 1) {
                    $pdf->Rect(
                        $qrX + ($colIndex * $moduleSize), 
                        $qrY + ($rowIndex * $moduleSize), 
                        $moduleSize, 
                        $moduleSize, 
                        'F'
                    );
                }
            }
        }

        // Draw Text
        // Serial Number (Bold)
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->SetXY($x + 1, $qrY + $qrSize + 1);
        $pdf->MultiCell($cellWidth - 2, 3, $serialNumber, 0, 'C');
        
        // Asset Name (Normal)
        $pdf->SetFont('Arial', '', 6);
        $pdf->SetXY($x + 1, $pdf->GetY());
        $pdf->MultiCell($cellWidth - 2, 3, $assetName, 0, 'C');

    } catch (Exception $e) {
        // Handle error (e.g. print error in the cell)
        $pdf->SetXY($x, $y);
        $pdf->SetFont('Arial', '', 6);
        $pdf->MultiCell($cellWidth, 5, 'Error generating QR: ' . $e->getMessage(), 1, 'C');
    }

    $count++;
}

// Output PDF
$pdf->Output('I', 'Bulk_QR_Codes.pdf');
