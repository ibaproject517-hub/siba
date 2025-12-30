<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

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
    
    // Verify admin
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get admin profile
        send_json_response([
            'success' => true,
            'data' => [
                'admin' => [
                    'id' => $admin['id'],
                    'name' => $admin['name'],
                    'email' => $admin['email'],
                    'profile_image' => isset($admin['profile_image']) ? $admin['profile_image'] : null
                ]
            ]
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Update admin profile (supports multipart for avatar)
        $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
        $name = $admin['name'];
        $email = $admin['email'];
        $profileImagePath = isset($admin['profile_image']) ? $admin['profile_image'] : null;

        if (stripos($contentType, 'application/json') !== false) {
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
            }
            $name = isset($input['name']) ? sanitize_input($input['name']) : $name;
            $email = isset($input['email']) ? sanitize_input($input['email']) : $email;
        } else {
            if (isset($_POST['name'])) { $name = sanitize_input($_POST['name']); }
            if (isset($_POST['email'])) { $email = sanitize_input($_POST['email']); }
            if (!empty($_FILES['profile_image']['name'])) {
                $uploadDir = __DIR__ . '/../../uploads/admin_avatars/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', $ext);
                if ($safeExt === '') { $safeExt = 'png'; }
                $fileName = 'admin_' . $admin['id'] . '_' . time() . '.' . strtolower($safeExt);
                $targetPath = $uploadDir . $fileName;
                if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $targetPath)) {
                    send_json_response(['success' => false, 'message' => 'Failed to upload image'], 400);
                }
                // Build a web-accessible path relative to the app base (handles subfolder like /iba)
                $baseWebPath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\'); // e.g. /iba/admin
                $profileImagePath = $baseWebPath . '/../uploads/admin_avatars/' . $fileName; // resolves to /iba/uploads/...
            }
        }
        
        // Validate email if changed
        if ($email !== $admin['email'] && !validate_email($email)) {
            send_json_response(['success' => false, 'message' => 'Invalid email format'], 400);
        }
        
        // Check if email is already taken by another admin
        if ($email !== $admin['email']) {
            $stmt = $db->prepare("SELECT id FROM admin WHERE email = ? AND id != ?");
            $stmt->execute([$email, $admin['id']]);
            if ($stmt->fetch()) {
                send_json_response(['success' => false, 'message' => 'Email already exists'], 400);
            }
        }
        
        // Ensure profile_image column exists (best-effort)
        try { $db->query("ALTER TABLE admin ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL"); } catch (Exception $e) { }

        // Update admin
        $stmt = $db->prepare("UPDATE admin SET name = ?, email = ?, profile_image = COALESCE(?, profile_image) WHERE id = ?");
        $stmt->execute([$name, $email, $profileImagePath, $admin['id']]);
        
        send_json_response([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'admin' => [
                    'id' => $admin['id'],
                    'name' => $name,
                    'email' => $email,
                    'profile_image' => $profileImagePath
                ]
            ]
        ]);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>