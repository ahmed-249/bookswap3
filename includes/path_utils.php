<?php
/**
 * Path Utilities
 * 
 * This file contains helper functions for handling file and URL paths,
 * and defines essential URL constants for the BookSwap application.
 * 
 * @package BookSwap
 * @version 1.0
 */

// ============================================================================
// PATH CONSTANTS
// ============================================================================

/**
 * Directory separator constant for cross-platform compatibility
 */
if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

/**
 * Root path of the application
 */
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(dirname(__FILE__)) . DS);
}

/**
 * Includes directory path
 */
if (!defined('INCLUDES_PATH')) {
    define('INCLUDES_PATH', ROOT_PATH . 'includes' . DS);
}

/**
 * Admin directory path
 */
if (!defined('ADMIN_PATH')) {
    define('ADMIN_PATH', ROOT_PATH . 'admin' . DS);
}

/**
 * Uploads directory path
 */
if (!defined('UPLOADS_PATH')) {
    define('UPLOADS_PATH', ROOT_PATH . 'uploads' . DS);
}

// ============================================================================
// URL CONSTANTS
// ============================================================================

/**
 * Get the base URL of the application
 * 
 * @return string Base URL with protocol and host (for external use), or relative for internal links
 */
function get_base_url($absolute = false) {
    if ($absolute) {
        $protocol = (defined('FORCE_HTTPS') && FORCE_HTTPS) ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'];
        $script_name = dirname($_SERVER['SCRIPT_NAME']);
        $script_name = str_replace('/admin', '', $script_name);
        $base_url = rtrim($protocol . $host . $script_name, '/') . '/';
        return $base_url;
    } else {
        // Always return root-relative for internal links
        $script_name = dirname($_SERVER['SCRIPT_NAME']);
        $script_name = str_replace('/admin', '', $script_name);
        $base_url = rtrim($script_name, '/') . '/';
        if ($base_url === '//') $base_url = '/';
        return $base_url;
    }
}

/**
 * Define BASE_URL as root-relative for internal links
 */
if (!defined('BASE_URL')) {
    define('BASE_URL', get_base_url(false));
}

/**
 * Define ROOT_URL if not already defined
 * This is the main application URL
 */
if (!defined('ROOT_URL')) {
    define('ROOT_URL', rtrim(BASE_URL, '/'));
}

/**
 * Define ADMIN_URL if not already defined
 */
if (!defined('ADMIN_URL')) {
    define('ADMIN_URL', rtrim(ROOT_URL, '/') . '/admin');
}

/**
 * Define UPLOADS_URL if not already defined
 */
if (!defined('UPLOADS_URL')) {
    define('UPLOADS_URL', '/uploads');
}

/**
 * Define ASSETS_URL if not already defined
 */
if (!defined('ASSETS_URL')) {
    define('ASSETS_URL', '/assets/');
}

// ============================================================================
// PATH UTILITY FUNCTIONS
// ============================================================================

/**
 * Get the absolute path from a relative path
 * 
 * @param string $path Relative path
 * @return string Absolute path
 */
function get_absolute_path($path) {
    // Validate input
    if (empty($path)) {
        return ROOT_PATH;
    }
    
    // If already absolute, return as is
    if (strpos($path, ROOT_PATH) === 0) {
        return $path;
    }
    
    // Convert all to forward slashes for consistency
    $path = str_replace('\\', '/', $path);
    
    // Remove any leading slash
    $path = ltrim($path, '/');
    
    // Return the absolute path
    return ROOT_PATH . $path;
}

/**
 * Get the URL path from a file system path
 * 
 * @param string $path File system path
 * @return string URL path
 */
function get_url_path($path) {
    // Validate input
    if (empty($path)) {
        return '/';
    }
    
    // Convert backslashes to forward slashes
    $path = str_replace('\\', '/', $path);
    
    // Remove the document root from the path
    $doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $url_path = str_replace($doc_root, '', $path);
    
    // Ensure leading slash
    $url_path = '/' . ltrim($url_path, '/');
    
    return $url_path;
}

/**
 * Ensure a directory exists and is writable
 * 
 * @param string $dir Directory path
 * @return bool True if directory exists and is writable, false otherwise
 */
function ensure_directory($dir) {
    // Validate input
    if (empty($dir)) {
        return false;
    }
    
    // Sanitize directory path
    $dir = rtrim($dir, DS);
    
    if (!file_exists($dir)) {
        return @mkdir($dir, 0755, true);
    }
    return is_writable($dir);
}

/**
 * Get the relative path between two paths
 * 
 * @param string $from Starting path
 * @param string $to Target path
 * @return string Relative path
 */
function get_relative_path($from, $to) {
    // Validate inputs
    if (empty($from) || empty($to)) {
        return './';
    }
    
    $from = str_replace('\\', '/', $from);
    $to = str_replace('\\', '/', $to);
    
    $from = explode('/', rtrim($from, '/'));
    $to = explode('/', rtrim($to, '/'));
    
    while (count($from) && count($to) && ($from[0] == $to[0])) {
        array_shift($from);
        array_shift($to);
    }
    
    $relative = str_repeat('../', count($from)) . implode('/', $to);
    return $relative === '' ? './' : $relative;
}
