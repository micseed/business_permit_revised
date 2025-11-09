<?php
header('Content-Type: application/json');
require_once '../classes/application.php';
require_once '../classes/database.php';

// Basic validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$app_id = isset($_POST['app_id']) ? (int)$_POST['app_id'] : 0;
if ($app_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid application id']);
    exit;
}

// Collect fees (optional; admin UI should supply them)
$fees = [
    'garbage_fee' => isset($_POST['garbage_fee']) ? (float)$_POST['garbage_fee'] : 0.00,
    'mayors_permit_fee' => isset($_POST['mayors_permit_fee']) ? (float)$_POST['mayors_permit_fee'] : 0.00,
    'plate_fee' => isset($_POST['plate_fee']) ? (float)$_POST['plate_fee'] : 0.00,
    'sanitary_fee' => isset($_POST['sanitary_fee']) ? (float)$_POST['sanitary_fee'] : 0.00,
    'tax_due' => isset($_POST['tax_due']) ? (float)$_POST['tax_due'] : 0.00,
    'interest_surcharge' => isset($_POST['interest_surcharge']) ? (float)$_POST['interest_surcharge'] : 0.00,
    'initial_penalty' => isset($_POST['initial_penalty']) ? (float)$_POST['initial_penalty'] : 0.00,
];

$start_date = isset($_POST['start_date']) && !empty($_POST['start_date']) ? $_POST['start_date'] : null;

try {
    $app = new Application();

    // Fetch application to get mode_of_payment and validate existence
    $db = new Database();
    $conn = $db->connect();
    $stmt = $conn->prepare("SELECT mode_of_payment FROM applications WHERE application_id = :id");
    $stmt->bindValue(':id', $app_id, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo json_encode(['status' => 'error', 'message' => 'Application not found']);
        exit;
    }

    $mode = $row['mode_of_payment'] ?? 'Annual';

    // If admin didn't provide mode, use application's mode
    // Support 'finalize' flag: if finalize=1 then move application to For Payment; otherwise create assessment as draft and keep status as For Assessment
    $finalize = isset($_POST['finalize']) && ($_POST['finalize'] === '1' || $_POST['finalize'] === 'true' || $_POST['finalize'] === 1);

    $assessment_id = $app->createAssessment($app_id, $fees, $mode, $start_date, null);
    if ($assessment_id === false) {
        throw new Exception('Failed to create assessment');
    }

    if ($finalize) {
        // Update application status to For Payment
        $stmtUp = $conn->prepare("UPDATE applications SET status = 'For Payment', status_updated_at = CURRENT_TIMESTAMP WHERE application_id = :id");
        $stmtUp->bindValue(':id', $app_id, PDO::PARAM_INT);
        $stmtUp->execute();
    } else {
        // Keep status as For Assessment
        $stmtUp = $conn->prepare("UPDATE applications SET status = 'For Assessment', status_updated_at = CURRENT_TIMESTAMP WHERE application_id = :id");
        $stmtUp->bindValue(':id', $app_id, PDO::PARAM_INT);
        $stmtUp->execute();
    }

    // Insert application history (if table exists)
    try {
        $hist = $conn->prepare("INSERT INTO application_history (application_id, user_id, action_type, details, old_status, new_status)
            VALUES (:app_id, :user_id, 'Assessment_Created', :details, 'For Assessment', 'For Payment')");
        $hist->bindValue(':app_id', $app_id, PDO::PARAM_INT);
        $hist->bindValue(':user_id', null);
        $hist->bindValue(':details', 'Assessment ID: ' . $assessment_id);
        $hist->execute();
    } catch (Exception $e) {
        // ignore if history table not present
    }

    echo json_encode(['status' => 'success', 'message' => 'Assessment created', 'assessment_id' => $assessment_id]);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit;
}
