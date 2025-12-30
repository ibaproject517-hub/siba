<?php
require_once '../database/config.php';

// Get token from URL
$token = $_GET['token'] ?? '';
$requestIdParam = isset($_GET['request_id']) ? (int)$_GET['request_id'] : null;
$requestIdParam = ($requestIdParam && $requestIdParam > 0) ? $requestIdParam : null;
$type = $_GET['type'] ?? 'social'; // Default to social, but can be 'corporate'

if (empty($token)) {
    die('Invalid or missing token');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $request = null;
    $isCorporate = false;
    
    // Helper closure to fetch by request_id
    $fetchById = function($table, $requestId) use ($db) {
        if ($table === 'corporate') {
            $sql = "
                SELECT 
                    sfrc.*,
                    s.name as student_name,
                    s.cms_id,
                    irf.organization_name as company_name,
                    irf.program,
                    irf.majors as department
                FROM supervisor_feedback_requests_corporate sfrc
                JOIN students s ON sfrc.student_id = s.id
                JOIN internship_registration_forms_corporate irf ON sfrc.registration_id = irf.id
                WHERE sfrc.id = ?
            ";
        } else {
            $sql = "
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
            ";
        }
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$requestId]);
        return $stmt->fetch();
    };
    
    // Helper closure to fetch by token
    $fetchByToken = function($table, $tokenValue) use ($db) {
        if ($table === 'corporate') {
            $sql = "
                SELECT 
                    sfrc.*,
                    s.name as student_name,
                    s.cms_id,
                    irf.organization_name as company_name,
                    irf.program,
                    irf.majors as department
                FROM supervisor_feedback_requests_corporate sfrc
                JOIN students s ON sfrc.student_id = s.id
                JOIN internship_registration_forms_corporate irf ON sfrc.registration_id = irf.id
                WHERE sfrc.unique_token = ? AND sfrc.status IN ('sent', 'pending') AND (sfrc.expires_at IS NULL OR sfrc.expires_at > NOW())
            ";
        } else {
            $sql = "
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
                WHERE sfr.unique_token = ? AND sfr.status IN ('sent', 'pending') AND (sfr.expires_at IS NULL OR sfr.expires_at > NOW())
            ";
        }
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$tokenValue]);
        return $stmt->fetch();
    };
    
    // Attempt lookup by request_id first if provided
    if ($requestIdParam) {
        $request = $fetchById('corporate', $requestIdParam);
        if ($request) {
            $isCorporate = true;
        } else {
            $request = $fetchById('social', $requestIdParam);
        }
        
        if ($request) {
            $storedToken = trim($request['unique_token'] ?? '');
            if ($storedToken && $token && !hash_equals($storedToken, $token)) {
                error_log("form.php: Token mismatch for request_id {$requestIdParam}. Stored: {$storedToken}, Provided: {$token}. Using stored token.");
                $token = $storedToken;
            } elseif (!$token && $storedToken) {
                $token = $storedToken;
            } elseif ($token && !$storedToken) {
                error_log("form.php: Request {$requestIdParam} has empty stored token.");
            }
        }
    }
    
    // If not found by ID, fall back to token search
    if (!$request) {
        $request = $fetchByToken('corporate', $token);
        if ($request) {
            $isCorporate = true;
        } else {
            $request = $fetchByToken('social', $token);
        }
    }
    
    if (!$request) {
        // Try to find token without status restriction to provide better error message
        $checkStmt = $db->prepare("SELECT id, status, expires_at, unique_token FROM supervisor_feedback_requests WHERE unique_token = ?");
        $checkStmt->execute([$token]);
        $tokenCheck = $checkStmt->fetch();
        
        if ($tokenCheck) {
            // Log for debugging
            error_log("Token found but not accessible. Status: " . $tokenCheck['status'] . ", Expires: " . ($tokenCheck['expires_at'] ?? 'NULL'));
            
            if ($tokenCheck['status'] === 'completed') {
                die('This feedback form has already been submitted.');
            } elseif ($tokenCheck['expires_at'] && strtotime($tokenCheck['expires_at']) < time()) {
                die('This feedback form link has expired. Please contact the administrator for a new link.');
            } elseif ($tokenCheck['status'] === 'sent' || $tokenCheck['status'] === 'pending') {
                // Token exists with valid status but query didn't find it - might be JOIN issue
                // Try direct query without JOINs
                $directStmt = $db->prepare("SELECT * FROM supervisor_feedback_requests WHERE unique_token = ? AND status IN ('sent', 'pending')");
                $directStmt->execute([$token]);
                $directRequest = $directStmt->fetch();
                
                if ($directRequest) {
                    // Get student and registration info separately
                    $studentStmt = $db->prepare("SELECT name, cms_id FROM students WHERE id = ?");
                    $studentStmt->execute([$directRequest['student_id']]);
                    $student = $studentStmt->fetch();
                    
                    $regStmt = $db->prepare("SELECT organization_name, program, majors FROM internship_registration_forms WHERE id = ?");
                    $regStmt->execute([$directRequest['registration_id']]);
                    $registration = $regStmt->fetch();
                    
                    if ($student && $registration) {
                        $request = array_merge($directRequest, [
                            'student_name' => $student['name'],
                            'cms_id' => $student['cms_id'],
                            'company_name' => $registration['organization_name'],
                            'program' => $registration['program'],
                            'department' => $registration['majors']
                        ]);
                        $isCorporate = false;
                    } else {
                        die('This feedback form is not available. Missing student or registration data.');
                    }
                } else {
                    die('This feedback form is not available. Status: ' . $tokenCheck['status']);
                }
            } else {
                die('This feedback form is not available. Status: ' . $tokenCheck['status']);
            }
        } else {
            // Check corporate table too
            $checkStmt = $db->prepare("SELECT id, status, expires_at FROM supervisor_feedback_requests_corporate WHERE unique_token = ?");
            $checkStmt->execute([$token]);
            $tokenCheck = $checkStmt->fetch();
            
            if ($tokenCheck) {
                if ($tokenCheck['status'] === 'completed') {
                    die('This feedback form has already been submitted.');
                } elseif ($tokenCheck['expires_at'] && strtotime($tokenCheck['expires_at']) < time()) {
                    die('This feedback form link has expired. Please contact the administrator for a new link.');
                } else {
                    die('This feedback form is not available. Status: ' . $tokenCheck['status']);
                }
            } else {
                die('Invalid or expired token');
            }
        }
    }
    
    // Check if already submitted
    if ($isCorporate) {
        $checkStmt = $db->prepare("SELECT id FROM supervisor_feedback_responses_corporate WHERE request_id = ?");
    } else {
        $checkStmt = $db->prepare("SELECT id FROM supervisor_feedback_responses WHERE request_id = ?");
    }
    $checkStmt->execute([$request['id']]);
    if ($checkStmt->fetch()) {
        die('Feedback form already submitted');
    }
    
    $formType = $request['form_type'];
    
} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $requiredFields = ['supervisor_name', 'supervisor_designation', 'intern_position', 'comments'];
        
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
            'supervisor_designation' => $_POST['supervisor_designation'],
            'company_name' => $request['company_name'],
            'intern_position' => $_POST['intern_position'],
            'form_type' => $formType,
            'comments' => $_POST['comments'],
            'recommendations' => $_POST['recommendations'] ?? '',
            'overall_performance' => $_POST['overall_performance'] ?? null
        ];
        
        // Add form-specific fields
        if ($formType === 'electrical') {
            $eeFields = [
                'ee_knowledge_fundamentals', 'ee_problem_solving', 'ee_design_ability',
                'ee_investigation', 'ee_hardware_software', 'ee_social_impact',
                'ee_sustainability', 'ee_ethics', 'ee_teamwork', 'ee_communication',
                'ee_project_management', 'ee_learning_development'
            ];
            
            foreach ($eeFields as $field) {
                $responseData[$field] = $_POST[$field] ?? null;
            }
            
        } elseif ($formType === 'computer_systems') {
            $cseFields = [
                'cse_knowledge_fundamentals', 'cse_problem_solving', 'cse_design_ability',
                'cse_investigation', 'cse_hardware_software', 'cse_social_impact',
                'cse_sustainability', 'cse_ethics', 'cse_teamwork', 'cse_communication',
                'cse_project_management', 'cse_learning_development'
            ];
            
            foreach ($cseFields as $field) {
                $responseData[$field] = $_POST[$field] ?? null;
            }
            
        } elseif ($formType === 'social') {
            // Social and Community Engagement form fields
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
        } elseif ($formType === 'general') {
            $generalFields = [
                'general_attendance', 'general_punctuality', 'general_dress', 'general_attitude',
                'general_criticism', 'general_questions', 'general_motivation', 'general_ethics',
                'general_knowledge', 'general_verbal_communication', 'general_written_communication',
                'general_analytical_skills', 'general_technical_skills', 'general_deadlines',
                'general_initiative', 'general_priorities'
            ];
            
            foreach ($generalFields as $field) {
                $responseData[$field] = $_POST[$field] ?? null;
            }
        }
        
        // Insert response into correct table
        $columns = array_keys($responseData);
        $placeholders = array_fill(0, count($columns), '?');
        $values = array_values($responseData);
        
        if ($isCorporate) {
            $sql = "INSERT INTO supervisor_feedback_responses_corporate (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $updateSql = "UPDATE supervisor_feedback_requests_corporate SET status = 'completed', completed_at = NOW() WHERE id = ?";
        } else {
            $sql = "INSERT INTO supervisor_feedback_responses (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $updateSql = "UPDATE supervisor_feedback_requests SET status = 'completed', completed_at = NOW() WHERE id = ?";
        }
        
        $stmt = $db->prepare($sql);
        $stmt->execute($values);
        
        // Update request status
        $updateStmt = $db->prepare($updateSql);
        $updateStmt->execute([$request['id']]);
        
        $success = true;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internship Feedback Form - Sukkur IBA University</title>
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
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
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
                    <h1><i class="fas fa-comments"></i> Internship Feedback Survey</h1>
                    <p>Sukkur IBA University</p>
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
                        <div class="form-group">
                            <label class="form-label">Supervisor Name <span class="required">*</span></label>
                            <input type="text" class="form-control" name="supervisor_name" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Supervisor Designation <span class="required">*</span></label>
                            <input type="text" class="form-control" name="supervisor_designation" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Intern Position/Assignments <span class="required">*</span></label>
                            <input type="text" class="form-control" name="intern_position" required>
                        </div>
                        
                        <?php if ($formType === 'electrical'): ?>
                            <div class="form-title">Electrical Engineering Assessment</div>
                            
                            <?php
                            $eeQuestions = [
                                'ee_knowledge_fundamentals' => 'Possess required amount of knowledge of electrical engineering fundamentals and have demonstrated appropriated technical skills required',
                                'ee_problem_solving' => 'Have Demonstrated problem solving skills',
                                'ee_design_ability' => 'Possess the ability to design a system component or process',
                                'ee_investigation' => 'Possess the ability to investigate the complex engineering problems to derive valid conclusions',
                                'ee_hardware_software' => 'Have demonstrated the appropriate use of electrical engineering hardware and software tools',
                                'ee_social_impact' => 'Have an appreciation for the impact of engineering solutions to the society',
                                'ee_sustainability' => 'Have an appreciation of sustainable echo friendly solutions',
                                'ee_ethics' => 'Practices work ethics and professionalism',
                                'ee_teamwork' => 'Works comfortably is a team and as an individual',
                                'ee_communication' => 'Possess effective verbal and written communication skills',
                                'ee_project_management' => 'Able to manage the project assigned successfully',
                                'ee_learning_development' => 'Interest in learning and professional development'
                            ];
                            
                            foreach ($eeQuestions as $field => $question):
                            ?>
                                <div class="form-group">
                                    <label class="form-label"><?= htmlspecialchars($question) ?> <span class="required">*</span></label>
                                    <div class="rating-group">
                                        <?php foreach (['Excellent', 'Very Good', 'Good', 'Average', 'Poor'] as $rating): ?>
                                            <label class="rating-option">
                                                <input type="radio" name="<?= $field ?>" value="<?= $rating ?>" required>
                                                <?= $rating ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                        <?php elseif ($formType === 'social'): ?>
                            <div class="form-title">Social and Community Engagement Assessment</div>
                            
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
                            
                        <?php elseif ($formType === 'computer_systems'): ?>
                            <div class="form-title">Computer Systems Engineering Assessment</div>
                            
                            <?php
                            $cseQuestions = [
                                'cse_knowledge_fundamentals' => 'Possess required amount of knowledge of engineering fundamentals and have demonstrated appropriate technical skills required',
                                'cse_problem_solving' => 'Have demonstrated problem solving skills',
                                'cse_design_ability' => 'Possess the ability to design a system/software component or process',
                                'cse_investigation' => 'Possess the ability to investigate the complex engineering problems to derive valid conclusions',
                                'cse_hardware_software' => 'Have demonstrated the appropriate use of engineering hardware and software tools',
                                'cse_social_impact' => 'Have an appreciation for the impact of engineering solutions to the society',
                                'cse_sustainability' => 'Have an appreciation of sustainable echo friendly solutions',
                                'cse_ethics' => 'Practices work ethics and professionalism',
                                'cse_teamwork' => 'Works comfortably in a team and as an individual',
                                'cse_communication' => 'Possess effective verbal and written communication skills',
                                'cse_project_management' => 'Able to manage the projects assigned successfully',
                                'cse_learning_development' => 'Interest in learning and professional development'
                            ];
                            
                            foreach ($cseQuestions as $field => $question):
                            ?>
                                <div class="form-group">
                                    <label class="form-label"><?= htmlspecialchars($question) ?> <span class="required">*</span></label>
                                    <div class="rating-group">
                                        <?php foreach (['Excellent', 'Very Good', 'Good', 'Average', 'Poor'] as $rating): ?>
                                            <label class="rating-option">
                                                <input type="radio" name="<?= $field ?>" value="<?= $rating ?>" required>
                                                <?= $rating ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                        <?php else: // General form ?>
                            <div class="form-title">General Workplace Performance</div>
                            
                            <?php
                            $generalQuestions = [
                                'general_attendance' => 'Attendance',
                                'general_punctuality' => 'Punctuality',
                                'general_dress' => 'Appropriate dress',
                                'general_attitude' => 'Attitude',
                                'general_criticism' => 'Acceptance of criticism',
                                'general_questions' => 'Asks appropriate questions',
                                'general_motivation' => 'Self-motivated',
                                'general_ethics' => 'Practices ethical behavior'
                            ];
                            
                            foreach ($generalQuestions as $field => $question):
                            ?>
                                <div class="form-group">
                                    <label class="form-label"><?= htmlspecialchars($question) ?> <span class="required">*</span></label>
                                    <div class="rating-group">
                                        <?php foreach (['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'] as $rating): ?>
                                            <label class="rating-option">
                                                <input type="radio" name="<?= $field ?>" value="<?= $rating ?>" required>
                                                <?= $rating ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="form-title">Specific Job Assignment Performance</div>
                            
                            <?php
                            $jobQuestions = [
                                'general_knowledge' => 'Sufficient knowledge to perform tasks',
                                'general_verbal_communication' => 'Verbal communication skills',
                                'general_written_communication' => 'Written communication skills',
                                'general_analytical_skills' => 'Analytical skills – analyses problems and takes appropriate action',
                                'general_technical_skills' => 'Uses technical skills required for the position',
                                'general_deadlines' => 'Meets deadlines',
                                'general_initiative' => 'Takes initiative to get a job done, including overcoming obstacles',
                                'general_priorities' => 'Sets priorities'
                            ];
                            
                            foreach ($jobQuestions as $field => $question):
                            ?>
                                <div class="form-group">
                                    <label class="form-label"><?= htmlspecialchars($question) ?> <span class="required">*</span></label>
                                    <div class="rating-group">
                                        <?php foreach (['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'] as $rating): ?>
                                            <label class="rating-option">
                                                <input type="radio" name="<?= $field ?>" value="<?= $rating ?>" required>
                                                <?= $rating ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="form-group">
                                <label class="form-label">How would you assess the intern's overall performance? <span class="required">*</span></label>
                                <div class="rating-group">
                                    <?php foreach (['Unsatisfactory', 'Below Average', 'Satisfactory', 'Above Average', 'Outstanding'] as $rating): ?>
                                        <label class="rating-option">
                                            <input type="radio" name="overall_performance" value="<?= $rating ?>" required>
                                            <?= $rating ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">What would you recommend to make this student better prepared for the workplace? <span class="required">*</span></label>
                                <textarea class="form-control" name="recommendations" rows="4" required></textarea>
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label class="form-label">Your Comments <span class="required">*</span></label>
                            <textarea class="form-control" name="comments" rows="4" required placeholder="Please provide any additional comments about the intern's performance..."></textarea>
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
