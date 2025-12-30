<?php
require_once 'config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "Creating student features tables...\n";
    
    // 1. Create notifications table
    $sql1 = "
    CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        admin_id INT,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type ENUM('registration_status', 'application_status', 'problem_report', 'form_change', 'general') DEFAULT 'general',
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        read_at TIMESTAMP NULL,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_admin_id (admin_id),
        INDEX idx_is_read (is_read),
        INDEX idx_type (type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql1);
    echo "✅ Table 'notifications' created successfully!\n";
    
    // 2. Create problem_reports table
    $sql2 = "
    CREATE TABLE IF NOT EXISTS problem_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        registration_form_id INT,
        problem_title VARCHAR(255) NOT NULL,
        problem_description TEXT NOT NULL,
        reason_for_change TEXT NOT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        admin_response TEXT,
        admin_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (registration_form_id) REFERENCES registration_forms(id) ON DELETE CASCADE,
        FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE SET NULL,
        INDEX idx_student_id (student_id),
        INDEX idx_status (status),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql2);
    echo "✅ Table 'problem_reports' created successfully!\n";
    
    // 3. Add can_change_registration column to registration_forms
    try {
        $db->exec("ALTER TABLE registration_forms ADD COLUMN IF NOT EXISTS can_change_registration BOOLEAN DEFAULT FALSE");
        $db->exec("ALTER TABLE registration_forms ADD COLUMN IF NOT EXISTS change_requested BOOLEAN DEFAULT FALSE");
        echo "✅ Added change tracking columns to registration_forms!\n";
    } catch (Exception $e) {
        echo "⚠️  Columns may already exist: " . $e->getMessage() . "\n";
    }
    
    echo "\n🎉 Student features tables created successfully!\n";
    echo "📋 New features:\n";
    echo "   • Real-time notifications system\n";
    echo "   • Problem reporting for registration changes\n";
    echo "   • One-time registration form restriction\n";
    echo "   • Admin approval for form changes\n";
    
} catch (Exception $e) {
    echo "❌ Error creating tables: " . $e->getMessage() . "\n";
}
?>
