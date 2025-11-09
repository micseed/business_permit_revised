<?php
// Start the session to track user state and display errors/success messages
session_start();

// Define paths to external classes
$database_path = "../classes/database.php"; 
$user_class_path = "../classes/user.php"; // Renamed from applicant.php

// Check if class files exist before requiring them
if (!file_exists($database_path) || !file_exists($user_class_path)) {
    die("Error: Required class files (Database.php and User.php) not found. Check file paths.");
}

require_once $database_path;
require_once $user_class_path; // Use the new User class

// --- INITIALIZE VARIABLES FOR TEMPLATE ---
$general_error = '';
$form_data = [];
$error_fields = [];
$user = new User(); // Instantiate the User class

// Check for errors/old form data from a failed submission
if (isset($_SESSION['error'])) {
    $general_error = $_SESSION['error'];
    unset($_SESSION['error']);
}
if (isset($_SESSION['form_data'])) {
    $form_data = $_SESSION['form_data'];
    unset($_SESSION['form_data']);
    
    // If a general error occurred, we assume all relevant required fields failed
    if ($general_error) {
        $error_fields = ['first_name', 'last_name', 'username', 'email', 'password', 'verify_password'];
    }
}

// Helper function to get the appropriate Tailwind CSS class for an input field
function get_input_class($fieldName, $errorFields) {
    $default = 'shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-150';
    $error = 'shadow-sm appearance-none border border-red-500 rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition duration-150';
    
    // Check if this field name is in the list of fields to highlight red
    return in_array($fieldName, $errorFields) ? $error : $default;
}

// Helper function to repopulate fields with previous data
function get_old_value($fieldName, $formData) {
    return htmlspecialchars($formData[$fieldName] ?? '');
}


