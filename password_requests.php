<?php
require 'includes/session.php';
require 'includes/header.php';

// Ensure only Admin can access
if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    echo "<script>window.location.href='dashboard.php';</script>";
    exit;
}

// Helper function for time ago
function time_elapsed_string($datetime, $full = false) {
    if (empty($datetime)) return 'N/A';
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

?>

<div class="container-fluid p-0 position-relative" style="height: calc(100vh - 60px); overflow: hidden;">
    
    <?php include('message.php'); ?>

    <!-- PENDING REQUESTS SECTION -->
    <div id="section-0" class="request-section">
        <div class="card mb-4 border-0 mb-0" style="border-radius: 0;">
            <div class="card-header bg-warning text-dark">
                <i class="bi bi-clock-fill me-2"></i>
                <strong>Pending Requests</strong>
            </div>
            <div class="card-body" style="height: calc(100vh - 180px); overflow-y: auto;">
                <table class="table table-bordered table-striped text-center align-middle">
                    <thead>
                        <tr>
                            <th style="font-size: 0.9em;">School ID / Office Code</th>
                            <th>School / Office</th>
                            <th style="font-size: 0.9em;">DepEd Email</th>
                            <th>Date Requested</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Logic to fetch requests and resolve names
                        try {
                            // 1. Pending
                            $query = "SELECT * FROM `{$DB_ICT}`.password_requests WHERE status = 'Pending' ORDER BY created_at ASC";
                            $stmt = $pdo->query($query);
                            
                            if ($stmt->rowCount() > 0) {
                                foreach ($stmt as $row) {
                                    renderRow($row, 'Pending', $pdo, $DB_CORE, $DB_ICT);
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center'>No pending requests</td></tr>";
                            }
                        } catch (PDOException $e) {
                             echo "<tr><td colspan='5' class='text-center text-danger'>Error: " . $e->getMessage() . "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- APPROVED REQUESTS SECTION -->
    <div id="section-1" class="request-section" style="display: none;">
        <div class="card mb-4 border-0 mb-0" style="border-radius: 0;">
            <div class="card-header bg-success text-white">
                <i class="bi bi-check-circle-fill me-2"></i>
                <strong>Approved Requests</strong>
            </div>
            <div class="card-body" style="height: calc(100vh - 180px); overflow-y: auto;">
                <table class="table table-bordered table-striped text-center align-middle">
                    <thead>
                        <tr>
                            <th style="font-size: 0.9em;">School ID / Office Code</th>
                            <th>School / Office</th>
                            <th style="font-size: 0.9em;">DepEd Email</th>
                            <th>Date Requested</th>
                            <th>Date Actioned</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        try {
                            // 2. Approved
                            $query = "SELECT * FROM `{$DB_ICT}`.password_requests WHERE status = 'Approved' ORDER BY updated_at DESC LIMIT 50";
                            $stmt = $pdo->query($query);
                            
                            if ($stmt->rowCount() > 0) {
                                foreach ($stmt as $row) {
                                    renderRow($row, 'Approved', $pdo, $DB_CORE, $DB_ICT);
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center'>No approved requests</td></tr>";
                            }
                        } catch (PDOException $e) {
                             echo "<tr><td colspan='5' class='text-center text-danger'>Error: " . $e->getMessage() . "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- DISAPPROVED REQUESTS SECTION -->
    <div id="section-2" class="request-section" style="display: none;">
        <div class="card mb-4 border-0 mb-0" style="border-radius: 0;">
            <div class="card-header bg-danger text-white">
                <i class="bi bi-x-circle-fill me-2"></i>
                <strong>Disapproved Requests</strong>
            </div>
            <div class="card-body" style="height: calc(100vh - 180px); overflow-y: auto;">
                <table class="table table-bordered table-striped text-center align-middle">
                    <thead>
                        <tr>
                            <th style="font-size: 0.9em;">School ID / Office Code</th>
                            <th>School / Office</th>
                            <th style="font-size: 0.9em;">DepEd Email</th>
                            <th>Date Requested</th>
                            <th>Date Actioned</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                         try {
                            // 3. Disapproved
                            $query = "SELECT * FROM `{$DB_ICT}`.password_requests WHERE status = 'Disapproved' ORDER BY updated_at DESC LIMIT 50";
                            $stmt = $pdo->query($query);
                            
                            if ($stmt->rowCount() > 0) {
                                foreach ($stmt as $row) {
                                    renderRow($row, 'Disapproved', $pdo, $DB_CORE, $DB_ICT);
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center'>No disapproved requests</td></tr>";
                            }
                        } catch (PDOException $e) {
                             echo "<tr><td colspan='5' class='text-center text-danger'>Error: " . $e->getMessage() . "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- NAVIGATION CONTROLS -->
    <div class="d-flex justify-content-end align-items-center py-2 pe-5" style="position: fixed; bottom: 0; left: 0; width: 100%; z-index: 1000; height: 80px;">
        <button id="btn-prev" class="btn btn-secondary rounded-pill px-4 me-3" onclick="navigateTable(-1)"><i class="bi bi-arrow-left me-2"></i>Previous</button>
        <button id="btn-next" class="btn btn-primary rounded-pill px-4" onclick="navigateTable(1)">Next<i class="bi bi-arrow-right ms-2"></i></button>
    </div>
</div>

<?php 
// Render Function to avoid code duplication
function renderRow($row, $tableType, $pdo, $DB_CORE, $DB_ICT) {
    $entity_id = $row['entity_id'];
    $type = $row['type'];
    $request_email = $row['email'];
    $created_at = $row['created_at'];
    $updated_at = $row['updated_at'] ?? 'N/A';
    $id = $row['id'];
    
    $name = 'Unknown';
    $password = 'Not Found';
    
    // Fetch Name and Password based on Type
    if ($type === 'School') {
        $s_stmt = $pdo->prepare("SELECT school_id, name FROM `{$DB_CORE}`.schools WHERE LOWER(REPLACE(REPLACE(TRIM(beis_school_id), '\n', ''), '\r', '')) = LOWER(?) LIMIT 1");
        $s_stmt->execute([$entity_id]);
        $schoolData = $s_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($schoolData) {
            $name = $schoolData['name'];
            $wp_stmt = $pdo->prepare("SELECT password FROM `{$DB_ICT}`.workstation_profiles WHERE school_id = ? LIMIT 1");
            $wp_stmt->execute([$schoolData['school_id']]);
            $wpData = $wp_stmt->fetch(PDO::FETCH_ASSOC);
            if ($wpData) $password = $wpData['password'];
        }
        
    } else { // Office
        $o_stmt = $pdo->prepare("SELECT office_id, name FROM `{$DB_CORE}`.offices WHERE LOWER(REPLACE(REPLACE(TRIM(office_code), '\n', ''), '\r', '')) = LOWER(?) LIMIT 1");
        $o_stmt->execute([$entity_id]);
        $officeData = $o_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($officeData) {
            $name = $officeData['name'];
            $wp_stmt = $pdo->prepare("SELECT password FROM `{$DB_ICT}`.workstation_profiles WHERE office_id = ? LIMIT 1");
            $wp_stmt->execute([$officeData['office_id']]);
            $wpData = $wp_stmt->fetch(PDO::FETCH_ASSOC);
            if ($wpData) $password = $wpData['password'];
        }
    }

    $time_ago = time_elapsed_string($created_at);

    // Prepare Gmail Link
    $subject = "Password Retrieval Request - SDO Camarines Norte";
    $body = "Good day,\n\nYou requested a copy of your password.\n\nUsername: $entity_id\nPassword: $password\n\nPlease keep your credentials secure.\n\nThank you,\nSDO Camarines Norte ICT Unit";
    $gmail_link = "https://mail.google.com/mail/?view=cm&fs=1&to=" . rawurlencode($request_email) . "&su=" . rawurlencode($subject) . "&body=" . rawurlencode($body);

    echo "<tr>";
    echo "<td>" . htmlspecialchars($entity_id) . "</td>";
    echo "<td>" . htmlspecialchars($name) . "</td>";
    echo "<td>" . htmlspecialchars($request_email) . "</td>";
    echo "<td>" . htmlspecialchars($created_at) . "<br><small class='text-muted'>(" . $time_ago . ")</small></td>";

    if ($tableType === 'Pending') {
        echo "<td>";
        // Approve Button
        echo "<button class='btn btn-success me-2 px-3' onclick='confirmApprove($id, \"$gmail_link\")' title='Approve'><i class='bi bi-check-lg'></i> Approve</button>";
        // Disapprove Button
        echo "<button class='btn btn-danger px-3' onclick='confirmDisapprove($id)' title='Disapprove'><i class='bi bi-x-lg'></i> Disapprove</button>";
        echo "</td>";
    } else {
        echo "<td>" . htmlspecialchars($updated_at) . "</td>";
    }
    echo "</tr>";
}
?>

<!-- Action Forms -->
<form id="actionForm" action="password_request_action.php" method="POST" style="display: none;">
    <input type="hidden" name="request_id" id="form_request_id">
    <input type="hidden" name="action" id="form_action">
</form>

<script>
let currentIndex = 0;
const totalSections = 3;

function updateVisibility() {
    for (let i = 0; i < totalSections; i++) {
        const el = document.getElementById('section-' + i);
        if (i === currentIndex) {
            el.style.display = 'block';
        } else {
            el.style.display = 'none';
        }
    }
}

function navigateTable(direction) {
    currentIndex += direction;
    
    // Infinite Loop Logic
    if (currentIndex < 0) {
        currentIndex = totalSections - 1;
    } else if (currentIndex >= totalSections) {
        currentIndex = 0;
    }
    
    updateVisibility();
}

// Initialize
updateVisibility();

function confirmApprove(id, mailLink) {
    if (confirm("Are you sure you want to approve this request? This will open Gmail to send the password.")) {
        // Open Gmail
        window.open(mailLink, '_blank');
        
        // Submit Approve Form
        document.getElementById('form_request_id').value = id;
        document.getElementById('form_action').value = 'Approve';
        document.getElementById('actionForm').submit();
    }
}

function confirmDisapprove(id) {
    if (confirm("Are you sure you want to DISAPPROVE this request?")) {
        // Submit Disapprove Form
        document.getElementById('form_request_id').value = id;
        document.getElementById('form_action').value = 'Disapprove';
        document.getElementById('actionForm').submit();
    }
}
</script>

<?php 
require 'includes/footer.php'; 
?>
