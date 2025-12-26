<?php 
require 'includes/session.php';

// ADAPTER: Map session.php variables to expected variables
$limit_school = $userSchool;
$limit_office = $userOffice;

require 'includes/header_clean.php';
?>

<div class="container-fluid">
<?php include('message.php'); ?>
<div class="card mt-1">
    <div class="card-header d-flex align-items-center">
        <h2 class="mb-0">Workstation Profile List</h2>
        <?php if ($logged_in): ?>
            <!-- Note: When inside iframe, navigation might stay inside iframe. -->
            <a href="profile_add.php?iframe=1" class="btn btn-primary ms-auto">Add Profile</a>
        <?php endif; ?>
    </div>
    <div class="card-body">

        <!-- FILTER FORM -->
        <form method="GET" class="mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <select name="filter" id="filterSelect" class="form-select" required>
                        <option value="" disabled selected hidden>Select Filter</option>
                        <option value="head" <?= ($_GET['filter'] ?? '') == 'head' ? 'selected' : '' ?>>Head Name</option>
                        <option value="school" <?= ($_GET['filter'] ?? '') == 'school' ? 'selected' : '' ?>>School Name</option>
                        <option value="beis" <?= ($_GET['filter'] ?? '') == 'beis' ? 'selected' : '' ?>>BEIS School ID</option>
                        <option value="office" <?= ($_GET['filter'] ?? '') == 'office' ? 'selected' : '' ?>>Office Name</option>
                        <option value="code" <?= ($_GET['filter'] ?? '') == 'code' ? 'selected' : '' ?>>Office Code</option>
                        <option value="municipality" <?= ($_GET['filter'] ?? '') == 'municipality' ? 'selected' : '' ?>>Municipality</option>
                    </select>
                </div>

                <div class="col-md-5 d-none" id="searchControls">
                    <select id="dynamicDropdown" name="keyword" class="form-select"></select>
                </div>

                <div class="col-md-3 d-flex gap-2 d-none" id="actionButtons">
                    <button class="btn btn-success w-50" type="submit">Search</button>
                    <a href="profile_content.php" class="btn btn-secondary w-50">Reset</a>
                </div>
            </div>
        </form>

        <!-- BULK ACTION FORM -->
        <form action="qr_generate_bulk.php" method="POST" target="_blank" id="bulkForm">
            <div class="mb-2 d-flex justify-content-end gap-2">
                 <button type="button" class="btn btn-dark" id="btnBulkGenerate" disabled
                    onclick="showConfirmModal('qr')">
                    <i class="bi bi-qr-code"></i> Generate Bulk QR
                 </button>
                 <button type="button" class="btn btn-danger" id="btnBulkDelete" disabled 
                    onclick="showConfirmModal('delete')">
                    <i class="bi bi-trash"></i> Delete Selected
                 </button>
            </div>

            <!-- TABLE -->
            <div class="table-responsive" style="max-height: calc(100vh - 240px); overflow-y: auto;">
                <table class="table table-bordered table-striped" id="mainTable">
                    <thead class="sticky-table-header" style="background-color: #1f2a44; color: white;">
                        <tr>
                            <th class="text-center" style="width: 40px;">
                                <input type="checkbox" id="selectAll" class="form-check-input">
                            </th>
                            <th>Head Name</th>
                            <th>School Name</th>
                            <th>BEIS School ID</th>
                            <th>Office Name</th>
                            <th>Office Code</th>
                            <th>Municipality</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $searchQuery = "";
                    $params = [];
                    $selectedFilter = $_GET['filter'] ?? '';
                    $keywordInput   = $_GET['keyword'] ?? '';

                    switch ($selectedFilter) {
                        case "head":
                            $searchQuery = "WHERE LOWER(TRIM(a.head_id)) LIKE LOWER(TRIM(:keyword))";
                            $params['keyword'] = "%" . trim($keywordInput) . "%";
                            break;
                        case "school":
                            $searchQuery = "WHERE s.name LIKE :keyword";
                            $params['keyword'] = "%" . $keywordInput . "%";
                            break;
                        case "beis":
                            $searchQuery = "WHERE LOWER(REPLACE(REPLACE(TRIM(s.beis_school_id), '\n', ''), '\r', '')) LIKE :keyword";
                            $params['keyword'] = "%" . strtolower(trim($keywordInput)) . "%";
                            break;
                        case "office":
                            $searchQuery = "WHERE o.name LIKE :keyword";
                            $params['keyword'] = "%" . $keywordInput . "%";
                            break;
                        case "code":
                            $searchQuery = "WHERE LOWER(REPLACE(REPLACE(TRIM(o.office_code), '\n', ''), '\r', '')) LIKE :keyword";
                            $params['keyword'] = "%" . strtolower(trim($keywordInput)) . "%";
                            break;
                        case "municipality":
                            $searchQuery = "WHERE LOWER(TRIM(a.municipality)) LIKE LOWER(TRIM(:keyword))";
                            $params['keyword'] = "%" . trim($keywordInput) . "%";
                            break;
                    }

                    $sql = "
                        SELECT 
                            a.id,
                            a.head_id,
                            s.name AS school_name,
                            o.name AS office_name,
                            s.beis_school_id,
                            o.office_code,
                            a.municipality
                        FROM `{$DB_ICT}`.workstation_profiles a
                        LEFT JOIN `{$DB_CORE}`.schools s ON a.school_id = s.school_id
                        LEFT JOIN `{$DB_CORE}`.offices o ON a.office_id = o.office_id
                        $searchQuery
                        ORDER BY a.head_id ASC
                    ";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (empty($profiles)) {
                        echo '<tr><td colspan="8" class="text-center text-muted py-4">No records found.</td></tr>';
                    } else {
                        foreach ($profiles as $profile) {
                            echo "<tr>
                                <td class='text-center'>
                                    <input type='checkbox' name='ids[]' value='" . htmlspecialchars($profile['id']) . "' class='form-check-input row-checkbox'>
                                </td>
                                <td>" . htmlspecialchars($profile['head_id'] ?? '--------') . "</td>
                                <td>" . htmlspecialchars($profile['school_name'] ?? '--------') . "</td>
                                <td>" . htmlspecialchars($profile['beis_school_id'] ?? '--------') . "</td>
                                <td>" . htmlspecialchars($profile['office_name'] ?? '--------') . "</td>
                                <td>" . htmlspecialchars($profile['office_code'] ?? '--------') . "</td>
                                <td>" . htmlspecialchars($profile['municipality'] ?? '--------') . "</td>
                                <td>
                                    <div class='d-flex justify-content-center gap-2'>
                                        <!-- Keep navigation within iframe by default, or use target='_top' if needed. 
                                             For now, staying inside iframe is usually safer for this layout. -->
                                        <a href='profile_view.php?id=" . urlencode($profile['id']) . "&iframe=1' class='btn btn-sm btn-info px-3 btn-sm-compact'>View Details</a>
                                        <a href='qr_generate.php?id=" . urlencode($profile['id']) . "&iframe=1' class='btn btn-sm btn-dark px-3 btn-sm-compact'>QR Code</a>
                                    </div>
                                </td>
                            </tr>";
                        }
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </form>

    </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" />

<script>
// Dynamic search controls
const filterSelect = document.getElementById("filterSelect");
const searchControls = document.getElementById("searchControls");
const actionButtons = document.getElementById("actionButtons");
const dynamicDropdown = document.getElementById("dynamicDropdown");
let searchChoices = null; // Store the Choices instance

// Initialize Choices.js for the main filter
const filterChoices = new Choices(filterSelect, {
    searchEnabled: false,
    itemSelectText: '',
    shouldSort: false,
});

function toggleSearchControls(){
    if(filterSelect.value !== ""){
        searchControls.classList.remove("d-none");
        actionButtons.classList.remove("d-none");
    } else {
        searchControls.classList.add("d-none");
        actionButtons.classList.add("d-none");
    }
}
toggleSearchControls();
filterSelect.addEventListener("change", function(){
    toggleSearchControls();
    setupFilterDropdown(); // Trigger dropdown update on change
});

function setupFilterDropdown(initialLoad=false){
    const filter = filterSelect.value;
    
    // Reset inputs
    if(searchChoices){
        searchChoices.destroy();
        searchChoices = null;
    }
    dynamicDropdown.innerHTML = "";
    
    if(!filter) return;

    fetch("filter_loader.php?filter="+filter)
    .then(response => response.json())
    .then(data => {
        // Build options
        let optionsHTML = ``;
        if(data.length > 0){
            data.forEach(item => {
                let isSelected = false;
                if(initialLoad && item == "<?= htmlspecialchars($_GET['keyword'] ?? '') ?>") {
                    isSelected = true;
                }
                optionsHTML += `<option value="${item}" ${isSelected ? 'selected' : ''}>${item}</option>`;
            });
        }
        dynamicDropdown.innerHTML = optionsHTML;

        // Initialize Choices.js
        searchChoices = new Choices(dynamicDropdown, {
            searchEnabled: true,
            itemSelectText: '',
            shouldSort: true,
            placeholder: true,
            placeholderValue: 'Select option'
        });
    })
    .catch(err => console.error("Error loading filters:", err));
}

// Correct usage of Choices events or standard events needed because Choices hides the original select
// But 'change' on the original select usually relies on Choices bubbling or API.
// Note: filterSelect.addEventListener("change"... above might not catch Choices.js changes effectively depending on version.
// Choices.js usually emits 'change' on the original element, but let's be safe.
// Since we used 'new Choices(filterSelect)', the variable 'filterChoices' has event methods.
// Using DOM 'change' is generally supported by Choices.js updates to the hidden select.

<?php if(!empty($_GET['keyword'])): ?>
// Handle initial load with value
document.addEventListener("DOMContentLoaded", function(){ setupFilterDropdown(true); });
<?php else: ?>
// Handle initial load without value (just reset/setup UI)
document.addEventListener("DOMContentLoaded", function(){ setupFilterDropdown(false); });
<?php endif; ?>
</script>

<script>
// Bulk Selection Logic
const selectAllCheckbox = document.getElementById('selectAll');
const rowCheckboxes = document.querySelectorAll('.row-checkbox');
const btnBulkGenerate = document.getElementById('btnBulkGenerate');
const btnBulkDelete = document.getElementById('btnBulkDelete');

function updateBulkButtonState() {
    let checkedCount = 0;
    rowCheckboxes.forEach(cb => {
        if(cb.checked) checkedCount++;
    });

    btnBulkGenerate.disabled = checkedCount === 0;
    btnBulkDelete.disabled = checkedCount === 0;
}

if(selectAllCheckbox) {
    selectAllCheckbox.addEventListener('change', function() {
        rowCheckboxes.forEach(cb => {
            cb.checked = this.checked;
        });
        updateBulkButtonState();
    });
}


if(rowCheckboxes) {
    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            // If any unchecked, uncheck selectAll
            if(!this.checked) {
                selectAllCheckbox.checked = false;
            } 
            // If all checked, check selectAll
            else {
                let allChecked = true;
                rowCheckboxes.forEach(item => {
                    if(!item.checked) allChecked = false;
                });
                selectAllCheckbox.checked = allChecked;
            }
            updateBulkButtonState();
        });
    });
}
</script>


