<?php
/**
 * Bootstrap File - Application Initialization
 * 
 * This file should be included at the top of all PHP files that need:
 * - Error handling configuration
 * - Environment detection
 * - Timezone and charset settings
 * - Log directory creation
 * 
 * @package Bootstrap
 * @author Sukkur IBA University
 * @version 1.0.0
 * 
 * Usage:
 *   require_once __DIR__ . '/bootstrap.php';
 */

/**
 * Environment Detection
 * 
 * Automatically detects if running in development or production.
 * Development: localhost, 127.0.0.1, or localhost with ports
 * Production: Any other hostname
 * 
 * This affects:
 * - Error display (shown in dev, hidden in prod)
 * - Error logging (always enabled)
 */
if (!defined('ENVIRONMENT')) {
    // Check if we're on localhost or development server
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $developmentHosts = ['localhost', '127.0.0.1', 'localhost:8080', 'localhost:80', 'localhost:3000'];
    
    if (in_array($host, $developmentHosts)) {
        define('ENVIRONMENT', 'development');
    } else {
        define('ENVIRONMENT', 'production');
    }
}

/**
 * Error Reporting Configuration
 * 
 * Development: Show all errors on screen for debugging
 * Production: Hide errors from users, log them to error log
 */
if (ENVIRONMENT === 'development') {
    // Development: Show all errors for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    ini_set('log_errors', '1');
} else {
    // Production: Hide errors from users, log them securely
    error_reporting(E_ALL);
    ini_set('display_errors', '0');           // Don't show errors to users
    ini_set('display_startup_errors', '0');  // Don't show startup errors
    ini_set('log_errors', '1');              // Always log errors
    
    /**
     * Custom Error Handler for Production
     * 
     * Catches all PHP errors and logs them without exposing details to users.
     * This prevents information leakage while still tracking issues.
     */
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        // Log error details to server error log
        error_log(sprintf(
            "PHP Error [%s]: %s in %s on line %d",
            $errno,
            $errstr,
            $errfile,
            $errline
        ));
        
        // Return true to prevent PHP's default error handler from running
        return true;
    });
}

/**
 * Timezone Configuration
 * Set default timezone if not already configured in php.ini
 */
if (!ini_get('date.timezone')) {
    date_default_timezone_set('UTC');
}

/**
 * Character Encoding
 * Ensure UTF-8 encoding for all output
 */
ini_set('default_charset', 'UTF-8');

/**
 * Memory Limit
 * Increase memory limit for file uploads and large operations
 * Default PHP limit is usually 128M, but some operations may need more
 */
ini_set('memory_limit', '128M');

/**
 * Log Directory Setup
 * Create logs directory if it doesn't exist
 * Used for application-specific logs (not PHP error logs)
 */
$logDir = __DIR__ . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}

