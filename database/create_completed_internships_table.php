<?php
require_once 'config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Create completed_internships table
    $sql = "
    CREATE TABLE IF NOT EXISTS completed_internships (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        internship_id INT NOT NULL,
        company_id INT NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        final_grade VARCHAR(10),
        supervisor_name VARCHAR(255),
        supervisor_email VARCHAR(255),
        supervisor_phone VARCHAR(20),
        completion_certificate VARCHAR(255),
        final_report TEXT,
        status ENUM('completed', 'terminated', 'extended') DEFAULT 'completed',
        completion_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE,
        FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_internship_id (internship_id),
        INDEX idx_company_id (company_id),
        INDEX idx_completion_date (completion_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql);
    echo "Table 'completed_internships' created successfully!\n";
    
    // Create registration_forms table if it doesn't exist
    $sql2 = "
    CREATE TABLE IF NOT EXISTS registration_forms (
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
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql2);
    echo "Table 'registration_forms' created successfully!\n";
    
    // Create reviews table if it doesn't exist
    $sql3 = "
    CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        internship_id INT NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        review_text TEXT NOT NULL,
        student_role VARCHAR(255),
        is_approved BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_internship_id (internship_id),
        INDEX idx_is_approved (is_approved)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql3);
    echo "Table 'reviews' created successfully!\n";
    
    // Ensure admin and students tables have profile_image columns
    try { $db->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL"); } catch (Exception $e) {}
    try { $db->exec("ALTER TABLE admin ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL"); } catch (Exception $e) {}
    echo "Ensured profile_image columns exist.\n";
    
} catch (Exception $e) {
    echo "Error creating tables: " . $e->getMessage() . "\n";
}
?>
