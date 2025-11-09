<?php
session_start();
require_once "../classes/database.php";

// Set JSON header
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit;
}

// Get JSON data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data || !isset($data['payment_id']) || !isset($data['application_id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request data']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->connect();

    // Start transaction
    $conn->beginTransaction();

    // Update payment status
    $payment_sql = "UPDATE assessment_payments 
                    SET status = 'Verified',
                        verified_by = :admin_id,
                        verified_at = NOW(),
                        updated_at = NOW()
                    WHERE payment_id = :payment_id
                    AND status = 'Pending'";

    $stmt = $conn->prepare($payment_sql);
    $stmt->bindParam(':admin_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->bindParam(':payment_id', $data['payment_id'], PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        throw new Exception("Payment record not found or already verified");
    }

    // Update application status
    $app_sql = "UPDATE applications 
                SET status = 'Payment Verified',
                    status_updated_at = NOW()
                WHERE application_id = :application_id";

    $stmt = $conn->prepare($app_sql);
    $stmt->bindParam(':application_id', $data['application_id'], PDO::PARAM_INT);
    $stmt->execute();

    // Log the verification
    $log_sql = "INSERT INTO activity_logs (
                    user_id,
                    activity_type,
                    activity_description,
                    related_id,
                    created_at
                ) VALUES (
                    :user_id,
                    'payment_verification',
                    :description,
                    :payment_id,
                    NOW()
                )";

    $description = "Verified payment (ID: " . $data['payment_id'] . ") for application " . $data['application_id'];
    $stmt = $conn->prepare($log_sql);
    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->bindParam(':description', $description, PDO::PARAM_STR);
    $stmt->bindParam(':payment_id', $data['payment_id'], PDO::PARAM_INT);
    $stmt->execute();

    // Commit transaction
    $conn->commit();

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollBack();
    }
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>