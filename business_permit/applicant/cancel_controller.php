<?php
// application_controller.php

session_start();

// Include necessary classes
require_once "../classes/database.php";
require_once "../classes/application.php";
require_once "../classes/user.php"; // Include user.php for consistency
// Note: Include applicant.php if you rely on it for the ID fallback, though
// we rely on the session ID here for efficiency.

// --- 1. Authentication Check ---
// REVISED: Check for 'user_id' instead of 'applicant_id'
if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    // If not logged in, redirect them to the login page
    header("Location: login.php");
    exit;
}

// REVISED: Get the user_id
$applicant_id = (int)$_SESSION['user_id'];

// --- 2. Action Routing: Check for POST request and specific action ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ACTION: CANCEL APPLICATION (triggered by the dashboard modal form)
    if (isset($_POST['action']) && $_POST['action'] === 'cancel_application') {
        
        $application_id = filter_input(INPUT_POST, 'application_id', FILTER_VALIDATE_INT);
        $business_name = htmlspecialchars($_POST['business_name'] ?? 'The Application');
        
        if (!$application_id) {
            $_SESSION['status_message'] = "Error: Invalid application ID for cancellation.";
            header("Location: userdashboard.php");
            exit;
        }

        $application_class = new Application();

        // The Application class's cancel method uses the provided ID (which is user_id)
        if ($application_class->cancel($application_id, $applicant_id)) {
            // Success: Set a session message for the dashboard to display
            $_SESSION['success_message'] = "Application #{$application_id} ({$business_name}) has been successfully cancelled and removed.";
            header("Location: userdashboard.php?status=cancelled");
            exit;
        } else {
            // Failure: Application not found, not owned, or DB error
            $_SESSION['success_message'] = "Cancellation failed. Application #{$application_id} could not be removed.";
            header("Location: userdashboard.php?status=failed_cancellation");
            exit;
        }
    }
    
    // Add other POST actions here (e.g., 'update_profile', 'upload_file', etc.)

} 

// If the page is visited via GET without an action, redirect safely
header("Location: userdashboard.php");
exit;