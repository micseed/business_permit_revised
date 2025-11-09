<?php
session_start();
require_once "../classes/Database.php";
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
    $sql = "WITH latest_assessment AS (
        SELECT * FROM assessments 
        WHERE application_id = :application_id 
        ORDER BY created_at DESC 
        LIMIT 1
    ),
    business_info AS (
        SELECT 
            application_id,
            GROUP_CONCAT(DISTINCT description SEPARATOR ', ') as line_of_business,
            SUM(essential) as total_essential,
            SUM(non_essential) as total_non_essential,
            SUM(capital) as capital_investment
        FROM business_activities
        WHERE application_id = :application_id
        GROUP BY application_id
    )
    SELECT 
        a.*,
        COALESCE(a.business_id_no, CONCAT('ZC-', LPAD(a.application_id, 6, '0'))) as formatted_business_id,
        ass.assessment_id,
        ass.created_at as date_assessed,
        ass.garbage_fee,
        ass.mayors_permit_fee,
        ass.plate_fee,
        ass.sanitary_fee,
        ass.tax_due,
        ass.interest_surcharge,
        ass.initial_penalty,
        ass.total,
        ass.grand_total,
        bi.line_of_business,
        bi.total_essential as essential,
        bi.total_non_essential as non_essential,
        bi.capital_investment,
        (SELECT payment_id FROM assessment_payments WHERE assessment_id = ass.assessment_id ORDER BY created_at DESC LIMIT 1) as payment_id
    FROM applications a
    LEFT JOIN latest_assessment ass ON a.application_id = ass.application_id
    LEFT JOIN business_info bi ON a.application_id = bi.application_id
    WHERE a.application_id = :application_id 
    AND a.applicant_user_id = :user_id";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':application_id', $application_id, PDO::PARAM_INT);
    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $data = $stmt->fetch(PDO::FETCH_ASSOC);    if (!$data) {
        header("Location: userdashboard.php");
        exit;
    }

    // Set default values for null fields
    $data['garbage_fee'] = $data['garbage_fee'] ?? 0;
    $data['plate_fee'] = $data['plate_fee'] ?? 0;
    $data['mayors_permit_fee'] = $data['mayors_permit_fee'] ?? 0;
    $data['sanitary_fee'] = $data['sanitary_fee'] ?? 0;
    $data['tax_due'] = $data['tax_due'] ?? 0;
    $data['essential'] = $data['essential'] ?? 0;
    $data['non_essential'] = $data['non_essential'] ?? 0;
    $data['interest_surcharge'] = $data['interest_surcharge'] ?? 0;
    $data['initial_penalty'] = $data['initial_penalty'] ?? 0;
    
    // Calculate totals
    $total_regulatory = floatval($data['garbage_fee']) + floatval($data['plate_fee']);
    $total_permits = floatval($data['mayors_permit_fee']) + floatval($data['sanitary_fee']);
    
    // Calculate total fees including essential and non-essential from business_activities
    $total_business_fees = floatval($data['essential']) + floatval($data['non_essential']);
    
    // Total includes assessment fees plus business activity fees
    $total_fees = floatval($data['total']) + $total_business_fees;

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
    <title>Assessment and Payment Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print {
                display: none;
            }
            .print-only {
                display: block;
            }
            @page {
                margin: 1cm;
            }
        }
        .print-only {
            display: none;
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8 max-w-5xl">
        <!-- Back Button and Actions - No Print -->
        <div class="no-print mb-6 flex justify-between items-center">
            <a href="userdashboard.php" class="inline-flex items-center text-blue-600 hover:text-blue-800">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Dashboard
            </a>
            <?php 
            // Check if payment is needed and not already paid
            if (!isset($data['payment_id']) && isset($data['assessment_id'])): 
                if ($data['status'] === 'For Payment' || stripos($data['status'], 'payment') !== false):
            ?>
            <a href="make_payment.php?id=<?php echo htmlspecialchars($application_id); ?>" 
               class="inline-flex items-center px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold rounded-lg shadow-md transition duration-150">
                <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                </svg>
                Proceed to Payment
            </a>
            <?php 
                endif;
            endif; 
            ?>
        </div>

        <!-- Header Information -->
        <div class="bg-white shadow-md rounded-lg p-6 mb-6">
            <div class="print-only text-center mb-6">
                <h1 class="text-2xl font-bold">BUSINESS PERMIT AND LICENSING SYSTEM</h1>
                <p>Tax Order of Payment</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="mb-2"><strong>Business ID:</strong> <?php echo htmlspecialchars($data['formatted_business_id']); ?></p>
                    <p class="mb-2"><strong>Payment ID:</strong> <?php echo htmlspecialchars($data['payment_id'] ?? 'Not yet assigned'); ?></p>
                    <p class="mb-2"><strong>Date Assessed:</strong> <?php echo htmlspecialchars(date('F d, Y', strtotime($data['date_assessed']))); ?></p>
                    <p class="mb-2"><strong>Business Name:</strong> <?php echo htmlspecialchars($data['business_name']); ?></p>
                    <p class="mb-2"><strong>Business Address:</strong> <?php 
                        $address_parts = array_filter([
                            $data['unit_no_biz'] ?? '',
                            $data['house_bldg_no_biz'] ?? '',
                            $data['building_name_biz'] ?? '',
                            $data['street_biz'] ?? '',
                            $data['subdivision_biz'] ?? '',
                            $data['barangay_biz'] ?? ''
                        ], function($part) { return !empty($part) && $part !== 'Not specified'; });
                        echo !empty($address_parts) ? htmlspecialchars(implode(', ', $address_parts)) : 'Not specified';
                    ?></p>
                    <p class="mb-2"><strong>Line of Business:</strong> <?php echo htmlspecialchars($data['line_of_business'] ?? 'Not specified'); ?></p>
                </div>
                <div>
                    <p class="mb-2"><strong>Owner's Name:</strong> <?php echo htmlspecialchars($data['owner_first_name'] . ' ' . $data['owner_last_name']); ?></p>
                    <p class="mb-2"><strong>Tax Year:</strong> <?php echo date('Y'); ?></p>
                    <p class="mb-2"><strong>Line of Business:</strong> <?php echo htmlspecialchars($data['line_of_business']); ?></p>
                    <p class="mb-2"><strong>Capital Investment:</strong> ₱<?php echo number_format($data['capital_investment'], 2); ?></p>
                </div>
            </div>
        </div>

        <!-- Assessment Table -->
        <div class="bg-white shadow-md rounded-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Assessment Details</h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fee Type</th>
                            <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <!-- Regulatory Fees -->
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Garbage Fee</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['garbage_fee'], 2); ?></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Plate Fee</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['plate_fee'], 2); ?></td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 text-sm font-semibold text-gray-900">Total Regulatory Fees</td>
                            <td class="px-6 py-4 text-sm font-semibold text-gray-900 text-right">₱<?php echo number_format($total_regulatory, 2); ?></td>
                        </tr>

                        <!-- Permit Fees -->
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Mayor's Permit Fee</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['mayors_permit_fee'], 2); ?></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Sanitary Fee</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['sanitary_fee'], 2); ?></td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 text-sm font-semibold text-gray-900">Total Permit Fees</td>
                            <td class="px-6 py-4 text-sm font-semibold text-gray-900 text-right">₱<?php echo number_format($total_permits, 2); ?></td>
                        </tr>

                        <!-- Tax and Other Fees -->
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Tax Due</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['tax_due'], 2); ?></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Essential Fee</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['essential'], 2); ?></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Non-Essential Fee</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['non_essential'], 2); ?></td>
                        </tr>

                        <!-- Interest and Penalties -->
                        <?php if ($data['interest_surcharge'] > 0 || $data['initial_penalty'] > 0): ?>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Interest/Surcharge</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['interest_surcharge'], 2); ?></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Initial Penalty</td>
                            <td class="px-6 py-4 text-sm text-gray-900 text-right">₱<?php echo number_format($data['initial_penalty'], 2); ?></td>
                        </tr>
                        <?php endif; ?>

                        <!-- Total -->
                        <tr class="bg-gray-100">
                            <td class="px-6 py-4 text-base font-bold text-gray-900">TOTAL AMOUNT DUE</td>
                            <td class="px-6 py-4 text-base font-bold text-gray-900 text-right">₱<?php echo number_format($total_fees, 2); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex justify-between items-center space-x-4 no-print">
            <!-- Print Button -->
            <button onclick="window.print()" class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 transition">
                <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Print Tax Order
            </button>

            <!-- Payment Options -->
            <div class="space-x-4">
                <button onclick="showPaymentModal('online')" class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600 transition">
                    Pay Online
                </button>
                <button onclick="showPaymentModal('onsite')" class="bg-yellow-500 text-white px-6 py-2 rounded-lg hover:bg-yellow-600 transition">
                    Pay Onsite
                </button>
            </div>
        </div>

        <!-- Payment Modals -->
        <!-- Online Payment Modal -->
        <div id="onlinePaymentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center">
            <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
                <h3 class="text-xl font-bold mb-4">Online Payment</h3>
                <p class="mb-4">You'll be redirected to our secure payment gateway to complete your payment of ₱<?php echo number_format($total_fees, 2); ?></p>
                <form id="onlinePaymentForm" action="process_payment.php" method="POST">
                    <input type="hidden" name="application_id" value="<?php echo htmlspecialchars($application_id); ?>">
                    <input type="hidden" name="amount" value="<?php echo htmlspecialchars($total_fees); ?>">
                    <input type="hidden" name="payment_method" value="online">
                    <?php if (function_exists('csrf_token')): ?>
                        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                    <?php endif; ?>
                    <div id="paymentErrorContainer" class="hidden bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4">
                        <p id="paymentErrorMessage"></p>
                    </div>
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4">
                            <p><?php echo htmlspecialchars($_SESSION['error']); ?></p>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>
                    <div class="flex justify-end space-x-4">
                        <button type="button" onclick="hidePaymentModals()" class="px-4 py-2 text-gray-600 hover:text-gray-800">Cancel</button>
                        <button type="submit" id="proceedToPaymentBtn" class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600">
                            Proceed to Payment
                        </button>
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
                        <li>Print the Tax Order of Payment</li>
                        <li>Visit the City Treasury Office</li>
                        <li>Present the printed Tax Order</li>
                        <li>Make the payment at the designated counter</li>
                    </ol>
                </div>
                <div class="flex justify-end">
                    <button onclick="hidePaymentModals()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('onlinePaymentForm');
            const errorContainer = document.getElementById('paymentErrorContainer');
            const errorMessage = document.getElementById('paymentErrorMessage');

            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    // Hide any previous error messages
                    errorContainer.classList.add('hidden');
                    submitPaymentForm(form, errorContainer, errorMessage);
                });
            }
        });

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

        function submitPaymentForm(form, errorContainer, errorMessage) {
            const submitButton = document.getElementById('proceedToPaymentBtn');
            
            try {
                const applicationId = form.querySelector('[name="application_id"]').value;
                const amount = form.querySelector('[name="amount"]').value;
                
                if (!applicationId || !amount) {
                    throw new Error('Missing required payment information');
                }
                
                // Disable the submit button to prevent double submission
                submitButton.disabled = true;
                submitButton.innerHTML = 'Processing...';
                
                // Create FormData object
                const formData = new FormData(form);
                
                // Submit using fetch API
                fetch(form.action, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Redirect to payment gateway
                        window.location.href = data.redirect;
                    } else {
                        // Show error in the form
                        errorContainer.classList.remove('hidden');
                        errorMessage.textContent = data.error || 'Payment processing failed';
                        submitButton.disabled = false;
                        submitButton.innerHTML = 'Proceed to Payment';
                    }
                })
                .catch(error => {
                    // Show error in the form
                    errorContainer.classList.remove('hidden');
                    errorMessage.textContent = error.message || 'An error occurred while processing the payment';
                    submitButton.disabled = false;
                    submitButton.innerHTML = 'Proceed to Payment';
                });
            } catch (error) {
                // Show error in the form
                errorContainer.classList.remove('hidden');
                errorMessage.textContent = error.message;
                submitButton.disabled = false;
                submitButton.innerHTML = 'Proceed to Payment';
            }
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

        // Add event listener for form submission
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('onlinePaymentForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (!submitPaymentForm()) {
                        e.preventDefault();
                    }
                });
            }
        });
    </script>
</body>
</html>