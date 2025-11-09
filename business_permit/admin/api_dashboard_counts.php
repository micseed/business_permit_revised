<?php
// api_dashboard_counts.php

// Set the content type header to ensure the browser/JS handles it as JSON
header('Content-Type: application/json');

// Ensure the path to your Application class is correct
require_once "../classes/application.php";



try {
    // 1. Initialize Application class (which handles DB connection)
    $app = new Application();
    
    // 2. Fetch all necessary data
    $counts = $app->getApplicationCounts(); // Fetches the summary counts

    // Fetch the list data for the dashboard tables
   $tables = [
        'verification_list' => $app->getApplicationsForVerification(),
        'assessment_list' => $app->getApplicationsForAssessment(),
        'payment_list' => $app->getApplicationsForPayment(),
        // --- ADDED NEW LISTS HERE ---
        'issuance_list' => $app->getApplicationsForIssuance(),      // NEW
        'issued_list' => $app->getApplicationsLicenseIssued(),     // NEW
        'declined_list' => $app->getApplicationsDeclined(),        // NEW
        // ------------------------------
        'all_applications_list' => $app->getAllApplicationsSummary(),
    ];

    // 3. Return the data as a JSON response with the corrected structure
    echo json_encode([
        'status' => 'success',
        'data' => [
            // Summary Counts for the cards
          // In api_dashboard_counts.php, update the 'counts' array structure:

            'counts' => [
                'total_applications' => (int)($counts['total_applications'] ?? 0),
                'for_verification' => (int)($counts['for_verification'] ?? 0),
                'for_assessment' => (int)($counts['for_assessment'] ?? 0),
                'for_payment' => (int)($counts['for_payment'] ?? 0),
                // --- ADDED KEYS ---
                'for_issuance' => (int)($counts['for_issuance'] ?? 0),
                'license_issued' => (int)($counts['license_issued'] ?? 0),
                // ------------------
                'declined_applications' => (int)($counts['declined_applications'] ?? 0),
            ],
            // Table Data Lists
            'tables' => $tables
        ]
    ]);

} catch (Exception $e) {
    // Handle any exceptions (like DB connection errors)
    http_response_code(500); 
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to retrieve dashboard data. ' . $e->getMessage()
    ]);
}
// Note: The closing brace } was missing in the original file, it is now correctly omitted 
// or assumed to be at the end of the file for PHP code if not using closing tag ?>