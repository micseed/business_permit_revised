<?php
// application_form3.php
session_start();
// Variables for header display

require_once "../classes/application.php";
require_once "../classes/user.php"; // REVISED: Changed from applicant.php to user.php
$current_username = htmlspecialchars($_SESSION['username'] ?? 'User');

// --- RETRIEVE EXISTING DATA FOR PRE-FILLING ---
$part3_data = $_SESSION['part3_data'] ?? [];
$initial_activities_json = $part3_data['business_activities_data'] ?? '[]';
$initial_measure_pax_json = $part3_data['measure_pax_data'] ?? '[]'; // New key for conditional LOB data
$initial_document_json = $part3_data['document_data'] ?? '[]'; // New key for simulated document data


// =========================================================================
// !!! CONSOLIDATED FORM SUBMISSION HANDLER (CRITICAL) !!!
// This block processes the final data from the form's hidden fields.
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Data is SAVED to session:
    // Sanitize and store all Part 3 data from hidden inputs into the session
    $_SESSION['part3_data'] = [
        'business_activities_data' => $_POST['business_activities_data'] ?? '[]',
        'measure_pax_data' => $_POST['measure_pax_data'] ?? '[]', 
        'document_data' => $_POST['document_data'] ?? '[]', 
    ];
    
    // 2. User is redirected to Part 4, where the data is now available:
    header("Location: application_form4.php");
    exit;
}
// =========================================================================


// --- Sample Line of Business Data (15+ items) ---
$sample_lines_of_business = [
    ['code' => '47111', 'description' => 'Retail selling in groceries'],
    ['code' => '47211', 'description' => 'Retail selling of fruits and vegetables'],
    ['code' => '47311', 'description' => 'Retail selling of meat and meat products'],
    ['code' => '47411', 'description' => 'Retail selling of beverages'],
    ['code' => '47511', 'description' => 'Retail selling of bakery products'],
    ['code' => '56101', 'description' => 'Restaurants and mobile food service activities'],
    ['code' => '56301', 'description' => 'Beverage serving activities (e.g., cafes, bars)'],
    ['code' => '68101', 'description' => 'Real estate activities with owned or leased property'],
    ['code' => '69201', 'description' => 'Accounting, bookkeeping and auditing activities; tax consultancy'],
    ['code' => '70201', 'description' => 'Management consultancy activities'],
    ['code' => '71101', 'description' => 'Architectural activities'],
    ['code' => '71102', 'description' => 'Engineering activities'],
    ['code' => '85410', 'description' => 'Technical and vocational secondary education'],
    ['code' => '86201', 'description' => 'Medical and dental practice activities'],
    ['code' => '93111', 'description' => 'Fitness centres'],
    ['code' => '96021', 'description' => 'Hairdressing and other beauty treatment'],
    ['code' => '96031', 'description' => 'Funeral and related activities'],
    ['code' => '96091', 'description' => 'Other personal service activities n.e.c.']
];

$required_documents = [
    'DTI_SEC_CDA_Registration' => 'DTI/SEC/CDA Registration',
    'Barangay_Clearance' => 'Barangay Clearance',
    'Community_Tax_Certificate' => 'Community Tax Certificate (CTC)'
];

