<?php
/**
 * Create reference_letters table
 * Run this script once to create the table structure
 */

require_once __DIR__ . '/config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $sql = "CREATE TABLE IF NOT EXISTS reference_letters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        supervisor_name VARCHAR(255) NOT NULL,
        supervisor_title VARCHAR(255) NOT NULL,
        organization_name VARCHAR(255) NOT NULL,
        supervisor_email VARCHAR(255) NULL,
        supervisor_phone VARCHAR(50) NULL,
        internship_duration VARCHAR(100) NULL,
        internship_start_date DATE NULL,
        internship_end_date DATE NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        generated_at TIMESTAMP NULL,
        reviewed_by INT NULL,
        reviewed_at TIMESTAMP NULL,
        admin_notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (reviewed_by) REFERENCES admin(id) ON DELETE SET NULL,
        INDEX idx_student_id (student_id),
        INDEX idx_status (status),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $db->exec($sql);
    
    echo "Table 'reference_letters' created successfully!\n";
    
} catch (Exception $e) {
    echo "Error creating table: " . $e->getMessage() . "\n";
}
?>

