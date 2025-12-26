<?php
session_start();
require 'db.php';

// Get Filter Parameters
$filterType = $_GET['filter_type'] ?? '';
$filterValue = $_GET['filter_value'] ?? '';

// Get Sort Parameters
$sortBy = $_GET['sort'] ?? 'name'; // name, created, updated
$sortOrder = $_GET['order'] ?? 'ASC'; // ASC, DESC

function isActiveSort($s, $o, $currentSort, $currentOrder) {
    return ($s === $currentSort && strtoupper($o) === strtoupper($currentOrder));
}

// Build Query String function to preserve other parameters
function buildQueryString($params = []) {
    $current = $_GET;
    $merged = array_merge($current, $params);
    return http_build_query($merged);
}

// Check Session for User Type
$user = $_SESSION['user'] ?? null;
if (!$user) {
    header("Location: login.php");
    exit;
}

$userType = $user['type'] ?? 'admin';
$schoolId = $user['school_id'] ?? null;
$officeId = $user['office_id'] ?? null;

$assets = [];
$errorMsg = null;
$hideOfficeColumn = ($userType === 'school' || $userType === 'office');
$hideSchoolColumn = ($userType === 'school' || $userType === 'office');

// Base WHERE clause to restrict by User Type if not admin
$mandatoryWhere = '';
$mandatoryParams = [];

if ($userType === 'school') {
    $mandatoryWhere = "a.school_id = :school_id";
    $mandatoryParams[':school_id'] = $schoolId;
} elseif ($userType === 'office') {
    $mandatoryWhere = "a.office_id = :office_id";
    $mandatoryParams[':office_id'] = $officeId;
}

// Check total count for this specific user
$countSql = "SELECT COUNT(*) FROM depedcn_ict_db.ict_assets a";
if ($mandatoryWhere) {
    $countSql .= " WHERE $mandatoryWhere";
}
$stmtCount = $pdo->prepare($countSql);
$stmtCount->execute($mandatoryParams);
$totalCount = $stmtCount->fetchColumn();

