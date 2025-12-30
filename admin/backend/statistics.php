<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Decode token to get user ID
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    
    $userId = $tokenParts[0];
    $userEmail = $tokenParts[1];
    
    // Get user data
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    // Get dashboard statistics
    $stats = [];
    
    // Total students
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM students");
        $stmt->execute();
        $stats['totalStudents'] = $stmt->fetch()['total'];
    } catch (Exception $e) {
        error_log("Statistics totalStudents error: " . $e->getMessage());
        $stats['totalStudents'] = 0;
    }
    
    // Total companies
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM companies");
        $stmt->execute();
        $stats['totalCompanies'] = $stmt->fetch()['total'];
    } catch (Exception $e) {
        $stats['totalCompanies'] = 0;
    }
    
    // Internship stats - only count active internships with future deadlines
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internships WHERE status = 'active' AND application_deadline >= CURDATE()");
        $stmt->execute();
        $stats['internships']['approved'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internships WHERE status = 'pending'");
        $stmt->execute();
        $stats['internships']['pending'] = $stmt->fetch()['total'];
        
        // Pending approval of company internships (internships posted by companies with status = 'pending')
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internships WHERE status = 'pending' AND company_id IS NOT NULL");
        $stmt->execute();
        $stats['pendingCompanyInternships'] = $stmt->fetch()['total'];
    } catch (Exception $e) {
        $stats['internships'] = ['approved' => 0, 'pending' => 0];
        $stats['pendingCompanyInternships'] = 0;
    }

    // Registration forms stats (Social)
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internship_registration_forms WHERE status = 'completed'");
        $stmt->execute();
        $stats['registrations']['completed'] = $stmt->fetch()['total'];

        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internship_registration_forms WHERE status = 'pending'");
        $stmt->execute();
        $pendingSocialCount = $stmt->fetch()['total'];
        $stats['registrations']['pending'] = $pendingSocialCount;
        $stats['pendingRegistrationsSocial'] = $pendingSocialCount;
    } catch (Exception $e) {
        error_log("Statistics registrations error: " . $e->getMessage());
        $stats['registrations'] = ['completed' => 0, 'pending' => 0];
        $stats['pendingRegistrationsSocial'] = 0;
    }
    
    // Corporate registration forms stats
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internship_registration_forms_corporate WHERE status = 'pending'");
        $stmt->execute();
        $pendingCorporateCount = $stmt->fetch()['total'];
        $stats['corporateRegistrations']['pending'] = $pendingCorporateCount;
        $stats['pendingRegistrationsCorporate'] = $pendingCorporateCount;
        
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internship_registration_forms_corporate WHERE status = 'approved'");
        $stmt->execute();
        $stats['corporateRegistrations']['approved'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internship_registration_forms_corporate WHERE status = 'rejected'");
        $stmt->execute();
        $stats['corporateRegistrations']['rejected'] = $stmt->fetch()['total'];
    } catch (Exception $e) {
        $stats['corporateRegistrations'] = [
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0
        ];
        $stats['pendingRegistrationsCorporate'] = 0;
    }
    
    // Complete Corporate Internship: Corporate internships with approved certificate AND completed feedback
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) as total
            FROM internship_registration_forms_corporate irf
            INNER JOIN student_certificates_corporate sc ON irf.id = sc.registration_id
            INNER JOIN supervisor_feedback_requests_corporate sfrc ON irf.id = sfrc.registration_id
            INNER JOIN supervisor_feedback_responses_corporate sfrcr ON sfrc.id = sfrcr.request_id
            WHERE irf.status = 'approved'
            AND sc.status = 'approved'
            AND sfrc.status = 'completed'
            AND sfrcr.id IS NOT NULL
        ");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['completedCorporateInternships'] = $result ? (int)$result['total'] : 0;
    } catch (Exception $e) { 
        error_log("Error calculating completed corporate internships: " . $e->getMessage());
        $stats['completedCorporateInternships'] = 0; 
    }
    
    // Pending Certificate Approval Corporate
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM student_certificates_corporate WHERE status = 'pending'");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['pendingCertificatesCorporate'] = $result ? (int)$result['total'] : 0;
    } catch (Exception $e) { 
        $stats['pendingCertificatesCorporate'] = 0; 
    }
    
    // Pending Certificate Social
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM student_certificates WHERE status = 'pending'");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['pendingCertificatesSocial'] = $result ? (int)$result['total'] : 0;
    } catch (Exception $e) { 
        $stats['pendingCertificatesSocial'] = 0; 
    }

    // Completed internships by end_date (approved registrations where end_date passed)
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM internship_registration_forms WHERE status = 'approved' AND end_date IS NOT NULL AND end_date < CURDATE()");
        $stmt->execute();
        $stats['internships']['completed_by_end_date'] = $stmt->fetch()['total'];
    } catch (Exception $e) { 
        $stats['internships']['completed_by_end_date'] = 0; 
    }

    // Fully completed internships (certificate approved + supervisor feedback received) - Social
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) as total
            FROM internship_registration_forms irf
            INNER JOIN student_certificates sc ON irf.id = sc.registration_id
            INNER JOIN supervisor_feedback_requests sfr ON irf.id = sfr.registration_id
            INNER JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
            WHERE irf.status = 'approved'
            AND sc.status = 'approved'
            AND sfr.status = 'completed'
            AND sfrr.id IS NOT NULL
        ");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['internships']['fully_completed'] = $result ? (int)$result['total'] : 0;
        $stats['completedSocialInternships'] = $stats['internships']['fully_completed'];
    } catch (Exception $e) { 
        $stats['internships']['fully_completed'] = 0;
        $stats['completedSocialInternships'] = 0;
    }

    // Problem reports (wrapped in try/catch in case table does not exist in some deployments)
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports WHERE status = 'pending'");
        $stmt->execute();
        $stats['problems']['pending'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports WHERE status = 'approved'");
        $stmt->execute();
        $stats['problems']['approved'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports WHERE status = 'rejected'");
        $stmt->execute();
        $stats['problems']['rejected'] = $stmt->fetch()['total'];
    } catch (Exception $e) {
        // If the table is missing, default counts to 0 so dashboard still works
        error_log('Problem reports stats error: ' . $e->getMessage());
        $stats['problems'] = [
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0
        ];
    }

    // Certificates - counts for dashboard quick stats (also populate nested structure for compatibility)
    try {
        // Use the values we already calculated above
        $stats['certificates']['pending'] = $stats['pendingCertificatesSocial'] ?? 0;
        
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM student_certificates WHERE status = 'approved'");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['certificates']['approved'] = $result ? (int)$result['total'] : 0;

        $stmt = $db->prepare("SELECT COUNT(*) as total FROM student_certificates WHERE status = 'rejected'");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['certificates']['rejected'] = $result ? (int)$result['total'] : 0;

        $stmt = $db->prepare("SELECT COUNT(*) as total FROM student_certificates");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['certificates']['total'] = $result ? (int)$result['total'] : 0;
    } catch (Exception $e) {
        // tables may not exist yet
        $stats['certificates'] = [
            'pending' => $stats['pendingCertificatesSocial'] ?? 0,
            'approved' => 0,
            'rejected' => 0,
            'total' => 0
        ];
    }
    
    // Get recent internships - only show active ones with future deadlines
    $recentInternships = [];
    try {
        $stmt = $db->prepare("
            SELECT i.*, i.company_name 
            FROM internships i 
            WHERE i.status = 'active' AND i.application_deadline >= CURDATE()
            ORDER BY i.created_at DESC 
            LIMIT 10
        ");
        $stmt->execute();
        $recentInternships = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Statistics recentInternships error: " . $e->getMessage());
        $recentInternships = [];
    }
    
    // Get recent registration forms
    $recentRegistrations = [];
    try {
        $stmt = $db->prepare("
            SELECT rf.id, rf.student_id, rf.status, rf.organization_name, rf.created_at,
                   s.name as student_name
            FROM internship_registration_forms rf
            JOIN students s ON rf.student_id = s.id
            ORDER BY rf.created_at DESC 
            LIMIT 10
        ");
        $stmt->execute();
        $recentRegistrations = $stmt->fetchAll();
    } catch (Exception $e) { 
        error_log("Statistics recentRegistrations error: " . $e->getMessage());
    }

    // Get recent problem reports
    $recentProblemReports = [];
    try {
        $stmt = $db->prepare("
            SELECT pr.id, pr.status, pr.problem_title, pr.created_at,
                   s.name as student_name
            FROM problem_reports pr
            JOIN students s ON pr.student_id = s.id
            ORDER BY pr.created_at DESC 
            LIMIT 10
        ");
        $stmt->execute();
        $recentProblemReports = $stmt->fetchAll();
    } catch (Exception $e) { 
        error_log("Statistics recentProblemReports error: " . $e->getMessage());
    }
    
    // Get monthly statistics for charts - only active internships
    $monthlyStats = [];
    try {
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM internships WHERE DATE_FORMAT(created_at, '%Y-%m') = ? AND status = 'active' AND application_deadline >= CURDATE()");
            $stmt->execute([$month]);
            $monthlyStats[] = [
                'month' => date('M Y', strtotime("-$i months")),
                'total' => $stmt->fetch()['total']
            ];
        }
    } catch (Exception $e) {
        error_log("Statistics monthlyStats error: " . $e->getMessage());
        $monthlyStats = [];
    }
    
    // Department counts for quick stats panel - only active internships
    $departmentCounts = [];
    try {
        $stmt = $db->prepare("SELECT department, COUNT(*) as total FROM internships WHERE department IS NOT NULL AND department <> '' AND status = 'active' AND application_deadline >= CURDATE() GROUP BY department ORDER BY department ASC");
        $stmt->execute();
        $departmentCounts = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Statistics departmentCounts error: " . $e->getMessage());
        $departmentCounts = [];
    }
    
    // Continue internships: Students who have submitted registration forms (approved/pending) but NOT completed
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM internship_registration_forms irf
            WHERE irf.status IN ('approved', 'pending')
            AND irf.id NOT IN (
                SELECT DISTINCT sc.registration_id 
                FROM student_certificates sc 
                WHERE sc.status = 'approved' 
                AND sc.registration_id IS NOT NULL
            )
        ");
        $stmt->execute();
        $stats['continueInternships'] = $stmt->fetch()['total'];
    } catch (Exception $e) {
        error_log("Statistics continueInternships error: " . $e->getMessage());
        $stats['continueInternships'] = 0;
    }
    
    // Pending students for internship: Students who are registered but haven't submitted registration forms
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM students s 
            WHERE s.id NOT IN (
                SELECT DISTINCT student_id 
                FROM internship_registration_forms 
                WHERE student_id IS NOT NULL
            )
        ");
        $stmt->execute();
        $stats['pendingStudentsForInternship'] = $stmt->fetch()['total'];
    } catch (Exception $e) {
        error_log("Statistics pendingStudentsForInternship error: " . $e->getMessage());
        $stats['pendingStudentsForInternship'] = 0;
    }
    
    send_json_response([
        'success' => true,
        'data' => [
            'stats' => $stats,
            'recentInternships' => $recentInternships,
            'recentRegistrations' => $recentRegistrations,
            'recentProblemReports' => $recentProblemReports,
            'monthlyStats' => $monthlyStats,
            'departmentCounts' => $departmentCounts,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email']
            ]
        ]
    ]);
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>