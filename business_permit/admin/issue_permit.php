<?php
session_start();
require_once "../classes/database.php";

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../shared/login.php");
    exit;
}

if (!isset($_GET['application_id']) || empty($_GET['application_id'])) {
    header("Location: admin_dashboard.php");
    exit;
}

$application_id = $_GET['application_id'];
$db = new Database();
$conn = $db->connect();

try {
    // Start transaction
    $conn->beginTransaction();

    // Generate permit number
    $permit_number = 'BP-' . date('Y') . '-' . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
    
    // Insert business permit record
    $insert_permit_sql = "INSERT INTO business_permits 
        (application_id, permit_number, issue_date, expiry_date) 
        VALUES (:application_id, :permit_number, NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR))";
    
    $stmt = $conn->prepare($insert_permit_sql);
    $stmt->bindParam(':application_id', $application_id);
    $stmt->bindParam(':permit_number', $permit_number);
    $stmt->execute();

    // Update application status
    $update_app_sql = "UPDATE applications 
        SET status = 'License Issued', 
            updated_at = NOW() 
        WHERE application_id = :application_id";
    
    $stmt = $conn->prepare($update_app_sql);
    $stmt->bindParam(':application_id', $application_id);
    $stmt->execute();

    // Commit transaction
    $conn->commit();

    // Redirect back with success message
    header("Location: admin_dashboard.php?status=success&message=Business permit issued successfully");
    exit;

} catch (Exception $e) {
    if ($conn) {
        $conn->rollBack();
    }
    error_log("Error issuing business permit: " . $e->getMessage());
    header("Location: admin_dashboard.php?status=error&message=Failed to issue business permit");
    exit;
}
?>