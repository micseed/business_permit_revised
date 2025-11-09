<?php
session_start();
require_once "../classes/database.php";
require_once "../classes/user.php";

// Set JSON header for all responses
header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("User not logged in");
    }

    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
    }

    // Get and validate payment data
    $application_id = isset($_POST['application_id']) ? intval($_POST['application_id']) : 0;
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';

    // Validate required fields
    if ($application_id === 0) {
        throw new Exception("Invalid or missing application ID");
    }
    if ($amount === 0) {
        throw new Exception("Invalid or missing payment amount");
    }
    if ($payment_method !== 'online') {
        throw new Exception("Invalid payment method");
    }

    $db = new Database();
    $conn = $db->connect();

    // Start transaction
    $conn->beginTransaction();

    // Verify application and assessment details with existing payment check
    $verify_sql = "SELECT a.*, ass.assessment_id, ass.grand_total,
                          ap.payment_id as existing_payment_id,
                          ap.status as payment_status
                   FROM applications a
                   INNER JOIN assessments ass ON a.application_id = ass.application_id
                   LEFT JOIN assessment_payments ap ON ass.assessment_id = ap.assessment_id 
                        AND ap.installment_number = 1
                   WHERE a.application_id = :application_id 
                   AND a.applicant_user_id = :user_id
                   AND (a.status = 'For Payment' OR a.status = 'Payment Processing')";
    
    $stmt = $conn->prepare($verify_sql);
    $stmt->bindParam(':application_id', $application_id, PDO::PARAM_INT);
    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$application) {
        throw new Exception("Invalid application or payment already processed");
    }

    // Check if already paid
    if ($application['payment_status'] === 'Verified') {
        throw new Exception("This assessment has already been paid and verified");
    }

    // Validate amount matches assessment
    if (abs($amount - $application['grand_total']) > 0.01) {
        throw new Exception("Payment amount does not match the assessment total");
    }

    // Generate reference number
    $reference_number = 'PAY-' . date('Ymd') . '-' . str_pad($application['assessment_id'], 6, '0', STR_PAD_LEFT);

    // Handle existing payment record or create new one
    if ($application['existing_payment_id']) {
        // Update existing payment record
        $payment_sql = "UPDATE assessment_payments 
                       SET status = 'Pending',
                           amount = :amount,
                           total_amount_due = :amount,
                           payment_reference = :payment_reference,
                           updated_at = NOW()
                       WHERE payment_id = :payment_id";
        
        $stmt = $conn->prepare($payment_sql);
        $stmt->bindParam(':payment_id', $application['existing_payment_id'], PDO::PARAM_INT);
        $stmt->bindParam(':amount', $application['grand_total'], PDO::PARAM_STR);
        $stmt->bindParam(':payment_reference', $reference_number, PDO::PARAM_STR);
        $stmt->execute();
        
        $payment_id = $application['existing_payment_id'];
    } else {
        // Create new payment record
        $payment_sql = "INSERT INTO assessment_payments (
            assessment_id,
            installment_number,
            due_date,
            amount,
            total_amount_due,
            status,
            payment_reference,
            created_at,
            updated_at
        ) VALUES (
            :assessment_id,
            1,
            CURDATE(),
            :amount,
            :amount,
            'Pending',
            :payment_reference,
            NOW(),
            NOW()
        )";
        
        $stmt = $conn->prepare($payment_sql);
        $stmt->bindParam(':assessment_id', $application['assessment_id'], PDO::PARAM_INT);
        $stmt->bindParam(':amount', $application['grand_total'], PDO::PARAM_STR);
        $stmt->bindParam(':payment_reference', $reference_number, PDO::PARAM_STR);
        $stmt->execute();
        
        $payment_id = $conn->lastInsertId();
    }

    // Store payment info in session for the gateway
    $_SESSION['payment'] = [
        'payment_id' => $payment_id,
        'assessment_id' => $application['assessment_id'],
        'installment_number' => 1,
        'amount' => $application['grand_total'],
        'application_id' => $application_id,
        'payment_reference' => $reference_number
    ];

    // Update application status
    $update_sql = "UPDATE applications 
                   SET status = 'Payment Processing',
                       status_updated_at = NOW()
                   WHERE application_id = :application_id";
                   
    $stmt = $conn->prepare($update_sql);
    $stmt->bindParam(':application_id', $application_id, PDO::PARAM_INT);
    $stmt->execute();

    // Commit transaction
    $conn->commit();

    // Send success response
    echo json_encode([
        'success' => true,
        'redirect' => 'payment_gateway.php',
        'payment_id' => $payment_id,
        'message' => 'Payment process initiated successfully'
    ]);

} catch (Exception $e) {
    error_log("Payment processing error: " . $e->getMessage());
    if (isset($conn)) {
        try {
            // Log the application status before rollback
            if (isset($application_id)) {
                $check_sql = "SELECT status FROM applications WHERE application_id = ?";
                $check_stmt = $conn->prepare($check_sql);
                $check_stmt->execute([$application_id]);
                $current_status = $check_stmt->fetchColumn();
                error_log("Application status before rollback: " . $current_status);
            }

            if (isset($application['assessment_id'])) {
                $check_payment_sql = "SELECT status FROM assessment_payments WHERE assessment_id = ? ORDER BY payment_id DESC LIMIT 1";
                $check_payment_stmt = $conn->prepare($check_payment_sql);
                $check_payment_stmt->execute([$application['assessment_id']]);
                $payment_status = $check_payment_stmt->fetchColumn();
                error_log("Latest payment status: " . $payment_status);
            }
        } catch (Exception $log_e) {
            error_log("Error during diagnostic logging: " . $log_e->getMessage());
        }

        $conn->rollBack();
    }

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(), // Return the actual error message
        'debug_info' => [
            'application_id' => isset($application_id) ? $application_id : null,
            'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
            'amount' => isset($amount) ? $amount : null,
            'payment_method' => isset($payment_method) ? $payment_method : null,
            'assessment_id' => isset($application['assessment_id']) ? $application['assessment_id'] : null
        ]
    ]);
}
