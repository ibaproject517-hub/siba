<?php
require_once 'config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "🚀 Creating Feedback System Tables...\n\n";
    
    // 1. Create supervisor_feedback_requests table
    $sql1 = "
    CREATE TABLE IF NOT EXISTS supervisor_feedback_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        registration_id INT NOT NULL,
        student_id INT NOT NULL,
        supervisor_email VARCHAR(255) NOT NULL,
        supervisor_name VARCHAR(255),
        company_name VARCHAR(255),
        department VARCHAR(100),
        program VARCHAR(100),
        form_type ENUM('electrical', 'computer_systems', 'general') NOT NULL,
        unique_token VARCHAR(255) UNIQUE NOT NULL,
        status ENUM('pending', 'sent', 'completed', 'expired') DEFAULT 'pending',
        sent_at TIMESTAMP NULL,
        completed_at TIMESTAMP NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_registration_id (registration_id),
        INDEX idx_student_id (student_id),
        INDEX idx_supervisor_email (supervisor_email),
        INDEX idx_unique_token (unique_token),
        INDEX idx_status (status),
        INDEX idx_expires_at (expires_at)
    )";
    
    $db->exec($sql1);
    echo "✅ Created supervisor_feedback_requests table\n";
    
    // 2. Create supervisor_feedback_responses table
    $sql2 = "
    CREATE TABLE IF NOT EXISTS supervisor_feedback_responses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id INT NOT NULL,
        registration_id INT NOT NULL,
        student_id INT NOT NULL,
        supervisor_email VARCHAR(255) NOT NULL,
        supervisor_name VARCHAR(255),
        supervisor_designation VARCHAR(255),
        company_name VARCHAR(255),
        intern_position VARCHAR(255),
        form_type ENUM('electrical', 'computer_systems', 'general') NOT NULL,
        
        -- Electrical Engineering specific fields
        ee_knowledge_fundamentals ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_problem_solving ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_design_ability ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_investigation ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_hardware_software ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_social_impact ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_sustainability ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_ethics ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_teamwork ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_communication ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_project_management ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        ee_learning_development ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        
        -- Computer Systems Engineering specific fields
        cse_knowledge_fundamentals ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_problem_solving ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_design_ability ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_investigation ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_hardware_software ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_social_impact ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_sustainability ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_ethics ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_teamwork ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_communication ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_project_management ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        cse_learning_development ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
        
        -- General form fields
        general_attendance ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_punctuality ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_dress ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_attitude ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_criticism ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_questions ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_motivation ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_ethics ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        
        general_knowledge ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_verbal_communication ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_written_communication ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_analytical_skills ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_technical_skills ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_deadlines ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_initiative ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        general_priorities ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
        
        overall_performance ENUM('Unsatisfactory', 'Below Average', 'Satisfactory', 'Above Average', 'Outstanding'),
        recommendations TEXT,
        comments TEXT NOT NULL,
        
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (request_id) REFERENCES supervisor_feedback_requests(id) ON DELETE CASCADE,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_request_id (request_id),
        INDEX idx_registration_id (registration_id),
        INDEX idx_student_id (student_id),
        INDEX idx_supervisor_email (supervisor_email),
        INDEX idx_form_type (form_type),
        INDEX idx_submitted_at (submitted_at)
    )";
    
    $db->exec($sql2);
    echo "✅ Created supervisor_feedback_responses table\n";
    
    // 3. Create feedback_email_logs table for tracking email sending
    $sql3 = "
    CREATE TABLE IF NOT EXISTS feedback_email_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id INT NOT NULL,
        email_type ENUM('initial', 'reminder', 'follow_up') DEFAULT 'initial',
        recipient_email VARCHAR(255) NOT NULL,
        subject VARCHAR(500) NOT NULL,
        status ENUM('pending', 'sent', 'delivered', 'failed', 'bounced') DEFAULT 'pending',
        error_message TEXT NULL,
        sent_at TIMESTAMP NULL,
        delivered_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (request_id) REFERENCES supervisor_feedback_requests(id) ON DELETE CASCADE,
        INDEX idx_request_id (request_id),
        INDEX idx_recipient_email (recipient_email),
        INDEX idx_status (status),
        INDEX idx_sent_at (sent_at)
    )";
    
    $db->exec($sql3);
    echo "✅ Created feedback_email_logs table\n";
    
    // 4. Add feedback_sent column to internship_registration_forms if not exists
    try {
        $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN feedback_sent BOOLEAN DEFAULT FALSE");
        echo "✅ Added feedback_sent column to internship_registration_forms\n";
    } catch (Exception $e) {
        echo "ℹ️  feedback_sent column may already exist\n";
    }
    
    // 5. Create admin_feedback_actions table for tracking admin actions
    $sql4 = "
    CREATE TABLE IF NOT EXISTS admin_feedback_actions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL,
        request_id INT,
        action_type ENUM('send_feedback', 'resend_feedback', 'mark_completed', 'view_feedback') NOT NULL,
        action_details JSON,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE,
        FOREIGN KEY (request_id) REFERENCES supervisor_feedback_requests(id) ON DELETE SET NULL,
        INDEX idx_admin_id (admin_id),
        INDEX idx_request_id (request_id),
        INDEX idx_action_type (action_type),
        INDEX idx_created_at (created_at)
    )";
    
    $db->exec($sql4);
    echo "✅ Created admin_feedback_actions table\n";
    
    echo "\n🎉 Feedback System Tables Created Successfully!\n";
    echo "📋 Summary:\n";
    echo "   • supervisor_feedback_requests - Main table for tracking feedback requests\n";
    echo "   • supervisor_feedback_responses - Stores completed feedback forms\n";
    echo "   • feedback_email_logs - Tracks email sending and delivery\n";
    echo "   • admin_feedback_actions - Logs admin actions for audit\n";
    echo "   • Added feedback_sent column to internship_registration_forms\n";
    
} catch (Exception $e) {
    echo "❌ Error creating feedback system: " . $e->getMessage() . "\n";
}
?>