if ($totalCount > 0) {
    try {
        $whereClauseParts = [];
        $params = [];
        if ($mandatoryWhere) {
            $whereClauseParts[] = $mandatoryWhere;
            $params = array_merge($params, $mandatoryParams);
        }

        // Additional filtering logic
        if (!empty($filterType)) {
            if ($filterType === 'item' && !empty($filterValue)) {
                $whereClauseParts[] = 'a.asset_name = :filterValue';
                $params[':filterValue'] = $filterValue;

            } elseif ($filterType === 'serial' && !empty($filterValue)) {
                $whereClauseParts[] = 'a.serial_number = :filterValue';
                $params[':filterValue'] = $filterValue;

            } elseif ($filterType === 'status' && !empty($filterValue)) {
                $whereClauseParts[] = 'a.equipment_condition = :filterValue';
                $params[':filterValue'] = $filterValue;

            } elseif ($userType === 'admin') {
                // Restoration of Admin-only filters
                if ($filterType === 'district') {
                    if (!empty($filterValue)) {
                        $whereClauseParts[] = 'd.district_id = :filterValue AND a.school_id IS NOT NULL';
                        $params[':filterValue'] = $filterValue;
                    } else {
                        $whereClauseParts[] = 'a.district_id IS NOT NULL AND a.school_id IS NOT NULL';
                    }

                } elseif ($filterType === 'school') {
                    if (!empty($filterValue)) {
                        $whereClauseParts[] = 's.school_id = :filterValue';
                        $params[':filterValue'] = $filterValue;
                    } else {
                        $whereClauseParts[] = 'a.school_id IS NOT NULL';
                    }

                } elseif ($filterType === 'office') {
                    if (!empty($filterValue)) {
                        $whereClauseParts[] = 'o.office_id = :filterValue';
                        $params[':filterValue'] = $filterValue;
                    } else {
                        $whereClauseParts[] = 'a.office_id IS NOT NULL';
                    }
                }
            }
        }

        $whereClause = !empty($whereClauseParts) ? 'WHERE ' . implode(' AND ', $whereClauseParts) : '';


        // Determine Order By Clause
        $orderByClause = 'ORDER BY a.asset_name ASC'; // Default
        
        if ($sortBy === 'name') {
            $orderByClause = "ORDER BY a.asset_name " . ($sortOrder === 'DESC' ? 'DESC' : 'ASC');
        } elseif ($sortBy === 'created') {
            $orderByClause = "ORDER BY a.created_at " . ($sortOrder === 'ASC' ? 'ASC' : 'DESC'); // Default DESC for dates usually
        } elseif ($sortBy === 'updated') {
            $orderByClause = "ORDER BY a.updated_at " . ($sortOrder === 'ASC' ? 'ASC' : 'DESC');
        }

        // Base query (no filter = show all)
        $sql = "
            SELECT 
                a.id,
                a.asset_name,
                a.serial_number,
                s.name AS school_name,
                d.district_name AS district_name,
                o.name AS office_name,
                a.equipment_condition
            FROM `{$DB_ICT}`.ict_assets a
            LEFT JOIN `{$DB_CORE}`.schools s ON a.school_id = s.school_id
            LEFT JOIN `{$DB_CORE}`.districts d ON s.district_id = d.district_id
            LEFT JOIN `{$DB_CORE}`.offices o ON a.office_id = o.office_id
            $whereClause
            $orderByClause
        ";


        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $errorMsg = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <title>DepEd Camarines Norte Assets</title>
    <style>
        /* Floating Header Styles */
        thead th {
            position: sticky;
            top: 0;
            z-index: 100;
            background-color: #034f8a !important; /* Force background color */
            color: white;
            box-shadow: 0 2px 2px -1px rgba(0,0,0,0.4);
        }
    </style>
</head>
<body style="background-color: #f8f8f8;">

<div class="container mt-4">
    <?php include('message.php'); ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>DepEd Camarines Norte Assets
                        <a href="asset_add.php" class="btn btn-primary float-end rounded-pill"><i class="bi bi-plus-circle"></i> Add Asset</a>
                    </h4>
                </div>
                <div class="card-body" id="mainCardBody">

                <?php
                if ($totalCount > 0):
                ?>
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex flex-column flex-grow-1">
                            <div id="bulkActions" class="d-none mb-1">
                                <button type="button" class="btn btn-dark rounded-pill text-nowrap" onclick="confirmBulkQr()">
                                    <i class="bi bi-qr-code"></i> Generate Bulk QR PDF
                                </button>
                                <button type="button" class="btn btn-danger rounded-pill text-nowrap ms-2" onclick="confirmBulkDelete()">
                                    <i class="bi bi-trash"></i> Delete Item/s
                                </button>
                                <button type="button" class="btn btn-secondary text-nowrap ms-2 rounded-pill" onclick="cancelSelection()">
                                    <i class="bi bi-x-circle me-1"></i> Cancel
                                </button>
                            </div>
                            <form method="GET" class="d-flex gap-2 flex-wrap align-items-center" id="filterForm">
                            <div style="min-width: 200px;">
                                <select name="filter_type" class="form-select" onchange="window.location='asset_main.php?filter_type=' + this.value;">
                                    <?php
                                    $hideDefault = !empty($filterType) ? 'style="display:none;"' : '';
                                    ?>
                                    <option value="" <?= $hideDefault ?>>-- Filter By --</option>
                                    <option value="item" <?= ($filterType == 'item') ? 'selected' : '' ?>>Item</option>
                                    <?php if ($userType === 'admin'): ?>
                                        <option value="district" <?= ($filterType == 'district') ? 'selected' : '' ?>>District</option>
                                        <option value="school" <?= ($filterType == 'school') ? 'selected' : '' ?>>School</option>
                                        <option value="office" <?= ($filterType == 'office') ? 'selected' : '' ?>>Office</option>
                                    <?php endif; ?>
                                    <option value="status" <?= ($filterType == 'status') ? 'selected' : '' ?>>Status</option>
                                    <option value="serial" <?= ($filterType == 'serial') ? 'selected' : '' ?>>Search Serial Number</option>
                                </select>
                            </div>

                            <!-- Dynamic dropdown -->
                            <div style="min-width: 250px;">
                                <?php
                                if ($filterType == 'item') {
                                    $sqlItems = "SELECT DISTINCT asset_name FROM `{$DB_ICT}`.ict_assets a";
                                    if ($mandatoryWhere) {
                                        $sqlItems .= " WHERE $mandatoryWhere";
                                    }
                                    $sqlItems .= " ORDER BY asset_name ASC";
                                    $stmtItems = $pdo->prepare($sqlItems);
                                    $stmtItems->execute($mandatoryParams);
                                    $options = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

                                    echo '<select name="filter_value" class="form-select" onchange="this.form.submit()">';
                                    echo '<option value="">-- All Items --</option>';
                                    foreach ($options as $opt) {
                                        $selected = ($filterValue == $opt['asset_name']) ? 'selected' : '';
                                        echo "<option value='" . htmlspecialchars($opt['asset_name'], ENT_QUOTES) . "' $selected>" . htmlspecialchars($opt['asset_name']) . "</option>";
                                    }
                                    echo '</select>';
                                } elseif ($filterType == 'district' && $userType === 'admin') {
                                    $options = $pdo->query("
                                        SELECT district_id, district_name 
                                        FROM `{$DB_CORE}`.districts 
                                        ORDER BY district_name ASC
                                    ")->fetchAll(PDO::FETCH_ASSOC);

                                    echo '<select name="filter_value" class="form-select" onchange="this.form.submit()">';
                                    echo '<option value="">-- All Districts --</option>';
                                    foreach ($options as $opt) {
                                        $selected = ($filterValue == $opt['district_id']) ? 'selected' : '';
                                        echo "<option value='{$opt['district_id']}' $selected>{$opt['district_name']}</option>";
                                    }
                                    echo '</select>';

                                } elseif ($filterType == 'school' && $userType === 'admin') {
                                    $options = $pdo->query("
                                        SELECT school_id, name 
                                        FROM `{$DB_CORE}`.schools 
                                        ORDER BY name ASC
                                    ")->fetchAll(PDO::FETCH_ASSOC);

                                    echo '<select name="filter_value" class="form-select" onchange="this.form.submit()">';
                                    echo '<option value="">-- All Schools --</option>';
                                    foreach ($options as $opt) {
                                        $selected = ($filterValue == $opt['school_id']) ? 'selected' : '';
                                        echo "<option value='{$opt['school_id']}' $selected>{$opt['name']}</option>";
                                    }
                                    echo '</select>';

                                } elseif ($filterType == 'office' && $userType === 'admin') {
                                    $options = $pdo->query("
                                        SELECT office_id, name 
                                        FROM `{$DB_CORE}`.offices 
                                        ORDER BY name ASC
                                    ")->fetchAll(PDO::FETCH_ASSOC);

                                    echo '<select name="filter_value" class="form-select" onchange="this.form.submit()">';
                                    echo '<option value="">-- All Offices --</option>';
                                    foreach ($options as $opt) {
                                        $selected = ($filterValue == $opt['office_id']) ? 'selected' : '';
                                        echo "<option value='{$opt['office_id']}' $selected>{$opt['name']}</option>";
                                    }
                                    echo '</select>';

                                } elseif ($filterType == 'status') {
                                    $statuses = ['Operational', 'For Repair', 'Disposed', 'Beyond Economic Repair'];
                                    echo '<select name="filter_value" class="form-select" onchange="this.form.submit()">';
                                    echo '<option value="">-- All Status --</option>';
                                    foreach ($statuses as $status) {
                                        $selected = ($filterValue == $status) ? 'selected' : '';
                                        echo "<option value='{$status}' $selected>{$status}</option>";
                                    }
                                    echo '</select>';
                                } elseif ($filterType == 'serial') {
                                    $searchValue = htmlspecialchars($_GET['filter_value'] ?? '', ENT_QUOTES);
                                    echo ' <div class="input-group"> 
                                    <input type="text" name="filter_value" id="serialNumberInput" class="form-control" placeholder="Enter serial number..." value="' . $searchValue . '">
                                    <button type = "submit" class="btn btn-primary" style="border-top-right-radius: 50rem; border-bottom-right-radius: 50rem;"><i class="bi bi-search"></i> Search</button></div>';
                                }
                                ?>
                            </div>

                            <?php if (!empty($filterType)): ?>
                                <div>
                                    <a href="asset_main.php" class="btn btn-secondary rounded-pill"><i class="bi bi-arrow-clockwise"></i> Reset</a>
                                </div>
                            <?php endif; ?>
                        </form>
                            
                            <?php if (!empty($assets)): ?>
                            <div id="selectLabel" class="text-muted mt-1" style="font-size: 0.8rem;">
                                Select one or more items to Generate QR Codes or Delete Assets
                            </div>
                            <?php endif; ?>
                        </div>

                    </div>
                
                <?php endif; ?>

<!-- Main Table -------------------------------------------------------------------------------------------------------------->
                <form action="asset_bulk_qr.php" method="POST" target="_blank" id="bulkForm">

                <div class="table-responsive" id="tableContainer" style="max-height: calc(100vh - 220px); overflow-y: auto;">
                    <table class="table table-bordered table-striped">
                            <?php
                            // Determine Column Visibility


                            if ($filterType === 'office') {
                                $hideSchoolColumn = true;
                            } elseif ($filterType === 'district' || $filterType === 'school') {
                                $hideOfficeColumn = true;
                            }
                            ?>
                        
                            <?php if (!empty($assets)): ?>
                            <thead class="sticky-top" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%) !important; color:white;">
                            <tr>
                                <th style="width: 40px;" class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input" type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll()">
                                    </div>
                                </th>
                                
                                <th style="cursor: pointer;">
                                    <div class="dropdown">
                                        <span class="dropdown-toggle no-caret" data-bs-toggle="dropdown" aria-expanded="false">
                                        Item Name
                                        <?php if ($sortBy === 'name') echo ($sortOrder === 'ASC') ? '↑' : '↓'; ?>
                                        </span>
                                        <ul class="dropdown-menu">
                                            <li><h6 class="dropdown-header">Sort by Name</h6></li>
                                            <li>
                                                <a class="dropdown-item <?= isActiveSort('name','ASC',$sortBy,$sortOrder) ? 'active fw-bold' : '' ?>" 
                                                href="?<?= buildQueryString(['sort' => 'name', 'order' => 'ASC']) ?>">
                                                    <?= isActiveSort('name','ASC',$sortBy,$sortOrder) ? '✓ ' : '' ?>Name (A-Z)
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item <?= isActiveSort('name','DESC',$sortBy,$sortOrder) ? 'active fw-bold' : '' ?>"
                                                href="?<?= buildQueryString(['sort' => 'name', 'order' => 'DESC']) ?>">
                                                    <?= isActiveSort('name','DESC',$sortBy,$sortOrder) ? '✓ ' : '' ?>Name (Z-A)
                                                </a>
                                            </li>

                                            <li><hr class="dropdown-divider"></li>

                                            <li>
                                                <a class="dropdown-item <?= isActiveSort('created','DESC',$sortBy,$sortOrder) ? 'active fw-bold' : '' ?>"
                                                href="?<?= buildQueryString(['sort' => 'created', 'order' => 'DESC']) ?>">
                                                    <?= isActiveSort('created','DESC',$sortBy,$sortOrder) ? '✓ ' : '' ?>Date Added (Newest)
                                                </a>
                                            </li>

                                            <li>
                                                <a class="dropdown-item <?= isActiveSort('created','ASC',$sortBy,$sortOrder) ? 'active fw-bold' : '' ?>"
                                                href="?<?= buildQueryString(['sort' => 'created', 'order' => 'ASC']) ?>">
                                                    <?= isActiveSort('created','ASC',$sortBy,$sortOrder) ? '✓ ' : '' ?>Date Added (Oldest)
                                                </a>
                                            </li>

                                            <li><hr class="dropdown-divider"></li>

                                            <li>
                                                <a class="dropdown-item <?= isActiveSort('updated','DESC',$sortBy,$sortOrder) ? 'active fw-bold' : '' ?>"
                                                href="?<?= buildQueryString(['sort' => 'updated', 'order' => 'DESC']) ?>">
                                                    <?= isActiveSort('updated','DESC',$sortBy,$sortOrder) ? '✓ ' : '' ?>Date Updated (Newest)
                                                </a>
                                            </li>

                                            <li>
                                                <a class="dropdown-item <?= isActiveSort('updated','ASC',$sortBy,$sortOrder) ? 'active fw-bold' : '' ?>"
                                                href="?<?= buildQueryString(['sort' => 'updated', 'order' => 'ASC']) ?>">
                                                    <?= isActiveSort('updated','ASC',$sortBy,$sortOrder) ? '✓ ' : '' ?>Date Updated (Oldest)
                                                </a>
                                            </li>

                                        </ul>

                                    </div>
                                </th>
                                <th>Serial Number</th>
                                <?php if (!$hideSchoolColumn): ?>
                                <th>School (District)</th>
                                <?php endif; ?>
                                <?php if (!$hideOfficeColumn): ?>
                                <th>Office</th>
                                <?php endif; ?>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <?php endif; ?>
                        <tbody>
                            <?php
                            if ($errorMsg) {
                                echo '<tr><td colspan="8" class="text-danger">Error: ' . htmlspecialchars($errorMsg) . '</td></tr>';
                            } elseif (empty($assets)) {
                                $colspan = 5; // Checkbox, Item, Serial, Status, Actions
                                if (!$hideSchoolColumn) $colspan++;
                                if (!$hideOfficeColumn) $colspan++;
                                echo '<tr><td colspan="' . $colspan . '" class="text-center text-muted p-5">No data found.</td></tr>';
                            } else {
                                foreach ($assets as $asset) {
                                    echo '<tr>
                                        <td class="text-center">
                                            <input type="checkbox" name="asset_ids[]" value="' . htmlspecialchars($asset['id']) . '" class="form-check-input asset-checkbox">
                                        </td>
                                        <td>' . htmlspecialchars($asset['asset_name'] ?? "---") . '</td>
                                        <td>' . htmlspecialchars($asset['serial_number'] ?? "---") . '</td>';
                                        
                                        if (!$hideSchoolColumn) {
                                            echo '<td>' . htmlspecialchars(($asset['school_name'] ?? "---") . 
                                                (!empty($asset['district_name']) ? " (" . strtoupper($asset['district_name']) . ")" : "")
                                            ) . '</td>';
                                        }
                                        
                                        if (!$hideOfficeColumn) {
                                            echo '<td>' . htmlspecialchars($asset['office_name'] ?? "---") . '</td>';
                                        }

                                        echo '<td>' . htmlspecialchars($asset['equipment_condition'] ?? "---") . '</td>
                                        <td class="d-flex justify-content-center align-items-center gap-2">
                                            <a href="asset_view.php?id=' . urlencode($asset['id']) . '" class="btn btn-info btn-sm rounded-pill"><i class="bi bi-eye"></i> View Details</a>
                                            <a href="asset_qr.php?id=' . urlencode($asset['id']) . '&origin=main" class="btn btn-dark btn-sm rounded-pill"><i class="bi bi-qr-code"></i> QR Code</a>
                                        </td>
                                    </tr>';

                                }
                                // End of Data Indicator
                                $colspan = 5; // Checkbox, Item, Serial, Status, Actions
                                if (!$hideSchoolColumn) $colspan++;
                                if (!$hideOfficeColumn) $colspan++;
                                echo '<tr><td colspan="' . $colspan . '" class="text-center text-muted py-3">End</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                    </div>
                </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scroll to top button -->
<button id="scrollToTopBtn" class="btn btn-primary shadow rounded-pill" style="display: none; position: fixed; bottom: 30px; left: 50%; transform: translateX(-50%); z-index: 1050; padding: 10px 20px; font-weight: bold;">
    &#8679; Back to Top
</button>

<!-- Custom Confirmation Modal (Styled like Logout) -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center" style="border-radius: 15px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
            <div class="modal-body p-4">
                <div class="mb-3">
                    <i class="bi bi-exclamation-circle text-warning" style="font-size: 3rem;"></i>
                </div>
                <h5 class="mb-3">Confirmation</h5>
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
    // Filter State
    const hasActiveFilter = <?= !empty($filterType) ? 'true' : 'false' ?>;

    // Scroll to top script
    const scrollBtn = document.getElementById("scrollToTopBtn");
    const scrollContainer = document.getElementById("tableContainer"); // Changed from mainCardBody to tableContainer

    if (scrollContainer) {
        scrollContainer.onscroll = function() {
            if (scrollContainer.scrollTop > 300) {
                scrollBtn.style.display = "block";
            } else {
                scrollBtn.style.display = "none";
            }
        };

        scrollBtn.onclick = function() {
            scrollContainer.scrollTo({ top: 0, behavior: 'smooth' });
        };
    }

    // Toggle Checkboxes and Bulk Actions
    const selectAll = document.getElementById('selectAllCheckbox');
    const assetCheckboxes = document.querySelectorAll('.asset-checkbox');
    const bulkActions = document.getElementById('bulkActions');
    const selectLabel = document.getElementById('selectLabel');
    const filterForm = document.getElementById('filterForm');

    function toggleBulkActions() {
        const anyChecked = Array.from(assetCheckboxes).some(cb => cb.checked);
        if (anyChecked) {
            filterForm.classList.add('d-none');
            bulkActions.classList.remove('d-none');
        } else {
            // Reset filter if all items are unchecked manually while filter is active
            if (typeof hasActiveFilter !== 'undefined' && hasActiveFilter) {
                window.location.href = 'asset_main.php';
                return;
            }
            filterForm.classList.remove('d-none');
            bulkActions.classList.add('d-none');
        }
    }

    function toggleSelectAll() {
        const selectAll = document.getElementById('selectAllCheckbox');
        const assetCheckboxes = document.querySelectorAll('.asset-checkbox');
        
        assetCheckboxes.forEach(cb => cb.checked = selectAll.checked);
        toggleBulkActions();
    }

    /* 
       Existing logic was referencing 'selectAll' ID which wasn't in HTML anymore. 
       We rely on toggleSelectAll() trigger from HTML onclick.
    */
    /*
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            assetCheckboxes.forEach(cb => cb.checked = this.checked);
            toggleBulkActions();
        });
    }
    */

    assetCheckboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            // Update selectAll status
            if (!this.checked) {
                if (selectAll) selectAll.checked = false;
            } else {
                const allChecked = Array.from(assetCheckboxes).every(cb => cb.checked);
                if (selectAll) selectAll.checked = allChecked;
            }
            toggleBulkActions();
        });
    });

    function cancelSelection() {
        if (hasActiveFilter) {
            window.location.href = 'asset_main.php';
            return;
        }

        if (selectAll) selectAll.checked = false;
        assetCheckboxes.forEach(cb => cb.checked = false);
        toggleBulkActions();
    }

    // Modal Handling
    let confirmCallback = null;
    const confirmationModal = new bootstrap.Modal(document.getElementById('confirmationModal'));
    const modalBody = document.getElementById('confirmationModalBody');
    const confirmBtn = document.getElementById('confirmationModalConfirmBtn');

    // Auto-expand sidebar if success message exists
    <?php if (isset($_SESSION['message']) && strpos($_SESSION['message'], 'Successfully') !== false): ?>
    (function() {
        const sidebar = document.getElementById('sidebar');
        const main = document.getElementById('mainContent');
        const topbar = document.getElementById('topbar'); // If topbar exists
        
        if (sidebar) sidebar.classList.remove('collapsed');
        if (main) main.classList.remove('collapsed');
        if (topbar) topbar.classList.remove('collapsed');

        localStorage.setItem('sidebarCollapsed', 'false');
    })();
    <?php endif; ?>

    confirmBtn.addEventListener('click', function() {
        if (confirmCallback) {
            confirmCallback();
        }
        confirmationModal.hide();
    });

    function showConfirm(message, callback) {
        modalBody.textContent = message;
        confirmCallback = callback;
        confirmationModal.show();
    }

    function confirmBulkQr() {
        // Check if any selected
        const checkedBoxes = document.querySelectorAll('.asset-checkbox:checked');
        if (checkedBoxes.length === 0) {
            alert("No assets selected. Please select at least one asset.");
            return;
        }

        showConfirm("Generate QR Codes for selected items?", function() {
            const form = document.getElementById('bulkForm');
            
            // Ensure checked checkboxes are inside the form or append them
            // Since the form wraps the table, they should be included.
            
            form.action = 'asset_bulk_qr.php';
            
            // Add hidden input for bulk_qr_btn trigger if not exists
            if (!form.querySelector('input[name="bulk_qr_btn"]')) {
                let input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'bulk_qr_btn';
                input.value = 'true';
                form.appendChild(input);
            }
            
            form.target = '_blank'; // Open PDF in new tab
            
            // Manually restore sidebar state before we reload the page
            try {
                const sidebar = window.parent.document.getElementById('sidebar');
                if (sidebar) {
                    sidebar.style.filter = '';
                    sidebar.style.cursor = '';
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = '';
                    });
                }
            } catch (e) {}

            form.submit();

            // Always reset/reload page after generating QR to clear selection/filters
            setTimeout(function() {
                window.location.href = 'asset_main.php';
            }, 500);
        });
    }

    function confirmBulkDelete() {
        const checkedBoxes = document.querySelectorAll('.asset-checkbox:checked');
        if (checkedBoxes.length === 0) {
            alert("No assets selected. Please select at least one asset.");
            return;
        }

        showConfirm("Are you sure you want to DELETE selected items? This cannot be undone.", function() {
            const form = document.getElementById('bulkForm');
            form.action = 'code.php';
            form.target = '_self'; // Execute delete in same tab (will redirect back)
            // Add hidden input for bulk_delete_assets trigger
            let input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'bulk_delete_assets';
            input.value = 'true';
            form.appendChild(input);

            // Manually restore sidebar state before unload
            try {
                const sidebar = window.parent.document.getElementById('sidebar');
                if (sidebar) {
                    sidebar.style.filter = '';
                    sidebar.style.cursor = '';
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = '';
                    });
                }
            } catch (e) {}

            form.submit();
        });
    }
    // Real-time reset when serial search is cleared
    const serialInput = document.getElementById('serialNumberInput');
    if (serialInput) {
        serialInput.addEventListener('input', function() {
            if (this.value.trim() === "") {
                window.location.href = "asset_main.php?filter_type=serial";
            }
        });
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
                    sidebar.style.cursor = 'default';     // No pointer cursor
                    sidebar.style.transition = 'filter 0.3s ease';
                    
                    // Disable hover/branding/interaction on children links
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = 'none';
                    });

                    // Add click listener to close modal
                    sidebarClickHandler = function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        confirmationModal.hide();
                    };
                    sidebar.addEventListener('click', sidebarClickHandler, true);
                }
            } catch (e) {
                console.log('Sidebar not accessible (likely not in iframe or cross-origin):', e);
            }
        });

        sidebarConfirmationModal.addEventListener('hide.bs.modal', function () {
            try {
                const sidebar = window.parent.document.getElementById('sidebar');
                if (sidebar) {
                    sidebar.style.filter = '';
                    sidebar.style.cursor = '';
                    
                    // Re-enable pointer events on children
                    const sidebarLinks = sidebar.querySelectorAll('a, .brand, .btn');
                    sidebarLinks.forEach(el => {
                        el.style.pointerEvents = '';
                    });

                    // cleanup listener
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
