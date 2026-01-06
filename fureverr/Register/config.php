<?php
/**
 * Database Configuration for Furever Care
 * This file centralizes database settings for easy deployment across different environments
 */

// Database configuration
// Change these values to match your IIS/Windows Server environment
$dbHost = "localhost";        // Change to your database server IP/hostname
$dbUser = "root";             // Change to your database username
$dbPass = 'Pa$$word1';                 // Change to your database password
$dbPass = ""; 
$dbName = "furevercare";      // Change to your database name

// Alternative configurations for different environments
// Uncomment and modify as needed:

// For IIS with SQL Server:
// $dbHost = "localhost\\SQLEXPRESS";
// $dbUser = "your_username";
// $dbPass = "your_password";
// $dbName = "furevercare";

// For remote database:
// $dbHost = "your-server-ip";
// $dbUser = "your_username";
// $dbPass = "your_password";
// $dbName = "furevercare";

// Error reporting (enable for debugging)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);

// Session configuration (only set if session is not active and no output sent)
if (!headers_sent() && session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
} else {
    // If session is already active, suppress the warnings by using @ operator
    @ini_set('session.cookie_httponly', 1);
    @ini_set('session.use_only_cookies', 1);
    @ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
}

// Timezone setting
date_default_timezone_set('UTC');

/**
 * Database connection function
 * Returns a mysqli connection object
 */
function getDatabaseConnection() {
    global $dbHost, $dbUser, $dbPass, $dbName;
    
    try {
        $db = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
        
        if ($db->connect_error) {
            // Log detailed error information
            $error_msg = "Database connection failed: " . $db->connect_error;
            error_log($error_msg);
            
            // In development, show more details
            if (ini_get('display_errors')) {
                die("Database Connection Error: " . $db->connect_error . 
                    "<br>Host: " . $dbHost . 
                    "<br>User: " . $dbUser . 
                    "<br>Database: " . $dbName);
            }
            
            return false;
        }
        
        // Set charset to UTF-8
        $db->set_charset("utf8mb4");
        
        return $db;
    } catch (Exception $e) {
        error_log("Database connection exception: " . $e->getMessage());
        if (ini_get('display_errors')) {
            die("Database Connection Exception: " . $e->getMessage());
        }
        return false;
    }
}

/**
 * Safe redirect function
 * Prevents header issues by ensuring no output is sent before redirect
 */
function safeRedirect($url) {
    // Clear any output buffer
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    header("Location: " . $url);
    exit();
}

/**
 * Check if user is logged in
 * Returns true if user has valid session
 */
function isLoggedIn() {
    return isset($_SESSION['display_name']) && !empty($_SESSION['display_name']);
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        safeRedirect('index.php');
    }
}

/**
 * Get user role safely
 */
function getUserRole() {
    return $_SESSION['role'] ?? 'User';
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return getUserRole() === $role;
}
?>
