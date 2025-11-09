<?php
session_start();
require_once "../classes/database.php";

if (!isset($_GET['permit']) || empty($_GET['permit'])) {
    header("Location: userdashboard.php");
    exit;
}

$permit_number = $_GET['permit'];
$db = new Database();
$conn = $db->connect();

try {
    // Get permit details
    $sql = "SELECT bp.*, a.business_name, a.owner_first_name, a.owner_last_name, 
                   a.business_address, a.business_type, a.mode_of_payment
            FROM business_permits bp
            JOIN applications a ON bp.application_id = a.application_id
            WHERE bp.permit_number = :permit_number";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':permit_number', $permit_number);
    $stmt->execute();
    $permit = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$permit) {
        header("Location: userdashboard.php");
        exit;
    }
} catch (Exception $e) {
    error_log("Error fetching permit: " . $e->getMessage());
    header("Location: userdashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Permit</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white p-8 rounded-lg shadow-lg max-w-3xl mx-auto">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold">BUSINESS PERMIT</h1>
                <p class="text-gray-600">Permit #: <?php echo htmlspecialchars($permit_number); ?></p>
            </div>

            <div class="mb-8">
                <h2 class="text-xl font-semibold mb-4">Business Information</h2>
                <p><strong>Business Name:</strong> <?php echo htmlspecialchars($permit['business_name']); ?></p>
                <p><strong>Owner:</strong> <?php echo htmlspecialchars($permit['owner_first_name'] . ' ' . $permit['owner_last_name']); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($permit['business_address']); ?></p>
                <p><strong>Business Type:</strong> <?php echo htmlspecialchars($permit['business_type']); ?></p>
            </div>

            <div class="mb-8">
                <h2 class="text-xl font-semibold mb-4">Permit Details</h2>
                <p><strong>Issue Date:</strong> <?php echo date('F d, Y', strtotime($permit['issue_date'])); ?></p>
                <p><strong>Expiry Date:</strong> <?php echo date('F d, Y', strtotime($permit['expiry_date'])); ?></p>
            </div>

            <div class="mb-8">
                <p class="text-sm text-gray-600 italic">
                    This permit authorizes the above-named business to operate within the city limits, 
                    subject to applicable laws and regulations. This permit must be displayed prominently 
                    at the business location.
                </p>
            </div>

            <div class="text-center mt-8">
                <button onclick="window.print()" class="bg-blue-500 text-white px-6 py-2 rounded hover:bg-blue-600 mr-4 no-print">
                    Print Permit
                </button>
                <a href="userdashboard.php" class="bg-gray-500 text-white px-6 py-2 rounded hover:bg-gray-600 inline-block no-print">
                    Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</body>
</html>