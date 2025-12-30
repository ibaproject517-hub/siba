<?php
/**
 * Diagnostic script to test and fix feedback tables
 * This script checks for common issues and fixes them
 */

require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception("Connection failed");
    }
    
    $results = [];
    
    // Tables to check
    $tables = [
        'admin_feedback_actions',
        'admin_feedback_actions_corporate',
        'supervisor_feedback_requests',
        'supervisor_feedback_requests_corporate',
        'feedback_email_logs',
        'feedback_email_logs_corporate'
    ];
    
    foreach ($tables as $table) {
        $tableResults = [
            'table' => $table,
            'exists' => false,
            'has_auto_increment' => false,
            'has_id_zero' => false,
            'id_zero_count' => 0,
            'fixed' => false,
            'error' => null
        ];
        
        try {
            // Check if table exists
            $stmt = $conn->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            $tableResults['exists'] = $stmt->rowCount() > 0;
            
            if ($tableResults['exists']) {
                // Check AUTO_INCREMENT
                $stmt = $conn->prepare("
                    SELECT LOWER(COALESCE(EXTRA, '')) AS extra_info
                    FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = ? 
                      AND COLUMN_NAME = 'id'
                    LIMIT 1
                ");
                $stmt->execute([$table]);
                $extra = $stmt->fetchColumn();
                $tableResults['has_auto_increment'] = $extra && strpos(strtolower($extra), 'auto_increment') !== false;
                
                // Check for rows with id=0
                $stmt = $conn->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `id` = 0");
                $stmt->execute();
                $tableResults['id_zero_count'] = (int)$stmt->fetchColumn();
                $tableResults['has_id_zero'] = $tableResults['id_zero_count'] > 0;
                
                // Fix issues
                if (!$tableResults['has_auto_increment']) {
                    $conn->exec("ALTER TABLE `{$table}` MODIFY COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT");
                    $conn->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
                    $tableResults['fixed'] = true;
                }
                
                if ($tableResults['has_id_zero']) {
                    $conn->exec("DELETE FROM `{$table}` WHERE `id` = 0");
                    $tableResults['fixed'] = true;
                }
                
                // Get current AUTO_INCREMENT value
                $stmt = $conn->prepare("SHOW TABLE STATUS LIKE ?");
                $stmt->execute([$table]);
                $status = $stmt->fetch(PDO::FETCH_ASSOC);
                $tableResults['auto_increment_value'] = $status['Auto_increment'] ?? 'N/A';
            }
        } catch (Exception $e) {
            $tableResults['error'] = $e->getMessage();
        }
        
        $results[] = $tableResults;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Diagnostic completed',
        'results' => $results
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

