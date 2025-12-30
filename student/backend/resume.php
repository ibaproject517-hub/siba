<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();

    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    $studentId = (int)$tokenParts[0];
    $studentEmail = $tokenParts[1];

    $studentStmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $studentStmt->execute([$studentId, $studentEmail]);
    $student = $studentStmt->fetch();
    if (!$student) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    // Ensure table exists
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

    try {
        $colCheck = $db->query("SHOW COLUMNS FROM student_resumes LIKE 'photo_path'");
        if ($colCheck && $colCheck->rowCount() === 0) {
            $db->exec("ALTER TABLE student_resumes ADD COLUMN photo_path VARCHAR(255) NULL AFTER specialization");
        }
    } catch (Exception $e) {
        // ignore
    }

    try {
        $cgpaColCheck = $db->query("SHOW COLUMNS FROM student_resumes LIKE 'cgpa_value'");
        if ($cgpaColCheck && $cgpaColCheck->rowCount() === 0) {
            $db->exec("ALTER TABLE student_resumes ADD COLUMN cgpa_value DECIMAL(3,2) NULL AFTER scholastics");
        }
    } catch (Exception $e) {
        // ignore
    }

    $allowedMethods = ['GET', 'POST', 'PUT'];
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowedMethods)) {
        send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }

    $resumeStmt = $db->prepare("SELECT * FROM student_resumes WHERE student_id = ?");
    $resumeStmt->execute([$studentId]);
    $resumeRow = $resumeStmt->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $data = $resumeRow ? mapResumeRow($resumeRow) : getDefaultResumeData($student);
        $data['cms_id'] = $student['cms_id'] ?? null;
        send_json_response([
            'success' => true,
            'data' => $data,
            'hasResume' => (bool)$resumeRow
        ]);
    } else {
        $payload = json_decode(file_get_contents('php://input'), true);
        if (!$payload) {
            send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
        }

        $fullName = sanitize_input($payload['full_name'] ?? ($student['name'] ?? ''));
        $email = sanitize_input($payload['email'] ?? ($student['email'] ?? ''));
        $contact = sanitize_input($payload['contact_number'] ?? ($student['contact_number'] ?? ''));

        if (empty($fullName) || empty($email)) {
            send_json_response(['success' => false, 'message' => 'Full name and email are required'], 400);
        }

        $dateOfBirth = !empty($payload['date_of_birth']) ? $payload['date_of_birth'] : null;
        $homeTown = sanitize_input($payload['home_town'] ?? '');
        $currentTown = sanitize_input($payload['current_town'] ?? '');
        $specialization = sanitize_input($payload['specialization'] ?? '');

        $normalizedScholastics = normalize_scholastics_entries($payload['scholastics'] ?? []);
        $scholastics = json_encode($normalizedScholastics, JSON_UNESCAPED_UNICODE);
        $achievements = json_encode($payload['achievements'] ?? [], JSON_UNESCAPED_UNICODE);
        $electives = json_encode($payload['elective_courses'] ?? [], JSON_UNESCAPED_UNICODE);
        $work = json_encode($payload['work_experience'] ?? [], JSON_UNESCAPED_UNICODE);
        $certs = json_encode($payload['certifications'] ?? [], JSON_UNESCAPED_UNICODE);
        $projects = json_encode($payload['major_projects'] ?? [], JSON_UNESCAPED_UNICODE);
        $extra = json_encode($payload['extra_curricular'] ?? [], JSON_UNESCAPED_UNICODE);
        $skills = json_encode($payload['skills'] ?? [], JSON_UNESCAPED_UNICODE);
        $interests = json_encode($payload['interests'] ?? [], JSON_UNESCAPED_UNICODE);

        $photoPath = isset($payload['photo_path']) ? sanitize_input($payload['photo_path']) : ($resumeRow['photo_path'] ?? null);
        $overallCgpa = extract_overall_cgpa($normalizedScholastics);

        if ($resumeRow) {
            $update = $db->prepare("
                UPDATE student_resumes
                SET full_name = :full_name,
                    date_of_birth = :dob,
                    contact_number = :contact,
                    email = :email,
                    home_town = :home,
                    current_town = :current,
                    specialization = :specialization,
                    photo_path = :photo_path,
                    scholastics = :scholastics,
                    cgpa_value = :cgpa_value,
                    achievements = :achievements,
                    elective_courses = :electives,
                    work_experience = :work,
                    certifications = :certifications,
                    major_projects = :projects,
                    extra_curricular = :extra,
                    skills = :skills,
                    interests = :interests
                WHERE student_id = :student_id
            ");
        } else {
            $update = $db->prepare("
                INSERT INTO student_resumes (
                    student_id, full_name, date_of_birth, contact_number, email,
                    home_town, current_town, specialization, scholastics, achievements,
                    elective_courses, work_experience, certifications, major_projects,
                    extra_curricular, skills, interests, photo_path, cgpa_value
                ) VALUES (
                    :student_id, :full_name, :dob, :contact, :email,
                    :home, :current, :specialization, :scholastics, :achievements,
                    :electives, :work, :certifications, :projects,
                    :extra, :skills, :interests, :photo_path, :cgpa_value
                )
                ON DUPLICATE KEY UPDATE
                    full_name = VALUES(full_name),
                    date_of_birth = VALUES(date_of_birth),
                    contact_number = VALUES(contact_number),
                    email = VALUES(email),
                    home_town = VALUES(home_town),
                    current_town = VALUES(current_town),
                    specialization = VALUES(specialization),
                    scholastics = VALUES(scholastics),
                    cgpa_value = VALUES(cgpa_value),
                    achievements = VALUES(achievements),
                    elective_courses = VALUES(elective_courses),
                    work_experience = VALUES(work_experience),
                    certifications = VALUES(certifications),
                    major_projects = VALUES(major_projects),
                    extra_curricular = VALUES(extra_curricular),
                    skills = VALUES(skills),
                    interests = VALUES(interests),
                    photo_path = VALUES(photo_path)
            ");
        }

        $update->execute([
            ':student_id' => $studentId,
            ':full_name' => $fullName,
            ':dob' => $dateOfBirth,
            ':contact' => $contact,
            ':email' => $email,
            ':home' => $homeTown,
            ':current' => $currentTown,
            ':specialization' => $specialization,
            ':scholastics' => $scholastics,
            ':cgpa_value' => $overallCgpa,
            ':achievements' => $achievements,
            ':electives' => $electives,
            ':work' => $work,
            ':certifications' => $certs,
            ':projects' => $projects,
            ':extra' => $extra,
            ':skills' => $skills,
            ':interests' => $interests,
            ':photo_path' => $photoPath
        ]);

        $resumeStmt->execute([$studentId]);
        $saved = $resumeStmt->fetch();

        if ($overallCgpa !== null) {
            $cgpaUpdate = $db->prepare("UPDATE students SET cgpa = :cgpa WHERE id = :student_id");
            $cgpaUpdate->execute([
                ':cgpa' => $overallCgpa,
                ':student_id' => $studentId
            ]);
        }

        $responseData = mapResumeRow($saved);
        $responseData['cms_id'] = $student['cms_id'] ?? null;

        send_json_response([
            'success' => true,
            'message' => 'Resume saved successfully',
            'data' => $responseData
        ]);
    }

} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

function getDefaultResumeData(array $student): array {
    $name = $student['name'] ?? 'Student Name';
    $email = $student['email'] ?? 'student@example.com';
    $contact = $student['contact_number'] ?? '03XX-XXXXXXX';
    $homeTown = $student['home_town'] ?? '';
    $cms = $student['cms_id'] ?? 'CMS-ID';

    return [
        'full_name' => $name,
        'date_of_birth' => null,
        'contact_number' => $contact,
        'email' => $email,
        'home_town' => $homeTown,
        'current_town' => '',
        'specialization' => '',
        'scholastics' => [],
        'achievements' => [],
        'elective_courses' => [],
        'work_experience' => [],
        'certifications' => [],
        'major_projects' => [],
        'extra_curricular' => [],
        'skills' => [],
        'interests' => [],
        'photo_path' => null,
        'cms_id' => $cms
    ];
}

function mapResumeRow(array $row): array {
    return [
        'full_name' => $row['full_name'],
        'date_of_birth' => $row['date_of_birth'],
        'contact_number' => $row['contact_number'],
        'email' => $row['email'],
        'home_town' => $row['home_town'],
        'current_town' => $row['current_town'],
        'specialization' => $row['specialization'],
        'scholastics' => json_decode($row['scholastics'] ?? '[]', true) ?: [],
        'achievements' => json_decode($row['achievements'] ?? '[]', true) ?: [],
        'elective_courses' => json_decode($row['elective_courses'] ?? '[]', true) ?: [],
        'work_experience' => json_decode($row['work_experience'] ?? '[]', true) ?: [],
        'certifications' => json_decode($row['certifications'] ?? '[]', true) ?: [],
        'major_projects' => json_decode($row['major_projects'] ?? '[]', true) ?: [],
        'extra_curricular' => json_decode($row['extra_curricular'] ?? '[]', true) ?: [],
        'skills' => json_decode($row['skills'] ?? '[]', true) ?: [],
        'interests' => json_decode($row['interests'] ?? '[]', true) ?: [],
        'photo_path' => $row['photo_path'] ?? null,
        'cgpa_value' => $row['cgpa_value'] ?? null
    ];
}

function normalize_scholastics_entries($entries): array {
    if (!is_array($entries)) return [];

    $normalized = [];
    foreach ($entries as $entry) {
        if (!is_array($entry)) continue;

        $qualification = sanitize_input($entry['qualification'] ?? '');
        $year = sanitize_input($entry['year'] ?? '');
        $institution = sanitize_input($entry['institution'] ?? '');
        $grade = sanitize_input($entry['grade'] ?? '');
        $cgpaValue = extract_cgpa_numeric($entry['cgpa'] ?? null, $grade);

        $normalized[] = [
            'qualification' => $qualification,
            'year' => $year,
            'institution' => $institution,
            'grade' => $grade,
            'cgpa_value' => $cgpaValue
        ];
    }

    return $normalized;
}

function extract_cgpa_numeric($explicit, $gradeValue) {
    if ($explicit !== null && $explicit !== '') {
        $numeric = floatval($explicit);
        if ($numeric >= 0 && $numeric <= 4) {
            return round($numeric, 2);
        }
    }

    if (!$gradeValue) {
        return null;
    }

    $gradeStr = trim((string)$gradeValue);
    if ($gradeStr === '') {
        return null;
    }

    if (preg_match('/(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)/i', $gradeStr, $matches)) {
        $value = floatval($matches[1]);
        $denominator = floatval($matches[2]);
        if ($denominator > 0 && $value >= 0 && $value <= 4 && ($denominator <= 4.2 || $denominator >= 3.5)) {
            return round($value, 2);
        }
    }

    if (preg_match_all('/\d+(?:\.\d+)?/', $gradeStr, $matches)) {
        $numbers = array_reverse($matches[0]);
        foreach ($numbers as $number) {
            $value = floatval($number);
            if ($value >= 0 && $value <= 4) {
                return round($value, 2);
            }
        }
    }

    return null;
}

function extract_overall_cgpa(array $scholastics): ?float {
    if (empty($scholastics)) {
        return null;
    }

    for ($i = count($scholastics) - 1; $i >= 0; $i--) {
        $entry = $scholastics[$i];
        if (!is_array($entry)) continue;
        if (isset($entry['cgpa_value']) && $entry['cgpa_value'] !== null) {
            return floatval($entry['cgpa_value']);
        }
    }

    return null;
}

