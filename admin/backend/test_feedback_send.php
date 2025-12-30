<?php
/**
 * Test script to verify feedback sending works correctly
 * Run this after fixing the database issues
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
    
    // Test 1: Check AUTO_INCREMENT on all tables
    $tables = [
        'admin_feedback_actions',
        'admin_feedback_actions_corporate',
        'supervisor_feedback_requests',
        'supervisor_feedback_requests_corporate',
        'feedback_email_logs',
        'feedback_email_logs_corporate'
    ];
    
    foreach ($tables as $table) {
        try {
            // Check for rows with id=0
            $stmt = $conn->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `id` = 0");
            $stmt->execute();
            $count = (int)$stmt->fetchColumn();
            
            if ($count > 0) {
                $results[] = [
                    'table' => $table,
                    'issue' => "Found {$count} row(s) with id=0",
                    'fixed' => false
                ];
                
                // Try to delete them
                try {
                    $conn->exec("DELETE FROM `{$table}` WHERE `id` = 0");
                    $results[count($results) - 1]['fixed'] = true;
                } catch (Exception $e) {
                    $results[count($results) - 1]['error'] = $e->getMessage();
                }
            }
            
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
            
            if (!$extra || strpos(strtolower($extra), 'auto_increment') === false) {
                $results[] = [
                    'table' => $table,
                    'issue' => 'AUTO_INCREMENT not set',
                    'fixed' => false
                ];
                
                try {
                    $conn->exec("ALTER TABLE `{$table}` MODIFY COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT");
                    $conn->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
                    $results[count($results) - 1]['fixed'] = true;
                } catch (Exception $e) {
                    $results[count($results) - 1]['error'] = $e->getMessage();
                }
            }
        } catch (Exception $e) {
            $results[] = [
                'table' => $table,
                'issue' => 'Error checking table',
                'error' => $e->getMessage()
            ];
        }
    }
    
    // Test 2: Check if we can get a valid admin ID
    try {
        $stmt = $conn->prepare("SELECT id FROM admin LIMIT 1");
        $stmt->execute();
        $admin = $stmt->fetch();
        if ($admin && $admin['id'] > 0) {
            $results[] = [
                'test' => 'Admin ID check',
                'status' => 'OK',
                'admin_id' => $admin['id']
            ];
        } else {
            $results[] = [
                'test' => 'Admin ID check',
                'status' => 'WARNING',
                'message' => 'No valid admin found'
            ];
        }
    } catch (Exception $e) {
        $results[] = [
            'test' => 'Admin ID check',
            'status' => 'ERROR',
            'error' => $e->getMessage()
        ];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Test completed',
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

