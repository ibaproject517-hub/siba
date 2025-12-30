<?php
/**
 * Test script to validate token and check database
 */

require_once __DIR__ . '/../../database/config.php';

header('Content-Type: text/html; charset=utf-8');

$testToken = $_GET['token'] ?? '75d3452495f464016f13b9ca332778d1f156eb920198fd5138319ca1e7448';

echo "<h2>Token Validation Test</h2>";
echo "<p><strong>Testing Token:</strong> " . htmlspecialchars($testToken) . "</p>";
echo "<p><strong>Token Length:</strong> " . strlen($testToken) . " characters</p>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<hr><h3>1. Direct Query Test</h3>";
    $stmt = $db->prepare("SELECT * FROM supervisor_feedback_requests WHERE unique_token = ? LIMIT 1");
    $stmt->execute([$testToken]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Token FOUND in database!</p>";
        echo "<pre>";
        print_r($result);
        echo "</pre>";
        
        // Check status
        echo "<h4>Status Check:</h4>";
        $status = $result['status'] ?? 'NULL';
        $validStatuses = ['sent', 'pending'];
        if (in_array($status, $validStatuses)) {
            echo "<p style='color: green;'>✅ Status is valid: " . htmlspecialchars($status) . "</p>";
        } else {
            echo "<p style='color: red;'>❌ Status is INVALID: " . htmlspecialchars($status) . " (expected: sent or pending)</p>";
        }
        
        // Check expiration
        echo "<h4>Expiration Check:</h4>";
        $expiresAt = $result['expires_at'] ?? null;
        if ($expiresAt) {
            $expiresTimestamp = strtotime($expiresAt);
            $now = time();
            $isExpired = $expiresTimestamp < $now;
            
            echo "<p>Expires At: " . htmlspecialchars($expiresAt) . "</p>";
            echo "<p>Current Time: " . date('Y-m-d H:i:s', $now) . "</p>";
            
            if ($isExpired) {
                echo "<p style='color: red;'>❌ Token is EXPIRED</p>";
            } else {
                echo "<p style='color: green;'>✅ Token is NOT expired</p>";
            }
        } else {
            echo "<p style='color: orange;'>⚠️ Expires At is NULL</p>";
        }
        
        // Check student
        echo "<h4>Student Check:</h4>";
        $studentId = $result['student_id'] ?? null;
        if ($studentId) {
            $studentStmt = $db->prepare("SELECT name, cms_id FROM students WHERE id = ?");
            $studentStmt->execute([$studentId]);
            $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($student) {
                echo "<p style='color: green;'>✅ Student found: " . htmlspecialchars($student['name']) . "</p>";
            } else {
                echo "<p style='color: red;'>❌ Student NOT found for student_id: " . $studentId . "</p>";
            }
        }
        
        // Check registration
        echo "<h4>Registration Check:</h4>";
        $regId = $result['registration_id'] ?? null;
        if ($regId) {
            $regStmt = $db->prepare("SELECT organization_name, program, majors FROM internship_registration_forms WHERE id = ?");
            $regStmt->execute([$regId]);
            $registration = $regStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($registration) {
                echo "<p style='color: green;'>✅ Registration found: " . htmlspecialchars($registration['organization_name']) . "</p>";
            } else {
                echo "<p style='color: red;'>❌ Registration NOT found for registration_id: " . $regId . "</p>";
            }
        }
        
    } else {
        echo "<p style='color: red;'>❌ Token NOT FOUND in database</p>";
        
        // Check for similar tokens
        echo "<h3>2. Similar Tokens Check</h3>";
        $similarStmt = $db->prepare("SELECT id, unique_token, status, expires_at, LENGTH(unique_token) as token_length FROM supervisor_feedback_requests WHERE unique_token LIKE ? ORDER BY id DESC LIMIT 5");
        $similarStmt->execute([substr($testToken, 0, 20) . '%']);
        $similarTokens = $similarStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($similarTokens) > 0) {
            echo "<p>Found " . count($similarTokens) . " similar tokens (first 20 chars match):</p>";
            echo "<pre>";
            foreach ($similarTokens as $similar) {
                echo "ID: " . $similar['id'] . ", Status: " . $similar['status'] . ", Length: " . $similar['token_length'] . "\n";
                echo "Token: " . substr($similar['unique_token'], 0, 40) . "...\n";
                echo "---\n";
            }
            echo "</pre>";
        } else {
            echo "<p>No similar tokens found</p>";
        }
        
        // Check corporate table
        echo "<h3>3. Corporate Table Check</h3>";
        $corpStmt = $db->prepare("SELECT id, status FROM supervisor_feedback_requests_corporate WHERE unique_token = ? LIMIT 1");
        $corpStmt->execute([$testToken]);
        $corpResult = $corpStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($corpResult) {
            echo "<p style='color: orange;'>⚠️ Token found in CORPORATE table (not social)</p>";
            echo "<pre>";
            print_r($corpResult);
            echo "</pre>";
        } else {
            echo "<p>Token not found in corporate table either</p>";
        }
        
        // Show recent tokens
        echo "<h3>4. Recent Tokens in Database</h3>";
        $recentStmt = $db->query("SELECT id, unique_token, status, expires_at, LENGTH(unique_token) as token_length, created_at FROM supervisor_feedback_requests ORDER BY id DESC LIMIT 10");
        $recentTokens = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($recentTokens) > 0) {
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>ID</th><th>Token (first 30 chars)</th><th>Status</th><th>Length</th><th>Expires</th><th>Created</th></tr>";
            foreach ($recentTokens as $recent) {
                echo "<tr>";
                echo "<td>" . $recent['id'] . "</td>";
                echo "<td>" . htmlspecialchars(substr($recent['unique_token'], 0, 30)) . "...</td>";
                echo "<td>" . htmlspecialchars($recent['status']) . "</td>";
                echo "<td>" . $recent['token_length'] . "</td>";
                echo "<td>" . htmlspecialchars($recent['expires_at'] ?? 'NULL') . "</td>";
                echo "<td>" . htmlspecialchars($recent['created_at'] ?? 'NULL') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
    
    // Test the actual form_social.php logic
    echo "<hr><h3>5. Simulating form_social.php Logic</h3>";
    
    $token = trim($testToken);
    $directStmt = $db->prepare("SELECT * FROM supervisor_feedback_requests WHERE unique_token = ? LIMIT 1");
    $directStmt->execute([$token]);
    $directRequest = $directStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($directRequest) {
        echo "<p style='color: green;'>✅ Step 1: Token found with direct query</p>";
        
        // Check status
        $validStatuses = ['sent', 'pending'];
        if (in_array($directRequest['status'], $validStatuses)) {
            echo "<p style='color: green;'>✅ Step 2: Status is valid</p>";
        } else {
            echo "<p style='color: red;'>❌ Step 2: Status is INVALID: " . htmlspecialchars($directRequest['status']) . "</p>";
        }
        
        // Check expiration
        $isExpired = false;
        if ($directRequest['expires_at']) {
            $expiresTimestamp = strtotime($directRequest['expires_at']);
            if ($expiresTimestamp !== false && $expiresTimestamp < time()) {
                $isExpired = true;
            }
        }
        
        if ($isExpired) {
            echo "<p style='color: red;'>❌ Step 3: Token is EXPIRED</p>";
        } else {
            echo "<p style='color: green;'>✅ Step 3: Token is NOT expired</p>";
        }
        
        // Check student
        $studentStmt = $db->prepare("SELECT name, cms_id FROM students WHERE id = ?");
        $studentStmt->execute([$directRequest['student_id']]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student) {
            echo "<p style='color: green;'>✅ Step 4: Student found</p>";
        } else {
            echo "<p style='color: red;'>❌ Step 4: Student NOT found</p>";
        }
        
        // Check registration
        $regStmt = $db->prepare("SELECT organization_name, program, majors FROM internship_registration_forms WHERE id = ?");
        $regStmt->execute([$directRequest['registration_id']]);
        $registration = $regStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($registration) {
            echo "<p style='color: green;'>✅ Step 5: Registration found</p>";
            echo "<p style='color: green; font-size: 18px;'><strong>✅ ALL CHECKS PASSED - Token should be VALID!</strong></p>";
        } else {
            echo "<p style='color: red;'>❌ Step 5: Registration NOT found</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Step 1: Token NOT found with direct query</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>

