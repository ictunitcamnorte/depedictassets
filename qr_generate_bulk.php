<?php
session_start();
require 'db.php';
require 'vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['ids'])) {
    die("No profiles selected.");
}

$ids = $_POST['ids'];
if (!is_array($ids)) {
    $ids = [$ids];
}

// Prepare place for temp QRs
$tempDir = "temp_qr/";
if (!file_exists($tempDir)) {
    mkdir($tempDir, 0777, true);
}

// Fetch all selected profiles
$placeholders = str_repeat('?,', count($ids) - 1) . '?';
$sql = "
    SELECT a.id, a.school_id, s.name AS school_name, s.beis_school_id,
           o.name AS office_name, o.office_code,
           a.gps_latitude, a.gps_longitude, a.municipality, a.barangay, a.address,
           a.head_id, a.contact_no1, a.contact_no2,
           a.enrollment, a.num_classrooms, a.num_teachers, a.uacs,
           a.support_network, a.support_bandwidth, a.transactions
    FROM `{$DB_ICT}`.workstation_profiles a
    LEFT JOIN `{$DB_CORE}`.schools s ON a.school_id = s.school_id
    LEFT JOIN `{$DB_CORE}`.offices o ON a.office_id = o.office_id
    WHERE a.id IN ($placeholders)
";
$stmt = $pdo->prepare($sql);
$stmt->execute($ids);
$profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bulk QR Codes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .qr-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            grid-template-rows: repeat(5, 1fr);
            gap: 10px;
            width: 100%;
        }
        .qr-card {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: center;
            background: #fff;
            color: #000;
            break-inside: avoid;
            page-break-inside: avoid;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 200px; /* Adjust based on page height approx / 5 */
        }
        .qr-card img {
            max-height: 120px;
            width: auto;
        }

        /* Print Specifics */
        @media print {
            @page { margin: 10mm; size: A4 portrait; }
            body { background-color: white; -webkit-print-color-adjust: exact; }
            .no-print { display: none !important; }
            .container { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 0 !important; }
            
            .qr-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                grid-template-rows: repeat(5, 1fr);
                gap: 5px;
                height: 100vh; /* Fill the page */
                page-break-after: always;
            }
            .qr-card {
                border: 1px solid #000;
                height: auto; /* Let grid row sizing handle it, or fixed height */
            }
            /* Hide page break on the very last page if empty, handled by PHP logic ideally, but clean CSS helps */
        }
    </style>
</head>
<body class="p-4">

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h3>Generated QR Codes (<?= count($profiles) ?>)</h3>
            <div>
                <button onclick="window.print()" class="btn btn-primary">Print</button>
                <button onclick="window.close()" class="btn btn-secondary">Close</button>
            </div>
        </div>

        <?php 
        // Chunk profiles into groups of 20 (4x5)
        $pages = array_chunk($profiles, 20);
        foreach ($pages as $pageIndex => $pageProfiles): 
        ?>
            <div class="qr-grid">
                <?php foreach ($pageProfiles as $data): 
                    // Map support fields
                    $supportNetwork = $data['support_network'] == 1 ? 'Yes' : 'No';
                    $supportBandwidth = $data['support_bandwidth'] == 1 ? 'Yes' : 'No';
                    
                    // PREPARE QR CONTENT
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
                    $qrFile = $tempDir . "qr_" . $data['id'] . ".svg";
                    
                    $qrCode = new QrCode($qrText);
                    $writer = new SvgWriter();
                    $result = $writer->write($qrCode);
                    $result->saveToFile($qrFile);
                ?>
                <div class="qr-card">
                    <img src="<?= $qrFile . '?v=' . time() ?>" alt="QR Code" class="img-fluid mb-2">
                    <div class="small fw-bold"><?= htmlspecialchars($data['head_id']) ?></div>
                    <div class="small text-muted" style="font-size: 0.7rem;">
                        <?= htmlspecialchars($data['school_name'] ?: $data['office_name'] ?: 'N/A') ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <!-- Fill remaining slots if last page is not full (optional but keeps grid structure) -->
                <?php 
                $remaining = 20 - count($pageProfiles);
                for($i=0; $i < $remaining; $i++): ?>
                    <div class="qr-card" style="visibility: hidden; border: none;"></div>
                <?php endfor; ?>
            </div>
        <?php endforeach; ?>
    </div>

</body>
</html>
