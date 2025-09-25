<?php
/**
 * Error Handler for BookSwap
 * 
 * Provides comprehensive error handling and logging for the application.
 * 
 * @package BookSwap
 * @version 1.0
 */

// ============================================================================
// ERROR HANDLING CONFIGURATION
// ============================================================================

// Set error reporting based on environment
if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
}

// ============================================================================
// CUSTOM ERROR HANDLER
// ============================================================================

/**
 * Custom error handler for better error management
 * 
 * @param int $errno Error level
 * @param string $errstr Error message
 * @param string $errfile File where error occurred
 * @param int $errline Line number where error occurred
 * @return bool True if error was handled, false otherwise
 */
function custom_error_handler($errno, $errstr, $errfile, $errline) {
    // Don't handle errors that are suppressed with @
    if (error_reporting() === 0) {
        return false;
    }
    
    $error_type = '';
    switch ($errno) {
        case E_ERROR:
            $error_type = 'FATAL ERROR';
            break;
        case E_WARNING:
            $error_type = 'WARNING';
            break;
        case E_PARSE:
            $error_type = 'PARSE ERROR';
            break;
        case E_NOTICE:
            $error_type = 'NOTICE';
            break;
        case E_CORE_ERROR:
            $error_type = 'CORE ERROR';
            break;
        case E_CORE_WARNING:
            $error_type = 'CORE WARNING';
            break;
        case E_COMPILE_ERROR:
            $error_type = 'COMPILE ERROR';
            break;
        case E_COMPILE_WARNING:
            $error_type = 'COMPILE WARNING';
            break;
        case E_USER_ERROR:
            $error_type = 'USER ERROR';
            break;
        case E_USER_WARNING:
            $error_type = 'USER WARNING';
            break;
        case E_USER_NOTICE:
            $error_type = 'USER NOTICE';
            break;
        case E_STRICT:
            $error_type = 'STRICT';
            break;
        case E_RECOVERABLE_ERROR:
            $error_type = 'RECOVERABLE ERROR';
            break;
        case E_DEPRECATED:
            $error_type = 'DEPRECATED';
            break;
        case E_USER_DEPRECATED:
            $error_type = 'USER DEPRECATED';
            break;
        default:
            $error_type = 'UNKNOWN ERROR';
            break;
    }
    
    // Log the error
    $log_message = sprintf(
        "[%s] %s: %s in %s on line %d",
        date('Y-m-d H:i:s'),
        $error_type,
        $errstr,
        $errfile,
        $errline
    );
    
    error_log($log_message);
    
    // Display error in development mode
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
        $display_message = sprintf(
            '<div style="background: #ffebee; border: 1px solid #f44336; padding: 15px; margin: 10px 0; border-radius: 4px; color: #c62828; font-family: monospace;">' .
            '<strong>%s:</strong> %s<br>' .
            '<strong>File:</strong> %s<br>' .
            '<strong>Line:</strong> %d<br>' .
            '<strong>Time:</strong> %s' .
            '</div>',
            $error_type,
            htmlspecialchars($errstr),
            htmlspecialchars($errfile),
            $errline,
            date('Y-m-d H:i:s')
        );
        
        echo $display_message;
    }
    
    // For fatal errors, we might want to show a user-friendly message
    if (in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (!defined('DEVELOPMENT_MODE') || !DEVELOPMENT_MODE) {
            // Show user-friendly error page
            http_response_code(500);
            include __DIR__ . '/../error_pages/500.php';
            exit;
        }
    }
    
    return true;
}

// ============================================================================
// EXCEPTION HANDLER
// ============================================================================

/**
 * Custom exception handler
 * 
 * @param Exception $exception The exception that was thrown
 * @return void
 */
