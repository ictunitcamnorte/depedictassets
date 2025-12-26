<?php
session_start();
require 'db.php';
?>
<!doctype html>
<html lang="en">
  <head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <title>Add Internet Connection</title>
</head>
<body>
  
    <div class="container mt-5">

        <?php include('message.php'); ?>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h2>Add Internet Connection
                            <a href="i_connection_main.php" class="btn btn-danger float-end">Back</a>
                        </h2>
                    </div>
                    <div class="card-body">
                        <form action="code.php" method="POST">

<!-- School/Office -------------------------------------------------------------------------------------------------------------->
                             <div class="mb-3">   
                                <label for="school_or_office">School/Office</label>
                                <br>
                                <select name="school_or_office" id="school_or_office" class="form-select">
                                    <option value="School">School</option>
                                    <option value="Office">Office</option>
                                </select>
                            </div>

<!-- Select School -------------------------------------------------------------------------------------------------------------->                          
                             <div class="mb-3" id="school_div">   
                                 <select name="school" id="school" class="form-select">
                                    <option value="">-- Select a School --</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT school_id, name FROM $DB_CORE.schools ORDER BY name ASC");
                                        foreach ($stmt as $row) {
                                            echo '<option value="' . htmlspecialchars($row['school_id']) . '">'
                                            . htmlspecialchars($row['name'])
                                            . '</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error loading schools</option>';
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Select Office -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3" id="office_div" style="display: none;"> 
                                 <select name="office" id="office" class="form-select">
                                    <option value="">-- Select an Office --</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT office_id, name FROM $DB_CORE.offices ORDER BY name ASC");
                                        foreach ($stmt as $row) {
                                            echo '<option value="' . htmlspecialchars($row['office_id']) . '">'
                                            . htmlspecialchars($row['name'])
                                            . '</option>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<option disabled>Error loading offices</option>';
                                    }
                                    ?>
                                </select>
                            </div>

<!-- Hide/Show School/Office Drop-downs -------------------------------------------------------------------------------------------------------------->
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    const schoolOfficeSelect = document.getElementById("school_or_office");
                                    const schoolDiv = document.getElementById("school_div");
                                    const officeDiv = document.getElementById("office_div");

                                    function toggleDropdown() {
                                        if (schoolOfficeSelect.value === "School") {
                                            schoolDiv.style.display = "block";
                                            officeDiv.style.display = "none";
                                            document.getElementById("school").setAttribute("required", "required");
                                            document.getElementById("office").removeAttribute("required");
                                        } else {
                                            schoolDiv.style.display = "none";
                                            officeDiv.style.display = "block";
                                            document.getElementById("office").setAttribute("required", "required");
                                            document.getElementById("school").removeAttribute("required");
                                        }
                                    }

                                    toggleDropdown();
                                    schoolOfficeSelect.addEventListener("change", toggleDropdown);
                                });
                            </script>

<!-- Are there any internet service provider(s) available in the area? -->
                            <div class="mb-3">
                                <label for="is_isp_available">Are there any internet service provider(s) available in the area?</label>
                                <select name="is_isp_available" id="is_isp_available" class="form-select" required>
                                    <option value="">-- Select an option --</option>
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>

