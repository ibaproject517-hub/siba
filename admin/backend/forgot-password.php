<?php
require_once __DIR__ . '/../../database/config.php';
require_once '../../includes/GmailService.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
}

$action = isset($input['action']) ? $input['action'] : '';
$email = isset($input['email']) ? sanitize_input($input['email']) : '';
$otp = isset($input['otp']) ? sanitize_input($input['otp']) : '';
$newPassword = isset($input['new_password']) ? $input['new_password'] : '';

try {
    $database = new Database();
    $db = $database->getConnection();

    // Step 1: Request OTP
    if ($action === 'request_otp') {
        if (empty($email)) {
            send_json_response(['success' => false, 'message' => 'Email is required'], 400);
        }

        if (!validate_email($email)) {
            send_json_response(['success' => false, 'message' => 'Invalid email format'], 400);
        }

        // Check if admin exists
        $check_query = "SELECT id, name, email FROM admin WHERE email = :email";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->execute();

        if ($check_stmt->rowCount() === 0) {
            send_json_response(['success' => false, 'message' => 'No admin account found with this email'], 404);
        }

        $admin = $check_stmt->fetch();

        // Generate 6-digit OTP
        $generated_otp = sprintf('%06d', random_int(100000, 999999));

        // Store OTP in database with 10-minute expiration
        $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Create admin_password_reset_otps table if it doesn't exist
        try {
            $create_table = "
                CREATE TABLE IF NOT EXISTS admin_password_reset_otps (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    admin_id INT NOT NULL,
                    email VARCHAR(255) NOT NULL,
                    otp VARCHAR(6) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    used TINYINT(1) DEFAULT 0,
                    verification_token TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE,
                    INDEX idx_email_otp (email, otp),
                    INDEX idx_expires (expires_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";
            $db->exec($create_table);
            
            // Add verification_token column if it doesn't exist
            try {
                $db->exec("ALTER TABLE admin_password_reset_otps ADD COLUMN verification_token TEXT NULL");
            } catch (Exception $e) {
                // Column might already exist
            }
        } catch (Exception $e) {
            // Table might already exist
        }

        // Delete old OTPs for this email
        $delete_old = $db->prepare("DELETE FROM admin_password_reset_otps WHERE email = :email OR expires_at < NOW()");
        $delete_old->bindParam(':email', $email);
        $delete_old->execute();

        // Insert new OTP
        $insert_otp = $db->prepare("
            INSERT INTO admin_password_reset_otps (admin_id, email, otp, expires_at) 
            VALUES (:admin_id, :email, :otp, :expires_at)
        ");
        $insert_otp->execute([
            ':admin_id' => $admin['id'],
            ':email' => $email,
            ':otp' => $generated_otp,
            ':expires_at' => $otp_expiry
        ]);

        // Send OTP email
        $gmailService = new GmailService();
        $subject = 'SIBA Admin - Password Reset OTP';
        $body = "
Dear {$admin['name']},

You have requested to reset your password for your SIBA Admin account.

Your One-Time Password (OTP) is: {$generated_otp}

This OTP will expire in 10 minutes.

If you did not request this password reset, please ignore this email.

Best regards,
Sukkur IBA University - Internship Department
        ";

        $email_sent = $gmailService->sendFeedbackEmail($email, $admin['name'], $subject, $body);

        if ($email_sent) {
            send_json_response([
                'success' => true,
                'message' => 'OTP has been sent to your email. Please check your inbox.'
            ]);
        } else {
            send_json_response([
                'success' => false,
                'message' => 'Failed to send OTP email. Please try again.'
            ], 500);
        }
    }

    // Step 2: Verify OTP
    elseif ($action === 'verify_otp') {
        if (empty($email) || empty($otp)) {
            send_json_response(['success' => false, 'message' => 'Email and OTP are required'], 400);
        }

        // Verify OTP
        $verify_query = "
            SELECT id, admin_id 
            FROM admin_password_reset_otps 
            WHERE email = :email 
            AND otp = :otp 
            AND used = 0 
            AND expires_at > NOW()
        ";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->bindParam(':email', $email);
        $verify_stmt->bindParam(':otp', $otp);
        $verify_stmt->execute();

        if ($verify_stmt->rowCount() === 0) {
            send_json_response(['success' => false, 'message' => 'Invalid or expired OTP'], 400);
        }

        $otp_record = $verify_stmt->fetch();
        $admin_id = $otp_record['admin_id'];

        // Generate verification token
        $verification_token = base64_encode($admin_id . '|' . $email . '|' . time());

        // Store verification token (don't mark OTP as used yet - wait for password reset)
        $token_record = $db->prepare("UPDATE admin_password_reset_otps SET verification_token = :token WHERE id = :id");
        $token_record->bindParam(':token', $verification_token);
        $token_record->bindParam(':id', $otp_record['id']);
        $token_record->execute();

        send_json_response([
            'success' => true,
            'message' => 'OTP verified successfully. You can now reset your password.',
            'verification_token' => $verification_token
        ]);
    }

    // Step 3: Reset Password
    elseif ($action === 'reset_password') {
        if (empty($email) || empty($newPassword) || empty($otp)) {
            send_json_response(['success' => false, 'message' => 'Email, OTP, and new password are required'], 400);
        }

        // Verify OTP is valid and verified
        $verify_query = "
            SELECT admin_id, expires_at, verification_token
            FROM admin_password_reset_otps 
            WHERE email = :email 
            AND otp = :otp 
            AND used = 0
        ";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->bindParam(':email', $email);
        $verify_stmt->bindParam(':otp', $otp);
        $verify_stmt->execute();

        if ($verify_stmt->rowCount() === 0) {
            send_json_response(['success' => false, 'message' => 'Invalid OTP. Please try again.'], 400);
        }

        $otp_record = $verify_stmt->fetch();
        $admin_id = $otp_record['admin_id'];
        $expires_at = $otp_record['expires_at'];
        $verification_token = $otp_record['verification_token'];

        // Check if OTP has been verified (has verification token)
        if (empty($verification_token)) {
            send_json_response(['success' => false, 'message' => 'OTP not verified. Please verify OTP first.'], 400);
        }

        // Check if OTP is expired
        if (strtotime($expires_at) < time()) {
            send_json_response(['success' => false, 'message' => 'OTP has expired. Please request a new one.'], 400);
        }

        // Validate password strength
        if (strlen($newPassword) < 6) {
            send_json_response(['success' => false, 'message' => 'Password must be at least 6 characters long'], 400);
        }

        if (!preg_match('/[A-Z]/', $newPassword)) {
            send_json_response(['success' => false, 'message' => 'Password must contain at least one uppercase letter'], 400);
        }

        if (!preg_match('/[0-9]/', $newPassword)) {
            send_json_response(['success' => false, 'message' => 'Password must contain at least one number'], 400);
        }

        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $newPassword)) {
            send_json_response(['success' => false, 'message' => 'Password must contain at least one special character'], 400);
        }

        // Update password
        $hashed_password = hash_password($newPassword);
        $update_query = "UPDATE admin SET password = :password WHERE id = :admin_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':password', $hashed_password);
        $update_stmt->bindParam(':admin_id', $admin_id);
        $update_stmt->execute();

        // Mark OTP as used
        $mark_used = $db->prepare("UPDATE admin_password_reset_otps SET used = 1 WHERE email = :email AND otp = :otp");
        $mark_used->bindParam(':email', $email);
        $mark_used->bindParam(':otp', $otp);
        $mark_used->execute();

        // Delete all OTPs for this email after a short delay (for safety)
        $delete_otps = $db->prepare("DELETE FROM admin_password_reset_otps WHERE email = :email");
        $delete_otps->bindParam(':email', $email);
        $delete_otps->execute();

        send_json_response([
            'success' => true,
            'message' => 'Password has been reset successfully. You can now login with your new password.'
        ]);
    }

    else {
        send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
    }

} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
?>

