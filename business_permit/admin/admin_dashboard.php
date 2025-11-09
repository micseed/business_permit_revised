<?php
// admin_dashboard.php
// The main processing dashboard for the BPLO officer, now strictly focused on application reports.

// NOTE: You should add session/authentication logic here.

// --- INCLUDE NECESSARY CLASSES AND FUNCTIONS ---
require_once "../classes/application.php";
require_once "functions.php"; // Include the shared functions

$application_manager = new Application();

// Get the definitions from functions.php (kept in case they are needed for status badges/utility functions)
global $document_rejection_reasons, $required_documents_map;

// --- 1. DETERMINE CURRENT TAB AND FILTER ---
// Define all valid tabs (only dashboard remains as the main entry point)
$tabs = [
    // Dashboard is the only user-facing tab, covering all report states.
    'dashboard' => ['All', 'Completed', 'Rejected with Deficiency'],
    // Workflow phases kept purely as placeholders to avoid fatal errors if the URL is manually manipulated,
    // but they are functionally dead/removed from navigation.
    'new' => ['For Verification'],
    'clearances' => ['Pending Clearances'],
    'assessments' => ['Ready for Assessment'],
    'payments' => ['Pending Payment'],
    'final_approval' => ['Recommended for Approval', 'Payment Confirmed'],
    'pending_payments' => ['Pending Payment Verification'],
];
$default_tab = 'dashboard';
// Since all links point to ?tab=dashboard, current_tab will almost always be 'dashboard'
$current_tab = filter_input(INPUT_GET, 'tab', FILTER_SANITIZE_STRING) ?: $default_tab;

if (!isset($tabs[$current_tab])) {
    $current_tab = $default_tab;
}

// **FILTER LOGIC FOR DASHBOARD SUB-VIEWS**
$dashboard_filter = filter_input(INPUT_GET, 'filter', FILTER_SANITIZE_STRING) ?: 'all';

// Get the status list required for the current tab's query
$required_statuses = $tabs[$current_tab];
if ($current_tab === 'dashboard') {
    switch($dashboard_filter) {
        case 'approved':
            $required_statuses = ['Completed']; // Corresponds to Approved
            break;
        case 'declined':
            $required_statuses = ['Rejected with Deficiency']; // Corresponds to Declined
            break;
        case 'all':
        default:
            $required_statuses = $tabs['dashboard']; // ['All', 'Completed', 'Rejected with Deficiency']
            break;
    }
}

$all_applications = $application_manager->getAllApplicationsSummary();
$status_counts = [];
$filtered_queue = [];
$analytics = [
    'approved_this_week' => 28, // Mock data
    'payments_verified' => 15, // Mock data
    'average_processing_time' => '2.3 days' // Mock data
];

// --- 2. FILTER APPLICATIONS AND CALCULATE COUNTS ---
foreach ($all_applications as $app) {
    $status = $app['status'];
    // Count for overall status summary
    $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
    
    // Filter the main table based on the selected statuses (which are only report statuses now)
    if (in_array($status, $required_statuses) || (in_array('All', $required_statuses) && $status !== 'All')) {
        $filtered_queue[] = $app;
    }
}


// Update Analytics based on counts
$analytics['approved_total'] = $status_counts['Completed'] ?? 0;
$analytics['declined_total'] = $status_counts['Rejected with Deficiency'] ?? 0;


// --- 3. LOAD SELECTED APPLICATION DETAILS (Dead code logic removed, keeping only variable initializations) ---
// Since we only show the report table, we prevent loading detailed views unless specifically requested via URL.

$selected_application = null; 
$application_data_parts = ['part1_data' => [], 'part2_data' => [], 'part3_data' => []];

$selected_app_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// NOTE: The logic to load details and include phase files is removed, 
// ensuring the page stays on the list view unless full workflow functionality is re-added.

// Default/mock values for the admin header
$loggedInUsername = "BPLO_Processor_01"; 

