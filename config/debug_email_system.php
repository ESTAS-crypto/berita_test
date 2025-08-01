<?php
/**
 * debug_email_system.php
 * File debug lengkap untuk troubleshooting masalah email
 */

header('Content-Type: text/plain; charset=utf-8');

echo "=== EMAIL SYSTEM DEBUG REPORT ===\n";
echo "Generated at: " . date('Y-m-d H:i:s') . "\n\n";

// 1. PHP Configuration
echo "1. PHP CONFIGURATION:\n";
echo "PHP Version: " . phpversion() . "\n";
echo "Error Reporting: " . error_reporting() . "\n";
echo "Display Errors: " . ini_get('display_errors') . "\n";
echo "Log Errors: " . ini_get('log_errors') . "\n";
echo "Error Log: " . ini_get('error_log') . "\n";
echo "Output Buffering: " . (ob_get_level() > 0 ? 'Yes (Level: ' . ob_get_level() . ')' : 'No') . "\n";
echo "Allow URL fopen: " . (ini_get('allow_url_fopen') ? 'Yes' : 'No') . "\n";
echo "\n";

// 2. Extensions
echo "2. REQUIRED EXTENSIONS:\n";
$required_extensions = ['openssl', 'curl', 'mbstring', 'json'];
foreach ($required_extensions as $ext) {
    echo "- $ext: " . (extension_loaded($ext) ? '✅ Loaded' : '❌ Missing') . "\n";
}
echo "\n";

// 3. File System
echo "3. FILE SYSTEM:\n";
echo "Current Directory: " . __DIR__ . "\n";
echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "\n";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";

$email_files = [
    'email.php',
    'email_fixed.php',
    'send_reset_test.php',
    'send_reset_test_fixed.php'
];

foreach ($email_files as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "- $file: ✅ Found (" . filesize($path) . " bytes, " . date('Y-m-d H:i:s', filemtime($path)) . ")\n";
    } else {
        echo "- $file: ❌ Missing\n";
    }
}
echo "\n";

