-- Add receipts table
CREATE TABLE IF NOT EXISTS receipts (
    receipt_id INT AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT NOT NULL,
    receipt_number VARCHAR(50) NOT NULL UNIQUE,
    payment_date DATETIME NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL,
    payment_reference VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assessment_id) REFERENCES assessments(assessment_id)
);

-- Add business permits table
CREATE TABLE IF NOT EXISTS business_permits (
    permit_id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    permit_number VARCHAR(50) NOT NULL UNIQUE,
    issue_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(application_id)
);