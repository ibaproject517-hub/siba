<?php
require_once 'config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "Updating notifications system for real-time functionality...\n";
    
    // 1. Update notifications table to support real-time features
    $sql1 = "
    ALTER TABLE notifications 
    ADD COLUMN IF NOT EXISTS user_type ENUM('student', 'admin') DEFAULT 'student',
    ADD COLUMN IF NOT EXISTS action_type ENUM('registration_submit', 'registration_approve', 'registration_reject', 'problem_report', 'application_submit', 'application_approve', 'application_reject', 'form_change', 'general') DEFAULT 'general',
    ADD COLUMN IF NOT EXISTS related_id INT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    ADD COLUMN IF NOT EXISTS is_sent BOOLEAN DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS sent_at TIMESTAMP NULL,
    ADD COLUMN IF NOT EXISTS expires_at TIMESTAMP NULL,
    ADD INDEX idx_user_type (user_type),
    ADD INDEX idx_action_type (action_type),
    ADD INDEX idx_priority (priority),
    ADD INDEX idx_is_sent (is_sent),
    ADD INDEX idx_expires_at (expires_at)
    ";
    
    $db->exec($sql1);
    echo "✅ Updated notifications table structure!\n";
    
    // 2. Create notification_settings table for user preferences
    $sql2 = "
    CREATE TABLE IF NOT EXISTS notification_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_type ENUM('student', 'admin') NOT NULL,
        email_notifications BOOLEAN DEFAULT TRUE,
        browser_notifications BOOLEAN DEFAULT TRUE,
        real_time_notifications BOOLEAN DEFAULT TRUE,
        notification_types JSON DEFAULT NULL,
        quiet_hours_start TIME DEFAULT NULL,
        quiet_hours_end TIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES students(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_settings (user_id, user_type),
        INDEX idx_user_type (user_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql2);
    echo "✅ Created notification_settings table!\n";
    
    // 3. Create notification_logs table for tracking delivery
    $sql3 = "
    CREATE TABLE IF NOT EXISTS notification_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        notification_id INT NOT NULL,
        delivery_method ENUM('browser', 'email', 'push') NOT NULL,
        status ENUM('pending', 'sent', 'delivered', 'failed') DEFAULT 'pending',
        error_message TEXT NULL,
        delivered_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
        INDEX idx_notification_id (notification_id),
        INDEX idx_status (status),
        INDEX idx_delivery_method (delivery_method)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql3);
    echo "✅ Created notification_logs table!\n";
    
    // 4. Create user_sessions table for real-time connections
    $sql4 = "
    CREATE TABLE IF NOT EXISTS user_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_type ENUM('student', 'admin') NOT NULL,
        session_token VARCHAR(255) NOT NULL,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT TRUE,
        user_agent TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_user_type (user_type),
        INDEX idx_session_token (session_token),
        INDEX idx_last_activity (last_activity),
        INDEX idx_is_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql4);
    echo "✅ Created user_sessions table!\n";
    
    // 5. Insert default notification settings for existing users
    $stmt = $db->prepare("
        INSERT IGNORE INTO notification_settings (user_id, user_type, email_notifications, browser_notifications, real_time_notifications)
        SELECT id, 'student', TRUE, TRUE, TRUE FROM students
    ");
    $stmt->execute();
    
    $stmt = $db->prepare("
        INSERT IGNORE INTO notification_settings (user_id, user_type, email_notifications, browser_notifications, real_time_notifications)
        SELECT id, 'admin', TRUE, TRUE, TRUE FROM admin
    ");
    $stmt->execute();
    
    echo "✅ Inserted default notification settings for existing users!\n";
    
    echo "\n🎉 Real-time notifications system updated successfully!\n";
    echo "📋 New features:\n";
    echo "   • Real-time notification delivery\n";
    echo "   • User notification preferences\n";
    echo "   • Notification delivery tracking\n";
    echo "   • User session management\n";
    echo "   • Priority-based notifications\n";
    echo "   • Expiration support for notifications\n";
    
} catch (Exception $e) {
    echo "❌ Error updating notifications system: " . $e->getMessage() . "\n";
}
?>