// 4. Include email configuration
echo "4. EMAIL CONFIGURATION:\n";
try {
    if (file_exists(__DIR__ . '/email.php')) {
        require_once __DIR__ . '/email.php';
        echo "✅ email.php loaded successfully\n";
    } elseif (file_exists(__DIR__ . '/email_fixed.php')) {
        require_once __DIR__ . '/email_fixed.php';
        echo "✅ email_fixed.php loaded successfully\n";
    } else {
        throw new Exception("No email configuration file found");
    }
    
    // Check constants
    $smtp_constants = ['SMTP_HOST', 'SMTP_PORT', 'SMTP_USERNAME', 'SMTP_PASSWORD', 'FROM_EMAIL', 'FROM_NAME'];
    foreach ($smtp_constants as $const) {
        if (defined($const)) {
            $value = constant($const);
            if ($const === 'SMTP_PASSWORD') {
                echo "- $const: " . (empty($value) ? '❌ Empty' : '✅ Set (' . strlen($value) . ' chars)') . "\n";
            } else {
                echo "- $const: $value\n";
            }
        } else {
            echo "- $const: ❌ Not defined\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error loading email config: " . $e->getMessage() . "\n";
}
echo "\n";

// 5. PHPMailer Status
echo "5. PHPMAILER STATUS:\n";
try {
    if (function_exists('getPHPMailerStatus')) {
        $status = getPHPMailerStatus();
        echo "- Loaded: " . ($status['loaded'] ? '✅ Yes' : '❌ No') . "\n";
        echo "- Class Exists: " . ($status['class_exists'] ? '✅ Yes' : '❌ No') . "\n";
        echo "- Source: " . $status['source'] . "\n";
        echo "- Version: " . $status['version'] . "\n";
    } else {
        echo "❌ getPHPMailerStatus function not available\n";
    }
} catch (Exception $e) {
    echo "❌ Error checking PHPMailer: " . $e->getMessage() . "\n";
}
echo "\n";

// 6. Network Connectivity
echo "6. NETWORK CONNECTIVITY:\n";
if (defined('SMTP_HOST') && defined('SMTP_PORT')) {
    $host = SMTP_HOST;
    $port = SMTP_PORT;
    
    echo "Testing connection to $host:$port...\n";
    
    if (function_exists('fsockopen')) {
        $connection = @fsockopen($host, $port, $errno, $errstr, 10);
        if ($connection) {
            echo "✅ Can connect to $host:$port\n";
            fclose($connection);
        } else {
            echo "❌ Cannot connect to $host:$port - Error: $errstr ($errno)\n";
        }
    } else {
        echo "❌ fsockopen function not available\n";
    }
} else {
    echo "❌ SMTP host/port not configured\n";
}
echo "\n";

// 7. Test Email Functions
echo "7. EMAIL FUNCTIONS TEST:\n";
$email_functions = ['isPHPMailerAvailable', 'createMailer', 'sendResetEmail', 'sendTestEmail'];
foreach ($email_functions as $func) {
    echo "- $func: " . (function_exists($func) ? '✅ Available' : '❌ Missing') . "\n";
}
echo "\n";

// 8. Test createMailer
echo "8. CREATE MAILER TEST:\n";
try {
    if (function_exists('createMailer')) {
        $mail = createMailer();
        echo "✅ Mailer created successfully\n";
        echo "- Host: " . $mail->Host . "\n";
        echo "- Port: " . $mail->Port . "\n";
        echo "- Username: " . $mail->Username . "\n";
        echo "- SMTPAuth: " . ($mail->SMTPAuth ? 'Yes' : 'No') . "\n";
        echo "- SMTPSecure: " . $mail->SMTPSecure . "\n";
    } else {
        echo "❌ createMailer function not available\n";
    }
} catch (Exception $e) {
    echo "❌ Error creating mailer: " . $e->getMessage() . "\n";
}
echo "\n";

// 9. Server Environment
echo "9. SERVER ENVIRONMENT:\n";
echo "Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "\n";
echo "Request Method: " . $_SERVER['REQUEST_METHOD'] . "\n";
echo "Content Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'Not set') . "\n";
echo "HTTP Host: " . ($_SERVER['HTTP_HOST'] ?? 'Not set') . "\n";
echo "HTTPS: " . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'Yes' : 'No') . "\n";
echo "User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'Not set') . "\n";
echo "\n";

// 10. Memory and Limits
echo "10. MEMORY AND LIMITS:\n";
echo "Memory Limit: " . ini_get('memory_limit') . "\n";
echo "Max Execution Time: " . ini_get('max_execution_time') . "s\n";
echo "Current Memory Usage: " . round(memory_get_usage() / 1024 / 1024, 2) . " MB\n";
echo "Peak Memory Usage: " . round(memory_get_peak_usage() / 1024 / 1024, 2) . " MB\n";
echo "\n";

// 11. POST/JSON Data Test
echo "11. REQUEST DATA TEST:\n";
echo "Request Method: " . $_SERVER['REQUEST_METHOD'] . "\n";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "POST Data:\n";
    if (!empty($_POST)) {
        print_r($_POST);
    } else {
        echo "No POST data\n";
    }
    
    echo "\nRaw Input:\n";
    $raw_input = file_get_contents('php://input');
    if (!empty($raw_input)) {
        echo "Length: " . strlen($raw_input) . " bytes\n";
        echo "Content: " . substr($raw_input, 0, 200) . (strlen($raw_input) > 200 ? '...' : '') . "\n";
        
        // Try to parse JSON
        $json_data = json_decode($raw_input, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "✅ Valid JSON data\n";
            print_r($json_data);
        } else {
            echo "❌ Invalid JSON: " . json_last_error_msg() . "\n";
        }
    } else {
        echo "No raw input data\n";
    }
} else {
    echo "Not a POST request\n";
}
echo "\n";

// 12. Error Log Check
echo "12. ERROR LOG CHECK:\n";
$error_log_path = ini_get('error_log');
if ($error_log_path && file_exists($error_log_path)) {
    echo "Error log path: $error_log_path\n";
    echo "Error log size: " . filesize($error_log_path) . " bytes\n";
    echo "Last modified: " . date('Y-m-d H:i:s', filemtime($error_log_path)) . "\n";
    
    // Read last few lines
    $lines = file($error_log_path);
    if ($lines) {
        $recent_lines = array_slice($lines, -10);
        echo "\nLast 10 error log entries:\n";
        foreach ($recent_lines as $line) {
            echo "  " . trim($line) . "\n";
        }
    }
} else {
    echo "Error log not found or not configured\n";
}
echo "\n";

// 13. Gmail App Password Validation
echo "13. GMAIL APP PASSWORD VALIDATION:\n";
if (defined('SMTP_PASSWORD') && !empty(SMTP_PASSWORD)) {
    $password = SMTP_PASSWORD;
    $clean_password = preg_replace('/\s+/', '', $password);
    
    echo "Password length: " . strlen($password) . " characters\n";
    echo "Clean password length: " . strlen($clean_password) . " characters\n";
    echo "Contains spaces: " . (strlen($password) !== strlen($clean_password) ? 'Yes' : 'No') . "\n";
    echo "Is alphanumeric: " . (ctype_alnum($clean_password) ? 'Yes' : 'No') . "\n";
    echo "Expected format: " . (strlen($clean_password) === 16 && ctype_alnum($clean_password) ? '✅ Valid' : '❌ Invalid') . "\n";
    
    if (function_exists('validateGmailAppPassword')) {
        $validation = validateGmailAppPassword($password);
        echo "Validation result: " . ($validation['valid'] ? '✅ Valid' : '❌ Invalid') . "\n";
        echo "Validation message: " . $validation['message'] . "\n";
    }
} else {
    echo "❌ SMTP_PASSWORD not set\n";
}
echo "\n";

