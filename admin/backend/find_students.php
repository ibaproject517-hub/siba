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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Decode token -> ensure admin user
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    $adminId = (int) $tokenParts[0];
    $adminEmail = $tokenParts[1];

    $adminStmt = $db->prepare("SELECT id FROM admin WHERE id = ? AND email = ?");
    $adminStmt->execute([$adminId, $adminEmail]);
    if (!$adminStmt->fetch()) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    // Ensure optional columns exist (cgpa, city) to avoid query errors
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS cgpa DECIMAL(3,2) NULL"); } catch (Exception $e) {}
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS city VARCHAR(150) NULL"); } catch (Exception $e) {}

    function extractCGPAFromScholastics($scholasticsJson, $defaultCgpa = null) {
        if (!$scholasticsJson) return $defaultCgpa;
        
        try {
            $parsed = json_decode($scholasticsJson, true);
            if (is_array($parsed) && count($parsed) > 0) {
                $lastEntry = end($parsed);
                
                if (is_array($lastEntry)) {
                    if (isset($lastEntry['cgpa'])) {
                        $val = floatval($lastEntry['cgpa']);
                        if ($val >= 0 && $val <= 4) return $val;
                    }
                    if (isset($lastEntry['CGPA'])) {
                        $val = floatval($lastEntry['CGPA']);
                        if ($val >= 0 && $val <= 4) return $val;
                    }
                    
                    if (isset($lastEntry['grade']) && !empty($lastEntry['grade'])) {
                        $gradeStr = (string)$lastEntry['grade'];
                        if (preg_match('/(\d+\.?\d*)\s*\/\s*4/i', $gradeStr, $matches)) {
                            $val = floatval($matches[1]);
                            if ($val >= 0 && $val <= 4) return $val;
                        } elseif (preg_match('/^(\d+\.?\d*)$/', $gradeStr, $matches)) {
                            $val = floatval($matches[1]);
                            if ($val >= 0 && $val <= 4) return $val;
                        }
                    }
                }
                
                foreach (array_reverse($parsed) as $item) {
                    if (is_array($item)) {
                        if (isset($item['cgpa'])) {
                            $val = floatval($item['cgpa']);
                            if ($val >= 0 && $val <= 4) return $val;
                        }
                        if (isset($item['CGPA'])) {
                            $val = floatval($item['CGPA']);
                            if ($val >= 0 && $val <= 4) return $val;
                        }
                    }
                }
            } elseif (is_string($scholasticsJson)) {
                if (preg_match('/cgpa[:\s]*([\d.]+)/i', $scholasticsJson, $matches)) {
                    $val = floatval($matches[1]);
                    if ($val >= 0 && $val <= 4) return $val;
                }
            }
        } catch (Exception $e) {
            error_log("CGPA extraction error: " . $e->getMessage());
        }
        
        return $defaultCgpa;
    }

    // Single student (resume) request
    if (isset($_GET['student_id']) && !empty($_GET['student_id'])) {
        $studentId = (int)$_GET['student_id'];
        $stmt = $db->prepare("
            SELECT
                s.id AS id,
                s.id AS student_id,
                s.name,
                s.email,
                s.cms_id,
                COALESCE(s.degree_program, '') AS degree_program,
                COALESCE(s.major, '') AS major,
                COALESCE(s.gender, '') AS gender,
                s.cgpa,
                COALESCE(s.city, sr.current_town, sr.home_town) AS city,
                s.contact_number,
                sr.*
            FROM students s
            INNER JOIN student_resumes sr ON sr.student_id = s.id
            WHERE s.id = ?
        ");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            send_json_response(['success' => false, 'message' => 'Student resume not found'], 404);
        }
        
        if (empty($student['cgpa']) && !empty($student['scholastics'])) {
            $student['cgpa'] = extractCGPAFromScholastics($student['scholastics'], $student['cgpa']);
        }
        
        send_json_response([
            'success' => true,
            'data' => ['student' => $student]
        ]);
    }

    $query = "
        SELECT
            s.id AS id,
            s.id AS student_id,
            s.name,
            s.email,
            s.cms_id,
            COALESCE(s.degree_program, '') AS degree_program,
            COALESCE(s.major, '') AS major,
            COALESCE(s.gender, '') AS gender,
            s.cgpa,
            COALESCE(s.city, sr.current_town, sr.home_town) AS city,
            s.contact_number,
            sr.specialization,
            sr.skills,
            sr.photo_path,
            sr.full_name,
            sr.date_of_birth,
            sr.home_town,
            sr.current_town,
            sr.scholastics,
            sr.achievements,
            sr.elective_courses,
            sr.work_experience,
            sr.certifications,
            sr.major_projects,
            sr.extra_curricular,
            sr.interests
        FROM students s
        INNER JOIN student_resumes sr ON sr.student_id = s.id
        WHERE 1=1
    ";
    $params = [];
    $filters = [
        'degree_program' => $_GET['degree_program'] ?? '',
        'major' => $_GET['major'] ?? '',
        'gender' => $_GET['gender'] ?? '',
        'city' => $_GET['city'] ?? '',
        'cgpa' => $_GET['cgpa'] ?? ''
    ];
    
    // Debug: Log received filters
    error_log("Received Filters: " . json_encode($filters));
    error_log("GET Parameters: " . json_encode($_GET));

    if (!empty($filters['degree_program'])) {
        $query .= " AND LOWER(TRIM(COALESCE(s.degree_program, ''))) = :degree_program";
        $params[':degree_program'] = strtolower(trim($filters['degree_program']));
    }
    if (!empty($filters['major'])) {
        $query .= " AND LOWER(TRIM(COALESCE(s.major, ''))) = :major";
        $params[':major'] = strtolower(trim($filters['major']));
    }
    if (!empty($filters['gender'])) {
        $query .= " AND LOWER(TRIM(COALESCE(s.gender, ''))) = :gender";
        $params[':gender'] = strtolower(trim($filters['gender']));
    }
    if (!empty($filters['city'])) {
        $cityFilter = strtolower(trim($filters['city']));
        $query .= " AND (LOWER(TRIM(COALESCE(s.city, ''))) = :city OR LOWER(TRIM(COALESCE(sr.current_town, ''))) = :city OR LOWER(TRIM(COALESCE(sr.home_town, ''))) = :city)";
        $params[':city'] = $cityFilter;
    }
    if (!empty($filters['cgpa']) && is_numeric($filters['cgpa'])) {
        $cgpaValue = (float)$filters['cgpa'];
        if ($cgpaValue > 0) {
            $query .= " AND (s.cgpa IS NOT NULL AND s.cgpa >= :cgpa)";
            $params[':cgpa'] = $cgpaValue;
        }
    }

    $query .= " ORDER BY s.name ASC LIMIT 200";

    // Debug: Log the query and parameters
    error_log("Find Students Query: " . $query);
    error_log("Find Students Params: " . json_encode($params));
    
    $stmt = $db->prepare($query);
    $result = $stmt->execute($params);
    
    if (!$result) {
        error_log("Query execution failed: " . json_encode($stmt->errorInfo()));
        send_json_response(['success' => false, 'message' => 'Database query failed'], 500);
    }
    
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("Found " . count($students) . " students with filters");
    
    foreach ($students as &$student) {
        if (empty($student['cgpa']) && !empty($student['scholastics'])) {
            $student['cgpa'] = extractCGPAFromScholastics($student['scholastics'], $student['cgpa']);
        }
    }
    unset($student);

    $allStmt = $db->query("
        SELECT DISTINCT s.degree_program, s.major, s.gender, COALESCE(s.city, sr.current_town, sr.home_town) AS city
        FROM students s
        INNER JOIN student_resumes sr ON sr.student_id = s.id
        WHERE 1=1
    ");
    $options = [
        'degree_programs' => [],
        'majors' => [],
        'genders' => [],
        'cities' => []
    ];
    while ($row = $allStmt->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($row['degree_program']) && !in_array($row['degree_program'], $options['degree_programs'], true)) {
            $options['degree_programs'][] = $row['degree_program'];
        }
        if (!empty($row['major']) && !in_array($row['major'], $options['majors'], true)) {
            $options['majors'][] = $row['major'];
        }
        if (!empty($row['gender']) && !in_array($row['gender'], $options['genders'], true)) {
            $options['genders'][] = $row['gender'];
        }
        $cityValue = $row['city'] ?? '';
        if (!empty($cityValue) && !in_array($cityValue, $options['cities'], true)) {
            $options['cities'][] = $cityValue;
        }
    }

    send_json_response([
        'success' => true,
        'data' => [
            'students' => $students,
            'filters' => $options
        ]
    ]);

} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}