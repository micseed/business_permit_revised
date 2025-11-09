<?php
// Application.php

require_once "../classes/database.php";

class Application {
    private $conn;

    /**
     * Constructor: Initializes the database connection.
     */
    public function __construct() {
        $db = new Database();
        // Connects to the database using the configuration in database.php
        $this->conn = $db->connect(); 
    }

    // =========================================================================
    // BPLO DASHBOARD & VIEW METHODS
    // =========================================================================

    /**
     * Fetches a summary list of all applications for the dashboard view.
     * @return array An array of application summaries.
     */
    public function getAllApplicationsSummary(): array {
        // Query to fetch key fields for the dashboard table
     // Exclude applications that have been Declined — they are shown in a separate Declined table
     $sql = "SELECT application_id, applicant_user_id, owner_first_name, owner_last_name, 
              business_name, submitted_at, status
          FROM applications
          WHERE status != 'Declined'
          ORDER BY submitted_at DESC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC); 
        } catch (PDOException $e) {
            error_log("Error fetching all applications: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Fetches complete details for a single application, including associated documents.
     * @param int $application_id The ID of the application.
     * @return array|null The complete application data including documents, or null if not found.
     */
    public function getApplicationDetails(int $application_id): ?array {
        // Fetch main application details
        $sql_app = "SELECT * FROM applications WHERE application_id = :id";
        $stmt_app = $this->conn->prepare($sql_app);
        $stmt_app->bindParam(':id', $application_id, PDO::PARAM_INT);
        $stmt_app->execute();
        $application_details = $stmt_app->fetch(PDO::FETCH_ASSOC);

        if (!$application_details) {
            return null; // Application not found
        }

        // Fetch associated documents (Documents should be stored in 'application_documents' table)
        $sql_docs = "SELECT document_type, uploaded_filename, uploaded_filepath, uploaded_at, verification_status
                     FROM application_documents 
                     WHERE application_id = :id";
        $stmt_docs = $this->conn->prepare($sql_docs);
        $stmt_docs->bindParam(':id', $application_id, PDO::PARAM_INT);
        $stmt_docs->execute();
        $documents = $stmt_docs->fetchAll(PDO::FETCH_ASSOC);

        // Append documents to the main application data
        $application_details['documents'] = $documents;

        return $application_details;
    }

    /**
     * Fetches all declined applications for the dashboard.
     * @return array List of declined applications
     */
    public function getApplicationsDeclined(): array {
        $sql = "SELECT 
                    a.application_id,
                    a.business_name,
                    a.owner_first_name,
                    a.owner_last_name,
                    a.submitted_at,
                    a.status_updated_at as declined_at,
                    a.declined_reason
                FROM applications a
                WHERE a.status = 'Declined'
                ORDER BY a.status_updated_at DESC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching declined applications: " . $e->getMessage());
            return [];
        }
    }

    /**
     * NEW METHOD: Fetches all data parts (Part 1/2 fields, LOB, Documents) for the Summary View.
     * @param int $application_id The ID of the application.
     * @return array Consolidated data structured by form part (for display consistency).
     */
    public function getApplicationDataParts(int $application_id): array {
        $data_parts = [
            'part1_data' => [], // Application and Owner Info
            'part2_data' => [], // Business and Lessor Info
            'part3_data' => [], // LOB and Document data
        ];

        try {
            // 1. Fetch main application record (Contains all Part 1 and Part 2 fields)
            $sql_main = "SELECT * FROM applications WHERE application_id = :id";
            $stmt_main = $this->conn->prepare($sql_main);
            $stmt_main->bindParam(':id', $application_id, PDO::PARAM_INT);
            $stmt_main->execute();
            $main_data = $stmt_main->fetch(PDO::FETCH_ASSOC);

            if ($main_data) {
                // Since the 'applications' table holds all part 1 and part 2 fields,
                // we can map them directly.
                $data_parts['part1_data'] = $main_data;
                $data_parts['part2_data'] = $main_data;
            }

            // 2. Fetch business activities (LOBs)
            $sql_activities = "SELECT code, description, units, capital, essential, non_essential
                               FROM business_activities
                               WHERE application_id = :id";
            $stmt_activities = $this->conn->prepare($sql_activities);
            $stmt_activities->bindParam(':id', $application_id, PDO::PARAM_INT);
            $stmt_activities->execute();
            $activities = $stmt_activities->fetchAll(PDO::FETCH_ASSOC);

            // Structure LOB data similar to how it was stored in the session/form submission
            $data_parts['part3_data']['business_activities_data'] = json_encode($activities);

            // Note: Document data is handled by getApplicationDetails, but for the summary structure,
            // we will primarily rely on the `documents` array that getApplicationDetails merges.
            
        } catch (PDOException $e) {
            error_log("Error fetching application data parts for App ID {$application_id}: " . $e->getMessage());
            // Return empty data on failure
            return [
                'part1_data' => [], 
                'part2_data' => [], 
                'part3_data' => []
            ];
        }

        return $data_parts;
    }
    
    // ... (rest of the methods remain unchanged)
    
    /**
     * Updates the status of an application without adding deficiency notes.
     */
    public function updateApplicationStatus(int $application_id, string $status): bool {
        $sql = "UPDATE applications SET status = :status WHERE application_id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $application_id, PDO::PARAM_INT);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating status for App ID {$application_id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create an assessment and payment schedule for an application.
     * @param int $application_id
     * @param array $fees Associative array with keys: garbage_fee, mayors_permit_fee, plate_fee, sanitary_fee, tax_due, interest_surcharge, initial_penalty
     * @param string $mode_of_payment One of 'Annual','Semi-Annual','Quarterly'
     * @param string|null $start_date YYYY-MM-DD or null to use now+30 days
     * @param int|null $created_by admin user id
     * @return int|false assessment_id on success, false on failure
     */
    public function createAssessment(int $application_id, array $fees, string $mode_of_payment, ?string $start_date = null, ?int $created_by = null)
    {
        // Normalize fees
        $garbage_fee = isset($fees['garbage_fee']) ? (float)$fees['garbage_fee'] : 0.0;
        $mayors_permit_fee = isset($fees['mayors_permit_fee']) ? (float)$fees['mayors_permit_fee'] : 0.0;
        $plate_fee = isset($fees['plate_fee']) ? (float)$fees['plate_fee'] : 0.0;
        $sanitary_fee = isset($fees['sanitary_fee']) ? (float)$fees['sanitary_fee'] : 0.0;
        $tax_due = isset($fees['tax_due']) ? (float)$fees['tax_due'] : 0.0;
        $interest_surcharge = isset($fees['interest_surcharge']) ? (float)$fees['interest_surcharge'] : 0.0;
        $initial_penalty = isset($fees['initial_penalty']) ? (float)$fees['initial_penalty'] : 0.0;

        // Compute totals
        $total = $garbage_fee + $mayors_permit_fee + $plate_fee + $sanitary_fee + $tax_due;
        $grand_total = round($total + $interest_surcharge + $initial_penalty, 2);

        // Determine installments
        $mode = $mode_of_payment;
        $installments = 1;
        if (strtolower($mode) === 'semi-annual' || strtolower($mode) === 'semiannual') $installments = 2;
        if (strtolower($mode) === 'quarterly') $installments = 4;

        // Start date
        $start = $start_date ? $start_date : date('Y-m-d', strtotime('+30 days'));

        try {
            $this->conn->beginTransaction();

            $sql = "INSERT INTO assessments (
                        application_id, mode_of_payment, garbage_fee, mayors_permit_fee, plate_fee, sanitary_fee, tax_due,
                        interest_surcharge, initial_penalty, grand_total, created_by
                    ) VALUES (
                        :application_id, :mode_of_payment, :garbage_fee, :mayors_permit_fee, :plate_fee, :sanitary_fee, :tax_due,
                        :interest_surcharge, :initial_penalty, :grand_total, :created_by
                    )";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':application_id', $application_id, PDO::PARAM_INT);
            $stmt->bindValue(':mode_of_payment', $mode_of_payment);
            $stmt->bindValue(':garbage_fee', $garbage_fee);
            $stmt->bindValue(':mayors_permit_fee', $mayors_permit_fee);
            $stmt->bindValue(':plate_fee', $plate_fee);
            $stmt->bindValue(':sanitary_fee', $sanitary_fee);
            $stmt->bindValue(':tax_due', $tax_due);
            $stmt->bindValue(':interest_surcharge', $interest_surcharge);
            $stmt->bindValue(':initial_penalty', $initial_penalty);
            $stmt->bindValue(':grand_total', $grand_total);
            $stmt->bindValue(':created_by', $created_by, PDO::PARAM_INT);
            $stmt->execute();

            $assessment_id = (int)$this->conn->lastInsertId();

            // Payment schedule: split grand_total into installments
            $base_amount = floor(($grand_total / $installments) * 100) / 100; // truncate to cents
            $remainder = round($grand_total - ($base_amount * ($installments - 1)), 2);

            // Interval months
            $interval_months = 12;
            if (strtolower($mode) === 'semi-annual' || strtolower($mode) === 'semiannual') $interval_months = 6;
            if (strtolower($mode) === 'quarterly') $interval_months = 3;

            for ($i = 1; $i <= $installments; $i++) {
                $due = date('Y-m-d', strtotime("$start +" . ($i - 1) * $interval_months . " months"));
                $amount = ($i === $installments) ? $remainder : $base_amount;

                $sqlPay = "INSERT INTO assessment_payments (assessment_id, installment_number, due_date, amount, interest_surcharge, penalty)
                           VALUES (:assessment_id, :inst_no, :due_date, :amount, :interest_surcharge, 0.00)";
                $stmtPay = $this->conn->prepare($sqlPay);
                $stmtPay->bindValue(':assessment_id', $assessment_id, PDO::PARAM_INT);
                $stmtPay->bindValue(':inst_no', $i, PDO::PARAM_INT);
                $stmtPay->bindValue(':due_date', $due);
                $stmtPay->bindValue(':amount', $amount);
                $stmtPay->bindValue(':interest_surcharge', 0.00);
                $stmtPay->execute();
            }

            // Commit
            $this->conn->commit();

            return $assessment_id;

        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log('Create assessment failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve assessment and payments by application id
     */
    public function getAssessmentByApplicationId(int $application_id)
    {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM assessments WHERE application_id = :appId ORDER BY created_at DESC LIMIT 1");
            $stmt->bindValue(':appId', $application_id, PDO::PARAM_INT);
            $stmt->execute();
            $assessment = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$assessment) return null;

            $stmt2 = $this->conn->prepare("SELECT * FROM assessment_payments WHERE assessment_id = :aid ORDER BY installment_number ASC");
            $stmt2->bindValue(':aid', $assessment['assessment_id'], PDO::PARAM_INT);
            $stmt2->execute();
            $payments = $stmt2->fetchAll(PDO::FETCH_ASSOC);

            $assessment['payments'] = $payments;
            return $assessment;
        } catch (PDOException $e) {
            error_log('Get assessment failed: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Rejects an application, setting status and recording deficiency notes.
     */
    public function rejectApplication(int $application_id, string $deficiency_notes): bool {
        $status = 'Rejected with Deficiency';
        $sql = "UPDATE applications SET status = :status, deficiency_notes = :deficiency_notes WHERE application_id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':deficiency_notes', $deficiency_notes);
        $stmt->bindParam(':id', $application_id, PDO::PARAM_INT);

        try {
            // Note: In a real system, you would also trigger an email/notification here.
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error rejecting App ID {$application_id}: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    // EXISTING SUBMISSION AND CANCELLATION METHODS 
    // =========================================================================

    /**
     * Submits the entire application, including activities and documents, 
     * within a single database transaction.
     */
    public function submitApplication(int $applicant_user_id, array $part1_data, array $part2_data, array $part3_data): bool {
        
        // --- 1. DECODE AND PREPARE PART 3 DATA ---
        $business_activities = json_decode($part3_data['business_activities_data'] ?? '[]', true);
        $measure_pax_details = json_decode($part3_data['measure_pax_data'] ?? '[]', true);
        $uploaded_documents = json_decode($part3_data['document_data'] ?? '[]', true);

        // Map Measure/Pax details by LOB code for efficient lookup
        $measure_pax_map = [];
        foreach ($measure_pax_details as $detail) {
            $measure_pax_map[$detail['code']] = [
                'numUnitsMeasure' => $detail['num_units_measure'],
                'capacity' => $detail['capacity'],
                'weighingScaleUnit' => $detail['weighing_scale_unit'],
            ];
        }

        // Merge conditional data into the main business activities array
        foreach ($business_activities as $key => $activity) {
            if (isset($measure_pax_map[$activity['code']])) {
                $business_activities[$key] = array_merge($activity, $measure_pax_map[$activity['code']]);
            }
        }
        
        // Start transaction for atomic operation
        $this->conn->beginTransaction();

        try {
            // --- 2. INSERT INTO 'applications' TABLE (Main Record) ---
            
            $sql_app = "INSERT INTO applications (
                applicant_user_id, type_of_application, mode_of_payment, business_id_no, is_registrant_owner, 
                owner_first_name, owner_last_name, owner_middle_name, owner_extension_name, owner_birthday, 
                owner_sex, owner_tel_no, owner_mobile_no, owner_email_address, owner_house_bldg_no, 
                owner_unit_no, owner_building_name, owner_street, owner_subdivision, owner_province, 
                owner_city_municipality, owner_barangay, ecp_name, ecp_contact, ecp_email, business_name, 
                trade_name, type_of_business, reg_no, date_of_registration, tax_id_no, ctc_no, 
                property_index_no, business_area, no_employees, male_employees, female_employees, 
                biz_tel_no, biz_mobile_no, biz_email_address, tax_incentive, incentive_entity, 
                barangay_biz, house_bldg_no_biz, unit_no_biz, building_name_biz, street_biz, 
                subdivision_biz, is_rented, monthly_rental, rental_start_date, lessor_full_name, 
                lessor_sex, lessor_contact, lessor_email, lessor_region, lessor_province, 
                lessor_city, lessor_barangay, lessor_house_bldg_no, lessor_street, lessor_subdivision, 
                status, submitted_at
            ) VALUES (
                :applicant_user_id, :type_of_application, :mode_of_payment, :business_id_no, :is_registrant_owner, 
                :owner_first_name, :owner_last_name, :owner_middle_name, :owner_extension_name, :owner_birthday, 
                :owner_sex, :owner_tel_no, :owner_mobile_no, :owner_email_address, :owner_house_bldg_no, 
                :owner_unit_no, :owner_building_name, :owner_street, :owner_subdivision, :owner_province, 
                :owner_city_municipality, :owner_barangay, :ecp_name, :ecp_contact, :ecp_email, :business_name, 
                :trade_name, :type_of_business, :reg_no, :date_of_registration, :tax_id_no, :ctc_no, 
                :property_index_no, :business_area, :no_employees, :male_employees, :female_employees, 
                :biz_tel_no, :biz_mobile_no, :biz_email_address, :tax_incentive, :incentive_entity, 
                :barangay_biz, :house_bldg_no_biz, :unit_no_biz, :building_name_biz, :street_biz, 
                :subdivision_biz, :is_rented, :monthly_rental, :rental_start_date, :lessor_full_name, 
                :lessor_sex, :lessor_contact, :lessor_email, :lessor_region, :lessor_province, 
                :lessor_city, :lessor_barangay, :lessor_house_bldg_no, :lessor_street, :lessor_subdivision, 
                'For Verification', NOW() /* <-- SETTING INITIAL STATUS HERE */
            )";

            $stmt_app = $this->conn->prepare($sql_app);

            // Merge data from parts 1 and 2 for binding
            $merged_data = array_merge($part1_data, $part2_data);
            
            // Map session keys to database column names for binding
            $bind_params = [
                // *** REVISION: CHANGED KEY FROM :applicant_id TO :applicant_user_id ***
                ':applicant_user_id' => $applicant_user_id, 
                ':type_of_application' => $merged_data['type_of_application'] ?? 'new',
                ':mode_of_payment' => $merged_data['mode_of_payment'] ?? 'Annual',
                ':business_id_no' => $merged_data['business_id_no'] ?? null,
                ':is_registrant_owner' => $merged_data['is_registrant_owner'] ?? true, 
                ':owner_first_name' => $merged_data['first_name'] ?? '',
                ':owner_last_name' => $merged_data['last_name'] ?? '',
                ':owner_middle_name' => $merged_data['middle_name'] ?? null,
                ':owner_extension_name' => $merged_data['extension_name'] ?? null,
                ':owner_birthday' => $merged_data['birthday'] ?? '1900-01-01',
                ':owner_sex' => $merged_data['sex'] ?? 'male',
                ':owner_tel_no' => $merged_data['tel_no'] ?? '',
                ':owner_mobile_no' => $merged_data['mobile_no'] ?? '',
                ':owner_email_address' => $merged_data['email_address'] ?? '',
                ':owner_house_bldg_no' => $merged_data['house_bldg_no'] ?? null,
                ':owner_unit_no' => $merged_data['unit_no'] ?? null,
                ':owner_building_name' => $merged_data['building_name'] ?? null,
                ':owner_street' => $merged_data['street'] ?? null,
                ':owner_subdivision' => $merged_data['subdivision'] ?? null,
                ':owner_province' => $merged_data['province'] ?? '',
                ':owner_city_municipality' => $merged_data['city_municipality'] ?? '',
                ':owner_barangay' => $merged_data['barangay'] ?? '',
                
                // Emergency Contact Person
                ':ecp_name' => $merged_data['ecp_name'] ?? null,
                ':ecp_contact' => $merged_data['ecp_contact'] ?? null,
                ':ecp_email' => $merged_data['ecp_email'] ?? null,

                // Business Details
                ':business_name' => $merged_data['business_name'] ?? '',
                ':trade_name' => $merged_data['trade_name'] ?? null,
                ':type_of_business' => $merged_data['type_of_business'] ?? 'single',
                ':reg_no' => $merged_data['reg_no'] ?? '',
                ':date_of_registration' => $merged_data['date_of_registration'] ?? '1900-01-01',
                ':tax_id_no' => $merged_data['tax_id_no'] ?? '',
                ':ctc_no' => $merged_data['ctc_no'] ?? null,
                ':property_index_no' => $merged_data['property_index_no'] ?? '',
                ':business_area' => $merged_data['business_area'] ?? 0.00,
                ':no_employees' => $merged_data['no_employees'] ?? 0,
                ':male_employees' => $merged_data['male_employees'] ?? null,
                ':female_employees' => $merged_data['female_employees'] ?? null,
                ':biz_tel_no' => $merged_data['biz_tel_no'] ?? '',
                ':biz_mobile_no' => $merged_data['biz_mobile_no'] ?? '',
                ':biz_email_address' => $merged_data['biz_email_address'] ?? '',
                ':tax_incentive' => $merged_data['tax_incentive'] ?? 'no',
                ':incentive_entity' => $merged_data['incentive_entity'] ?? null,

                // Business Location
                ':barangay_biz' => $merged_data['barangay_biz'] ?? '',
                ':house_bldg_no_biz' => $merged_data['house_bldg_no_biz'] ?? null,
                ':unit_no_biz' => $merged_data['unit_no_biz'] ?? null,
                ':building_name_biz' => $merged_data['building_name_biz'] ?? null,
                ':street_biz' => $merged_data['street_biz'] ?? null,
                ':subdivision_biz' => $merged_data['subdivision_biz'] ?? null,

                // Rental Details
                ':is_rented' => $merged_data['is_rented'] ?? 'no',
                ':monthly_rental' => $merged_data['monthly_rental'] ?? null,
                ':rental_start_date' => $merged_data['rental_start_date'] ?? null,
                ':lessor_full_name' => $merged_data['lessor_full_name'] ?? null,
                ':lessor_sex' => $merged_data['lessor_sex'] ?? null,
                ':lessor_contact' => $merged_data['lessor_contact'] ?? null,
                ':lessor_email' => $merged_data['lessor_email'] ?? null,
                ':lessor_region' => $merged_data['lessor_region'] ?? null,
                ':lessor_province' => $merged_data['lessor_province'] ?? null,
                ':lessor_city' => $merged_data['lessor_city'] ?? null,
                ':lessor_barangay' => $merged_data['lessor_barangay'] ?? null,
                ':lessor_house_bldg_no' => $merged_data['lessor_house_bldg_no'] ?? null,
                ':lessor_street' => $merged_data['lessor_street'] ?? null,
                ':lessor_subdivision' => $merged_data['lessor_subdivision'] ?? null, 
            ];

            $stmt_app->execute($bind_params);
            
            // Get the ID of the newly inserted application record
            $application_id = $this->conn->lastInsertId();

            // --- 3. INSERT INTO 'business_activities' TABLE ---
            if (!empty($business_activities)) {
                $sql_activity = "INSERT INTO business_activities (
                    application_id, code, description, units, capital, essential, non_essential, 
                    num_units_measure, capacity, weighing_scale_unit
                ) VALUES (
                    :application_id, :code, :description, :units, :capital, :essential, :non_essential, 
                    :num_units_measure, :capacity, :weighing_scale_unit
                )";
                $stmt_activity = $this->conn->prepare($sql_activity);

                foreach ($business_activities as $activity) {
                    $stmt_activity->execute([
                        ':application_id' => $application_id,
                        ':code' => $activity['code'],
                        ':description' => $activity['description'],
                        ':units' => $activity['units'],
                        ':capital' => $activity['capital'],
                        ':essential' => $activity['essential'],
                        ':non_essential' => $activity['nonEssential'], 
                        ':num_units_measure' => $activity['numUnitsMeasure'] ?? null,
                        ':capacity' => $activity['capacity'] ?? null,
                        ':weighing_scale_unit' => $activity['weighingScaleUnit'] ?? null,
                    ]);
                }
            }

            // --- 4. INSERT INTO 'application_documents' TABLE ---
            if (!empty($uploaded_documents)) {
                $sql_doc = "INSERT INTO application_documents (
                    application_id, document_type, uploaded_filename, uploaded_filepath, uploaded_at, verification_status
                ) VALUES (
                    :application_id, :document_type, :uploaded_filename, :uploaded_filepath, CURDATE(), 'Pending_Review'
                )";
                $stmt_doc = $this->conn->prepare($sql_doc);

                foreach ($uploaded_documents as $document) {
                    $stmt_doc->execute([
                        ':application_id' => $application_id,
                        ':document_type' => $document['document_type'],
                        ':uploaded_filename' => $document['uploaded_filename'],
                        ':uploaded_filepath' => $document['uploaded_filepath'], 
                    ]);
                }
            }
            
            // Commit the transaction
            $this->conn->commit();
            return true;

        } catch (PDOException $e) {
            // Rollback the transaction on error
            $this->conn->rollBack();
            // Store a user-friendly error message
            $_SESSION['submission_error'] = "Database Error: The submission failed. Please try again. Technical details: " . $e->getMessage();
            return false;
        }
    }
    
    /**
     * Cancels (deletes) an application from the database, ensuring the applicant owns it.
     */
    public function cancel(int $application_id, int $applicant_user_id): bool {
        // The DELETE CASCADE constraints in the database schema should automatically
        // delete associated records in `business_activities` and `application_documents`.
        $sql = "DELETE FROM applications 
                WHERE application_id = :application_id 
                AND applicant_user_id = :applicant_user_id"; 
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':application_id', $application_id, PDO::PARAM_INT);
        $stmt->bindParam(':applicant_user_id', $applicant_user_id, PDO::PARAM_INT); 

        try {
            $stmt->execute();
            // Check if any row was affected (meaning a deletion occurred)
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            // In a production environment, log the error here.
            return false;
        }
    }

    // Add this method to your existing Application class in Application.php

/**
 * Updates the verification status of a specific document for an application.
 * This is used for both verification (Complete) and rejection (Invalid).
 */
public function updateDocumentVerificationStatus(
    int $application_id, 
    string $document_type, 
    string $status, 
    ?string $rejection_reason = null, 
    ?string $rejection_details = null
): bool {
    // If the document is verified, reset rejection fields
    if ($status === 'Verified_Complete') {
        $rejection_reason = null;
        $rejection_details = null;
    }

    $sql = "UPDATE application_documents 
            SET verification_status = :status, 
                rejection_reason = :reason, 
                rejection_details = :details
            WHERE application_id = :app_id AND document_type = :doc_type";
    
    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':reason', $rejection_reason);
    $stmt->bindParam(':details', $rejection_details);
    $stmt->bindParam(':app_id', $application_id, PDO::PARAM_INT);
    $stmt->bindParam(':doc_type', $document_type);

    try {
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error updating document status for App ID {$application_id}: " . $e->getMessage());
        return false;
    }
}

// Add this new method inside the Application class in application.php

    /**
     * Fetches the total count of applications categorized by their status
     * for the BPLO dashboard summary cards.
     * @return array Associative array of application counts.
     */
    public function getApplicationCounts(): array {
        // Query updated to include counts for 'For Issuance' and 'License Issued'
        $sql = "SELECT 
                    COUNT(application_id) AS total_applications,
                    SUM(CASE WHEN status = 'For Verification' THEN 1 ELSE 0 END) AS for_verification,
                    SUM(CASE WHEN status = 'For Assessment' THEN 1 ELSE 0 END) AS for_assessment,
                    SUM(CASE WHEN status = 'For Payment' THEN 1 ELSE 0 END) AS for_payment,
                    SUM(CASE WHEN status = 'For Issuance' THEN 1 ELSE 0 END) AS for_issuance,
                    SUM(CASE WHEN status = 'License Issued' THEN 1 ELSE 0 END) AS license_issued,
                    SUM(CASE WHEN status = 'Declined' THEN 1 ELSE 0 END) AS declined_applications
                FROM applications";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            // Fetching a single row containing all counts
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
                'total_applications' => 0,
                'for_verification' => 0,
                'for_assessment' => 0,
                'for_payment' => 0,
                'for_issuance' => 0,
                'license_issued' => 0,
                'declined_applications' => 0
            ];
        } catch (PDOException $e) {
            error_log("Error fetching application counts: " . $e->getMessage());
            return [];
        }
    }

    // Add these methods inside the Application class in application.php

    /**
     * Fetches applications currently in the 'For Verification' status.
     * These require document and initial review.
     * @return array An array of application summaries.
     */
    public function getApplicationsForVerification(): array {
        $sql = "SELECT application_id, applicant_user_id, owner_first_name, owner_last_name, 
                       business_name, submitted_at, type_of_application
                FROM applications
                WHERE status = 'For Verification'
                ORDER BY submitted_at ASC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC); 
        } catch (PDOException $e) {
            error_log("Error fetching applications for verification: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetches applications currently in the 'For Assessment' status.
     * These require fee calculation and issuance of the assessment notice.
     * @return array An array of application summaries.
     */
    public function getApplicationsForAssessment(): array {
        $sql = "SELECT application_id, applicant_user_id, owner_first_name, owner_last_name, 
                       business_name, submitted_at, type_of_application
                FROM applications
                WHERE status = 'For Assessment'
                ORDER BY submitted_at ASC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC); 
        } catch (PDOException $e) {
            error_log("Error fetching applications for assessment: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetches applications currently in the 'For Payment' status.
     * These are awaiting payment from the applicant.
     * @return array An array of application summaries.
     */
    public function getApplicationsForPayment(): array {
        $sql = "SELECT application_id, applicant_user_id, owner_first_name, owner_last_name, 
                       business_name, submitted_at, type_of_application
                FROM applications
                WHERE status = 'For Payment'
                ORDER BY submitted_at ASC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC); 
        } catch (PDOException $e) {
            error_log("Error fetching applications for payment: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetches applications currently in the 'For Issuance' status.
     * These are approved and awaiting final license printing/release.
     * @return array An array of application summaries.
     */
    public function getApplicationsForIssuance(): array {
        $sql = "SELECT application_id, applicant_user_id, owner_first_name, owner_last_name, 
                       business_name, submitted_at, type_of_application
                FROM applications
                WHERE status = 'For Issuance'
                ORDER BY submitted_at ASC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC); 
        } catch (PDOException $e) {
            error_log("Error fetching applications for issuance: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetches applications currently in the 'License Issued' status.
     * These are completed applications.
     * @return array An array of application summaries.
     */
    public function getApplicationsLicenseIssued(): array {
        $sql = "SELECT application_id, applicant_user_id, owner_first_name, owner_last_name, 
                       business_name, submitted_at, type_of_application
                FROM applications
                WHERE status = 'License Issued'
                ORDER BY submitted_at DESC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC); 
        } catch (PDOException $e) {
            error_log("Error fetching issued licenses: " . $e->getMessage());
            return [];
        }
    }
}