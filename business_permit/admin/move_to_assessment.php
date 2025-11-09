<?php
require_once __DIR__ . '/../classes/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$app_id = isset($_POST['app_id']) ? (int)$_POST['app_id'] : 0;
if ($app_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid application id']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->connect();

    $sql = "UPDATE applications SET status = 'For Assessment', status_updated_at = NOW() WHERE application_id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $app_id, PDO::PARAM_INT);
    $ok = $stmt->execute();

    if ($ok) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update status']);
    }
} catch (PDOException $e) {
    error_log('move_to_assessment error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
