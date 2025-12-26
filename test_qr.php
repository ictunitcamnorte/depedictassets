<?php
require __DIR__ . '/vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\BinaryWriter;
use Endroid\QrCode\Writer\Result\BinaryResult;

try {
    echo "Attempting to generate QR code with BinaryWriter...\n";
    
    $qrContent = "Test QR Code";
    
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
    
    /** @var BinaryResult $result */
    $matrix = $result->getMatrix();
    echo "QR Code Matrix generated successfully.\n";
    echo "Block Count: " . $matrix->getBlockCount() . "\n";
    echo "Sample Value (0,0): " . $matrix->getBlockValue(0,0) . "\n";
    
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
