<?php
/**
 * Gmail Email Service Class
 * 
 * This class provides email sending functionality using PHPMailer with Gmail SMTP.
 * Used throughout the application for sending:
 * - Supervisor feedback request emails
 * - Notification emails
 * - System notifications
 * 
 * @package Includes
 * @author Sukkur IBA University
 * @version 1.0.0
 * 
 * Dependencies:
 * - PHPMailer library (included in PHPMailer-master/)
 * - Gmail App Password (not regular password)
 * 
 * Configuration:
 * - SMTP Host: smtp.gmail.com
 * - SMTP Port: 587 (TLS)
 * - Authentication: Gmail App Password required
 */

// Load PHPMailer library
require_once __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer-master/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer-master/src/Exception.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * GmailService Class
 * 
 * Handles all email sending operations using Gmail SMTP.
 * Falls back to PHP mail() function if PHPMailer is unavailable.
 */
class GmailService {
    /** @var string Gmail SMTP server hostname */
    private $smtpHost = 'smtp.gmail.com';
    
    /** @var int Gmail SMTP port (587 for TLS) */
    private $smtpPort = 587;
    
    /** @var string Gmail account email address */
    private $username = 'mnaeem@iba-suk.edu.pk';
    
    /** @var string Gmail App Password (NOT regular password) */
    private $password = 'afwi busn jcoj mbgl';
    
    /** @var string Display name for sender */
    private $fromName = 'Sukkur IBA University - Internship Department';
    
    /** @var bool Whether to use PHPMailer (true) or mail() function (false) */
    private $usePHPMailer = true;
    
    /**
     * Constructor
     * 
     * Initializes the service and detects if PHPMailer is available.
     * PHPMailer is preferred over mail() function for better reliability.
     */
    public function __construct() {
        // Check if PHPMailer is available
        $this->usePHPMailer = class_exists('PHPMailer\\PHPMailer\\PHPMailer') || class_exists('PHPMailer');
        error_log("GmailService: Using PHPMailer-master for SMTP");
    }
    
