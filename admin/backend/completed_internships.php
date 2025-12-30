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
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'list';
        
        if ($action === 'list') {
            // Check if required tables exist first
            $requiredTables = ['internship_registration_forms', 'students', 'student_certificates'];
            $allTablesExist = true;
            foreach ($requiredTables as $table) {
                try {
                    $checkStmt = $db->prepare("SHOW TABLES LIKE ?");
                    $checkStmt->execute([$table]);
                    if ($checkStmt->rowCount() === 0) {
                        $allTablesExist = false;
                        break;
                    }
                } catch (Exception $e) {
                    error_log("Table check error for $table: " . $e->getMessage());
                    $allTablesExist = false;
                    break;
                }
            }
            
            if (!$allTablesExist) {
                send_json_response([
                    'success' => true,
                    'data' => [
                        'completed_internships' => [],
                        'total_count' => 0
                    ]
                ]);
                return;
            }
            
            // Get completed internships (certificate approved + supervisor feedback received)
            // Use LEFT JOINs to handle missing feedback tables gracefully
            $completedInternships = [];
            try {
                // First check if supervisor_feedback tables exist
                $feedbackTablesExist = true;
                try {
                    $checkStmt = $db->prepare("SHOW TABLES LIKE 'supervisor_feedback_requests'");
                    $checkStmt->execute();
                    if ($checkStmt->rowCount() === 0) {
                        $feedbackTablesExist = false;
                    }
                } catch (Exception $e) {
                    $feedbackTablesExist = false;
                }
                
                if ($feedbackTablesExist) {
                    $query = "
                        SELECT 
                            irf.id as registration_id,
                            irf.student_id,
                            s.name as student_name,
                            s.cms_id,
                            s.email as student_email,
                            irf.organization_name as company_name,
                            irf.contact_person_name as supervisor_name,
                            irf.contact_person_email as supervisor_email,
                            irf.start_date,
                            irf.end_date,
                            irf.program,
                            irf.majors,
                            irf.number_of_internship,
                            sc.id as certificate_id,
                            sc.certificate_type,
                            sc.file_name as certificate_file,
                            sc.file_path as certificate_path,
                            sc.upload_date as certificate_upload_date,
                            sc.status as certificate_status,
                            sc.reviewed_by as certificate_reviewed_by,
                            sc.reviewed_at as certificate_reviewed_at,
                            sfr.id as feedback_request_id,
                            sfr.status as feedback_request_status,
                            sfr.completed_at as feedback_completed_at,
                            sfr.form_type as feedback_form_type,
                            sfrr.id as feedback_response_id,
                            sfrr.overall_performance,
                            sfrr.comments as feedback_comments,
                            sfrr.submitted_at as feedback_submitted_at,
                            a.name as certificate_reviewer_name
                        FROM internship_registration_forms irf
                        INNER JOIN students s ON irf.student_id = s.id
                        INNER JOIN student_certificates sc ON irf.id = sc.registration_id
                        LEFT JOIN supervisor_feedback_requests sfr ON irf.id = sfr.registration_id
                        LEFT JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                        LEFT JOIN admin a ON sc.reviewed_by = a.id
                        WHERE irf.status = 'approved'
                        AND sc.status = 'approved'
                        AND (sfr.id IS NULL OR (sfr.status = 'completed' AND sfrr.id IS NOT NULL))
                        ORDER BY COALESCE(sfrr.submitted_at, sc.reviewed_at, sc.upload_date) DESC
                    ";
                } else {
                    // Fallback query without feedback tables
                    $query = "
                        SELECT 
                            irf.id as registration_id,
                            irf.student_id,
                            s.name as student_name,
                            s.cms_id,
                            s.email as student_email,
                            irf.organization_name as company_name,
                            irf.contact_person_name as supervisor_name,
                            irf.contact_person_email as supervisor_email,
                            irf.start_date,
                            irf.end_date,
                            irf.program,
                            irf.majors,
                            irf.number_of_internship,
                            sc.id as certificate_id,
                            sc.certificate_type,
                            sc.file_name as certificate_file,
                            sc.file_path as certificate_path,
                            sc.upload_date as certificate_upload_date,
                            sc.status as certificate_status,
                            sc.reviewed_by as certificate_reviewed_by,
                            sc.reviewed_at as certificate_reviewed_at,
                            NULL as feedback_request_id,
                            NULL as feedback_request_status,
                            NULL as feedback_completed_at,
                            NULL as feedback_form_type,
                            NULL as feedback_response_id,
                            NULL as overall_performance,
                            NULL as feedback_comments,
                            NULL as feedback_submitted_at,
                            a.name as certificate_reviewer_name
                        FROM internship_registration_forms irf
                        INNER JOIN students s ON irf.student_id = s.id
                        INNER JOIN student_certificates sc ON irf.id = sc.registration_id
                        LEFT JOIN admin a ON sc.reviewed_by = a.id
                        WHERE irf.status = 'approved'
                        AND sc.status = 'approved'
                        ORDER BY sc.reviewed_at DESC, sc.upload_date DESC
                    ";
                }
                
                $stmt = $db->prepare($query);
                $stmt->execute();
                $completedInternships = $stmt->fetchAll();
            } catch (Exception $e) {
                // If query fails, return empty array
                error_log("Completed internships query error: " . $e->getMessage());
                error_log("Query: " . ($query ?? 'N/A'));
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
                        'response_id' => $internship['feedback_response_id'],
                        'status' => $internship['feedback_request_status'],
                        'form_type' => $internship['feedback_form_type'],
                        'overall_performance' => $internship['overall_performance'],
                        'comments' => $internship['feedback_comments'],
                        'completed_at' => $internship['feedback_completed_at'],
                        'submitted_at' => $internship['feedback_submitted_at']
                    ],
                    'completion_date' => max(
                        $internship['certificate_reviewed_at'] ?? $internship['certificate_upload_date'],
                        $internship['feedback_submitted_at']
                    )
                ];
            }
            
            send_json_response([
                'success' => true,
                'data' => [
                    'completed_internships' => $formattedData,
                    'total_count' => count($formattedData)
                ]
            ]);
            
        } elseif ($action === 'statistics') {
            // Get statistics for completed internships
            $stats = [];
            
            // Total completed internships (with graceful handling of missing tables)
            try {
                $stmt = $db->prepare("
                    SELECT COUNT(*) as total
                    FROM internship_registration_forms irf
                    JOIN student_certificates sc ON irf.id = sc.registration_id
                    LEFT JOIN supervisor_feedback_requests sfr ON irf.id = sfr.registration_id
                    LEFT JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                    WHERE irf.status = 'approved'
                    AND sc.status = 'approved'
                    AND (sfr.id IS NULL OR (sfr.status = 'completed' AND sfrr.id IS NOT NULL))
                ");
                $stmt->execute();
                $stats['total_completed'] = $stmt->fetch()['total'];
            } catch (Exception $e) {
                error_log("Statistics query error: " . $e->getMessage());
                $stats['total_completed'] = 0;
            }
            
            // Completed this month
            try {
                $stmt = $db->prepare("
                    SELECT COUNT(*) as total
                    FROM internship_registration_forms irf
                    JOIN student_certificates sc ON irf.id = sc.registration_id
                    LEFT JOIN supervisor_feedback_requests sfr ON irf.id = sfr.registration_id
                    LEFT JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                    WHERE irf.status = 'approved'
                    AND sc.status = 'approved'
                    AND (sfr.id IS NULL OR (sfr.status = 'completed' AND sfrr.id IS NOT NULL))
                    AND MONTH(COALESCE(sfrr.submitted_at, sc.reviewed_at, sc.upload_date)) = MONTH(CURDATE())
                    AND YEAR(COALESCE(sfrr.submitted_at, sc.reviewed_at, sc.upload_date)) = YEAR(CURDATE())
                ");
                $stmt->execute();
                $stats['completed_this_month'] = $stmt->fetch()['total'];
            } catch (Exception $e) {
                $stats['completed_this_month'] = 0;
            }
            
            // Completed this year
            try {
                $stmt = $db->prepare("
                    SELECT COUNT(*) as total
                    FROM internship_registration_forms irf
                    JOIN student_certificates sc ON irf.id = sc.registration_id
                    LEFT JOIN supervisor_feedback_requests sfr ON irf.id = sfr.registration_id
                    LEFT JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                    WHERE irf.status = 'approved'
                    AND sc.status = 'approved'
                    AND (sfr.id IS NULL OR (sfr.status = 'completed' AND sfrr.id IS NOT NULL))
                    AND YEAR(COALESCE(sfrr.submitted_at, sc.reviewed_at, sc.upload_date)) = YEAR(CURDATE())
                ");
                $stmt->execute();
                $stats['completed_this_year'] = $stmt->fetch()['total'];
            } catch (Exception $e) {
                $stats['completed_this_year'] = 0;
            }
            
            // Performance distribution
            try {
                $stmt = $db->prepare("
                    SELECT 
                        COALESCE(sfrr.overall_performance, 'N/A') as overall_performance,
                        COUNT(*) as count
                    FROM internship_registration_forms irf
                    JOIN student_certificates sc ON irf.id = sc.registration_id
                    LEFT JOIN supervisor_feedback_requests sfr ON irf.id = sfr.registration_id
                    LEFT JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                    WHERE irf.status = 'approved'
                    AND sc.status = 'approved'
                    AND (sfr.id IS NULL OR (sfr.status = 'completed' AND sfrr.id IS NOT NULL))
                    GROUP BY COALESCE(sfrr.overall_performance, 'N/A')
                    ORDER BY overall_performance
                ");
                $stmt->execute();
                $performanceData = $stmt->fetchAll();
                
                $stats['performance_distribution'] = [];
                foreach ($performanceData as $perf) {
                    $stats['performance_distribution'][$perf['overall_performance']] = $perf['count'];
                }
            } catch (Exception $e) {
                $stats['performance_distribution'] = [];
            }
            
            // Program-wise completion
            try {
                $stmt = $db->prepare("
                    SELECT 
                        irf.program,
                        COUNT(*) as count
                    FROM internship_registration_forms irf
                    JOIN student_certificates sc ON irf.id = sc.registration_id
                    LEFT JOIN supervisor_feedback_requests sfr ON irf.id = sfr.registration_id
                    LEFT JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                    WHERE irf.status = 'approved'
                    AND sc.status = 'approved'
                    AND (sfr.id IS NULL OR (sfr.status = 'completed' AND sfrr.id IS NOT NULL))
                    GROUP BY irf.program
                    ORDER BY count DESC
                ");
                $stmt->execute();
                $programData = $stmt->fetchAll();
                
                $stats['program_completion'] = [];
                foreach ($programData as $prog) {
                    $stats['program_completion'][$prog['program']] = $prog['count'];
                }
            } catch (Exception $e) {
                $stats['program_completion'] = [];
            }
            
            send_json_response([
                'success' => true,
                'data' => ['statistics' => $stats]
            ]);
            
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
        
    } else {
        send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>