<!-- Available ISP checkboxes (hidden by default) -->
                            <!-- Available ISP checkboxes (hidden by default) -->
                            <div class="mb-3" id="isp_div" style="display: none;">
                                <label>What internet service provider(s) are available in the area?</label>

                                <!--checkbox for Globe--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_isp[]" value="Globe" id="isp_globe">
                                    <label class="form-check-label" for="isp_globe">Globe</label>
                                </div>

                                <!--checkbox for Smart--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_isp[]" value="Smart" id="isp_smart">
                                    <label class="form-check-label" for="isp_smart">Smart</label>
                                </div>

                                <!--checkbox for PLDT--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_isp[]" value="PLDT" id="isp_pldt">
                                    <label class="form-check-label" for="isp_pldt">PLDT</label>
                                </div>

                                <!--checkbox for Skycable--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_isp[]" value="Skycable" id="isp_skycable">
                                    <label class="form-check-label" for="isp_skycable">Skycable</label>
                                </div>

                                <!--checkbox for Converge--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_isp[]" value="Converge" id="isp_converge">
                                    <label class="form-check-label" for="isp_converge">Converge</label>
                                </div>

                                <!--checkbox for Starlink--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_isp[]" value="Starlink" id="isp_starlink">
                                    <label class="form-check-label" for="isp_starlink">Starlink</label>
                                </div>

                                <!--checkbox for Eastern Communications--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_isp[]" value="Eastern Communications" id="isp_eastern_communications">
                                    <label class="form-check-label" for="isp_eastern_communications">Eastern Communications</label>
                                </div>

                                <!--checkbox for Dito Telecommunity--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_isp[]" value="Dito Telecommunity" id="isp_dito_telecommunity">
                                    <label class="form-check-label" for="isp_dito_telecommunity">Dito Telecommunity</label>
                                </div>

                                <!--checkbox for Other (specify)--->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="isp_other_available" name="available_isp[]" value="Other">
                                    <label class="form-check-label" for="isp_other_available">Other (specify)</label>
                                </div>

                                <input type="text" class="form-control mt-2" id="available_isp_other_text" name="available_isp_other_text" placeholder="Specify other ISP" style="display: none;">
                            </div>

                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const ispSelect = document.getElementById("is_isp_available");
                                const ispDiv = document.getElementById("isp_div");
                                const otherCheckbox = document.getElementById("isp_other_available");
                                const otherText = document.getElementById("available_isp_other_text");

                                function toggleISPCheckboxes() {
                                    if (ispSelect.value === "Yes") {
                                        ispDiv.style.display = "block";
                                        // Make at least one ISP checkbox required if needed
                                    } else {
                                        ispDiv.style.display = "none";
                                        // Uncheck all checkboxes and hide "Other" input
                                        ispDiv.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
                                        otherText.style.display = "none";
                                        otherText.value = '';
                                    }
                                }

                                function toggleOtherText() {
                                if (otherCheckbox.checked) {
                                    otherText.style.display = "block";
                                    otherText.setAttribute("required", "required");
                                } else {
                                    otherText.style.display = "none";
                                    otherText.removeAttribute("required");
                                    otherText.value = '';
                                    }
                                }

                            toggleISPCheckboxes();
                            ispSelect.addEventListener("change", toggleISPCheckboxes);
                            otherCheckbox.addEventListener("change", toggleOtherText);
                            });
                            </script>
<!-- Mobile Network Signals (hidden by default until ISP is available) -->
                            <div class="mb-3" id="signal_div" style="display: none;">
                                <label>What types of mobile network signals are available in the area?</label>
                                
                                <!-- 2G -->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="signal_type[]" value="2G" id="signal_2g">
                                    <label class="form-check-label" for="signal_2g">2G</label>
                                </div>  
                                <!-- 3G -->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="signal_type[]" value="3G" id="signal_3g">
                                    <label class="form-check-label" for="signal_3g">3G</label>
                                </div>
                                <!-- 4G/LTE -->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="signal_type[]" value="4G/LTE" id="signal_4g">
                                    <label class="form-check-label" for="signal_4g">4G/LTE</label>
                                </div>
                                <!-- LTE-Advanced -->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="signal_type[]" value="LTE-Advanced" id="signal_lte_adv">
                                    <label class="form-check-label" for="signal_lte_adv">LTE-Advanced</label>
                                </div>
                                <!-- 5G -->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="signal_type[]" value="5G" id="signal_5g">
                                    <label class="form-check-label" for="signal_5g">5G</label>
                                </div>

                                <!-- No Signal -->
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="signal_type[]" value="No Signal" id="signal_none">
                                    <label class="form-check-label" for="signal_none">No Signal</label>
                                </div>
                            </div>

