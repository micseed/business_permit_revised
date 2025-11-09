<?php
// application_form.php

// Start the session to access user variables and check authentication
session_start();

require_once "../classes/application.php";
require_once "../classes/user.php"; // REVISED: Use user.php

// Variables for header display
$current_username = htmlspecialchars($_SESSION['username'] ?? 'User');

// --- RETRIEVE EXISTING DATA FOR PRE-FILLING ---
$part1_data = $_SESSION['part1_data'] ?? [];
$errors = []; // Array to hold validation errors

// Helper function to safely retrieve a value from $part1_data
function get_p1_value($key, $default = '') {
    global $part1_data;
    return htmlspecialchars($part1_data[$key] ?? $default);
}

// --- 1. Address Data (Sample Data as requested) ---

// Province list with Zamboanga del Sur included
$provinces = [
    'Zamboanga del Sur',
];

// City/Municipality list with Zamboanga City pre-selected
$cities = [
    'Zamboanga City', // Specific requirement: Zamboanga City
];

// Barangay list (specifically for Zamboanga City area, Calarian pre-selected)
$barangays = [
    'Calarian', // Specific requirement: Calarian
    'Ayala',
    'Canelar',
    'Sta. Maria',
    'Tugbungan',
    'Tetuan'
];

// Payment Modes
$payment_modes = [
    'Annual',
    'Semi-Annual',
    'Quarterly'
];

