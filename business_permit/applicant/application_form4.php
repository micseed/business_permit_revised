<?php
// application_form4.php
session_start();

// --- INCLUDE NECESSARY CLASSES ---
// CRITICAL: Database.php and Application.php must be accessible for submission

require_once "../classes/application.php";
require_once "../classes/user.php"; // REVISED: Changed from applicant.php to user.php

// -----------------------------------

// Variables for header display
$current_username = htmlspecialchars($_SESSION['username'] ?? 'User');

// CRITICAL: Get the Applicant ID (which is the user_id). 
// REVISED: Using $_SESSION['user_id'] based on login.php's session setting.
$applicant_id = $_SESSION['user_id'] ?? 1; 

// --- FINAL SUBMISSION HANDLER ---
// This runs when the confirmation modal is confirmed and posts back to this page 
// (indicated by the presence of the hidden input 'submit_application').
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_application'])) {
    
    // 1. Basic check: Ensure a user ID exists
    if (!$applicant_id || $applicant_id === 0) {
        $_SESSION['submission_status'] = 'failure';
        $_SESSION['submission_error'] = 'User session error (Applicant ID is missing). Please log in again.';
        header("Location: application_form4.php");
        exit;
    }

    // 2. Retrieve all stored session data for submission
    $part1_data = $_SESSION['part1_data'] ?? [];
    $part2_data = $_SESSION['part2_data'] ?? [];
    $part3_data = $_SESSION['part3_data'] ?? []; 
    
    // 3. Execute Database Submission within a transaction
    $application = new Application();
    
    // NOTE: The submitApplication method in application.php uses applicant_id internally, 
    // which is mapped to applicant_user_id in the applications table.
    $success = $application->submitApplication($applicant_id, $part1_data, $part2_data, $part3_data);

    if ($success) {
        // Submission successful: Clean up application data from the session
        unset($_SESSION['part1_data']);
        unset($_SESSION['part2_data']);
        unset($_SESSION['part3_data']);
        
        // Redirect to the dashboard with a success indicator
        header("Location: userdashboard.php?status=success");
        exit;
    } else {
        // Submission failed: Error message is already set in $_SESSION['submission_error'] by Application.php
        $_SESSION['submission_status'] = 'failure';
        // Redirect back to the summary page to display the error message
        header("Location: application_form4.php");
        exit;
    }
}
// --- END SUBMISSION HANDLER ---


// --- Check and display submission status (Existing Logic) ---
$submission_status = $_SESSION['submission_status'] ?? null;
$submission_error = $_SESSION['submission_error'] ?? null;
// Unset them immediately so they are cleared after the current page load
unset($_SESSION['submission_status']);
unset($_SESSION['submission_error']); 
// --- END status check ---

// Retrieve all stored session data for display on the summary page
$part1_data = $_SESSION['part1_data'] ?? [];
$part2_data = $_SESSION['part2_data'] ?? [];
$part3_data = $_SESSION['part3_data'] ?? []; // Part 3 data includes the JSON strings

// --- DECODE PART 3 DATA ---

// 1. Business Activities (LOB)
$business_activities = [];
if (isset($part3_data['business_activities_data'])) {
    $business_activities = json_decode($part3_data['business_activities_data'], true);
    if (!is_array($business_activities)) {
        $business_activities = []; 
    }
}

// 2. Uploaded Documents
$uploaded_documents = [];
if (isset($part3_data['document_data'])) {
    // This array holds the metadata for files the user "uploaded" in Part 3
    $uploaded_documents = json_decode($part3_data['document_data'], true);
    if (!is_array($uploaded_documents)) {
        $uploaded_documents = []; 
    }
}

// Master list of required documents for comparison
$required_documents_map = [
    'DTI_SEC_CDA_Registration' => 'DTI/SEC/CDA Registration',
    'Barangay_Clearance' => 'Barangay Clearance',
    'Community_Tax_Certificate' => 'Community Tax Certificate (CTC)'
];

// Combine the required list with the uploaded status for easy display
$document_summary = [];
$uploaded_map = array_column($uploaded_documents, null, 'document_type');

