<?php
session_start();
require 'db.php';

// ✅ [FETCH CONNECTION BY ID]
$id = $_GET['id'] ?? null;
if (!$id) {
    $_SESSION['message'] = "Invalid connection ID.";
    header("Location: i_connection_main.php");
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            i.*, 
            s.name AS school_name, 
            o.name AS office_name,
            GROUP_CONCAT(DISTINCT il.isp_name SEPARATOR ', ') AS provider_name
        FROM depedcn_ict_db.internet_connections i
        LEFT JOIN depedcn_ict_db.internet_connections ici ON ici.internet_connection_id = i.id
        LEFT JOIN depedcn_ict_db.isp_list il ON il.isp_id = ici.isp_id
        LEFT JOIN depedcn_core_alpha_db.schools s ON i.school_id = s.school_id
        LEFT JOIN depedcn_core_alpha_db.offices o ON i.office_id = o.office_id
        WHERE i.id = :id
        GROUP BY i.id
    ");
    $stmt->execute([':id' => $id]);
    $connection = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$connection) {
        $_SESSION['message'] = "Connection not found.";
        header("Location: i_connection_main.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['message'] = "Database error: " . $e->getMessage();
    header("Location: i_connection_main.php");
    exit;
}
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>View Internet Connection</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
    <?php include('message.php'); ?>

    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4>Internet Connection Details</h4>
            <a href="i_connection_main.php" class="btn btn-light btn-sm">Back</a>
        </div>

        <div class="card-body">

            <!-- ✅ [START] Main Edit Form -->
            <form action="code.php" method="POST" id="connectionForm">
                <input type="hidden" name="update_connection" value="<?= htmlspecialchars($connection['id']) ?>">

                <!-- ✅ [READ-ONLY FIELDS: School & Office] -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">School</label>
                        <input type="text" class="form-control" 
                            value="<?= htmlspecialchars($connection['school_name'] ?? '—') ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Office</label>
                        <input type="text" class="form-control" 
                            value="<?= htmlspecialchars($connection['office_name'] ?? '—') ?>" readonly>
                    </div>
                </div>

                <!-- ✅ [PROVIDER NAME DISPLAY] -->
                <div class="mb-3">
                    <label class="form-label">Provider Name</label>
                    <input type="text" class="form-control" 
                        value="<?= htmlspecialchars($connection['provider_name'] ?? '—') ?>" readonly>
                </div>

                <!-- ✅ [EDITABLE FIELDS: Connection Info] -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Connection Type</label>
                        <input type="text" name="connection_type" class="form-control editable-field" 
                            value="<?= htmlspecialchars($connection['connection_type'] ?? '') ?>" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Speed (Mbps)</label>
                        <input type="number" name="speed_mbps" class="form-control editable-field" 
                            value="<?= htmlspecialchars($connection['speed_mbps'] ?? '') ?>" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Monthly Cost (₱)</label>
                        <input type="number" step="0.01" name="isp_monthly_cost" class="form-control editable-field" 
                            value="<?= htmlspecialchars($connection['isp_monthly_cost'] ?? '') ?>" readonly>
                    </div>
                </div>

                <!-- ✅ [EDITABLE FIELD: Remarks] -->
                <div class="mb-3">
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control editable-field" rows="3" readonly>
                        <?= htmlspecialchars($connection['remarks'] ?? '') ?>
                    </textarea>
                </div>

                <!-- ✅ [READ-ONLY FIELD: Total ISPs] -->
                <div class="mb-3">
                    <label class="form-label">Total ISPs Selected</label>
                    <input type="number" class="form-control" 
                        value="<?= htmlspecialchars($connection['total_isp_number'] ?? 0) ?>" readonly>
                </div>

                <!-- ✅ [EDIT/SAVE BUTTONS] -->
                <div class="d-flex justify-content-between mt-4">
                    <div>
                        <button type="button" id="editBtn" class="btn btn-warning px-4">Edit</button>
                        <button type="submit" id="saveBtn" name="save_edit" class="btn btn-success px-4 d-none">
                            Save Changes
                        </button>
                    </div>
                </div>
            </form>
            <!-- ✅ [END] Main Edit Form -->

            <!-- ✅ [NEW SEPARATE DELETE FORM – Fixes nested form bug] -->
            <form action="code.php" method="POST" class="mt-3 text-end"
                onsubmit="return confirm('Are you sure you want to delete this connection?');">
                <input type="hidden" name="delete_internet" value="<?= htmlspecialchars($connection['id']) ?>">
                <button type="submit" class="btn btn-danger px-4">Delete</button>
            </form>

        </div>
    </div>
</div>

<!-- ✅ [EDIT MODE TOGGLE SCRIPT] -->
<script>
document.getElementById('editBtn').addEventListener('click', function () {
    const editableFields = document.querySelectorAll('.editable-field');
    editableFields.forEach(field => field.removeAttribute('readonly'));

    document.getElementById('editBtn').classList.add('d-none');
    document.getElementById('saveBtn').classList.remove('d-none');
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
