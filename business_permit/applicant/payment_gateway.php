<?php
session_start();
require_once "../classes/database.php";

// Check if user is logged in and payment session exists
if (!isset($_SESSION['user_id'])) {
    error_log("User not logged in on payment gateway");
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['payment'])) {
    error_log("No payment session found on payment gateway");
    header("Location: userdashboard.php");
    exit;
}

$payment = $_SESSION['payment'];
error_log("Payment session data: " . print_r($payment, true));

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = new Database();
        $conn = $db->connect();

        // Start transaction
        $conn->beginTransaction();

        // 1. Update payment status
        $update_payment_sql = "UPDATE assessment_payments 
                             SET status = 'Paid',
                                 paid_at = NOW()
                             WHERE assessment_id = :assessment_id";
        
        $stmt = $conn->prepare($update_payment_sql);
        $stmt->bindParam(':assessment_id', $payment['assessment_id'], PDO::PARAM_INT);
        $stmt->execute();

        // 2. Update application status to For Issuance
        $update_app_sql = "UPDATE applications 
                          SET status = 'For Issuance',
                              updated_at = NOW()
                          WHERE application_id = :application_id";
        
        $stmt = $conn->prepare($update_app_sql);
        $stmt->bindParam(':application_id', $payment['application_id'], PDO::PARAM_INT);
        $stmt->execute();

        // Commit transaction
        $conn->commit();

        // Clear payment session
        unset($_SESSION['payment']);
        
        // Redirect back to dashboard
        header("Location: userdashboard.php?status=paid");
        exit;

    } catch (Exception $e) {
        // Rollback transaction on error
        if (isset($conn)) {
            $conn->rollBack();
        }
        
        // Log error
        error_log("Payment Gateway Error: " . $e->getMessage());
        
        $error = "Payment processing failed. Please try again later.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full mx-4">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <!-- Payment Gateway Header -->
                <div class="text-center mb-8">
                    <h1 class="text-2xl font-bold text-gray-800">Secure Payment Gateway</h1>
                    <p class="text-gray-600 mt-2">Payment Reference: <?php echo htmlspecialchars($payment['payment_reference']); ?></p>
                </div>

                <!-- Amount Display -->
                <div class="bg-gray-50 rounded-lg p-6 mb-8">
                    <p class="text-center text-gray-600">Amount to Pay</p>
                    <p class="text-center text-3xl font-bold text-gray-800">₱<?php echo number_format($payment['amount'], 2); ?></p>
                </div>

                <?php if (isset($error)): ?>
                    <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Payment Form -->
                <form method="POST" id="paymentForm" class="space-y-6">
                    <!-- Card Number -->
                    <div>
                        <label for="cardNumber" class="block text-sm font-medium text-gray-700">Card Number</label>
                        <input type="text" id="cardNumber" name="cardNumber" required
                               pattern="[0-9]{16}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                               placeholder="1234 5678 9012 3456">
                    </div>

                    <!-- Expiry and CVV -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="expiry" class="block text-sm font-medium text-gray-700">Expiry Date</label>
                            <input type="text" id="expiry" name="expiry" required
                                   pattern="(0[1-9]|1[0-2])\/[0-9]{2}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                   placeholder="MM/YY">
                        </div>
                        <div>
                            <label for="cvv" class="block text-sm font-medium text-gray-700">CVV</label>
                            <input type="text" id="cvv" name="cvv" required
                                   pattern="[0-9]{3,4}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                   placeholder="123">
                        </div>
                    </div>

                    <!-- Cardholder Name -->
                    <div>
                        <label for="cardholderName" class="block text-sm font-medium text-gray-700">Cardholder Name</label>
                        <input type="text" id="cardholderName" name="cardholderName" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                               placeholder="John Doe">
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Pay ₱<?php echo number_format($payment['amount'], 2); ?>
                    </button>

                    <!-- Cancel Button -->
                    <a href="view_assessment.php?id=<?php echo $payment['application_id']; ?>" 
                       class="block text-center mt-4 text-gray-600 hover:text-gray-800">
                        Cancel Payment
                    </a>
                </form>
            </div>

            <!-- Security Notice -->
            <div class="mt-6 text-center text-sm text-gray-500">
                <p class="flex items-center justify-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    Secured by SSL Encryption
                </p>
            </div>
        </div>
    </div>

    <script>
        // Format card number with spaces
        document.getElementById('cardNumber').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '').substring(0, 16);
            e.target.value = value;
        });

        // Format expiry date
        document.getElementById('expiry').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });

        // Format CVV
        document.getElementById('cvv').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '').substring(0, 4);
            e.target.value = value;
        });

        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Show loading state
            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;
            submitButton.disabled = true;
            submitButton.innerHTML = 'Processing...';

            // Simulate payment processing (in real implementation, this would call your payment provider)
            setTimeout(() => {
                this.submit();
            }, 2000);
        });
    </script>
</body>
</html>