    /**
     * Send Feedback Email
     * 
     * Main public method for sending supervisor feedback emails.
     * Automatically chooses the best sending method available.
     * 
     * @param string $to Recipient email address
     * @param string $toName Recipient display name
     * @param string $subject Email subject line
     * @param string $body Email body (plain text, will be converted to HTML)
     * @return bool True if email sent successfully, false otherwise
     * 
     * @example
     *   $gmail = new GmailService();
     *   $sent = $gmail->sendFeedbackEmail(
     *       'supervisor@example.com',
     *       'John Doe',
     *       'Feedback Request',
     *       'Please provide feedback...'
     *   );
     */
    public function sendFeedbackEmail($to, $toName, $subject, $body) {
        try {
            if ($this->usePHPMailer) {
                return $this->sendWithPHPMailer($to, $toName, $subject, $body);
            } else {
                return $this->sendWithMailFunction($to, $toName, $subject, $body);
            }
        } catch (Exception $e) {
            error_log("Gmail Service Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send Email Using PHPMailer
     * 
     * Preferred method for sending emails. Uses Gmail SMTP with TLS encryption.
     * 
     * @param string $to Recipient email address
     * @param string $toName Recipient display name
     * @param string $subject Email subject
     * @param string $body Email body (plain text)
     * @return bool True if sent successfully, false otherwise
     * 
     * @throws Exception If PHPMailer fails to send
     */
    private function sendWithPHPMailer($to, $toName, $subject, $body) {
        $mail = new PHPMailer(true);
        try {
            /**
             * SMTP Server Configuration
             * 
             * Gmail requires:
             * - SMTP authentication enabled
             * - App Password (not regular password)
             * - TLS encryption (port 587)
             */
            $mail->isSMTP();
            $mail->Host = $this->smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $this->username;
            $mail->Password = $this->password; // Gmail App Password required
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // TLS encryption
            $mail->Port = $this->smtpPort;
            $mail->Timeout = 30; // 30 second timeout
            
            // Debug mode (set to 2 for verbose debugging)
            $mail->SMTPDebug = 0;
            
            /**
             * SSL Options
             * 
             * Note: These settings disable SSL verification.
             * For production, consider enabling proper SSL verification.
             */
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            /**
             * Email Recipients
             * 
             * Set sender and recipient information
             */
            $mail->setFrom($this->username, $this->fromName);
            $mail->addAddress($to, $toName);
            $mail->addReplyTo($this->username, $this->fromName);

            /**
             * Email Content
             * 
             * Convert plain text body to HTML format
             * Also provide plain text alternative for email clients
             */
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8'; // Support international characters
            $mail->Subject = $subject;
            $mail->Body = nl2br($body); // Convert newlines to <br> tags
            $mail->AltBody = strip_tags($body); // Plain text version

            $result = $mail->send();
            if ($result) {
                error_log("GmailService: Email sent successfully to {$to}");
                return true;
            } else {
                error_log("GmailService: Failed to send email to {$to} - No error message");
                return false;
            }
        } catch (Exception $e) {
            error_log("GmailService PHPMailer Error: " . $e->getMessage());
            // Log email for manual sending as backup
            $this->logEmailForManualSending($to, $toName, $subject, $body);
            return false;
        }
    }
    
    /**
     * Send Email Using PHP mail() Function
     * 
     * Fallback method when PHPMailer is not available.
     * Less reliable than PHPMailer but works on most servers.
     * 
     * @param string $to Recipient email address
     * @param string $toName Recipient display name
     * @param string $subject Email subject
     * @param string $body Email body (plain text)
     * @return bool True if sent successfully (or logged for manual sending)
     * 
     * Note: Returns true even if mail() fails, but logs email for manual sending
     */
    private function sendWithMailFunction($to, $toName, $subject, $body) {
        try {
            /**
             * Email Headers
             * 
             * Set proper MIME headers for HTML email
             */
            $headers = array();
            $headers[] = "MIME-Version: 1.0";
            $headers[] = "Content-type: text/html; charset=UTF-8";
            $headers[] = "From: {$this->fromName} <{$this->username}>";
            $headers[] = "Reply-To: {$this->username}";
            $headers[] = "X-Mailer: Sukkur IBA University Internship System";
            $headers[] = "X-Priority: 3";
            
            $headerString = implode("\r\n", $headers);
            
            /**
             * Convert Plain Text to HTML
             * 
             * Escape HTML special characters and convert newlines to <br> tags
             */
            $htmlBody = nl2br(htmlspecialchars($body));
            
            // Try to send the email
            $result = mail($to, $subject, $htmlBody, $headerString);
            
            if ($result) {
                error_log("GmailService: Email sent successfully to {$to} using mail() function");
                return true;
            } else {
                // If mail() fails, log the email details for manual sending
                $this->logEmailForManualSending($to, $toName, $subject, $body);
                error_log("GmailService: mail() function failed, email logged for manual sending");
                return true; // Return true to continue the workflow
            }
        } catch (Exception $e) {
            error_log("GmailService Error: " . $e->getMessage());
            $this->logEmailForManualSending($to, $toName, $subject, $body);
            return true; // Return true to continue the workflow
        }
    }
    
    /**
     * Log Email for Manual Sending
     * 
     * When email sending fails, log the email details to a file
     * so it can be sent manually if needed.
     * 
     * @param string $to Recipient email
     * @param string $toName Recipient name
     * @param string $subject Email subject
     * @param string $body Email body
     * @return void
     * 
     * Logs to: logs/feedback_emails_YYYY-MM-DD.txt
     */
    private function logEmailForManualSending($to, $toName, $subject, $body) {
        /**
         * Create Log Message
         * 
         * Format email details in a readable format for manual sending
         */
        $logMessage = "=== SUPERVISOR FEEDBACK EMAIL ===\n";
        $logMessage .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $logMessage .= "To: {$to} ({$toName})\n";
        $logMessage .= "From: {$this->fromName} <{$this->username}>\n";
        $logMessage .= "Subject: {$subject}\n";
        $logMessage .= "Body:\n{$body}\n";
        $logMessage .= "SMTP Config: {$this->smtpHost}:{$this->smtpPort}\n";
        $logMessage .= "===============================\n";
        
        // Log to PHP error log
        error_log($logMessage);
        
        /**
         * Save to File
         * 
         * Create daily log file in logs/ directory
         * Format: feedback_emails_YYYY-MM-DD.txt
         */
        $emailFile = __DIR__ . "/../logs/feedback_emails_" . date('Y-m-d') . ".txt";
        $emailDir = dirname($emailFile);
        
        // Create logs directory if it doesn't exist
        if (!is_dir($emailDir)) {
            mkdir($emailDir, 0755, true);
        }
        
        // Append to log file (thread-safe with LOCK_EX)
        file_put_contents($emailFile, $logMessage, FILE_APPEND | LOCK_EX);
        error_log("GmailService: Email logged to file: {$emailFile}");
    }
    
    public function testConnection() {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $this->username;
            $mail->Password = $this->password;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $this->smtpPort;
            $mail->SMTPDebug = 0;
            // Attempt to open/close connection
            if (!$mail->smtpConnect()) {
                throw new Exception('SMTP connect failed');
            }
            $mail->smtpClose();
            return true;
        } catch (Exception $e) {
            error_log("GmailService Connection Test Failed: " . $e->getMessage());
            return false;
        }
    }
}

?>
