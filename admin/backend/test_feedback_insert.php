<?php
/**
 * Test script to verify feedback INSERT and ID retrieval works
 */

require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception("Connection failed");
    }
    
    // Test 1: Check table structure
    $tables = ['supervisor_feedback_requests', 'supervisor_feedback_requests_corporate'];
    $results = [];
    
    foreach ($tables as $table) {
        $tableInfo = ['table' => $table];
        
        // Check if table exists
        $checkStmt = $conn->prepare("SHOW TABLES LIKE ?");
        $checkStmt->execute([$table]);
        $tableInfo['exists'] = $checkStmt->rowCount() > 0;
        
        if ($tableInfo['exists']) {
            // Check AUTO_INCREMENT
            $aiStmt = $conn->prepare("
                SELECT COLUMN_TYPE, EXTRA 
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                  AND TABLE_NAME = ? 
                  AND COLUMN_NAME = 'id'
            ");
            $aiStmt->execute([$table]);
            $aiResult = $aiStmt->fetch();
            $tableInfo['id_type'] = $aiResult['COLUMN_TYPE'] ?? 'unknown';
            $tableInfo['has_auto_increment'] = stripos($aiResult['EXTRA'] ?? '', 'auto_increment') !== false;
            
            // Check for id=0 rows
            $zeroStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM `{$table}` WHERE `id` = 0");
            $zeroStmt->execute();
            $tableInfo['id_zero_count'] = (int)$zeroStmt->fetch()['cnt'];
            
            // Get current AUTO_INCREMENT value
            $statusStmt = $conn->prepare("SHOW TABLE STATUS LIKE ?");
            $statusStmt->execute([$table]);
            $status = $statusStmt->fetch();
            $tableInfo['auto_increment_value'] = $status['Auto_increment'] ?? 'N/A';
            
            // Get max ID
            $maxStmt = $conn->query("SELECT COALESCE(MAX(id), 0) as max_id FROM `{$table}`");
            $tableInfo['max_id'] = (int)$maxStmt->fetch()['max_id'];
            
            // Check unique_token column
            $tokenStmt = $conn->prepare("
                SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                  AND TABLE_NAME = ? 
                  AND COLUMN_NAME = 'unique_token'
            ");
            $tokenStmt->execute([$table]);
            $tokenResult = $tokenStmt->fetch();
            $tableInfo['unique_token_type'] = $tokenResult['COLUMN_TYPE'] ?? 'unknown';
            $tableInfo['unique_token_nullable'] = $tokenResult['IS_NULLABLE'] ?? 'unknown';
        }
        
        $results[] = $tableInfo;
    }
    
    // Test 2: Try a test INSERT (if we have test data)
    $testResults = [];
    
    // Check if we can find a test registration
    $testRegStmt = $conn->query("SELECT id FROM internship_registration_forms WHERE status = 'approved' LIMIT 1");
    $testReg = $testRegStmt->fetch();
    
    if ($testReg) {
        $testRegId = $testReg['id'];
        $testToken = bin2hex(random_bytes(32));
        
        // Try inserting into supervisor_feedback_requests (will fail if already exists, that's ok)
        try {
            $testInsert = $conn->prepare("
                INSERT INTO supervisor_feedback_requests (
                    registration_id, student_id, supervisor_email, supervisor_name,
                    company_name, department, program, form_type, unique_token,
                    status, expires_at
                ) VALUES (?, 1, 'test@test.com', 'Test', 'Test Co', 'Test', 'Test', 'general', ?, 'pending', DATE_ADD(NOW(), INTERVAL 30 DAY))
            ");
            $testInsert->execute([$testRegId, $testToken]);
            
            // Try to get ID
            $testGetId = $conn->prepare("SELECT id FROM supervisor_feedback_requests WHERE unique_token = ? LIMIT 1");
            $testGetId->execute([$testToken]);
            $testIdResult = $testGetId->fetch();
            
            $testResults['insert_test'] = [
                'success' => true,
                'rowCount' => $testInsert->rowCount(),
                'lastInsertId' => $conn->lastInsertId(),
                'found_by_token' => $testIdResult ? (int)$testIdResult['id'] : null,
                'token' => $testToken
            ];
            
            // Clean up test row
            $conn->prepare("DELETE FROM supervisor_feedback_requests WHERE unique_token = ?")->execute([$testToken]);
        } catch (Exception $e) {
            $testResults['insert_test'] = [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'table_info' => $results,
        'test_results' => $testResults
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

