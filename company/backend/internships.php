<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

// Start output buffering to prevent premature output
ob_start();

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    ob_end_clean();
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Verify token (base64: id|email|ts) and get user data
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) {
        ob_end_clean();
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    $companyId = $tokenParts[0];
    $companyEmail = $tokenParts[1];

    $stmt = $db->prepare("SELECT * FROM companies WHERE id = ? AND email = ?");
    $stmt->execute([$companyId, $companyEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        ob_end_clean();
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get internships
        $internship_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        
        if ($internship_id) {
            // Get specific internship with applications
            $stmt = $db->prepare("
                SELECT * FROM internships 
                WHERE id = ? AND company_id = ?
            ");
            $stmt->execute([$internship_id, $user['id']]);
            $internship = $stmt->fetch();
            
            if (!$internship) {
                ob_end_clean();
                send_json_response(['success' => false, 'message' => 'Internship not found'], 404);
            }
            
            // Get applications for this internship (if applications table exists)
            $applications = [];
            try {
                // Check if applications table exists
                $tableCheck = $db->query("SHOW TABLES LIKE 'applications'");
                if ($tableCheck && $tableCheck->rowCount() > 0) {
                    $stmt = $db->prepare("
                        SELECT a.*, s.name as student_name, s.email as student_email
                        FROM applications a 
                        JOIN students s ON a.student_id = s.id
                        WHERE a.internship_id = ?
                        ORDER BY a.applied_at DESC
                    ");
                    $stmt->execute([$internship_id]);
                    $applications = $stmt->fetchAll();
                }
            } catch (Exception $e) {
                // Applications table doesn't exist or error - return empty array
                error_log("Applications table not found or error: " . $e->getMessage());
                $applications = [];
            }
            
            ob_end_clean();
            send_json_response([
                'success' => true,
                'data' => [
                    'internship' => $internship,
                    'applications' => $applications
                ]
            ]);
        } else {
            // Get all internships for this company
            try {
                $stmt = $db->prepare("
                    SELECT * FROM internships 
                    WHERE company_id = ? 
                    ORDER BY created_at DESC
                ");
                $stmt->execute([$user['id']]);
                $internships = $stmt->fetchAll();
            } catch (Exception $e) {
                error_log("Error fetching internships: " . $e->getMessage());
                $internships = [];
            }
            
            ob_end_clean();
            send_json_response([
                'success' => true,
                'data' => [
                    'internships' => $internships,
                    'total' => count($internships)
                ]
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Create new internship
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ob_end_clean();
                send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
            }
            
            // Ensure required columns exist in internships table
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN company_id INT NULL"); 
            } catch (Exception $e) { /* ignore if exists */ }
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN company_name VARCHAR(255) NULL"); 
            } catch (Exception $e) { /* ignore if exists */ }
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN industry VARCHAR(100) NULL"); 
            } catch (Exception $e) { /* ignore if exists */ }
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN department VARCHAR(100) NULL"); 
            } catch (Exception $e) { /* ignore if exists */ }
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN term VARCHAR(20) NULL"); 
            } catch (Exception $e) { /* ignore if exists */ }
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN application_deadline DATE NULL"); 
            } catch (Exception $e) { /* ignore if exists */ }
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN application_url VARCHAR(500) NULL"); 
            } catch (Exception $e) { /* ignore if exists */ }
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN max_applications INT DEFAULT 50"); 
            } catch (Exception $e) { /* ignore if exists */ }
            try { 
                $db->exec("ALTER TABLE internships ADD COLUMN status ENUM('pending', 'active', 'rejected', 'expired') DEFAULT 'pending'"); 
            } catch (Exception $e) { /* ignore if exists */ }
            
            $required_fields = ['title', 'company_name', 'industry', 'department', 'term', 'location', 'duration', 'application_deadline', 'description', 'requirements'];
            $missing_fields = validate_required_fields($required_fields, $input);
            
            if (!empty($missing_fields)) {
                ob_end_clean();
                send_json_response([
                    'success' => false, 
                    'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
                ], 400);
            }
            
            $title = sanitize_input($input['title']);
            $companyName = sanitize_input($input['company_name']);
            $industry = sanitize_input($input['industry']);
            $department = sanitize_input($input['department']);
            $term = sanitize_input($input['term']);
            $location = sanitize_input($input['location']);
            $duration = sanitize_input($input['duration']);
            $applicationDeadline = sanitize_input($input['application_deadline']);
            $applicationUrl = isset($input['application_url']) && !empty($input['application_url']) ? sanitize_input($input['application_url']) : null;
            $maxApplications = isset($input['max_applications']) && !empty($input['max_applications']) ? (int)$input['max_applications'] : 50;
            $description = sanitize_input($input['description']);
            $requirements = sanitize_input($input['requirements']);
            
            // Validate application deadline is in the future
            $deadlineDateTime = new DateTime($applicationDeadline);
            $now = new DateTime();
            if ($deadlineDateTime <= $now) {
                ob_end_clean();
                send_json_response(['success' => false, 'message' => 'Application deadline must be in the future'], 400);
            }
            
            // Normalize date format to YYYY-MM-DD for MySQL
            $applicationDeadline = $deadlineDateTime->format('Y-m-d');
            
            // Get company name from user data if not provided
            if (empty($companyName)) {
                $companyName = $user['company_name'] ?? $user['name'] ?? 'Unknown Company';
            }
            
            // Create internship with pending status
            $stmt = $db->prepare("
                INSERT INTO internships (
                    company_id, company_name, title, industry, department, term, location, duration, 
                    application_deadline, application_url, max_applications, description, requirements, 
                    status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([
                $user['id'], $companyName, $title, $industry, $department, $term, $location, $duration,
                $applicationDeadline, $applicationUrl, $maxApplications, $description, $requirements
            ]);
            
            $internshipId = $db->lastInsertId();
            
            ob_end_clean();
            send_json_response([
                'success' => true,
                'message' => 'Internship posted successfully. It is now pending admin approval.',
                'data' => [
                    'internship_id' => $internshipId
                ]
            ]);
        } catch (Exception $e) {
            ob_end_clean();
            error_log("POST internship error: " . $e->getMessage());
            send_json_response(['success' => false, 'message' => 'Error creating internship: ' . $e->getMessage()], 500);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Update internship
        try {
            $internship_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
            
            if (!$internship_id) {
                ob_end_clean();
                send_json_response(['success' => false, 'message' => 'Internship ID required'], 400);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ob_end_clean();
                send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
            }
            
            // Check if internship belongs to company
            $stmt = $db->prepare("SELECT * FROM internships WHERE id = ? AND company_id = ?");
            $stmt->execute([$internship_id, $user['id']]);
            $internship = $stmt->fetch();
            
            if (!$internship) {
                ob_end_clean();
                send_json_response(['success' => false, 'message' => 'Internship not found'], 404);
            }
            
            $title = isset($input['title']) ? sanitize_input($input['title']) : $internship['title'];
            $description = isset($input['description']) ? sanitize_input($input['description']) : $internship['description'];
            $requirements = isset($input['requirements']) ? sanitize_input($input['requirements']) : $internship['requirements'];
            $location = isset($input['location']) ? sanitize_input($input['location']) : $internship['location'];
            $type = isset($input['type']) ? sanitize_input($input['type']) : $internship['type'];
            $duration = isset($input['duration']) ? sanitize_input($input['duration']) : $internship['duration'];
            $stipend = isset($input['stipend']) ? sanitize_input($input['stipend']) : $internship['stipend'];
            
            // Update internship
            $stmt = $db->prepare("
                UPDATE internships 
                SET title = ?, description = ?, requirements = ?, location = ?, type = ?, duration = ?, stipend = ?, status = 'pending'
                WHERE id = ? AND company_id = ?
            ");
            $stmt->execute([$title, $description, $requirements, $location, $type, $duration, $stipend, $internship_id, $user['id']]);
            
            ob_end_clean();
            send_json_response([
                'success' => true,
                'message' => 'Internship updated successfully. It is now pending admin approval again.'
            ]);
        } catch (Exception $e) {
            ob_end_clean();
            error_log("PUT internship error: " . $e->getMessage());
            send_json_response(['success' => false, 'message' => 'Error updating internship: ' . $e->getMessage()], 500);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        // Delete internship
        $internship_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        
        if (!$internship_id) {
            ob_end_clean();
            send_json_response(['success' => false, 'message' => 'Internship ID required'], 400);
        }
        
        // Check if internship belongs to company
        $stmt = $db->prepare("SELECT * FROM internships WHERE id = ? AND company_id = ?");
        $stmt->execute([$internship_id, $user['id']]);
        $internship = $stmt->fetch();
        
        if (!$internship) {
            ob_end_clean();
            send_json_response(['success' => false, 'message' => 'Internship not found'], 404);
        }
        
        // Delete internship
        try {
            $stmt = $db->prepare("DELETE FROM internships WHERE id = ? AND company_id = ?");
            $stmt->execute([$internship_id, $user['id']]);
            
            ob_end_clean();
            send_json_response([
                'success' => true,
                'message' => 'Internship deleted successfully'
            ]);
        } catch (Exception $e) {
            ob_end_clean();
            error_log("DELETE internship error: " . $e->getMessage());
            send_json_response(['success' => false, 'message' => 'Error deleting internship: ' . $e->getMessage()], 500);
        }
    }
    
} catch (Exception $e) {
    ob_end_clean();
    error_log("Company internships error: " . $e->getMessage());
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
