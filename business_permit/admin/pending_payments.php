<?php
session_start();
require_once "../classes/database.php";

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../applicant/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();

// Get all pending payments
$sql = "SELECT 
            p.*,
            a.business_name,
            a.owner_first_name,
            a.owner_last_name,
            a.application_id
        FROM assessment_payments p
        INNER JOIN assessments ass ON p.assessment_id = ass.assessment_id
        INNER JOIN applications a ON ass.application_id = a.application_id
        WHERE p.status = 'Pending'
        ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$pending_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Payments</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6">Pending Payments</h1>
        
        <div class="bg-white shadow-md rounded-lg p-6">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Business</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Owner</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($pending_payments as $payment): ?>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?php echo htmlspecialchars($payment['payment_reference']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?php echo htmlspecialchars($payment['business_name']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?php echo htmlspecialchars($payment['owner_first_name'] . ' ' . $payment['owner_last_name']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                ₱<?php echo number_format($payment['amount'], 2); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?php echo date('M d, Y', strtotime($payment['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium">
                                <button onclick="verifyPayment(<?php echo $payment['payment_id']; ?>, <?php echo $payment['application_id']; ?>)"
                                        class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600 transition">
                                    Verify Payment
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function verifyPayment(paymentId, applicationId) {
            if (confirm('Are you sure you want to verify this payment?')) {
                fetch('verify_payment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        payment_id: paymentId,
                        application_id: applicationId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Payment verified successfully');
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('Error verifying payment');
                    console.error('Error:', error);
                });
            }
        }
    </script>
</body>
</html>