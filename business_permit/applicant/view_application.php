<?php
// view_application.php

// Start the session to access user variables
session_start();

// --- Include necessary classes ---
require_once "../classes/Database.php"; 
require_once "../classes/user.php"; // REVISED: Use user.php
// ---------------------------------

// 1. Check if the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

// 2. Get the application ID from the URL (Action GET) and validate it
$application_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
// REVISED: Get the logged-in user's ID
$applicant_id = $_SESSION['user_id'] ?? 0; 

if (!$application_id || $applicant_id === 0) {
    $_SESSION['error_message'] = "Invalid application ID or user session error.";
    header("Location: userdashboard.php");
    exit;
}

// --- DATABASE FETCH LOGIC ---
$application = null;
$business_activities = [];
$application_documents = [];
$db_error = null;

try {
    $db = new Database();
    $conn = $db->connect();
    
    // =======================================================
    // QUERY 1: Fetch Main Application Data (Part 1 & 2)
    // REVISED: Select only from applications table using applicant_user_id
    // =======================================================
    $sql_app = "SELECT 
                    a.*
                FROM 
                    applications a
                WHERE 
                    a.application_id = :application_id
                AND
                    a.applicant_user_id = :applicant_id"; // REVISED COLUMN NAME
                
    $stmt_app = $conn->prepare($sql_app);
    $stmt_app->bindParam(':application_id', $application_id, PDO::PARAM_INT);
    $stmt_app->bindParam(':applicant_id', $applicant_id, PDO::PARAM_INT);
    $stmt_app->execute();
    $application = $stmt_app->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        $_SESSION['error_message'] = "Application not found or you do not have permission to view it.";
        header("Location: userdashboard.php");
        exit;
    }

    // =======================================================
    // QUERY 2: Fetch Business Activities (Part 3 - LOB/Financials/Conditional)
    // =======================================================
    // NOTE: This query structure assumes the Measure/Pax fields (num_units_measure, capacity, etc.)
    // are either NULL or stored directly in the business_activities table row, 
    // based on the schema and Application.php design.
    $sql_activities = "SELECT * FROM business_activities WHERE application_id = :application_id";
    $stmt_activities = $conn->prepare($sql_activities);
    $stmt_activities->bindParam(':application_id', $application_id, PDO::PARAM_INT);
    $stmt_activities->execute();
    $business_activities = $stmt_activities->fetchAll(PDO::FETCH_ASSOC);

    // =======================================================
    // QUERY 3: Fetch Uploaded Documents (Part 3)
    // =======================================================
    $sql_docs = "SELECT * FROM application_documents WHERE application_id = :application_id";
    $stmt_docs = $conn->prepare($sql_docs);
    $stmt_docs->bindParam(':application_id', $application_id, PDO::PARAM_INT);
    $stmt_docs->execute();
    $application_documents = $stmt_docs->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {
    // Log error in a real scenario
    $db_error = "Database Error: Could not load application details. Please contact support. " . $e->getMessage();
}

// --- Status & Display Variables ---
$current_username = htmlspecialchars($_SESSION['username'] ?? 'User');
$first_name = htmlspecialchars($_SESSION['first_name'] ?? 'Applicant');

// Prepare status for display and CSS class
$status_value = $application['status'] ?? 'N/A';
$status_css = strtolower(str_replace(' ', '_', $status_value));
$display_status = htmlspecialchars(ucwords(str_replace('_', ' ', $status_value)));

// Prepare business ID for display (simulated BIN logic from dashboard)
$display_bin = htmlspecialchars($application['business_id_no'] ?? 'N/A');
if (empty($application['business_id_no']) && isset($application['application_id'])) {
    $display_bin = 'ZC-' . str_pad($application['application_id'], 6, '0', STR_PAD_LEFT);
}

// --- Helper Functions for Formatting (UNCHANGED, as they use the correct application columns) ---

