<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Decode token to get admin ID
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);

    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }

    $adminId = $tokenParts[0];
    $adminEmail = $tokenParts[1];

    // Verify admin
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$adminId, $adminEmail]);
    $admin = $stmt->fetch();

    if (!$admin) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    // Check if required tables exist
    $requiredTables = ['internship_registration_forms_corporate', 'students', 'student_certificates_corporate'];
    foreach ($requiredTables as $table) {
        try {
            $checkStmt = $db->prepare("SHOW TABLES LIKE ?");
            $checkStmt->execute([$table]);
            if ($checkStmt->rowCount() === 0) {
                send_json_response([
                    'success' => true,
                    'data' => [
                        'completed_internships' => [],
                        'total_count' => 0
                    ]
                ]);
            }
        } catch (Exception $e) {
            error_log("Completed corporate internships table check error for {$table}: " . $e->getMessage());
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';
        
        if ($action === 'list') {
            // Get completed corporate internships - must have BOTH approved certificate AND completed feedback
            // Use LEFT JOINs to handle missing feedback tables gracefully
            $query = "
                SELECT 
                    irf.id as registration_id,
                    irf.student_id,
                    irf.organization_name as company_name,
                    irf.start_date,
                    irf.end_date,
                    irf.program,
                    irf.majors,
                    irf.number_of_internship,
                    s.name as student_name,
                    s.cms_id,
                    s.email as student_email,
                    sc.id as certificate_id,
                    sc.certificate_type,
                    sc.file_name as certificate_file,
                    sc.file_path as certificate_path,
                    sc.upload_date as certificate_upload_date,
                    sc.status as certificate_status,
                    sc.reviewed_by as certificate_reviewed_by,
                    sc.reviewed_at as certificate_reviewed_at,
                    sfrc.id as feedback_request_id,
                    sfrc.supervisor_name,
                    sfrc.supervisor_email,
                    sfrc.status as feedback_status,
                    sfrc.sent_at as feedback_sent_at,
                    sfrc.completed_at as feedback_completed_at,
                    sfrcr.id as feedback_response_id,
                    sfrcr.overall_performance,
                    sfrcr.comments as feedback_comments,
                    sfrcr.submitted_at as feedback_submitted_at,
                    a.name as certificate_reviewer_name
                FROM internship_registration_forms_corporate irf
                JOIN students s ON irf.student_id = s.id
                JOIN student_certificates_corporate sc ON irf.id = sc.registration_id
                LEFT JOIN supervisor_feedback_requests_corporate sfrc ON irf.id = sfrc.registration_id
                LEFT JOIN supervisor_feedback_responses_corporate sfrcr ON sfrc.id = sfrcr.request_id
                LEFT JOIN admin a ON sc.reviewed_by = a.id
                WHERE irf.status = 'approved'
                AND sc.status = 'approved'
                AND (sfrc.id IS NULL OR (sfrc.status = 'completed' AND sfrcr.id IS NOT NULL))
                ORDER BY COALESCE(sfrcr.submitted_at, sc.reviewed_at, sc.upload_date) DESC
            ";
            
            try {
                $stmt = $db->prepare($query);
                $stmt->execute();
                $completedInternships = $stmt->fetchAll();
            } catch (Exception $e) {
                error_log("Completed corporate internships query error: " . $e->getMessage());
                $completedInternships = [];
            }
            
            // Format the data for frontend
            $formattedData = [];
            foreach ($completedInternships as $internship) {
                $formattedData[] = [
                    'registration_id' => $internship['registration_id'],
                    'student_id' => $internship['student_id'],
                    'student_name' => $internship['student_name'],
                    'cms_id' => $internship['cms_id'],
                    'student_email' => $internship['student_email'],
                    'company_name' => $internship['company_name'],
                    'supervisor_name' => $internship['supervisor_name'],
                    'supervisor_email' => $internship['supervisor_email'],
                    'start_date' => $internship['start_date'],
                    'end_date' => $internship['end_date'],
                    'program' => $internship['program'],
                    'majors' => $internship['majors'],
                    'number_of_internship' => $internship['number_of_internship'] ?? null,
                    'certificate' => [
                        'id' => $internship['certificate_id'],
                        'type' => $internship['certificate_type'],
                        'file_name' => $internship['certificate_file'],
                        'file_path' => $internship['certificate_path'],
                        'upload_date' => $internship['certificate_upload_date'],
                        'status' => $internship['certificate_status'],
                        'reviewed_by' => $internship['certificate_reviewed_by'],
                        'reviewed_at' => $internship['certificate_reviewed_at'],
                        'reviewer_name' => $internship['certificate_reviewer_name']
                    ],
                    'feedback' => [
                        'request_id' => $internship['feedback_request_id'],
                        'supervisor_name' => $internship['supervisor_name'],
                        'supervisor_email' => $internship['supervisor_email'],
                        'status' => $internship['feedback_status'],
                        'sent_at' => $internship['feedback_sent_at'],
                        'completed_at' => $internship['feedback_completed_at'],
                        'response_id' => $internship['feedback_response_id'],
                        'overall_performance' => $internship['overall_performance'],
                        'comments' => $internship['feedback_comments'],
                        'submitted_at' => $internship['feedback_submitted_at']
                    ],
                    'completion_date' => $internship['feedback_submitted_at'] ?? $internship['certificate_reviewed_at']
                ];
            }
            
            send_json_response([
                'success' => true,
                'data' => ['completed_internships' => $formattedData]
            ]);
            
        } elseif ($action === 'statistics') {
            // Get statistics for completed corporate internships
            $stats = [];
            
            try {
                // Total completed (both certificate approved AND feedback completed)
                // Use LEFT JOINs to handle missing feedback tables gracefully
                $stmt = $db->prepare("
                    SELECT COUNT(DISTINCT irf.id) as total
                    FROM internship_registration_forms_corporate irf
                    JOIN student_certificates_corporate sc ON irf.id = sc.registration_id
                    LEFT JOIN supervisor_feedback_requests_corporate sfrc ON irf.id = sfrc.registration_id
                    LEFT JOIN supervisor_feedback_responses_corporate sfrcr ON sfrc.id = sfrcr.request_id
                    WHERE irf.status = 'approved'
                    AND sc.status = 'approved'
                    AND (sfrc.id IS NULL OR (sfrc.status = 'completed' AND sfrcr.id IS NOT NULL))
                ");
                $stmt->execute();
                $stats['total'] = $stmt->fetch()['total'];
                
                // This month
                $stmt = $db->prepare("
                    SELECT COUNT(DISTINCT irf.id) as total
                    FROM internship_registration_forms_corporate irf
                    JOIN student_certificates_corporate sc ON irf.id = sc.registration_id
                    LEFT JOIN supervisor_feedback_requests_corporate sfrc ON irf.id = sfrc.registration_id
                    LEFT JOIN supervisor_feedback_responses_corporate sfrcr ON sfrc.id = sfrcr.request_id
                    WHERE irf.status = 'approved'
                    AND sc.status = 'approved'
                    AND (sfrc.id IS NULL OR (sfrc.status = 'completed' AND sfrcr.id IS NOT NULL))
                    AND MONTH(COALESCE(sfrcr.submitted_at, sc.reviewed_at, sc.upload_date)) = MONTH(CURRENT_DATE())
                    AND YEAR(COALESCE(sfrcr.submitted_at, sc.reviewed_at, sc.upload_date)) = YEAR(CURRENT_DATE())
                ");
                $stmt->execute();
                $stats['this_month'] = $stmt->fetch()['total'];
                
                // This year
                $stmt = $db->prepare("
                    SELECT COUNT(DISTINCT irf.id) as total
                    FROM internship_registration_forms_corporate irf
                    JOIN student_certificates_corporate sc ON irf.id = sc.registration_id
                    LEFT JOIN supervisor_feedback_requests_corporate sfrc ON irf.id = sfrc.registration_id
                    LEFT JOIN supervisor_feedback_responses_corporate sfrcr ON sfrc.id = sfrcr.request_id
                    WHERE irf.status = 'approved'
                    AND sc.status = 'approved'
                    AND (sfrc.id IS NULL OR (sfrc.status = 'completed' AND sfrcr.id IS NOT NULL))
                    AND YEAR(COALESCE(sfrcr.submitted_at, sc.reviewed_at, sc.upload_date)) = YEAR(CURRENT_DATE())
                ");
                $stmt->execute();
                $stats['this_year'] = $stmt->fetch()['total'];
            } catch (Exception $e) {
                error_log("Completed corporate internships statistics error: " . $e->getMessage());
                $stats = ['total' => 0, 'this_month' => 0, 'this_year' => 0];
            }
            
            send_json_response([
                'success' => true,
                'data' => ['statistics' => $stats]
            ]);
        }
        
    } else {
        send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>

