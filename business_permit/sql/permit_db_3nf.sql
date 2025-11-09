-- Revised DDL for permit_db (3NF-focused)
-- Run in order: this file creates tables in dependency order.

CREATE DATABASE IF NOT EXISTS permit_db;
USE permit_db;

-- Use InnoDB and utf8mb4 for all tables

-- 1. Roles / Accounts
CREATE TABLE IF NOT EXISTS user_role (
    role_id INT PRIMARY KEY AUTO_INCREMENT,
    role_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS account (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    role_id INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email_add VARCHAR(150) UNIQUE NOT NULL,
    mobile_no VARCHAR(30) NOT NULL,
    tel_no VARCHAR(30),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_acc_ur FOREIGN KEY (role_id) REFERENCES user_role(role_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Location hierarchy
CREATE TABLE IF NOT EXISTS province (
    province_id INT PRIMARY KEY AUTO_INCREMENT,
    province_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS city (
    city_id INT PRIMARY KEY AUTO_INCREMENT,
    province_id INT NOT NULL,
    city_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_city_province FOREIGN KEY (province_id) REFERENCES province(province_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS address (
    address_id INT PRIMARY KEY AUTO_INCREMENT,
    city_id INT NOT NULL,
    house_bldg_no VARCHAR(50),
    unit_no VARCHAR(50),
    street VARCHAR(150) NOT NULL,
    subdivision VARCHAR(150),
    barangay VARCHAR(150) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_address_city FOREIGN KEY (city_id) REFERENCES city(city_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Applicant profile (links to account + address)
CREATE TABLE IF NOT EXISTS applicant (
    applicant_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    address_id INT NOT NULL,
    dob DATE NOT NULL,
    sex ENUM('Female','Male') NOT NULL,
    emergency_cp_name VARCHAR(150) NOT NULL,
    emergency_cp_contact_no VARCHAR(30) NOT NULL,
    emergency_cp_email_add VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_applicant_account FOREIGN KEY (user_id) REFERENCES account(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_applicant_address FOREIGN KEY (address_id) REFERENCES address(address_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Lookup tables (use names instead of ENUM inside the lookup table)
CREATE TABLE IF NOT EXISTS application_type (
    type_id INT PRIMARY KEY AUTO_INCREMENT,
    type_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS application_status (
    status_id INT PRIMARY KEY AUTO_INCREMENT,
    status_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Permit (approved/licensed records)
CREATE TABLE IF NOT EXISTS permit (
    permit_id INT PRIMARY KEY AUTO_INCREMENT,
    plate_no VARCHAR(50) UNIQUE,
    permit_no VARCHAR(100) UNIQUE,
    registration_no VARCHAR(100),
    valid_until DATE,
    license_issued_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Main application table (no mode_of_payment here; it's a property of payments)
CREATE TABLE IF NOT EXISTS application (
    application_id INT PRIMARY KEY AUTO_INCREMENT,
    applicant_id INT NOT NULL,
    type_id INT NOT NULL,
    status_id INT NOT NULL,
    permit_id INT DEFAULT NULL,
    application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_application_applicant FOREIGN KEY (applicant_id) REFERENCES applicant(applicant_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_application_type FOREIGN KEY (type_id) REFERENCES application_type(type_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_application_status FOREIGN KEY (status_id) REFERENCES application_status(status_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_application_permit FOREIGN KEY (permit_id) REFERENCES permit(permit_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Business details (one-to-one with application)
CREATE TABLE IF NOT EXISTS business_details (
    business_id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT UNIQUE NOT NULL,
    business_name VARCHAR(200) NOT NULL,
    ownership_type VARCHAR(50) NOT NULL,
    business_area VARCHAR(50) NOT NULL,
    tax_incentive BOOLEAN NOT NULL DEFAULT 0,
    tax_incentive_details VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_business_application FOREIGN KEY (application_id) REFERENCES application(application_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Business child tables
CREATE TABLE IF NOT EXISTS business_employees (
    employees_id INT PRIMARY KEY AUTO_INCREMENT,
    business_id INT NOT NULL,
    total_employee INT NOT NULL,
    male_employee INT DEFAULT 0,
    female_employee INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_employees_business FOREIGN KEY (business_id) REFERENCES business_details(business_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS business_address (
    business_address_id INT PRIMARY KEY AUTO_INCREMENT,
    business_id INT NOT NULL,
    house_bldg_no VARCHAR(50),
    unit_no VARCHAR(50),
    street VARCHAR(150),
    subdivision VARCHAR(150),
    barangay VARCHAR(150) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_business_address_business FOREIGN KEY (business_id) REFERENCES business_details(business_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS business_lob (
    business_lob_id INT PRIMARY KEY AUTO_INCREMENT,
    business_id INT NOT NULL,
    lob_name VARCHAR(150) NOT NULL,
    unit_no DECIMAL(12,2) DEFAULT 0,
    capital DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_business_lob_business FOREIGN KEY (business_id) REFERENCES business_details(business_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS business_registration (
    registration_id INT PRIMARY KEY AUTO_INCREMENT,
    business_id INT NOT NULL,
    dti_sec_cda_reg_no VARCHAR(100) UNIQUE NOT NULL,
    dti_sec_cda_reg_date DATE NOT NULL,
    tax_identification_no VARCHAR(100) NOT NULL,
    business_identification_no VARCHAR(100) NOT NULL,
    community_certificate_no VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_business_reg_business FOREIGN KEY (business_id) REFERENCES business_details(business_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS business_contact (
    contact_id INT PRIMARY KEY AUTO_INCREMENT,
    business_id INT NOT NULL,
    business_tel_no VARCHAR(30),
    business_mobile_no VARCHAR(30) NOT NULL,
    business_email_add VARCHAR(150) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_business_contact_business FOREIGN KEY (business_id) REFERENCES business_details(business_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Document types and documents
CREATE TABLE IF NOT EXISTS business_docutype (
    docutype_id INT PRIMARY KEY AUTO_INCREMENT,
    docutype_name VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS business_documents (
    documents_id INT PRIMARY KEY AUTO_INCREMENT,
    business_id INT NOT NULL,
    docutype_id INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    uploaded_file_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_business_docu_business FOREIGN KEY (business_id) REFERENCES business_details(business_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_business_docu_type FOREIGN KEY (docutype_id) REFERENCES business_docutype(docutype_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Lessor tables
CREATE TABLE IF NOT EXISTS lessor_details (
    lessor_id INT PRIMARY KEY AUTO_INCREMENT,
    address_id INT,
    lessor_name VARCHAR(150),
    lessor_sex VARCHAR(20),
    is_rented BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lessor_address FOREIGN KEY (address_id) REFERENCES address(address_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lessor_contact (
    lessor_contact_id INT PRIMARY KEY AUTO_INCREMENT,
    lessor_id INT NOT NULL,
    lessor_mobile_no VARCHAR(30),
    lessor_email_add VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lessor_contact FOREIGN KEY (lessor_id) REFERENCES lessor_details(lessor_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lessor_rental (
    lessor_rental_id INT PRIMARY KEY AUTO_INCREMENT,
    lessor_id INT NOT NULL,
    business_id INT NOT NULL,
    start_date_rental DATE,
    monthly_rental DECIMAL(12,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lessor_rental_lessor FOREIGN KEY (lessor_id) REFERENCES lessor_details(lessor_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_lessor_rental_business FOREIGN KEY (business_id) REFERENCES business_details(business_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Payment system and receipts
CREATE TABLE IF NOT EXISTS payment_fee_type (
    fee_type_id INT PRIMARY KEY AUTO_INCREMENT,
    description VARCHAR(255) NOT NULL,
    default_amount DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payment (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT NOT NULL,
    amount_paid DECIMAL(12,2) NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    mode_of_payment VARCHAR(50) NOT NULL,
    date_confirmed TIMESTAMP NULL DEFAULT NULL,
    payment_status VARCHAR(30) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_payment_application FOREIGN KEY (application_id) REFERENCES application(application_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS receipt (
    receipt_id INT PRIMARY KEY AUTO_INCREMENT,
    payment_id INT NOT NULL UNIQUE,
    receipt_number VARCHAR(100) NOT NULL UNIQUE,
    or_date TIMESTAMP NOT NULL,
    amount_paid DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_receipt_payment FOREIGN KEY (payment_id) REFERENCES payment(payment_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- If you want permit linked to a payment/receipt, link by FK rather than storing receipt string
ALTER TABLE permit
    ADD COLUMN receipt_id INT NULL,
    ADD CONSTRAINT fk_permit_receipt FOREIGN KEY (receipt_id) REFERENCES receipt(receipt_id)
    ON UPDATE CASCADE ON DELETE SET NULL;

-- 12. Assessment / assessor tables
CREATE TABLE IF NOT EXISTS assess_application (
    assess_application_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    application_id INT NOT NULL,
    permit_id INT DEFAULT NULL,
    decline_reason VARCHAR(200),
    approved_date TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assess_acc FOREIGN KEY (user_id) REFERENCES account(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_assess_application FOREIGN KEY (application_id) REFERENCES application(application_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_assess_permit FOREIGN KEY (permit_id) REFERENCES permit(permit_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS assess_details (
    assess_details_id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT NOT NULL,
    fee_type_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    payment_id INT DEFAULT NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assess_d_application FOREIGN KEY (application_id) REFERENCES application(application_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_assess_d_fee_type FOREIGN KEY (fee_type_id) REFERENCES payment_fee_type(fee_type_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_assess_d_account FOREIGN KEY (user_id) REFERENCES account(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_assess_d_payment FOREIGN KEY (payment_id) REFERENCES payment(payment_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. Seed lookup values (recommended)
INSERT IGNORE INTO user_role (role_name) VALUES ('applicant'), ('bplo'), ('treasurer');
INSERT IGNORE INTO application_type (type_name) VALUES ('New'), ('Renewal');
INSERT IGNORE INTO application_status (status_name) VALUES ('Pending'), ('Approved'), ('For Payment'), ('For Issuance'), ('License Issued'), ('Declined');
INSERT IGNORE INTO business_docutype (docutype_name) VALUES ('DTI/SEC/CDA Registration'), ('Barangay Clearance'), ('Occupancy Permit'), ('Contract of Lease'), ('CTC');

-- END of DDL

-- Notes:
-- 1) This refactors your schema to:
--    - Remove duplicated mode_of_payment on application (payment is single source of truth)
--    - Use lookup tables with name columns rather than ENUM inside lookup rows
--    - Replace many small updated_date columns with consistent created_at/updated_at TIMESTAMPs
--    - Introduce a receipt table (referenceable by permit) instead of storing raw receipt strings
-- 2) Run this on a fresh DB or carefully migrate existing data before dropping columns.
