<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Verify token and get user data (base64: id|email|timestamp)
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    $userId = $tokenParts[0];
    $userEmail = $tokenParts[1];

    // Best-effort ensure optional columns exist
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS contact_number VARCHAR(50) NULL"); } catch (Exception $e) { /* ignore */ }
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL"); } catch (Exception $e) { /* ignore */ }
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS department VARCHAR(100) NULL"); } catch (Exception $e) { /* ignore */ }
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS degree_program VARCHAR(100) NULL"); } catch (Exception $e) { /* ignore */ }
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS semester VARCHAR(20) NULL"); } catch (Exception $e) { /* ignore */ }
    try { $db->query("ALTER TABLE students ADD COLUMN IF NOT EXISTS major VARCHAR(100) NULL"); } catch (Exception $e) { /* ignore */ }

    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get profile data
        send_json_response([
            'success' => true,
            'data' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'gender' => isset($user['gender']) ? $user['gender'] : null,
                'contact_number' => isset($user['contact_number']) ? $user['contact_number'] : null,
                'cms_id' => isset($user['cms_id']) ? $user['cms_id'] : null,
                'department' => isset($user['department']) ? $user['department'] : null,
                'degree_program' => isset($user['degree_program']) ? $user['degree_program'] : null,
                'semester' => isset($user['semester']) ? $user['semester'] : null,
                'major' => isset($user['major']) ? $user['major'] : null,
                'profile_image' => isset($user['profile_image']) ? $user['profile_image'] : null,
                'created_at' => $user['created_at']
            ]
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Update profile (supports JSON or multipart for image upload)
        $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';

        $name = $user['name'];
        $gender = isset($user['gender']) ? $user['gender'] : null;
        $contact = isset($user['contact_number']) ? $user['contact_number'] : null;
        $profileImagePath = isset($user['profile_image']) ? $user['profile_image'] : null;

        if (stripos($contentType, 'application/json') !== false && $_SERVER['REQUEST_METHOD'] === 'PUT') {
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
            }
            $name = isset($input['name']) ? sanitize_input($input['name']) : $name;
            $gender = isset($input['gender']) ? sanitize_input($input['gender']) : $gender;
            $contact = isset($input['contact_number']) ? sanitize_input($input['contact_number']) : $contact;
        } else {
            // Multipart form (POST) for file upload
            if (isset($_POST['name'])) { $name = sanitize_input($_POST['name']); }
            if (isset($_POST['gender'])) { $gender = sanitize_input($_POST['gender']); }
            if (isset($_POST['contact_number'])) { $contact = sanitize_input($_POST['contact_number']); }

            if (!empty($_FILES['profile_image']['name'])) {
                $uploadDir = __DIR__ . '/../../uploads/student_avatars/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', $ext);
                if ($safeExt === '') { $safeExt = 'png'; }
                $fileName = 'student_' . $user['id'] . '_' . time() . '.' . strtolower($safeExt);
                $targetPath = $uploadDir . $fileName;
                if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $targetPath)) {
                    send_json_response(['success' => false, 'message' => 'Failed to upload image'], 400);
                }
                // Public URL path aware of subdirectory (e.g., /iba)
                $baseWebPath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
                $profileImagePath = $baseWebPath . '/../uploads/student_avatars/' . $fileName;
            }
        }

        if (empty($name)) {
            send_json_response(['success' => false, 'message' => 'Name is required'], 400);
        }

        // Determine if core fields should be locked after registration
        $hasRegistration = false;
        try {
            $st = $db->prepare("SELECT id FROM internship_registration_forms WHERE student_id = ? LIMIT 1");
            $st->execute([$user['id']]);
            $hasRegistration = (bool)$st->fetch();
        } catch (Exception $e) { /* ignore */ }

        // Update profile with locking rules
        if ($hasRegistration) {
            $stmt = $db->prepare("UPDATE students SET contact_number = COALESCE(?, contact_number), profile_image = COALESCE(?, profile_image) WHERE id = ?");
            $stmt->execute([$contact, $profileImagePath, $user['id']]);
        } else {
            $stmt = $db->prepare("UPDATE students SET name = ?, gender = ?, contact_number = COALESCE(?, contact_number), profile_image = COALESCE(?, profile_image) WHERE id = ?");
            $stmt->execute([$name, $gender, $contact, $profileImagePath, $user['id']]);
        }

        send_json_response([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'id' => $user['id'],
                'name' => $hasRegistration ? $user['name'] : $name,
                'email' => $user['email'],
                'gender' => $hasRegistration ? (isset($user['gender']) ? $user['gender'] : null) : $gender,
                'contact_number' => $contact,
                'cms_id' => isset($user['cms_id']) ? $user['cms_id'] : null,
                'department' => isset($user['department']) ? $user['department'] : null,
                'degree_program' => isset($user['degree_program']) ? $user['degree_program'] : null,
                'semester' => isset($user['semester']) ? $user['semester'] : null,
                'profile_image' => $profileImagePath
            ]
        ]);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
