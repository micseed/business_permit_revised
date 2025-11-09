<?php
// userdashboard.php

// Start the session to access user variables
session_start();

// --- Include necessary classes ---
require_once "../classes/database.php"; 
require_once "../classes/user.php"; 
// ---------------------------------

// 1. Check if the user is logged in (session variable exists)
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

// 2. Assign the username and ID to variables
$current_username = htmlspecialchars($_SESSION['username']);
$first_name = htmlspecialchars($_SESSION['first_name'] ?? 'Applicant');
$applicant_id = $_SESSION['user_id'] ?? 0; 

if ($applicant_id === 0) {
     header("Location: login.php");
     exit;
}

// --- Submission Status Display (REVISED LOGIC) ---
$status_message = '';

// A. Check for a submission success message stored in the session by the previous page
if (isset($_SESSION['success_alert']) && $_SESSION['success_alert'] === 'application_submitted') {
    $status_message = '<div id="status_alert" class="absolute w-full top-16 left-0 flex justify-center z-20 pointer-events-none">
        <div class="bg-green-600 border border-green-700 text-white p-4 max-w-xl w-full rounded-lg shadow-xl pointer-events-auto" role="alert">
            <p class="font-bold">Application Submitted Successfully!</p>
            <p class="text-sm opacity-90">Your application has been received and is now pending review.</p>
        </div>
    </div>';
    // CRITICAL: Unset the session variable immediately after displaying it
    unset($_SESSION['success_alert']);
} 
// B. Check for a cancellation message (using GET parameter and a message stored via POST/session)
else if (isset($_GET['status']) && $_GET['status'] === 'cancelled' && isset($_SESSION['success_message'])) {
    $status_message = '<div id="status_alert" class="absolute w-full top-16 left-0 flex justify-center z-20 pointer-events-none">
        <div class="bg-red-600 border border-red-700 text-white p-4 max-w-xl w-full rounded-lg shadow-xl pointer-events-auto" role="alert">
            <p class="font-bold">Application Canceled!</p>
            <p class="text-sm opacity-90">' . htmlspecialchars($_SESSION['success_message']) . '</p>
        </div>
    </div>';
    // Unset the session variable for cancellation as well
    unset($_SESSION['success_message']); 
}
// --- End Submission Status Display ---


// --- DATABASE FETCH LOGIC ---
// We'll fetch two sets: active applications (exclude Declined/License Issued)
// and history applications (Declined OR License Issued) so they appear under 'My History'.
$active_apps = [];
$history_apps = [];
$db_error = null;

try {
    $db = Database::getInstance();
    $conn = $db->connect();

    // Active applications (exclude Declined and License Issued)
    $sql_active = "SELECT 
                a.application_id, 
                a.business_id_no,
                a.owner_first_name,
                a.owner_last_name,
                a.business_name,
                a.type_of_application,
                DATE(a.submitted_at) AS date_of_application,
                a.status,
                latest_ass.assessment_id,
                latest_ass.created_at as date_assessed,
                (SELECT payment_id FROM assessment_payments WHERE assessment_id = latest_ass.assessment_id LIMIT 1) as payment_id
            FROM 
                applications a
            LEFT JOIN (
                SELECT application_id, assessment_id, created_at
                FROM assessments
                WHERE (application_id, created_at) IN (
                    SELECT application_id, MAX(created_at)
                    FROM assessments
                    GROUP BY application_id
                )
            ) latest_ass ON a.application_id = latest_ass.application_id
            WHERE 
                a.applicant_user_id = :applicant_id
                AND a.status NOT IN ('Declined', 'License Issued')
            ORDER BY 
                a.submitted_at DESC";

    $stmt = $conn->prepare($sql_active);
    $stmt->bindParam(':applicant_id', $applicant_id, PDO::PARAM_INT);
    $stmt->execute();
    $active_apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // History applications (Declined or License Issued)
    $sql_history = "SELECT 
                a.application_id, 
                a.business_id_no,
                a.owner_first_name,
                a.owner_last_name,
                a.business_name,
                a.type_of_application,
                DATE(a.submitted_at) AS date_of_application,
                a.status,
                latest_ass.assessment_id,
                latest_ass.created_at as date_assessed,
                (SELECT payment_id FROM assessment_payments WHERE assessment_id = latest_ass.assessment_id LIMIT 1) as payment_id
            FROM 
                applications a
            LEFT JOIN (
                SELECT application_id, assessment_id, created_at
                FROM assessments
                WHERE (application_id, created_at) IN (
                    SELECT application_id, MAX(created_at)
                    FROM assessments
                    GROUP BY application_id
                )
            ) latest_ass ON a.application_id = latest_ass.application_id
            WHERE 
                a.applicant_user_id = :applicant_id
                AND a.status IN ('Declined', 'License Issued')
            ORDER BY 
                a.status_updated_at DESC, a.submitted_at DESC";

    $stmt2 = $conn->prepare($sql_history);
    $stmt2->bindParam(':applicant_id', $applicant_id, PDO::PARAM_INT);
    $stmt2->execute();
    $history_apps = $stmt2->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $active_apps = []; 
    $history_apps = [];
    $error_message = $e->getMessage();
    $db_error = "Database Error: " . (strpos($error_message, "Connection failed") !== false ? 
        "Could not connect to database. Please check if MySQL is running." : 
        "Could not load applications. " . $error_message);
    
    // Log the error for administrators
    error_log("Database error in userdashboard.php: " . $error_message);
}

