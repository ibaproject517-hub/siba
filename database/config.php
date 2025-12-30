<?php
/**
 * Database Configuration File
 * 
 * This file handles:
 * 1. Database connection configuration
 * 2. Centralized authentication token extraction
 * 3. Utility functions used across the application
 * 
 * @package Database
 * @author Sukkur IBA University
 * @version 1.0.0
 */

/**
 * Database Configuration
 * 
 * Supports multiple configuration methods (in priority order):
 * 1. Environment variables (for production servers like InfinityFree)
 * 2. config.local.php file (for local development)
 * 3. Default values (fallback)
 * 
 * To use local development config:
 * - Copy config.local.php.example to config.local.php
 * - Update credentials in config.local.php
 */

// Check for environment variables first (for production servers like InfinityFree)
// Environment variables are preferred for production as they're more secure
$db_host = getenv('DB_HOST') ?: (defined('DB_HOST') ? DB_HOST : 'sql307.infinityfree.com');
$db_name = getenv('DB_NAME') ?: (defined('DB_NAME') ? DB_NAME : 'if0_40505285_iba');
$db_user = getenv('DB_USER') ?: (defined('DB_USER') ? DB_USER : 'if0_40505285');
$db_pass = getenv('DB_PASS') ?: (defined('DB_PASS') ? DB_PASS : 'naeembhutto321');

// Allow local override via config.local.php (create this file for local development)
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
    $db_host = defined('DB_HOST') ? DB_HOST : $db_host;
    $db_name = defined('DB_NAME') ? DB_NAME : $db_name;
    $db_user = defined('DB_USER') ? DB_USER : $db_user;
    $db_pass = defined('DB_PASS') ? DB_PASS : $db_pass;
}

// Define constants if not already defined
if (!defined('DB_HOST')) define('DB_HOST', $db_host);
if (!defined('DB_NAME')) define('DB_NAME', $db_name);
if (!defined('DB_USER')) define('DB_USER', $db_user);
if (!defined('DB_PASS')) define('DB_PASS', $db_pass);

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                    PDO::ATTR_PERSISTENT => false,
                    PDO::ATTR_EMULATE_PREPARES => false
                )
            );
        } catch(PDOException $exception) {
            // Log error instead of displaying it (security)
            error_log("Database connection error: " . $exception->getMessage());
            // Don't expose database details in production
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                throw new Exception("Connection error: " . $exception->getMessage());
            } else {
                throw new Exception("Database connection failed. Please contact administrator.");
            }
        }
        
        return $this->conn;
    }
}

/**
 * ============================================================================
 * UTILITY FUNCTIONS
 * ============================================================================
 * These functions are used throughout the application for common operations.
 */

/**
 * Sanitize user input to prevent XSS attacks
 * 
 * @param string $data Raw user input
 * @return string Sanitized string safe for HTML output
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Generate a cryptographically secure random token
 * 
 * @param int $length Token length in bytes (default: 32 = 64 hex characters)
 * @return string Hexadecimal token string
 */
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Hash a password using PHP's password_hash() (bcrypt)
 * 
 * @param string $password Plain text password
 * @return string Hashed password (60 characters)
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify a password against a hash
 * 
 * @param string $password Plain text password to verify
 * @param string $hash Stored password hash
 * @return bool True if password matches, false otherwise
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Send JSON response and exit
 * 
 * Standardized JSON response function used by all API endpoints.
 * Sets proper headers and HTTP status code.
 * 
 * @param array $data Response data (should include 'success' key)
 * @param int $status_code HTTP status code (default: 200)
 * @return void Exits script execution
 * 
 * @example
 *   send_json_response(['success' => true, 'data' => $result]);
 *   send_json_response(['success' => false, 'message' => 'Error'], 400);
 */
function send_json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *'); // CORS header
    echo json_encode($data);
    exit();
}

/**
 * Validate email address format
 * 
 * @param string $email Email address to validate
 * @return string|false Valid email address or false if invalid
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate that required fields are present and not empty
 * 
 * @param array $fields Array of required field names
 * @param array $data Data array to validate
 * @return array Array of missing field names (empty if all present)
 * 
 * @example
 *   $missing = validate_required_fields(['name', 'email'], $_POST);
 *   if (!empty($missing)) {
 *       send_json_response(['success' => false, 'message' => 'Missing: ' . implode(', ', $missing)], 400);
 *   }
 */
function validate_required_fields($fields, $data) {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            $missing[] = $field;
        }
    }
    return $missing;
}

/**
 * Centralized Authentication Token Extraction
 * 
 * This function retrieves authentication tokens from multiple sources.
 * Used by ALL API endpoints for authentication.
 * 
 * Token Sources (checked in priority order):
 * 1. Query parameter: ?token=...
 * 2. Authorization header: Authorization: Bearer <token>
 * 3. X-Auth-Token header: X-Auth-Token: <token>
 * 
 * Token Format:
 * - Base64 encoded string: base64_encode("$userId|$email")
 * - Example: base64_encode("1|admin@example.com")
 * 
 * @return string|null The authentication token, or null if not found
 * 
 * @example
 *   // Frontend usage:
 *   fetch('backend/endpoint.php?token=' + token)
 *   // OR
 *   fetch('backend/endpoint.php', {
 *     headers: { 'Authorization': 'Bearer ' + token }
 *   })
 * 
 * @example
 *   // Backend usage:
 *   $token = get_auth_token();
 *   if (!$token) {
 *       send_json_response(['success' => false, 'message' => 'Token required'], 401);
 *   }
 */
function get_auth_token(): ?string {
    // Priority 1: Check query parameter (most common for GET requests)
    // Example: backend/endpoint.php?token=abc123
    if (!empty($_GET['token'])) {
        return trim((string)$_GET['token']);
    }

    // Priority 2: Check Authorization header (standard HTTP auth)
    // Handles different server configurations (Apache, Nginx, etc.)
    $authHeader = null;
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        // Standard Authorization header
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        // Some servers use REDIRECT_HTTP_AUTHORIZATION
        $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } else {
        // Fallback: Use getallheaders() if available (Apache only)
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        } elseif (isset($headers['HTTP_AUTHORIZATION'])) {
            $authHeader = $headers['HTTP_AUTHORIZATION'];
        } elseif (isset($headers['X-Auth-Token'])) {
            // Custom header without Bearer prefix
            return trim((string)$headers['X-Auth-Token']);
        }
    }

    // Extract token from Bearer authorization header
    // Format: "Bearer <token>" or "bearer <token>"
    if ($authHeader && preg_match('/Bearer\\s+(\\S+)/i', $authHeader, $m)) {
        return $m[1];
    }

    return null;
}
?>
