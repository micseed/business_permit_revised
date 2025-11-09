<?php
session_start();
require_once "../classes/database.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$applicant_id = $_SESSION['user_id'] ?? 0;
if ($applicant_id === 0) {
    header("Location: login.php");
    exit;
}

$history_apps = [];
$db_error = null;
try {
    $db = new Database();
    $conn = $db->connect();

    $sql_history = "SELECT 
                a.application_id AS id, 
                a.business_id_no,
                a.declined_reason,
                a.owner_first_name,
                a.owner_last_name,
                a.business_name,
                a.type_of_application,
                DATE(a.submitted_at) AS date_of_application,
                a.status
            FROM 
                applications a
            WHERE 
                a.applicant_user_id = :applicant_id
                AND a.status IN ('Declined', 'License Issued')
            ORDER BY 
                a.status_updated_at DESC, a.submitted_at DESC";

    $stmt = $conn->prepare($sql_history);
    $stmt->bindParam(':applicant_id', $applicant_id, PDO::PARAM_INT);
    $stmt->execute();
    $history_apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $db_error = "Database Error: Could not load history. " . $e->getMessage();
}

foreach ($history_apps as &$h) {
    if (empty($h['business_id_no'])) {
        $h['business_id_no'] = 'ZC-' . str_pad($h['id'], 6, '0', STR_PAD_LEFT);
    }
}
unset($h);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My History - Applicant</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="max-w-6xl mx-auto py-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold">My History</h1>
            <a href="userdashboard.php" class="px-4 py-2 bg-yellow-500 text-gray-900 rounded-lg">Back to Dashboard</a>
        </div>

        <div class="bg-white p-6 rounded-lg shadow">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Identification No.</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name of Owner</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type of Application</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date of Application</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Decline Reason</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($history_apps)): ?>
                            <?php foreach ($history_apps as $h): 
                                $status_value = $h['status'] ?? 'N/A';
                                $status_css = strtolower(str_replace(' ', '_', $status_value));
                            ?>
                                <tr>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($h['business_id_no'] ?? 'N/A'); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($h['owner_first_name']).' '.htmlspecialchars($h['owner_last_name']); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($h['business_name']); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars(ucfirst($h['type_of_application'])); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($h['date_of_application']); ?></td>
                                    <td class="px-6 py-4 text-sm"><span class="status-<?php echo $status_css; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_',' ',$status_value))); ?></span></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?php echo ($status_value === 'Declined') ? htmlspecialchars($h['declined_reason'] ?? '') : '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">No history yet. Declined or issued applications will appear here.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($db_error): ?><p class="text-red-500 mt-4"><?php echo $db_error; ?></p><?php endif; ?>
        </div>
    </div>
</body>
</html>