// 14. File Permissions
echo "14. FILE PERMISSIONS:\n";
$files_to_check = [
    __DIR__,
    __DIR__ . '/email.php',
    __DIR__ . '/email_fixed.php',
    __DIR__ . '/send_reset_test.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        $perms_str = substr(sprintf('%o', $perms), -4);
        echo "- " . basename($file) . ": $perms_str " . (is_readable($file) ? '(readable)' : '(not readable)') . "\n";
    }
}
echo "\n";

// 15. Composer Check
echo "15. COMPOSER CHECK:\n";
$composer_paths = [
    __DIR__ . '/vendor/autoload.php',
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php'
];

$composer_found = false;
foreach ($composer_paths as $path) {
    if (file_exists($path)) {
        echo "✅ Composer autoload found: $path\n";
        $composer_found = true;
        
        // Check if PHPMailer is installed via Composer
        $phpmailer_path = dirname($path) . '/phpmailer/phpmailer/src/PHPMailer.php';
        if (file_exists($phpmailer_path)) {
            echo "✅ PHPMailer installed via Composer\n";
        } else {
            echo "❌ PHPMailer not found in Composer packages\n";
        }
        break;
    }
}

if (!$composer_found) {
    echo "❌ Composer autoload not found\n";
    echo "Suggestion: Run 'composer require phpmailer/phpmailer' in project directory\n";
}
echo "\n";

// 16. Manual PHPMailer Check
echo "16. MANUAL PHPMAILER CHECK:\n";
$manual_paths = [
    __DIR__ . '/PHPMailer/src/',
    __DIR__ . '/phpmailer/src/',
    __DIR__ . '/../PHPMailer/src/',
    __DIR__ . '/../lib/PHPMailer/src/'
];

$manual_found = false;
foreach ($manual_paths as $path) {
    if (file_exists($path . 'PHPMailer.php')) {
        echo "✅ Manual PHPMailer found: $path\n";
        echo "  - PHPMailer.php: " . (file_exists($path . 'PHPMailer.php') ? '✅' : '❌') . "\n";
        echo "  - SMTP.php: " . (file_exists($path . 'SMTP.php') ? '✅' : '❌') . "\n";
        echo "  - Exception.php: " . (file_exists($path . 'Exception.php') ? '✅' : '❌') . "\n";
        $manual_found = true;
        break;
    }
}

if (!$manual_found) {
    echo "❌ Manual PHPMailer installation not found\n";
    echo "Suggestion: Download PHPMailer from GitHub and extract to PHPMailer/src/\n";
}
echo "\n";

// 17. Final Recommendations
echo "17. FINAL RECOMMENDATIONS:\n";

$issues = [];
$solutions = [];

// Check for common issues
if (!function_exists('getPHPMailerStatus')) {
    $issues[] = "Email configuration not loaded";
    $solutions[] = "Ensure email.php or email_fixed.php exists and is included";
}

if (function_exists('getPHPMailerStatus')) {
    $status = getPHPMailerStatus();
    if (!$status['class_exists']) {
        $issues[] = "PHPMailer class not available";
        $solutions[] = "Install PHPMailer: composer require phpmailer/phpmailer";
    }
}

if (!extension_loaded('openssl')) {
    $issues[] = "OpenSSL extension missing";
    $solutions[] = "Enable extension=openssl in php.ini";
}

if (defined('SMTP_PASSWORD') && strlen(trim(str_replace(' ', '', SMTP_PASSWORD))) !== 16) {
    $issues[] = "Invalid Gmail App Password format";
    $solutions[] = "Use 16-character Gmail App Password (not regular password)";
}

if (!empty($issues)) {
    echo "❌ ISSUES FOUND:\n";
    foreach ($issues as $i => $issue) {
        echo "  " . ($i + 1) . ". $issue\n";
    }
    
    echo "\n✅ SOLUTIONS:\n";
    foreach ($solutions as $i => $solution) {
        echo "  " . ($i + 1) . ". $solution\n";
    }
} else {
    echo "✅ No critical issues found!\n";
}

echo "\n=== END OF DEBUG REPORT ===\n";
?>