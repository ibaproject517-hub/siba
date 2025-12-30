<?php
/**
 * Company Management API Endpoint
 * 
 * This file handles all company-related operations for the admin panel:
 * - Listing all companies
 * - Approving company registrations
 * - Rejecting company registrations
 * - Viewing company details
 * 
 * @package Admin\Backend
 * @author Sukkur IBA University
 * @version 1.0.0
 */

require_once __DIR__ . '/../../database/config.php';

// Set response headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

/**
 * Authentication Check
 * 
 * All endpoints require admin authentication.
 * Token is extracted using centralized get_auth_token() function.
 */
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    /**
     * Database Connection
     * Establish connection using Database class
     */
    $database = new Database();
    $db = $database->getConnection();
    
    /**
     * Token Validation
     * 
     * Token format: base64_encode("$adminId|$email")
     * Decode and extract admin ID and email for verification
     */
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    
    $userId = $tokenParts[0];
    $userEmail = $tokenParts[1];
    
    /**
     * Admin Verification
     * Verify that the token belongs to a valid admin user
     */
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    /**
     * ============================================================================
     * GET REQUEST HANDLER - List All Companies
     * ============================================================================
     * 
     * Returns a list of all registered companies with their details.
     * Includes internship count if company_id column exists in internships table.
     */
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        /**
         * Check if internships table has company_id column
         * This allows us to count internships per company if the relationship exists
         */
        $companyIdColumnExists = false;
        try {
            $colCheck = $db->query("SHOW COLUMNS FROM internships LIKE 'company_id'");
            if ($colCheck && $colCheck->rowCount() > 0) {
                $companyIdColumnExists = true;
            }
        } catch (Exception $e) {
            // Table might not exist or accessible; default to false
            $companyIdColumnExists = false;
        }
        
        /**
         * Build Query
         * 
         * If company_id exists: Include internship count via LEFT JOIN
         * Otherwise: Return companies with 0 internship count
         */
        if ($companyIdColumnExists) {
            $stmt = $db->prepare("
                SELECT c.*, COUNT(i.id) as internship_count 
                FROM companies c 
                LEFT JOIN internships i ON c.id = i.company_id 
                GROUP BY c.id 
                ORDER BY c.created_at DESC
            ");
        } else {
            $stmt = $db->prepare("
                SELECT c.*, 0 as internship_count
                FROM companies c
                ORDER BY c.created_at DESC
            ");
        }
        
        $stmt->execute();
        $companies = $stmt->fetchAll();
        
        send_json_response([
            'success' => true,
            'data' => [
                'companies' => $companies,
                'total' => count($companies)
            ]
        ]);
    }
    
    /**
     * ============================================================================
     * POST REQUEST HANDLER - Company Actions (Approve/Reject)
     * ============================================================================
     * 
     * Handles company approval and rejection actions.
     * 
     * Actions:
     * - approve: Sets approval_status to 'approved', allows company to log in
     * - reject: Deletes company record, prevents login
     */
    elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        /**
         * Parse Request Data
         * 
         * Support multiple input sources:
         * 1. JSON body (preferred)
         * 2. POST data
         * 3. GET parameters (fallback)
         */
        $rawInput = file_get_contents('php://input');
        $input = $rawInput ? json_decode($rawInput, true) : [];
        $action = isset($input['action']) ? $input['action'] : (isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : ''));
        
        /**
         * Extract Company ID
         * Check multiple sources for company_id parameter
         */
        $company_id = 0;
        if (isset($input['company_id'])) {
            $company_id = (int)$input['company_id'];
        } elseif (isset($_POST['company_id'])) {
            $company_id = (int)$_POST['company_id'];
        } elseif (isset($_GET['company_id'])) {
            $company_id = (int)$_GET['company_id'];
        }
        
        if (!$company_id) {
            send_json_response(['success' => false, 'message' => 'Company ID is required'], 400);
        }
        
        /**
         * Action: Approve Company
         * 
         * Sets approval_status to 'approved' and records:
         * - approved_at: Timestamp of approval
         * - approved_by: Admin ID who approved
         * 
         * After approval, company can log in and post internships.
         */
        if ($action === 'approve') {
            $update_stmt = $db->prepare("
                UPDATE companies 
                SET approval_status = 'approved', 
                    approved_at = NOW(), 
                    approved_by = :admin_id 
                WHERE id = :company_id
            ");
            $update_stmt->bindParam(':admin_id', $userId);
            $update_stmt->bindParam(':company_id', $company_id);
            $update_stmt->execute();
            
            send_json_response([
                'success' => true,
                'message' => 'Company approved successfully'
            ]);
        }
        /**
         * Action: Reject Company
         * 
         * Completely removes the company record from the database.
         * This prevents the company from logging in or accessing the system.
         * 
         * Note: This is a hard delete. Consider soft delete if you need audit trail.
         */
        elseif ($action === 'reject') {
            $delete_stmt = $db->prepare("DELETE FROM companies WHERE id = :company_id");
            $delete_stmt->bindParam(':company_id', $company_id);
            $delete_stmt->execute();
            
            send_json_response([
                'success' => true,
                'message' => 'Company rejected and removed successfully'
            ]);
        }
        else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>