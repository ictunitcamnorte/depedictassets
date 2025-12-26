<?php
if (!isset($_GET['data'])) {
    die("No data.");
}

$data = $_GET['data'];
$filename = $_GET['filename'] ?? 'qr.png';

// Build QR URL
$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($data) . "&size=200x200";

// Fetch QR image
$qrImage = file_get_contents($qrUrl);

// Force download
header("Content-Type: image/png");
header("Content-Disposition: attachment; filename=\"$filename\"");
echo $qrImage;
exit;
