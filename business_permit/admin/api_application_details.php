<?php
// Disable error reporting for production
error_reporting(0);
ini_set('display_errors', 0);

// Set JSON header
header('Content-Type: application/json');

require_once('functions.php');
require_once('../classes/database.php');

// Initialize response array
$response = [
    'status' => 'error',
    'message' => '',
    'data' => null
];

try {
    // Check if ID is provided
    if (!isset($_GET['id'])) {
        throw new Exception('Application ID is required');
    }

    $appId = intval($_GET['id']);
    if ($appId <= 0) {
        throw new Exception('Invalid Application ID');
    }

    $db = new Database();
    $conn = $db->connect();

    // Fetch Application Info (including owner details)
    $stmt = $conn->prepare("
        SELECT 
            a.application_id,
            a.type_of_application,
            a.mode_of_payment,
            a.business_id_no,
            a.is_registrant_owner,
            a.owner_first_name,
            a.owner_last_name,
            a.owner_middle_name,
            a.owner_extension_name,
            a.owner_birthday,
            a.owner_sex,
            a.owner_tel_no,
            a.owner_mobile_no,
            a.owner_email_address,
            a.owner_house_bldg_no,
            a.owner_unit_no,
            a.owner_building_name,
            a.owner_street,
            a.owner_subdivision,
            a.owner_province,
            a.owner_city_municipality,
            a.owner_barangay,
            a.ecp_name,
            a.ecp_contact,
            a.ecp_email,
            a.business_name,
            a.trade_name,
            a.type_of_business,
            a.reg_no,
            a.date_of_registration,
            a.tax_id_no,
            a.ctc_no,
            a.property_index_no,
            a.business_area,
            a.no_employees,
            a.male_employees,
            a.female_employees,
            a.biz_tel_no,
            a.biz_mobile_no,
            a.biz_email_address,
            a.tax_incentive,
            a.incentive_entity,
            a.barangay_biz,
            a.house_bldg_no_biz,
            a.unit_no_biz,
            a.building_name_biz,
            a.street_biz,
            a.subdivision_biz,
            a.is_rented,
            a.monthly_rental,
            a.rental_start_date,
            a.lessor_full_name,
            a.lessor_sex,
            a.lessor_contact,
            a.lessor_email,
            a.lessor_region,
            a.lessor_province,
            a.lessor_city,
            a.lessor_barangay,
            a.lessor_house_bldg_no,
            a.lessor_street,
            a.lessor_subdivision,
            a.status,
            a.declined_reason,
            a.submitted_at,
            u.username as applicant_username,
            -- applicant profile fields may not exist in all schemas; owner fields in `applications` are authoritative
            CONCAT(adm.admin_full_name, ' (', adm.department_unit, ')') as declined_by_admin
        FROM applications a
        LEFT JOIN users u ON a.applicant_user_id = u.user_id
        /* applicant_profiles may not exist or may have different columns in some deployments.
           We avoid joining it here to prevent SQL errors; use application owner fields instead. */
        LEFT JOIN admin_profiles adm ON a.declined_by_user_id = adm.user_id
        WHERE a.application_id = :appId
    ");
    $stmt->bindParam(':appId', $appId, PDO::PARAM_INT);
    $stmt->execute();
    $part1_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$part1_data) {
        throw new Exception('Application not found');
    }

    // Fetch Business Activities
    $stmt = $conn->prepare("
        SELECT ba.*
        FROM business_activities ba
        WHERE ba.application_id = :appId
    ");
    $stmt->bindParam(':appId', $appId, PDO::PARAM_INT);
    $stmt->execute();
    $business_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Document Summary
    $stmt = $conn->prepare("
        SELECT 
            d.document_id,
            d.document_type,
            d.uploaded_filename,
            d.uploaded_filepath,
            d.uploaded_at,
            d.verification_status,
            d.rejection_reason,
            d.rejection_details,
            /* Try to resolve verifier name from admin_profiles.admin_full_name; fallback to users.username */
            COALESCE(adm.admin_full_name, u.username, '') as verified_by_name
        FROM application_documents d
        LEFT JOIN users u ON d.verified_by_user_id = u.user_id
        LEFT JOIN admin_profiles adm ON u.user_id = adm.user_id
        WHERE d.application_id = :appId
    ");
    $stmt->bindParam(':appId', $appId, PDO::PARAM_INT);
    $stmt->execute();
    
    $documents = [];
    while ($doc = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $documents[] = [
            'type' => $doc['document_type'],
            'title' => ucwords(str_replace('_', ' ', $doc['document_type'])),
            'filename' => $doc['uploaded_filename'],
            'filepath' => $doc['uploaded_filepath'],
            'verification_status' => $doc['verification_status'],
            'rejection_reason' => $doc['rejection_reason'],
            'rejection_details' => $doc['rejection_details'],
            'uploaded_at' => $doc['uploaded_at'],
            // Status: Uploaded if filename/path exists, otherwise Missing
            'status' => (!empty($doc['uploaded_filename']) || !empty($doc['uploaded_filepath'])) ? 'Uploaded' : 'Missing',
            'verified_by' => $doc['verified_by_name']
        ];
    }

    // Prepare response data (match frontend structure: part1_data, part2_data, part3_data/document_summary)
    $response['status'] = 'success';
    $response['data'] = [
        // The applications table contains both owner (part1) and business/lessor (part2) fields
        'part1_data' => $part1_data,
        'part2_data' => $part1_data,
        'business_activities' => $business_activities,
        'document_summary' => $documents
    ];

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
} finally {
    // PDO connection closes automatically when variable is destroyed
    $conn = null;
}

// Send response
echo json_encode($response);
?>