<!-- Do you subscribe to any internet service provider(s)? -->
                            <div class="mb-3" id="subscription_div" style="display: none;">
                                <label for="have_isp_subscription">Do you subscribe to any internet service provider(s)?</label>
                                <select name="have_isp_subscription" id="have_isp_subscription" class="form-select">
                                    <option value="">-- Select an option --</option>
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>
                            
                            
                        
                            <!-- Specify your subscribed ISP(s) -->
                            <div class="mb-3" id="subscribed_isp_div" style="display: none;">
                                <label>Please specify your subscribed internet service provider(s):</label>

                               <?php
                                try {
                                    $stmt = $pdo->query("SELECT isp_id, isp_name FROM $DB_ICT.isp_list WHERE isp_name NOT IN ('Other', 'Others') ORDER BY isp_name ASC");
                                    foreach ($stmt as $row) {

                                        $ispId = htmlspecialchars($row['isp_id']);
                                        $ispName = htmlspecialchars($row['isp_name']);

                                        echo <<<HTML
                                        <div class="form-check mb-2">
                                            <input class="form-check-input subscribed-isp-checkbox" type="checkbox" 
                                                name="subscribed_isp[]" value="$ispId" id="subscribed_isp_$ispId">
                                            <label class="form-check-label fw-bold" for="subscribed_isp_$ispId">$ispName</label>

                                            <div class="row mt-2 isp-extra-inputs" id="extra_inputs_$ispId" style="display:none; margin-left:20px;">

                                                <div class="col-md-3">
                                                    <label class="form-label">Speed (Mbps)</label>
                                                    <input type="number" class="form-control" name="speed_mbps[$ispId]" min="0" step="1" placeholder="Enter speed">
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Bandwidth Capacity (GB)</label>
                                                    <input type="number" class="form-control" name="bandwidth_cap_gb[$ispId]" min="0" step="1" placeholder="Enter bandwidth capacity">
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Purpose of Subscription</label>
                                                    <select class="form-select" name="usage_type[$ispId]">
                                                        <option value="">-- Select purpose --</option>
                                                        <option value="Administrative">Administrative</option>
                                                        <option value="Instructional">Instructional</option>
                                                        <option value="Both">Both</option>
                                                    </select>
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Connection Type</label>
                                                    <select class="form-select" name="connection_type[$ispId]">
                                                        <option value="">-- Select connection --</option>
                                                        <option value="Fiber">Fiber</option>
                                                        <option value="DSL">DSL</option>
                                                        <option value="Mobile Data">Mobile Data</option>
                                                        <option value="Satellite">Satellite</option>
                                                        <option value="Wireless">Wireless</option>
                                                    </select>
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Monthly Cost (₱)</label>
                                                    <input type="number" class="form-control" name="monthly_cost[$ispId]" 
                                                        min="0" step="0.1" placeholder="Enter monthly cost">
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Projected Expenditure (₱)</label>
                                                    <input type="number" class="form-control" 
                                                        name="total_expenditure_ia[$ispId]" 
                                                        min="0" step="0.1" placeholder="Enter Projected Expenditure">
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Coverage Area</label>
                                                    <input class="form-control coverage-area-input" 
                                                        list="coverage_area_list_$ispId" 
                                                        name="coverage_area[$ispId]" 
                                                        placeholder="Select/Specify Coverage Area">
                                                    <datalist id="coverage_area_list_$ispId">
                                                        <option value="Building/Office-wide">
                                                        <option value="School-wide">
                                                        <option value="Faculty area">
                                                        <option value="Principal office">
                                                        <option value="Elementary School">
                                                        <option value="Junior Highschool (JHS area)">
                                                        <option value="Senior High School (SHS area)">
                                                        <option value="ICT room/Laboratory">
                                                        <option value="Library">
                                                    </datalist>
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Total number of rooms utilizing the ISP</label>
                                                    <input type="number" class="form-control" name="usage_number[$ispId]" min="0" step="1" placeholder="Total number of room">
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Total number of Access Point</label>
                                                    <input type="number" class="form-control" name="total_access_point[$ispId]" min="0" step="1" placeholder="Total number of room">
                                                </div>

                                            </div>
                                            
                                        </div>
                            


                                        HTML;
                                    }
                                } catch (PDOException $e) {
                                    echo "Error: " . $e->getMessage();
                                }
                                ?>

                                <!-- “Other” option -->
                                <div class="form-check mt-2">
                                    <input class="form-check-input subscribed-isp-checkbox" type="checkbox" id="isp_other_checkbox_subscribed" name="subscribed_isp[]" value="Other">
                                    <label class="form-check-label fw-bold" for="isp_other_checkbox_subscribed">Other (specify)</label>
                                </div>

                                <input type="text" class="form-control mt-2" id="isp_other_text_subscribed" name="subscribed_isp_other_text" placeholder="Specify other ISP" style="display:none;">

                                <!-- [NEW] Speed/Bandwidth fields for "Other" ISP -->
                                <div class="row mt-2 isp-extra-inputs" id="extra_inputs_other" style="display:none; margin-left:20px;">
                                    <div class="col-md-3">
                                        <label class="form-label">Speed (Mbps)</label>
                                        <input type="number" class="form-control" name="speed_mbps[Other]" min="0" step="0.1 " placeholder="Enter speed">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Bandwidth Capacity (GB)</label>
                                        <input type="number" class="form-control" name="bandwidth_cap_gb[Other]" min="0" step="0.1" placeholder="Enter bandwidth capacity">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Purpose of Subscription</label>
                                        <select class="form-select" name="usage_type[Other]">
                                            <option value="">-- Select purpose --</option>
                                            <option value="Administrative">Administrative</option>
                                            <option value="Instructional">Instructional</option>
                                            <option value="Both">Both</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Connection Type</label>
                                        <select class="form-select" name="connection_type[Other]">
                                            <option value="">-- Select connection --</option>
                                            <option value="Fiber">Fiber</option>
                                            <option value="DSL">DSL</option>
                                            <option value="Mobile Data">Mobile Data</option>
                                            <option value="Satellite">Satellite</option>
                                            <option value="Wireless">Wireless</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3 mt-2">
                                        <label class="form-label">Monthly Cost (₱)</label>
                                        <input type="number" class="form-control" name="monthly_cost[Other]" min="0" step="0.1" placeholder="Enter monthly cost">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Projected Expenditure (₱)</label>
                                        <input type="number" class="form-control" 
                                            name="total_expenditure_ia[Other]" 
                                            min="0" step="0.1">
                                    </div>

                                    <div class="row mt-2 isp-extra-inputs" id="extra_inputs_other" style="display:none; margin-left:20px;"></div>

                                </div>
                            </div>

                            <!-- Recipient of DICT Free Wi-Fi -->
                            <div class="mb-3" id="dict_recipient_div" style="display:none;">
                                <label class="form-label">Recipient of the DICT Free Wi-Fi Program?</label>
                                <select class="form-select" name="is_dict_recipient" id="is_dict_recipient">
                                    <option value="">-- Select --</option>
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>

                            <!-- Rate DICT Free Wi-Fi (if Yes) -->
                            <div class="mb-3" id="dict_rating_div" style="display:none;">
                                <label class="form-label">Rate DICT Free Wi-Fi</label>
                                <select class="form-select" name="dict_rating">
                                    <option value="">-- Select Rating --</option>
                                    <option value="5">Excellent</option>
                                    <option value="4">Good</option>
                                    <option value="3">Fair</option>
                                    <option value="2">Poor</option>
                                    <option value="1">Very Poor</option>
                                </select>
                            </div>

                            <!-- Reason for No Subscription (if No) -->
                            <div class="mb-3" id="no_subscription_div" style="display:none;">
                                <label class="form-label">If no subscription: What prevents you from subscribing?</label>
                                <textarea name="no_subscription" class="form-control" rows="2"></textarea>
                            </div>
                            
                            <!-- Does the area have an electricity source? -->
                            <div class="mb-3">
                                <label class="form-label">Does the area have a source of electricity?</label>
                                <select class="form-select" name="have_electricity_source" id="have_electricity_source">
                                    <option value="">-- Select --</option>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>

                            <!-- Specify electricity source as a combo box -->
                            <div class="mb-3" id="electricity_source_div" style="display:none;">
                                <label class="form-label">Please specify the source of electricity</label>

                                <input 
                                    list="electricity_source_list" 
                                    class="form-control" 
                                    name="specify_electricity_source" 
                                    id="specify_electricity_source_input" 
                                    placeholder="Select or type electricity source"
                                >

                                <datalist id="electricity_source_list">
                                    <option value="Grid">
                                    <option value="Generator">
                                    <option value="Solar">
                                    <option value="None">
                                </datalist>
                            </div>

                            <!-- Remarks -->
                            <div class="mb-3">
                                <label class="form-label" for="remarks">Remarks / Additional Notes</label>
                                <textarea class="form-control" name="remarks" id="remarks" rows="3" placeholder="Enter any remarks or additional information"></textarea>
                            </div>