// --- BIN GENERATION for both lists ---
foreach ($active_apps as &$app) {
    if (empty($app['business_id_no'])) {
        $app['business_id_no'] = 'ZC-' . str_pad($app['application_id'], 6, '0', STR_PAD_LEFT);
    }
}
unset($app);

foreach ($history_apps as &$h) {
    if (empty($h['business_id_no'])) {
        $h['business_id_no'] = 'ZC-' . str_pad($h['application_id'], 6, '0', STR_PAD_LEFT);
    }
}
unset($h);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applicant Dashboard - Zamboanga City BPAS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
   <style>
        body {
            font-family: 'Montserrat', sans-serif;
        }
        .hero-background {
            background: linear-gradient(to right, #eab308, #f59e0b, #fbbf24); 
        }
        .card-icon {
            color: #eab308; 
        }
        .table-header {
            background-color: #f3f4f6;
            color: #4b5563;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        /* Status Styling (Existing styles kept) */
        .status-for_verification { color: #2563eb; font-weight: 600; }
        .status-for_assessment { color: #f59e0b; font-weight: 600; }
        .status-for_payment { color: #f43f5e; font-weight: 600; }
        .status-for_issuance { color: #14b8a6; font-weight: 600; }
        .status-license_issued { color: #10b981; font-weight: 600; }
        .status-declined { color: #ef4444; font-weight: 600; }
        /* NEW: Modal styles */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.5); display: none; 
            align-items: center; justify-content: center; z-index: 1000;
        }
        .modal-content {
            background-color: white; border-radius: 0.75rem;
            width: 90%; max-width: 450px; box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
</style>
</head>
<body class="bg-gray-100 antialiased">

    <nav class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                
                <div class="flex items-center w-full"> 
                    
                    <a href="userdashboard.php" class="flex-shrink-0 flex items-center mr-8">
                        <img class="h-12 w-auto" src="assets/bplo_logo.png" alt="Zamboanga City Seal">
                    </a>
                    
                    <div class="hidden sm:flex sm:justify-center sm:w-full sm:space-x-8"> 
                        <a href="userdashboard.php" class="border-b-2 border-yellow-500 text-gray-900 inline-flex items-center px-1 pt-1 text-sm font-medium">Home</a>
                        <a href="my_applications.html" class="border-b-2 border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 text-sm font-medium">My Application</a>
                        <a href="application_form.php" class="border-b-2 border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 text-sm font-medium">New Application</a>
                    </div>
                </div>
                <div class="hidden sm:ml-6 sm:flex sm:items-center space-x-4 ml-auto">
                    <a href="profile.html" class="flex items-center text-gray-700 hover:text-gray-900 text-sm font-medium">
                        <svg class="h-6 w-6 mr-1 text-gray-400" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                        <span class="sr-only">User menu for </span><?php echo $current_username; ?>
                    </a>
                     <a href="../shared/login.php" class="ml-3 inline-flex items-center justify-center 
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
    </nav>
    
    <?php 
    // Display submission status message
    if (isset($_GET['status']) && $_GET['status'] === 'paid') {
        echo '<div id="status_alert" class="absolute w-full top-16 left-0 flex justify-center z-20 pointer-events-none">
            <div class="bg-green-600 border border-green-700 text-white p-4 max-w-xl w-full rounded-lg shadow-xl pointer-events-auto" role="alert">
                <p class="font-bold">Payment Successful!</p>
                <p class="text-sm opacity-90">Your payment has been processed and your application is now for issuance.</p>
            </div>
        </div>';
    }
    echo $status_message; // Display other submission status messages 
    ?>

    <header class="hero-background text-white py-16 sm:py-20 md:py-24 lg:py-28 px-4 sm:px-6 lg:px-8 shadow-md">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight">
                WELCOME <span class="text-gray-900"><?php echo $first_name; ?>!</span>
            </h1>
            <p class="mt-4 text-lg sm:text-xl max-w-2xl">
                Ready to grow? Start a new application, manage your existing permits, or check for updates on your submissions.
            </p>
        </div>
    </header>

    <main class="container mx-auto px-4 sm:px-6 lg:px-8 -mt-16 sm:-mt-20 md:-mt-14 relative z-10">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
            
            <div class="bg-white rounded-lg shadow-xl p-6 sm:p-8 text-center border-b-4 border-yellow-500">
                <div class="flex justify-center mb-4">
                    <svg class="h-16 w-16 card-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 002-3v2m-2 2h2m-2 2h2m-2 2h2m-2 2h2"></path></svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-800 mb-2">New Application</h2>
                <p class="text-gray-600 text-sm mb-6">Start the process for a brand new business permit.</p>
                <a href="application_form.php" class="inline-block bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-6 rounded-lg shadow-md transition duration-150">Click to Apply</a>
            </div>

            <div class="bg-white rounded-lg shadow-xl p-6 sm:p-8 text-center border-b-4 border-blue-500">
                <div class="flex justify-center mb-4">
                    <svg class="h-16 w-16 card-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-800 mb-2">My Application</h2>
                <p class="text-gray-600 text-sm mb-6">View the current status of all your submitted permits and track your application progress.</p>
                <a href="my_applications.html" class="inline-block bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-6 rounded-lg shadow-md transition duration-150">Click to View</a>
            </div>

            <div class="bg-white rounded-lg shadow-xl p-6 sm:p-8 text-center border-b-4 border-green-500">
                <div class="flex justify-center mb-4">
                    <svg class="h-16 w-16 card-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> 
                </div>
                <h2 class="text-xl font-semibold text-gray-800 mb-2">My History</h2>
                <p class="text-gray-600 text-sm mb-6">View your permanent archive of all past permit submissions.</p>
                <a href="my_history.php" class="inline-block bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-6 rounded-lg shadow-md transition duration-150">Click to Check</a>
            </div>

        </div>
        
    <div class="mt-12 bg-white p-6 mb-12 rounded-lg shadow-xl"> <h2 class="text-2xl font-bold text-gray-800 mb-4 border-b pb-2">My Applications</h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 text-left table-header">Business Identification No.</th>
                            <th class="px-6 py-3 text-left table-header">Name of Owner</th>
                            <th class="px-6 py-3 text-left table-header">Business Name</th>
                            <th class="px-6 py-3 text-left table-header">Type of Application</th>
                            <th class="px-6 py-3 text-left table-header">Date of Application</th>
                            <th class="px-6 py-3 text-left table-header">Status</th>
                            <th class="px-6 py-3 text-left table-header">Application Method</th>
                            <th class="px-6 py-3 text-center table-header">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($active_apps)): ?>
                            <?php foreach ($active_apps as $app): 
                                // Generate a safe CSS class name (e.g., 'For Verification' -> 'for_verification')
                                $status_value = $app['status'] ?? 'N/A';
                                $status_css = strtolower(str_replace(' ', '_', $status_value));
                            ?>
                                <tr>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($app['business_id_no'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?php echo htmlspecialchars($app['owner_first_name']) . ' ' . htmlspecialchars($app['owner_last_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?php echo htmlspecialchars($app['business_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?php echo htmlspecialchars(ucfirst($app['type_of_application'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?php echo htmlspecialchars($app['date_of_application']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <span class="status-<?php echo $status_css; ?>">
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $status_value))); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        Online
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-center space-x-2">
                                        <a href="view_application.php?id=<?php echo $app['application_id']; ?>" title="View Summary" class="text-blue-600 hover:text-blue-900 inline-block">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        </a>
                                        <?php 
                                        $uncancelableStatuses = ['For Assessment', 'For Payment', 'For Issuance', 'License Issued'];
                                        if (!in_array($status_value, $uncancelableStatuses)): 
                                        ?>
                                        <button type="button" onclick="openCancelModal(<?php echo $app['application_id']; ?>, '<?php echo htmlspecialchars($app['business_name'], ENT_QUOTES); ?>')" title="Cancel Application" class="text-red-600 hover:text-red-900 inline-block">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        </button>
                                        <?php endif; ?>
                                        <?php if (isset($app['assessment_id'])): ?>
                                        <!-- View Assessment -->
                                        <a href="view_assessment.php?id=<?php echo htmlspecialchars($app['application_id']); ?>" title="View Assessment Details" class="text-green-600 hover:text-green-900 inline-block">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                        </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($status_value === 'For Payment' && isset($app['assessment_id']) && !isset($app['payment_id'])): ?>
                                        <!-- Make Payment -->
                                        <a href="make_payment.php?id=<?php echo htmlspecialchars($app['application_id']); ?>" title="Make Payment" class="text-yellow-600 hover:text-yellow-900 inline-block">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                            </svg>
                                        </a>
                                        <?php endif; ?>
                                        <a href="status_history.php?id=<?php echo $app['application_id']; ?>" title="View Status History" class="text-gray-600 hover:text-gray-900 inline-block">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                                    You do not have any active applications right now. Check My History for completed or declined submissions.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        
        <!-- My History moved to separate page (my_history.php) -->
            
            <?php if (isset($db_error)): ?>
                <p class="text-red-500 mt-4 text-sm text-center"><?php echo $db_error; ?></p>
            <?php endif; ?>
        </div>
        </main>

    <div id="cancelConfirmationModal" class="modal-overlay">
        <div class="modal-content">
            <div class="p-4 flex justify-between items-center border-b bg-red-500 rounded-t-lg">
                <h3 class="text-lg font-bold text-white">Warning: Permanent Action</h3>
                <button onclick="closeCancelModal()" class="text-white hover:text-red-200">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <div class="p-6 text-sm text-gray-700">
                <p class="font-semibold mb-4 text-red-600">You are about to permanently delete this application.</p>
                <p class="mb-4">Are you absolutely sure you want to cancel the application for:</p>
                <p id="modalAppName" class="text-lg font-extrabold text-gray-900 bg-gray-100 p-2 rounded">
                    </p>
                <p class="mt-4 text-xs text-red-500">This action **cannot be undone** and the application will be permanently removed from your list.</p>
            </div>

            <form id="cancelModalForm" action="cancel_controller.php" method="POST" class="p-4 bg-gray-50 flex justify-end space-x-3 rounded-b-lg">
                <input type="hidden" name="application_id" id="modalApplicationId">
                <input type="hidden" name="action" value="cancel_application">
                <input type="hidden" name="business_name" id="modalBusinessName">
                
                <button type="button" onclick="closeCancelModal()" class="px-4 py-2 bg-gray-500 text-white font-medium rounded-lg hover:bg-gray-600 transition shadow-md">
                    No, Keep Application
                </button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition shadow-md">
                    Yes, Delete Application
                </button>
            </form>
        </div>
    </div>

    <script>
        function openCancelModal(id, name) {
            const modal = document.getElementById('cancelConfirmationModal');
            const appIdInput = document.getElementById('modalApplicationId');
            const appNameDisplay = document.getElementById('modalAppName');
            const modalBusinessName = document.getElementById('modalBusinessName');
            
            // 1. Inject data into the modal elements
            appIdInput.value = id;
            appNameDisplay.textContent = `#${id}: ${name}`;
            modalBusinessName.value = name; // Important: Save name for the controller
            
            // 2. Show the modal and prevent background scrolling
            modal.style.display = 'flex';
            document.body.classList.add('overflow-hidden');
        }

        function closeCancelModal() {
            const modal = document.getElementById('cancelConfirmationModal');
            modal.style.display = 'none';
            document.body.classList.remove('overflow-hidden');
        }

        // Optional: Close modal if user clicks outside of it
        document.getElementById('cancelConfirmationModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeCancelModal();
            }
        });

        // REVISED JAVASCRIPT: Auto-hide the status alert after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const statusAlert = document.getElementById('status_alert');
            if (statusAlert) {
                // Set timeout for 5000 milliseconds (5 seconds)
                setTimeout(() => {
                    statusAlert.style.display = 'none';
                }, 5000);
                
                // CRITICAL URL CLEANUP REVISION: 
                // Only clean the URL if the 'status' GET parameter is present (to handle cancellation correctly)
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.has('status') && window.history.replaceState) {
                    const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                    window.history.replaceState({path: cleanUrl}, '', cleanUrl);
                }
            }
        });
    </script>
</body>
</html>