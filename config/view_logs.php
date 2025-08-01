<?php
/**
 * view_logs.php
 * Simple log viewer for email debugging
 */

// Handle clear logs action
if (isset($_GET['action']) && $_GET['action'] === 'clear') {
    // Clear PHP error log (be careful with this)
    $error_log_path = ini_get('error_log');
    if ($error_log_path && file_exists($error_log_path)) {
        file_put_contents($error_log_path, '');
        echo "Error log cleared at " . date('Y-m-d H:i:s');
    } else {
        echo "Error log path not found or not accessible";
    }
    exit;
}

// Get PHP error log path
$error_log_path = ini_get('error_log');

// If no error log path, try common locations
if (!$error_log_path) {
    $possible_paths = [
        '/var/log/php_errors.log',
        '/tmp/php_errors.log',
        __DIR__ . '/php_errors.log',
        __DIR__ . '/../logs/php_errors.log'
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            $error_log_path = $path;
            break;
        }
    }
}

// Read recent log entries
$log_content = '';

if ($error_log_path && file_exists($error_log_path)) {
    // Read last 100 lines
    $lines = file($error_log_path);
    if ($lines) {
        $recent_lines = array_slice($lines, -100);
        
        // Filter for email-related entries
        $email_lines = [];
        foreach ($recent_lines as $line) {
            if (stripos($line, 'email') !== false || 
                stripos($line, 'smtp') !== false || 
                stripos($line, 'password reset') !== false ||
                stripos($line, 'phpmailer') !== false) {
                $email_lines[] = $line;
            }
        }
        
        if (!empty($email_lines)) {
            $log_content = implode('', array_slice($email_lines, -50)); // Last 50 email-related entries
        } else {
            $log_content = "No email-related log entries found in recent logs.\n\nLast 10 general log entries:\n" . 
                          implode('', array_slice($recent_lines, -10));
        }
    } else {
        $log_content = "Error reading log file: $error_log_path";
    }
} else {
    $log_content = "PHP error log not found. Common locations checked:\n";
    $log_content .= "- " . ini_get('error_log') . " (php.ini setting)\n";
    $log_content .= "- /var/log/php_errors.log\n";
    $log_content .= "- /tmp/php_errors.log\n";
    $log_content .= "- " . __DIR__ . "/php_errors.log\n";
    $log_content .= "\nTo enable error logging, add to php.ini:\n";
    $log_content .= "log_errors = On\n";
    $log_content .= "error_log = /path/to/php_errors.log\n";
}

// Format log content for better readability
$log_content = htmlspecialchars($log_content);

// Highlight email-related keywords
$keywords = ['email', 'smtp', 'password reset', 'phpmailer', 'error', 'failed', 'success'];
foreach ($keywords as $keyword) {
    $log_content = preg_replace('/(' . preg_quote($keyword, '/') . ')/i', 
                               '<span style="background: yellow; color: black;">$1</span>', 
                               $log_content);
}

// Add timestamp
$log_content = "=== Email Debug Logs (Last Updated: " . date('Y-m-d H:i:s') . ") ===\n\n" . $log_content;

echo $log_content;
?>