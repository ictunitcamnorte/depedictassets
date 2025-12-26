<?php
require 'db.php';

if (!isset($_GET['id'])) {
    die('No asset ID provided.');
}

$id = $_GET['id'];

// Fetch asset details
$stmt = $pdo->prepare("SELECT asset_name, serial_number FROM depedcn_ict_db.ict_assets WHERE id = ?");
$stmt->execute([$id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) {
    die('Asset not found.');
}

// Make sure both values exist
$assetName = $asset['asset_name'] ?? 'Unknown Item';
$serialNumber = $asset['serial_number'] ?? 'No Serial';

// Compose QR text safely
$qrContent = "Item Name: {$assetName} | Serial Number: {$serialNumber}";

// Construct the QRServer URL (single urlencode)
$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($qrContent) . "&size=400x400";

$cleanSerial = preg_replace('/[^A-Za-z0-9\-]/', '_', $serialNumber);
$cleanName   = preg_replace('/[^A-Za-z0-9\-]/', '_', $assetName);

$downloadFile = $cleanSerial . '_' . $cleanName . '.png';

$origin = $_GET['origin'] ?? 'main';
$backUrl = 'asset_main.php';
if ($origin === 'view') {
    $backUrl = 'asset_view.php?id=' . urlencode($id);
}
?>

<!doctype html>
<html lang="en">
<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Code - <?= htmlspecialchars($assetName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body style="background-color: #f8f8f8;">

<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-header">
          
                <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary float-end rounded-pill"><i class="bi bi-arrow-left"></i> Back</a>
          
        </div>
        <div class="card-body p-4 text-center" style="min-height: calc(100vh - 110px); overflow-y: auto;">
            
            <h2 class="mb-3"><?= htmlspecialchars($assetName) ?></h2>
            <p class="text-muted">Serial Number: <?= htmlspecialchars($serialNumber) ?></p>

            <!-- QR image -->
            <img src="<?= htmlspecialchars($qrUrl) ?>" 
                alt="QR Code"
                style="width:360px; height:360px; display:block; margin:0 auto 1rem auto;">

            <div class="mt-4 d-flex justify-content-center gap-2">
                <!-- Download button -->
                <?php
                $downloadFile = $serialNumber . "_" . preg_replace('/\s+/', '_', $assetName) . ".png";
                $downloadLink = "asset_qr_download.php?data=" . urlencode($qrContent) . "&filename=" . urlencode($downloadFile);
                $printLink = "asset_qr_print.php?id=" . urlencode($id);
                ?>
                
                <button type="button" class="btn btn-primary rounded-pill" onclick="confirmDownload('<?= $downloadLink ?>')">
                    <i class="bi bi-download"></i> Download PNG
                </button>
                
                <button type="button" class="btn btn-success rounded-pill" onclick="confirmPrint('<?= $printLink ?>')">
                    <i class="bi bi-printer"></i> Print PDF
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Custom Confirmation Modal (Styled like Logout) -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center" style="border-radius: 15px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
            <div class="modal-body p-4">
                <div class="mb-3">
                    <i class="bi bi-exclamation-circle text-warning" style="font-size: 3rem;"></i>
                </div>
                <h5 class="mb-3" id="confirmationModalLabel">Confirmation</h5>
                <p class="text-muted mb-4" id="confirmationModalBody">Are you sure you want to proceed?</p>
                
                <div class="d-flex justify-content-center gap-2 mt-4">
                    <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary px-4 rounded-pill" id="confirmationModalConfirmBtn">Yes, Proceed</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showCustomModal(title, message, confirmText, confirmClass, callback) {
        var modalElement = document.getElementById('confirmationModal');
        var modalTitle = document.getElementById('confirmationModalLabel');
        var modalBody = document.getElementById('confirmationModalBody');
        var confirmBtn = document.getElementById('confirmationModalConfirmBtn');

        modalTitle.textContent = title;
        modalBody.textContent = message;
        confirmBtn.textContent = confirmText;
        // Ensure rounded-pill is added
        confirmBtn.className = "btn " + confirmClass + " px-4 rounded-pill";

        // Clone button to remove previous event listeners
        var newBtn = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newBtn, confirmBtn);
        confirmBtn = newBtn;

        confirmBtn.onclick = function() {
            var myModalInstance = bootstrap.Modal.getInstance(modalElement);
            if (myModalInstance) myModalInstance.hide();
            callback();
        };

        var myModal = new bootstrap.Modal(modalElement);
        myModal.show();
    }

    function confirmDownload(url) {
        showCustomModal(
            'Download QR Code?',
            "Do you want to download this QR Code as a PNG image?",
            'Yes, Download',
            'btn-primary',
            function() {
                window.location.href = url;
            }
        );
    }

    function confirmPrint(url) {
        showCustomModal(
            'Print QR Code?',
            "Do you want to generate a PDF for printing?",
            'Yes, Print',
            'btn-success',
            function() {
                window.open(url, '_blank');
            }
        );
    }

    // Sidebar Darkening & Click-to-Close Logic
    const sidebarConfirmationModal = document.getElementById('confirmationModal');
    let sidebarClickHandler = null;

    if (sidebarConfirmationModal) {
        sidebarConfirmationModal.addEventListener('show.bs.modal', function () {
            try {
                const sidebar = window.parent.document.getElementById('sidebar');
                if (sidebar) {
                    sidebar.style.filter = 'brightness(0.5)';
                    sidebar.style.cursor = 'default';
                    sidebar.style.transition = 'filter 0.3s ease';
                    
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = 'none';
                    });

                    sidebarClickHandler = function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const modalInstance = bootstrap.Modal.getInstance(sidebarConfirmationModal);
                        if (modalInstance) {
                            modalInstance.hide();
                        } else {
                             new bootstrap.Modal(sidebarConfirmationModal).hide();
                        }
                    };
                    sidebar.addEventListener('click', sidebarClickHandler, true);
                }
            } catch (e) {
                console.log('Sidebar not accessible:', e);
            }
        });

        sidebarConfirmationModal.addEventListener('hide.bs.modal', function () {
            try {
                const sidebar = window.parent.document.getElementById('sidebar');
                if (sidebar) {
                    sidebar.style.filter = '';
                    sidebar.style.cursor = '';
                    
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = '';
                    });

                    if (sidebarClickHandler) {
                        sidebar.removeEventListener('click', sidebarClickHandler, true);
                        sidebarClickHandler = null;
                    }
                }
            } catch (e) {
                console.log('Sidebar not accessible:', e);
            }
        });
    }
</script>
</body>
</html>
