<?php
require_once "../classes/database.php";

try {
    $db = new Database();
    $conn = $db->connect();

    // Start transaction
    $conn->beginTransaction();

    // Delete from assessment_payments first (due to foreign key constraints)
    $sql = "DELETE ap FROM assessment_payments ap
            INNER JOIN assessments a ON ap.assessment_id = a.assessment_id
            WHERE a.application_id IN (3, 8)";
    $conn->exec($sql);

    // Delete from assessments
    $sql = "DELETE FROM assessments WHERE application_id IN (3, 8)";
    $conn->exec($sql);

    // Finally delete from applications
    $sql = "DELETE FROM applications WHERE application_id IN (3, 8)";
    $conn->exec($sql);

    // Commit transaction
    $conn->commit();
    
    echo "Applications with IDs 3 and 8 have been successfully deleted.";

} catch (PDOException $e) {
    if ($conn) {
        $conn->rollBack();
    }
    echo "Error deleting applications: " . $e->getMessage();
}
?>