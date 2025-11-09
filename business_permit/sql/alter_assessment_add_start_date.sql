-- Safe migration to add assessment_start_date to `assessments` table.
-- 1) Add column nullable
-- 2) Backfill existing rows with today's date (or adjust as needed)
-- 3) Make column NOT NULL

ALTER TABLE assessments ADD COLUMN assessment_start_date DATE NULL;

-- Backfill existing NULL values with CURRENT_DATE (change if you need a different default)
UPDATE assessments SET assessment_start_date = CURRENT_DATE WHERE assessment_start_date IS NULL;

-- Make column NOT NULL now that rows are backfilled
ALTER TABLE assessments MODIFY COLUMN assessment_start_date DATE NOT NULL;

-- Note: If your MySQL/MariaDB version does not support MODIFY COLUMN with the same syntax,
-- you may need to use: ALTER TABLE assessments CHANGE assessment_start_date assessment_start_date DATE NOT NULL;

-- Run these statements in a transaction on a maintenance window if your table is large.