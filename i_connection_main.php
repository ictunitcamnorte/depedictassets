<?php
session_start();
require 'db.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Internet Connections</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">

<?php include('message.php'); ?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h2>Internet Connections
                    <a href="i_connection_add.php" class="btn btn-primary float-end">Add</a>
                </h2>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>School</th>
                            <th>Office</th>
                            <th>Provider Name</th>
                            <th>Connection Type</th>
                            <th>Speed (Mbps)</th>
                            <th>Bandwidth Capacity (GB)</th>
                            <th>Total Monthly Cost</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
<?php
try {
    // Fetch each connection + ISP as a separate row
    $sql = "
        SELECT
            i.id AS connection_id,
            i.isp_monthly_cost AS monthly_cost,
            i.school_id,
            i.office_id,

            s.name AS school_name,
            o.name AS office_name,

            ici.id AS isp_row_id,  /* CHANGE 1A: unique ISP row ID */
            il.isp_name,

            ici.connection_type,
            ici.speed_mbps,
            ici.bandwidth_cap_gb
        FROM depedcn_ict_db.internet_connections i
        LEFT JOIN depedcn_ict_db.internet_connections ici 
            ON ici.internet_connection_id = i.id
        LEFT JOIN depedcn_ict_db.isp_list il 
            ON il.isp_id = ici.isp_id
        LEFT JOIN depedcn_core_alpha_db.schools s 
            ON i.school_id = s.school_id
        LEFT JOIN depedcn_core_alpha_db.offices o 
            ON i.office_id = o.office_id

        ORDER BY i.id, il.isp_name
    ";

    $stmt = $pdo->query($sql);
    $connections = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($connections)) {
        echo '<tr><td colspan="8" class="text-center text-muted">No Internet connections found.</td></tr>';
    } else {
        foreach ($connections as $row) {
            echo '<tr>
                <td>' . htmlspecialchars($row['school_name'] ?? '—') . '</td>
                <td>' . htmlspecialchars($row['office_name'] ?? '—') . '</td>
                <td>' . htmlspecialchars($row['isp_name'] ?? '—') . '</td>
                <td>' . htmlspecialchars($row['connection_type'] ?? '—') . '</td>
                <td>' . htmlspecialchars($row['speed_mbps'] ?? '—') . '</td>
                <td>' . htmlspecialchars($row['bandwidth_cap_gb'] ?? '—') . '</td>
                <td>' . htmlspecialchars($row['monthly_cost'] ?? '—') . '</td>
                <td>
                    <a href="i_connection_view.php?id=' . $row['connection_id'] . '" class="btn btn-info btn-sm">View</a>
                    <form action="code.php" method="POST" class="d-inline" onsubmit="return confirm(\'Delete this record?\');">
                        <input type="hidden" name="delete_internet" value="' . $row['connection_id'] . '">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </td>
            </tr>';
        }
    }
} catch (PDOException $e) {
    echo '<tr><td colspan="8" class="text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
}
?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