</script>

<!-- Custom Confirmation Modal -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center" style="border-radius: 15px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
      <div class="modal-body p-4">
        <div class="mb-3">
            <i class="bi bi-exclamation-circle text-warning" style="font-size: 3rem;"></i>
        </div>
        <h5 class="mb-3" id="modalMessage">Are you sure?</h5>
        <div class="d-flex justify-content-center gap-2 mt-4">
            <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary px-4 rounded-pill" id="modalConfirmBtn">Yes, Proceed</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let currentAction = '';

function showConfirmModal(action) {
    currentAction = action;
    const modalMessage = document.getElementById('modalMessage');
    const confirmBtn = document.getElementById('modalConfirmBtn');
    
    if (action === 'qr') {
        modalMessage.innerText = "Are you sure you want to generate QR codes for the selected profiles?";
        confirmBtn.className = "btn btn-dark px-4 rounded-pill";
    } else if (action === 'delete') {
        modalMessage.innerText = "Are you sure you want to delete the selected profiles?";
        confirmBtn.className = "btn btn-danger px-4 rounded-pill";
    }

    const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
    modal.show();
}

document.getElementById('modalConfirmBtn').addEventListener('click', function() {
    const form = document.getElementById('bulkForm');
    
    if (currentAction === 'qr') {
        form.action = "qr_generate_bulk.php";
        form.target = "_blank";
        
        // Remove delete flag if exists
        const delInput = form.querySelector('input[name="delete_bulk_profiles"]');
        if (delInput) delInput.remove();
        
        form.submit();
    } 
    else if (currentAction === 'delete') {
        form.action = "code.php";
        form.target = "_self";
        
        // Append hidden input for delete action because button name isn't sent via submit()
        let delInput = form.querySelector('input[name="delete_bulk_profiles"]');
        if (!delInput) {
            delInput = document.createElement('input');
            delInput.type = 'hidden';
            delInput.name = 'delete_bulk_profiles';
            delInput.value = '1';
            form.appendChild(delInput);
        }
        
        form.submit();
    }
    
    // Hide modal
    const modalEl = document.getElementById('confirmationModal');
    const modal = bootstrap.Modal.getInstance(modalEl);
    modal.hide();
});
</script>

<?php require 'includes/footer_clean.php'; ?>