// --- 2. Form Submission Handling (UPDATED WITH VALIDATION) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Sanitize input data immediately (using the default data for session storage)
    $input_data = [
        'type_of_application' => htmlspecialchars($_POST['type_of_application'] ?? 'new'),
        'mode_of_payment' => htmlspecialchars($_POST['mode_of_payment'] ?? ''),
        'business_id_no' => htmlspecialchars(trim($_POST['business_id_no'] ?? '')),
        
        // Owner Details
        'is_registrant_owner' => htmlspecialchars($_POST['is_registrant_owner'] ?? 'off'),
        'first_name' => htmlspecialchars(trim($_POST['first_name'] ?? '')),
        'last_name' => htmlspecialchars(trim($_POST['last_name'] ?? '')),
        'middle_name' => htmlspecialchars(trim($_POST['middle_name'] ?? '')),
        'extension_name' => htmlspecialchars(trim($_POST['extension_name'] ?? '')),
        'birthday' => htmlspecialchars($_POST['birthday'] ?? ''),
        'sex' => htmlspecialchars($_POST['sex'] ?? ''),
        
        // Contact Information
        'tel_no' => htmlspecialchars(trim($_POST['tel_no'] ?? '')),
        'mobile_no' => htmlspecialchars(trim($_POST['mobile_no'] ?? '')),
        'email_address' => htmlspecialchars(trim($_POST['email_address'] ?? '')),
        
        // Owner's Address
        'house_bldg_no' => htmlspecialchars(trim($_POST['house_bldg_no'] ?? '')),
        'unit_no' => htmlspecialchars(trim($_POST['unit_no'] ?? '')),
        'building_name' => htmlspecialchars(trim($_POST['building_name'] ?? '')),
        'street' => htmlspecialchars(trim($_POST['street'] ?? '')),
        'subdivision' => htmlspecialchars(trim($_POST['subdivision'] ?? '')),
        'province' => htmlspecialchars($_POST['province'] ?? ''),
        'city_municipality' => htmlspecialchars($_POST['city_municipality'] ?? ''),
        'barangay' => htmlspecialchars($_POST['barangay'] ?? ''),
        
        // Emergency Contact Person (ECP)
        'ecp_name' => htmlspecialchars(trim($_POST['ecp_name'] ?? '')),
        'ecp_contact' => htmlspecialchars(trim($_POST['ecp_contact'] ?? '')),
        'ecp_email' => htmlspecialchars(trim($_POST['ecp_email'] ?? '')),
    ];

    // 2. Load input data back into the session data array for display
    $_SESSION['part1_data'] = $part1_data = $input_data; 
    
    // --- SERVER-SIDE VALIDATION ---

    // Application Details Validation
    if (empty($input_data['mode_of_payment'])) {
        $errors['mode_of_payment'] = 'Payment mode is required.';
    }
    if ($input_data['type_of_application'] === 'renewal' && empty($input_data['business_id_no'])) {
        $errors['business_id_no'] = 'Business ID is required for renewal.';
    }

    // Owner Details Validation
    if (empty($input_data['first_name'])) {
        $errors['first_name'] = 'First Name is required.';
    }
    if (empty($input_data['last_name'])) {
        $errors['last_name'] = 'Last Name is required.';
    }
   if (empty($input_data['birthday'])) {
        $errors['birthday'] = 'Birthday is required.';
    } elseif (strtotime($input_data['birthday']) > time()) {
        $errors['birthday'] = 'Birthday cannot be in the future.';
    } else {
        // *** NEW AGE VALIDATION LOGIC ***
        $eighteen_years_ago = new DateTime();
        $eighteen_years_ago->modify('-18 years');
        $input_birthday = new DateTime($input_data['birthday']);
        
        if ($input_birthday > $eighteen_years_ago) {
             // If the birthday is *after* the date 18 years ago, the person is under 18.
             $errors['birthday'] = 'The business owner must be 18 years old or older.';
        }
    }
    if (empty($input_data['sex'])) {
        $errors['sex'] = 'Sex is required.';
    }

    // Contact Information Validation
    if (empty($input_data['tel_no']) && empty($input_data['mobile_no'])) {
        $errors['contact_info'] = 'Either Telephone or Mobile Number is required.';
        // Apply error border to both if both are empty
        $errors['tel_no'] = true;
        $errors['mobile_no'] = true;
    }
    if (!empty($input_data['mobile_no']) && !preg_match('/^09[0-9]{9}$/', $input_data['mobile_no'])) {
        $errors['mobile_no'] = 'Invalid mobile format (e.g., 09xxxxxxxxx).';
    }
    if (empty($input_data['email_address'])) {
        $errors['email_address'] = 'Email Address is required.';
    } elseif (!filter_var($input_data['email_address'], FILTER_VALIDATE_EMAIL)) {
        $errors['email_address'] = 'Invalid email format.';
    }

    // Owner's Address Validation
    if (empty($input_data['province'])) {
        $errors['province'] = 'Province is required.';
    }
    if (empty($input_data['city_municipality'])) {
        $errors['city_municipality'] = 'City is required.';
    }
    if (empty($input_data['barangay'])) {
        $errors['barangay'] = 'Barangay is required.';
    }

    // --- END VALIDATION ---
    
    // If no errors, redirect to Part 2 on successful submission
    if (empty($errors)) {
        header("Location: application_form2.php"); 
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Permit Application - Zamboanga City BPAS</title>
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
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .required-star {
            color: #ef4444; 
        }
        .yellow-header-bg {
            background-color: #f59e0b; 
            color: #ffffff;
            font-weight: 700; 
            margin-bottom: 0;
        }
        .yellow-header-bg h3 {
            margin-bottom: 0;
        }
        .read-only-input {
            background-color: #f3f4f6; /* Tailwind gray-100 */
            cursor: not-allowed;
        }
        /* --- NEW ERROR STYLING --- */
        .error-input {
            border-color: #ef4444 !important; /* Tailwind red-500 */
            box-shadow: 0 0 0 1px #ef4444 !important;
        }
        .error-text {
            color: #ef4444; /* Tailwind red-500 */
            font-size: 0.75rem; /* text-xs */
            margin-top: 0.25rem;
        }
        /* Style for radio/checkbox groups */
        .error-group {
            border: 1px solid #ef4444;
            padding: 0.5rem;
            border-radius: 0.375rem; /* rounded-md */
        }
    </style>
</head>
<body class="antialiased">

   <!-- <nav class="bg-white shadow-sm">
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
        
        <div class="flex flex-col md:flex-row main-form-area rounded-lg p-0">
            
            <div class="w-full md:w-1/4 border-r border-gray-200"> 
                <div class="yellow-header-bg p-3 px-8 rounded-tl-lg md:rounded-tr-none"> 
                    <h3 class="text-xl">
                        Application Details
                    </h3>
                </div>
                
                <div class="p-6 md:p-8 pr-8"> 
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                    
                    <div class="mb-6">
                        <label class="block text-xs font-semibold text-gray-700 mb-1 text-gray-800 text-sm font-bold mb-2">Type of Application <span class="required-star">*</span></label>
                        <div class="flex items-center space-x-4 mt-2">
                            <label class="inline-flex items-center">
                                <input type="radio" class="form-radio text-blue-600" name="type_of_application" value="new" id="app_type_new" 
                                    <?php echo (get_p1_value('type_of_application', 'new') === 'new') ? 'checked' : ''; ?>>
                                <span class="ml-2 text-sm text-gray-700">New</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="radio" class="form-radio text-blue-600" name="type_of_application" value="renewal" id="app_type_renewal"
                                    <?php echo (get_p1_value('type_of_application') === 'renewal') ? 'checked' : ''; ?>>
                                <span class="ml-2 text-sm text-gray-700">Renewal</span>
                            </label>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="block text-xs font-semibold text-gray-700 mb-1 text-gray-800 text-sm font-bold mb-2" for="mode_of_payment">Mode of Payment <span class="required-star">*</span></label>
                        <select id="mode_of_payment" name="mode_of_payment" 
                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                <?php echo isset($errors['mode_of_payment']) ? 'error-input' : ''; ?>" 
                            required>
                            <option value="">--Select Payment Mode--</option>
                            <?php 
                            $selected_mode = get_p1_value('mode_of_payment');
                            foreach ($payment_modes as $mode): ?>
                                <option value="<?php echo htmlspecialchars($mode); ?>" 
                                    <?php echo ($selected_mode === $mode) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($mode); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['mode_of_payment'])): ?>
                            <p class="error-text"><?php echo $errors['mode_of_payment']; ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="mb-6">
                        <label class="block text-xs font-semibold text-gray-700 mb-1 text-gray-800 text-sm font-bold mb-2" for="business_id_no">Business Identification No. (For Renewal Only)</label>
                        <input type="text" id="business_id_no" name="business_id_no" 
                            value="<?php echo get_p1_value('business_id_no'); ?>"
                            placeholder="Auto-generated upon approval" 
                            class="w-full border border-gray-300 read-only-input rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                <?php echo isset($errors['business_id_no']) ? 'error-input' : ''; ?>" 
                            readonly>
                        <?php if (isset($errors['business_id_no'])): ?>
                            <p class="error-text"><?php echo $errors['business_id_no']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="w-full md:w-3/4">
                <div class="yellow-header-bg p-3 px-8 md:rounded-tr-lg">
                    <h3 class="text-xl">
                        Part 1: Taxpayer's Information
                    </h3>
                </div>
                
                <div class="p-6 md:p-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
                            
                            <div>
                                <div class="flex items-center mb-3 border-b pb-2">
                                    <div class="flex items-center text-sm font-semibold text-gray-800">
                                        <svg class="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                                        OWNER DETAILS
                                    </div>
                                    <label class="ml-auto inline-flex items-center text-sm font-medium text-gray-600">
                                        <input type="checkbox" name="is_registrant_owner" class="form-checkbox text-blue-600" 
                                            <?php echo (get_p1_value('is_registrant_owner', 'on') === 'on') ? 'checked' : ''; ?>>
                                        <span class="ml-1">Is the registrant the business owner?</span>
                                    </label>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="first_name">First Name <span class="required-star">*</span></label>
                                    <input type="text" id="first_name" name="first_name" placeholder="First Name" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                            <?php echo isset($errors['first_name']) ? 'error-input' : ''; ?>" required 
                                        value="<?php echo get_p1_value('first_name'); ?>">
                                    <?php if (isset($errors['first_name'])): ?>
                                        <p class="error-text"><?php echo $errors['first_name']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="last_name">Last Name <span class="required-star">*</span></label>
                                    <input type="text" id="last_name" name="last_name" placeholder="Last Name" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                            <?php echo isset($errors['last_name']) ? 'error-input' : ''; ?>" required 
                                        value="<?php echo get_p1_value('last_name'); ?>">
                                    <?php if (isset($errors['last_name'])): ?>
                                        <p class="error-text"><?php echo $errors['last_name']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="middle_name">Middle Name</label>
                                    <input type="text" id="middle_name" name="middle_name" placeholder="Middle Name" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('middle_name'); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="extension_name">Extension Name</label>
                                    <input type="text" id="extension_name" name="extension_name" placeholder="Extension Name" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('extension_name'); ?>">
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="birthday">Birthday <span class="required-star">*</span></label>
                                        <input type="date" id="birthday" name="birthday" placeholder="YYYY MM DD" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                                <?php echo isset($errors['birthday']) ? 'error-input' : ''; ?>" required 
                                            value="<?php echo get_p1_value('birthday'); ?>">
                                        <?php if (isset($errors['birthday'])): ?>
                                            <p class="error-text"><?php echo $errors['birthday']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Sex <span class="required-star">*</span></label>
                                        <div class="mt-2 flex space-x-4 <?php echo isset($errors['sex']) ? 'error-group' : ''; ?>">
                                            <label class="inline-flex items-center text-sm text-gray-700">
                                                <input type="radio" name="sex" value="male" 
                                                    <?php echo (get_p1_value('sex', 'male') === 'male') ? 'checked' : ''; ?>>
                                                <span class="ml-1">Male</span>
                                            </label>
                                            <label class="inline-flex items-center text-sm text-gray-700">
                                                <input type="radio" name="sex" value="female"
                                                    <?php echo (get_p1_value('sex') === 'female') ? 'checked' : ''; ?>>
                                                <span class="ml-1">Female</span>
                                            </label>
                                        </div>
                                        <?php if (isset($errors['sex'])): ?>
                                            <p class="error-text mt-1">Please select your sex.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <h3 class="text-sm font-bold text-gray-800 mb-2 mt-6">CONTACT INFORMATION</h3>
                                <?php if (isset($errors['contact_info'])): ?>
                                    <p class="error-text mb-2"><?php echo $errors['contact_info']; ?></p>
                                <?php endif; ?>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="tel_no">Tel No. <span class="required-star">*</span></label>
                                    <input type="text" id="tel_no" name="tel_no" placeholder="NA" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                            <?php echo isset($errors['tel_no']) ? 'error-input' : ''; ?>" required 
                                        value="<?php echo get_p1_value('tel_no'); ?>">
                                    <?php if (isset($errors['tel_no']) && $errors['tel_no'] !== true): ?>
                                        <p class="error-text"><?php echo $errors['tel_no']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="mobile_no">Mobile No. <span class="required-star">*</span></label>
                                    <input type="tel" id="mobile_no" name="mobile_no" placeholder="09xxxxxxxxx" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                            <?php echo isset($errors['mobile_no']) ? 'error-input' : ''; ?>" required 
                                        value="<?php echo get_p1_value('mobile_no'); ?>">
                                    <?php if (isset($errors['mobile_no']) && $errors['mobile_no'] !== true): ?>
                                        <p class="error-text"><?php echo $errors['mobile_no']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="email_address">Email Address <span class="required-star">*</span></label>
                                    <input type="email" id="email_address" name="email_address" placeholder="user@email.com" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                            <?php echo isset($errors['email_address']) ? 'error-input' : ''; ?>" required 
                                        value="<?php echo get_p1_value('email_address'); ?>">
                                    <?php if (isset($errors['email_address'])): ?>
                                        <p class="error-text"><?php echo $errors['email_address']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center mb-3 border-b pb-2">
                                    <div class="flex items-center text-sm font-semibold text-gray-800">
                                        <svg class="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M9 6a3 3 0 10-6 0v2l-1 1v4l-1 1v2h16v-2l-1-1v-4l-1-1V6a3 3 0 10-6 0h-2z" fill-rule="evenodd" clip-rule="evenodd"></path></svg>
                                        OWNER'S ADDRESS
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="house_bldg_no">House No. / Bldg. No.</label>
                                    <input type="text" id="house_bldg_no" name="house_bldg_no" placeholder="House No. / Bldg. No." class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('house_bldg_no'); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="unit_no">Unit No.</label>
                                    <input type="text" id="unit_no" name="unit_no" placeholder="Unit No." class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('unit_no'); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="building_name">Building Name</label>
                                    <input type="text" id="building_name" name="building_name" placeholder="Building Name" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('building_name'); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="street">Street</label>
                                    <input type="text" id="street" name="street" placeholder="Street" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('street'); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="subdivision">Subdivision</label>
                                    <input type="text" id="subdivision" name="subdivision" placeholder="Subdivision" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('subdivision'); ?>">
                                </div>
                                
                                <?php 
                                // Get currently selected values for dropdowns
                                $selected_province = get_p1_value('province');
                                $selected_city = get_p1_value('city_municipality');
                                $selected_barangay = get_p1_value('barangay');
                                ?>
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div class="col-span-1">
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="province">Select Province <span class="required-star">*</span></label>
                                        <select id="province" name="province" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 
                                                <?php echo isset($errors['province']) ? 'error-input' : ''; ?>" required>
                                            <option value="">Select Province</option>
                                            <?php foreach ($provinces as $province): ?>
                                                <option value="<?php echo htmlspecialchars($province); ?>" 
                                                        <?php echo ($selected_province === $province) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($province); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($errors['province'])): ?>
                                            <p class="error-text"><?php echo $errors['province']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-span-1">
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="city_municipality">Select City <span class="required-star">*</span></label>
                                        <select id="city_municipality" name="city_municipality" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500
                                                <?php echo isset($errors['city_municipality']) ? 'error-input' : ''; ?>" required>
                                            <option value="">Select City/Municipality</option>
                                            <?php foreach ($cities as $city): ?>
                                                <option value="<?php echo htmlspecialchars($city); ?>"
                                                        <?php echo ($selected_city === $city) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($city); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($errors['city_municipality'])): ?>
                                            <p class="error-text"><?php echo $errors['city_municipality']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="barangay">Barangay <span class="required-star">*</span></label>
                                    <select id="barangay" name="barangay" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500
                                            <?php echo isset($errors['barangay']) ? 'error-input' : ''; ?>" required>
                                        <option value="">Select Barangay</option>
                                        <?php foreach ($barangays as $barangay): ?>
                                            <option value="<?php echo htmlspecialchars($barangay); ?>"
                                                    <?php echo ($selected_barangay === $barangay) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($barangay); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['barangay'])): ?>
                                        <p class="error-text"><?php echo $errors['barangay']; ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <h3 class="text-sm font-bold text-gray-800 mb-2 mt-6">EMERGENCY CONTACT PERSON</h3>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="ecp_name">Name</label>
                                    <input type="text" id="ecp_name" name="ecp_name" placeholder="Name" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('ecp_name'); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="ecp_contact">Mobile No.</label>
                                    <input type="text" id="ecp_contact" name="ecp_contact" placeholder="Mobile No." class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('ecp_contact'); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="ecp_email">Email Address</label>
                                    <input type="email" id="ecp_email" name="ecp_email" placeholder="Email Address" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p1_value('ecp_email'); ?>">
                                </div>
                            </div>
                        </div>
                    
                    
                </div>
            </div>
        </div>
        
        <div class="flex justify-end space-x-4 pt-4 px-8 pb-4 bg-white rounded-t-none rounded-b-lg shadow-inner border-t">
          
            <!-- <button type="button" class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100 transition">
                Save as Draft
            </button> -->
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-md hover:bg-blue-700 transition">
                Next >
            </button>
        </div>
        </form> 
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', (event) => {
            const newRadio = document.getElementById('app_type_new');
            const renewalRadio = document.getElementById('app_type_renewal');
            const businessIdInput = document.getElementById('business_id_no');

            // Set the initial business ID value from PHP data
            // NOTE: We rely on the PHP script to pre-fill the value
            const initialBusinessId = businessIdInput.value; 

            function handleApplicationTypeChange() {
                // Determine if renewal is checked (we check input_data in PHP for persistence)
                const isRenewal = renewalRadio.checked;

                if (!isRenewal) {
                    // New Application: Field is read-only and required attribute is removed
                    businessIdInput.value = '';
                    businessIdInput.placeholder = 'Auto-generated upon approval';
                    businessIdInput.setAttribute('readonly', 'readonly');
                    businessIdInput.classList.add('read-only-input');
                    businessIdInput.removeAttribute('required');
                } else {
                    // Renewal: Applicant must provide the existing ID.
                    businessIdInput.placeholder = 'Enter your existing Business ID No.';
                    businessIdInput.removeAttribute('readonly');
                    businessIdInput.classList.remove('read-only-input');
                    businessIdInput.setAttribute('required', 'required');
                    
                    // Restore value if available (it was populated by PHP on page load)
                    if (businessIdInput.value === '') {
                        businessIdInput.value = initialBusinessId;
                    }
                }
            }

            // Attach event listeners
            newRadio.addEventListener('change', handleApplicationTypeChange);
            renewalRadio.addEventListener('change', handleApplicationTypeChange);

            // Initial call to set the correct state on page load
            handleApplicationTypeChange();
        });
    </script>

</body>
</html>