<?php
header('Content-Type: application/json');
// Ensure we have POST data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

// Get the application ID from POST data
// Get posted values
$appId = $_POST['app_id'] ?? null;
$declinedReason = $_POST['declined_reason'] ?? null;

// Normalize reason to at most 255 chars; allow NULL when empty
$declinedReason = is_string($declinedReason) ? trim($declinedReason) : null;
if ($declinedReason === '') $declinedReason = null;
if (is_string($declinedReason) && strlen($declinedReason) > 255) {
    $declinedReason = substr($declinedReason, 0, 255);
}

if (!$appId) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing application ID']);
    exit;
}

require_once '../classes/database.php';
$db = new Database();
$conn = $db->connect();

try {
    // Update the application status to Declined, set the status update time, and store declined_reason
    $stmt = $conn->prepare("UPDATE applications SET status = 'Declined', status_updated_at = CURRENT_TIMESTAMP, declined_reason = :reason WHERE application_id = :app_id");
    // Bind parameters
    $stmt->bindValue(':app_id', (int)$appId, PDO::PARAM_INT);
    if ($declinedReason === null) {
        $stmt->bindValue(':reason', null, PDO::PARAM_NULL);
    } else {
        $stmt->bindValue(':reason', $declinedReason, PDO::PARAM_STR);
    }

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Application declined successfully']);
    } else {
        throw new Exception("Failed to decline application");
    }
} catch (Exception $e) {
    // If the error is due to missing `declined_reason` column, retry without that column
    $msg = $e->getMessage();
    if (stripos($msg, 'declined_reason') !== false || stripos($msg, 'unknown column') !== false) {
        try {
            $stmt2 = $conn->prepare("UPDATE applications SET status = 'Declined', status_updated_at = CURRENT_TIMESTAMP WHERE application_id = :app_id");
            $stmt2->bindValue(':app_id', (int)$appId, PDO::PARAM_INT);
            if ($stmt2->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Application declined successfully (declined_reason column not present, reason not saved)']);
                exit;
            }
        } catch (Exception $e2) {
            // fall through to return original error
            error_log('Fallback decline failed: ' . $e2->getMessage());
        }
    }

    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $msg]);
}
?>