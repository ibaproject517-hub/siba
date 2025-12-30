<?php
require_once __DIR__ . '/../database/config.php';

class NotificationService {
    private $db;
    private static $schemaEnsured = false;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();

        if (!self::$schemaEnsured) {
            $this->ensureNotificationsSchema();
            self::$schemaEnsured = true;
        }
    }
    
    /**
     * Create a new notification
     */
    public function createNotification($data) {
        try {
            $sql = "
                INSERT INTO notifications 
                (student_id, admin_id, user_id, user_type, title, message, action_type, priority) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $data['student_id'] ?? null,
                $data['admin_id'] ?? null,
                $data['student_id'] ?? $data['admin_id'] ?? 0,
                $data['user_type'],
                $data['title'],
                $data['message'],
                $data['action_type'] ?? 'general',
                $data['priority'] ?? 'medium'
            ]);
            
            if ($result) {
                $notificationId = $this->db->lastInsertId();
                
                // Log the notification creation
                $this->logNotification($notificationId, 'browser', 'pending');
                
                // Send real-time notification
                $this->sendRealTimeNotification($notificationId);
                
                return $notificationId;
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Error creating notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send real-time notification to user
     */
    private function sendRealTimeNotification($notificationId) {
        try {
            // Get notification details
            $stmt = $this->db->prepare("
                SELECT n.*, 
                       s.name as student_name, s.email as student_email,
                       a.name as admin_name, a.email as admin_email
                FROM notifications n
                LEFT JOIN students s ON n.student_id = s.id
                LEFT JOIN admin a ON n.admin_id = a.id
                WHERE n.id = ?
            ");
            $stmt->execute([$notificationId]);
            $notification = $stmt->fetch();
            
            if (!$notification) return false;
            
            // Get user sessions for real-time delivery
            $userId = $notification['user_type'] === 'student' ? $notification['student_id'] : $notification['admin_id'];
            $sessions = $this->getActiveUserSessions($userId, $notification['user_type']);
            
            // Send to all active sessions
            foreach ($sessions as $session) {
                $this->sendToSession($session['session_token'], $notification);
            }
            
            // Mark as sent
            $stmt = $this->db->prepare("UPDATE notifications SET is_sent = TRUE, sent_at = NOW() WHERE id = ?");
            $stmt->execute([$notificationId]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error sending real-time notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get active user sessions
     */
    private function getActiveUserSessions($userId, $userType) {
        try {
            $stmt = $this->db->prepare("
                SELECT session_token, last_activity 
                FROM user_sessions 
                WHERE user_id = ? AND user_type = ? AND is_active = TRUE 
                AND last_activity > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
            ");
            $stmt->execute([$userId, $userType]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Error getting user sessions: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Send notification to specific session (placeholder for WebSocket/SSE implementation)
     */
    private function sendToSession($sessionToken, $notification) {
        // This would integrate with WebSocket or Server-Sent Events
        // For now, we'll store it for the frontend to poll
        try {
            $stmt = $this->db->prepare("
                INSERT INTO notification_logs (notification_id, delivery_method, status, delivered_at)
                VALUES (?, 'browser', 'sent', NOW())
            ");
            $stmt->execute([$notification['id']]);
        } catch (Exception $e) {
            error_log("Error logging notification delivery: " . $e->getMessage());
        }
    }
    
    /**
     * Log notification delivery attempt
     */
    private function logNotification($notificationId, $method, $status, $error = null) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO notification_logs (notification_id, delivery_method, status, error_message)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$notificationId, $method, $status, $error]);
        } catch (Exception $e) {
            error_log("Error logging notification: " . $e->getMessage());
        }
    }
    
    /**
     * Get notifications for user
     */
    public function getUserNotifications($userId, $userType, $limit = 50, $unreadOnly = false) {
        try {
            $whereClause = $userType === 'student' ? 
                "WHERE n.student_id = ?" : 
                "WHERE (n.admin_id = ? OR n.user_type = 'admin')";
            
            if ($unreadOnly) {
                $whereClause .= " AND n.is_read = FALSE";
            }
            
            $sql = "
                SELECT n.*, 
                       s.name as student_name, 
                       a.name as admin_name
                FROM notifications n
                LEFT JOIN students s ON n.student_id = s.id
                LEFT JOIN admin a ON n.admin_id = a.id
                $whereClause
                ORDER BY n.created_at DESC
                LIMIT ?
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Error getting user notifications: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId, $userId, $userType) {
        try {
            $whereClause = $userType === 'student' ? 
                "WHERE id = ? AND student_id = ?" : 
                "WHERE id = ? AND (admin_id = ? OR user_type = 'admin')";
            
            $stmt = $this->db->prepare("
                UPDATE notifications 
                SET is_read = TRUE, read_at = NOW() 
                $whereClause
            ");
            $stmt->execute([$notificationId, $userId]);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error marking notification as read: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get unread count for user
     */
    public function getUnreadCount($userId, $userType) {
        try {
            $whereClause = $userType === 'student' ? 
                "WHERE student_id = ? AND is_read = FALSE" : 
                "WHERE (admin_id = ? OR user_type = 'admin') AND is_read = FALSE";
            
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM notifications $whereClause");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            error_log("Error getting unread count: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Create specific notification types
     */
    public function notifyRegistrationSubmission($studentId, $formData) {
        return $this->createNotification([
            'student_id' => $studentId,
            'user_type' => 'student',
            'title' => 'Registration Submitted',
            'message' => 'Your internship registration has been submitted successfully and is pending admin approval.',
            'type' => 'registration_status',
            'action_type' => 'registration_submit',
            'priority' => 'medium'
        ]);
    }
    
    public function notifyAdminRegistrationSubmission($studentId, $formData) {
        return $this->createNotification([
            'admin_id' => null, // Notify all admins
            'user_type' => 'admin',
            'title' => 'New Registration Submission',
            'message' => "Student has submitted a new internship registration form for review.",
            'type' => 'registration_status',
            'action_type' => 'registration_submit',
            'related_id' => $studentId,
            'priority' => 'high'
        ]);
    }
    
    public function notifyRegistrationApproval($studentId, $adminId) {
        return $this->createNotification([
            'student_id' => $studentId,
            'user_type' => 'student',
            'title' => 'Registration Approved',
            'message' => 'Your internship registration has been approved by the admin.',
            'type' => 'registration_status',
            'action_type' => 'registration_approve',
            'priority' => 'high'
        ]);
    }
    
    public function notifyRegistrationRejection($studentId, $adminId, $reason = '') {
        return $this->createNotification([
            'student_id' => $studentId,
            'user_type' => 'student',
            'title' => 'Registration Rejected',
            'message' => 'Your internship registration has been rejected. ' . $reason,
            'type' => 'registration_status',
            'action_type' => 'registration_reject',
            'priority' => 'high'
        ]);
    }
    
    public function notifyProblemReport($studentId, $reportId) {
        return $this->createNotification([
            'student_id' => $studentId,
            'user_type' => 'student',
            'title' => 'Problem Report Submitted',
            'message' => 'Your problem report has been submitted and is under review.',
            'type' => 'problem_report',
            'action_type' => 'problem_report',
            'related_id' => $reportId,
            'priority' => 'medium'
        ]);
    }
    
    public function notifyAdminProblemReport($studentId, $reportId) {
        return $this->createNotification([
            'admin_id' => null, // Notify all admins
            'user_type' => 'admin',
            'title' => 'New Problem Report',
            'message' => 'A student has submitted a new problem report that requires attention.',
            'type' => 'problem_report',
            'action_type' => 'problem_report',
            'related_id' => $reportId,
            'priority' => 'high'
        ]);
    }
    
    public function notifyApplicationSubmission($studentId, $applicationId) {
        return $this->createNotification([
            'student_id' => $studentId,
            'user_type' => 'student',
            'title' => 'Application Submitted',
            'message' => 'Your internship application has been submitted successfully.',
            'type' => 'application_status',
            'action_type' => 'application_submit',
            'related_id' => $applicationId,
            'priority' => 'medium'
        ]);
    }
    
    /**
     * Clean up expired notifications
     */
    public function cleanupExpiredNotifications() {
        try {
            $stmt = $this->db->prepare("DELETE FROM notifications WHERE expires_at IS NOT NULL AND expires_at < NOW()");
            $stmt->execute();
            
            return $stmt->rowCount();
        } catch (Exception $e) {
            error_log("Error cleaning up expired notifications: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Ensure notifications table can auto-increment IDs
     */
    private function ensureNotificationsSchema() {
        $this->ensureTableAutoIncrement('notifications');
        $this->ensureTableAutoIncrement('notification_logs');
    }

    private function ensureTableAutoIncrement(string $table) {
        try {
            $this->db->exec("ALTER TABLE `{$table}` MODIFY COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT");
        } catch (Exception $e) {
            error_log("NotificationService schema check ({$table}.id auto increment) failed: " . $e->getMessage());
        }

        $this->cleanupZeroIdRows($table);
    }

    private function cleanupZeroIdRows(string $table) {
        try {
            $this->db->exec("DELETE FROM `{$table}` WHERE `id` = 0");
            $stmt = $this->db->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM `{$table}`");
            $nextId = (int)($stmt ? $stmt->fetchColumn() : 1);
            $nextId = max(1, $nextId);
            $this->db->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = {$nextId}");
        } catch (Exception $e) {
            error_log("NotificationService cleanup failed for {$table}: " . $e->getMessage());
        }
    }
}

// Helper function to send JSON response
if (!function_exists('send_json_response')) {
    function send_json_response($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
?>
