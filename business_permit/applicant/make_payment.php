<?php
session_start();
require_once "../classes/database.php";
require_once "../classes/user.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get application ID from URL
$application_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($application_id === 0) {
    header("Location: userdashboard.php");
    exit;
}

// Initialize Database connection
$db = new Database();
$conn = $db->connect();

// Fetch assessment details
try {
    $sql = "SELECT 
        a.*,
        ass.assessment_id,
        ass.start_date as date_assessed,
        ass.regulatory_fee,
        ass.garbage_fee,
        ass.signboard_fee,
        ass.mayors_permit_fee,
        ass.sanitary_fee,
        ass.building_fee,
        ass.zoning_fee,
        ass.non_essential_fee,
        ass.essential_fee
    FROM applications a
    LEFT JOIN assessments ass ON a.application_id = ass.application_id
    WHERE a.application_id = :application_id AND a.applicant_user_id = :user_id
    AND a.status = 'For Payment'";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':application_id', $application_id, PDO::PARAM_INT);
    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        header("Location: userdashboard.php");
        exit;
    }

    // Calculate total amount
    $total_fees = $data['regulatory_fee'] + 
                  $data['garbage_fee'] + 
                  $data['signboard_fee'] + 
                  $data['mayors_permit_fee'] + 
                  $data['sanitary_fee'] + 
                  $data['building_fee'] + 
                  $data['zoning_fee'] + 
                  $data['non_essential_fee'] + 
                  $data['essential_fee'];

} catch(PDOException $e) {
    error_log("Error: " . $e->getMessage());
    header("Location: userdashboard.php?error=database");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Payment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8 max-w-5xl">
        <!-- Back Button -->
        <div class="mb-6">
            <a href="userdashboard.php" class="inline-flex items-center text-blue-600 hover:text-blue-800">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Dashboard
            </a>
        </div>

        <!-- Payment Summary -->
        <div class="bg-white shadow-md rounded-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Payment Summary</h2>
            <div class="mb-4">
                <p><strong>Business Name:</strong> <?php echo htmlspecialchars($data['business_name']); ?></p>
                <p><strong>Application ID:</strong> <?php echo htmlspecialchars($data['application_id']); ?></p>
                <p><strong>Total Amount Due:</strong> ₱<?php echo number_format($total_fees, 2); ?></p>
            </div>
        </div>

        <!-- Payment Options -->
        <div class="bg-white shadow-md rounded-lg p-6">
            <h2 class="text-xl font-bold mb-4">Select Payment Method</h2>
            
            <!-- Online Payment Option -->
            <div class="mb-6 p-4 border rounded-lg hover:border-blue-500 transition cursor-pointer"
                 onclick="showPaymentModal('online')">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-8 h-8 text-blue-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                  d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                        <div>
                            <h3 class="font-semibold text-lg">Pay Online</h3>
                            <p class="text-gray-600">Pay using credit/debit card</p>
                        </div>
                    </div>
                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </div>
            </div>

            <!-- Onsite Payment Option -->
            <div class="p-4 border rounded-lg hover:border-blue-500 transition cursor-pointer"
                 onclick="showPaymentModal('onsite')">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-8 h-8 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                  d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                        </svg>
                        <div>
                            <h3 class="font-semibold text-lg">Pay Onsite</h3>
                            <p class="text-gray-600">Pay at City Treasury Office</p>
                        </div>
                    </div>
                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modals -->
    <!-- Online Payment Modal -->
    <div id="onlinePaymentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center">
        <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
            <h3 class="text-xl font-bold mb-4">Online Payment</h3>
            <p class="mb-4">You'll be redirected to our secure payment gateway to complete your payment of ₱<?php echo number_format($total_fees, 2); ?></p>
            <form action="process_payment.php" method="POST">
                <input type="hidden" name="application_id" value="<?php echo $application_id; ?>">
                <input type="hidden" name="amount" value="<?php echo $total_fees; ?>">
                <input type="hidden" name="payment_method" value="online">
                <div class="flex justify-end space-x-4">
                    <button type="button" onclick="hidePaymentModals()" class="px-4 py-2 text-gray-600 hover:text-gray-800">Cancel</button>
                    <button type="submit" class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600">Proceed to Payment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Onsite Payment Modal -->
    <div id="onsitePaymentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center">
        <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
            <h3 class="text-xl font-bold mb-4">Onsite Payment Instructions</h3>
            <div class="mb-6">
                <p class="mb-2">To pay onsite, please:</p>
                <ol class="list-decimal list-inside space-y-2">
                    <li>Print the Tax Order of Payment from the assessment view</li>
                    <li>Visit the City Treasury Office during business hours (8:00 AM - 5:00 PM)</li>
                    <li>Present the printed Tax Order</li>
                    <li>Make the payment at the designated counter</li>
                </ol>
                <p class="mt-4 text-sm text-gray-600">Note: Please bring a valid ID for verification purposes.</p>
            </div>
            <div class="flex justify-between">
                <a href="view_assessment.php?id=<?php echo $application_id; ?>" 
                   class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600">
                    View/Print Tax Order
                </a>
                <button onclick="hidePaymentModals()" 
                        class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        function showPaymentModal(type) {
            hidePaymentModals(); // Hide all modals first
            const modal = document.getElementById(type + 'PaymentModal');
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }

        function hidePaymentModals() {
            const modals = document.querySelectorAll('[id$="PaymentModal"]');
            modals.forEach(modal => {
                modal.style.display = 'none';
            });
            document.body.style.overflow = 'auto';
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('[id$="PaymentModal"]');
            modals.forEach(modal => {
                if (event.target === modal) {
                    hidePaymentModals();
                }
            });
        }
    </script>
</body>
</html>