<!-----------------------------------==================================----------------------->
<!---------------------------------- Script for Have Electricity Source----------------------->
<!-----------------------------------==================================----------------------->

                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                    const haveElectricity = document.getElementById("have_electricity_source");
                                    const electricityDiv = document.getElementById("electricity_source_div");
                                    const electricityInput = document.getElementById("specify_electricity_source_input");
                                function toggleElectricityDiv() {
                                    if (haveElectricity.value === "1") {
                                        electricityDiv.style.display = "block";
                                    } else {
                                        electricityDiv.style.display = "none";
                                        electricityInput.value = "";
                                    }
                                }


                                haveElectricity.addEventListener("change", toggleElectricityDiv);

                                // Initial check
                                toggleElectricityDiv();
                            });
                            </script>
<!-----------------------------------=========================----------------------->
<!---------------------------------- Script for DICT recipient----------------------->
<!-----------------------------------=========================----------------------->
                            <script>
                            document.addEventListener('DOMContentLoaded', function() {
                                const subscriptionSelect = document.getElementById('have_isp_subscription');

                                const dictDiv = document.getElementById('dict_recipient_div');
                                const dictSelect = document.getElementById('is_dict_recipient');
                                const dictRatingDiv = document.getElementById('dict_rating_div');
                                const noSubscriptionDiv = document.getElementById('no_subscription_div');

                                function toggleSubscriptionFollowUps() {
                                    if (subscriptionSelect.value === "Yes") {
                                        dictDiv.style.display = "block";
                                    } else if (subscriptionSelect.value === "No") {
                                        dictDiv.style.display = "block";
                                    } else {
                                        dictDiv.style.display = "none";
                                        dictRatingDiv.style.display = "none";
                                        noSubscriptionDiv.style.display = "none";
                                    }
                                }

                                function toggleDictFields() {
                                    if (dictSelect.value === "Yes") {
                                        dictRatingDiv.style.display = "block";
                                        noSubscriptionDiv.style.display = "none";
                                    } else if (dictSelect.value === "No") {
                                        dictRatingDiv.style.display = "none";
                                        noSubscriptionDiv.style.display = "block";
                                    } else {
                                        dictRatingDiv.style.display = "none";
                                        noSubscriptionDiv.style.display = "none";
                                    }
                                }

                                subscriptionSelect.addEventListener('change', toggleSubscriptionFollowUps);
                                dictSelect.addEventListener('change', toggleDictFields);
                            });
                            </script>

