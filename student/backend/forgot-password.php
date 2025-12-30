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

        // Check if student exists
        $check_query = "SELECT id, name, email FROM students WHERE LOWER(email) = LOWER(:email)";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->execute();

        if ($check_stmt->rowCount() === 0) {
            send_json_response(['success' => false, 'message' => 'No account found with this email'], 404);
        }

        $student = $check_stmt->fetch();

        // Generate 6-digit OTP
        $generated_otp = sprintf('%06d', random_int(100000, 999999));

        // Store OTP in database with 10-minute expiration
        $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Create password_reset_otps table if it doesn't exist
        try {
            $create_table = "
                CREATE TABLE IF NOT EXISTS password_reset_otps (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    student_id INT NOT NULL,
                    email VARCHAR(255) NOT NULL,
                    otp VARCHAR(6) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    used TINYINT(1) DEFAULT 0,
                    verification_token TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                    INDEX idx_email_otp (email, otp),
                    INDEX idx_expires (expires_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";
            $db->exec($create_table);
            
            // Add verification_token column if it doesn't exist
            try {
                $db->exec("ALTER TABLE password_reset_otps ADD COLUMN verification_token TEXT NULL");
            } catch (Exception $e) {
                // Column might already exist
            }
        } catch (Exception $e) {
            // Table might already exist
        }

        // Delete old OTPs for this email
        $delete_old = $db->prepare("DELETE FROM password_reset_otps WHERE LOWER(email) = LOWER(:email) OR expires_at < NOW()");
        $delete_old->bindParam(':email', $email);
        $delete_old->execute();

        // Log before insertion
        error_log("=== OTP GENERATION DEBUG ===");
        error_log("Generated OTP: $generated_otp (type: " . gettype($generated_otp) . ")");
        error_log("Student ID: " . $student['id']);
        error_log("Email: $email");
        error_log("Expires: $otp_expiry");

        // Insert new OTP
        $insert_otp = $db->prepare("
            INSERT INTO password_reset_otps (student_id, email, otp, expires_at) 
            VALUES (:student_id, :email, :otp, :expires_at)
        ");
        $insert_otp->execute([
            ':student_id' => $student['id'],
            ':email' => $email,
            ':otp' => $generated_otp,
            ':expires_at' => $otp_expiry
        ]);
        
        // Verify what was actually stored
        $verify_insert = $db->prepare("SELECT id, email, otp, LENGTH(otp) as otp_length, expires_at 
                                        FROM password_reset_otps 
                                        WHERE LOWER(email) = LOWER(:email) 
                                        ORDER BY id DESC LIMIT 1");
        $verify_insert->bindParam(':email', $email);
        $verify_insert->execute();
        $inserted_record = $verify_insert->fetch();
        
        error_log("Inserted OTP Record: " . json_encode($inserted_record));
        error_log("Inserted OTP: " . $inserted_record['otp'] . " (length: " . $inserted_record['otp_length'] . ")");

        // Send OTP email
        $gmailService = new GmailService();
        $subject = 'SIBA - Password Reset OTP';
        $body = "
Dear {$student['name']},

You have requested to reset your password for your SIBA account.

Your One-Time Password (OTP) is: {$generated_otp}

This OTP will expire in 10 minutes.

If you did not request this password reset, please ignore this email.

Best regards,
Sukkur IBA University - Internship Department
        ";

        $email_sent = $gmailService->sendFeedbackEmail($email, $student['name'], $subject, $body);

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

        // Normalize OTP: digits only, always 6 characters
        $otp_clean = preg_replace('/[^0-9]/', '', (string)$otp);
        $otp_str = str_pad($otp_clean, 6, '0', STR_PAD_LEFT);

        // Always fetch the most recent unused OTP for this email (check expiry in PHP to avoid time drift)
        $latest_query = "
            SELECT id, student_id, otp, expires_at
            FROM password_reset_otps
            WHERE LOWER(email) = LOWER(:email) AND used = 0
            ORDER BY id DESC
            LIMIT 1
        ";
        $latest_stmt = $db->prepare($latest_query);
        $latest_stmt->bindParam(':email', $email);
        $latest_stmt->execute();
        $latest = $latest_stmt->fetch();

        if (!$latest) {
            send_json_response(['success' => false, 'message' => 'No valid OTP found. Please request a new OTP.'], 400);
        }

        // Expiry check in PHP (prevents DB/NTP timezone drift issues)
        if (strtotime($latest['expires_at']) < time()) {
            send_json_response(['success' => false, 'message' => 'OTP has expired. Please request a new OTP.'], 400);
        }

        $db_otp_str = str_pad(preg_replace('/[^0-9]/', '', (string)$latest['otp']), 6, '0', STR_PAD_LEFT);

        if ($db_otp_str !== $otp_str) {
            send_json_response(['success' => false, 'message' => 'Invalid or expired OTP. Please check that you entered all 6 digits correctly.'], 400);
        }

        // Generate and store verification token on the matched OTP row
        $student_id = $latest['student_id'];
        $verification_token = base64_encode($student_id . '|' . $email . '|' . time());
        $token_record = $db->prepare("UPDATE password_reset_otps SET verification_token = :token WHERE id = :id");
        $token_record->bindParam(':token', $verification_token);
        $token_record->bindParam(':id', $latest['id']);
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

        // Normalize OTP
        $otp_str = trim((string)$otp);

        // Verify OTP is valid and verified using the latest matching record
        $verify_query = "
            SELECT student_id, expires_at, verification_token
            FROM password_reset_otps 
            WHERE LOWER(email) = LOWER(:email) 
            AND otp = :otp 
            AND used = 0
            ORDER BY id DESC
            LIMIT 1
        ";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->bindParam(':email', $email);
        $verify_stmt->bindParam(':otp', $otp_str);
        $verify_stmt->execute();

        if ($verify_stmt->rowCount() === 0) {
            send_json_response(['success' => false, 'message' => 'Invalid OTP. Please try again.'], 400);
        }

        $otp_record = $verify_stmt->fetch();
        $student_id = $otp_record['student_id'];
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
        $update_query = "UPDATE students SET password = :password WHERE id = :student_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':password', $hashed_password);
        $update_stmt->bindParam(':student_id', $student_id);
        $update_stmt->execute();

        // Mark OTP as used
        $mark_used = $db->prepare("UPDATE password_reset_otps SET used = 1 WHERE LOWER(email) = LOWER(:email) AND otp = :otp");
        $mark_used->bindParam(':email', $email);
        $mark_used->bindParam(':otp', $otp_str);
        $mark_used->execute();

        // Delete all OTPs for this email after a short delay (for safety)
        $delete_otps = $db->prepare("DELETE FROM password_reset_otps WHERE LOWER(email) = LOWER(:email)");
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
