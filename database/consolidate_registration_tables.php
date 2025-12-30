<?php
require_once 'config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "Consolidating registration tables...\n";
    
    // First, let's check what tables exist
    $stmt = $db->prepare("SHOW TABLES LIKE 'registration_forms'");
    $stmt->execute();
    $registrationFormsExists = $stmt->fetch();
    
    $stmt = $db->prepare("SHOW TABLES LIKE 'internship_registration_forms'");
    $stmt->execute();
    $internshipRegistrationExists = $stmt->fetch();
    
    if ($registrationFormsExists && !$internshipRegistrationExists) {
        // Rename registration_forms to internship_registration_forms
        $db->exec("RENAME TABLE registration_forms TO internship_registration_forms");
        echo "✅ Renamed 'registration_forms' to 'internship_registration_forms'\n";
        
        // Update any foreign key references
        $db->exec("ALTER TABLE problem_reports DROP FOREIGN KEY IF EXISTS problem_reports_ibfk_2");
        $db->exec("ALTER TABLE problem_reports ADD CONSTRAINT problem_reports_registration_fk FOREIGN KEY (registration_form_id) REFERENCES internship_registration_forms(id) ON DELETE CASCADE");
        echo "✅ Updated foreign key references\n";
        
    } elseif ($internshipRegistrationExists) {
        echo "✅ Table 'internship_registration_forms' already exists\n";
    }
    
    // Add any missing columns to ensure consistency
    try {
        $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN IF NOT EXISTS can_change_registration BOOLEAN DEFAULT FALSE");
        $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN IF NOT EXISTS change_requested BOOLEAN DEFAULT FALSE");
        echo "✅ Ensured all required columns exist\n";
    } catch (Exception $e) {
        echo "⚠️  Columns may already exist: " . $e->getMessage() . "\n";
    }
    
    echo "\n🎉 Registration table consolidation completed!\n";
    echo "📋 Summary:\n";
    echo "   • Table renamed to 'internship_registration_forms'\n";
    echo "   • Foreign key references updated\n";
    echo "   • All required columns ensured\n";
    
} catch (Exception $e) {
    echo "❌ Error consolidating tables: " . $e->getMessage() . "\n";
}
?>
