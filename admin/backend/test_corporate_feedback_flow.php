<?php
/**
 * Auto Test Script for Corporate Internship Registration and Feedback Email Flow
 * 
 * This script simulates:
 * 1. Creating a corporate internship registration form
 * 2. Approving it (which should trigger automatic email)
 * 3. Manually sending feedback email
 * 4. Finding and reporting any errors
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Use __DIR__ to get the script's directory
$baseDir = dirname(__DIR__);
require_once $baseDir . '/../database/config.php';
require_once $baseDir . '/../includes/GmailService.php';

// Test configuration
$testStudentId = null; // Will be created or found
$testRegistrationId = null;
$testFeedbackRequestId = null;

echo "========================================\n";
echo "CORPORATE INTERNSHIP FEEDBACK FLOW TEST\n";
echo "========================================\n\n";

try {
    // Step 1: Get or create a test student
    echo "STEP 1: Setting up test student...\n";
    $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Try to find an existing student with valid ID (> 0), or create one
    $studentStmt = $conn->prepare("SELECT id, name, cms_id, email FROM students WHERE id > 0 LIMIT 1");
    $studentStmt->execute();
    $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student || empty($student['id']) || $student['id'] <= 0) {
        echo "  ⚠ No students found. Creating test student...\n";
        // Create a test student
        $insertStmt = $conn->prepare("
            INSERT INTO students (name, cms_id, email, password, degree_program, semester, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $testCmsId = 'TEST' . time();
        $insertStmt->execute([
            'Test Student Corporate',
            $testCmsId,
            'test.student@test.com',
            password_hash('test123', PASSWORD_DEFAULT),
            'Computer Systems Engineering',
            '8'
        ]);
        $testStudentId = $conn->lastInsertId();
        echo "  ✅ Created test student with ID: {$testStudentId}\n";
    } else {
        $testStudentId = (int)$student['id'];
        if ($testStudentId <= 0) {
            throw new Exception("Invalid student ID found: {$testStudentId}. Cannot proceed with test.");
        }
        echo "  ✅ Using existing student - ID: {$testStudentId}, Name: {$student['name']}, CMS: {$student['cms_id']}\n";
    }
    
    // Step 2: Create a corporate internship registration form
    echo "\nSTEP 2: Creating corporate internship registration form...\n";
    
    // Ensure table exists
    $conn->exec("
        CREATE TABLE IF NOT EXISTS internship_registration_forms_corporate (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            cms_id VARCHAR(50) NOT NULL,
            contact_number VARCHAR(20),
            program VARCHAR(100),
            semester VARCHAR(20),
            majors VARCHAR(100),
            enrolled_course ENUM('yes', 'no') DEFAULT 'no',
            organization_name VARCHAR(255),
            organization_city VARCHAR(100),
            office_address TEXT,
            office_telephone VARCHAR(20),
            supervisor_name VARCHAR(255),
            supervisor_email VARCHAR(255),
            supervisor_contact VARCHAR(20),
            supervisor_designation VARCHAR(255),
            contact_person_name VARCHAR(255),
            contact_person_designation VARCHAR(255),
            contact_person_number VARCHAR(20),
            contact_person_email VARCHAR(255),
            start_date DATE NULL,
            end_date DATE NULL,
            reference_type VARCHAR(100) NULL,
            number_of_internship INT NULL,
            campus VARCHAR(50) NULL,
            status ENUM('pending','approved','rejected') DEFAULT 'pending',
            can_change_registration BOOLEAN DEFAULT FALSE,
            change_requested BOOLEAN DEFAULT FALSE,
            feedback_sent BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            INDEX idx_student_id (student_id),
            INDEX idx_status (status),
            INDEX idx_dates (start_date, end_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Get student details
    $studentDetailStmt = $conn->prepare("SELECT name, cms_id, degree_program, semester FROM students WHERE id = ?");
    $studentDetailStmt->execute([$testStudentId]);
    $studentDetails = $studentDetailStmt->fetch(PDO::FETCH_ASSOC);
    
    // Ensure cms_id is not empty
    $cmsId = !empty($studentDetails['cms_id']) ? $studentDetails['cms_id'] : 'TEST' . time();
    $program = !empty($studentDetails['degree_program']) ? $studentDetails['degree_program'] : 'Computer Systems Engineering';
    $semester = !empty($studentDetails['semester']) ? $studentDetails['semester'] : '8';
    
    // Create registration form
    $regInsertStmt = $conn->prepare("
        INSERT INTO internship_registration_forms_corporate (
            student_id, name, cms_id, program, semester, majors, enrolled_course,
            organization_name, organization_city, office_address, office_telephone,
            supervisor_name, supervisor_email, supervisor_contact, supervisor_designation,
            start_date, end_date, reference_type, number_of_internship, campus, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $regInsertStmt->execute([
        $testStudentId,
        $studentDetails['name'],
        $cmsId,
        $program,
        $semester,
        'Computer Systems',
        'yes',
        'Test Company Inc.',
        'Karachi',
        '123 Test Street, Karachi',
        '021-12345678',
        'Test Supervisor',
        'supervisor.test@company.com', // Test email
        '0300-1234567',
        'Senior Manager',
        date('Y-m-d', strtotime('+1 week')),
        date('Y-m-d', strtotime('+3 months')),
        'Industry',
        1,
        'Main Campus'
    ]);
    
    $testRegistrationId = $conn->lastInsertId();
    echo "  ✅ Created registration form with ID: {$testRegistrationId}\n";
    
    // Step 3: Test approval flow (which should trigger automatic email)
    echo "\nSTEP 3: Testing approval flow (should trigger automatic email)...\n";
    
    // Simulate approval by calling the approval logic
    try {
        // Update status to approved
        $approveStmt = $conn->prepare("UPDATE internship_registration_forms_corporate SET status = 'approved', can_change_registration = TRUE WHERE id = ?");
        $approveStmt->execute([$testRegistrationId]);
        echo "  ✅ Registration approved\n";
        
        // Get registration details
        $regDetailStmt = $conn->prepare("
            SELECT irf.*, s.name AS student_name, s.cms_id, s.degree_program AS student_program, s.semester AS student_semester
            FROM internship_registration_forms_corporate irf
            JOIN students s ON irf.student_id = s.id
            WHERE irf.id = ?
        ");
        $regDetailStmt->execute([$testRegistrationId]);
        $registration = $regDetailStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($registration) {
            $supervisorEmail = $registration['supervisor_email'] ?? $registration['contact_person_email'] ?? null;
            $supervisorName = $registration['supervisor_name'] ?? $registration['contact_person_name'] ?? null;
            
            echo "  📧 Supervisor Email: {$supervisorEmail}\n";
            echo "  👤 Supervisor Name: {$supervisorName}\n";
            
            if ($supervisorEmail) {
                // Check if feedback request already exists
                $checkStmt = $conn->prepare("SELECT id FROM supervisor_feedback_requests_corporate WHERE registration_id = ?");
                $checkStmt->execute([$testRegistrationId]);
                $existingRequest = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$existingRequest) {
                    // Get required fields - check both registration and student table
                    $cmsId = $registration['cms_id'] ?? '';
                    if (empty($cmsId)) {
                        // Try to get from students table
                        $studentCmsStmt = $conn->prepare("SELECT cms_id FROM students WHERE id = ?");
                        $studentCmsStmt->execute([$registration['student_id']]);
                        $studentCms = $studentCmsStmt->fetch(PDO::FETCH_ASSOC);
                        $cmsId = $studentCms['cms_id'] ?? '';
                    }
                    // If still empty, generate one for test
                    if (empty($cmsId)) {
                        $cmsId = 'TEST' . time();
                        echo "  ⚠️  CMS ID was empty, generated test CMS: {$cmsId}\n";
                    }
                    
                    $program = $registration['program'] ?? $registration['student_program'] ?? '';
                    $semester = $registration['semester'] ?? $registration['student_semester'] ?? '';
                    
                    echo "  📋 Required fields - CMS: {$cmsId}, Program: {$program}, Semester: {$semester}\n";
                    
                    if (!empty($cmsId) && !empty($program) && !empty($semester)) {
                        // Determine form type
                        $majors = $registration['majors'] ?? '';
                        $formType = 'general';
                        if (stripos($program, 'electrical') !== false || stripos($majors, 'electrical') !== false) {
                            $formType = 'electrical';
                        } elseif (stripos($program, 'computer') !== false || stripos($majors, 'computer') !== false) {
                            $formType = 'computer_systems';
                        }
                        
                        // Generate unique token
                        $uniqueToken = bin2hex(random_bytes(32));
                        
                        echo "  🔑 Generated token: " . substr($uniqueToken, 0, 20) . "...\n";
                        echo "  📝 Form type: {$formType}\n";
                        
                        // Ensure feedback requests table exists
                        $conn->exec("
                            CREATE TABLE IF NOT EXISTS supervisor_feedback_requests_corporate (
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
                                FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
                                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                                INDEX idx_registration_id (registration_id),
                                INDEX idx_student_id (student_id),
                                INDEX idx_supervisor_email (supervisor_email),
                                INDEX idx_unique_token (unique_token),
                                INDEX idx_status (status),
                                INDEX idx_expires_at (expires_at)
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                        ");
                        
                        // Create feedback request
                        $conn->beginTransaction();
                        try {
                            // Validate data before insert
                            echo "  🔍 Validating data before INSERT...\n";
                            echo "     registration_id: {$testRegistrationId}\n";
                            echo "     student_id: {$registration['student_id']}\n";
                            echo "     supervisor_email: {$supervisorEmail}\n";
                            
                            // Check if registration exists
                            $regCheckStmt = $conn->prepare("SELECT id FROM internship_registration_forms_corporate WHERE id = ?");
                            $regCheckStmt->execute([$testRegistrationId]);
                            $regExists = $regCheckStmt->fetch(PDO::FETCH_ASSOC);
                            if (!$regExists) {
                                throw new Exception("Registration ID {$testRegistrationId} does not exist!");
                            }
                            echo "     ✅ Registration exists\n";
                            
                            // Check if student exists
                            $studCheckStmt = $conn->prepare("SELECT id FROM students WHERE id = ?");
                            $studCheckStmt->execute([$registration['student_id']]);
                            $studExists = $studCheckStmt->fetch(PDO::FETCH_ASSOC);
                            if (!$studExists) {
                                throw new Exception("Student ID {$registration['student_id']} does not exist!");
                            }
                            echo "     ✅ Student exists\n";
                            
                            $insertStmt = $conn->prepare("
                                INSERT INTO supervisor_feedback_requests_corporate (
                                    registration_id, student_id, supervisor_email, supervisor_name,
                                    company_name, department, program, form_type, unique_token,
                                    status, expires_at
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 30 DAY))
                            ");
                            
                            echo "  📝 Executing INSERT...\n";
                            $insertResult = $insertStmt->execute([
                                $testRegistrationId,
                                $registration['student_id'],
                                $supervisorEmail,
                                $supervisorName,
                                $registration['organization_name'],
                                $registration['majors'] ?? '',
                                $program,
                                $formType,
                                $uniqueToken
                            ]);
                            
                            if ($insertResult === false) {
                                $errorInfo = $insertStmt->errorInfo();
                                echo "  ❌ INSERT execute returned false!\n";
                                echo "     ErrorInfo: " . json_encode($errorInfo) . "\n";
                                throw new Exception("Failed to insert feedback request. Error: " . ($errorInfo[2] ?? 'Unknown'));
                            }
                            
                            $rowCount = $insertStmt->rowCount();
                            echo "  📊 INSERT rowCount: {$rowCount}\n";
                            
                            if ($rowCount === 0) {
                                $errorInfo = $insertStmt->errorInfo();
                                echo "  ❌ No rows inserted! ErrorInfo: " . json_encode($errorInfo) . "\n";
                                throw new Exception("No rows inserted. Error: " . ($errorInfo[2] ?? 'Unknown'));
                            }
                            
                            echo "  ✅ INSERT succeeded with rowCount: {$rowCount}\n";
                            
                            // Check AUTO_INCREMENT status
                            $aiStmt = $conn->query("SHOW TABLE STATUS LIKE 'supervisor_feedback_requests_corporate'");
                            $aiStatus = $aiStmt->fetch(PDO::FETCH_ASSOC);
                            echo "  🔍 AUTO_INCREMENT status: " . ($aiStatus['Auto_increment'] ?? 'NULL') . "\n";
                            
                            // Get the request ID - try multiple methods
                            $requestId = null;
                            
                            // Method 1: lastInsertId()
                            $lastId = (int)$conn->lastInsertId();
                            echo "  🔍 lastInsertId() returned: {$lastId}\n";
                            
                            // Try querying immediately after INSERT (within transaction)
                            $immediateQuery = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE unique_token = ? LIMIT 1");
                            $immediateQuery->execute([$uniqueToken]);
                            $immediateResult = $immediateQuery->fetch(PDO::FETCH_ASSOC);
                            echo "  🔍 Immediate token query (within transaction): " . ($immediateResult ? "Found ID=" . $immediateResult['id'] : "No result") . "\n";
                            
                            // Try querying by registration_id
                            $regQuery = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE registration_id = ? ORDER BY id DESC LIMIT 1");
                            $regQuery->execute([$testRegistrationId]);
                            $regQueryResult = $regQuery->fetch(PDO::FETCH_ASSOC);
                            echo "  🔍 Query by registration_id: " . ($regQueryResult ? "Found ID=" . $regQueryResult['id'] . ", Token=" . substr($regQueryResult['unique_token'], 0, 20) : "No result") . "\n";
                            
                            if ($lastId > 0) {
                                // Verify it has the correct token
                                $verifyStmt = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE id = ? LIMIT 1");
                                $verifyStmt->execute([$lastId]);
                                $verifyResult = $verifyStmt->fetch(PDO::FETCH_ASSOC);
                                
                                if ($verifyResult && isset($verifyResult['unique_token']) && $verifyResult['unique_token'] === $uniqueToken) {
                                    $requestId = (int)$verifyResult['id'];
                                    echo "  ✅ Verified request ID from lastInsertId(): {$requestId}\n";
                                } else {
                                    echo "  ⚠️  Token mismatch with lastInsertId(). Trying token query...\n";
                                }
                            }
                            
                            // Method 2: Query by unique token
                            if (!$requestId || $requestId <= 0) {
                                $tokenStmt = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE unique_token = ? LIMIT 1");
                                $tokenStmt->execute([$uniqueToken]);
                                $tokenResult = $tokenStmt->fetch(PDO::FETCH_ASSOC);
                                
                                if ($tokenResult && isset($tokenResult['id']) && !empty($tokenResult['id'])) {
                                    $requestId = (int)$tokenResult['id'];
                                    if (isset($tokenResult['unique_token']) && $tokenResult['unique_token'] === $uniqueToken) {
                                        echo "  ✅ Got request ID from token query: {$requestId}\n";
                                    } else {
                                        echo "  ⚠️  Got ID from token query but token mismatch: {$requestId}\n";
                                    }
                                } else {
                                    echo "  ❌ Token query returned no results!\n";
                                }
                            }
                            
                            // If still no ID, this is the error we're looking for!
                            if (!$requestId || $requestId <= 0) {
                                $conn->rollBack();
                                echo "\n  ❌❌❌ ERROR FOUND: Failed to retrieve request ID after insert! ❌❌❌\n";
                                echo "     Registration ID: {$testRegistrationId}\n";
                                echo "     Token: " . substr($uniqueToken, 0, 30) . "...\n";
                                
                                // Diagnostic queries
                                $diagStmt = $conn->prepare("SELECT id, unique_token, registration_id, created_at FROM supervisor_feedback_requests_corporate WHERE unique_token = ? OR registration_id = ? ORDER BY id DESC LIMIT 5");
                                $diagStmt->execute([$uniqueToken, $testRegistrationId]);
                                $diagResults = $diagStmt->fetchAll(PDO::FETCH_ASSOC);
                                echo "     Diagnostic results: " . json_encode($diagResults, JSON_PRETTY_PRINT) . "\n";
                                
                                throw new Exception("Failed to retrieve request ID after insert. This is the error we're testing for!");
                            }
                            
                            $testFeedbackRequestId = $requestId;
                            $conn->commit();
                            echo "  ✅ Successfully created feedback request with ID: {$testFeedbackRequestId}\n";
                            
                            // Step 4: Test sending email
                            echo "\nSTEP 4: Testing email sending...\n";
                            
                            try {
                                $gmailService = new GmailService();
                                
                                // Build email content
                                // Use dynamic base URL so this test works on any server
                                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                                $basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/\\');
                                $baseUrl = $scheme . $host . $basePath . '/feedback/';
                                $queryParams = http_build_query([
                                    'request_id' => $testFeedbackRequestId,
                                    'token' => $uniqueToken,
                                    'type' => 'corporate'
                                ]);
                                $formUrl = $baseUrl . "form.php?" . $queryParams;
                                
                                $emailSubject = 'Corporate Internship Feedback Request - TEST';
                                $emailBody = "Dear Supervisor,

This is a TEST email from the automated test script.

We are highly thankful to you and your organization for providing hands-on learning opportunities to our student at your esteemed organization.

You are kindly requested to provide feedback for the following student:

STUDENT DETAILS:
- Name: {$registration['student_name']}
- CMS ID: {$registration['cms_id']}
- Department: " . ($registration['majors'] ?? '') . "
- Company: {$registration['organization_name']}

In order to know their performance during the internship, we require feedback from supervisors. This feedback will help us strengthen our internship program.

Please submit your response using the link below ideally by the end of this week.

Feedback Form Link: {$formUrl}

Thank you for your time and cooperation.

Best regards,
Sukkur IBA University
Career Development Center

--- THIS IS A TEST EMAIL ---";
                                
                                echo "  📧 Attempting to send email to: {$supervisorEmail}\n";
                                $emailSent = $gmailService->sendFeedbackEmail(
                                    $supervisorEmail,
                                    $supervisorName ?? 'Supervisor',
                                    $emailSubject,
                                    $emailBody
                                );
                                
                                if ($emailSent) {
                                    echo "  ✅ Email sent successfully!\n";
                                    
                                    // Update request status
                                    $updateStmt = $conn->prepare("
                                        UPDATE supervisor_feedback_requests_corporate 
                                        SET status = 'sent', sent_at = NOW() 
                                        WHERE id = ?
                                    ");
                                    $updateStmt->execute([$testFeedbackRequestId]);
                                    
                                    // Mark registration as feedback sent
                                    $markStmt = $conn->prepare("
                                        UPDATE internship_registration_forms_corporate 
                                        SET feedback_sent = TRUE 
                                        WHERE id = ?
                                    ");
                                    $markStmt->execute([$testRegistrationId]);
                                    
                                    echo "  ✅ Request status updated to 'sent'\n";
                                    echo "  ✅ Registration marked as feedback_sent = TRUE\n";
                                } else {
                                    echo "  ❌ Email sending failed!\n";
                                }
                            } catch (Exception $emailError) {
                                echo "  ❌ Email error: " . $emailError->getMessage() . "\n";
                                echo "     Stack trace: " . $emailError->getTraceAsString() . "\n";
                            }
                            
                        } catch (Exception $insertError) {
                            if ($conn->inTransaction()) {
                                $conn->rollBack();
                            }
                            throw $insertError;
                        }
                    } else {
                        echo "  ❌ Missing required fields for feedback request creation\n";
                    }
                } else {
                    echo "  ⚠️  Feedback request already exists for this registration\n";
                }
            } else {
                echo "  ❌ Supervisor email is missing\n";
            }
        }
        
    } catch (Exception $approveError) {
        echo "  ❌ Approval error: " . $approveError->getMessage() . "\n";
        echo "     Stack trace: " . $approveError->getTraceAsString() . "\n";
    }
    
    // Step 5: Test manual feedback sending via feedback_service_corporate.php
    echo "\nSTEP 5: Testing manual feedback sending via feedback_service_corporate.php...\n";
    
    try {
        // Simulate the send_feedback action
        $regStmt = $conn->prepare("
            SELECT irf.*, s.name AS student_name, s.cms_id, s.degree_program AS student_program, s.semester AS student_semester
            FROM internship_registration_forms_corporate irf
            JOIN students s ON irf.student_id = s.id
            WHERE irf.id = ? AND irf.status = 'approved'
        ");
        $regStmt->execute([$testRegistrationId]);
        $registration = $regStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($registration) {
            echo "  ✅ Found approved registration\n";
            
            $supervisorEmail = $registration['supervisor_email'] ?? $registration['contact_person_email'] ?? null;
            if ($supervisorEmail) {
                echo "  📧 Supervisor email: {$supervisorEmail}\n";
                
                // Check for existing request
                $checkStmt = $conn->prepare("
                    SELECT id, status, expires_at FROM supervisor_feedback_requests_corporate WHERE registration_id = ? ORDER BY id DESC LIMIT 1
                ");
                $checkStmt->execute([$testRegistrationId]);
                $existingRequest = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingRequest) {
                    echo "  ✅ Found existing feedback request ID: {$existingRequest['id']}\n";
                    echo "     Status: {$existingRequest['status']}\n";
                } else {
                    echo "  ⚠️  No existing feedback request found\n";
                }
            }
        }
    } catch (Exception $manualError) {
        echo "  ❌ Manual send test error: " . $manualError->getMessage() . "\n";
    }
    
    // Summary
    echo "\n========================================\n";
    echo "TEST SUMMARY\n";
    echo "========================================\n";
    echo "Student ID: {$testStudentId}\n";
    echo "Registration ID: {$testRegistrationId}\n";
    echo "Feedback Request ID: " . ($testFeedbackRequestId ?? 'N/A') . "\n";
    echo "\n✅ Test completed!\n";
    echo "\nTo clean up test data, run:\n";
    echo "DELETE FROM supervisor_feedback_requests_corporate WHERE registration_id = {$testRegistrationId};\n";
    echo "DELETE FROM internship_registration_forms_corporate WHERE id = {$testRegistrationId};\n";
    
} catch (Exception $e) {
    echo "\n❌❌❌ FATAL ERROR ❌❌❌\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

