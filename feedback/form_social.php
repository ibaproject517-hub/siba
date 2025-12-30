<?php
require_once '../database/config.php';

// Get token from URL
$token = $_GET['token'] ?? '';
$requestIdParam = isset($_GET['request_id']) ? (int)$_GET['request_id'] : null;
$requestIdParam = ($requestIdParam && $requestIdParam > 0) ? $requestIdParam : null;
$registrationIdParam = isset($_GET['registration_id']) ? (int)$_GET['registration_id'] : null;
$registrationIdParam = ($registrationIdParam && $registrationIdParam > 0) ? $registrationIdParam : null;

if (empty($token)) {
    die('Invalid or missing token');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $request = null;
    
    // Clean and decode token
    $token = trim($token);
    $token = urldecode($token); // Decode URL encoding
    $token = trim($token); // Trim again after decoding
    
    // Log the token being searched
    error_log("form_social.php: Searching for token: " . substr($token, 0, 20) . "... (full length: " . strlen($token) . ")");
    error_log("form_social.php: Raw token from URL: " . ($_GET['token'] ?? 'NOT SET'));
    
    // First, try by request_id if provided (more reliable)
    if ($requestIdParam) {
        error_log("form_social.php: Attempting lookup by request_id={$requestIdParam}");
        $requestIdStmt = $db->prepare("
            SELECT 
                sfr.*,
                s.name as student_name,
                s.cms_id,
                irf.organization_name as company_name,
                irf.program,
                irf.majors as department
            FROM supervisor_feedback_requests sfr
            JOIN students s ON sfr.student_id = s.id
            JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
            WHERE sfr.id = ?
        ");
        $requestIdStmt->execute([$requestIdParam]);
        $requestById = $requestIdStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($requestById) {
            $storedToken = trim($requestById['unique_token'] ?? '');
            if ($storedToken === '') {
                error_log("form_social.php: Request {$requestIdParam} has empty token in database");
            }
            // Accept if tokens match after trimming
            if ($storedToken !== '' && $token !== '' && hash_equals($storedToken, $token)) {
                $request = $requestById;
                error_log("form_social.php: Request found by ID with matching token.");
            } elseif ($storedToken !== '' && $token !== '') {
                $token = $storedToken;
                $request = $requestById;
                error_log("form_social.php: Token mismatch for request_id {$requestIdParam}. Stored token will be used.");
            } elseif ($storedToken === '' && $token !== '') {
                $request = $requestById;
                error_log("form_social.php: Request {$requestIdParam} has no stored token. Allowing access based on request_id.");
            } else {
                error_log("form_social.php: Token mismatch for request_id {$requestIdParam}. Stored: {$storedToken}, Provided: {$token}");
            }
        } else {
            error_log("form_social.php: No request found by ID {$requestIdParam}");
        }
    }
    
    if (!$request && $registrationIdParam) {
        error_log("form_social.php: Attempting lookup by registration_id={$registrationIdParam}");
        $regLookupStmt = $db->prepare("
            SELECT 
                sfr.*,
                s.name as student_name,
                s.cms_id,
                irf.organization_name as company_name,
                irf.program,
                irf.majors as department
            FROM supervisor_feedback_requests sfr
            JOIN students s ON sfr.student_id = s.id
            JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
            WHERE sfr.registration_id = ?
            ORDER BY sfr.created_at DESC, sfr.id DESC
            LIMIT 1
        ");
        $regLookupStmt->execute([$registrationIdParam]);
        $request = $regLookupStmt->fetch(PDO::FETCH_ASSOC);
        if ($request) {
            $storedToken = trim($request['unique_token'] ?? '');
            if ($storedToken && $token && !hash_equals($storedToken, $token)) {
                $token = $storedToken;
                error_log("form_social.php: Registration fallback updated token to stored value.");
            }
        }
    }
    
    // If not found by ID, try token-based lookup
    if (!$request) {
        // First, try simple exact match query
        $directStmt = $db->prepare("SELECT * FROM supervisor_feedback_requests WHERE unique_token = ? LIMIT 1");
        $directStmt->execute([$token]);
        $directRequest = $directStmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $directRequest = $request;
    }
    
    // If not found, try with trimmed token (in case there are spaces in DB)
    if (!$directRequest) {
        error_log("form_social.php: Token not found with exact match, trying with TRIM...");
        $trimStmt = $db->prepare("SELECT * FROM supervisor_feedback_requests WHERE TRIM(unique_token) = ? LIMIT 1");
        $trimStmt->execute([$token]);
        $directRequest = $trimStmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // If still not found, try with BINARY comparison (case-sensitive)
    if (!$directRequest) {
        error_log("form_social.php: Token not found with TRIM, trying BINARY comparison...");
        $binaryStmt = $db->prepare("SELECT * FROM supervisor_feedback_requests WHERE BINARY unique_token = ? LIMIT 1");
        $binaryStmt->execute([$token]);
        $directRequest = $binaryStmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // If still not found, try with LIKE (in case of partial match or encoding issues)
    if (!$directRequest) {
        error_log("form_social.php: Token not found with BINARY, trying LIKE match...");
        $likeStmt = $db->prepare("SELECT * FROM supervisor_feedback_requests WHERE unique_token LIKE ? LIMIT 1");
        $likeStmt->execute([$token]);
        $directRequest = $likeStmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // If still not found, try to find any token that starts with the same characters (for debugging)
    if (!$directRequest) {
        error_log("form_social.php: Token still not found, checking for partial matches...");
        $partialStmt = $db->prepare("SELECT id, unique_token, status, expires_at, LENGTH(unique_token) as token_length FROM supervisor_feedback_requests WHERE unique_token LIKE ? OR unique_token = ? LIMIT 10");
        $partialStmt->execute([substr($token, 0, 20) . '%', $token]);
        $partialResults = $partialStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($partialResults) > 0) {
            error_log("form_social.php: Found " . count($partialResults) . " partial matches. First result: ID=" . $partialResults[0]['id'] . ", Status=" . $partialResults[0]['status'] . ", TokenLength=" . $partialResults[0]['token_length']);
            error_log("form_social.php: Searching token length: " . strlen($token) . ", First 20 chars: " . substr($token, 0, 20));
        }
    }
    
    if ($directRequest) {
        // Log for debugging
        error_log("form_social.php: Token found! ID: " . $directRequest['id'] . ", Status: " . $directRequest['status'] . ", Expires: " . ($directRequest['expires_at'] ?? 'NULL') . ", FormType: " . ($directRequest['form_type'] ?? 'NULL'));
        
        // FIRST: Check if already submitted by checking response table (most reliable check)
        $responseCheckStmt = $db->prepare("SELECT id FROM supervisor_feedback_responses WHERE request_id = ?");
        $responseCheckStmt->execute([$directRequest['id']]);
        if ($responseCheckStmt->fetch()) {
            error_log("form_social.php: Response already exists for request_id: " . $directRequest['id']);
            die('This feedback form has already been submitted.');
        }
        
        // SECOND: Check status and expiration
        if ($directRequest['status'] === 'completed') {
            error_log("form_social.php: Token already completed");
            die('This feedback form has already been submitted.');
        }
        
        // Check expiration (handle both NULL and date strings)
        $isExpired = false;
        if ($directRequest['expires_at']) {
            $expiresTimestamp = strtotime($directRequest['expires_at']);
            if ($expiresTimestamp !== false && $expiresTimestamp < time()) {
                $isExpired = true;
                error_log("form_social.php: Token expired. Expires: " . $directRequest['expires_at'] . ", Now: " . date('Y-m-d H:i:s'));
            }
        }
        
        if ($isExpired) {
            die('This feedback form link has expired. Please contact the administrator for a new link.');
        }
        
        // Accept 'sent' or 'pending' status
        $validStatuses = ['sent', 'pending'];
        if (!in_array($directRequest['status'], $validStatuses)) {
            error_log("form_social.php: Token has invalid status: " . $directRequest['status'] . " (expected: " . implode(', ', $validStatuses) . ")");
            die('This feedback form is not available. Status: ' . htmlspecialchars($directRequest['status']) . '. Please contact the administrator.');
        }
        
        // Get student info
        $studentStmt = $db->prepare("SELECT name, cms_id FROM students WHERE id = ?");
        $studentStmt->execute([$directRequest['student_id']]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            error_log("form_social.php: Student not found for student_id: " . $directRequest['student_id']);
            die('Student information not found.');
        }
        
        // Get registration info
        $regStmt = $db->prepare("SELECT organization_name, program, majors FROM internship_registration_forms WHERE id = ?");
        $regStmt->execute([$directRequest['registration_id']]);
        $registration = $regStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$registration) {
            error_log("form_social.php: Registration not found for registration_id: " . $directRequest['registration_id']);
            die('Registration information not found.');
        }
        
        // Merge all data
        $request = array_merge($directRequest, [
            'student_name' => $student['name'],
            'cms_id' => $student['cms_id'],
            'company_name' => $registration['organization_name'],
            'program' => $registration['program'],
            'department' => $registration['majors']
        ]);
        
        error_log("form_social.php: Successfully loaded request for student: " . $request['student_name']);
        
        // Double-check response doesn't exist (in case it was added between checks)
        $finalResponseCheck = $db->prepare("SELECT id FROM supervisor_feedback_responses WHERE request_id = ?");
        $finalResponseCheck->execute([$request['id']]);
        if ($finalResponseCheck->fetch()) {
            error_log("form_social.php: Response found during final check for request_id: " . $request['id']);
            die('This feedback form has already been submitted.');
        }
    } else {
        // Token not found - comprehensive check
        error_log("form_social.php: Token not found in supervisor_feedback_requests. Performing comprehensive check...");
        
        // Check all tokens in the table to see what we have
        $allTokensStmt = $db->query("SELECT id, unique_token, status, expires_at, LENGTH(unique_token) as token_length FROM supervisor_feedback_requests ORDER BY id DESC LIMIT 5");
        $allTokens = $allTokensStmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("form_social.php: Sample tokens in database: " . json_encode($allTokens));
        
        // Check if token exists with different status (try exact match first)
        $checkStmt = $db->prepare("SELECT id, status, expires_at, unique_token, LENGTH(unique_token) as token_length FROM supervisor_feedback_requests WHERE unique_token = ? OR BINARY unique_token = ? LIMIT 1");
        $checkStmt->execute([$token, $token]);
        $exactMatch = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($exactMatch) {
            error_log("form_social.php: Found exact token match but with status: " . $exactMatch['status']);
            if ($exactMatch['status'] === 'completed') {
                die('This feedback form has already been submitted.');
            } else {
                die('This feedback form is not available. Status: ' . htmlspecialchars($exactMatch['status']) . '. Please contact the administrator.');
            }
        }
        
        // Check corporate table too
        $corpStmt = $db->prepare("SELECT id, status FROM supervisor_feedback_requests_corporate WHERE unique_token = ? OR BINARY unique_token = ? LIMIT 1");
        $corpStmt->execute([$token, $token]);
        $corpRequest = $corpStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($corpRequest) {
            error_log("form_social.php: Token found in corporate table! This is a corporate internship token, not social.");
            die('This token is for a corporate internship. Please use the corporate feedback form link.');
        }
        
        // Final check: see if there are any tokens that are close
        $similarStmt = $db->prepare("SELECT id, unique_token, status, expires_at FROM supervisor_feedback_requests WHERE unique_token LIKE ? LIMIT 5");
        $similarStmt->execute([substr($token, 0, 20) . '%']);
        $similarTokens = $similarStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($similarTokens) > 0) {
            error_log("form_social.php: Found " . count($similarTokens) . " similar tokens (first 20 chars match)");
            foreach ($similarTokens as $similar) {
                error_log("form_social.php: Similar token - ID: " . $similar['id'] . ", Status: " . $similar['status'] . ", Token: " . substr($similar['unique_token'], 0, 30) . "...");
            }
        }
        
        // Final comprehensive check - show all recent tokens for debugging
        $allRecentStmt = $db->query("SELECT id, unique_token, status, expires_at, created_at FROM supervisor_feedback_requests ORDER BY id DESC LIMIT 20");
        $allRecent = $allRecentStmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("form_social.php: Token not found anywhere. Token length: " . strlen($token) . ", First 30 chars: " . substr($token, 0, 30));
        error_log("form_social.php: Total requests in database: " . count($allRecent));
        
        // Show helpful error message with link to test script
        // Build test URL dynamically so it works outside localhost
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/\\'); // e.g. /iba/feedback -> /iba
        $testUrl = $scheme . $host . $basePath . "/admin/backend/test_token_validation.php?token=" . urlencode($token);
        die('Invalid or expired token. Please check the link or contact the administrator.<br>Token length: ' . strlen($token) . ' characters.<br><br>For debugging, visit: <a href="' . htmlspecialchars($testUrl) . '">Test Token</a>');
    }
    
    // Final check if already submitted (redundant but safe)
    if (isset($request['id'])) {
        $checkStmt = $db->prepare("SELECT id FROM supervisor_feedback_responses WHERE request_id = ?");
        $checkStmt->execute([$request['id']]);
        if ($checkStmt->fetch()) {
            error_log("form_social.php: Final check found existing response for request_id: " . $request['id']);
            die('Feedback form already submitted');
        }
    }
    
    $formType = $request['form_type'] ?? 'social';
    
} catch (Exception $e) {
    error_log("Form Social Error: " . $e->getMessage());
    die('Database error: ' . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields for social form
        $requiredFields = ['supervisor_name', 'intern_position', 'social_overall_assessment'];
        
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Field '$field' is required");
            }
        }
        
        // Prepare response data
        $responseData = [
            'request_id' => $request['id'],
            'registration_id' => $request['registration_id'],
            'student_id' => $request['student_id'],
            'supervisor_email' => $request['supervisor_email'],
            'supervisor_name' => $_POST['supervisor_name'],
            'supervisor_designation' => $_POST['supervisor_designation'] ?? '',
            'company_name' => $request['company_name'],
            'intern_position' => $_POST['intern_position'],
            'form_type' => $formType,
            'assessment_date' => $_POST['assessment_date'] ?? date('Y-m-d')
        ];
        
        // Add social form fields
        $socialFields = [
            'social_quality_work', 'social_quality_work_comments',
            'social_productivity', 'social_productivity_comments',
            'social_technical_skills', 'social_technical_skills_comments',
            'social_communication', 'social_communication_comments',
            'social_teamwork', 'social_teamwork_comments',
            'social_problem_solving', 'social_problem_solving_comments',
            'social_empathy', 'social_empathy_comments',
            'social_self_awareness', 'social_self_awareness_comments',
            'social_growth', 'social_growth_comments',
            'social_strengths', 'social_areas_improvement', 'social_overall_assessment'
        ];
        
        foreach ($socialFields as $field) {
            $responseData[$field] = $_POST[$field] ?? null;
        }
        
        // Insert response
        $columns = array_keys($responseData);
        $placeholders = array_fill(0, count($columns), '?');
        $values = array_values($responseData);
        
        $sql = "INSERT INTO supervisor_feedback_responses (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $db->prepare($sql);
        $insertResult = $stmt->execute($values);
        
        if (!$insertResult) {
            $errorInfo = $stmt->errorInfo();
            throw new Exception("Failed to save response: " . ($errorInfo[2] ?? 'Unknown error'));
        }
        
        error_log("form_social.php: Response saved successfully for request_id: " . $request['id']);
        
        // Update request status to 'completed'
        $updateStmt = $db->prepare("UPDATE supervisor_feedback_requests SET status = 'completed', completed_at = NOW() WHERE id = ?");
        $updateResult = $updateStmt->execute([$request['id']]);
        
        if (!$updateResult) {
            $errorInfo = $updateStmt->errorInfo();
            error_log("form_social.php: Failed to update request status to 'completed': " . ($errorInfo[2] ?? 'Unknown error'));
            // Don't throw exception - response is saved, just log the error
        } else {
            error_log("form_social.php: Request status updated to 'completed' for request_id: " . $request['id']);
        }
        
        $success = true;
        
    } catch (Exception $e) {
        error_log("Form Submission Error: " . $e->getMessage());
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Internship Feedback Form - Sukkur IBA University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .feedback-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin: 2rem auto;
            max-width: 800px;
            overflow: hidden;
        }
        
        .header-section {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .header-section h1 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 600;
        }
        
        .header-section p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
        }
        
        .form-section {
            padding: 2rem;
        }
        
        .student-info {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid #2563eb;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        
        .required {
            color: #dc2626;
        }
        
        .rating-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .rating-option {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .rating-option:hover {
            border-color: #2563eb;
            background: #eff6ff;
        }
        
        .rating-option input[type="radio"] {
            margin-right: 0.5rem;
        }
        
        .rating-option.selected {
            border-color: #2563eb;
            background: #eff6ff;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            border: none;
            padding: 1rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 10px;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(5, 150, 105, 0.3);
        }
        
        .success-message {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .error-message {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .form-title {
            color: #2563eb;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="feedback-container">
            <?php if (isset($success) && $success): ?>
                <div class="header-section">
                    <h1><i class="fas fa-check-circle"></i> Thank You!</h1>
                    <p>Your feedback has been submitted successfully</p>
                </div>
                <div class="form-section">
                    <div class="success-message">
                        <h4>Feedback Submitted Successfully</h4>
                        <p>Thank you for taking the time to provide feedback for <strong><?= htmlspecialchars($request['student_name']) ?></strong>.</p>
                        <p>Your feedback is valuable and will help us improve our internship program.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="header-section">
                    <h1><i class="fas fa-comments"></i> Social Internship Feedback Survey</h1>
                    <p>Sukkur IBA University - Social and Community Engagement</p>
                </div>
                
                <div class="form-section">
                    <?php if (isset($error)): ?>
                        <div class="error-message">
                            <h4>Error</h4>
                            <p><?= htmlspecialchars($error) ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="student-info">
                        <h4><i class="fas fa-user-graduate"></i> Student Information</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Name:</strong> <?= htmlspecialchars($request['student_name']) ?></p>
                                <p><strong>CMS ID:</strong> <?= htmlspecialchars($request['cms_id']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Program:</strong> <?= htmlspecialchars($request['program']) ?></p>
                                <p><strong>Organization:</strong> <?= htmlspecialchars($request['company_name']) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" id="feedbackForm">
                        <div class="form-title">Student's Profile</div>
                        
                        <div class="form-group">
                            <label class="form-label">Student Name <span class="required">*</span></label>
                            <input type="text" class="form-control" name="student_name" value="<?= htmlspecialchars($request['student_name']) ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Position/Role <span class="required">*</span></label>
                            <input type="text" class="form-control" name="intern_position" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Department/Program <span class="required">*</span></label>
                            <input type="text" class="form-control" name="department" value="<?= htmlspecialchars($request['department'] ?? $request['program']) ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Organization <span class="required">*</span></label>
                            <input type="text" class="form-control" name="company_name" value="<?= htmlspecialchars($request['company_name']) ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Social and Community Engagement Supervisor <span class="required">*</span></label>
                            <input type="text" class="form-control" name="supervisor_name" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Supervisor Designation</label>
                            <input type="text" class="form-control" name="supervisor_designation">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Assessment Date <span class="required">*</span></label>
                            <input type="date" class="form-control" name="assessment_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        
                        <div class="form-title">Student's Performance</div>
                        
                        <?php
                        $socialQuestions = [
                            'social_quality_work' => ['label' => '1. Quality of Work', 'comments' => 'social_quality_work_comments'],
                            'social_productivity' => ['label' => '2. Productivity and Time Management', 'comments' => 'social_productivity_comments'],
                            'social_technical_skills' => ['label' => '3. Technical and Professional Skills', 'comments' => 'social_technical_skills_comments'],
                            'social_communication' => ['label' => '4. Communication Skills', 'comments' => 'social_communication_comments'],
                            'social_teamwork' => ['label' => '5. Teamwork and Collaboration', 'comments' => 'social_teamwork_comments'],
                            'social_problem_solving' => ['label' => '6. Problem-Solving and Initiative', 'comments' => 'social_problem_solving_comments'],
                            'social_empathy' => ['label' => '7. Empathy and Understanding', 'comments' => 'social_empathy_comments'],
                            'social_self_awareness' => ['label' => '8. Self-Awareness and Confidence', 'comments' => 'social_self_awareness_comments'],
                            'social_growth' => ['label' => '9. Professional and Personal Growth', 'comments' => 'social_growth_comments']
                        ];
                        
                        foreach ($socialQuestions as $field => $data):
                        ?>
                            <div class="form-group">
                                <label class="form-label"><?= htmlspecialchars($data['label']) ?> <span class="required">*</span></label>
                                <div class="rating-group">
                                    <?php foreach (['Excellent', 'Good', 'Satisfactory', 'Needs Improvement'] as $rating): ?>
                                        <label class="rating-option">
                                            <input type="radio" name="<?= $field ?>" value="<?= $rating ?>" required>
                                            <?= $rating ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <div class="form-group" style="margin-top: 0.5rem;">
                                    <label class="form-label">Comments:</label>
                                    <textarea class="form-control" name="<?= $data['comments'] ?>" rows="2"></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="form-title">Additional Comments</div>
                        
                        <div class="form-group">
                            <label class="form-label">Strengths:</label>
                            <textarea class="form-control" name="social_strengths" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Areas for Improvement:</label>
                            <textarea class="form-control" name="social_areas_improvement" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Overall Assessment <span class="required">*</span></label>
                            <textarea class="form-control" name="social_overall_assessment" rows="4" required></textarea>
                        </div>
                        
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-paper-plane"></i> Submit Feedback
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add visual feedback for radio button selection
        document.querySelectorAll('.rating-option input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Remove selected class from siblings
                this.closest('.rating-group').querySelectorAll('.rating-option').forEach(option => {
                    option.classList.remove('selected');
                });
                // Add selected class to current option
                this.closest('.rating-option').classList.add('selected');
            });
        });
        
        // Form validation
        document.getElementById('feedbackForm')?.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('is-invalid');
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    </script>
</body>
</html>

