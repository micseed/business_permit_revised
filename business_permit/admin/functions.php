<?php
// functions.php
// Shared helper functions and global constant definitions for BPLO processor pages.

// --- HELPER FUNCTIONS ---

/**
 * Returns the Tailwind CSS class for a document verification status badge.
 * @param string $status The document verification status (e.g., 'Verified_Complete').
 * @return string The CSS class string.
 */
function get_verification_badge_class($status) {
    switch ($status) {
        case 'Verified_Complete':
            return 'bg-green-100 text-green-800'; 
        case 'Rejected_Invalid':
            return 'bg-red-100 text-red-800'; 
        case 'Pending_Review':
            return 'bg-yellow-100 text-yellow-800'; 
        default:
            return 'bg-gray-100 text-gray-800';
    }
}

/**
 * Returns the Tailwind CSS class for an application status badge.
 * @param string $status The application status (e.g., 'For Verification').
 * @return string The CSS class string.
 */
function get_status_badge_class($status) {
    switch ($status) {
        case 'For Verification':
            return 'bg-yellow-100 text-yellow-800 font-semibold'; 
        case 'Pending Clearances':
            return 'bg-indigo-100 text-indigo-800 font-semibold'; 
        case 'Ready for Assessment':
            return 'bg-blue-100 text-blue-800 font-semibold'; 
        case 'Pending Payment':
            return 'bg-purple-100 text-purple-800 font-semibold'; 
        case 'License Issued':
        case 'Completed':
            return 'bg-teal-100 text-teal-800 font-semibold'; 
        case 'Declined':
        case 'Rejected with Deficiency':
            return 'bg-red-100 text-red-800 font-semibold';
        default:
            return 'bg-gray-100 text-gray-800 font-semibold';
    }
}

/**
 * Returns the phase details (tag, name, color) based on the application status.
 * @param string $status The application status.
 * @return array An array containing [phase_tag, phase_name, phase_color].
 */
function get_current_phase_details($status) {
    if ($status === 'For Verification') return ['Phase 1', 'Completeness Check', 'yellow'];
    if ($status === 'Pending Clearances') return ['Phase 2', 'Inter-Office Coordination', 'indigo'];
    if ($status === 'Ready for Assessment') return ['Phase 3', 'Tax Assessment (Ready)', 'blue'];
    if ($status === 'Pending Payment') return ['Phase 4', 'Payment Verification', 'purple'];
    if ($status === 'Payment Confirmed' || $status === 'Recommended for Approval') return ['Phase 5', 'Final Approval & Issuance', 'green'];
    if ($status === 'License Issued' || $status === 'Completed') return ['Phase 5', 'Permit Issued', 'teal'];
    return ['N/A', 'Unknown', 'gray'];
}

/**
 * Formats the owner's address for display.
 * @param array $data Application data part 1.
 * @return string The formatted address.
 */
function format_owner_address($data) {
    $parts = [];
    if (!empty($data['house_bldg_no'])) $parts[] = htmlspecialchars($data['house_bldg_no']);
    if (!empty($data['unit_no'])) $parts[] = 'Unit ' . htmlspecialchars($data['unit_no']);
    if (!empty($data['building_name'])) $parts[] = htmlspecialchars($data['building_name']);
    if (!empty($data['street'])) $parts[] = htmlspecialchars($data['street']);
    if (!empty($data['subdivision'])) $parts[] = htmlspecialchars($data['subdivision']);
    
    $loc_parts = [];
    if (!empty($data['barangay'])) $loc_parts[] = htmlspecialchars($data['barangay']);
    if (!empty($data['city_municipality'])) $loc_parts[] = htmlspecialchars($data['city_municipality']);
    if (!empty($data['province'])) $loc_parts[] = htmlspecialchars($data['province']);
    
    return (count($parts) > 0 ? implode(', ', $parts) . ', ' : '') . implode(', ', $loc_parts);
}

/**
 * Formats the business address for display.
 * @param array $data Application data part 2.
 * @return string The formatted business address.
 */
function format_biz_address($data) {
    $parts = [];
    if (!empty($data['house_bldg_no_biz'])) $parts[] = htmlspecialchars($data['house_bldg_no_biz']);
    if (!empty($data['unit_no_biz'])) $parts[] = 'Unit ' . htmlspecialchars($data['unit_no_biz']);
    if (!empty($data['building_name_biz'])) $parts[] = htmlspecialchars($data['building_name_biz']);
    if (!empty($data['street_biz'])) $parts[] = htmlspecialchars($data['street_biz']);
    if (!empty($data['subdivision_biz'])) $parts[] = htmlspecialchars($data['subdivision_biz']);

    $loc_parts = [];
    if (!empty($data['barangay_biz'])) $loc_parts[] = htmlspecialchars($data['barangay_biz']);
    // Assume Zamboanga City and Zamboanga del Sur for BPLO context
    $loc_parts[] = 'Zamboanga City';
    $loc_parts[] = 'Zamboanga del Sur'; 

    return (count( $parts) > 0 ? implode(', ', $parts) . ', ' : '') . implode(', ', $loc_parts);
}

/**
 * Formats the lessor's address for display, only if the property is rented.
 * @param array $data Application data part 2.
 * @return string The formatted address or 'N/A'.
 */
function format_lessor_address($data) {
    if (isset($data['is_rented']) && $data['is_rented'] === 'yes') {
        $parts = [];
        if (!empty($data['lessor_house_bldg_no'])) $parts[] = htmlspecialchars($data['lessor_house_bldg_no']);
        if (!empty($data['lessor_street'])) $parts[] = htmlspecialchars($data['lessor_street']);
        if (!empty($data['lessor_subdivision'])) $parts[] = htmlspecialchars($data['lessor_subdivision']);

        $loc_parts = [];
        if (!empty($data['lessor_barangay'])) $loc_parts[] = htmlspecialchars($data['lessor_barangay']);
        if (!empty($data['lessor_city'])) $loc_parts[] = htmlspecialchars($data['lessor_city']);
        if (!empty($data['lessor_province'])) $loc_parts[] = htmlspecialchars($data['lessor_province']);
        if (!empty($data['lessor_region'])) $loc_parts[] = htmlspecialchars($data['lessor_region']);

        return (count($parts) > 0 ? implode(', ', $parts) . ', ' : '') . implode(', ', $loc_parts);
    }
    return 'N/A';
}

/**
 * Formats a numeric value as Philippine Peso capitalization.
 * @param mixed $value The numeric value.
 * @return string The formatted string (e.g., '₱100,000.00').
 */
function format_capitalization($value) {
    return '₱' . number_format(floatval($value ?? 0), 2);
}

// --- DOCUMENT AND APPLICATION STATUS DEFINITIONS (Must be global for includes) ---
$document_rejection_reasons = [
    'Not_Readable_Blurry' => 'Not Readable / Blurry',
    'Expired_Invalid_Date' => 'Expired / Invalid Date',
    'Missing_Signature' => 'Missing Signature',
    'Information_Mismatch' => 'Information Mismatch (e.g., name difference)',
    'Incorrect_Document_Type' => 'Incorrect Document Type Submitted',
    'Other_Specify' => 'Other (Specify in Details)'
];

// Master list of required documents for comparison
$required_documents_map = [
    'DTI_SEC_CDA_Registration' => 'DTI/SEC/CDA Registration',
    'Barangay_Clearance' => 'Barangay Clearance',
    'Community_Tax_Certificate' => 'Community Tax Certificate (CTC)'
];