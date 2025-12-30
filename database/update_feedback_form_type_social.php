<?php
/**
 * Update feedback system to support 'social' form type
 * Run this script once to update the database schema
 */

require_once 'config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "🔄 Updating feedback system to support 'social' form type...\n\n";
    
    // Update supervisor_feedback_requests table
    try {
        $db->exec("ALTER TABLE supervisor_feedback_requests MODIFY COLUMN form_type ENUM('electrical', 'computer_systems', 'general', 'social') NOT NULL");
        echo "✅ Updated supervisor_feedback_requests.form_type to include 'social'\n";
    } catch (Exception $e) {
        echo "⚠️  supervisor_feedback_requests.form_type: " . $e->getMessage() . "\n";
        // Try alternative method
        try {
            $db->exec("ALTER TABLE supervisor_feedback_requests CHANGE form_type form_type ENUM('electrical', 'computer_systems', 'general', 'social') NOT NULL");
            echo "✅ Updated supervisor_feedback_requests.form_type (alternative method)\n";
        } catch (Exception $e2) {
            echo "❌ Failed to update supervisor_feedback_requests.form_type: " . $e2->getMessage() . "\n";
        }
    }
    
    // Update supervisor_feedback_responses table
    try {
        $db->exec("ALTER TABLE supervisor_feedback_responses MODIFY COLUMN form_type ENUM('electrical', 'computer_systems', 'general', 'social') NOT NULL");
        echo "✅ Updated supervisor_feedback_responses.form_type to include 'social'\n";
    } catch (Exception $e) {
        echo "⚠️  supervisor_feedback_responses.form_type: " . $e->getMessage() . "\n";
        // Try alternative method
        try {
            $db->exec("ALTER TABLE supervisor_feedback_responses CHANGE form_type form_type ENUM('electrical', 'computer_systems', 'general', 'social') NOT NULL");
            echo "✅ Updated supervisor_feedback_responses.form_type (alternative method)\n";
        } catch (Exception $e2) {
            echo "❌ Failed to update supervisor_feedback_responses.form_type: " . $e2->getMessage() . "\n";
        }
    }
    
    // Add social form fields to supervisor_feedback_responses if they don't exist
    $socialFields = [
        'social_quality_work' => "VARCHAR(50)",
        'social_quality_work_comments' => "TEXT",
        'social_productivity' => "VARCHAR(50)",
        'social_productivity_comments' => "TEXT",
        'social_technical_skills' => "VARCHAR(50)",
        'social_technical_skills_comments' => "TEXT",
        'social_communication' => "VARCHAR(50)",
        'social_communication_comments' => "TEXT",
        'social_teamwork' => "VARCHAR(50)",
        'social_teamwork_comments' => "TEXT",
        'social_problem_solving' => "VARCHAR(50)",
        'social_problem_solving_comments' => "TEXT",
        'social_empathy' => "VARCHAR(50)",
        'social_empathy_comments' => "TEXT",
        'social_self_awareness' => "VARCHAR(50)",
        'social_self_awareness_comments' => "TEXT",
        'social_growth' => "VARCHAR(50)",
        'social_growth_comments' => "TEXT",
        'social_strengths' => "TEXT",
        'social_areas_improvement' => "TEXT",
        'social_overall_assessment' => "TEXT"
    ];
    
    foreach ($socialFields as $field => $type) {
        try {
            $db->exec("ALTER TABLE supervisor_feedback_responses ADD COLUMN {$field} {$type} NULL");
            echo "✅ Added column supervisor_feedback_responses.{$field}\n";
        } catch (Exception $e) {
            // Column might already exist
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                echo "⚠️  supervisor_feedback_responses.{$field}: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n✅ Database update completed!\n";
    echo "📝 Note: If you see warnings about duplicate columns, they already exist and can be ignored.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>

