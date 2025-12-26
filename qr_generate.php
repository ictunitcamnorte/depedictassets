<?php
session_start();
require 'db.php';
require 'vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

$id = isset($_GET['id']) ? $_GET['id'] : 0;
if (!$id) {
    die("Invalid QR Request");
}

// Fetch workstation data
$stmt = $pdo->prepare("
    SELECT a.id, a.school_id, s.name AS school_name, s.beis_school_id,
           o.name AS office_name, o.office_code,
           a.gps_latitude, a.gps_longitude, a.municipality, a.barangay, a.address,
           a.head_id, a.contact_no1, a.contact_no2,
           a.enrollment, a.num_classrooms, a.num_teachers, a.uacs,
           a.support_network, a.support_bandwidth, a.transactions
    FROM `{$DB_ICT}`.workstation_profiles a
    LEFT JOIN `{$DB_CORE}`.schools s ON a.school_id = s.school_id
    LEFT JOIN `{$DB_CORE}`.offices o ON a.office_id = o.office_id
    WHERE a.id = :id
");
$stmt->execute([':id' => $id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Data not found");
}

// Map support fields
$supportNetwork = $data['support_network'] == 1 ? 'Yes' : 'No';
$supportBandwidth = $data['support_bandwidth'] == 1 ? 'Yes' : 'No';

// Prepare QR content
$qrText = "
ID: {$data['id']}
School Name: {$data['school_name']}
BEIS School ID: {$data['beis_school_id']}
Office Name: {$data['office_name']}
Office Code: {$data['office_code']}
GPS Latitude: {$data['gps_latitude']}
GPS Longitude: {$data['gps_longitude']}
Municipality: {$data['municipality']}
Barangay: {$data['barangay']}
Address: {$data['address']}
Head Name: {$data['head_id']}
Contact No 1: {$data['contact_no1']}
Contact No 2: {$data['contact_no2']}
Enrollment: {$data['enrollment']}
Classroom Number: {$data['num_classrooms']}
Teacher Number: {$data['num_teachers']}
UACS : {$data['uacs']}
Transaction Type: {$data['transactions']}
Support Has Network Administrator?: {$supportNetwork}
Support Has Sufficient Bandwidth?: {$supportBandwidth}
";

// Create temporary QR folder if not exists
$tempDir = "temp_qr/";
if (!file_exists($tempDir)) {
    mkdir($tempDir, 0777, true);
}
$qrFile = $tempDir . "qr_" . $id . ".svg";

// Generate QR code (SVG)
$qrCode = new QrCode($qrText);
$writer = new SvgWriter();
$result = $writer->write($qrCode);
$result->saveToFile($qrFile);

// Determine redirect for back button using HTTP_REFERER or iframe param
$backUrl = "profile_main.php"; // default
if (isset($_GET['iframe']) && $_GET['iframe'] == '1') {
    $backUrl = "profile_content.php";
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
    $referrer = basename($_SERVER['HTTP_REFERER']); // get the filename only
    if ($referrer === "profile_main.php") {
        $backUrl = "profile_main.php";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>QR Code</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4" style="background-color: #000; color: #fff;">

    <!-- Back Button (Right-Aligned) -->
    <div class="d-flex justify-content-end mb-3">
        <a href="<?php echo $backUrl; ?>" class="btn btn-secondary">← Back to Main Page</a>
    </div>

    <!-- Center QR Code -->
    <div class="d-flex justify-content-center mt-3">
        <img src="<?php echo $qrFile . '?v=' . time(); ?>" alt="QR Code" class="img-fluid" style="background-color: #000;">
    </div>

</body>
</html>

