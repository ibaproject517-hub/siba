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
$name = isset($googleData['name']) ? sanitize_input($googleData['name']) : (isset($googleData['given_name']) ? sanitize_input($googleData['given_name']) : 'Company User');

try {
    $database = new Database();
    $db = $database->getConnection();

    $stmt = $db->prepare('SELECT id, name, email, company_name, industry, website FROM companies WHERE email = :email');
    $stmt->execute([':email' => $email]);

    if ($stmt->rowCount() === 0) {
        // Create minimal company record
        $randomPassword = bin2hex(random_bytes(12));
        $passwordHash = hash_password($randomPassword);
        $insert = $db->prepare('INSERT INTO companies (name, email, password, company_name, industry, website, created_at, last_login) VALUES (:name, :email, :password, :company_name, :industry, :website, NOW(), NOW())');
        $insert->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $passwordHash,
            ':company_name' => null,
            ':industry' => null,
            ':website' => null
        ]);

        $companyId = (int)$db->lastInsertId();
        $company = [
            'id' => $companyId,
            'name' => $name,
            'email' => $email,
            'company_name' => null,
            'industry' => null,
            'website' => null
        ];
    } else {
        $company = $stmt->fetch();
        $up = $db->prepare('UPDATE companies SET last_login = NOW() WHERE id = :id');
        $up->execute([':id' => $company['id']]);
    }

    $token = base64_encode($company['id'] . '|' . $email . '|' . time());

    send_json_response([
        'success' => true,
        'message' => 'Login successful (Google)',
        'token' => $token,
        'data' => [
            'id' => $company['id'],
            'name' => $company['name'],
            'email' => $company['email'],
            'company_name' => $company['company_name'],
            'industry' => $company['industry'],
            'website' => $company['website'],
            'userType' => 'company'
        ]
    ]);
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

?>


