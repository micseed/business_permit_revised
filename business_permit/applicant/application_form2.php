<?php
// application_form2.php

// Start the session to access user variables and check authentication
session_start();

require_once "../classes/application.php";
require_once "../classes/user.php"; // REVISED: Use user.php

// Variables for header display
$current_username = htmlspecialchars($_SESSION['username'] ?? 'User');

// --- RETRIEVE EXISTING DATA FOR PRE-FILLING ---
$part2_data = $_SESSION['part2_data'] ?? [];
$errors = []; // Array to hold validation errors

// Helper function to safely retrieve a value from $part2_data
// NOTE: htmlspecialchars() is still called here to prevent XSS if the data 
// retrieved from session is accidentally malicious during rendering.
function get_p2_value($key, $default = '') {
    global $part2_data;
    return htmlspecialchars($part2_data[$key] ?? $default);
}

// --- 1. Address Data (Copied from application_form.php) ---
// Note: Only the Barangay list is strictly needed for the Business Address in this form's layout, 
// but including the Province/City/Barangay lists for the Lessor Address as well.

// Province list with Zamboanga del Sur included
$provinces = [
    'Zamboanga del Sur'
];

// City/Municipality list with Zamboanga City pre-selected
$cities = [
    'Zamboanga City' // Specific requirement: Zamboanga City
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

// Sample Regions for Lessor Address (since regions were requested/implied in the address structure)
$regions = [
    'Region IX (Zamboanga Peninsula)'
];

// --- 2. Form Submission Handling (UPDATED WITH VALIDATION) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Sanitize input data immediately 
    $input_data = [
        
        // BUSINESS DETAILS (Removed htmlspecialchars for names/text to prevent double encoding in Part 4 summary)
        'business_name' => trim($_POST['business_name'] ?? ''),
        'trade_name' => trim($_POST['trade_name'] ?? ''),
        'type_of_business' => trim($_POST['type_of_business'] ?? ''),
        'reg_no' => trim($_POST['reg_no'] ?? ''),
        'date_of_registration' => trim($_POST['date_of_registration'] ?? ''),
        'tax_id_no' => trim($_POST['tax_id_no'] ?? ''),
        'ctc_no' => trim($_POST['ctc_no'] ?? ''),
        'property_index_no' => trim($_POST['property_index_no'] ?? ''),
        'business_area' => filter_var($_POST['business_area'] ?? 0, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
        'no_employees' => filter_var($_POST['no_employees'] ?? 0, FILTER_SANITIZE_NUMBER_INT),
        'male_employees' => filter_var($_POST['male_employees'] ?? 0, FILTER_SANITIZE_NUMBER_INT),
        'female_employees' => filter_var($_POST['female_employees'] ?? 0, FILTER_SANITIZE_NUMBER_INT),
        'biz_tel_no' => trim($_POST['biz_tel_no'] ?? ''),
        'biz_mobile_no' => trim($_POST['biz_mobile_no'] ?? ''),
        'biz_email_address' => trim($_POST['biz_email_address'] ?? ''),
        'tax_incentive' => trim($_POST['tax_incentive'] ?? 'no'),
        'incentive_entity' => trim($_POST['incentive_entity'] ?? ''), // Conditional field
        
        // BUSINESS ADDRESS (Removed htmlspecialchars for addresses to prevent double encoding in Part 4 summary)
        'barangay_biz' => trim($_POST['barangay_biz'] ?? ''),
        'house_bldg_no_biz' => trim($_POST['house_bldg_no_biz'] ?? ''),
        'unit_no_biz' => trim($_POST['unit_no_biz'] ?? ''),
        'building_name_biz' => trim($_POST['building_name_biz'] ?? ''),
        'street_biz' => trim($_POST['street_biz'] ?? ''),
        'subdivision_biz' => trim($_POST['subdivision_biz'] ?? ''),

        // LESSOR DETAILS (Rented status)
        'is_rented' => trim($_POST['is_rented'] ?? 'no'),
        
        // LESSOR DETAILS (Conditional fields)
        'monthly_rental' => filter_var($_POST['monthly_rental'] ?? 0, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
        'rental_start_date' => trim($_POST['rental_start_date'] ?? ''),
        'lessor_full_name' => trim($_POST['lessor_full_name'] ?? ''),
        'lessor_sex' => trim($_POST['lessor_sex'] ?? ''),
        'lessor_contact' => trim($_POST['lessor_contact'] ?? ''),
        'lessor_email' => trim($_POST['lessor_email'] ?? ''),
        
        // LESSOR ADDRESS
        'lessor_region' => trim($_POST['lessor_region'] ?? ''),
        'lessor_province' => trim($_POST['lessor_province'] ?? ''),
        'lessor_city' => trim($_POST['lessor_city'] ?? ''),
        'lessor_barangay' => trim($_POST['lessor_barangay'] ?? ''),
        'lessor_house_bldg_no' => trim($_POST['lessor_house_bldg_no'] ?? ''),
        'lessor_street' => trim($_POST['lessor_street'] ?? ''),
        'lessor_subdivision' => trim($_POST['lessor_subdivision'] ?? ''),
    ];
    
    // 2. Load input data back into the session data array for display
    $_SESSION['part2_data'] = $part2_data = $input_data; 

    // --- SERVER-SIDE VALIDATION ---

    // BUSINESS DETAILS Validation
    if (empty($input_data['business_name'])) {
        $errors['business_name'] = 'Business Name is required.';
    }
    if (empty($input_data['type_of_business'])) {
        $errors['type_of_business'] = 'Type of Ownership is required.';
    }
    if (empty($input_data['reg_no'])) {
        $errors['reg_no'] = 'Registration Number is required.';
    }
    if (empty($input_data['date_of_registration'])) {
        $errors['date_of_registration'] = 'Registration Date is required.';
    }
    if (empty($input_data['tax_id_no'])) {
        $errors['tax_id_no'] = 'TIN is required.';
    }
    if (empty($input_data['property_index_no'])) {
        $errors['property_index_no'] = 'PIN is required.';
    }
    if (empty($input_data['business_area']) || !is_numeric($input_data['business_area']) || $input_data['business_area'] <= 0) {
        $errors['business_area'] = 'Business Area must be a positive number.';
    }
    
    // Employee validation
    $total_employees = $input_data['no_employees'];
    $male_employees = $input_data['male_employees'];
    $female_employees = $input_data['female_employees'];

    if (!is_numeric($total_employees) || $total_employees < 0) {
        $errors['no_employees'] = 'Total employees must be 0 or greater.';
    }
    if ($total_employees > 0 && ($male_employees + $female_employees > $total_employees)) {
        $errors['employee_count'] = 'Male/Female employee count cannot exceed the Total Number of Employees.';
        $errors['male_employees'] = true;
        $errors['female_employees'] = true;
    }


    // Contact Validation
    if (empty($input_data['biz_tel_no']) && empty($input_data['biz_mobile_no'])) {
        $errors['biz_contact_info'] = 'Either Telephone or Mobile Number is required.';
        $errors['biz_tel_no'] = true;
        $errors['biz_mobile_no'] = true;
    }
    if (!empty($input_data['biz_mobile_no']) && !preg_match('/^09[0-9]{9}$/', $input_data['biz_mobile_no'])) {
        $errors['biz_mobile_no'] = 'Invalid mobile format (e.g., 09xxxxxxxxx).';
    }
    if (empty($input_data['biz_email_address'])) {
        $errors['biz_email_address'] = 'Email Address is required.';
    } elseif (!filter_var($input_data['biz_email_address'], FILTER_VALIDATE_EMAIL)) {
        $errors['biz_email_address'] = 'Invalid email format.';
    }

    // Tax Incentive Validation
    if ($input_data['tax_incentive'] === 'yes' && empty($input_data['incentive_entity'])) {
        $errors['incentive_entity'] = 'Please specify the entity providing the tax incentive.';
    }

    // BUSINESS ADDRESS Validation
    if (empty($input_data['barangay_biz'])) {
        $errors['barangay_biz'] = 'Barangay for the business is required.';
    }
    
    // LESSOR DETAILS Validation (Conditional)
    if ($input_data['is_rented'] === 'yes') {
        if (empty($input_data['monthly_rental']) || !is_numeric($input_data['monthly_rental']) || $input_data['monthly_rental'] < 0) {
            $errors['monthly_rental'] = 'Monthly Rental must be a number (0 or greater).';
        }
        if (empty($input_data['rental_start_date'])) {
            $errors['rental_start_date'] = 'Rental Start Date is required.';
        } elseif (strtotime($input_data['rental_start_date']) > time()) {
             // *** NEW VALIDATION ADDED HERE ***
             $errors['rental_start_date'] = 'Start Date cannot be in the future.';
        }
        if (empty($input_data['lessor_full_name'])) {
            $errors['lessor_full_name'] = 'Lessor\'s Full Name is required.';
        }
        if (empty($input_data['lessor_sex'])) {
            $errors['lessor_sex'] = 'Lessor\'s Sex is required.';
        }
        // Lessor Contact Validation
        if (empty($input_data['lessor_contact'])) {
             $errors['lessor_contact'] = 'Lessor\'s Mobile No. is required.';
        }
        if (!empty($input_data['lessor_email']) && !filter_var($input_data['lessor_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['lessor_email'] = 'Invalid email format.';
        }
        
        // Lessor Address Validation
        if (empty($input_data['lessor_region'])) {
            $errors['lessor_region'] = 'Region is required.';
        }
        if (empty($input_data['lessor_province'])) {
            $errors['lessor_province'] = 'Province is required.';
        }
        if (empty($input_data['lessor_city'])) {
            $errors['lessor_city'] = 'City is required.';
        }
        if (empty($input_data['lessor_barangay'])) {
            $errors['lessor_barangay'] = 'Barangay is required.';
        }
    }

    // --- END VALIDATION ---
    
    // If no errors, redirect to Part 3 on successful submission
   if (empty($errors)) {
    header("Location: application_form3.php"); 
    exit; // <--- This command MUST run to stop execution.
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Part 2: Business Information - Zamboanga City BPAS</title>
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
            color: #ef4444; 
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
        .conditional-input {
            transition: all 0.3s ease-in-out;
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
    
    <div class="app-container max-w-7xl mx-auto py-10">
        
        <div class="main-form-area rounded-b-xl p-0">
            
           <div class="yellow-header-bg p-3 px-8 rounded-t-xl">
                <h3 class="text-xl">
                    Part 2: Business Information
                </h3>
            </div>
            
            <div class="p-6 md:p-8">
                
                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
                        
                        <div>
                            <div class="flex items-center mb-3 border-b pb-2">
                                <div class="flex items-center text-sm font-semibold text-gray-800">
                                    <svg class="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 004 14h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6zM10 18a3 3 0 110-6 3 3 0 010 6z" fill-rule="evenodd" clip-rule="evenodd"></path></svg>
                                    BUSINESS DETAILS
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="business_name">Business Name <span class="required-star">*</span></label>
                                <input type="text" id="business_name" name="business_name" placeholder="Business Name" 
                                    class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['business_name']) ? 'error-input' : ''; ?>" 
                                    required
                                    value="<?php echo get_p2_value('business_name'); ?>">
                                <?php if (isset($errors['business_name'])): ?>
                                    <p class="error-text"><?php echo $errors['business_name']; ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="trade_name">Trade Name / Franchise</label>
                                <input type="text" id="trade_name" name="trade_name" placeholder="Trade Name / Franchise" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                    value="<?php echo get_p2_value('trade_name'); ?>">
                            </div>
                            
                            <label class="block text-xs font-semibold text-gray-700 mb-1 mt-4" for="type_of_business">Type of Ownership <span class="required-star">*</span></label>
                            <div class="flex flex-wrap gap-x-6 gap-y-2 mb-4 text-sm text-gray-700 <?php echo isset($errors['type_of_business']) ? 'error-group' : ''; ?>" id="type-of-business-radios">
                                <?php $selected_ownership = get_p2_value('type_of_business', 'single'); ?>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="type_of_business" value="single" <?php echo ($selected_ownership === 'single') ? 'checked' : ''; ?>>
                                    <span class="ml-1">Single Proprietorship</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="type_of_business" value="partnership" <?php echo ($selected_ownership === 'partnership') ? 'checked' : ''; ?>>
                                    <span class="ml-1">Partnership</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="type_of_business" value="corporation" <?php echo ($selected_ownership === 'corporation') ? 'checked' : ''; ?>>
                                    <span class="ml-1">Corporation</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="type_of_business" value="cooperative" <?php echo ($selected_ownership === 'cooperative') ? 'checked' : ''; ?>>
                                    <span class="ml-1">Cooperative</span>
                                </label>
                            </div>
                            <?php if (isset($errors['type_of_business'])): ?>
                                <p class="error-text mb-4">Type of Ownership is required.</p>
                            <?php endif; ?>

                            <div class="grid grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="reg_no" id="reg_no_label">DTI/SEC/CDA Registration No. <span class="required-star">*</span></label>
                                    <input type="text" id="reg_no" name="reg_no" placeholder="DTI/SEC/CDA Registration No." 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['reg_no']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('reg_no'); ?>">
                                    <?php if (isset($errors['reg_no']) && $errors['reg_no'] !== true): ?>
                                        <p class="error-text"><?php echo $errors['reg_no']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="date_of_registration" id="reg_date_label">DTI/SEC/CDA date of registration <span class="required-star">*</span></label>
                                    <input type="date" id="date_of_registration" name="date_of_registration" placeholder="YYYY-MM-DD" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['date_of_registration']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('date_of_registration'); ?>">
                                    <?php if (isset($errors['date_of_registration'])): ?>
                                        <p class="error-text"><?php echo $errors['date_of_registration']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="tax_id_no">Tax Identification No. (TIN) <span class="required-star">*</span></label>
                                    <input type="text" id="tax_id_no" name="tax_id_no" placeholder="Tax Identification No. (TIN)" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['tax_id_no']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('tax_id_no'); ?>">
                                    <?php if (isset($errors['tax_id_no'])): ?>
                                        <p class="error-text"><?php echo $errors['tax_id_no']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="ctc_no">Community Tax Certificate (CTC) No.</label>
                                    <input type="text" id="ctc_no" name="ctc_no" placeholder="CTC No." class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p2_value('ctc_no'); ?>">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="property_index_no">Property Index Number (PIN) <span class="required-star">*</span></label>
                                    <input type="text" id="property_index_no" name="property_index_no" placeholder="Property Index Number (PIN)" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['property_index_no']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('property_index_no'); ?>">
                                    <?php if (isset($errors['property_index_no'])): ?>
                                        <p class="error-text"><?php echo $errors['property_index_no']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="business_area">Business Area (in sq m) <span class="required-star">*</span></label>
                                    <input type="number" step="0.01" id="business_area" name="business_area" placeholder="Business Area (in sq m)" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['business_area']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('business_area'); ?>">
                                    <?php if (isset($errors['business_area'])): ?>
                                        <p class="error-text"><?php echo $errors['business_area']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="no_employees">No. of Employees in Establishment <span class="required-star">*</span></label>
                                    <input type="number" id="no_employees" name="no_employees" placeholder="0" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['no_employees']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('no_employees'); ?>">
                                    <?php if (isset($errors['no_employees']) && $errors['no_employees'] !== true): ?>
                                        <p class="error-text"><?php echo $errors['no_employees']; ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="male_employees">No. of Male Employees</label>
                                    <input type="number" id="male_employees" name="male_employees" placeholder="0" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['male_employees']) ? 'error-input' : ''; ?>"
                                        value="<?php echo get_p2_value('male_employees'); ?>">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="female_employees">No. of Female Employees</label>
                                    <input type="number" id="female_employees" name="female_employees" placeholder="0" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['female_employees']) ? 'error-input' : ''; ?>"
                                        value="<?php echo get_p2_value('female_employees'); ?>">
                                </div>
                                <?php if (isset($errors['employee_count'])): ?>
                                    <div class="col-span-2">
                                        <p class="error-text"><?php echo $errors['employee_count']; ?></p>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="biz_tel_no">Telephone No. <span class="required-star">*</span></label>
                                    <input type="text" id="biz_tel_no" name="biz_tel_no" placeholder="1234567" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['biz_tel_no']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('biz_tel_no'); ?>">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="biz_mobile_no">Mobile No. <span class="required-star">*</span></label>
                                    <input type="tel" id="biz_mobile_no" name="biz_mobile_no" placeholder="099911234567" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['biz_mobile_no']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('biz_mobile_no'); ?>">
                                    <?php if (isset($errors['biz_mobile_no']) && $errors['biz_mobile_no'] !== true): ?>
                                        <p class="error-text"><?php echo $errors['biz_mobile_no']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="biz_email_address">Email Address <span class="required-star">*</span></label>
                                    <input type="email" id="biz_email_address" name="biz_email_address" placeholder="sanjuanjenny12345@gmail.com" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['biz_email_address']) ? 'error-input' : ''; ?>" required
                                        value="<?php echo get_p2_value('biz_email_address'); ?>">
                                    <?php if (isset($errors['biz_email_address'])): ?>
                                        <p class="error-text"><?php echo $errors['biz_email_address']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if (isset($errors['biz_contact_info'])): ?>
                                    <div class="col-span-2">
                                        <p class="error-text"><?php echo $errors['biz_contact_info']; ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-2">Are you enjoying tax incentive from any Government Entity? <span class="required-star">*</span></label>
                                <div class="flex space-x-6 text-sm text-gray-700 <?php echo isset($errors['tax_incentive']) ? 'error-group' : ''; ?>">
                                    <?php $selected_incentive = get_p2_value('tax_incentive', 'no'); ?>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="tax_incentive" value="yes" <?php echo ($selected_incentive === 'yes') ? 'checked' : ''; ?>>
                                        <span class="ml-1">Yes</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="tax_incentive" value="no" <?php echo ($selected_incentive === 'no') ? 'checked' : ''; ?>>
                                        <span class="ml-1">No</span>
                                    </label>
                                </div>
                            </div>
                            <?php $incentive_display = ($selected_incentive === 'yes') ? 'block' : 'none'; ?>
                            <div class="mb-4" id="incentive_entity_field" style="display: <?php echo $incentive_display; ?>;">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="incentive_entity">Please specify the Entity <span class="required-star">*</span></label>
                                <input type="text" id="incentive_entity" name="incentive_entity" placeholder="Please specify the Entity" 
                                    class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['incentive_entity']) ? 'error-input' : ''; ?>"
                                    value="<?php echo get_p2_value('incentive_entity'); ?>">
                                <?php if (isset($errors['incentive_entity'])): ?>
                                    <p class="error-text"><?php echo $errors['incentive_entity']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center mb-3 border-b pb-2">
                                <div class="flex items-center text-sm font-semibold text-gray-800">
                                    <svg class="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2.586l.293-.293a1 1 0 011.414 0L10 15.586l1.293-1.293a1 1 0 011.414 0L13 14.414V17a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293-.293a1 1 0 000-1.414l-7-7z" fill-rule="evenodd" clip-rule="evenodd"></path></svg>
                                    BUSINESS ADDRESS
                                </div>
                            </div>
                            <?php $selected_barangay_biz = get_p2_value('barangay_biz'); ?>
                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="barangay_biz">Barangay <span class="required-star">*</span></label>
                                <select id="barangay_biz" name="barangay_biz" 
                                    class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['barangay_biz']) ? 'error-input' : ''; ?>" required>
                                    <option value="">Select Barangay</option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <option value="<?php echo htmlspecialchars($barangay); ?>"
                                                    <?php echo ($selected_barangay_biz === $barangay) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($barangay); ?>
                                            </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['barangay_biz'])): ?>
                                    <p class="error-text"><?php echo $errors['barangay_biz']; ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="house_bldg_no_biz">House No. / Bldg. No.</label>
                                <input type="text" id="house_bldg_no_biz" name="house_bldg_no_biz" placeholder="House No. / Bldg. No." class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                    value="<?php echo get_p2_value('house_bldg_no_biz'); ?>">
                            </div>
                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="unit_no_biz">Unit No.</label>
                                <input type="text" id="unit_no_biz" name="unit_no_biz" placeholder="Unit No." class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                    value="<?php echo get_p2_value('unit_no_biz'); ?>">
                            </div>
                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="building_name_biz">Building Name</label>
                                <input type="text" id="building_name_biz" name="building_name_biz" placeholder="Building Name" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                    value="<?php echo get_p2_value('building_name_biz'); ?>">
                            </div>
                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="street_biz">Street</label>
                                <input type="text" id="street_biz" name="street_biz" placeholder="Street" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                    value="<?php echo get_p2_value('street_biz'); ?>">
                            </div>
                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1" for="subdivision_biz">Subdivision</label>
                                <input type="text" id="subdivision_biz" name="subdivision_biz" placeholder="Subdivision" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                    value="<?php echo get_p2_value('subdivision_biz'); ?>">
                            </div>

                            
                            <h3 class="text-sm font-bold text-gray-800 mb-2 mt-6">LESSOR DETAILS</h3>
                            <div class="mb-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-2">Is the place of business rented? <span class="required-star">*</span></label>
                                <div class="flex space-x-6 text-sm text-gray-700" id="rented-radios">
                                    <?php $is_rented = get_p2_value('is_rented', 'no'); ?>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="is_rented" value="yes" <?php echo ($is_rented === 'yes') ? 'checked' : ''; ?>>
                                        <span class="ml-1">Yes</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="is_rented" value="no" <?php echo ($is_rented === 'no') ? 'checked' : ''; ?>>
                                        <span class="ml-1">No</span>
                                    </label>
                                </div>
                            </div>

                            <?php $lessor_display = ($is_rented === 'yes') ? 'block' : 'none'; ?>
                            <div id="lessor-fields" style="display: <?php echo $lessor_display; ?>;">
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="monthly_rental">Monthly Rental <span class="required-star">*</span></label>
                                        <input type="number" step="0.01" id="monthly_rental" name="monthly_rental" placeholder="Monthly Rental" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['monthly_rental']) ? 'error-input' : ''; ?>"
                                            value="<?php echo get_p2_value('monthly_rental'); ?>">
                                        <?php if (isset($errors['monthly_rental'])): ?>
                                            <p class="error-text"><?php echo $errors['monthly_rental']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="rental_start_date">Start Date of Rental <span class="required-star">*</span></label>
                                        <input type="date" id="rental_start_date" name="rental_start_date" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['rental_start_date']) ? 'error-input' : ''; ?>"
                                            value="<?php echo get_p2_value('rental_start_date'); ?>">
                                        <?php if (isset($errors['rental_start_date'])): ?>
                                            <p class="error-text"><?php echo $errors['rental_start_date']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_full_name">Lessor's Full Name <span class="required-star">*</span></label>
                                    <input type="text" id="lessor_full_name" name="lessor_full_name" placeholder="Lessor's Full Name" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['lessor_full_name']) ? 'error-input' : ''; ?>"
                                        value="<?php echo get_p2_value('lessor_full_name'); ?>">
                                    <?php if (isset($errors['lessor_full_name'])): ?>
                                        <p class="error-text"><?php echo $errors['lessor_full_name']; ?></p>
                                    <?php endif; ?>
                                </div>

                                <label class="block text-xs font-semibold text-gray-700 mb-1">Sex <span class="required-star">*</span></label>
                                <div class="mb-4 flex space-x-4 <?php echo isset($errors['lessor_sex']) ? 'error-group' : ''; ?>">
                                    <?php $lessor_sex = get_p2_value('lessor_sex'); ?>
                                    <label class="inline-flex items-center text-sm text-gray-700">
                                        <input type="radio" name="lessor_sex" value="male" <?php echo ($lessor_sex === 'male') ? 'checked' : ''; ?>>
                                        <span class="ml-1">Male</span>
                                    </label>
                                    <label class="inline-flex items-center text-sm text-gray-700">
                                        <input type="radio" name="lessor_sex" value="female" <?php echo ($lessor_sex === 'female') ? 'checked' : ''; ?>>
                                        <span class="ml-1">Female</span>
                                    </label>
                                </div>
                                <?php if (isset($errors['lessor_sex'])): ?>
                                    <p class="error-text mb-4">Lessor's Sex is required.</p>
                                <?php endif; ?>

                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_contact">Mobile No. <span class="required-star">*</span></label>
                                    <input type="text" id="lessor_contact" name="lessor_contact" placeholder="Mobile No." 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['lessor_contact']) ? 'error-input' : ''; ?>"
                                        value="<?php echo get_p2_value('lessor_contact'); ?>">
                                    <?php if (isset($errors['lessor_contact'])): ?>
                                        <p class="error-text"><?php echo $errors['lessor_contact']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_email">Email Address</label>
                                    <input type="email" id="lessor_email" name="lessor_email" placeholder="Email Address" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['lessor_email']) ? 'error-input' : ''; ?>"
                                        value="<?php echo get_p2_value('lessor_email'); ?>">
                                    <?php if (isset($errors['lessor_email'])): ?>
                                        <p class="error-text"><?php echo $errors['lessor_email']; ?></p>
                                    <?php endif; ?>
                                </div>

                                <h3 class="text-sm font-bold text-gray-800 mb-2 mt-6">LESSOR ADDRESS</h3>
                                
                                <?php 
                                    $selected_region = get_p2_value('lessor_region');
                                    $selected_province = get_p2_value('lessor_province');
                                    $selected_city = get_p2_value('lessor_city');
                                    $selected_barangay = get_p2_value('lessor_barangay');
                                ?>
                                
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_region">Region <span class="required-star">*</span></label>
                                        <select id="lessor_region" name="lessor_region" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['lessor_region']) ? 'error-input' : ''; ?>" required>
                                            <option value="">Select Region</option>
                                            <?php foreach ($regions as $region): ?>
                                                <option value="<?php echo htmlspecialchars($region); ?>"
                                                            <?php echo ($selected_region === $region) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($region); ?>
                                                    </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($errors['lessor_region'])): ?>
                                            <p class="error-text"><?php echo $errors['lessor_region']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_province">Province <span class="required-star">*</span></label>
                                        <select id="lessor_province" name="lessor_province" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['lessor_province']) ? 'error-input' : ''; ?>" required>
                                            <option value="">Select Province</option>
                                            <?php foreach ($provinces as $province): ?>
                                                <option value="<?php echo htmlspecialchars($province); ?>"
                                                            <?php echo ($selected_province === $province) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($province); ?>
                                                    </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($errors['lessor_province'])): ?>
                                            <p class="error-text"><?php echo $errors['lessor_province']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_city">City/Municipality <span class="required-star">*</span></label>
                                        <select id="lessor_city" name="lessor_city" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['lessor_city']) ? 'error-input' : ''; ?>" required>
                                            <option value="">Select City/Municipality</option>
                                            <?php foreach ($cities as $city): ?>
                                                <option value="<?php echo htmlspecialchars($city); ?>"
                                                            <?php echo ($selected_city === $city) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($city); ?>
                                                    </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($errors['lessor_city'])): ?>
                                            <p class="error-text"><?php echo $errors['lessor_city']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_barangay">Barangay <span class="required-star">*</span></label>
                                        <select id="lessor_barangay" name="lessor_barangay" 
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 <?php echo isset($errors['lessor_barangay']) ? 'error-input' : ''; ?>" required>
                                            <option value="">Select Barangay</option>
                                            <?php foreach ($barangays as $barangay): ?>
                                                <option value="<?php echo htmlspecialchars($barangay); ?>"
                                                            <?php echo ($selected_barangay === $barangay) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($barangay); ?>
                                                    </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($errors['lessor_barangay'])): ?>
                                            <p class="error-text"><?php echo $errors['lessor_barangay']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_house_bldg_no">House / Bldg. No.</label>
                                    <input type="text" id="lessor_house_bldg_no" name="lessor_house_bldg_no" placeholder="House / Bldg. No." class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p2_value('lessor_house_bldg_no'); ?>">
                                </div>
                               
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_street">Street</label>
                                    <input type="text" id="lessor_street" name="lessor_street" placeholder="Street" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p2_value('lessor_street'); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1" for="lessor_subdivision">Subdivision</label>
                                    <input type="text" id="lessor_subdivision" name="lessor_subdivision" placeholder="Subdivision" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                                        value="<?php echo get_p2_value('lessor_subdivision'); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="md:col-span-2 mt-8 flex justify-between space-x-4 border-t pt-4">
                            <div class="flex space-x-4">
                                <a href="application_form.php" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-md hover:bg-blue-700 transition">
                                    &lt; Prev
                                </a>
                                <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-md hover:bg-blue-700 transition">
                                    Next &gt;
                                </button>
                            </div>
                            </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Get initial values from PHP to manage dynamic state on load
            const initialOwnership = "<?php echo get_p2_value('type_of_business', 'single'); ?>";
            const initialIncentive = "<?php echo get_p2_value('tax_incentive', 'no'); ?>";
            const initialRented = "<?php echo get_p2_value('is_rented', 'no'); ?>";

            const typeOfBusinessRadios = document.getElementById('type-of-business-radios');
            const regNoLabel = document.getElementById('reg_no_label');
            const regDateLabel = document.getElementById('reg_date_label');

            const taxIncentiveRadios = document.querySelectorAll('input[name="tax_incentive"]');
            const incentiveEntityField = document.getElementById('incentive_entity_field');
            const incentiveEntityInput = document.getElementById('incentive_entity');
            
            const rentedRadios = document.getElementById('rented-radios');
            const lessorFields = document.getElementById('lessor-fields');
            
            // Required Lessor Inputs (for dynamic required/disabled attribute management)
            const lessorRequiredInputs = [
                document.getElementById('monthly_rental'),
                document.getElementById('rental_start_date'),
                document.getElementById('lessor_full_name'),
                document.getElementById('lessor_contact'),
                document.getElementById('lessor_region'),
                document.getElementById('lessor_province'),
                document.getElementById('lessor_city'),
                document.getElementById('lessor_barangay')
            ];

            // --- 1. DTI/SEC/CDA Label Logic ---
            function updateRegistrationLabels() {
                const selectedRadio = document.querySelector('input[name="type_of_business"]:checked');
                const selected = selectedRadio ? selectedRadio.value : initialOwnership;
                let labelPrefix;

                switch (selected) {
                    case 'single':
                        labelPrefix = 'DTI';
                        break;
                    case 'partnership':
                    case 'corporation':
                        labelPrefix = 'SEC';
                        break;
                    case 'cooperative':
                        labelPrefix = 'CDA';
                        break;
                    default:
                        labelPrefix = 'DTI/SEC/CDA';
                }

                regNoLabel.innerHTML = `${labelPrefix} Registration No. <span class="required-star">*</span>`;
                regDateLabel.innerHTML = `${labelPrefix} date of registration <span class="required-star">*</span>`;
            }

            typeOfBusinessRadios.addEventListener('change', updateRegistrationLabels);
            updateRegistrationLabels(); // Initial call

            // --- 2. Tax Incentive Field Logic ---
            function updateTaxIncentiveDisplay() {
                const selectedRadio = document.querySelector('input[name="tax_incentive"]:checked');
                const selected = selectedRadio ? selectedRadio.value : initialIncentive;
                
                if (selected === 'yes') {
                    incentiveEntityField.style.display = 'block';
                    incentiveEntityInput.setAttribute('required', 'required');
                } else {
                    incentiveEntityField.style.display = 'none';
                    incentiveEntityInput.removeAttribute('required');
                    // Optionally clear the value when hiding
                    incentiveEntityInput.value = ''; 
                }
            }
            taxIncentiveRadios.forEach(radio => {
                radio.addEventListener('change', updateTaxIncentiveDisplay);
            });
            updateTaxIncentiveDisplay(); // Initial call
            
            // --- 3. Lessor Details Logic ---
            function updateLessorDisplay() {
                const selectedRadio = document.querySelector('input[name="is_rented"]:checked');
                const selected = selectedRadio ? selectedRadio.value : initialRented;
                
                if (selected === 'yes') {
                    lessorFields.style.display = 'block';
                    // Set conditional fields as required
                    lessorRequiredInputs.forEach(input => input.setAttribute('required', 'required'));
                    document.querySelector('input[name="lessor_sex"]').setAttribute('required', 'required');
                } else {
                    lessorFields.style.display = 'none';
                    // Remove required attributes from conditional fields
                    lessorRequiredInputs.forEach(input => input.removeAttribute('required'));
                    document.querySelector('input[name="lessor_sex"]').removeAttribute('required');
                }
            }
            rentedRadios.addEventListener('change', function(e) {
                if (e.target.name === 'is_rented') {
                    updateLessorDisplay();
                }
            });
            updateLessorDisplay(); // Initial call
        });
    </script>
</body>
</html>