// NOTE: The previous redundant POST handler at line 52 was removed.
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Part 3: Business Activity / Requirements - Zamboanga City BPAS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f7f7f7;
        }
        .app-container {
            padding-top: 80px; 
        }
        .main-form-area {
            background-color: #ffffff;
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
        /* Table and Modal Styling */
        .table-header {
            padding: 12px 16px; 
            text-align: left;
            font-size: 0.75rem; 
            font-weight: 600;
            color: #4b5563; 
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background-color: #f3f4f6; 
        }
        .table-row {
            border-bottom: 1px solid #e5e7eb;
        }
        .table-cell {
            padding: 12px 16px; 
            white-space: nowrap;
            font-size: 0.875rem; 
            color: #6b7280; 
        }
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: none; 
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-content {
            background-color: white;
            padding: 2rem;
            border-radius: 0.5rem;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        .search-results div {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e5e7eb;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .search-results div:hover {
            background-color: #f3f4f6;
        }
        /* Editable Cell Styling for visibility */
        .table-cell-editable {
            cursor: pointer;
            font-weight: 600; 
            color: #2563eb; 
            transition: background-color 0.1s;
        }
        .table-cell-editable.active {
            background-color: #e0f2fe; /* Light blue highlight */
        }
        #edit_input_panel label {
            font-weight: 600;
            color: #4b5563;
            font-size: 0.875rem;
            display: block;
            margin-bottom: 0.25rem;
        }
        /* Error/Status Styling */
        .error-input {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 1px #ef4444 !important;
        }
        .error-text {
            color: #ef4444; 
            font-size: 0.75rem;
            margin-top: 0.25rem;
        }
        .document-pending {
            color: #f59e0b; /* yellow */
        }
        .document-uploaded {
            color: #10b981; /* green */
        }
        .form-section-error {
            border: 2px solid #ef4444 !important;
            border-radius: 0.5rem;
            padding: 1rem;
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
                    Part 3: Business Activity / Requirements
                </h3>
            </div>

            <form id="businessActivityForm" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data">
            
                <div class="flex flex-col md:flex-row p-6 md:p-8 space-y-8 md:space-y-0 md:space-x-8">

                    <div id="lob-section-container" class="w-full md:w-1/2">
                        <div class="flex justify-between items-center mb-4 border-b pb-2">
                            <div class="flex items-center text-sm font-semibold text-gray-800">
                                <svg class="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M9 10a1 1 0 011-1h.01a1 1 0 011 1v.01a1 1 0 01-1 1H10a1 1 0 01-1-1v-.01z" fill-rule="evenodd" clip-rule="evenodd"></path><path fill-rule="evenodd" d="M16 8a6 6 0 01-12 0 6 6 0 0112 0zm-7-2a1 1 0 011-1h.01a1 1 0 011 1v.01a1 1 0 01-1 1H10a1 1 0 01-1-1v-.01z" clip-rule="evenodd"></path></svg>
                                LINE OF BUSINESS & CAPITAL <span class="required-star">*</span>
                            </div>
                            <button type="button" id="add_line_of_business_btn" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold py-1 px-3 rounded-md transition duration-150">
                                Add Line of Business
                            </button>
                        </div>

                        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-3 mb-6 text-sm" role="alert">
                            <p class="font-bold">NOTE: For Business Codes, please refer to BIR Registration.</p>
                        </div>
                        
                        <div id="edit_input_panel" class="hidden">
                            <div class="flex space-x-4 items-end">
                                <div class="w-1/4">
                                    <label for="panel_input_units">Units</label>
                                    <input type="number" step="0.01" id="panel_input_units" disabled placeholder="0.00" class="w-full default-input rounded-md px-3 py-2 text-sm text-right"/>
                                </div>
                                <div class="w-1/4">
                                    <label for="panel_input_capital">Capital</label>
                                    <input type="number" step="0.01" id="panel_input_capital" disabled placeholder="0.00" class="w-full default-input rounded-md px-3 py-2 text-sm text-right"/>
                                </div>
                                <div class="w-1/4">
                                    <label for="panel_input_essential">Essential</label>
                                    <input type="number" step="0.01" id="panel_input_essential" disabled placeholder="0.00" class="w-full default-input rounded-md px-3 py-2 text-sm text-right"/>
                                </div>
                                <div class="w-1/4">
                                    <label for="panel_input_nonessential">Non-Essential</label>
                                    <input type="number" step="0.01" id="panel_input_nonessential" disabled placeholder="0.00" class="w-full default-input rounded-md px-3 py-2 text-sm text-right"/>
                                </div>
                                <button type="button" id="panel_save_btn" disabled class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-3 rounded-md transition duration-150 shadow-md flex-shrink-0 h-10">
                                    Save
                                </button>
                            </div>
                            <p id="panel_status" class="text-sm text-gray-500 mt-2">Click on a Units, Capital, Essential, or Non-Essential value to edit it.</p>
                        </div>
                        
                        <div class="overflow-x-auto shadow-md rounded-lg border mb-6">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="table-header">Code</th>
                                        <th class="table-header">Description</th>
                                        <th class="table-header w-1/12 text-right">Units</th>
                                        <th class="table-header w-1/12 text-right">Capital</th>
                                        <th class="table-header w-1/12 text-right">Essential</th>
                                        <th class="table-header w-1/12 text-right">Non-Essential</th>
                                        <th class="table-header w-1/12 text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="business_activities_table_body" class="bg-white divide-y divide-gray-200">
                                    </tbody>
                            </table>
                            <div id="no_activities_message" class="p-4 text-center text-gray-500 bg-white">No business activities added yet.</div>
                        </div>

                        <div class="flex justify-between items-center mt-8 mb-4 border-b pb-2">
                             <div class="flex items-center text-sm font-semibold text-gray-800">
                                <svg class="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 12a2 2 0 100-4 2 2 0 000 4z"></path><path fill-rule="evenodd" d="M.458 10C1.732 5.552 5.235 2 10 2s8.268 3.552 9.542 8c-1.274 4.448-4.777 8-9.542 8S1.732 14.448.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"></path></svg>
                                CONDITIONAL DETAILS (Measure/Pax)
                            </div>
                            <button type="button" id="addMeasurePaxBtn" onclick="openMeasurePaxLOBSelection()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold py-1 px-3 rounded-md transition duration-150 shadow-md">
                                + Add Measure or Pax
                            </button>
                        </div>
                        <div class="overflow-x-auto shadow-md rounded-lg border mb-6">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="table-header">Line of Business (Code)</th>
                                        <th class="table-header"># Units/Pax</th>
                                        <th class="table-header">Capacity</th>
                                        <th class="table-header">Scale Unit</th>
                                        <th class="table-header w-1/12 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="measure_pax_table_body" class="bg-white divide-y divide-gray-200">
                                    </tbody>
                            </table>
                            <div id="no_measure_pax_message" class="p-4 text-center text-gray-500 bg-white">No measure or pax details added yet.</div>
                        </div>

                    </div>

                    <div id="document-section-container" class="w-full md:w-1/2">
                        <div class="flex items-center mb-4 border-b pb-2">
                            <div class="flex items-center text-sm font-semibold text-gray-800">
                                <svg class="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 10a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm0-3a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm0-3a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1z" clip-rule="evenodd"></path></svg>
                                DOCUMENTARY REQUIREMENTS <span class="required-star">*</span>
                            </div>
                        </div>

                        <div class="overflow-x-auto shadow-md rounded-lg border mb-6">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="table-header">Document Title</th>
                                        <th class="table-header w-1/6 text-center">Status</th>
                                        <th class="table-header w-1/3">Filename</th>
                                        <th class="table-header w-1/6 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="document_table_body" class="bg-white divide-y divide-gray-200">
                                    </tbody>
                            </table>
                        </div>

                        <div class="space-y-4">
                            <div class="border border-gray-200 p-4 rounded-lg bg-white shadow-sm">
                                <h4 class="text-sm font-bold text-gray-800 mb-3 border-b pb-2">Upload Required Document</h4>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="document_type_select">Document Title <span class="required-star">*</span></label>
                                    <select id="document_type_select" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500" required>
                                        <option value="">Select Document Title</option>
                                        <?php foreach ($required_documents as $key => $title): ?>
                                            <option value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($title); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p id="doc_error_message" class="error-text hidden">Please select a document type.</p>
                                </div>
                                
                                <div class="mt-3">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="file_upload">Choose File</label>
                                    <input type="file" id="file_upload" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="form-input w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                    <p class="text-xs text-gray-500 mt-1">Accepted formats: PDF, DOCX, JPG, PNG (Max 5MB)</p>
                                </div>

                                <div class="mt-4 text-right">
                                    <button type="button" id="upload_file_btn" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-md transition duration-150 shadow-md">
                                        Upload File
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="business_activities_data" id="business_activities_data_input">
                <input type="hidden" name="measure_pax_data" id="measure_pax_data_input">
                <input type="hidden" name="document_data" id="document_data_input">

                <div class="flex justify-between space-x-4 pt-4 px-8 pb-4 bg-gray-50 rounded-t-none rounded-b-lg shadow-inner border-t">
                    <div class="flex space-x-4">
                        <a href="application_form2.php" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-md hover:bg-blue-700 transition shadow-lg">
                            &lt; Prev
                        </a>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-md hover:bg-blue-700 transition shadow-lg">
                            Next &gt;
                        </button>
                    </div>
                    </div>
            </form>
        </div>
    </div>
    
    <div id="measurePaxModal" class="modal">
        <div class="bg-white rounded-lg shadow-2xl overflow-hidden max-w-lg w-full m-4 z-10">
            <div class="flex justify-between items-center p-4 border-b bg-gray-50">
                <h3 class="text-xl font-bold text-gray-800">Add Measure or Pax Details</h3>
                <button onclick="closeModal('measurePaxModal')" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-6 space-y-4">
                
                <input type="hidden" id="modal_selected_lob_code">
                
                <div class="mb-4 p-2 bg-blue-50 border-l-4 border-blue-400 rounded-md">
                    <p class="text-xs font-semibold text-gray-600">LOB Code being detailed:</p>
                    <p id="modal_lob_display" class="font-bold text-sm text-gray-800">No LOB Selected</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1" for="modal_unit">Number of Unit / Pax <span class="required-star">*</span></label>
                    <input type="number" step="any" id="modal_unit" placeholder="e.g., 1 (for scale) or 50 (for pax)" class="w-full default-input rounded-md px-3 py-2 text-sm"  required>
                    <p id="modal_unit_error" class="error-text hidden">Please enter a valid number for units/pax.</p>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1" for="modal_capacity">Capacity / Max Load <span class="required-star">*</span></label>
                    <input type="text" id="modal_capacity" placeholder="e.g., 10 kg or 100 sq m" class="w-full default-input rounded-md px-3 py-2 text-sm"  required>
                    <p id="modal_capacity_error" class="error-text hidden">Capacity is required.</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1" for="modal_measure">Weighing Scale / Unit of Measure <span class="required-star">*</span></label>
                    <select id="modal_measure" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">-- Select Scale/Unit --</option>
                        <option value="kilos">Kilos (kg)</option>
                        <option value="liters">Liters (L)</option>
                        <option value="meters">Meters (m)</option>
                        <option value="pieces">Pieces</option>
                        <option value="pax">Pax (Persons)</option>
                        <option value="units">Units</option>
                    </select>
                    <p id="modal_measure_error" class="error-text hidden">Unit of Measure is required.</p>
                </div>

            </div>
            <div class="p-4 border-t bg-gray-50 flex justify-end">
                <button type="button" id="modal_save_measure_btn" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded-md transition duration-150 shadow-md">
                    Save Details
                </button>
            </div>
        </div>
    </div>

    <div id="measure_pax_lob_selection_modal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal('measure_pax_lob_selection_modal')">&times;</span>
            <h3 class="text-xl font-semibold text-gray-900 mb-4">Select Line of Business for Detail</h3>
             <div id="measure_pax_lob_results" class="search-results max-h-60 overflow-y-auto border border-gray-200 rounded-md">
                </div>
            <p id="measure_pax_lob_error" class="error-text hidden mt-2">Please add a Line of Business first.</p>
        </div>
    </div>

    <div id="line_of_business_modal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal('line_of_business_modal')">&times;</span>
            <h3 class="text-xl font-semibold text-gray-900 mb-4">Select Line of Business</h3>
            <div class="mb-4">
                <input type="text" id="line_of_business_search" placeholder="Enter Business Code or Description" class="w-full border border-gray-300 rounded-md px-4 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div id="line_of_business_results" class="search-results max-h-60 overflow-y-auto border border-gray-200 rounded-md">
                <?php foreach ($sample_lines_of_business as $lob): ?>
                    <div class="lob-item" data-code="<?php echo htmlspecialchars($lob['code']); ?>" data-description="<?php echo htmlspecialchars($lob['description']); ?>">
                        (<strong><?php echo htmlspecialchars($lob['code']); ?></strong>) <?php echo htmlspecialchars($lob['description']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>


    <script>
        // --- Modal Control Functions (Generic) ---
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('hidden');
                modal.style.display = 'flex';
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('hidden');
                modal.style.display = 'none';
                document.body.classList.remove('overflow-hidden');
            }
        }
        
        // --- Data Arrays ---
        const sampleLinesOfBusiness = <?php echo json_encode($sample_lines_of_business); ?>;
        const requiredDocuments = <?php echo json_encode($required_documents); ?>;
        const initialActivitiesJson = '<?php echo $initial_activities_json; ?>';
        const initialMeasurePaxJson = '<?php echo $initial_measure_pax_json; ?>';
        const initialDocumentJson = '<?php echo $initial_document_json; ?>';
        
        let addedBusinessActivities = []; // Financial/Capital data
        let measurePaxDetails = [];       // Conditional Measure/Pax data
        let uploadedDocuments = [];       // Document metadata

        // Initialize Data from PHP Session
        try {
            const parsedActivities = JSON.parse(initialActivitiesJson);
            if (Array.isArray(parsedActivities)) addedBusinessActivities = parsedActivities;
        } catch (e) { console.error("Error parsing initial LOB data:", e); }
        
        try {
            const parsedMeasurePax = JSON.parse(initialMeasurePaxJson);
            if (Array.isArray(parsedMeasurePax)) measurePaxDetails = parsedMeasurePax;
        } catch (e) { console.error("Error parsing initial Measure/Pax data:", e); }
        
        try {
            const parsedDocuments = JSON.parse(initialDocumentJson);
            if (Array.isArray(parsedDocuments)) uploadedDocuments = parsedDocuments;
        } catch (e) { console.error("Error parsing initial document data:", e); }


        // --- DOM Elements ---
        const lineOfBusinessSearch = document.getElementById('line_of_business_search');
        const lineOfBusinessResults = document.getElementById('line_of_business_results');
        const measurePaxLOBResults = document.getElementById('measure_pax_lob_results');
        const measurePaxLOBError = document.getElementById('measure_pax_lob_error');
        const businessActivitiesTableBody = document.getElementById('business_activities_table_body');
        const measurePaxTableBody = document.getElementById('measure_pax_table_body');
        const documentTableBody = document.getElementById('document_table_body');
        const noActivitiesMessage = document.getElementById('no_activities_message');
        const noMeasurePaxMessage = document.getElementById('no_measure_pax_message');
        const businessActivitiesDataInput = document.getElementById('business_activities_data_input'); 
        const measurePaxDataInput = document.getElementById('measure_pax_data_input');
        const documentDataInput = document.getElementById('document_data_input');
        const uploadFileBtn = document.getElementById('upload_file_btn');
        const documentTypeSelect = document.getElementById('document_type_select');
        const fileUploadInput = document.getElementById('file_upload');
        const modalSelectedLOBCode = document.getElementById('modal_selected_lob_code');
        const modalLOBDisplay = document.getElementById('modal_lob_display');
        // New elements for error highlighting
        const lobSectionContainer = document.getElementById('lob-section-container');
        const documentSectionContainer = document.getElementById('document-section-container');


        // Input Panel Elements
        const editInputPanel = document.getElementById('edit_input_panel');
        const panelInputUnits = document.getElementById('panel_input_units');
        const panelInputCapital = document.getElementById('panel_input_capital');
        const panelInputEssential = document.getElementById('panel_input_essential');
        const panelInputNonEssential = document.getElementById('panel_input_nonessential');
        const panelSaveBtn = document.getElementById('panel_save_btn');
        const panelStatus = document.getElementById('panel_status');
        
        let currentEditingRowIndex = null; 
        let currentEditingField = null;

        // --- Helper Functions ---
        function updateHiddenInputs() {
            businessActivitiesDataInput.value = JSON.stringify(addedBusinessActivities);
            measurePaxDataInput.value = JSON.stringify(measurePaxDetails);
            documentDataInput.value = JSON.stringify(uploadedDocuments);
        }

        // =========================================================================
        // !!! NEW VALIDATION FUNCTION FOR SUBMISSION !!!
        // =========================================================================
        function validateFormSubmission() {
            let isValid = true;
            let errorMessages = [];

            // 1. Line of Business Check (Must have at least one)
            if (addedBusinessActivities.length === 0) {
                errorMessages.push("You must add at least one **Line of Business**.");
                lobSectionContainer.classList.add('form-section-error');
                isValid = false;
            } else {
                lobSectionContainer.classList.remove('form-section-error');
            }

            // 2. Document Requirements Check (Must have an upload for every required type)
            const requiredDocKeys = Object.keys(requiredDocuments);
            const uploadedDocTypes = uploadedDocuments.map(doc => doc.document_type);
            const missingDocs = requiredDocKeys.filter(key => !uploadedDocTypes.includes(key));
            
            if (missingDocs.length > 0) {
                const missingTitles = missingDocs.map(key => requiredDocuments[key]).join(', ');
                errorMessages.push(`The following **Documentary Requirements** are missing: ${missingTitles}.`);
                documentSectionContainer.classList.add('form-section-error');
                isValid = false;
            } else {
                documentSectionContainer.classList.remove('form-section-error');
            }

            if (!isValid) {
                const formattedMessage = "🛑 **Please correct the following issues before proceeding:**\n\n" + 
                                         errorMessages.map(msg => `• ${msg}`).join('\n');
                alert(formattedMessage);
            }
            
            return isValid;
        }

        // --- SECTION 1: LOB Financial Data Logic ---
        
        function openLineOfBusinessModal() {
            openModal('line_of_business_modal');
            lineOfBusinessSearch.value = ''; 
            filterLineOfBusiness(); 
        }

        function filterLineOfBusiness() {
            const searchTerm = lineOfBusinessSearch.value.toLowerCase();
            lineOfBusinessResults.innerHTML = ''; 

            const filtered = sampleLinesOfBusiness.filter(lob =>
                lob.description.toLowerCase().includes(searchTerm) ||
                lob.code.toLowerCase().includes(searchTerm)
            );

            if (filtered.length > 0) {
                filtered.forEach(lob => {
                    const div = document.createElement('div');
                    div.className = 'lob-item';
                    div.dataset.code = lob.code;
                    div.dataset.description = lob.description;
                    div.innerHTML = `(<strong>${lob.code}</strong>) ${lob.description}`;
                    lineOfBusinessResults.appendChild(div);
                });
            } else {
                lineOfBusinessResults.innerHTML = '<div class="text-gray-500 p-3">No results found.</div>';
            }
        }
        
        function updateNoActivitiesMessage() {
            noActivitiesMessage.style.display = addedBusinessActivities.length === 0 ? 'block' : 'none';
            editInputPanel.classList.toggle('hidden', addedBusinessActivities.length === 0);
        }

        function renderBusinessActivitiesTable() {
            businessActivitiesTableBody.innerHTML = ''; 
            updateNoActivitiesMessage();
            if (addedBusinessActivities.length === 0) return;

            addedBusinessActivities.forEach((activity, index) => {
                const row = businessActivitiesTableBody.insertRow();
                row.dataset.index = index; 
                
                if (index === currentEditingRowIndex) {
                    row.classList.add('bg-blue-50');
                }

                row.innerHTML = `
                    <td class="py-2 px-6 font-medium text-gray-900 whitespace-nowrap">${activity.code}</td>
                    <td class="py-2 px-6">${activity.description}</td>
                    <td class="py-2 px-6 text-right table-cell-editable ${index === currentEditingRowIndex && currentEditingField === 'units' ? 'active' : ''}" data-field="units">${parseFloat(activity.units).toFixed(2)}</td>
                    <td class="py-2 px-6 text-right table-cell-editable ${index === currentEditingRowIndex && currentEditingField === 'capital' ? 'active' : ''}" data-field="capital">${parseFloat(activity.capital).toFixed(2)}</td>
                    <td class="py-2 px-6 text-right table-cell-editable ${index === currentEditingRowIndex && currentEditingField === 'essential' ? 'active' : ''}" data-field="essential">${parseFloat(activity.essential).toFixed(2)}</td>
                    <td class="py-2 px-6 text-right table-cell-editable ${index === currentEditingRowIndex && currentEditingField === 'nonEssential' ? 'active' : ''}" data-field="nonEssential">${parseFloat(activity.nonEssential).toFixed(2)}</td>
                    <td class="py-2 px-6 text-center">
                        <button type="button" class="text-red-600 hover:text-red-800 remove-activity-btn" data-index="${index}">
                            <svg class="h-5 w-5 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </td>
                `;
            });
            updateHiddenInputs(); 
            updateEditPanelState();
        }

        function updateEditPanelState() {
            if (currentEditingRowIndex === null || currentEditingRowIndex >= addedBusinessActivities.length) {
                editInputPanel.classList.remove('bg-blue-100');
                panelStatus.textContent = 'Click on a Units, Capital, Essential, or Non-Essential value to edit it.';
                panelSaveBtn.disabled = true;
                [panelInputUnits, panelInputCapital, panelInputEssential, panelInputNonEssential].forEach(input => {
                    input.value = '';
                    input.disabled = true;
                });
            } else {
                const activity = addedBusinessActivities[currentEditingRowIndex];
                editInputPanel.classList.add('bg-blue-100');
                panelStatus.textContent = `Currently editing: ${activity.description} (${activity.code})`;
                panelSaveBtn.disabled = false;
                
                panelInputUnits.value = activity.units.toFixed(2);
                panelInputCapital.value = activity.capital.toFixed(2);
                panelInputEssential.value = activity.essential.toFixed(2);
                panelInputNonEssential.value = activity.nonEssential.toFixed(2);
                
                [panelInputUnits, panelInputCapital, panelInputEssential, panelInputNonEssential].forEach(input => {
                    input.disabled = false;
                });
                
                const inputToFocus = document.getElementById(`panel_input_${currentEditingField}`);
                if (inputToFocus) {
                    inputToFocus.focus();
                }
            }
        }
        
        function handlePanelSave() {
            if (currentEditingRowIndex !== null) {
                const activity = addedBusinessActivities[currentEditingRowIndex];
                
                // Input validation (only check if inputs are numeric and non-negative)
                const units = parseFloat(panelInputUnits.value) || 0.00;
                const capital = parseFloat(panelInputCapital.value) || 0.00;
                const essential = parseFloat(panelInputEssential.value) || 0.00;
                const nonEssential = parseFloat(panelInputNonEssential.value) || 0.00;
                
                if (isNaN(units) || isNaN(capital) || isNaN(essential) || isNaN(nonEssential) || units < 0 || capital < 0 || essential < 0 || nonEssential < 0) {
                     // In a real app, use a modal message. Here, we alert.
                     alert('Error: Please enter valid, non-negative numbers for all financial fields.');
                     return;
                }

                activity.units = units;
                activity.capital = capital;
                activity.essential = essential;
                activity.nonEssential = nonEssential;
                
                currentEditingRowIndex = null;
                currentEditingField = null;

                renderBusinessActivitiesTable();
            }
        }

        // --- SECTION 2: Measure/Pax Data Logic ---
        
        // Step 1: Open selection modal
        function openMeasurePaxLOBSelection() {
            if (addedBusinessActivities.length === 0) {
                measurePaxLOBError.textContent = 'Please add at least one Line of Business before adding conditional details.';
                measurePaxLOBError.classList.remove('hidden');
                return;
            }
            
            measurePaxLOBError.classList.add('hidden');
            measurePaxLOBResults.innerHTML = '';
            
            // Render currently added LOBs for selection
            addedBusinessActivities.forEach(activity => {
                const div = document.createElement('div');
                div.className = 'lob-selection-item';
                div.dataset.code = activity.code;
                div.dataset.description = activity.description;
                
                // Check if this LOB already has details added
                const isDetailed = measurePaxDetails.some(detail => detail.code === activity.code);
                const status = isDetailed ? '<span class="text-green-600 font-semibold">(Detailed)</span>' : '';

                div.innerHTML = `(<strong>${activity.code}</strong>) ${activity.description} ${status}`;
                measurePaxLOBResults.appendChild(div);
            });
            
            openModal('measure_pax_lob_selection_modal');
        }

        // Step 2: Open detail modal after LOB is selected
        function openMeasurePaxModal(code, description) {
            // Set hidden fields
            modalSelectedLOBCode.value = code;
            modalLOBDisplay.textContent = `(${code}) ${description}`;

            // Try to pre-fill if existing
            const existingDetail = measurePaxDetails.find(detail => detail.code === code);
            
            // Clear modal inputs for new entry
            document.getElementById('modal_unit').value = existingDetail ? existingDetail.num_units_measure : '';
            document.getElementById('modal_capacity').value = existingDetail ? existingDetail.capacity : '';
            document.getElementById('modal_measure').value = existingDetail ? existingDetail.weighing_scale_unit : '';
            
            // Clear errors
            document.getElementById('modal_unit_error').classList.add('hidden');
            document.getElementById('modal_capacity_error').classList.add('hidden');
            document.getElementById('modal_measure_error').classList.add('hidden');

            openModal('measurePaxModal');
        }

        function renderMeasurePaxTable() {
            measurePaxTableBody.innerHTML = '';
            noMeasurePaxMessage.style.display = measurePaxDetails.length === 0 ? 'block' : 'none';

            measurePaxDetails.forEach((detail, index) => {
                const row = measurePaxTableBody.insertRow();
                row.innerHTML = `
                    <td class="py-2 px-6 font-medium text-gray-900">${detail.code ? `(${detail.code}) ${detail.description}` : 'N/A'}</td>
                    <td class="py-2 px-6">${detail.num_units_measure}</td>
                    <td class="py-2 px-6">${detail.capacity}</td>
                    <td class="py-2 px-6">${detail.weighing_scale_unit}</td>
                    <td class="py-2 px-6 text-center">
                        <button type="button" class="text-red-600 hover:text-red-800 remove-measure-pax-btn" data-index="${index}">
                            <svg class="h-5 w-5 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </td>
                `;
            });
            updateHiddenInputs();
        }

        document.getElementById('modal_save_measure_btn').addEventListener('click', () => {
            const unitsInput = document.getElementById('modal_unit');
            const capacityInput = document.getElementById('modal_capacity');
            const measureSelect = document.getElementById('modal_measure');
            const lobCode = document.getElementById('modal_selected_lob_code').value;
            const lobDescription = document.getElementById('modal_lob_display').textContent.split(') ')[1]; // Extract description

            let isValid = true;
            
            // Simple Validation
            if (!unitsInput.value || isNaN(parseFloat(unitsInput.value)) || parseFloat(unitsInput.value) <= 0) {
                document.getElementById('modal_unit_error').classList.remove('hidden');
                unitsInput.classList.add('error-input');
                isValid = false;
            } else {
                document.getElementById('modal_unit_error').classList.add('hidden');
                unitsInput.classList.remove('error-input');
            }
            
            if (!capacityInput.value.trim()) {
                document.getElementById('modal_capacity_error').classList.remove('hidden');
                capacityInput.classList.add('error-input');
                isValid = false;
            } else {
                document.getElementById('modal_capacity_error').classList.add('hidden');
                capacityInput.classList.remove('error-input');
            }

            if (!measureSelect.value) {
                document.getElementById('modal_measure_error').classList.remove('hidden');
                measureSelect.classList.add('error-input');
                isValid = false;
            } else {
                document.getElementById('modal_measure_error').classList.add('hidden');
                measureSelect.classList.remove('error-input');
            }

            if (!isValid) return;

            // Check if this LOB already has a measure/pax entry
            const existingIndex = measurePaxDetails.findIndex(detail => detail.code === lobCode);

            const newDetail = {
                code: lobCode,
                description: lobDescription,
                num_units_measure: unitsInput.value,
                capacity: capacityInput.value.trim(),
                weighing_scale_unit: measureSelect.value
            };

            if (existingIndex !== -1) {
                // Update existing entry
                measurePaxDetails[existingIndex] = newDetail;
            } else {
                // Add new entry
                measurePaxDetails.push(newDetail);
            }

            renderMeasurePaxTable();
            closeModal('measurePaxModal');
        });

        measurePaxTableBody.addEventListener('click', (e) => {
            if (e.target.closest('.remove-measure-pax-btn')) {
                const button = e.target.closest('.remove-measure-pax-btn');
                const index = parseInt(button.dataset.index);
                measurePaxDetails.splice(index, 1);
                renderMeasurePaxTable();
            }
        });

        // Event listener for the new LOB selection modal
        measurePaxLOBResults.addEventListener('click', (e) => {
            const lobItem = e.target.closest('.lob-selection-item');
            if (lobItem) {
                const code = lobItem.dataset.code;
                const description = lobItem.dataset.description;
                
                closeModal('measure_pax_lob_selection_modal');
                openMeasurePaxModal(code, description);
            }
        });


        // --- SECTION 3: Document Upload Logic (Simulated) ---

        function renderDocumentTable() {
            documentTableBody.innerHTML = '';
            const allDocumentTypes = Object.keys(requiredDocuments);
            const documentMap = {}; // Map current uploads for easy lookup

            uploadedDocuments.forEach(doc => {
                documentMap[doc.document_type] = doc;
            });

            allDocumentTypes.forEach(docType => {
                const row = documentTableBody.insertRow();
                const title = requiredDocuments[docType];
                
                const uploadedDoc = documentMap[docType];
                let statusIconHtml, filenameHtml, actionHtml;

                if (uploadedDoc) {
                    // Document is uploaded
                    statusIconHtml = `<svg class="h-5 w-5 mx-auto document-uploaded" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>`;
                    filenameHtml = `<span class="truncate" title="${uploadedDoc.uploaded_filename}">${uploadedDoc.uploaded_filename}</span>`;
                    actionHtml = `<button type="button" class="text-red-600 hover:text-red-800 remove-doc-btn" data-type="${docType}">
                                    <svg class="h-5 w-5 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>`;
                } else {
                    // Document is missing
                    statusIconHtml = `<svg class="h-5 w-5 mx-auto document-pending" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
                    filenameHtml = `<span class="text-red-500 italic">Required</span>`;
                    actionHtml = ``;
                }

                row.innerHTML = `
                    <td class="table-cell font-medium">${title}<span class="required-star">*</span></td>
                    <td class="table-cell text-center">${statusIconHtml}</td>
                    <td class="table-cell">${filenameHtml}</td>
                    <td class="table-cell text-center">${actionHtml}</td>
                `;
            });
            updateHiddenInputs();
        }

        uploadFileBtn.addEventListener('click', () => {
            const docType = documentTypeSelect.value;
            const file = fileUploadInput.files[0];
            const errorMessage = document.getElementById('doc_error_message');

            // Clear previous errors
            errorMessage.classList.add('hidden');
            documentTypeSelect.classList.remove('error-input');
            fileUploadInput.classList.remove('error-input');

            if (!docType) {
                errorMessage.textContent = 'Please select a document type.';
                errorMessage.classList.remove('hidden');
                documentTypeSelect.classList.add('error-input');
                return;
            }
            if (!file) {
                errorMessage.textContent = 'Please choose a file to upload.';
                errorMessage.classList.remove('hidden');
                fileUploadInput.classList.add('error-input');
                return;
            }
            
            // --- ACTUAL FILE UPLOAD VIA AJAX ---
            
            const formData = new FormData();
            formData.append('file_upload', file);
            formData.append('document_type', docType);

            // Show a temporary loading state (using alert for simplicity)
            alert('Uploading file... Please wait.');

            fetch('upload_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Success! Process the returned file metadata (filename and filepath)
                    const newDoc = {
                        document_type: result.document_type,
                        uploaded_filename: result.uploaded_filename,
                        uploaded_filepath: result.uploaded_filepath, // This is the final path
                        uploaded_at: new Date().toISOString().slice(0, 10),
                        verification_status: 'Pending_Review',
                        rejection_reason: null
                    };

                    // Remove existing document of this type before adding new one
                    uploadedDocuments = uploadedDocuments.filter(doc => doc.document_type !== newDoc.document_type);
                    uploadedDocuments.push(newDoc);

                    // Clear inputs and update table
                    documentTypeSelect.value = '';
                    fileUploadInput.value = '';
                    
                    renderDocumentTable();
                    alert(`Upload Complete! File ${newDoc.uploaded_filename} is now on the server.`);
                } else {
                    // Upload failed on the server
                    alert(`Upload Failed: ${result.message}`);
                }
            })
            .catch(error => {
                console.error('Network or Parsing Error:', error);
                alert('An error occurred during file transfer.');
            });

            // Remove existing document of this type before adding new one
            uploadedDocuments = uploadedDocuments.filter(doc => doc.document_type !== docType);
            uploadedDocuments.push(newDoc);

            // Clear inputs and update table
            documentTypeSelect.value = '';
            fileUploadInput.value = '';
            
            renderDocumentTable();
            // Display success message (using alert for simplicity in this context)
            alert(`Simulated Upload Success! File ${newDoc.uploaded_filename} recorded for ${requiredDocuments[docType]}.`);
        });

        documentTableBody.addEventListener('click', (e) => {
            if (e.target.closest('.remove-doc-btn')) {
                const button = e.target.closest('.remove-doc-btn');
                const docType = button.dataset.type;
                
                uploadedDocuments = uploadedDocuments.filter(doc => doc.document_type !== docType);
                renderDocumentTable();
            }
        });


        // --- INITIAL RENDER & EVENT ATTACHMENT ---
        document.addEventListener('DOMContentLoaded', () => {
            
            // --- ATTACH VALIDATION TO FORM SUBMIT ---
            const businessActivityForm = document.getElementById('businessActivityForm');
            businessActivityForm.addEventListener('submit', function(e) {
                // Before submission, validate LOB and Documents
                if (!validateFormSubmission()) {
                    e.preventDefault(); 
                    return;
                }
                // If validation passes, the form is allowed to submit to PHP
            });
            // ----------------------------------------
            
            // Event delegation for LOB table clicks
            businessActivitiesTableBody.addEventListener('click', (e) => {
                const targetCell = e.target.closest('.table-cell-editable');
                if (targetCell) {
                    const row = targetCell.closest('tr');
                    const index = parseInt(row.dataset.index);
                    const field = targetCell.dataset.field;

                    // If clicking the same cell, deselect
                    if (index === currentEditingRowIndex && field === currentEditingField) {
                        currentEditingRowIndex = null;
                        currentEditingField = null;
                    } else {
                        // Select new cell
                        currentEditingRowIndex = index;
                        currentEditingField = field;
                    }
                    renderBusinessActivitiesTable(); // Rerender to apply highlight and update panel
                } else if (e.target.closest('.remove-activity-btn')) {
                    const button = e.target.closest('.remove-activity-btn');
                    const index = parseInt(button.dataset.index);
                    addedBusinessActivities.splice(index, 1);
                    currentEditingRowIndex = null; // Clear editing state on deletion
                    currentEditingField = null;
                    renderBusinessActivitiesTable();
                }
            });

            // Event for LOB modal selection
            document.getElementById('line_of_business_modal').addEventListener('click', (e) => {
                const lobItem = e.target.closest('.lob-item');
                if (lobItem) {
                    const code = lobItem.dataset.code;
                    const description = lobItem.dataset.description;

                    // Check if LOB is already added
                    const isExisting = addedBusinessActivities.some(activity => activity.code === code);
                    if (isExisting) {
                        alert(`Line of Business (${code}) is already added.`);
                        return;
                    }

                    // Add new activity with default values
                    addedBusinessActivities.push({
                        code: code,
                        description: description,
                        units: 0.00,
                        capital: 0.00,
                        essential: 0.00,
                        nonEssential: 0.00
                    });

                    // Set editing state to the newly added row, focusing on Capital
                    currentEditingRowIndex = addedBusinessActivities.length - 1;
                    currentEditingField = 'capital'; 

                    renderBusinessActivitiesTable();
                    closeModal('line_of_business_modal');
                }
            });

            // Event listener for search input
            lineOfBusinessSearch.addEventListener('input', filterLineOfBusiness);

            // Event listener for add button
            document.getElementById('add_line_of_business_btn').addEventListener('click', openLineOfBusinessModal);

            // Event listener for save panel button
            panelSaveBtn.addEventListener('click', handlePanelSave);

            // Initial rendering
            renderBusinessActivitiesTable();
            renderMeasurePaxTable();
            renderDocumentTable();
        });

    </script>

</body>
</html>