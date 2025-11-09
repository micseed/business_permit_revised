<?php
// api_update_document_status.php
// Handles AJAX requests to verify or reject a single document.

header('Content-Type: application/json');

// Adjust the path to your Application class as necessary
require_once "../classes/application.php";

// --- Input Validation ---
$app_id = filter_input(INPUT_POST, 'app_id', FILTER_VALIDATE_INT);
$doc_type = filter_input(INPUT_POST, 'doc_type', FILTER_SANITIZE_STRING);
$action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING); // 'verify' or 'reject'

// Rejection details (only present if action is 'reject')
$reason = filter_input(INPUT_POST, 'reason', FILTER_SANITIZE_STRING); 
$details = filter_input(INPUT_POST, 'details', FILTER_SANITIZE_STRING); 

if (!$app_id || !$doc_type || !in_array($action, ['verify', 'reject'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing parameters for document action.']);
    exit;
}

try {
    $app = new Application();
    $status = '';
    
    // Determine the status to set and prepare rejection fields
    // Allow optional explicit status from client (one of the allowed statuses)
    $allowed_statuses = ['Pending_Review','Verified_Complete','Rejected_Invalid'];
    $requested_status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

    if ($requested_status && in_array($requested_status, $allowed_statuses)) {
        $status = $requested_status;
    } else {
        if ($action === 'verify') {
            $status = 'Verified_Complete';
            $reason = null;
            $details = null;
        } else { // action === 'reject'
            $status = 'Rejected_Invalid';
            // $reason and $details are used as received from POST
        }
    }

    // Use the existing update method in your Application class
    $success = $app->updateDocumentVerificationStatus(
        $app_id, 
        $doc_type, 
        $status, 
        $reason, 
        $details
    );

    if ($success) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Document status updated successfully to ' . str_replace('_', ' ', $status) . '.'
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Database update failed for the document status.'
        ]);
    }

} catch (Exception $e) {
    error_log("Document Update API Error: " . $e->getMessage());
    http_response_code(500); 
    echo json_encode(['status' => 'error', 'message' => 'Server error during document update.']);
}
?>