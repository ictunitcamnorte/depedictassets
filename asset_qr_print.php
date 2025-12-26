<?php
require __DIR__ . '/vendor/autoload.php';
require 'db.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\BinaryWriter;

if (!isset($_GET['id'])) {
    die('No asset ID provided.');
}

$id = $_GET['id'];

// Get asset info
$stmt = $pdo->prepare("SELECT asset_name, serial_number FROM depedcn_ict_db.ict_assets WHERE id = ?");
$stmt->execute([$id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) {
    die('Asset not found.');
}

$assetName = $asset['asset_name'] ?? 'Unknown Item';
$serialNumber = $asset['serial_number'] ?? 'No Serial';
$qrContent = "Item Name: {$assetName} | Serial Number: {$serialNumber}";

// Initialize PDF
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

// Layout Configuration (Match bulk_qr.php)
$cellWidth = 45; // mm
$cellHeight = 55; // mm
$marginX = 15; // mm
$marginY = 10; // mm

// Single item at position (0,0)
$x = $marginX;
$y = $marginY;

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
    // Handle error
    $pdf->SetXY($x, $y);
    $pdf->SetFont('Arial', '', 6);
    $pdf->MultiCell($cellWidth, 5, 'Error generating QR: ' . $e->getMessage(), 1, 'C');
}

// Output filename
$cleanSerial = preg_replace('/[^A-Za-z0-9\-]/', '_', $serialNumber);
$cleanName   = preg_replace('/[^A-Za-z0-9\-]/', '_', $assetName);
$filename = $cleanSerial . "_" . $cleanName . ".pdf";

// Output PDF
$pdf->Output('I', $filename);
