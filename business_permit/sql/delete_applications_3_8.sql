-- Delete from assessment_payments first
DELETE ap FROM assessment_payments ap
INNER JOIN assessments a ON ap.assessment_id = a.assessment_id
WHERE a.application_id IN (3, 8);

-- Delete from assessments
DELETE FROM assessments WHERE application_id IN (3, 8);

-- Finally delete from applications
DELETE FROM applications WHERE application_id IN (3, 8);