// --- HTML OUTPUT STARTS HERE ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BPLO Processor - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/gh/alpinejs/alpine@v3.x.x/dist/cdn.min.js" defer></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Base styles */
        body { font-family: 'Inter', sans-serif; background-color: #eef2ff; }
        .tab-active { border-color: #4f46e5 !important; color: #4f46e5 !important; font-weight: 600; }
        [x-cloak] { display: none !important; }
        
        /* Layout Structure */
        .dashboard-layout { display: flex; min-height: 100vh; width: 100%; }
        .sidebar { width: 16rem; flex-shrink: 0; position: sticky; top: 0; left: 0; height: 100vh; overflow-y: auto; padding: 1.5rem 0; z-index: 10; background-color: #ffffff; border-right: 1px solid #e5e7eb; }
        .content-wrapper { flex-grow: 1; display: flex; flex-direction: column; background-color: #eef2ff; }
        .fixed-header { height: 4.5rem; z-index: 20; }
        .nav-link { padding: 0.75rem 1.5rem; transition: all 0.2s; display: flex; align-items: center; }
        .nav-link-active { background-color: #4f46e5; color: white !important; border-radius: 0 9999px 9999px 0; margin-right: 1.5rem; font-weight: 600; }
        .nav-link:hover:not(.nav-link-active) { background-color: #f3f4f6; }
        /* New styles for application data review */
        .summary-label { font-size: 0.75rem; font-weight: 600; color: #6b7280; text-transform: uppercase; }
        .summary-value { font-size: 0.875rem; font-weight: 500; color: #1f2937; word-wrap: break-word; }
        .data-section-header { font-weight: 700; color: #374151; border-bottom: 1px solid #e5e7eb; padding-bottom: 0.5rem; margin-bottom: 0.75rem; font-size: 1.125rem; }
        .summary-table-header { padding: 12px 16px; text-align: left; font-size: 0.75rem; font-weight: 600; color: #4b5563; text-transform: uppercase; letter-spacing: 0.05em; background-color: #e5e7eb; }
        .summary-table-cell { padding: 8px 16px; font-size: 0.875rem; color: #374151; }
        .text-right { text-align: right; }
    </style>
</head>
<body class="min-h-screen">

    <div class="dashboard-layout">
        
        <div class="sidebar">
            <div class="px-6 pb-4 border-b border-gray-100 flex items-center">
                <img class="h-8 w-auto mr-2 rounded-full" src="https://placehold.co/32x32/374151/FFFFFF?text=ZC" alt="Zamboanga City Seal">
                <h1 class="text-lg font-extrabold text-indigo-700">Zambo City BPLO</h1>
            </div>
            
            <div class="p-6 pt-4">
                
                <p class="text-xs font-semibold text-gray-500 uppercase mb-2">Application Reports</p>
                <nav class="space-y-1 -ml-6 mb-4">
                    <a href="pending_payments.php" class="nav-link text-gray-700 hover:text-indigo-700">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                        </svg>
                        Pending Payments
                    </a>
                    
                    <a href="?tab=dashboard&filter=all" class="nav-link <?php echo $current_tab === 'dashboard' && $dashboard_filter === 'all' ? 'nav-link-active' : 'text-gray-700 hover:text-indigo-700'; ?>">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        View Applications (All)
                    </a>
                    
                    <a href="?tab=dashboard&filter=approved" class="nav-link <?php echo $current_tab === 'dashboard' && $dashboard_filter === 'approved' ? 'nav-link-active' : 'text-gray-700 hover:text-green-600'; ?>">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Approved Applications
                        <span class="ml-auto px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800 <?php echo $current_tab === 'dashboard' && $dashboard_filter === 'approved' ? 'bg-white text-green-600' : ''; ?>"><?php echo $analytics['approved_total']; ?></span>
                    </a>

                    <a href="?tab=dashboard&filter=declined" class="nav-link <?php echo $current_tab === 'dashboard' && $dashboard_filter === 'declined' ? 'nav-link-active' : 'text-gray-700 hover:text-red-600'; ?>">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        Declined Applications
                        <span class="ml-auto px-2 py-0.5 text-xs font-bold rounded-full bg-red-100 text-red-800 <?php echo $current_tab === 'dashboard' && $dashboard_filter === 'declined' ? 'bg-white text-red-600' : ''; ?>"><?php echo $analytics['declined_total']; ?></span>
                    </a>
                    
                </nav>
                </div>
            
            </div>

        <div class="content-wrapper">
            <header class="fixed-header bg-white shadow-sm p-4 flex justify-between items-center border-b border-gray-200">
                <div class="flex items-center space-x-3">
                    <h2 class="text-xl font-extrabold text-gray-800">
                        <?php 
                            if ($current_tab === 'dashboard') {
                                if ($dashboard_filter === 'all') echo "Business Permit Application System (BPAS)";
                                elseif ($dashboard_filter === 'approved') echo "Approved Applications (Completed)";
                                elseif ($dashboard_filter === 'declined') echo "Declined Applications (Rejected)";
                            }
                            // Fallback headers for removed workflow phases (kept for robustness)
                            elseif ($current_tab === 'new') echo "Phase 1: New Applications";
                            elseif ($current_tab === 'clearances') echo "Phase 2: Pending Clearances";
                            elseif ($current_tab === 'assessments') echo "Phase 3: For Assessment";
                            elseif ($current_tab === 'payments') echo "Phase 4: Payments & Review";
                            elseif ($current_tab === 'final_approval') echo "Phase 5: Final Approval";
                            else echo "BPLO Processing Queue";
                        ?>
                    </h2>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="flex items-center space-x-2 text-gray-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 0a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span class="text-sm font-medium">**<?php echo htmlspecialchars($loggedInUsername); ?>**</span>
                    </div>
                    
                    <a href="#" class="text-gray-500 hover:text-red-600 transition p-2 rounded-full hover:bg-red-50" title="Logout">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3v-4a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </a>
                </div>
            </header>

            <main class="flex flex-col space-y-6 p-6">

                <?php 
                // Condition to show the table: always true as the dashboard is the only focus
                $show_list_table = true;
                ?>
                
                <?php if ($show_list_table): ?>
                    <div class="bg-white rounded-xl shadow-xl p-6 border border-gray-200">
                        <h2 class="text-2xl font-extrabold text-gray-800 mb-4 border-b pb-2">
                            <?php 
                                // Title based on selected filter
                                if ($current_tab === 'dashboard') {
                                    if ($dashboard_filter === 'all') echo "All Applications Queue";
                                    elseif ($dashboard_filter === 'approved') echo "Completed / Approved Applications";
                                    elseif ($dashboard_filter === 'declined') echo "Declined / Rejected Applications";
                                }
                                // Fallback titles (shouldn't be reached if not on dashboard)
                                elseif ($current_tab === 'new') echo "Phase 1: New Applications for Verification";
                                elseif ($current_tab === 'clearances') echo "Phase 2: Applications Pending Clearances";
                                elseif ($current_tab === 'assessments') echo "Phase 3: Applications for Assessment";
                                elseif ($current_tab === 'payments') echo "Phase 4: Payments and Final Review";
                                elseif ($current_tab === 'final_approval') echo "Phase 5: Applications for Final Approval";
                                else echo "Application Queue";
                            ?>
                        </h2>
                        
                        <?php if (empty($filtered_queue)): ?>
                            <div class="text-center py-10 text-gray-500 bg-gray-50 border border-dashed rounded-lg">
                                <p class="text-xl font-semibold">No Applications in This Queue</p>
                                <p class="text-sm mt-2">The system is waiting for new submissions or for applications to move into this phase.</p>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto shadow-md rounded-lg">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-100">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application ID</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Filed</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($filtered_queue as $app): ?>
                                            <tr class="hover:bg-gray-50 <?php echo ($app['application_id'] == $selected_app_id) ? 'bg-indigo-50 border-l-4 border-indigo-500' : ''; ?>">
                                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-indigo-600"><?php echo htmlspecialchars($app['application_id']); ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($app['business_name']); ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($app['owner_first_name'] . ' ' . $app['owner_last_name']); ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('M d, Y', strtotime($app['submitted_at'])); ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <span class="px-2 py-0.5 inline-flex text-xs leading-5 rounded-full <?php echo get_status_badge_class($app['status']); ?>">
                                                        <?php echo htmlspecialchars($app['status']); ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                                    <?php 
                                                        // NOTE: Link points to Phase 1 (new) by default, but since 
                                                        // we removed the phase detail code, this link will likely 
                                                        // result in a list view with no application details loaded.
                                                        $view_link_tab = 'new';
                                                    ?>
                                                    <a href="?tab=<?php echo $view_link_tab; ?>&id=<?php echo htmlspecialchars($app['application_id']); ?>" 
                                                       class="text-indigo-600 hover:text-indigo-900 font-semibold transition duration-150 ease-in-out hover:underline">
                                                        🔍 View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; // End of conditional display for Application List Section ?>

                <?php 
                // --- 5. CONDITIONAL INCLUDE FOR PHASE-SPECIFIC CONTENT (Removed Dead Code) ---
                // Removed the entire block that loaded application details and included phase files
                ?>

            </main>
        </div>
    </div>
    
    <div id="feedback-box" class="fixed bottom-4 right-4 p-4 rounded-xl shadow-xl text-white font-semibold transition duration-300 transform translate-x-full opacity-0 z-50"></div>

    <script>
        // --- Placeholder for global functions used by included phase files (kept for basic function definition) ---
        window.showFeedback = function(message, type = 'success') {
            const feedbackBox = document.getElementById('feedback-box');
            if (!feedbackBox) return;
            // Simplified mock display logic
            feedbackBox.textContent = message;
            feedbackBox.classList.remove('bg-green-600', 'bg-red-600');
            feedbackBox.classList.add(type === 'success' ? 'bg-green-600' : 'bg-red-600');
            feedbackBox.classList.remove('translate-x-full', 'opacity-0');
            feedbackBox.classList.add('translate-x-0', 'opacity-100');
            setTimeout(() => {
                feedbackBox.classList.remove('translate-x-0', 'opacity-100');
                feedbackBox.classList.add('translate-x-full', 'opacity-0');
            }, 4000);
        };
        
        // This must be defined for the phase files' action buttons to work (kept as mock).
        window.performAction = async function(formData) {
            alert("MOCK: Action triggered. Logic must be moved into the phase-specific file script block.");
            // Phase files should override this with a full implementation.
        };
        // --- End Placeholder ---
    </script>

</body>
</html>