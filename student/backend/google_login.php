<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['idToken'])) {
    send_json_response(['success' => false, 'message' => 'Missing Google idToken'], 400);
}

$idToken = $input['idToken'];

// Verify the token with Google
$verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
$verifyResponse = @file_get_contents($verifyUrl);
if ($verifyResponse === false) {
    send_json_response(['success' => false, 'message' => 'Failed to verify Google token'], 401);
}

$googleData = json_decode($verifyResponse, true);
if (!is_array($googleData) || empty($googleData['email']) || empty($googleData['email_verified'])) {
    send_json_response(['success' => false, 'message' => 'Invalid Google token'], 401);
}

if ($googleData['email_verified'] !== 'true' && $googleData['email_verified'] !== true) {
    send_json_response(['success' => false, 'message' => 'Email not verified on Google account'], 401);
}

$email = sanitize_input($googleData['email']);
$name = isset($googleData['name']) ? sanitize_input($googleData['name']) : (isset($googleData['given_name']) ? sanitize_input($googleData['given_name']) : 'Student');

try {
    $database = new Database();
    $db = $database->getConnection();

    // Try to locate existing student
    $stmt = $db->prepare('SELECT id, name, email, gender FROM students WHERE email = :email');
    $stmt->execute([':email' => $email]);

    if ($stmt->rowCount() === 0) {
        // Create a new student with a random password
        $randomPassword = bin2hex(random_bytes(12));
        $passwordHash = hash_password($randomPassword);
        $gender = null;

        $insert = $db->prepare('INSERT INTO students (name, email, password, gender, created_at, last_login) VALUES (:name, :email, :password, :gender, NOW(), NOW())');
        $insert->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $passwordHash,
            ':gender' => $gender
        ]);

        $studentId = (int)$db->lastInsertId();
        $student = [
            'id' => $studentId,
            'name' => $name,
            'email' => $email,
            'gender' => $gender
        ];
    } else {
        $student = $stmt->fetch();
        // Update last login
        $up = $db->prepare('UPDATE students SET last_login = NOW() WHERE id = :id');
        $up->execute([':id' => $student['id']]);
    }

    // Generate simple token consistent with existing endpoints
    $token = base64_encode($student['id'] . '|' . $email . '|' . time());

    send_json_response([
        'success' => true,
        'message' => 'Login successful (Google)',
        'token' => $token,
        'data' => [
            'id' => $student['id'],
            'name' => $student['name'],
            'email' => $student['email'],
            'gender' => $student['gender'],
            'userType' => 'student'
        ]
    ]);
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

?>


