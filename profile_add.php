<?php
require 'includes/session.php';

$isIframe = isset($_GET['iframe']) && $_GET['iframe'] == '1';
if ($isIframe) {
    require 'includes/header_clean.php';
} else {
    require 'includes/header.php';
}
?>

    <?php include('message.php'); ?>
    
    <?php if ($isIframe) echo '<div class="container">'; ?>
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow">
                    <div class="card-header">
                        <h2>Add Profile 
                            <a href="<?= $isIframe ? 'profile_content.php' : 'profile_main.php' ?>" class="btn btn-primary float-end">Back</a>
                        </h2>
                    </div>
                    <div class="card-body" style="max-height: calc(100vh - 110px); overflow-y: auto;">
                        <form action="code.php" method="POST">

<!-- School/Office -------------------------------------------------------------------------------------------------------------->
                             <div class="mb-3">   
                                <label for="school_or_office" 
                                    class="form-label fw-bold" 
                                    style="font-size: 1.2rem; color: #000;">
                                    Choose School or Office
                                </label>
                                <br>
                                <select name="school_or_office" id="school_or_office" class="form-select" required>
                                    <option value="" disabled selected hidden>School/Office</option>
                                    <option value="School">School</option>
                                    <option value="Office">Office</option>
                                </select>
                            </div>

<!-- Select School -------------------------------------------------------------------------------------------------------------->                          
                            <div class="mb-3" id="school_div">   
                                <select name="school" id="school" class="form-select">
                                    <option value="" disabled selected hidden>Select a School</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT school_id, name, beis_school_id FROM `{$DB_CORE}`.schools ORDER BY name ASC");
                                        foreach ($stmt as $row) {
                                            echo "<option value='" . htmlspecialchars($row['school_id']) . "' data-beis='" . htmlspecialchars($row['beis_school_id']) . "'>"
                                                . htmlspecialchars($row['name']) . "</option>";
                                        }
                                    } catch (PDOException $e) {
                                        echo "<option disabled>Error loading schools</option>";
                                    }
                                    ?>
                                </select>
                            </div>


<!-- Select Office -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3" id="office_div" style="display: none;"> 
                                <select name="office" id="office" class="form-select">
                                    <option value="" disabled selected hidden>Select a Office</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT office_id, name FROM $DB_CORE.offices ORDER BY name ASC");
                                        foreach ($stmt as $row) {
                                            echo "<option value='" . htmlspecialchars($row['office_id']) . "'>" 
                                                . htmlspecialchars($row['name']) . "</option>";
                                        }
                                    } catch (PDOException $e) {
                                        echo "<option disabled>Error loading offices</option>";
                                    }
                                    ?>
                                </select>
                            </div>

