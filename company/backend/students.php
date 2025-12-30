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

    // Decode token -> ensure company
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    $companyId = (int) $tokenParts[0];
    $companyEmail = $tokenParts[1];

    $companyStmt = $db->prepare("SELECT id FROM companies WHERE id = ? AND email = ?");
    $companyStmt->execute([$companyId, $companyEmail]);
    if (!$companyStmt->fetch()) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    // Ensure optional columns exist (cgpa, city)
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS cgpa DECIMAL(3,2) NULL"); } catch (Exception $e) {}
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS city VARCHAR(150) NULL"); } catch (Exception $e) {}

    // Ensure student_resumes table exists (same schema as used in student/backend/resume.php)
    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS student_resumes (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                student_id INT UNSIGNED NOT NULL UNIQUE,
                full_name VARCHAR(255) NOT NULL,
                date_of_birth DATE NULL,
                contact_number VARCHAR(50) NULL,
                email VARCHAR(255) NOT NULL,
                home_town VARCHAR(150) NULL,
                current_town VARCHAR(150) NULL,
                specialization VARCHAR(255) NULL,
                photo_path VARCHAR(255) NULL,
                scholastics LONGTEXT NULL,
                achievements LONGTEXT NULL,
                elective_courses LONGTEXT NULL,
                work_experience LONGTEXT NULL,
                certifications LONGTEXT NULL,
                major_projects LONGTEXT NULL,
                extra_curricular LONGTEXT NULL,
                skills LONGTEXT NULL,
                interests LONGTEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } catch (Exception $e) {
        error_log("company/backend/students.php: failed to ensure student_resumes schema: " . $e->getMessage());
    }

    // Function to extract CGPA from scholastics (from last institution)
    function extractCGPAFromScholastics($scholasticsJson, $defaultCgpa = null) {
        if (!$scholasticsJson) return $defaultCgpa;
        
        try {
            $parsed = json_decode($scholasticsJson, true);
            if (is_array($parsed) && count($parsed) > 0) {
                // Get CGPA from the last institution (most recent)
                $lastEntry = end($parsed);
                
                if (is_array($lastEntry)) {
                    // Check for direct cgpa field
                    if (isset($lastEntry['cgpa'])) {
                        $val = floatval($lastEntry['cgpa']);
                        if ($val >= 0 && $val <= 4) return $val;
                    }
                    if (isset($lastEntry['CGPA'])) {
                        $val = floatval($lastEntry['CGPA']);
                        if ($val >= 0 && $val <= 4) return $val;
                    }
                    
                    // Extract from grade field (format: "3.5 / 4" or "3.5")
                    if (isset($lastEntry['grade']) && !empty($lastEntry['grade'])) {
                        $gradeStr = (string)$lastEntry['grade'];
                        // Match patterns like "3.5 / 4", "3.5/4", "3.5"
                        if (preg_match('/(\d+\.?\d*)\s*\/\s*4/i', $gradeStr, $matches)) {
                            $val = floatval($matches[1]);
                            if ($val >= 0 && $val <= 4) return $val;
                        } elseif (preg_match('/^(\d+\.?\d*)$/', $gradeStr, $matches)) {
                            $val = floatval($matches[1]);
                            if ($val >= 0 && $val <= 4) return $val;
                        }
                    }
                }
                
                // Fallback: check all entries for cgpa (from last to first)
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
                // Try to extract from string format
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

    // If student_id is provided, return single student resume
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
        $student = $stmt->fetch();
        
        if (!$student) {
            send_json_response(['success' => false, 'message' => 'Student resume not found'], 404);
        }
        
        // Extract CGPA from scholastics if not already set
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

    if (!empty($filters['degree_program'])) {
        $query .= " AND s.degree_program = :degree_program";
        $params[':degree_program'] = $filters['degree_program'];
    }
    if (!empty($filters['major'])) {
        $query .= " AND s.major = :major";
        $params[':major'] = $filters['major'];
    }
    if (!empty($filters['gender'])) {
        $query .= " AND s.gender = :gender";
        $params[':gender'] = $filters['gender'];
    }
    if (!empty($filters['city'])) {
        $query .= " AND (s.city = :city OR sr.current_town = :city OR sr.home_town = :city)";
        $params[':city'] = $filters['city'];
    }
    $minCgpa = null;
    if (!empty($filters['cgpa']) && is_numeric($filters['cgpa'])) {
        $minCgpa = (float)$filters['cgpa'];
    }

    $query .= " ORDER BY s.name ASC LIMIT 200";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
    
    // Extract CGPA from scholastics for all students - get from last institution
    foreach ($students as &$student) {
        if (empty($student['cgpa']) && !empty($student['scholastics'])) {
            $student['cgpa'] = extractCGPAFromScholastics($student['scholastics'], $student['cgpa']);
        }
    }
    unset($student); // Break reference

    if ($minCgpa !== null) {
        $students = array_values(array_filter($students, function($student) use ($minCgpa) {
            if (!isset($student['cgpa'])) {
                return false;
            }
            $value = floatval($student['cgpa']);
            return $value >= $minCgpa;
        }));
    }

    // Build filter metadata - only from students with resumes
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
    while ($row = $allStmt->fetch()) {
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

