<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Application Dashboard - Tailwind CSS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        /* Custom colors */
        :root {
            --primary-blue: #3b82f6;
            --sidebar-bg: #f8f9fc;
            --dark-text: #1f2937;
            --light-text: #6b7280;
        }
    </style>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        .sidebar { width: 250px; transition: width 0.3s ease; }
        .sidebar.collapsed { width: 64px; }
        .page-view { display: none; }
        .active-view { display: block; }
        .summary-label { display: block; font-size: 0.8rem; font-weight: 500; color: #4b5563; margin-bottom: 2px; }
        .summary-value { display: block; font-size: 1rem; font-weight: 600; color: #1f2937; }
        /* Restore original nav blue text/icon style for non-active items */
        .menu-item:not(.active-link) .menu-icon,
        .menu-item:not(.active-link) .menu-text {
            color: #3b82f6; /* primary-blue */
        }
        /* Ensure icons inherit the color when using FontAwesome */
        .menu-item .menu-icon { display: inline-block; }
        /* When sidebar is collapsed, hide non-active labels but keep the active one visible */
        .sidebar.collapsed .menu-item .menu-text { display: none !important; }
        .sidebar.collapsed .menu-item.active-link .menu-text { display: inline-block !important; color: #ffffff !important; }
    </style>
</head>
<body class="bg-white text-dark-text min-h-screen">
    <div class="flex flex-col h-screen overflow-hidden">
        
        <header class="flex justify-between items-center px-6 py-4 bg-white border-b border-gray-200 shadow-sm z-10 h-16">
            <div class="flex items-center">
                <i class="fas fa-building text-xl text-primary-blue mr-2"></i> 
                <span class="text-xl font-bold text-primary-blue">Business Permit System</span>
            </div>
            
            <div class="hidden sm:block">
                <input type="text" placeholder="Search applications..."
                       class="w-80 p-2 border border-gray-300 rounded-md bg-sidebar-bg focus:outline-none focus:border-primary-blue focus:ring-1 focus:ring-primary-blue transition">
            </div>
            
            <div class="flex items-center space-x-4">
                <i class="fas fa-bell text-gray-500 hover:text-primary-blue cursor-pointer text-lg"></i>
                <i class="fas fa-cog text-gray-500 hover:text-primary-blue cursor-pointer text-lg"></i>
                <div class="w-8 h-8 rounded-full bg-gray-300 flex items-center justify-center overflow-hidden">
                    <img src="https://via.placeholder.com/32/cccccc/000000?text=A" alt="Admin" class="w-full h-full object-cover">
                </div>
                <a href="../shared/logout.php" title="Logout" class="text-gray-500 hover:text-primary-blue">
                    <i class="fas fa-sign-out-alt text-lg"></i>
                </a>
            </div>
        </header>

        <div class="flex flex-grow overflow-hidden">
            
            <aside id="sidebar" class="sidebar bg-sidebar-bg flex flex-col justify-between border-r border-gray-200 py-5 transition-all">
                <nav class="flex flex-col space-y-1">
                    <a href="#" class="menu-item flex items-center space-x-3 py-3 px-5 text-dark-text font-semibold hover:bg-indigo-100 hover:text-primary-blue transition active-link" data-page="dashboard">
                        <i class="fas fa-home menu-icon w-5 text-center"></i> <span class="menu-text">Dashboard</span>
                    </a>
                    <a href="#" class="menu-item flex items-center space-x-3 py-3 px-5 text-dark-text font-semibold hover:bg-indigo-100 hover:text-primary-blue transition" data-page="all-applications">
                        <i class="fas fa-clipboard-list menu-icon w-5 text-center"></i> <span class="menu-text">View Applications</span>
                    </a>
                    <a href="#" class="menu-item flex items-center space-x-3 py-3 px-5 text-dark-text font-semibold hover:bg-indigo-100 hover:text-primary-blue transition" data-page="approve-applications">
                        <i class="fas fa-check-circle menu-icon w-5 text-center"></i> <span class="menu-text">Approve Applications</span>
                    </a>
                    <a href="#" class="menu-item flex items-center space-x-3 py-3 px-5 text-dark-text font-semibold hover:bg-indigo-100 hover:text-primary-blue transition" data-page="declined-applications">
                        <i class="fas fa-times-circle menu-icon w-5 text-center"></i> <span class="menu-text">Declined Applications</span>
                    </a>
                </nav>

                <div id="collapse-btn" class="flex items-center justify-between p-4 text-sm text-light-text cursor-pointer border-t border-gray-200">
                    <span class="collapse-text">Collapse</span> 
                    <i id="collapse-icon" class="fas fa-angle-left transition-transform"></i>
                </div>
            </aside>

            <main class="content-area flex-grow p-8 bg-white overflow-y-auto">
                
                <div id="dashboard-view" class="page-view active-view">
                    <h1 class="text-3xl font-extrabold text-primary-blue mb-2">Application Dashboard Overview</h1>
                    <p class="text-lg text-gray-500 mb-8">Summary of all application statuses within the system.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-6 mb-10">
                        <div class="card bg-sidebar-bg p-5 rounded-lg shadow-md flex items-center space-x-4 hover:shadow-lg transition transform hover:-translate-y-1">
                            <i class="fas fa-cubes text-3xl text-primary-blue"></i>
                            <div>
                                <span class="block text-sm font-semibold text-light-text">Total Applications</span>
                                <span class="text-3xl font-bold text-dark-text" id="count-total">-</span>
                            </div>
                        </div>
                        <div class="card bg-sidebar-bg p-5 rounded-lg shadow-md flex items-center space-x-4 hover:shadow-lg transition transform hover:-translate-y-1">
                            <i class="fas fa-search text-3xl text-orange-500"></i>
                            <div>
                                <span class="block text-sm font-semibold text-light-text">For Verification</span>
                                <span class="text-3xl font-bold text-dark-text" id="count-verification">-</span>
                            </div>
                        </div>
                        <div class="card bg-sidebar-bg p-5 rounded-lg shadow-md flex items-center space-x-4 hover:shadow-lg transition transform hover:-translate-y-1">
                            <i class="fas fa-calculator text-3xl text-purple-600"></i>
                            <div>
                                <span class="block text-sm font-semibold text-light-text">For Assessment</span>
                                <span class="text-3xl font-bold text-dark-text" id="count-assessment">-</span>
                            </div>
                        </div>
                        <div class="card bg-sidebar-bg p-5 rounded-lg shadow-md flex items-center space-x-4 hover:shadow-lg transition transform hover:-translate-y-1">
                            <i class="fas fa-money-bill-wave text-3xl text-green-600"></i>
                            <div>
                                <span class="block text-sm font-semibold text-light-text">For Payment</span>
                                <span class="text-3xl font-bold text-dark-text" id="count-payment">-</span>
                            </div>
                        </div>
                        <div class="card bg-sidebar-bg p-5 rounded-lg shadow-md flex items-center space-x-4 hover:shadow-lg transition transform hover:-translate-y-1">
                            <i class="fas fa-file-signature text-3xl text-indigo-600"></i>
                            <div>
                                <span class="block text-sm font-semibold text-light-text">For Issuance</span>
                                <span class="text-3xl font-bold text-dark-text" id="count-issuance">-</span>
                            </div>
                        </div>
                        <div class="card bg-sidebar-bg p-5 rounded-lg shadow-md flex items-center space-x-4 hover:shadow-lg transition transform hover:-translate-y-1">
                            <i class="fas fa-stamp text-3xl text-blue-600"></i>
                            <div>
                                <span class="block text-sm font-semibold text-light-text">License Issued</span>
                                <span class="text-3xl font-bold text-dark-text" id="count-issued">-</span>
                            </div>
                        </div>
                        <div class="card bg-sidebar-bg p-5 rounded-lg shadow-md flex items-center space-x-4 hover:shadow-lg transition transform hover:-translate-y-1">
                            <i class="fas fa-ban text-3xl text-red-600"></i>
                            <div>
                                <span class="block text-sm font-semibold text-light-text">Declined</span>
                                <span class="text-3xl font-bold text-dark-text" id="count-declined">-</span>
                            </div>
                        </div>
                    </div>
                    
                    <div id="verification-detail-container" class="mt-6 hidden">
                        </div>

                    <div class="space-y-10">

                        <section>
                            <h2 class="text-2xl font-semibold text-dark-text pb-3 mb-4 border-b-2 border-orange-200">
                                <i class="fas fa-search text-orange-500 mr-2"></i> Applications For Verification 
                                <span class="text-lg text-gray-500 font-normal ml-2">(Document Review)</span>
                            </h2>
                            <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application ID</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200" id="table-verification">
                                        <tr><td colspan="5" class="py-4 text-center text-gray-400">Loading applications...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <!-- Global assessment editor container: renders below the For Verification table when Generate Fees is clicked -->
                        <div id="assessment-editor-global" class="mt-6"></div>


                        <section>
                            <h2 class="text-2xl font-semibold text-dark-text pb-3 mb-4 border-b-2 border-purple-200">
                                <i class="fas fa-calculator text-purple-600 mr-2"></i> Applications For Assessment 
                                <span class="text-lg text-gray-500 font-normal ml-2">(Fees Calculation)</span>
                            </h2>
                            <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application ID</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200" id="table-assessment">
                                        <tr><td colspan="5" class="py-4 text-center text-gray-400">Loading applications...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section>
                            <h2 class="text-2xl font-semibold text-dark-text pb-3 mb-4 border-b-2 border-green-200">
                                <i class="fas fa-money-bill-wave text-green-600 mr-2"></i> Applications For Payment 
                                <span class="text-lg text-gray-500 font-normal ml-2">(Awaiting Applicant Payment)</span>
                            </h2>
                            <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application ID</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount Due</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200" id="table-payment">
                                        <tr><td colspan="5" class="py-4 text-center text-gray-400">Loading applications...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section>
                            <h2 class="text-2xl font-semibold text-dark-text pb-3 mb-4 border-b-2 border-indigo-200">
                                <i class="fas fa-file-signature text-indigo-600 mr-2"></i> Applications For Issuance 
                                <span class="text-lg text-gray-500 font-normal ml-2">(Ready for Final Approval)</span>
                            </h2>
                            <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application ID</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200" id="table-issuance">
                                        <tr><td colspan="5" class="py-4 text-center text-gray-400">Loading applications...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                    </div>
                </div>

                <div id="all-applications-view" class="page-view">
                    <h1 class="text-3xl font-extrabold text-primary-blue mb-4">View All Applications</h1>
                    <p class="text-lg text-gray-500 mb-6">A comprehensive list of every submitted application, regardless of status.</p>

                    <div class="bg-white shadow-lg rounded-lg overflow-hidden border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Current Status</th>
                                    <th class="px-6 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200" id="table-all-applications">
                                <tr><td colspan="6" class="py-6 text-center text-gray-400">Loading all applications list...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div id="approve-applications-view" class="page-view">
                    <h1 class="text-3xl font-extrabold text-primary-blue mb-4">Approve Applications (License Issuance)</h1>
                    <p class="text-lg text-gray-500">List of applications with **'For Issuance'** status, pending final sign-off and permit printing.</p>
                </div>
                <div id="declined-applications-view" class="page-view">
                    <h1 class="text-3xl font-extrabold text-primary-blue mb-4">Declined Applications Log</h1>
                    <p class="text-lg text-gray-500 mb-6">Historical log of applications marked as 'Declined'.</p>

                    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Submitted</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200" id="table-declined">
                                <tr>
                                        <td colspan="4" class="px-6 py-4 text-center text-gray-500">Loading declined applications...</td>
                                    </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>
    
    <script>
    // Note: Removed a duplicate global `loadApplicationDetail` implementation to avoid
    // function shadowing. A single implementation is defined inside DOMContentLoaded below.
    document.addEventListener('DOMContentLoaded', () => {
        
        const API_URL = 'api_dashboard_counts.php'; // PHP API for counts and lists
        const DETAIL_API_URL = 'api_application_details.php?id='; // PHP API for single application details
        
        // Add event delegation for Review Docs buttons
        // Use `closest()` so clicks on inner elements (icons/text) still trigger the button
        document.addEventListener('click', function(e) {
            const reviewBtn = e.target.closest && e.target.closest('.btn-review-doc');
            if (reviewBtn) {
                const appId = reviewBtn.dataset.appId;
                if (appId) loadApplicationDetail(appId);
                return;
            }

            const genBtn = e.target.closest && e.target.closest('.btn-generate-fees');
            if (genBtn) {
                const appId = genBtn.dataset.appId;
                if (!appId) {
                    console.error('Generate fees clicked but no application ID found');
                    return;
                }
                try {
                    // Create container if it doesn't exist
                    let container = document.getElementById('assessment-editor-global');
                    if (!container) {
                        container = document.createElement('div');
                        container.id = 'assessment-editor-global';
                        const main = document.querySelector('main') || document.body;
                        main.appendChild(container);
                    }
                    // Show loading and render editor
                    container.innerHTML = '<div class="p-4 bg-white rounded shadow">Loading assessment editor...</div>';
                    showInlineAssessmentEditorGlobal(appId);
                } catch (err) {
                    console.error('Failed to initialize assessment editor:', err);
                    alert('Error initializing assessment editor. Please try again.');
                }
                return;
            }
        });
        
        const DOM = {
            menuItems: document.querySelectorAll('.menu-item'),
            pageViews: document.querySelectorAll('.page-view'),
            sidebar: document.getElementById('sidebar'),
            collapseBtn: document.getElementById('collapse-btn'),
            collapseIcon: document.getElementById('collapse-icon'),
            collapseText: document.querySelector('.collapse-text'),
            menuTexts: document.querySelectorAll('.menu-text'),
            
            // Card elements
            countTotal: document.getElementById('count-total'),
            countVerification: document.getElementById('count-verification'),
            countAssessment: document.getElementById('count-assessment'),
            countPayment: document.getElementById('count-payment'),
            countIssuance: document.getElementById('count-issuance'),
            countIssued: document.getElementById('count-issued'),
            countDeclined: document.getElementById('count-declined'),

            // Table body elements
            tableVerification: document.getElementById('table-verification'),
            tableAssessment: document.getElementById('table-assessment'),
            tablePayment: document.getElementById('table-payment'),
            tableIssuance: document.getElementById('table-issuance'),
            tableAllApplications: document.getElementById('table-all-applications'),
            tableDeclined: document.getElementById('table-declined'),
            
            // Detail container
            detailContainer: document.getElementById('verification-detail-container'), // NEW
        };
        
        // --- UTILITY/HELPER FUNCTIONS ---

        function getVerificationBadgeClass(status) {
            if (status === 'Verified_Complete') return 'bg-green-200 text-green-800';
            if (status === 'Rejected_Invalid') return 'bg-red-200 text-red-800';
            return 'bg-yellow-200 text-yellow-800'; // Pending_Review
        }

        function formatAddress(data, prefix) {
            const parts = [];
            // Dynamically construct address based on field prefixes (e.g., 'owner_', 'lessor_')
            const fields = ['house_bldg_no', 'unit_no', 'building_name', 'street', 'subdivision', 'barangay', 'city_municipality', 'province'];
            fields.forEach(field => {
                const key = prefix + field;
                if (data[key]) {
                    parts.push(data[key]);
                }
            });
            return parts.join(', ');
        }
        
        // --- TABLE ROW GENERATOR (REVISED for onclick) ---

        function createTableRow(application, stage) {
            const isPayment = stage === 'payment';
            const isAll = stage === 'all';
            const isDeclined = stage === 'declined';
            const isActionable = (stage === 'verification' || stage === 'assessment' || stage === 'issuance'); // Enable buttons for workflow stages
            
            const amountDue = isPayment ? (application.total_amount_due ? `₱${parseFloat(application.total_amount_due).toFixed(2)}` : '') : '';
            const submittedDate = application.submitted_at ? new Date(application.submitted_at).toLocaleDateString() : 'N/A';
            const applicantName = application.owner_first_name ? `${application.owner_first_name} ${application.owner_last_name}` : 'N/A';

            let actionText, actionColor;
            if (stage === 'verification') { actionText = 'Review Docs'; actionColor = 'bg-orange-500 hover:bg-orange-600'; } 
            else if (stage === 'assessment') { actionText = 'Generate Fees'; actionColor = 'bg-purple-600 hover:bg-purple-700'; } 
            else if (stage === 'payment') { actionText = 'Mark Paid'; actionColor = 'bg-green-600 hover:bg-green-700'; } 
            else if (stage === 'issuance') { actionText = 'Issue Permit'; actionColor = 'bg-indigo-600 hover:bg-indigo-700'; } 
            else if (stage === 'issued') { actionText = 'View Certificate'; actionColor = 'bg-blue-600 hover:bg-blue-700'; }
            else if (isDeclined) { actionText = 'View Details'; actionColor = 'text-red-600 hover:text-red-800'; }
            else if (isAll) { actionText = 'View Details'; actionColor = 'text-primary-blue hover:text-indigo-900'; }
            
            // Determine Button HTML (Use button for dashboard actions, <a> for general view/nav)
            let actionHtml;
            if (stage === 'verification') { 
                actionHtml = `<button data-app-id="${application.application_id}" class="btn-review-doc inline-flex items-center px-3 py-1 border border-transparent text-xs leading-4 font-medium rounded-full text-white ${actionColor} focus:outline-none transition ease-in-out duration-150">${actionText}</button>`;
            } else if (stage === 'assessment') {
                // For assessment stage, open inline fee generator instead of navigating away
                actionHtml = `<button data-app-id="${application.application_id}" class="btn-generate-fees inline-flex items-center px-3 py-1 border border-transparent text-xs leading-4 font-medium rounded-full text-white ${actionColor} focus:outline-none transition ease-in-out duration-150">${actionText}</button>`;
            } else {
                // Link for other stages (Payment, Issuance, All)
                actionHtml = `<a href="view_application.php?id=${application.application_id}" class="inline-flex items-center px-3 py-1 border border-transparent text-xs leading-4 font-medium rounded-full ${isAll ? actionColor : 'text-white ' + actionColor} focus:outline-none transition ease-in-out duration-150">${actionText}</a>`;
            }


            // Status badge logic for ALL applications table
            let statusBadgeHtml = '';
            if (isAll) {
                const status = application.status;
                let statusColorClass;
                if (status === 'For Verification') statusColorClass = 'bg-yellow-100 text-yellow-800';
                // ... (other status colors) ...
                else statusColorClass = 'bg-gray-100 text-gray-800';
                statusBadgeHtml = `<td class="px-6 py-4 whitespace-nowrap text-sm"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${statusColorClass}">${status}</span></td>`;
            }

            // Construct the row HTML
            // For declined applications we only show basic columns (no actions, no declined date)
            if (isDeclined) {
                return `
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${application.application_id}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${application.business_name}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${applicantName}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${submittedDate}</td>
                    </tr>
                `;
            }

            // Default row for other stages (keeps previous behavior)
            return `
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${application.application_id}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${application.business_name}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${applicantName}</td>
                    
                    ${isPayment ? `<td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">${amountDue}</td>` : ''}
                    
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${submittedDate}</td>
                    
                    ${statusBadgeHtml}
                    
                    <td class="px-6 py-4 whitespace-nowrap ${isAll ? 'text-right' : 'text-center'} text-sm font-medium">
                        ${actionHtml}
                    </td>
                </tr>
            `;
        }

        function renderTableData(dataArray, tableElement, stage) {
            if (!tableElement) return;
            let colspan;
            if (stage === 'payment' || stage === 'all') colspan = 6;
            else if (stage === 'declined') colspan = 4;
            else colspan = 5;

            if (dataArray && dataArray.length > 0) {
                tableElement.innerHTML = dataArray.map(app => createTableRow(app, stage)).join('');
            } else {
                let message = 'No applications currently in this stage.';
                if (stage === 'all') message = 'No applications have been submitted yet.';
                
                tableElement.innerHTML = `<tr><td colspan="${colspan}" class="py-4 text-center text-gray-400">${message}</td></tr>`;
            }
        }
        
        // --- DETAIL VIEW RENDERING FUNCTION ---

        function renderDetailView(appData) {
            const p1 = appData.part1_data;
            const p2 = appData.part2_data;
            const docs = appData.document_summary;
            
            const ownerAddress = formatAddress(p1, 'owner_');
            const bizAddress = formatAddress(p2, 'biz_'); // Assuming biz keys are x_biz in DB
            
            let lessorDetails = 'N/A';
            if (p2.is_rented === 'yes') {
                const lessorAddress = formatAddress(p2, 'lessor_');
                lessorDetails = `${p2.lessor_full_name ?? 'N/A'} - ${lessorAddress}`;
            }

            // --- Start HTML Template ---
            return `
                <div class="bg-gray-50 p-6 rounded-xl shadow-inner mb-6 border border-gray-200">
                    <h3 class="text-xl font-bold mb-4 text-indigo-700 data-section-header">Application Data Review (#${p1.application_id})</h3>

                    <div class="mb-6 border-b pb-4">
                        <h4 class="text-lg font-bold text-gray-800 mb-3">Part 1: Application and Owner's Information</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="summary-item col-span-2">
                                <span class="summary-label">Owner Name</span>
                                <span class="summary-value">${p1.owner_first_name} ${p1.owner_middle_name || ''} ${p1.owner_last_name} ${p1.owner_extension_name || ''}</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Application Type</span>
                                <span class="summary-value">${p1.type_of_application ?? 'N/A'}</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Mode of Payment</span>
                                <span class="summary-value">${p1.mode_of_payment ?? 'N/A'}</span>
                            </div>
                            <div class="summary-item col-span-4">
                                <span class="summary-label">Owner's Address</span>
                                <span class="summary-value">${ownerAddress}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-6 border-b pt-4 pb-4">
                        <h4 class="text-lg font-bold text-gray-800 mb-3">Part 2: Business Information</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="summary-item col-span-2">
                                <span class="summary-label">Business Name / Trade Name</span>
                                <span class="summary-value">${p2.business_name ?? 'N/A'} / ${p2.trade_name ?? 'N/A'}</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Type of Ownership</span>
                                <span class="summary-value">${p2.type_of_business ? p2.type_of_business.replace('_', ' ') : 'N/A'}</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Business Area / PIN</span>
                                <span class="summary-value">${p2.business_area ?? '0'} sq m / ${p2.property_index_no ?? 'N/A'}</span>
                            </div>
                            <div class="summary-item col-span-4">
                                <span class="summary-label">Business Address (For Zoning Check)</span>
                                <span class="summary-value">${bizAddress}</span>
                            </div>
                            <div class="summary-item col-span-4">
                                <span class="summary-label">Lessor Details (Rented: ${p2.is_rented ?? 'no'})</span>
                                <span class="summary-value">${lessorDetails}</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-xl shadow-xl mt-6 border border-gray-200">
                        <h3 class="text-xl font-bold mb-4 text-indigo-700 data-section-header">Submitted Documentary Requirements</h3>
                        <p class="text-sm text-gray-600 italic mb-4">Review and verify the status of each required document before proceeding to the next phase.</p>

                        <div class="space-y-3 mb-6">
                            ${(docs || []).map(doc => {
                                const docColor = doc.verification_status === 'Verified_Complete' ? 'green' : (doc.verification_status === 'Rejected_Invalid' ? 'red' : 'yellow');
                                const badgeClass = getVerificationBadgeClass(doc.verification_status);
                                const isMissing = doc.status !== 'Uploaded'; // Assuming status field means uploaded status
                                const isVerified = doc.verification_status === 'Verified_Complete';
                                const isRejected = doc.verification_status === 'Rejected_Invalid';

                                return `
                                    <div class="flex justify-between items-center p-3 border rounded-lg transition duration-150 
                                        ${docColor === 'red' ? 'bg-red-50 hover:bg-red-100 border-red-200' : 
                                        docColor === 'green' ? 'bg-green-50 hover:bg-green-100 border-green-200' : 
                                        'bg-yellow-50 hover:bg-yellow-100 border-yellow-200'}">
                                        
                                        <div class="flex flex-col flex-grow min-w-0 pr-4">
                                            <span class="text-gray-700 font-medium">${doc.title}</span>
                                            ${isRejected ? 
                                                `<p class="text-xs text-red-600 font-semibold mt-1">
                                                    REJECTED: ${doc.rejection_reason ? doc.rejection_reason.replace('_', ' ') : 'N/A'}
                                                    <span class="font-normal block">${doc.rejection_details || ''}</span>
                                                </p>` : ''}
                                        </div>
                                        
                                        <div class="space-x-3 flex items-center flex-shrink-0">
                                            
                                            ${!isMissing ? 
                                                `<a href="${doc.filepath}" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                                    View File
                                                </a>` : `<span class="text-gray-500 text-sm font-medium">Missing File</span>`}
                                            
                                            <span class="px-2 py-0.5 rounded-full text-xs font-bold ${badgeClass}">
                                                ${doc.verification_status ? doc.verification_status.replace('_', ' ') : 'MISSING'}
                                            </span>
                                            
                                            ${!isMissing ? `
                                                ${!isVerified ? `<button 
                                                    data-app-id="${p1.application_id}"
                                                    data-doc-type="${doc.type}" 
                                                    data-action="verify_doc" 
                                                    class="btn-verify-doc bg-green-500 hover:bg-green-600 text-white text-xs font-semibold py-1 px-3 rounded-lg transition duration-150">
                                                    Verify
                                                </button>` : ''}

                                                ${!isRejected ? `<button 
                                                    data-app-id="${p1.application_id}"
                                                    data-doc-type="${doc.type}" 
                                                    data-action="reject_doc" 
                                                    class="btn-reject-doc bg-red-500 hover:bg-red-600 text-white text-xs font-semibold py-1 px-3 rounded-lg transition duration-150">
                                                    Reject
                                                </button>` : ''}
                                                
                                            ` : ''}
                                        </div>
                                    </div>
                                `;
                            }).join('')}
                        </div>

                        <div class="border-t pt-4 mt-6 flex justify-end space-x-3">
                            <button id="btn-decline-app" data-app-id="${p1.application_id}" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-lg transition duration-150">
                                Decline Application
                            </button>
                            <button id="btn-proceed-assessment" data-app-id="${p1.application_id}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg transition duration-150">
                                Proceed to Assessment Phase &rarr;
                            </button>
                        </div>
                        <!-- (Assessment editor removed from detail view - it is rendered below the For Verification table when Generate Fees is clicked) -->
                    </div>
                </div>
            `;
            // --- End HTML Template ---
        }

        // --- AJAX Function to Load Details ---
        
        async function loadApplicationDetail(appId) {
            const container = DOM.detailContainer;
            if (!container) return;

            // Show loading state and hide tables briefly
            container.innerHTML = `<div class="bg-gray-100 p-8 text-center text-gray-600"><i class="fas fa-spinner fa-spin mr-2"></i> Loading details for Application #${appId}...</div>`;
            container.classList.remove('hidden');

            try {
                // Fetch detailed data for the specific application
                const response = await fetch(DETAIL_API_URL + appId);
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    // Render the complex HTML view
                    container.innerHTML = renderDetailView(result.data);
                    
                    // Scroll to the new section
                    container.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    
                    // Re-attach listeners for the Verify/Reject buttons (TODO: Modal Implementation)
                    attachDetailViewListeners(appId);

                } else {
                    container.innerHTML = `<div class="bg-red-100 p-4 text-red-700">Error: ${result.message}</div>`;
                }

            } catch (error) {
                console.error('Failed to load application details:', error);
                container.innerHTML = `<div class="bg-red-100 p-4 text-red-700">Failed to load application details. Check console for API error.</div>`;
            }
        }
        
        // Event listener functions are implemented further below (single implementation kept)

        // --- UI & NAVIGATION LOGIC (omitted for brevity, assume correct) ---
        function setActiveLink(activeItem) {
            // ... (Menu and view switching logic) ...
            // Clear previous active marker
            DOM.menuItems.forEach(item => {
                item.classList.remove('bg-primary-blue', 'text-white', 'border-l-4', 'border-primary-blue', 'active-link');
                item.classList.add('hover:bg-indigo-100', 'hover:text-primary-blue');
            });

            // Mark the clicked item active and ensure its text is visible when sidebar is collapsed
            activeItem.classList.add('bg-primary-blue', 'text-white', 'border-l-4', 'border-primary-blue', 'active-link');
            activeItem.classList.remove('hover:bg-indigo-100', 'hover:text-primary-blue');

            // If sidebar is collapsed, keep the active item's label visible for clarity
            if (DOM.sidebar.classList.contains('collapsed')) {
                const label = activeItem.querySelector('.menu-text');
                if (label) label.classList.remove('hidden');
            }

            const targetPage = activeItem.getAttribute('data-page');
            DOM.pageViews.forEach(view => view.classList.remove('active-view'));
            const targetView = document.getElementById(`${targetPage}-view`);
            if (targetView) targetView.classList.add('active-view');
            
            // Hide detail container when switching views
            DOM.detailContainer.classList.add('hidden');
        }

        function toggleSidebar() {
            // ... (Sidebar toggle logic) ...
            const isCollapsed = DOM.sidebar.classList.toggle('collapsed');

            if (isCollapsed) {
                DOM.collapseIcon.classList.replace('fa-angle-left', 'fa-angle-right');
                DOM.collapseText.textContent = '';
                DOM.menuTexts.forEach(span => span.classList.add('hidden'));
                // make sure the active menu item's text remains visible when collapsed
                const activeLabel = document.querySelector('.menu-item.active-link .menu-text');
                if (activeLabel) activeLabel.classList.remove('hidden');
                DOM.menuItems.forEach(item => item.classList.replace('justify-start', 'justify-center'));
            } else {
                DOM.collapseIcon.classList.replace('fa-angle-right', 'fa-angle-left');
                DOM.collapseText.textContent = 'Collapse';
                DOM.menuTexts.forEach(span => span.classList.remove('hidden'));
                DOM.menuItems.forEach(item => item.classList.replace('justify-center', 'justify-start'));
            }
        }
        
        // --- DATA FETCHING (Same as previous response) ---
        async function loadDashboardData() {
            // ... (Data fetch, card update, and table rendering logic) ...
             [DOM.countTotal, DOM.countVerification, DOM.countAssessment, DOM.countPayment, DOM.countIssuance, DOM.countIssued, DOM.countDeclined].forEach(el => {
                if (el) el.textContent = '...';
            });
            [DOM.tableVerification, DOM.tableAssessment, DOM.tablePayment, DOM.tableIssuance, DOM.tableAllApplications].forEach(el => {
                if (el) el.innerHTML = '<tr><td colspan="6" class="py-4 text-center text-gray-400">Loading data...</td></tr>';
            });

            try {
                const response = await fetch(API_URL);
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                const result = await response.json();
                if (result.status === 'error') throw new Error(result.message);

                const counts = result.data.counts || {};
                const tables = result.data.tables || {}; 

                // 1. UPDATE CARD VALUES (COUNTS)
                if (DOM.countTotal) DOM.countTotal.textContent = counts.total_applications || '0';
                if (DOM.countVerification) DOM.countVerification.textContent = counts.for_verification || '0';
                if (DOM.countAssessment) DOM.countAssessment.textContent = counts.for_assessment || '0';
                if (DOM.countPayment) DOM.countPayment.textContent = counts.for_payment || '0'; 
                if (DOM.countIssuance) DOM.countIssuance.textContent = counts.for_issuance || '0';
                if (DOM.countIssued) DOM.countIssued.textContent = counts.license_issued || '0';
                if (DOM.countDeclined) DOM.countDeclined.textContent = counts.declined_applications || '0';

                // 2. RENDER TABLES
                renderTableData(tables.verification_list, DOM.tableVerification, 'verification');
                renderTableData(tables.assessment_list, DOM.tableAssessment, 'assessment');
                renderTableData(tables.payment_list, DOM.tablePayment, 'payment');
                renderTableData(tables.issuance_list, DOM.tableIssuance, 'issuance');
                renderTableData(tables.all_applications_list, DOM.tableAllApplications, 'all');
                renderTableData(tables.declined_list, DOM.tableDeclined, 'declined');

                // Clear any global assessment editor when reloading dashboard (avoid stale editors)
                const globalEditor = document.getElementById('assessment-editor-global');
                if (globalEditor) globalEditor.innerHTML = '';

            } catch (error) {
                console.error('Error fetching dashboard data:', error);
                
                [DOM.countTotal, DOM.countVerification, DOM.countAssessment, DOM.countPayment, DOM.countIssuance, DOM.countIssued, DOM.countDeclined].forEach(el => {
                    if (el) el.textContent = 'ERR';
                });
                
                const errMsg = '<tr><td colspan="6" class="py-4 text-center text-red-500">Failed to load data. Check console (F12) for errors.</td></tr>';
                if (DOM.tableVerification) DOM.tableVerification.innerHTML = errMsg;
                if (DOM.tableAssessment) DOM.tableAssessment.innerHTML = errMsg;
                if (DOM.tablePayment) DOM.tablePayment.innerHTML = errMsg;
                if (DOM.tableIssuance) DOM.tableIssuance.innerHTML = errMsg;
                if (DOM.tableAllApplications) DOM.tableAllApplications.innerHTML = '<tr><td colspan="6" class="py-4 text-center text-red-500">Failed to load data. Check console (F12) for errors.</td></tr>';
            }
        }

        // --- INITIALIZATION ---

        // 1. Set initial active link and layout classes
        DOM.menuItems.forEach(item => {
            if (item.getAttribute('data-page') === 'dashboard') {
                setActiveLink(item);
            }
            item.classList.add('justify-start');
        });

        // 2. Attach Event Listeners
        DOM.menuItems.forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                setActiveLink(item);
            });
        });

        if (DOM.collapseBtn) DOM.collapseBtn.addEventListener('click', toggleSidebar);
        
        // 3. Load live data on page load
        loadDashboardData();

        function attachDetailViewListeners(appId) {
            const docContainer = document.getElementById('verification-detail-container');

            // Helper function to send the AJAX request
            const sendUpdate = async (docType, action, reason = null, details = null) => {
                const formData = new FormData();
                formData.append('app_id', appId);
                formData.append('doc_type', docType);
                formData.append('action', action);
                formData.append('status', action === 'verify' ? 'Verified_Complete' : 'Rejected_Invalid');
                if (reason) formData.append('reason', reason);
                if (details) formData.append('details', details);

                try {
                    const response = await fetch('review_docs.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.status === 'success') {
                        // Close modal if open
                        closeDocActionModal();
                        // Re-fetch the entire detailed view to refresh the badges and buttons
                        loadApplicationDetail(appId);
                        // Also refresh the main dashboard counts/tables
                        loadDashboardData();
                    } else {
                        alert(`Error: ${result.message}`);
                    }
                } catch (error) {
                    console.error('AJAX Update Error:', error);
                    alert('A network error occurred while updating the document status.');
                }
            };

            // Open modal for verify/reject actions
            const openDocActionModal = (action, docType) => {
                const modal = document.getElementById('doc-action-modal');
                if (!modal) return;
                modal.dataset.docType = docType;
                modal.dataset.action = action;

                // Set title and defaults
                const title = document.getElementById('doc-action-modal-title');
                const verifyMessage = document.getElementById('doc-verify-message');
                const reasonRow = document.getElementById('doc-action-reason-row');
                const reasonSelect = document.getElementById('doc-action-reason');
                const detailsInput = document.getElementById('doc-action-details');

                title.textContent = (action === 'verify') ? `Verify document: ${docType.replace(/_/g, ' ')}` : `Reject document: ${docType.replace(/_/g, ' ')}`;
                
                // Show/hide appropriate sections based on action
                if (action === 'verify') {
                    verifyMessage.style.display = 'block';
                    reasonRow.style.display = 'none';
                } else {
                    verifyMessage.style.display = 'none';
                    reasonRow.style.display = 'block';
                    reasonSelect.value = '';
                    if (detailsInput) detailsInput.value = '';
                }

                document.getElementById('doc-action-backdrop').classList.remove('hidden');
                modal.classList.remove('hidden');
            };

            const closeDocActionModal = () => {
                const modal = document.getElementById('doc-action-modal');
                if (!modal) return;
                modal.classList.add('hidden');
                document.getElementById('doc-action-backdrop').classList.add('hidden');
            };

            // Wire modal submit
            const modalSubmit = document.getElementById('doc-action-submit');
            if (modalSubmit) {
                modalSubmit.addEventListener('click', () => {
                    const modal = document.getElementById('doc-action-modal');
                    if (!modal) return;
                    const docType = modal.dataset.docType;
                    const action = modal.dataset.action;
                    
                    if (action === 'verify') {
                        sendUpdate(docType, action);
                    } else {
                        const reason = document.getElementById('doc-action-reason').value;
                        const details = document.getElementById('doc-action-details') ? document.getElementById('doc-action-details').value : null;
                        
                        if (!reason) {
                            alert('Please select a rejection reason');
                            return;
                        }
                        
                        sendUpdate(docType, action, reason, details);
                    }
                });
            }

            // Close modal button
            const modalClose = document.getElementById('doc-action-cancel');
            if (modalClose) modalClose.addEventListener('click', closeDocActionModal);

            // Reason select shows 'Other' details when selected
            const reasonSelect = document.getElementById('doc-action-reason');
            if (reasonSelect) {
                reasonSelect.addEventListener('change', (e) => {
                    const otherRow = document.getElementById('doc-action-other-row');
                    if (otherRow) otherRow.style.display = (e.target.value === 'Other_Specify') ? 'block' : 'none';
                });
            }

            // 1. VERIFY Button Listener -> open modal
            docContainer.querySelectorAll('.btn-verify-doc').forEach(button => {
                button.addEventListener('click', (e) => {
                    const btn = e.target.closest && e.target.closest('.btn-review-doc') || e.target.closest('.btn-verify-doc');
                    const docType = btn ? btn.dataset.docType : null;
                    if (!docType) return;
                    openDocActionModal('verify', docType);
                });
            });

            // 2. REJECT Button Listener -> open modal with reason select
            docContainer.querySelectorAll('.btn-reject-doc').forEach(button => {
                button.addEventListener('click', (e) => {
                    const btn = e.target.closest && e.target.closest('.btn-reject-doc');
                    const docType = btn ? btn.dataset.docType : null;
                    if (!docType) return;
                    openDocActionModal('reject', docType);
                });
            });

            // 3. MASTER PROCEED Button Listener (Requires all documents to be 'Verified_Complete')
            const proceedBtn = document.getElementById('btn-proceed-assessment');
            if (proceedBtn) proceedBtn.addEventListener('click', () => {
                const allVerified = docContainer.querySelectorAll('.btn-verify-doc').length === 0;

                if (!allVerified) {
                    alert('Action blocked: Not all required documents are verified.');
                    return;
                }

                // Confirm moving application to For Assessment table
                const confirmed = confirm('Are you sure you want to move this application to the For Assessment table?');
                if (!confirmed) return;

                // Call server endpoint to update status
                fetch('move_to_assessment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'app_id=' + encodeURIComponent(appId)
                }).then(r => r.json()).then(async data => {
                    if (data && data.status === 'success') {
                        alert('Application moved to For Assessment');
                        // refresh dashboard counts/tables
                        if (typeof loadDashboardData === 'function') await loadDashboardData();
                        // Open global inline assessment editor so admin can proceed to create assessment details
                        showInlineAssessmentEditorGlobal(appId);
                    } else {
                        alert('Failed to move application: ' + (data.message || 'Unknown'));
                    }
                }).catch(err => {
                    console.error(err);
                    alert('Network error while moving application to For Assessment');
                });
            });

            // Previously the inline editor rendered inside the detail view. That behavior has been removed.
            // The global editor below the For Verification table will be used instead (function implemented separately).

            // 4. MASTER DECLINE Button Listener
            const declineBtn = document.getElementById('btn-decline-app');
            if (declineBtn) declineBtn.addEventListener('click', () => {
                // Show the decline confirmation modal
                const modal = document.getElementById('decline-app-modal');
                const backdrop = document.getElementById('doc-action-backdrop');
                if (!modal) return;

                // Store the application ID in the modal's dataset
                modal.dataset.appId = appId;
                
                // Show the modal and backdrop
                backdrop.classList.remove('hidden');
                modal.classList.remove('hidden');
            });

            // Wire up the decline modal buttons
            const declineConfirmBtn = document.getElementById('decline-app-confirm');
            const declineCancelBtn = document.getElementById('decline-app-cancel');

            // Close modal function (clears entered reason)
            const closeDeclineModal = () => {
                const modal = document.getElementById('decline-app-modal');
                const backdrop = document.getElementById('doc-action-backdrop');
                if (!modal) return;
                modal.classList.add('hidden');
                backdrop.classList.add('hidden');
                // Clear any entered reason when closing
                const reasonInput = document.getElementById('decline-app-reason');
                if (reasonInput) reasonInput.value = '';
            };

            // Cancel button
            if (declineCancelBtn) {
                declineCancelBtn.addEventListener('click', closeDeclineModal);
            }

            // Confirm button (requires a reason)
            if (declineConfirmBtn) {
                declineConfirmBtn.addEventListener('click', async () => {
                    const modal = document.getElementById('decline-app-modal');
                    if (!modal || !modal.dataset.appId) return;

                    const reasonInput = document.getElementById('decline-app-reason');
                    const reason = reasonInput ? reasonInput.value.trim() : '';

                    if (!reason) {
                        alert('Please provide a reason for declining this application.');
                        if (reasonInput) reasonInput.focus();
                        return;
                    }

                    if (reason.length > 255) {
                        alert('Reason is too long (max 255 characters). Please shorten it.');
                        if (reasonInput) reasonInput.focus();
                        return;
                    }

                    try {
                        const formData = new FormData();
                        formData.append('app_id', modal.dataset.appId);
                        formData.append('declined_reason', reason);

                        const response = await fetch('decline_application.php', {
                            method: 'POST',
                            body: formData
                        });

                        const result = await response.json();

                        if (result.status === 'success') {
                            closeDeclineModal();
                            // Refresh the dashboard data
                            await loadDashboardData();
                            // Switch to Declined Applications view so user can see the moved record
                            const declinedLink = document.querySelector('.menu-item[data-page="declined-applications"]');
                            if (declinedLink && typeof setActiveLink === 'function') {
                                setActiveLink(declinedLink);
                            }

                            // Clear the detail view
                            const detailContainer = document.getElementById('verification-detail-container');
                            if (detailContainer) {
                                detailContainer.innerHTML = '';
                                detailContainer.classList.add('hidden');
                            }
                        } else {
                            alert('Error: ' + result.message);
                        }
                    } catch (error) {
                        console.error('Failed to decline application:', error);
                        alert('Failed to decline the application. Please try again.');
                    }
                });
            };

            // Assessment modal wiring
            const assessmentModal = document.getElementById('assessment-modal');
            const assessmentBackdrop = document.getElementById('doc-action-backdrop');
            const assessmentCancel = document.getElementById('assessment-cancel');
            const assessmentPreviewBtn = document.getElementById('assessment-preview-btn');
            const assessmentCreateBtn = document.getElementById('assessment-create-btn');

            if (assessmentCancel) assessmentCancel.addEventListener('click', () => {
                if (assessmentModal) assessmentModal.classList.add('hidden');
                if (assessmentBackdrop) assessmentBackdrop.classList.add('hidden');
            });

            // Preview computes and renders the 2 tables: breakdown and schedule
            if (assessmentPreviewBtn) assessmentPreviewBtn.addEventListener('click', () => {
                const appId = assessmentModal ? assessmentModal.dataset.appId : null;
                if (!appId) return alert('Application id missing');

                const fees = {
                    garbage_fee: parseFloat(document.getElementById('garbage_fee').value || 0),
                    mayors_permit_fee: parseFloat(document.getElementById('mayors_permit_fee').value || 0),
                    plate_fee: parseFloat(document.getElementById('plate_fee').value || 0),
                    sanitary_fee: parseFloat(document.getElementById('sanitary_fee').value || 0),
                    tax_due: parseFloat(document.getElementById('tax_due').value || 0),
                    interest_surcharge: parseFloat(document.getElementById('interest_surcharge').value || 0),
                    initial_penalty: parseFloat(document.getElementById('initial_penalty').value || 0)
                };

                // compute breakdown rows
                const rows = [
                    'Due and Payable to the City of Zamboanga',
                    'Garbage Fee',
                    "Mayor's Permit Fee",
                    'Plate Fee',
                    document.getElementById('assessment-modal') && document.getElementById('assessment-modal').dataset.appMode ? document.getElementById('assessment-modal').dataset.appMode : 'Periodic Fee',
                    'Sanitary Fee'
                ];

                // For simplicity map fees to rows: Garbage, Mayor, Plate, Periodic (use sanitary_fee input for periodic?), Sanitary
                // We'll create 6 item rows and then a grand total row
                const itemValues = [0, fees.garbage_fee, fees.mayors_permit_fee, fees.plate_fee, (fees.tax_due), fees.sanitary_fee];

                // Build HTML table
                let html = '<table class="min-w-full divide-y divide-gray-200"><thead><tr><th class="px-4 py-2">Particular</th><th class="px-4 py-2">Tax Due</th><th class="px-4 py-2">Interest</th><th class="px-4 py-2">Surcharge</th><th class="px-4 py-2">Total</th></tr></thead><tbody>';
                let sumTax = 0, sumInterest = 0, sumSurcharge = 0, sumTotal = 0;
                for (let i = 0; i < itemValues.length; i++) {
                    const tax = parseFloat(itemValues[i] || 0);
                    const interest = 0.00; // preview defaults
                    const surcharge = 0.00;
                    const total = parseFloat((tax + interest + surcharge).toFixed(2));
                    sumTax += tax; sumInterest += interest; sumSurcharge += surcharge; sumTotal += total;
                    html += `<tr><td class="px-4 py-2">${i===0?rows[0]:rows[i]}</td><td class="px-4 py-2">${tax.toFixed(2)}</td><td class="px-4 py-2">${interest.toFixed(2)}</td><td class="px-4 py-2">${surcharge.toFixed(2)}</td><td class="px-4 py-2">${total.toFixed(2)}</td></tr>`;
                }
                // grand total row
                html += `<tr class="font-bold bg-gray-50"><td class="px-4 py-2">Grand Total</td><td class="px-4 py-2">${sumTax.toFixed(2)}</td><td class="px-4 py-2">${sumInterest.toFixed(2)}</td><td class="px-4 py-2">${sumSurcharge.toFixed(2)}</td><td class="px-4 py-2">${sumTotal.toFixed(2)}</td></tr>`;
                html += '</tbody></table>';

                // Payment schedule table
                const mode = document.querySelector('#verification-detail-container .summary-value') ? (document.querySelector('#verification-detail-container .summary-value').textContent || 'Annual') : 'Annual';
                // Better fetch mode from modal dataset (we did not populate it earlier); attempt to call details API
                fetch('api_application_details.php?id=' + appId).then(r=>r.json()).then(res=>{
                    const appMode = (res.data && res.data.part1_data && res.data.part1_data.mode_of_payment) ? res.data.part1_data.mode_of_payment : 'Annual';
                    // compute installments
                    let installments = 1;
                    let interval = 12;
                    if (appMode === 'Semi-Annual') { installments = 2; interval = 6; }
                    if (appMode === 'Quarterly') { installments = 4; interval = 3; }
                    let paymentsHtml = '<table class="min-w-full divide-y divide-gray-200"><thead><tr><th class="px-4 py-2">Mode of Payment</th><th class="px-4 py-2">Due Date</th><th class="px-4 py-2">Amount</th></tr></thead><tbody>';
                    const grand = sumTotal;
                    const base = Math.floor((grand / installments) * 100) / 100;
                    const finalAmount = parseFloat((grand - base * (installments - 1)).toFixed(2));
                    const startInput = document.getElementById('assessment_start_date').value;
                    const start = startInput ? new Date(startInput) : new Date(Date.now() + 30*24*60*60*1000);
                    for (let i=0;i<installments;i++){
                        const due = new Date(start.getFullYear(), start.getMonth() + i*interval, start.getDate());
                        const amount = (i === installments-1) ? finalAmount : base;
                        paymentsHtml += `<tr><td class="px-4 py-2">${appMode}</td><td class="px-4 py-2">${due.toISOString().slice(0,10)}</td><td class="px-4 py-2">${amount.toFixed(2)}</td></tr>`;
                    }
                    paymentsHtml += '</tbody></table>';

                    document.getElementById('assessment-preview').innerHTML = '<div class="mb-4">'+html+'</div><div>'+paymentsHtml+'</div>';
                }).catch(err=>{
                    // fallback: just show preview without schedule
                    document.getElementById('assessment-preview').innerHTML = '<div class="mb-4">'+html+'</div><div class="text-sm text-gray-500">Could not fetch app mode for schedule preview.</div>';
                });

            });

            // Create assessment
            if (assessmentCreateBtn) assessmentCreateBtn.addEventListener('click', async () => {
                const appId = assessmentModal ? assessmentModal.dataset.appId : null;
                if (!appId) return alert('Application id missing');

                const payload = new FormData();
                payload.append('app_id', appId);
                payload.append('garbage_fee', document.getElementById('garbage_fee').value || 0);
                payload.append('mayors_permit_fee', document.getElementById('mayors_permit_fee').value || 0);
                payload.append('plate_fee', document.getElementById('plate_fee').value || 0);
                payload.append('sanitary_fee', document.getElementById('sanitary_fee').value || 0);
                payload.append('tax_due', document.getElementById('tax_due').value || 0);
                payload.append('interest_surcharge', document.getElementById('interest_surcharge').value || 0);
                payload.append('initial_penalty', document.getElementById('initial_penalty').value || 0);
                const startVal = document.getElementById('assessment_start_date').value;
                if (startVal) payload.append('start_date', startVal);

                try {
                    const res = await fetch('create_assessment.php', { method: 'POST', body: payload });
                    const data = await res.json();
                    if (data.status === 'success') {
                        // close modal and refresh
                        assessmentModal.classList.add('hidden');
                        if (assessmentBackdrop) assessmentBackdrop.classList.add('hidden');
                        await loadDashboardData();
                        alert('Assessment created successfully');
                    } else {
                        alert('Error: ' + (data.message || 'Failed to create assessment'));
                    }
                } catch (err) {
                    console.error(err);
                    alert('Network error while creating assessment');
                }
            });
        }

        // Global inline assessment editor rendered beneath the For Verification table
        async function showInlineAssessmentEditorGlobal(applicationId) {
            // Ensure we have the global container
            let container = document.getElementById('assessment-editor-global');
            if (!container) {
                container = document.createElement('div');
                container.id = 'assessment-editor-global';
                const main = document.querySelector('main') || document.body;
                main.appendChild(container);
            }

            // Show loading
            container.innerHTML = '<div class="p-4 bg-white rounded shadow">Loading assessment editor...</div>';

            try {
                // Fetch application details using the page-scoped DETAIL_API_URL (keeps paths correct when file is in /admin)
                const resp = await fetch(`${DETAIL_API_URL}${applicationId}`);
                if (!resp.ok) throw new Error('Failed to fetch application details');
                const result = await resp.json();
                if (!result || !result.data) throw new Error('Invalid API response');

                const app = result.data || {};
                const mode = app.mode_of_payment || 'Annual';
                const activities = app.business_activities || [];
                // Build a small HTML table for business activities if present
                let activitiesHtml = '';
                if (activities && activities.length > 0) {
                    // determine columns from the first activity record
                    const cols = Object.keys(activities[0]).filter(c => c !== 'application_id');
                    let thead = '<tr>' + cols.map(c => `<th class="px-2 py-1 text-left text-xs font-medium text-gray-500 uppercase">${c.replace(/_/g,' ')}</th>`).join('') + '</tr>';
                    let tbody = activities.map(act => {
                        return '<tr>' + cols.map(c => `<td class="px-2 py-1 text-sm text-gray-700">${(act[c] !== null && act[c] !== undefined) ? String(act[c]) : ''}</td>`).join('') + '</tr>';
                    }).join('');
                    activitiesHtml = `
                        <div class="mt-4">
                            <h5 class="text-sm font-semibold text-gray-700 mb-2">Business Activities</h5>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 bg-white border rounded">
                                    <thead class="bg-gray-50">${thead}</thead>
                                    <tbody>${tbody}</tbody>
                                </table>
                            </div>
                        </div>`;
                }

                // Render editor HTML (inputs have predictable ids)
                const editorHtml = `
                    <div class="bg-white p-4 rounded shadow">
                        <div class="flex items-start justify-between">
                            <h4 class="font-semibold mb-3">Assessment Editor (Application #${applicationId})</h4>
                            <div class="text-sm text-gray-500">Mode: <strong>${mode}</strong></div>
                        </div>

                        ${activitiesHtml}
                        <div class="overflow-x-auto">
                            <table id="global_fee_table_${applicationId}" class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Particular</th>
                                        <th class="px-3 py-2 text-right">Tax Due</th>
                                        <th class="px-3 py-2 text-right">Interest</th>
                                        <th class="px-3 py-2 text-right">Surcharge</th>
                                        <th class="px-3 py-2 text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr data-key="due_city">
                                        <td class="px-3 py-2">Due and Payable to the City of Zamboanga</td>
                                        <td class="px-3 py-2 text-right">&nbsp;</td>
                                        <td class="px-3 py-2 text-right">&nbsp;</td>
                                        <td class="px-3 py-2 text-right">&nbsp;</td>
                                        <td class="px-3 py-2 text-right font-bold">&nbsp;</td>
                                    </tr>
                                    <tr data-key="garbage_fee">
                                        <td class="px-3 py-2">Garbage Fee</td>
                                        <td class="px-3 py-2 text-right"><input id="global_garbage_fee_${applicationId}" class="w-24 text-right fee-input tax" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_garbage_interest_${applicationId}" class="w-20 text-right fee-input interest" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_garbage_surcharge_${applicationId}" class="w-20 text-right fee-input surcharge" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right font-bold total-cell">0.00</td>
                                    </tr>
                                    <tr data-key="mayors_permit_fee">
                                        <td class="px-3 py-2">Mayor's Permit Fee</td>
                                        <td class="px-3 py-2 text-right"><input id="global_mayors_permit_fee_${applicationId}" class="w-24 text-right fee-input tax" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_mayors_permit_interest_${applicationId}" class="w-20 text-right fee-input interest" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_mayors_permit_surcharge_${applicationId}" class="w-20 text-right fee-input surcharge" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right font-bold total-cell">0.00</td>
                                    </tr>
                                    <tr data-key="plate_fee">
                                        <td class="px-3 py-2">Plate Fee</td>
                                        <td class="px-3 py-2 text-right"><input id="global_plate_fee_${applicationId}" class="w-24 text-right fee-input tax" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_plate_interest_${applicationId}" class="w-20 text-right fee-input interest" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_plate_surcharge_${applicationId}" class="w-20 text-right fee-input surcharge" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right font-bold total-cell">0.00</td>
                                    </tr>
                                    <tr data-key="tax_due">
                                        <td class="px-3 py-2">${mode} Fee</td>
                                        <td class="px-3 py-2 text-right"><input id="global_tax_due_${applicationId}" class="w-24 text-right fee-input tax" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_tax_interest_${applicationId}" class="w-20 text-right fee-input interest" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_tax_surcharge_${applicationId}" class="w-20 text-right fee-input surcharge" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right font-bold total-cell">0.00</td>
                                    </tr>
                                    <tr data-key="sanitary_fee">
                                        <td class="px-3 py-2">Sanitary Fee</td>
                                        <td class="px-3 py-2 text-right"><input id="global_sanitary_fee_${applicationId}" class="w-24 text-right fee-input tax" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_sanitary_interest_${applicationId}" class="w-20 text-right fee-input interest" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right"><input id="global_sanitary_surcharge_${applicationId}" class="w-20 text-right fee-input surcharge" type="number" step="0.01" value="0.00"></td>
                                        <td class="px-3 py-2 text-right font-bold total-cell">0.00</td>
                                    </tr>
                                    <!-- Other Fee 1 row removed per request -->
                                    <tr class="font-bold bg-gray-50" data-key="grand_total">
                                        <td class="px-3 py-2">Grand Total</td>
                                        <td class="px-3 py-2 text-right" id="grand_tax_${applicationId}"></td>
                                        <td class="px-3 py-2 text-right" id="grand_interest_${applicationId}"></td>
                                        <td class="px-3 py-2 text-right" id="grand_surcharge_${applicationId}"></td>
                                        <td class="px-3 py-2 text-right" id="grand_total_${applicationId}">0.00</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-4 items-end">
                            <div>
                                <label class="block text-sm font-medium">Assessment Start Date</label>
                                <input id="global_assessment_start_date_${applicationId}" type="date" class="mt-1 block w-full border rounded p-2" value="${new Date().toISOString().slice(0,10)}" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2">Payment Schedule</label>
                                <div id="global_schedule_container_${applicationId}"></div>
                            </div>
                        </div>

                        <div class="mt-4 flex space-x-2">
                            <button id="global_save_${applicationId}" class="px-4 py-2 bg-gray-500 text-white rounded">Save Draft</button>
                            <button id="global_finalize_${applicationId}" class="px-4 py-2 bg-indigo-600 text-white rounded">Finalize & Move to For Payment</button>
                        </div>

                        <div id="global_preview_${applicationId}" class="mt-4"></div>
                    </div>
                `;

                container.innerHTML = editorHtml;

                // ---------------- helpers ----------------
                const recalcFees = () => {
                    const tbody = container.querySelector(`#global_fee_table_${applicationId} tbody`);
                    const rows = tbody.querySelectorAll('tr[data-key]');
                    let sumTotal = 0;
                    rows.forEach(r => {
                        const key = r.dataset.key;
                        if (key === 'due_city' || key === 'grand_total') return;
                        const tax = parseFloat((r.querySelector('.fee-input.tax')?.value || 0)) || 0;
                        const interest = parseFloat((r.querySelector('.fee-input.interest')?.value || 0)) || 0;
                        const surcharge = parseFloat((r.querySelector('.fee-input.surcharge')?.value || 0)) || 0;
                        const total = +(tax + interest + surcharge).toFixed(2);
                        const totalCell = r.querySelector('.total-cell');
                        if (totalCell) totalCell.textContent = total.toFixed(2);
                        sumTotal += total;
                    });
                    // show grand total only in Total column per request
                    container.querySelector(`#grand_tax_${applicationId}`).textContent = '';
                    container.querySelector(`#grand_interest_${applicationId}`).textContent = '';
                    container.querySelector(`#grand_surcharge_${applicationId}`).textContent = '';
                    container.querySelector(`#grand_total_${applicationId}`).textContent = sumTotal.toFixed(2);
                    return { sumTotal };
                };

                function buildSchedule() {
                    const { sumTotal } = recalcFees();
                    const startDateEl = container.querySelector(`#global_assessment_start_date_${applicationId}`);
                    const startDateStr = startDateEl?.value || new Date().toISOString().slice(0,10);

                    // Simple single-payment schedule row with editable due date (admin will set)
                    let html = '<table class="min-w-full divide-y divide-gray-200">';
                    html += '<thead><tr><th class="px-3 py-2">Mode</th><th class="px-3 py-2">Assessment Date</th><th class="px-3 py-2">Due Date</th><th class="px-3 py-2">Amount</th></tr></thead><tbody>';
                    html += `<tr>
                        <td class="px-3 py-2">${mode}</td>
                        <td class="px-3 py-2">${startDateStr}</td>
                        <td class="px-3 py-2"><input type="date" class="border rounded px-2 py-1 due-date-input" value="${startDateStr}" min="${startDateStr}"></td>
                        <td class="px-3 py-2 text-right">${sumTotal.toFixed(2)}</td>
                    </tr>`;
                    html += '</tbody></table>';
                    const containerSchedule = container.querySelector(`#global_schedule_container_${applicationId}`);
                    if (containerSchedule) containerSchedule.innerHTML = html;
                }

                // initial build and listeners
                recalcFees();
                buildSchedule();

                // event delegation inside container
                container.addEventListener('input', e => {
                    if (e.target.matches('.fee-input')) {
                        recalcFees();
                        buildSchedule();
                    }
                });

                const startDateEl = container.querySelector(`#global_assessment_start_date_${applicationId}`);
                if (startDateEl) startDateEl.addEventListener('change', buildSchedule);

                // submit helper
                async function submitAssessment(finalize) {
                    try {
                        const tbody = container.querySelector(`#global_fee_table_${applicationId} tbody`);
                        const rows = Array.from(tbody.querySelectorAll('tr[data-key]'))
                            .filter(r => r.dataset.key && r.dataset.key !== 'due_city' && r.dataset.key !== 'grand_total')
                            .map(r => ({
                                key: r.dataset.key,
                                particular: r.children[0].textContent.trim(),
                                tax: parseFloat(r.querySelector('.fee-input.tax')?.value || 0) || 0,
                                interest: parseFloat(r.querySelector('.fee-input.interest')?.value || 0) || 0,
                                surcharge: parseFloat(r.querySelector('.fee-input.surcharge')?.value || 0) || 0
                            }));

                        // read schedule rows and due dates
                        const scheduleRows = [];
                        const scheduleTable = container.querySelector(`#global_schedule_container_${applicationId}`);
                        if (scheduleTable) {
                            scheduleTable.querySelectorAll('tbody tr').forEach(tr => {
                                const dueInput = tr.querySelector('.due-date-input');
                                const due = dueInput ? dueInput.value : null;
                                const amt = parseFloat(tr.querySelectorAll('td')[3]?.textContent.replace(/,/g,'') || 0) || 0;
                                scheduleRows.push({ due_date: due, amount: amt });
                            });
                        }

                        const payload = {
                            // include both keys to be compatible with existing server handlers
                            application_id: applicationId,
                            app_id: applicationId,
                            fees: rows,
                            assessment_start_date: container.querySelector(`#global_assessment_start_date_${applicationId}`)?.value || new Date().toISOString().slice(0,10),
                            mode_of_payment: mode,
                            schedule: scheduleRows,
                            finalize: finalize ? 1 : 0
                        };

                        // Use FormData (traditional POST) so PHP $_POST is populated correctly
                        const form = new FormData();
                        form.append('app_id', applicationId);
                        // Map known fee fields from the rows array
                        const feeMap = {
                            'garbage_fee': 0,
                            'mayors_permit_fee': 0,
                            'plate_fee': 0,
                            'sanitary_fee': 0,
                            'tax_due': 0
                        };
                        let interestTotal = 0;
                        rows.forEach(r => {
                            if (feeMap.hasOwnProperty(r.key)) {
                                feeMap[r.key] = r.tax || 0; // tax field holds the main amount for that row
                            }
                            // r.interest may exist
                            interestTotal += (r.interest || 0);
                        });
                        // Append fees
                        form.append('garbage_fee', feeMap.garbage_fee || 0);
                        form.append('mayors_permit_fee', feeMap.mayors_permit_fee || 0);
                        form.append('plate_fee', feeMap.plate_fee || 0);
                        form.append('sanitary_fee', feeMap.sanitary_fee || 0);
                        form.append('tax_due', feeMap.tax_due || 0);
                        form.append('interest_surcharge', interestTotal || 0);
                        // initial_penalty not present in global editor; default to 0
                        form.append('initial_penalty', 0);
                        // start date
                        const startVal = container.querySelector(`#global_assessment_start_date_${applicationId}`)?.value;
                        if (startVal) form.append('start_date', startVal);
                        form.append('finalize', finalize ? '1' : '0');

                        const r = await fetch('create_assessment.php', { method: 'POST', body: form });
                        const data = await r.json();
                        if (data.status === 'success' || data.success) {
                            alert(finalize ? 'Assessment finalized' : 'Assessment saved');
                            if (typeof loadDashboardData === 'function') await loadDashboardData();
                            if (finalize) container.innerHTML = '';
                        } else {
                            alert('Error: ' + (data.message || 'Unable to save assessment'));
                        }
                    } catch (err) {
                        console.error('Failed to submit assessment', err);
                        alert('Network or server error while saving assessment');
                    }
                }

                // wire buttons
                const saveBtn = container.querySelector(`#global_save_${applicationId}`);
                const finalizeBtn = container.querySelector(`#global_finalize_${applicationId}`);
                if (saveBtn) saveBtn.addEventListener('click', () => submitAssessment(false));
                if (finalizeBtn) finalizeBtn.addEventListener('click', () => {
                    if (!confirm('Are you sure you want to finalize this assessment and move application to For Payment?')) return;
                    submitAssessment(true);
                });

                console.log('Assessment editor loaded for application:', applicationId);

            } catch (err) {
                console.error('Global editor load failed:', err);
                container.innerHTML = `
                    <div class="p-4 bg-white rounded shadow">
                        <div class="text-red-600">Failed to load assessment editor: ${err.message || 'Unknown error'}</div>
                        <div class="mt-2">
                            <button onclick="showInlineAssessmentEditorGlobal('${applicationId}')" class="px-4 py-2 bg-blue-500 text-white rounded">Try Again</button>
                        </div>
                    </div>`;
            }
        }
    });
    </script>
    <!-- Document Action Modal Backdrop -->
    <div id="doc-action-backdrop" class="fixed inset-0 bg-black bg-opacity-50 hidden z-40"></div>

    <!-- Document Action Modal -->
    <div id="doc-action-modal" class="fixed inset-0 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-lg mx-4">
            <div class="p-4 border-b">
                <h3 id="doc-action-modal-title" class="text-lg font-semibold">Document Action</h3>
            </div>
            <div class="p-4">
                <div id="doc-verify-message" class="text-center text-lg mb-4" style="display:none;">
                    Are you sure you want to verify this document?
                </div>
                <div id="doc-action-reason-row" style="display:none;">
                    <label class="block text-sm font-medium text-gray-700">Rejection Reason</label>
                    <select id="doc-action-reason" class="mt-1 block w-full border rounded-md p-2">
                        <option value="">-- Select reason --</option>
                        <option value="Not_Readable_Blurry">Not Readable / Blurry</option>
                        <option value="Expired_Invalid_Date">Expired / Invalid Date</option>
                        <option value="Missing_Signature">Missing Signature</option>
                        <option value="Information_Mismatch">Information Mismatch</option>
                        <option value="Incorrect_Document_Type">Incorrect Document Type</option>
                        <option value="Other_Specify">Other (Specify)</option>
                    </select>
                    <div id="doc-action-other-row" class="mt-3" style="display:none;">
                        <label class="block text-sm font-medium text-gray-700">Specify other reason</label>
                        <input id="doc-action-details" type="text" class="mt-1 block w-full border rounded-md p-2" placeholder="Provide details...">
                    </div>
                </div>
            </div>
            <div class="p-4 border-t flex justify-end space-x-2">
                <button id="doc-action-cancel" class="px-4 py-2 rounded bg-gray-200 hover:bg-gray-300">Cancel</button>
                <button id="doc-action-submit" class="px-4 py-2 rounded bg-indigo-600 text-white hover:bg-indigo-700">Submit</button>
            </div>
        </div>
    </div>

    <!-- Decline Application Modal -->
    <div id="decline-app-modal" class="fixed inset-0 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4">
            <div class="p-4 border-b">
                <h3 class="text-lg font-semibold text-red-600">Decline Application</h3>
            </div>
            <div class="p-6">
                <div class="text-center mb-4">
                    <i class="fas fa-exclamation-triangle text-4xl text-red-500 mb-4"></i>
                    <p class="text-lg font-medium text-gray-700">Are you sure you want to decline this application?</p>
                    <p class="text-sm text-gray-500 mt-2">This action cannot be undone. The application will be moved to declined status.</p>
                </div>

                <div class="mt-4">
                    <label for="decline-app-reason" class="block text-sm font-medium text-gray-700">Please state your reason for declining this application</label>
                    <textarea id="decline-app-reason" maxlength="255" rows="4" class="mt-2 block w-full border rounded-md p-2" placeholder="Provide a short reason (max 255 characters)..."></textarea>
                    <p class="text-xs text-gray-500 mt-2">The reason will be saved to the application record and visible to the applicant in their history.</p>
                </div>
            </div>
            <div class="p-4 border-t flex justify-end space-x-2">
                <button id="decline-app-cancel" class="px-4 py-2 rounded bg-gray-200 hover:bg-gray-300">Cancel</button>
                <button id="decline-app-confirm" class="px-4 py-2 rounded bg-red-600 hover:bg-red-700 text-white">Decline Application</button>
            </div>
        </div>
    </div>
    
    <!-- Assessment Modal -->
    <div id="assessment-modal" class="fixed inset-0 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-3xl mx-4">
            <div class="p-4 border-b">
                <h3 class="text-lg font-semibold text-indigo-700">Create Assessment / Fees</h3>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-sm text-gray-600">Enter fee components below. Click "Preview" to see the breakdown and payment schedule, then "Create Assessment" to save and move application to For Payment.</p>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Garbage Fee</label>
                        <input id="garbage_fee" type="number" step="0.01" class="mt-1 block w-full border rounded-md p-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Mayor's Permit Fee</label>
                        <input id="mayors_permit_fee" type="number" step="0.01" class="mt-1 block w-full border rounded-md p-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Plate Fee</label>
                        <input id="plate_fee" type="number" step="0.01" class="mt-1 block w-full border rounded-md p-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Sanitary / Inspection Fee</label>
                        <input id="sanitary_fee" type="number" step="0.01" class="mt-1 block w-full border rounded-md p-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tax Due</label>
                        <input id="tax_due" type="number" step="0.01" class="mt-1 block w-full border rounded-md p-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Interest / Surcharge</label>
                        <input id="interest_surcharge" type="number" step="0.01" class="mt-1 block w-full border rounded-md p-2" value="0.00" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Initial Penalty</label>
                        <input id="initial_penalty" type="number" step="0.01" class="mt-1 block w-full border rounded-md p-2" value="0.00" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Assessment Start Date</label>
                        <input id="assessment_start_date" type="date" class="mt-1 block w-full border rounded-md p-2" />
                    </div>
                </div>

                <div class="bg-gray-50 p-4 rounded">
                    <h4 class="font-semibold mb-2">Preview Breakdown</h4>
                    <div id="assessment-preview">No preview yet. Click Preview to compute breakdown and schedule.</div>
                </div>
            </div>
            <div class="p-4 border-t flex justify-end space-x-2">
                <button id="assessment-cancel" class="px-4 py-2 rounded bg-gray-200 hover:bg-gray-300">Cancel</button>
                <button id="assessment-preview-btn" class="px-4 py-2 rounded bg-yellow-500 hover:bg-yellow-600 text-white">Preview</button>
                <button id="assessment-create-btn" class="px-4 py-2 rounded bg-indigo-600 hover:bg-indigo-700 text-white">Create Assessment</button>
            </div>
        </div>
    </div>
</body>
</html>