function custom_exception_handler($exception) {
    $log_message = sprintf(
        "[%s] UNCAUGHT EXCEPTION: %s in %s on line %d\nStack trace:\n%s",
        date('Y-m-d H:i:s'),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );
    
    error_log($log_message);
    
    // Display exception in development mode
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
        $display_message = sprintf(
            '<div style="background: #fff3e0; border: 1px solid #ff9800; padding: 15px; margin: 10px 0; border-radius: 4px; color: #e65100; font-family: monospace;">' .
            '<strong>UNCAUGHT EXCEPTION:</strong> %s<br>' .
            '<strong>File:</strong> %s<br>' .
            '<strong>Line:</strong> %d<br>' .
            '<strong>Time:</strong> %s<br>' .
            '<strong>Stack Trace:</strong><br><pre>%s</pre>' .
            '</div>',
            htmlspecialchars($exception->getMessage()),
            htmlspecialchars($exception->getFile()),
            $exception->getLine(),
            date('Y-m-d H:i:s'),
            htmlspecialchars($exception->getTraceAsString())
        );
        
        echo $display_message;
    } else {
        // Show user-friendly error page
        http_response_code(500);
        include __DIR__ . '/../error_pages/500.php';
        exit;
    }
}

// ============================================================================
// FATAL ERROR HANDLER
// ============================================================================

/**
 * Handle fatal errors that occur during shutdown
 * 
 * @return void
 */
function fatal_error_handler() {
    $error = error_get_last();
    
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $log_message = sprintf(
            "[%s] FATAL ERROR: %s in %s on line %d",
            date('Y-m-d H:i:s'),
            $error['message'],
            $error['file'],
            $error['line']
        );
        
        error_log($log_message);
        
        if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
            $display_message = sprintf(
                '<div style="background: #ffebee; border: 1px solid #f44336; padding: 15px; margin: 10px 0; border-radius: 4px; color: #c62828; font-family: monospace;">' .
                '<strong>FATAL ERROR:</strong> %s<br>' .
                '<strong>File:</strong> %s<br>' .
                '<strong>Line:</strong> %d<br>' .
                '<strong>Time:</strong> %s' .
                '</div>',
                htmlspecialchars($error['message']),
                htmlspecialchars($error['file']),
                $error['line'],
                date('Y-m-d H:i:s')
            );
            
            echo $display_message;
        } else {
            // Show user-friendly error page
            http_response_code(500);
            include __DIR__ . '/../error_pages/500.php';
        }
    }
}

// ============================================================================
// INITIALIZE ERROR HANDLERS
// ============================================================================

// Set custom error handler
set_error_handler('custom_error_handler');

// Set custom exception handler
set_exception_handler('custom_exception_handler');

// Register shutdown function for fatal errors
register_shutdown_function('fatal_error_handler');

// ============================================================================
// ERROR REPORTING FUNCTIONS
// ============================================================================

/**
 * Log an error message
 * 
 * @param string $message Error message
 * @param string $level Error level (ERROR, WARNING, INFO, DEBUG)
 * @param array $context Additional context data
 * @return void
 */
function log_error($message, $level = 'ERROR', $context = []) {
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'level' => strtoupper($level),
        'message' => $message,
        'context' => $context,
        'url' => $_SERVER['REQUEST_URI'] ?? 'unknown',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ];
    
    $log_message = sprintf(
        "[%s] %s: %s | URL: %s | IP: %s | Context: %s",
        $log_entry['timestamp'],
        $log_entry['level'],
        $log_entry['message'],
        $log_entry['url'],
        $log_entry['ip'],
        json_encode($log_entry['context'])
    );
    
    error_log($log_message);
}

/**
 * Display a user-friendly error message
 * 
 * @param string $message Error message
 * @param string $type Error type (error, warning, info)
 * @return void
 */
function display_error($message, $type = 'error') {
    $css_class = '';
    $icon = '';
    
    switch ($type) {
        case 'error':
            $css_class = 'alert-danger';
            $icon = 'fas fa-exclamation-circle';
            break;
        case 'warning':
            $css_class = 'alert-warning';
            $icon = 'fas fa-exclamation-triangle';
            break;
        case 'info':
            $css_class = 'alert-info';
            $icon = 'fas fa-info-circle';
            break;
        default:
            $css_class = 'alert-secondary';
            $icon = 'fas fa-info-circle';
    }
    
    echo sprintf(
        '<div class="alert %s alert-dismissible fade show" role="alert">
            <i class="%s me-2"></i>
            %s
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>',
        $css_class,
        $icon,
        htmlspecialchars($message)
    );
}
?> 