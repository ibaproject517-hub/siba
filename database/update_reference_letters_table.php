<?php
/**
 * Update reference_letters table to add new fields for letter types
 * Run this script once to update the table structure
 */

require_once __DIR__ . '/config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Add new columns if they don't exist
    $alterations = [
        "ALTER TABLE reference_letters 
         ADD COLUMN IF NOT EXISTS letter_type ENUM('accounting_finance', 'corporate', 'social') DEFAULT 'corporate' AFTER student_id",
        
        "ALTER TABLE reference_letters 
         ADD COLUMN IF NOT EXISTS department VARCHAR(255) NULL AFTER letter_type",
        
        "ALTER TABLE reference_letters 
         ADD COLUMN IF NOT EXISTS internship_type VARCHAR(100) NULL AFTER department",
        
        "ALTER TABLE reference_letters 
         ADD COLUMN IF NOT EXISTS reference_number VARCHAR(100) NULL AFTER internship_type",
        
        "ALTER TABLE reference_letters 
         ADD COLUMN IF NOT EXISTS letter_date DATE NULL AFTER reference_number"
    ];
    
    foreach ($alterations as $sql) {
        try {
            // MySQL doesn't support IF NOT EXISTS for ALTER TABLE ADD COLUMN
            // So we check first
            $columnName = '';
            if (strpos($sql, 'letter_type') !== false) {
                $columnName = 'letter_type';
            } elseif (strpos($sql, 'department') !== false) {
                $columnName = 'department';
            } elseif (strpos($sql, 'internship_type') !== false) {
                $columnName = 'internship_type';
            } elseif (strpos($sql, 'reference_number') !== false) {
                $columnName = 'reference_number';
            } elseif (strpos($sql, 'letter_date') !== false) {
                $columnName = 'letter_date';
            }
            
            if ($columnName) {
                $checkColumn = $db->query("SHOW COLUMNS FROM reference_letters LIKE '$columnName'");
                if ($checkColumn && $checkColumn->rowCount() == 0) {
                    // Remove IF NOT EXISTS clause and execute
                    $cleanSql = str_replace(' IF NOT EXISTS', '', $sql);
                    $db->exec($cleanSql);
                    echo "Added column '$columnName' successfully!\n";
                } else {
                    echo "Column '$columnName' already exists, skipping.\n";
                }
            }
        } catch (Exception $e) {
            echo "Error adding column: " . $e->getMessage() . "\n";
            // Try alternative syntax
            try {
                $cleanSql = preg_replace('/IF NOT EXISTS\s+/', '', $sql);
                $db->exec($cleanSql);
                echo "Added column using alternative syntax!\n";
            } catch (Exception $e2) {
                echo "Failed to add column: " . $e2->getMessage() . "\n";
            }
        }
    }
    
    echo "Table 'reference_letters' updated successfully!\n";
    
} catch (Exception $e) {
    echo "Error updating table: " . $e->getMessage() . "\n";
}
?>