<!----------------------- ============================================================ ----------------------->
<!----------------------- [NEW SCRIPT] Toggle ISP speed & bandwidth inputs dynamically ----------------------->
<!----------------------- ============================================================ ----------------------->

                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const checkboxes = document.querySelectorAll('.subscribed-isp-checkbox');

                                checkboxes.forEach(cb => {
                                    cb.addEventListener('change', function() {
                                        const ispId = this.value;
                                        const extraInputs = document.getElementById('extra_inputs_' + ispId);

                                        if (this.checked) {
                                            if (extraInputs) extraInputs.style.display = 'flex';
                                        } else {
                                            if (extraInputs) {
                                                extraInputs.style.display = 'none';
                                                extraInputs.querySelectorAll('input').forEach(inp => inp.value = '');
                                            }
                                        }

                                        // Handle the "Other" ISP
                                        if (this.id === 'isp_other_checkbox_subscribed') {
                                            const otherText = document.getElementById('isp_other_text_subscribed');
                                            const otherExtra = document.getElementById('extra_inputs_other');

                                            if (this.checked) {
                                                otherText.style.display = 'block';
                                                otherExtra.style.display = 'flex';
                                                otherText.required = true;
                                            } else {
                                                otherText.style.display = 'none';
                                                otherExtra.style.display = 'none';
                                                otherText.required = false;
                                                otherText.value = '';
                                                otherExtra.querySelectorAll('input').forEach(inp => inp.value = '');
                                            }
                                        }
                                    });
                                });
                            });
                            </script>

<!---------------------- Save Button -------------------------------------------------------------------------------------------------------------->
                            <div class="mb-3">
                                <button type="submit" name="save_isp" class="btn btn-primary">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!------------- ========================================------------------------->
