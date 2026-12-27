-- University Admission Portal. Needs MySQL 8.0.16+ or MariaDB 10.4+.
-- Loaded by bin/install.php, which also creates the database and fills the programmes table.

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('applicant', 'admin') NOT NULL DEFAULT 'applicant',
    full_name VARCHAR(120) NOT NULL,
    status ENUM('pending', 'active') NOT NULL DEFAULT 'pending',
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    reset_token_hash CHAR(64) NULL UNIQUE,
    reset_expires_at DATETIME NULL,
    link_sent_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempts_email (email, attempted_at),
    KEY idx_attempts_ip (ip_address, attempted_at)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE applicant_profiles (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    phone VARCHAR(20) NOT NULL,
    date_of_birth DATE NOT NULL,
    nationality VARCHAR(60) NOT NULL,
    id_number VARCHAR(30) NOT NULL,
    address VARCHAR(300) NOT NULL,
    CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE programmes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    faculty VARCHAR(80) NOT NULL,
    name VARCHAR(120) NOT NULL UNIQUE,
    min_points TINYINT UNSIGNED NULL,
    seats SMALLINT UNSIGNED NULL,
    is_open TINYINT(1) NOT NULL DEFAULT 1,
    KEY idx_programmes_faculty (faculty, name),
    CONSTRAINT chk_programme_points CHECK (min_points BETWEEN 0 AND 48)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    programme_id INT UNSIGNED NOT NULL,
    qualification ENUM('BGCSE', 'IGCSE', 'IB', 'Matric', 'Other') NOT NULL,
    qualification_name VARCHAR(100) NOT NULL DEFAULT '',
    status ENUM('draft', 'pending', 'review', 'accepted', 'rejected') NOT NULL DEFAULT 'draft',
    submitted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_applications_programme (programme_id, status),
    KEY idx_applications_status (status, submitted_at),
    CONSTRAINT fk_application_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_application_programme FOREIGN KEY (programme_id) REFERENCES programmes (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    subject VARCHAR(100) NOT NULL,
    grade VARCHAR(2) NOT NULL,
    points TINYINT UNSIGNED NOT NULL,
    UNIQUE KEY uq_result_subject (application_id, subject),
    CONSTRAINT fk_result_application FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
    CONSTRAINT chk_result_points CHECK (points <= 8)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    type ENUM('id', 'certificate', 'transcript', 'birth', 'other') NOT NULL,
    stored_name VARCHAR(80) NOT NULL,
    original_name VARCHAR(200) NOT NULL,
    mime VARCHAR(60) NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_documents_application (application_id, type),
    CONSTRAINT fk_document_application FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Every status change, who made it and the message the applicant was sent.
CREATE TABLE status_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    status ENUM('draft', 'pending', 'review', 'accepted', 'rejected') NOT NULL,
    message VARCHAR(2000) NOT NULL DEFAULT '',
    changed_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_history_application (application_id, id),
    CONSTRAINT fk_history_application FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