// --- HANDLE REGISTRATION SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Save POST data to session for repopulation in case of error
    $_SESSION['form_data'] = $_POST;

    // 1. Basic Validation (check all required fields)
    $required_fields = ['first_name', 'last_name', 'username', 'email', 'password', 'verify_password'];
    $missing_fields = false;
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $missing_fields = true;
            break;
        }
    }

    if ($missing_fields) {
        $_SESSION['error'] = "All fields marked with (*) are required.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // 2. Password Match Check
    if ($_POST['password'] !== $_POST['verify_password']) {
        $_SESSION['error'] = "Passwords do not match.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);

    // 3. Check for Duplicates
    if ($user->isDuplicate($username, $email)) {
        $_SESSION['error'] = "Username or Email already exists. Please choose another.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // 4. Data Preparation
    $data = [
        'first_name' => $_POST['first_name'],
        'middle_name' => $_POST['middle_name'] ?? null, 
        'last_name' => $_POST['last_name'],
        'extension_name' => $_POST['extension_name'] ?? null,
        'username' => $username,
        'email' => $email,
        'password' => $_POST['password'] // WARNING: Unhashed as requested
    ];

    // 5. Create Account (using the new method)
    if ($user->createApplicant($data)) {
        // Success: Redirect to login page with a success message
        $_SESSION['success'] = "Account created successfully! Please log in.";
        header("Location: ../shared/login.php");
        exit;
    } else {
        // Database Error
        $_SESSION['error'] = "A database error occurred during registration. Please try again. (Check database logs)";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Account</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom styles can go here, but Tailwind handles most styling */
    </style>
</head>
<body class="bg-gray-100 font-sans">
    
    <div class="container mx-auto p-4 md:p-8 flex justify-center">
        
        <div class="w-full max-w-4xl"> 

            <div class="text-center mb-6">
                 <!-- Placeholder image for city seal -->
                <img src="assets/bplo_logo.png" alt="City Seal" class="mx-auto h-20 w-auto mb-3 rounded-full"> 
                <h1 class="text-3xl font-extrabold text-gray-800">
                    Register Account
                </h1>
                <p class="text-gray-500 mt-1">
                    Please provide your personal and account details to proceed with your business permit application.
                </p>
            </div>
            
            <!-- General Error Display -->
            <?php if ($general_error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative mb-6 shadow-md" role="alert">
                    <span class="block sm:inline font-semibold">Registration Failed:</span> <?php echo htmlspecialchars($general_error); ?>
                </div>
            <?php endif; ?>


            <!-- Form posts back to register.php -->
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" class="bg-white p-8 lg:p-10 rounded-xl shadow-2xl border border-gray-200">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">
                    
                    <div>
                        <h3 class="text-xl font-bold text-gray-800 border-b-4 border-yellow-500 pb-3 mb-6 inline-block">
                            Registrant Profile
                        </h3>
                        
                        <div class="mb-4">
                            <label for="first_name" class="block text-gray-700 text-sm font-semibold mb-1">Firstname<span class="text-red-500">*</span></label>
                            <input type="text" id="first_name" name="first_name" placeholder="Juan"
                                value="<?php echo get_old_value('first_name', $form_data); ?>"
                                class="<?php echo get_input_class('first_name', $error_fields); ?>" 
                                required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="middle_name" class="block text-gray-700 text-sm font-semibold mb-1">Middlename</label>
                            <input type="text" id="middle_name" name="middle_name" placeholder="Dela Cruz (Optional)"
                                value="<?php echo get_old_value('middle_name', $form_data); ?>"
                                class="<?php echo get_input_class('middle_name', $error_fields); ?>">
                        </div>
                        
                        <div class="mb-4">
                            <label for="last_name" class="block text-gray-700 text-sm font-semibold mb-1">Lastname<span class="text-red-500">*</span></label>
                            <input type="text" id="last_name" name="last_name" placeholder="Santos"
                                value="<?php echo get_old_value('last_name', $form_data); ?>"
                                class="<?php echo get_input_class('last_name', $error_fields); ?>" 
                                required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="extension_name" class="block text-gray-700 text-sm font-semibold mb-1">Extension Name</label>
                            <input type="text" id="extension_name" name="extension_name" placeholder="E.g, Jr, III (Optional)" 
                                value="<?php echo get_old_value('extension_name', $form_data); ?>"
                                class="<?php echo get_input_class('extension_name', $error_fields); ?>">
                        </div>
                    </div>

                    <div>
                        <h3 class="text-xl font-bold text-gray-800 border-b-4 border-yellow-500 pb-3 mb-6 inline-block">
                            Account Details
                        </h3>
                        
                        <div class="mb-4">
                            <label for="username" class="block text-gray-700 text-sm font-semibold mb-1">Username<span class="text-red-500">*</span></label>
                            <input type="text" id="username" name="username" placeholder="juan.santos"
                                value="<?php echo get_old_value('username', $form_data); ?>"
                                class="<?php echo get_input_class('username', $error_fields); ?>" 
                                required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="email" class="block text-gray-700 text-sm font-semibold mb-1">Email Address<span class="text-red-500">*</span></label>
                            <input type="email" id="email" name="email" placeholder="juan.santos@email.com"
                                value="<?php echo get_old_value('email', $form_data); ?>"
                                class="<?php echo get_input_class('email', $error_fields); ?>" 
                                required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="block text-gray-700 text-sm font-semibold mb-1">Password<span class="text-red-500">*</span></label>
                            <input type="password" id="password" name="password" 
                                class="<?php echo get_input_class('password', $error_fields); ?>" 
                                required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="verify_password" class="block text-gray-700 text-sm font-semibold mb-1">Verify Password<span class="text-red-500">*</span></label>
                            <input type="password" id="verify_password" name="verify_password" 
                                class="<?php echo get_input_class('verify_password', $error_fields); ?>" 
                                required>
                        </div>
                    </div>
                </div>

                <div class="mt-10 pt-6 border-t border-gray-200 flex justify-between items-center">
                    <p class="text-sm text-gray-500">
                        Fields marked with <span class="text-red-500">*</span> are required.
                    </p>
                    <button type="submit" 
                            class="bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-6 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-opacity-50 transition duration-150 ease-in-out shadow-md">
                        Register Account
                    </button>
                </div>

                <div class="text-center mt-6">
                    <a href="../shared/login.php" class="text-sm text-blue-600 hover:text-blue-700 hover:underline">
                        Already have an account? Log In
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>