<!------------- ====== New JS Block for ISP Logic ====== ------------------------>
<!------------- ======================================== ------------------------>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        // --- Main elements ---
        const ispSelect = document.getElementById("is_isp_available");
        const ispDiv = document.getElementById("isp_div");
        const signalDiv = document.getElementById("signal_div");
        const subscriptionDiv = document.getElementById("subscription_div");
        const haveIspSelect = document.getElementById("have_isp_subscription");
        const subscribedIspDiv = document.getElementById("subscribed_isp_div");
        const dictDiv = document.getElementById('dict_recipient_div');
        const dictSelect = document.getElementById('is_dict_recipient');
        const dictRatingDiv = document.getElementById('dict_rating_div');
        const noSubscriptionDiv = document.getElementById('no_subscription_div');

        // Map of "Other" checkboxes to text inputs
        const otherFields = [
            { checkbox: document.getElementById("isp_other_available"), text: document.getElementById("available_isp_other_text") },
            { checkbox: document.getElementById("isp_other_checkbox_subscribed"), text: document.getElementById("isp_other_text_subscribed") }
        ];

        // --- Functions ---

        // Show/hide ISP sections based on "Are there any ISPs?" selection
        function toggleISPSection() {
            const isYes = ispSelect && ispSelect.value === "Yes";

            // Show/hide main ISP, signals, subscription
            [ispDiv, signalDiv, subscriptionDiv].forEach(div => {
                if (div) div.style.display = isYes ? "block" : "none";
            });

            if (!isYes) {
                // Hide and reset subscribed ISPs
                if (subscribedIspDiv) {
                    subscribedIspDiv.style.display = "none";
                    subscribedIspDiv.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
                }

                // Hide all "Other" inputs
                otherFields.forEach(f => {
                    if (f.text) { f.text.style.display = "none"; f.text.value = ''; f.text.required = false; }
                });

                // Reset subscription dropdown
                if (haveIspSelect) haveIspSelect.value = '';

                // Hide DICT recipient and dependent fields
                [dictDiv, dictRatingDiv, noSubscriptionDiv].forEach(div => { if (div) div.style.display = "none"; });
            }
        }

        // Show/hide subscribed ISP section based on "Do you subscribe?" selection
        function toggleSubscribedISPs() {
            const isYes = haveIspSelect && haveIspSelect.value === "Yes";
            if (subscribedIspDiv) subscribedIspDiv.style.display = isYes ? "block" : "none";

            if (!isYes && subscribedIspDiv) {
                subscribedIspDiv.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);

                // Hide subscribed "Other"
                const subscribedOther = otherFields[1];
                if (subscribedOther.text) {
                    subscribedOther.text.style.display = "none";
                    subscribedOther.text.value = '';
                    subscribedOther.text.required = false;
                }
            }
        }

        // Show/hide "Other" text inputs
        function toggleOtherInput(checkbox, textInput) {
            if (!checkbox || !textInput) return;
            textInput.style.display = checkbox.checked ? "block" : "none";
            textInput.required = checkbox.checked;
            if (!checkbox.checked) textInput.value = '';
        }

        // Show/hide DICT dependent fields
        function toggleDictFields() {
            if (!dictSelect) return;
            if (dictSelect.value === "Yes") {
                dictRatingDiv.style.display = "block";
                noSubscriptionDiv.style.display = "none";
            } else if (dictSelect.value === "No") {
                dictRatingDiv.style.display = "none";
                noSubscriptionDiv.style.display = "block";
            } else {
                dictRatingDiv.style.display = "none";
                noSubscriptionDiv.style.display = "none";
            }
        }

        // --- Initial call ---
        toggleISPSection();
        toggleSubscribedISPs();
        toggleDictFields();
        otherFields.forEach(f => toggleOtherInput(f.checkbox, f.text));

        // --- Event listeners ---
        if (ispSelect) ispSelect.addEventListener("change", toggleISPSection);
        if (haveIspSelect) haveIspSelect.addEventListener("change", toggleSubscribedISPs);
        if (dictSelect) dictSelect.addEventListener("change", toggleDictFields);
        otherFields.forEach(f => {
            if (f.checkbox) f.checkbox.addEventListener("change", () => toggleOtherInput(f.checkbox, f.text));
        });
    });
    </script>

<!-- Bootstrap bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>