foreach ($required_documents_map as $key => $title) {
    if (isset($uploaded_map[$key])) {
        // Document was uploaded
        $document_summary[] = [
            'type' => $key,
            'title' => $title,
            'status' => 'Uploaded',
            'filename' => $uploaded_map[$key]['uploaded_filename'],
            'filepath' => $uploaded_map[$key]['uploaded_filepath'] // Simulated path
        ];
    } else {
        // Document is required but missing
        $document_summary[] = [
            'type' => $key,
            'title' => $title,
            'status' => 'Missing',
            'filename' => 'N/A',
            'filepath' => '#'
        ];
    }
}

// --- HELPER FUNCTIONS (UNCHANGED) ---
function format_owner_address($data) {
    $parts = [];
    if (!empty($data['house_bldg_no'])) $parts[] = htmlspecialchars($data['house_bldg_no']);
    if (!empty($data['unit_no'])) $parts[] = 'Unit ' . htmlspecialchars($data['unit_no']);
    if (!empty($data['building_name'])) $parts[] = htmlspecialchars($data['building_name']);
    if (!empty($data['street'])) $parts[] = htmlspecialchars($data['street']);
    if (!empty($data['subdivision'])) $parts[] = htmlspecialchars($data['subdivision']);
    
    $loc_parts = [];
    if (!empty($data['barangay'])) $loc_parts[] = htmlspecialchars($data['barangay']);
    if (!empty($data['city_municipality'])) $loc_parts[] = htmlspecialchars($data['city_municipality']);
    if (!empty($data['province'])) $loc_parts[] = htmlspecialchars($data['province']);
    
    return (count($parts) > 0 ? implode(', ', $parts) . ', ' : '') . implode(', ', $loc_parts);
}

function format_biz_address($data) {
    $parts = [];
    if (!empty($data['house_bldg_no_biz'])) $parts[] = htmlspecialchars($data['house_bldg_no_biz']);
    if (!empty($data['unit_no_biz'])) $parts[] = 'Unit ' . htmlspecialchars($data['unit_no_biz']);
    if (!empty($data['building_name_biz'])) $parts[] = htmlspecialchars($data['building_name_biz']);
    if (!empty($data['street_biz'])) $parts[] = htmlspecialchars($data['street_biz']);
    if (!empty($data['subdivision_biz'])) $parts[] = htmlspecialchars($data['subdivision_biz']);

    $loc_parts = [];
    if (!empty($data['barangay_biz'])) $loc_parts[] = htmlspecialchars($data['barangay_biz']);
    $loc_parts[] = 'Zamboanga City';
    $loc_parts[] = 'Zamboanga del Sur'; 

    return (count($parts) > 0 ? implode(', ', $parts) . ', ' : '') . implode(', ', $loc_parts);
}

