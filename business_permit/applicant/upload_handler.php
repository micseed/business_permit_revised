<?php
// upload_handler.php

// Ensure the user is authenticated and authorized before accepting files (CRITICAL SECURITY STEP)
// session_start(); 
// if (!isset($_SESSION['user_id'])) {
//     http_response_code(401);
//     echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
//     exit;
// }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file_upload']) || empty($_POST['document_type'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request or missing data.']);
    exit;
}

$file = $_FILES['file_upload'];
$docType = $_POST['document_type'];

// --- Validation ---
$maxFileSize = 5 * 1024 * 1024; // 5 MB
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'File upload failed. Error code: ' . $file['error']]);
    exit;
}
if ($file['size'] > $maxFileSize) {
    echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit.']);
    exit;
}
// Add more checks for file type if necessary

// --- File Naming and Pathing ---

// IMPORTANT: Define your project folder and target directory
$projectFolder = '/business_permit'; 
$uploadDir = '../uploads/'; // Relative path from THIS script (if placed in root) to the uploads folder. 
                            // If upload_handler.php is in the root of business_permit, this means:
                            // C:\xampp\htdocs\business_permit\uploads\

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
// Create a unique, safe filename
$newFileName = $docType . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
$targetPath = $uploadDir . $newFileName;

// The path to be stored in the database (root-relative URL)
$databasePath = $projectFolder . '/uploads/' . $newFileName; 

// --- Move the File ---
if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    // Success! Return the data needed for the JavaScript array
    echo json_encode([
        'success' => true,
        'uploaded_filename' => $file['name'], // Original name for display
        'uploaded_filepath' => $databasePath,  // Path for database
        'document_type' => $docType
    ]);
} else {
    // Failed to move file (check permissions of your uploads folder!)
    echo json_encode(['success' => false, 'message' => 'Could not save file to the uploads directory. Check folder permissions.']);
}

?>