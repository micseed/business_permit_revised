<?php
// Start the session to track user state and display errors/success messages
session_start();

// Define paths to external classes
$database_path = "../classes/database.php"; 
$user_class_path = "../classes/user.php"; // Renamed from applicant.php

// Check if class files exist before requiring them
if (!file_exists($database_path) || !file_exists($user_class_path)) {
    // This is a critical error message for the developer/user
    die("Error: Required class files (Database.php and User.php) not found. Check file paths.");
}

require_once $database_path;
require_once $user_class_path; // Use the new User class

// --- INITIALIZE VARIABLES FOR TEMPLATE ---
$login_error = '';
$username_class = 'border-gray-300 focus:ring-blue-500 focus:border-blue-500';
$password_class = 'border-gray-300 focus:ring-blue-500 focus:border-blue-500';
$old_username = '';
$success_message = '';

// Check for a success message (e.g., after successful registration)
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}

// --- HANDLE LOGIN SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Create an instance of the User class
    $user = new User();

    // 1. Basic Validation
    if (empty($_POST['username']) || empty($_POST['password'])) {
        $login_error = "Please enter both username and password.";
        $old_username = $_POST['username'] ?? '';
    } else {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        // Get all user and profile data
        $userData = $user->findByUsername($username);

        // 2. Authentication Check
        if ($userData) {
            // WARNING: Checking unhashed password as requested. DO NOT USE IN PRODUCTION.
            if ($password === $userData['password']) {
                
                // Login Successful: Set session variables and redirect
                $_SESSION['user_id'] = $userData['user_id'];
                $_SESSION['username'] = $userData['username'];
                $_SESSION['user_type'] = $userData['user_type'];
                
                // Set name based on user type (Admin might not have profile fields like first_name)
                $_SESSION['first_name'] = $userData['first_name'] ?? 'Admin'; 
                
                
                // 3. Role-Based Redirection
                if ($userData['user_type'] === 'admin') {
                    // Redirect to the BPLO Admin Dashboard
                    header("Location: ../admin/test.php"); 
                    exit;
                } else {
                    // Redirect to the Applicant Dashboard
                    header("Location: ../applicant/userdashboard.php"); 
                    exit;
                }
                
            } else {
                // Invalid credentials
                $login_error = "Invalid username or password.";
                $old_username = $username; 
            }
        } else {
            // User not found
            $login_error = "Invalid username or password.";
            $old_username = $username; 
        }
    }

    //If there was a login error, set the red styling classes
    if ($login_error) {
        $username_class = 'border-red-500 focus:ring-red-500 focus:border-red-500';
        $password_class = 'border-red-500 focus:ring-red-500 focus:border-red-500';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Permit System Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Placeholder image URL for city hall background */
        .right-bg {
            background-image: url('assets/city_hall_bg.jpg'); 
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        
        .input-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #d1d5db; 
        }
    </style>
</head>
<body class="font-sans antialiased text-gray-800">
    <div class="min-h-screen flex">
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8 lg:p-12 bg-white relative z-10">
            <div class="w-full max-w-sm">
                <div class="text-center mb-8">
                    <!-- Placeholder image for city seal -->
                    <img src="assets/bplo_logo.png" alt="City Government Icon" class="mx-auto h-24 w-auto mb-4 rounded-full">
                    <h2 class="text-3xl font-bold text-gray-800">Log In</h2>
                    <p class="text-sm text-gray-600 mt-2">
                        Don't have an account? <a href="../applicant/register.php" class="text-blue-600 hover:underline font-medium">Register</a>
                    </p>
                </div>

                <!-- Display Success Message (from registration) -->
                <?php if ($success_message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($success_message); ?></span>
                    </div>
                <?php endif; ?>

                <!-- The form now posts back to itself (login.php) -->
                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" class="space-y-6">
                    
                    <div>
                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-1">Username</label>
                        <div class="relative">
                            <input type="text" id="username" name="username" placeholder="Enter your username"
                                value="<?php echo htmlspecialchars($old_username); ?>"
                                class="w-full px-4 py-2 border <?php echo $username_class; ?> rounded-lg focus:ring-2 text-gray-700 transition duration-150 ease-in-out">
                            <span class="input-icon">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path></svg>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-1">Password</label>
                        <div class="relative">
                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                class="w-full px-4 py-2 border <?php echo $password_class; ?> rounded-lg focus:ring-2 text-gray-700 transition duration-150 ease-in-out">
                            <span class="input-icon">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 4 0 00-8 0v3h8z"></path></svg>
                            </span>
                        </div>
                    </div>

                    <!-- Error Message Display -->
                    <?php if ($login_error): ?>
                        <div class="text-red-600 text-sm font-medium -mt-3">
                            <?php echo htmlspecialchars($login_error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <button type="submit"
                            class="w-full 
                                bg-yellow-500 hover:bg-yellow-600 
                                text-gray-900 
                                font-bold py-2 px-4 rounded-lg 
                                focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-opacity-50 
                                transition duration-150 ease-in-out shadow-md">
                            Log In
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="hidden lg:flex w-1/2 right-bg items-center justify-center p-12 relative">
    
            <div class="absolute inset-0 bg-black bg-opacity-30"></div>
            
            <div class="relative bg-white bg-opacity-90 p-8 rounded-lg shadow-xl max-w-md text-left z-20">
                <h3 class="text-3xl font-bold text-gray-800 mb-3 tracking-tight">
                    Welcome to City <br> Business Permit Application 
                </h3>
                
                <p class="text-lg font-medium text-blue-700 mb-4 border-b pb-2">
                    El Camino Para Progreso
                </p>

                <p class="text-gray-700 leading-normal mb-4">
                    Our modernized online system is your fastest route to securing local government business permits. It eliminates paperwork, reduces processing time, and ensures full transparency.
                </p>
                
                <p class="text-sm text-gray-600 italic">
                    "Apply in minutes, track your status instantly, and contribute to a more efficient city."
                </p>
            </div>
        </div>
    </div>
</body>
</html>