function format_owner_address($data) {
    $parts = [];
    if (!empty($data['owner_house_bldg_no'])) $parts[] = htmlspecialchars($data['owner_house_bldg_no']);
    if (!empty($data['owner_unit_no'])) $parts[] = 'Unit ' . htmlspecialchars($data['owner_unit_no']);
    if (!empty($data['owner_building_name'])) $parts[] = htmlspecialchars($data['owner_building_name']);
    if (!empty($data['owner_street'])) $parts[] = htmlspecialchars($data['owner_street']);
    if (!empty($data['owner_subdivision'])) $parts[] = htmlspecialchars($data['owner_subdivision']);
    
    $loc_parts = [];
    if (!empty($data['owner_barangay'])) $loc_parts[] = htmlspecialchars($data['owner_barangay']);
    if (!empty($data['owner_city_municipality'])) $loc_parts[] = htmlspecialchars($data['owner_city_municipality']);
    if (!empty($data['owner_province'])) $loc_parts[] = htmlspecialchars($data['owner_province']);
    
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
    // Assuming Zamboanga City context for business location
    $loc_parts[] = 'Zamboanga City';
    $loc_parts[] = 'Zamboanga del Sur'; 

    return (count($parts) > 0 ? implode(', ', $parts) . ', ' : '') . implode(', ', $loc_parts);
}

