<?php
require_once 'config.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    echo "Creating corporate internship tables...\n";

    // 1) Corporate Registration Forms (separate from social)
    $sql1 = "
    CREATE TABLE IF NOT EXISTS internship_registration_forms_corporate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        cms_id VARCHAR(50) NOT NULL,
        contact_number VARCHAR(20),
        program VARCHAR(100),
        semester VARCHAR(20),
        majors VARCHAR(100),
        enrolled_course ENUM('yes', 'no') DEFAULT 'no',
        organization_name VARCHAR(255),
        contact_person_name VARCHAR(255),
        contact_person_designation VARCHAR(255),
        contact_person_number VARCHAR(20),
        contact_person_email VARCHAR(255),
        office_address TEXT,
        office_telephone VARCHAR(20),
        start_date DATE NULL,
        end_date DATE NULL,
        reference_type VARCHAR(100) NULL,
        number_of_internship INT NULL,
        campus VARCHAR(50) NULL,
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        can_change_registration BOOLEAN DEFAULT FALSE,
        change_requested BOOLEAN DEFAULT FALSE,
        feedback_sent BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_status (status),
        INDEX idx_dates (start_date, end_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sql1);
    echo "✅ Table 'internship_registration_forms_corporate' ensured.\n";

    // 2) Corporate Student Certificates
    $sql2 = "
    CREATE TABLE IF NOT EXISTS student_certificates_corporate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        registration_id INT NOT NULL,
        certificate_type VARCHAR(50) DEFAULT 'completion',
        file_name VARCHAR(255),
        file_path VARCHAR(500),
        file_size INT,
        file_type VARCHAR(100),
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        admin_notes TEXT NULL,
        reviewed_by INT NULL,
        reviewed_at TIMESTAMP NULL,
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_registration_id (registration_id),
        INDEX idx_status (status),
        INDEX idx_upload_date (upload_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sql2);
    echo "✅ Table 'student_certificates_corporate' ensured.\n";

    // 3) Corporate Completed Internships (marked complete on certificate upload)
    $sql3 = "
    CREATE TABLE IF NOT EXISTS completed_corporate_internships (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        registration_id INT NOT NULL,
        company_name VARCHAR(255),
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        completion_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_registration_id (registration_id),
        INDEX idx_completion_date (completion_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sql3);
    echo "✅ Table 'completed_corporate_internships' ensured.\n";

    echo "\n🎉 Corporate internship tables created/ensured successfully!\n";

} catch (Exception $e) {
    echo "❌ Error creating corporate tables: " . $e->getMessage() . "\n";
}
?>