<!-- OFFICE CODE -->
                            <div class="mb-3" id="office_code_div" style="display:none;">
                                <select name="office_code" id="office_code" class="form-select">
                                    <option value="" disabled selected hidden>Select a Office Code</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT office_id, office_code FROM $DB_CORE.offices ORDER BY office_code ASC");
                                        foreach ($stmt as $row) {
                                            echo "<option value='" . htmlspecialchars($row['office_code']) . "' data-office='" . htmlspecialchars($row['office_id']) . "'>"
                                                . htmlspecialchars($row['office_code']) . "</option>";
                                        }
                                    } catch (PDOException $e) {
                                        echo "<option disabled>Error loading office codes</option>";
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Hide/Show School/Office Drop-downs -------------------------------------------------------------------------------------------------------------->
                           
                            <script>
document.addEventListener("DOMContentLoaded", function() {
    const schoolOfficeSelect = document.getElementById("school_or_office");

    const schoolDiv = document.getElementById("school_div");
    const beisDiv = document.getElementById("beis_school_id_div");

    const officeDiv = document.getElementById("office_div");
    const officeCodeDiv = document.getElementById("office_code_div");

    // Hide everything at the start
    schoolDiv.style.display = "none";
    beisDiv.style.display = "none";
    officeDiv.style.display = "none";
    officeCodeDiv.style.display = "none";

    function toggleDropdown() {
        if (schoolOfficeSelect.value === "School") {

            // Show SCHOOL fields
            schoolDiv.style.display = "block";
            beisDiv.style.display = "block";

            // Hide OFFICE fields
            officeDiv.style.display = "none";
            officeCodeDiv.style.display = "none";

            // Required rules
            document.getElementById("school").setAttribute("required", "required");
            document.getElementById("beis_school_id").setAttribute("required", "required");
            document.getElementById("office").removeAttribute("required");
            document.getElementById("office_code").removeAttribute("required");

        } else if (schoolOfficeSelect.value === "Office") {

            // Hide SCHOOL fields
            schoolDiv.style.display = "none";
            beisDiv.style.display = "none";

            // Show OFFICE fields
            officeDiv.style.display = "block";
            officeCodeDiv.style.display = "block";

            // Required rules
            document.getElementById("office").setAttribute("required", "required");
            document.getElementById("office_code").setAttribute("required", "required");
            document.getElementById("school").removeAttribute("required");
            document.getElementById("beis_school_id").removeAttribute("required");
        }
    }

    schoolOfficeSelect.addEventListener("change", toggleDropdown);
});
</script>



<!-- BEIS School ID -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3" id="beis_school_id_div">   
                                <select name="beis_school_id" id="beis_school_id" class="form-select">
                                    <option value="" disabled selected hidden>Select a BEIS School ID</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT beis_school_id, school_id FROM $DB_CORE.schools ORDER BY beis_school_id ASC");
                                        foreach ($stmt as $row) {
                                            echo "<option value='" . htmlspecialchars($row['beis_school_id']) . "' data-school='" . htmlspecialchars($row['school_id']) . "'>"
                                                . htmlspecialchars($row['beis_school_id']) . "</option>";
                                        }
                                    } catch (PDOException $e) {
                                        echo "<option disabled>Error loading school IDs</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const schoolSelect = document.getElementById("school");
                                const beisSelect = document.getElementById("beis_school_id");

                                // When choosing a School → auto-select its BEIS ID
                                schoolSelect.addEventListener("change", function() {
                                    const selectedOption = this.options[this.selectedIndex];
                                    const beisId = selectedOption.getAttribute("data-beis");

                                    for (const option of beisSelect.options) {
                                        option.selected = (option.value === beisId);
                                    }
                                });

                                // When choosing a BEIS ID → auto-select its corresponding School
                                beisSelect.addEventListener("change", function() {
                                    const selectedOption = this.options[this.selectedIndex];
                                    const schoolId = selectedOption.getAttribute("data-school");

                                    for (const option of schoolSelect.options) {
                                        option.selected = (option.value === schoolId);
                                    }
                                });
                            });
                            document.addEventListener("DOMContentLoaded", function() {

    const officeSelect = document.getElementById("office");
    const officeCodeSelect = document.getElementById("office_code");

    // When choosing an Office → auto-select its Office Code
    officeSelect.addEventListener("change", function() {
        const selectedOption = this.options[this.selectedIndex];
        const officeId = selectedOption.value;

        for (const option of officeCodeSelect.options) {
            option.selected = (option.getAttribute("data-office") === officeId);
        }
    });

    // When choosing an Office Code → auto-select the matching Office
    officeCodeSelect.addEventListener("change", function() {
        const selectedOption = this.options[this.selectedIndex];
        const officeId = selectedOption.getAttribute("data-office");

        for (const option of officeSelect.options) {
            option.selected = (option.value === officeId);
        }
    });

});
                            </script>

<!-- Password -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <label for="password" 
                                    class="form-label fw-bold" 
                                    style="font-size: 1.2rem; color: #000;">
                                    Password
                                </label>
                                <input 
                                    type="password" 
                                    name="password" 
                                    class="form-control" 
                                    placeholder="Enter Password"
                                    required>
                            </div>

<!-- GPS Latitute -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <label for="school_or_office" 
                                    class="form-label fw-bold" 
                                    style="font-size: 1.2rem; color: #000;">
                                    Geographic Location
                                </label>
                                <br>
                                <input 
                                    type="number" 
                                    name="gps_latitude" 
                                    class="form-control" 
                                    placeholder="Enter Latitude"
                                    step="any"
                                    min="-90" 
                                    max="90" 
                                    oninput="validateLatitude(this)"
                                    required>
                            </div>

                            <script>
                            function validateLatitude(input) {
                                if (input.value < -90) input.value = -90;
                                if (input.value > 90) input.value = 90;
                            }
                            </script>

<!-- GPS Longitude -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <input 
                                    type="number" 
                                    name="gps_longitude" 
                                    class="form-control"
                                    placeholder="Enter Longitude"
                                    step="any" 
                                    min="-180" 
                                    max="180" 
                                    oninput="validateLongitude(this)"
                                    required>
                            </div>

                            <script>
                            function validateLongitude(input) {
                                if (input.value < -180) input.value = -180;
                                if (input.value > 180) input.value = 180;
                            }
                            </script>