function format_lessor_address($data) {
    if (($data['is_rented'] ?? 'no') === 'yes') {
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

// Master list of required documents for comparison
$required_documents_map = [
    'DTI_SEC_CDA_Registration' => 'DTI/SEC/CDA Registration',
    'Barangay_Clearance' => 'Barangay Clearance',
    'Community_Tax_Certificate' => 'Community Tax Certificate (CTC)'
];

// Combine the required list with the uploaded status for easy display
$document_summary = [];
$uploaded_map = array_column($application_documents, null, 'document_type');

foreach ($required_documents_map as $key => $title) {
    $uploaded_doc = $uploaded_map[$key] ?? null;
    $document_summary[] = [
        'title' => $title,
        'status' => $uploaded_doc ? 'Uploaded' : 'Missing',
        'filename' => $uploaded_doc['uploaded_filename'] ?? 'N/A',
        'verification_status' => $uploaded_doc['verification_status'] ?? 'N/A',
    ];
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Application #<?php echo $application_id; ?> - Zamboanga City BPAS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Montserrat', sans-serif; }
        /* Status Styling (Copied from userdashboard.php) */
        .status-for_verification { color: #2563eb; font-weight: 600; }
        .status-for_assessment { color: #f59e0b; font-weight: 600; }
        .status-for_payment { color: #f43f5e; font-weight: 600; }
        .status-for_issuance { color: #14b8a6; font-weight: 600; }
        .status-license_issued { color: #10b981; font-weight: 600; }
        .status-declined { color: #ef4444; font-weight: 600; }
        .detail-card-header { background-color: #f9fafb; }
        .detail-item-label { color: #4b5563; font-weight: 500; text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.75rem; }
        .detail-item-value { color: #111827; font-weight: 600; }
        /* Summary table styles */
        .summary-table-header { padding: 12px 16px; text-align: left; font-size: 0.75rem; font-weight: 600; color: #4b5563; text-transform: uppercase; background-color: #e5e7eb; }
        .summary-table-cell { padding: 8px 16px; font-size: 0.875rem; color: #374151; border-bottom: 1px solid #f3f4f6; }
        .text-right { text-align: right; }
        .status-uploaded { color: #10b981; font-weight: 600; }
        .status-missing { color: #ef4444; font-style: italic; }
        
    </style>
</head>
<body class="bg-gray-100 antialiased">

    <nav class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center w-full"> 
                    <a href="userdashboard.php" class="flex-shrink-0 flex items-center mr-8">
                        <img class="h-10 w-auto" src="assets/bplo_logo.png" alt="Zamboanga City Seal">
                    </a>
                    <div class="hidden sm:flex sm:justify-center sm:w-full sm:space-x-8"> 
                        <a href="userdashboard.php" class="border-b-2 border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 text-sm font-medium">Home</a>
                        <a href="my_applications.html" class="border-b-2 border-yellow-500 text-gray-900 inline-flex items-center px-1 pt-1 text-sm font-medium">My Applications</a>
                        <a href="application_form.php" class="border-b-2 border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 text-sm font-medium">New Application</a>
                    </div>
                </div>
                </div>
        </div>
    </nav>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">
        
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Application Summary <span class="text-gray-500 text-xl font-medium">#<?php echo $application_id; ?></span>
            </h1>
            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-semibold 
                status-<?php echo $status_css; ?> border border-current mt-2">
                Current Status: <?php echo $display_status; ?>
            </span>
            <?php if (isset($db_error)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mt-6" role="alert">
                    <p class="font-bold">Error</p>
                    <p class="text-sm"><?php echo $db_error; ?></p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="bg-white shadow-xl overflow-hidden rounded-lg divide-y divide-gray-200">
            
            <div class="px-4 py-5 sm:px-6 detail-card-header">
                <h2 class="text-xl leading-6 font-bold text-gray-900">Part 1: Application & Owner Details</h2>
            </div>
            <div class="border-t border-gray-200 p-6 md:p-8">
                
                <h3 class="text-lg font-bold text-gray-700 mb-3 border-b pb-1">Application Information</h3>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3 mb-6">
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">App. Type / Payment Mode</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo htmlspecialchars(ucfirst($application['type_of_application'] ?? 'N/A')); ?> / <?php echo htmlspecialchars($application['mode_of_payment'] ?? 'N/A'); ?></dd>
                    </div>
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Business ID No. (BIN)</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo $display_bin; ?></dd>
                    </div>
                </dl>
                
                <h3 class="text-lg font-bold text-gray-700 mb-3 border-b pb-1">Owner Details</h3>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Full Name</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo htmlspecialchars($application['owner_first_name'] . ' ' . $application['owner_middle_name'] . ' ' . $application['owner_last_name'] . ' ' . $application['owner_extension_name'] ?? 'N/A'); ?></dd>
                    </div>
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Birthday / Sex</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo htmlspecialchars($application['owner_birthday'] ?? 'N/A'); ?> / <?php echo htmlspecialchars(ucfirst($application['owner_sex'] ?? 'N/A')); ?></dd>
                    </div>
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Owner's Address</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo format_owner_address($application); ?></dd>
                    </div>
                </dl>
            </div>
            
            <div class="px-4 py-5 sm:px-6 detail-card-header">
                <h2 class="text-xl leading-6 font-bold text-gray-900">Part 2: Business Information</h2>
            </div>
            <div class="border-t border-gray-200 p-6 md:p-8">
                
                <h3 class="text-lg font-bold text-gray-700 mb-3 border-b pb-1">Business Identity</h3>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-4 mb-6">
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Business Name / Trade Name</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo htmlspecialchars($application['business_name'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($application['trade_name'] ?? 'N/A'); ?></dd>
                    </div>
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Ownership Type</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $application['type_of_business'] ?? 'N/A'))); ?></dd>
                    </div>
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Registration No. / Date</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo htmlspecialchars($application['reg_no'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($application['date_of_registration'] ?? 'N/A'); ?></dd>
                    </div>
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">TIN / PIN</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo htmlspecialchars($application['tax_id_no'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($application['property_index_no'] ?? 'N/A'); ?></dd>
                    </div>
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Business Area / Employees</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo number_format(floatval($application['business_area'] ?? 0), 2) . ' sq m / ' . htmlspecialchars($application['no_employees'] ?? '0'); ?></dd>
                    </div>
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Tax Incentive</dt>
                        <dd class="mt-1 text-sm detail-item-value">
                            <?php 
                                $incentive = htmlspecialchars(ucfirst($application['tax_incentive'] ?? 'no'));
                                if ($incentive === 'Yes' && !empty($application['incentive_entity'])) {
                                    $incentive .= ' (' . htmlspecialchars($application['incentive_entity']) . ')';
                                }
                                echo $incentive;
                            ?>
                        </dd>
                    </div>
                </dl>
                
                <h3 class="text-lg font-bold text-gray-700 mb-3 border-b pb-1 mt-6">Business Location</h3>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-1">
                    <div class="sm:col-span-1">
                        <dt class="detail-item-label">Address</dt>
                        <dd class="mt-1 text-sm detail-item-value"><?php echo format_biz_address($application); ?></dd>
                    </div>
                </dl>

                <h3 class="text-lg font-bold text-gray-700 mb-3 border-b pb-1 mt-6">Lessor Details (Rented: <?php echo htmlspecialchars(ucfirst($application['is_rented'] ?? 'No')); ?>)</h3>
                <?php if (($application['is_rented'] ?? 'no') === 'yes'): ?>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-4">
                        <div class="sm:col-span-1">
                            <dt class="detail-item-label">Monthly Rental / Start Date</dt>
                            <dd class="mt-1 text-sm detail-item-value">₱<?php echo number_format(floatval($application['monthly_rental'] ?? 0), 2) . ' / ' . htmlspecialchars($application['rental_start_date'] ?? 'N/A'); ?></dd>
                        </div>
                        <div class="sm:col-span-1">
                            <dt class="detail-item-label">Lessor Name / Contact</dt>
                            <dd class="mt-1 text-sm detail-item-value"><?php echo htmlspecialchars($application['lessor_full_name'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($application['lessor_contact'] ?? 'N/A'); ?></dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="detail-item-label">Lessor Address</dt>
                            <dd class="mt-1 text-sm detail-item-value"><?php echo format_lessor_address($application); ?></dd>
                        </div>
                    </dl>
                <?php else: ?>
                    <p class="text-sm text-gray-500 italic">Place of business is not rented.</p>
                <?php endif; ?>
            </div>

            <div class="px-4 py-5 sm:px-6 detail-card-header">
                <h2 class="text-xl leading-6 font-bold text-gray-900">Part 3: Business Activity & Requirements</h2>
            </div>
            <div class="border-t border-gray-200 p-6 md:p-8">

                <h3 class="text-lg font-bold text-gray-700 mb-3 border-b pb-1">Lines of Business and Capital</h3>
                <div class="overflow-x-auto shadow-md rounded-lg border mb-8">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="summary-table-header">Code / Description</th>
                                <th class="summary-table-header text-right">Units / Capital</th>
                                <th class="summary-table-header text-right">Essential / Non-Essential</th>
                                <th class="summary-table-header">Conditional Details (Measure/Pax)</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (!empty($business_activities)): ?>
                                <?php foreach ($business_activities as $activity): ?>
                                    <tr>
                                        <td class="summary-table-cell font-medium">
                                            (<?php echo htmlspecialchars($activity['code']); ?>) <?php echo htmlspecialchars($activity['description']); ?>
                                        </td>
                                        <td class="summary-table-cell text-right">
                                            Units: <?php echo number_format(floatval($activity['units']), 2); ?><br>
                                            Capital: ₱<?php echo number_format(floatval($activity['capital']), 2); ?>
                                        </td>
                                        <td class="summary-table-cell text-right">
                                            Essential: ₱<?php echo number_format(floatval($activity['essential']), 2); ?><br>
                                            Non-Essential: ₱<?php echo number_format(floatval($activity['non_essential']), 2); ?>
                                        </td>
                                        <td class="summary-table-cell text-sm text-gray-600">
                                            <?php if (!empty($activity['num_units_measure'])): ?>
                                                **Units/Pax:** <?php echo htmlspecialchars($activity['num_units_measure']); ?><br>
                                                **Capacity:** <?php echo htmlspecialchars($activity['capacity']); ?><br>
                                                **Unit:** <?php echo htmlspecialchars($activity['weighing_scale_unit']); ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="summary-table-cell text-center py-4 text-gray-500 italic">No business activities recorded.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <h3 class="text-lg font-bold text-gray-700 mb-3 border-b pb-1">Documentary Requirements</h3>
                 <div class="overflow-x-auto shadow-md rounded-lg border">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="summary-table-header">Document Title</th>
                                <th class="summary-table-header w-1/4 text-center">Status</th>
                                <th class="summary-table-header w-1/4">Filename</th>
                                <th class="summary-table-header w-1/4">Verification Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (!empty($document_summary)): ?>
                                <?php foreach ($document_summary as $doc): ?>
                                    <tr>
                                        <td class="summary-table-cell font-medium"><?php echo htmlspecialchars($doc['title']); ?></td>
                                        <td class="summary-table-cell text-center">
                                            <span class="status-<?php echo strtolower($doc['status']); ?>">
                                                <?php echo htmlspecialchars($doc['status']); ?>
                                            </span>
                                        </td>
                                        <td class="summary-table-cell text-gray-600">
                                            <?php echo htmlspecialchars($doc['filename']); ?>
                                        </td>
                                        <td class="summary-table-cell text-sm font-semibold">
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $doc['verification_status']))); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="summary-table-cell text-center py-4 text-gray-500 italic">No document data recorded.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>

            <div class="p-6 bg-gray-50 flex justify-end space-x-3 rounded-b-lg">
                 <a href="status_history.php?id=<?php echo $application['application_id']; ?>" title="View Status History" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                    <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    View Status History
                </a>
                <a href="cancel_application.php?id=<?php echo $application['application_id']; ?>" title="Cancel Application" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-red-700 bg-red-100 hover:bg-red-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                     <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Cancel Application
                </a>
            </div>

        </div>
    </main>

    

</body>
</html>