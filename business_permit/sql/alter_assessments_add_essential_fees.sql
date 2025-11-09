ALTER TABLE assessments
MODIFY COLUMN total DECIMAL(14,2) AS (garbage_fee + mayors_permit_fee + plate_fee + sanitary_fee + tax_due) STORED;