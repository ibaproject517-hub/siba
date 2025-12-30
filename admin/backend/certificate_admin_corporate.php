<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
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
    try {
        $checkStmt = $db->prepare("SHOW TABLES LIKE 'student_certificates_corporate'");
        $checkStmt->execute();
        if ($checkStmt->rowCount() === 0) {
            send_json_response([
                'success' => true,
                'data' => [
                    'certificates' => [],
                    'total' => 0
                ]
            ]);
        }
    } catch (Exception $e) {
        error_log("Corporate certificate admin table check error: " . $e->getMessage());
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        
        if ($action === 'list') {
            // Filters
            $major = $_GET['major'] ?? ($_GET['department'] ?? '');
            $majorsParam = $_GET['majors'] ?? null;
            $program = $_GET['program'] ?? '';
            $semester = $_GET['semester'] ?? '';
            $status = $_GET['status'] ?? '';
            $year = $_GET['year'] ?? ($_GET['start_year'] ?? '');
            $month = $_GET['month'] ?? '';
            $dateFrom = $_GET['start_date_from'] ?? ($_GET['date_from'] ?? '');
            $dateTo = $_GET['start_date_to'] ?? ($_GET['date_to'] ?? '');
            $dateFieldParam = strtolower($_GET['date_field'] ?? 'upload_date');

            // Map date field
            $dateField = 'sc.upload_date';
            if (in_array($dateFieldParam, ['upload_date','uploaded_at'])) {
                $dateField = 'sc.upload_date';
            } elseif ($dateFieldParam === 'start_date') {
                $dateField = 'irf.start_date';
            } elseif ($dateFieldParam === 'end_date') {
                $dateField = 'irf.end_date';
            }

            $whereConditions = [];
            $params = [];

            // Majors filter
            if ($majorsParam) {
                $majorsList = is_array($majorsParam) ? $majorsParam : array_filter(array_map('trim', explode(',', (string)$majorsParam)));
                $majorsList = array_values(array_filter($majorsList, function ($v) { return $v !== ''; }));
                if (!empty($majorsList)) {
                    $placeholders = implode(',', array_fill(0, count($majorsList), '?'));
                    $whereConditions[] = "irf.majors IN (" . $placeholders . ")";
                    $params = array_merge($params, $majorsList);
                }
            } elseif ($major) {
                $whereConditions[] = "irf.majors = ?";
                $params[] = $major;
            }

            if ($program) {
                $whereConditions[] = "irf.program = ?";
                $params[] = $program;
            }

            if ($semester) {
                $whereConditions[] = "irf.semester = ?";
                $params[] = $semester;
            }

            if ($status) {
                $whereConditions[] = "sc.status = ?";
                $params[] = $status;
            }

            if ($year) {
                $whereConditions[] = "(" . $dateField . " IS NOT NULL AND YEAR(" . $dateField . ") = ?)";
                $params[] = $year;
            }

            if ($month) {
                $monthMap = [
                    'january' => 1,'february' => 2,'march' => 3,'april' => 4,'may' => 5,'june' => 6,
                    'july' => 7,'august' => 8,'september' => 9,'october' => 10,'november' => 11,'december' => 12
                ];
                $monthVal = ctype_digit((string)$month) ? (int)$month : ($monthMap[strtolower($month)] ?? null);
                if ($monthVal && $monthVal >= 1 && $monthVal <= 12) {
                    $whereConditions[] = "(" . $dateField . " IS NOT NULL AND MONTH(" . $dateField . ") = ?)";
                    $params[] = $monthVal;
                }
            }

            if ($dateFrom) {
                $whereConditions[] = "(" . $dateField . " IS NOT NULL AND " . $dateField . " >= ?)";
                $params[] = $dateFrom;
            }

            if ($dateTo) {
                $whereConditions[] = "(" . $dateField . " IS NOT NULL AND " . $dateField . " <= ?)";
                $params[] = $dateTo;
            }

            $whereSql = '';
            if (!empty($whereConditions)) {
                $whereSql = 'WHERE ' . implode(' AND ', $whereConditions);
            }

            // Build query with filters
            $query = "
                SELECT 
                    sc.*,
                    s.name as student_name,
                    s.cms_id,
                    irf.organization_name as company_name,
                    irf.majors as department,
                    irf.start_date,
                    irf.end_date,
                    irf.number_of_internship,
                    a.name as reviewed_by_name
                FROM student_certificates_corporate sc
                JOIN students s ON sc.student_id = s.id
                JOIN internship_registration_forms_corporate irf ON sc.registration_id = irf.id
                LEFT JOIN admin a ON sc.reviewed_by = a.id
                $whereSql
                ORDER BY sc.upload_date DESC
            ";

            try {
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $certificates = $stmt->fetchAll();
            } catch (Exception $e) {
                error_log("Corporate certificate admin query error: " . $e->getMessage());
                $certificates = [];
            }

            send_json_response([
                'success' => true,
                'data' => ['certificates' => $certificates]
            ]);
            
        } elseif ($action === 'statistics') {
            // Get certificate statistics
            $stats = [];
            
            try {
                // Total certificates
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM student_certificates_corporate");
                $stmt->execute();
                $stats['total'] = $stmt->fetch()['total'];
                
                // Pending certificates
                $stmt = $db->prepare("SELECT COUNT(*) as pending FROM student_certificates_corporate WHERE status = 'pending'");
                $stmt->execute();
                $stats['pending'] = $stmt->fetch()['pending'];
                
                // Approved certificates
                $stmt = $db->prepare("SELECT COUNT(*) as approved FROM student_certificates_corporate WHERE status = 'approved'");
                $stmt->execute();
                $stats['approved'] = $stmt->fetch()['approved'];
                
                // Rejected certificates
                $stmt = $db->prepare("SELECT COUNT(*) as rejected FROM student_certificates_corporate WHERE status = 'rejected'");
                $stmt->execute();
                $stats['rejected'] = $stmt->fetch()['rejected'];
            } catch (Exception $e) {
                error_log("Corporate certificate admin statistics error: " . $e->getMessage());
                $stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
            }
            
            send_json_response([
                'success' => true,
                'data' => ['statistics' => $stats]
            ]);
            
        } elseif ($action === 'view') {
            $certificateId = $_GET['id'] ?? null;
            
            if (!$certificateId) {
                send_json_response(['success' => false, 'message' => 'Certificate ID is required'], 400);
            }
            
            // Get certificate details
            $stmt = $db->prepare("
                SELECT sc.*, s.name as student_name, irf.organization_name as company_name
                FROM student_certificates_corporate sc
                JOIN students s ON sc.student_id = s.id
                JOIN internship_registration_forms_corporate irf ON sc.registration_id = irf.id
                WHERE sc.id = ?
            ");
            $stmt->execute([$certificateId]);
            $certificate = $stmt->fetch();
            
            if (!$certificate) {
                send_json_response(['success' => false, 'message' => 'Certificate not found'], 404);
            }
            
            // Generate file URL
            // Build file URL dynamically so it works on any host/path.
            // Go three levels up from /admin/backend to get the project root (same approach as feedback_service_corporate.php)
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '/admin/backend/certificate_admin_corporate.php';
            $basePath = dirname(dirname(dirname($scriptPath))); // /admin/backend -> /admin -> /
            $basePath = rtrim($basePath, '/\\');
            if (empty($basePath) || $basePath === '.') {
                $basePath = '';
            }
            $fileUrl = $scheme . $host . $basePath . '/' . ltrim($certificate['file_path'], '/');
            
            send_json_response([
                'success' => true,
                'data' => [
                    'certificate' => $certificate,
                    'file_url' => $fileUrl
                ]
            ]);
        } elseif ($action === 'download') {
            $certificateId = $_GET['id'] ?? null;
            
            if (!$certificateId) {
                send_json_response(['success' => false, 'message' => 'Certificate ID is required'], 400);
            }
            
            $stmt = $db->prepare("
                SELECT sc.*, s.name as student_name, s.cms_id, irf.organization_name
                FROM student_certificates_corporate sc
                JOIN students s ON sc.student_id = s.id
                JOIN internship_registration_forms_corporate irf ON sc.registration_id = irf.id
                WHERE sc.id = ?
            ");
            $stmt->execute([$certificateId]);
            $certificate = $stmt->fetch();
            
            if (!$certificate) {
                send_json_response(['success' => false, 'message' => 'Certificate not found'], 404);
            }
            
            $baseDir = realpath(__DIR__ . '/../../');
            $filePath = $baseDir . DIRECTORY_SEPARATOR . $certificate['file_path'];
            
            if (!$filePath || !file_exists($filePath)) {
                send_json_response(['success' => false, 'message' => 'Certificate file not found'], 404);
            }
            
            $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';
            $extension = pathinfo($filePath, PATHINFO_EXTENSION);
            $safeStudent = preg_replace('/[^A-Za-z0-9_\-]/', '_', $certificate['student_name'] ?? 'student');
            $safeCms = preg_replace('/[^A-Za-z0-9_\-]/', '_', $certificate['cms_id'] ?? 'cms');
            $downloadName = "{$safeStudent}_{$safeCms}_corporate_certificate." . $extension;
            
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . filesize($filePath));
            header('Content-Disposition: attachment; filename="' . $downloadName . '"');
            readfile($filePath);
            exit;
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        $input = json_decode(file_get_contents('php://input'), true);
        
        if ($action === 'approve') {
            $certificateId = $input['certificate_id'] ?? null;
            
            if (!$certificateId) {
                send_json_response(['success' => false, 'message' => 'Certificate ID is required'], 400);
            }
            
            // Update certificate status
            $stmt = $db->prepare("
                UPDATE student_certificates_corporate 
                SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$admin['id'], $certificateId]);
            
            send_json_response([
                'success' => true,
                'message' => 'Certificate approved successfully'
            ]);
            
        } elseif ($action === 'reject') {
            $certificateId = $input['certificate_id'] ?? null;
            $reason = $input['reason'] ?? '';
            
            if (!$certificateId) {
                send_json_response(['success' => false, 'message' => 'Certificate ID is required'], 400);
            }
            
            if (!$reason) {
                send_json_response(['success' => false, 'message' => 'Rejection reason is required'], 400);
            }
            
            // Update certificate status
            $stmt = $db->prepare("
                UPDATE student_certificates_corporate 
                SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), admin_notes = ? 
                WHERE id = ?
            ");
            $stmt->execute([$admin['id'], $reason, $certificateId]);
            
            send_json_response([
                'success' => true,
                'message' => 'Certificate rejected successfully'
            ]);
        }
        
    } else {
        send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>