<!-- Municipality -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <select name="municipality" id="municipality" class="form-control" required>
                                    <option value="" disabled selected hidden>Select a Municipality</option>
                                    <?php
                                    try {
                                        // Separate DB and table names correctly
                                        $db_name = str_replace('`', '', $DB_ICT); // e.g., depedcn_ict_db
                                        $table_name = "workstation_profiles";
                                        $column = "municipality";

                                        // Get ENUM values dynamically from INFORMATION_SCHEMA
                                        $query = $pdo->prepare("
                                            SELECT COLUMN_TYPE 
                                            FROM INFORMATION_SCHEMA.COLUMNS 
                                            WHERE TABLE_SCHEMA = :db_name 
                                            AND TABLE_NAME = :table_name 
                                            AND COLUMN_NAME = :column
                                        ");
                                        $query->execute([
                                            'db_name' => $db_name,
                                            'table_name' => $table_name,
                                            'column' => $column
                                        ]);
                                        $result = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($result) {
                                            // Extract enum values from COLUMN_TYPE string
                                            preg_match("/^enum\('(.*)'\)$/", $result['COLUMN_TYPE'], $matches);
                                            $enumValues = explode("','", $matches[1]);

                                            // Generate dropdown options
                                            foreach ($enumValues as $value) {
                                                echo '<option value="' . htmlspecialchars($value) . '">' . htmlspecialchars($value) . '</option>';
                                            }
                                        } else {
                                            echo '<option disabled>Error: ENUM column not found.</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Barangay -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <input type="text" name="barangay" class="form-control" placeholder="Enter Barangay" required>
                            </div>

<!-- Address -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <input type="text" name="address" class="form-control" placeholder="Enter Address" required>
                            </div>

<!-- Head Name -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <label for="head" 
                                    class="form-label fw-bold" 
                                    style="font-size: 1.2rem; color: #000;">
                                    Head Information
                                </label>
                                <input type="text" name="head_id" class="form-control" placeholder="Enter Head Name" required>
                            </div>

<!-- UACS -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                            <input 
                                type="number" 
                                id="uacs" 
                                name="uacs" 
                                class="form-control" 
                                placeholder="Enter UACS"
                                inputmode="numeric"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                required
                            >
                            </div>

<!-- Head Contact Mobile No. 1 -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <input 
                                    type="tel" 
                                    name="contact_no1" 
                                    id="contact_no1"
                                    class="form-control" 
                                    placeholder="Enter Mobile Contact No. 1 (e.g. 09236143131)"
                                    maxlength="11"
                                    pattern="^09\d{9}$"
                                    required
                                >
                                <small id="contact_warning" class="text-danger" style="display:none;">
                                    ⚠️ Number must start with 09 and be 11 digits (e.g., 09123456789)
                                </small>
                            </div>

                            <script>
                            const contactInput = document.getElementById("contact_no1");
                            const warning = document.getElementById("contact_warning");

                            contactInput.addEventListener("input", () => {
                                // Keep only digits
                                contactInput.value = contactInput.value.replace(/\D/g, '');

                                // Show a warning if it doesn’t start with 09
                                if (contactInput.value && !contactInput.value.startsWith("09")) {
                                    warning.style.display = "inline";
                                } else {
                                    warning.style.display = "none";
                                }

                                // Limit to 11 digits
                                if (contactInput.value.length > 11) {
                                    contactInput.value = contactInput.value.slice(0, 11);
                                }
                            });
                            </script>

<!-- Head Contact Mobile No. 2 -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <input 
                                    type="tel" 
                                    name="contact_no2" 
                                    id="contact_no2"
                                    class="form-control" 
                                    placeholder="Enter Mobile Contact No. 2 (e.g. 09297614313)"
                                    maxlength="11"
                                    pattern="^09\d{9}$"
                                    required
                                >
                                <small id="contact2_warning" class="text-danger" style="display:none;">
                                    ⚠️ Number must start with 09 and be 11 digits (e.g., 09123456789)
                                </small>
                            </div>

                            <script>
                            const contactInput2 = document.getElementById("contact_no2");
                            const warning2 = document.getElementById("contact2_warning");

                            contactInput2.addEventListener("input", () => {
                                // Remove non-digits
                                contactInput2.value = contactInput2.value.replace(/\D/g, '');

                                // Show warning if invalid start
                                if (contactInput2.value && !contactInput2.value.startsWith("09")) {
                                    warning2.style.display = "inline";
                                } else {
                                    warning2.style.display = "none";
                                }

                                // Limit to 11 digits
                                if (contactInput2.value.length > 11) {
                                    contactInput2.value = contactInput2.value.slice(0, 11);
                                }
                            });
                            </script>

<!-- Enrollment -------------------------------------------------------------------------------------------------------------->
                             <div class="mb-3">
                                <label for="school_or_office" 
                                    class="form-label fw-bold" 
                                    style="font-size: 1.2rem; color: #000;">
                                    Additional Information
                                </label>
                                <input 
                                    type="number" 
                                    name="enrollment" 
                                    class="form-control" 
                                    placeholder="Enter Enrollment"
                                    min="0" 
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    required>
                            </div>

<!-- Classroom Number -------------------------------------------------------------------------------------------------------------->
                             <div class="mb-3">
                                <input 
                                    type="number" 
                                    name="num_classrooms" 
                                    class="form-control" 
                                    placeholder="Enter Classroom Number"
                                    min="0" 
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    required>
                            </div>

<!-- Teacher Number -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <input 
                                    type="number" 
                                    name="num_teachers" 
                                    class="form-control" 
                                    placeholder="Enter Teacher Number"
                                    min="0" 
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    required>
                            </div> 
                            
<!-- Type of Transaction -------------------------------------------------------------------------------------------------------------->

                            <div class="mb-3">
                                <label for="school_or_office" 
                                    class="form-label fw-bold" 
                                    style="font-size: 1.2rem; color: #000;">
                                    Type of Transaction
                                </label>
                                <select name="transactions" id="transactions" class="form-control" required>
                                    <option value="" disabled selected hidden>Select a Type of Transaction</option>
                                    <?php
                                    try {
                                        // Separate DB and table names correctly
                                        $db_name = str_replace('`', '', $DB_ICT); // e.g., depedcn_ict_db
                                        $table_name = "workstation_profiles";
                                        $column = "transactions";

                                        // Get ENUM values dynamically from INFORMATION_SCHEMA
                                        $query = $pdo->prepare("
                                            SELECT COLUMN_TYPE 
                                            FROM INFORMATION_SCHEMA.COLUMNS 
                                            WHERE TABLE_SCHEMA = :db_name 
                                            AND TABLE_NAME = :table_name 
                                            AND COLUMN_NAME = :column
                                        ");
                                        $query->execute([
                                            'db_name' => $db_name,
                                            'table_name' => $table_name,
                                            'column' => $column
                                        ]);
                                        $result = $query->fetch(PDO::FETCH_ASSOC);

                                        if ($result) {
                                            // Extract enum values from COLUMN_TYPE string
                                            preg_match("/^enum\('(.*)'\)$/", $result['COLUMN_TYPE'], $matches);
                                            $enumValues = explode("','", $matches[1]);

                                            // Generate dropdown options
                                            foreach ($enumValues as $value) {
                                                echo '<option value="' . htmlspecialchars($value) . '">' . htmlspecialchars($value) . '</option>';
                                            }
                                        } else {
                                            echo '<option disabled>Error: ENUM column not found.</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>


<!-- Support Network Admin -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <label for="support_network" 
                                    class="form-label fw-bold" 
                                    style="font-size: 1.2rem; color: #000;">
                                    Support Survey
                                </label>
                                <div class="form-check mt-2">
                                    <input 
                                        type="checkbox" 
                                        class="form-check-input" 
                                        id="support_network" 
                                        name="support_network" 
                                        value="1">
                                    <label class="form-check-label" for="support_network">
                                        Support Has Network Administrator?
                                    </label>
                                </div>
                            </div>

<!-- Support Bandwidth -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3 form-check">
                                <input 
                                    type="checkbox" 
                                    class="form-check-input" 
                                    id="support_bandwidth" 
                                    name="support_bandwidth" 
                                    value="1">
                                <label class="form-check-label" for="support_bandwidth">
                                    Support Has Sufficient Bandwidth for Internet Needs?
                                </label>
                            </div>

<!-- Save Profile Button -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <button type="submit" name="save_profile" class="btn btn-success">Save Profile</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php if ($isIframe) echo '</div>'; ?>

<?php 
if (isset($isIframe) && $isIframe) {
    require 'includes/footer_clean.php';
} else {
    require 'includes/footer.php';
}
?>