function format_lessor_address($data) {
    if (isset($data['is_rented']) && $data['is_rented'] === 'yes') {
        $parts = [];
        if (!empty($data['lessor_house_bldg_no'])) $parts[] = htmlspecialchars($data['lessor_house_bldg_no']);
        if (!empty($data['lessor_street'])) $parts[] = htmlspecialchars($data['lessor_street']);
        if (!empty($data['lessor_subdivision'])) $parts[] = htmlspecialchars($data['lessor_subdivision']);

        $loc_parts = [];
        if (!empty($data['lessor_barangay'])) $loc_parts[] = htmlspecialchars($data['lessor_barangay']);
        if (!empty($data['lessor_city'])) $loc_parts[] = htmlspecialchars($data['lessor_city']);
        if (!empty($data['lessor_province'])) $loc_parts[] = htmlspecialchars($data['lessor_province']);
        if (!empty($data['lessor_region'])) $loc_parts[] = htmlspecialchars($data['lessor_region']);

        return (count($parts) > 0 ? implode(', ', $parts) . ', ' : '') . implode(', ', $loc_parts);
    }
    return 'N/A';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Part 4: Summary and Submission - Zamboanga City BPAS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f7f7f7;
        }
        /* New class to prevent body scrolling */
        .no-scroll {
            overflow: hidden;
        }
        .app-container {
            padding-top: 80px; 
        }
        .main-form-area {
            background-color: #ffffff;
            /* SOFTER CORNERS */
            border-radius: 1rem; 
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .required-star {
            color: #ef4444; /* red-500 */
        }
        .yellow-header-bg {
            background-color: #f59e0b; 
            color: #ffffff;
            font-weight: 700; 
            margin-bottom: 0;
            border-radius: 0; 
        }
        .yellow-header-bg h3 {
            margin-bottom: 0;
        }
        /* Summary Card Styling */
        .summary-card {
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .card-header {
            background-color: #f3f4f6;
            padding: 0.75rem 1rem;
            font-weight: 700;
            color: #1f2937;
            border-bottom: 1px solid #e5e7eb;
        }
        .card-content {
            padding: 1rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }
        .summary-item {
            display: flex;
            flex-direction: column;
            padding: 0.25rem 0;
        }
        .summary-label {
            font-size: 0.75rem; /* text-xs */
            font-weight: 600;
            color: #6b7280; /* gray-500 */
            text-transform: uppercase;
        }
        .summary-value {
            font-size: 0.875rem; /* text-sm */
            font-weight: 500;
            color: #1f2937; /* gray-900 */
            word-wrap: break-word;
        }
        /* Table Styling for Part 3 */
        .summary-table-header {
            padding: 12px 16px; 
            text-align: left;
            font-size: 0.75rem;
            font-weight: 600;
            color: #4b5563; 
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background-color: #e5e7eb; /* Light gray */
        }
        .summary-table-cell {
            padding: 8px 16px;
            font-size: 0.875rem;
            color: #374151; 
        }
        .text-right {
             text-align: right;
        }
        .status-uploaded {
            color: #10b981; /* green */
            font-weight: 600;
        }
        .status-missing {
            color: #ef4444; /* red */
            font-style: italic;
        }
        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: none; /* Hidden by default */
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .modal-content {
            background-color: white;
            border-radius: 0.75rem;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="antialiased">

    <!-- <nav class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                
                <div class="flex items-center w-full"> 
                    
                    <a href="userdashboard.php" class="flex-shrink-0 flex items-center mr-8">
                        <img class="h-12 w-auto" src="assets/bplo_logo.png" alt="Zamboanga City Seal">
                    </a>
                    
                    <div class="hidden sm:flex sm:justify-center sm:w-full sm:space-x-8"> 
                        <a href="userdashboard.php" class="border-b-2 border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 text-sm font-medium">Home</a>
                        <a href="my_applications.html" class="border-b-2 border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 text-sm font-medium">My Application</a>
                        <a href="application_form.php" class="border-b-2 border-yellow-500 text-gray-900 inline-flex items-center px-1 pt-1 text-sm font-medium">New Application</a>
                    </div>
                </div>
                <div class="hidden sm:ml-6 sm:flex sm:items-center space-x-4 ml-auto">
                    <a href="profile.html" class="flex items-center text-gray-700 hover:text-gray-900 text-sm font-medium">
                        <svg class="h-6 w-6 mr-1 text-gray-400" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                        <span class="sr-only">User menu for </span><?php echo $current_username; ?>
                    </a>
                    <a href="login.php" class="ml-3 inline-flex items-center justify-center 
                        px-3 py-2 
                        border border-transparent text-sm font-medium rounded-md 
                        text-red-700 bg-red-100 hover:bg-red-200 
                        focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 
                        transition ease-in-out duration-150">
                        
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3v-4a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        
                        <span class="sr-only">Log out</span>
                    </a>
                </div>
            </div>
        </div>
    </nav> -->
    
    <div class="app-container max-w-7xl mx-auto py-8">
        
        
        <div class="main-form-area rounded-b-xl p-0">
            
            <div class="yellow-header-bg p-3 px-8 rounded-t-xl">
                <h3 class="text-xl">
                    Part 4: Summary and Submission
                </h3>
            </div>

            <?php if ($submission_status === 'failure' && $submission_error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                    <p class="font-bold">Submission Failed!</p>
                    <p class="text-sm"><?php echo htmlspecialchars($submission_error); ?>. Please check your inputs and try again.</p>
                </div>
            <?php endif; ?>
            
            <div class="p-6 md:p-8">

                <div class="bg-blue-50 border-l-4 border-blue-500 text-blue-800 p-4 mb-6" role="alert">
                    <p class="font-bold">Please review all information below before final submission.</p>
                    <p class="text-sm">Click the 'Edit' link or the '&lt; Prev' button to go back and edit any section.</p>
                </div>
                
                <div class="summary-card">
                    <div class="card-header flex justify-between items-center">
                        Part 1: Application and Taxpayer's Information
                        <a href="application_form.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Edit</a>
                    </div>
                    <div class="card-content">
                        <div class="md:col-span-2">
                            <h4 class="text-sm font-bold text-gray-800 mb-2 border-b pb-1">Application Details</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="summary-item">
                                    <span class="summary-label">Type of Application</span>
                                    <span class="summary-value"><?php echo htmlspecialchars($part1_data['type_of_application'] ?? 'New'); ?></span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Mode of Payment</span>
                                    <span class="summary-value"><?php echo htmlspecialchars($part1_data['mode_of_payment'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Business ID No. (For Renewal)</span>
                                    <span class="summary-value"><?php echo htmlspecialchars($part1_data['business_id_no'] ?? 'N/A'); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <h4 class="text-sm font-bold text-gray-800 mb-2 border-b pb-1 mt-4">Owner Details</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                <div class="summary-item">
                                    <span class="summary-label">Name</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part1_data['first_name'] ?? '') . ' ' . htmlspecialchars($part1_data['middle_name'] ?? '') . ' ' . htmlspecialchars($part1_data['last_name'] ?? '') . ' ' . htmlspecialchars($part1_data['extension_name'] ?? ''); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Birthday / Sex</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part1_data['birthday'] ?? 'N/A') . ' / ' . htmlspecialchars(ucfirst($part1_data['sex'] ?? 'N/A')); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Contact No. / Email</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part1_data['mobile_no'] ?? 'N/A') . ' / ' . htmlspecialchars($part1_data['email_address'] ?? 'N/A'); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Owner's Address</span>
                                    <span class="summary-value"><?php echo format_owner_address($part1_data); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="card-header flex justify-between items-center">
                        Part 2: Business Information
                        <a href="application_form2.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Edit</a>
                    </div>
                    <div class="card-content">
                        <div class="md:col-span-2">
                            <h4 class="text-sm font-bold text-gray-800 mb-2 border-b pb-1">Business Details</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                <div class="summary-item">
                                    <span class="summary-label">Business Name / Trade Name</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part2_data['business_name'] ?? 'N/A') . ' / ' . htmlspecialchars($part2_data['trade_name'] ?? 'N/A'); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Type of Ownership</span>
                                    <span class="summary-value"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $part2_data['type_of_business'] ?? 'N/A'))); ?></span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Reg. No. / Date</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part2_data['reg_no'] ?? 'N/A') . ' / ' . htmlspecialchars($part2_data['date_of_registration'] ?? 'N/A'); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">TIN / CTC No.</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part2_data['tax_id_no'] ?? 'N/A') . ' / ' . htmlspecialchars($part2_data['ctc_no'] ?? 'N/A'); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Business Area / PIN</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part2_data['business_area'] ?? '0') . ' sq m / ' . htmlspecialchars($part2_data['property_index_no'] ?? 'N/A'); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Employees (Total / M / F)</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part2_data['no_employees'] ?? '0') . ' / ' . htmlspecialchars($part2_data['male_employees'] ?? '0') . ' / ' . htmlspecialchars($part2_data['female_employees'] ?? '0'); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Tel / Mobile / Email</span>
                                    <span class="summary-value">
                                        <?php echo htmlspecialchars($part2_data['biz_tel_no'] ?? 'N/A') . ' / ' . htmlspecialchars($part2_data['biz_mobile_no'] ?? 'N/A') . ' / . ' . htmlspecialchars($part2_data['biz_email_address'] ?? 'N/A'); ?>
                                    </span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Tax Incentive</span>
                                    <span class="summary-value">
                                        <?php 
                                            $incentive = htmlspecialchars(ucfirst($part2_data['tax_incentive'] ?? 'no'));
                                            if ($incentive === 'Yes' && !empty($part2_data['incentive_entity'])) {
                                                $incentive .= ' (' . htmlspecialchars($part2_data['incentive_entity']) . ')';
                                            }
                                            echo $incentive;
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <h4 class="text-sm font-bold text-gray-800 mb-2 border-b pb-1 mt-4">Business Location</h4>
                            <div class="summary-item">
                                <span class="summary-label">Address</span>
                                <span class="summary-value"><?php echo format_biz_address($part2_data); ?></span>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <h4 class="text-sm font-bold text-gray-800 mb-2 border-b pb-1 mt-4">Lessor Details (Rented: <?php echo htmlspecialchars(ucfirst($part2_data['is_rented'] ?? 'No')); ?>)</h4>
                            <?php if (($part2_data['is_rented'] ?? 'no') === 'yes'): ?>
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                    <div class="summary-item">
                                        <span class="summary-label">Monthly Rental / Start Date</span>
                                        <span class="summary-value">
                                            ₱<?php echo number_format(floatval($part2_data['monthly_rental'] ?? 0), 2) . ' / ' . htmlspecialchars($part2_data['rental_start_date'] ?? 'N/A'); ?>
                                        </span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="summary-label">Lessor Name / Sex</span>
                                        <span class="summary-value">
                                            <?php echo htmlspecialchars($part2_data['lessor_full_name'] ?? 'N/A') . ' / ' . htmlspecialchars(ucfirst($part2_data['lessor_sex'] ?? 'N/A')); ?>
                                        </span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="summary-label">Lessor Contact / Email</span>
                                        <span class="summary-value">
                                            <?php echo htmlspecialchars($part2_data['lessor_contact'] ?? 'N/A') . ' / ' . htmlspecialchars($part2_data['lessor_email'] ?? 'N/A'); ?>
                                        </span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="summary-label">Lessor Address</span>
                                        <span class="summary-value"><?php echo format_lessor_address($part2_data); ?></span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-sm text-gray-500 italic">Place of business is not rented.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="card-header flex justify-between items-center">
                        Part 3: Business Activity / Requirements
                        <a href="application_form3.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Edit</a>
                    </div>
                    <div class="p-4">
                        <h4 class="text-sm font-bold text-gray-800 mb-2 border-b pb-1">Line(s) of Business</h4>
                        
                        <div class="overflow-x-auto shadow-md rounded-lg border mb-6">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="summary-table-header">Code</th>
                                        <th class="summary-table-header">Description</th>
                                        <th class="summary-table-header text-right">Units</th>
                                        <th class="summary-table-header text-right">Capital</th>
                                        <th class="summary-table-header text-right">Essential</th>
                                        <th class="summary-table-header text-right">Non-Essential</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php if (!empty($business_activities)): ?>
                                        <?php foreach ($business_activities as $activity): ?>
                                            <tr class="table-row">
                                                <td class="summary-table-cell font-medium whitespace-nowrap"><?php echo htmlspecialchars($activity['code']); ?></td>
                                                <td class="summary-table-cell"><?php echo htmlspecialchars($activity['description']); ?></td>
                                                <td class="summary-table-cell text-right"><?php echo number_format(floatval($activity['units']), 2); ?></td>
                                                <td class="summary-table-cell text-right"><?php echo number_format(floatval($activity['capital']), 2); ?></td>
                                                <td class="summary-table-cell text-right"><?php echo number_format(floatval($activity['essential']), 2); ?></td>
                                                <td class="summary-table-cell text-right"><?php echo number_format(floatval($activity['nonEssential']), 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr class="table-row">
                                            <td class="summary-table-cell text-center py-4" colspan="6">No business activities added.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <h4 class="text-sm font-bold text-gray-800 mb-2 border-b pb-1 mt-4">Documentary Requirements</h4>
                        
                        <div class="overflow-x-auto shadow-md rounded-lg border mb-6">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="summary-table-header">Document Title</th>
                                        <th class="summary-table-header w-1/4">Status</th>
                                        <th class="summary-table-header w-1/4">Filename</th>
                                        </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php if (!empty($document_summary)): ?>
                                        <?php foreach ($document_summary as $doc): ?>
                                            <tr class="table-row">
                                                <td class="summary-table-cell font-medium"><?php echo htmlspecialchars($doc['title']); ?></td>
                                                <td class="summary-table-cell">
                                                    <span class="status-<?php echo strtolower($doc['status']); ?>">
                                                        <?php echo htmlspecialchars($doc['status']); ?>
                                                    </span>
                                                </td>
                                                <td class="summary-table-cell text-gray-600">
                                                    <?php echo htmlspecialchars($doc['filename']); ?>
                                                </td>
                                                </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr class="table-row">
                                            <td class="summary-table-cell text-center py-4" colspan="3">No document data available.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        </div>
                </div>

                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 mt-6" role="alert">
                    <p class="font-bold">Declaration:</p>
                    <p class="text-sm">I hereby certify that the foregoing facts and figures are true and correct to the best of my knowledge and belief, and that I shall comply with all local and national laws, ordinances, and regulations.</p>
                </div>
                
            </div>
            
            <form id="submissionForm" action="application_form4.php" method="POST">
                <div class="flex justify-between space-x-4 pt-4 px-8 pb-4 bg-gray-50 rounded-t-none rounded-b-lg shadow-inner border-t">
                    <div class="flex space-x-4">
                        <a href="application_form3.php" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-md hover:bg-blue-700 transition shadow-lg">
                            &lt; Prev
                        </a>
                    </div>
                    <div class="flex space-x-4">
                        <!-- Changed type from submit to button and added ID -->
                        <button type="button" id="openModalButton" class="px-6 py-2 bg-green-600 text-white font-semibold rounded-md hover:bg-green-700 transition shadow-lg">
                            Submit Application
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Confirmation Modal Structure -->
    <div id="confirmationModal" class="modal-overlay">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="p-4 flex justify-between items-center border-b">
                <h3 class="text-lg font-bold text-gray-900">Confirmation required</h3>
                <button id="closeModalButton" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <!-- Modal Body -->
            <div class="p-6 text-sm text-gray-700">
                <p class="font-semibold mb-4">By clicking the **Submit** button you will no longer be able to edit your registration details.</p>
                <p>Are you sure you want to submit your application now?</p>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-gray-50 flex justify-end space-x-3 rounded-b-lg">
                <button id="cancelSubmissionButton" type="button" class="px-4 py-2 bg-gray-700 text-white font-medium rounded-lg hover:bg-gray-800 transition shadow-md">
                    Cancel
                </button>
                <button id="confirmSubmissionButton" type="button" class="px-4 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition shadow-md">
                    Yes, Submit and finish
                </button>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const body = document.body;
            const form = document.getElementById('submissionForm');
            const openModalButton = document.getElementById('openModalButton');
            const confirmationModal = document.getElementById('confirmationModal');
            const closeModalButton = document.getElementById('closeModalButton');
            const cancelSubmissionButton = document.getElementById('cancelSubmissionButton');
            const confirmSubmissionButton = document.getElementById('confirmSubmissionButton');

            // Function to show the modal
            function showModal() {
                confirmationModal.style.display = 'flex';
                // Add class to body to prevent scrolling
                body.classList.add('no-scroll');
            }

            // Function to hide the modal
            function hideModal() {
                confirmationModal.style.display = 'none';
                // Remove class from body to re-enable scrolling
                body.classList.remove('no-scroll');
            }

            // 1. Open modal when the "Submit Application" button is clicked
            openModalButton.addEventListener('click', function(event) {
                // Prevent the button from submitting the form by default (it's type="button")
                event.preventDefault(); 
                showModal();
            });

            // 2. Hide modal when cancel button or X is clicked
            closeModalButton.addEventListener('click', hideModal);
            cancelSubmissionButton.addEventListener('click', hideModal);

            // 3. Confirm submission: Manually trigger form submission
            confirmSubmissionButton.addEventListener('click', function() {
                // We add a hidden field to simulate the original submit button's 'name' attribute
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'submit_application';
                hiddenInput.value = '1';
                form.appendChild(hiddenInput);

                // Now submit the form programmatically
                form.submit();
            });

            // Close modal if user clicks outside of it
            confirmationModal.addEventListener('click', function(event) {
                if (event.target === confirmationModal) {
                    hideModal();
                }
            });
        });
    </script>

    </body>
</html>