<?php
/**
 * send_reset_test_fixed.php - COMPLETE FIXED VERSION
 * File untuk testing email reset password yang bekerja di localhost
 * 
 * Cara menggunakan:
 * 1. Akses langsung: http://localhost/send_reset_test_fixed.php
 * 2. Dengan parameter: http://localhost/send_reset_test_fixed.php?email=test@gmail.com&username=testuser
 * 3. Melalui POST request atau form
 */

// FORCE OUTPUT BUFFERING & ERROR HANDLING
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start output buffering to prevent any unwanted output
ob_start();

// DEBUGGING: Log semua request
error_log("=== SEND RESET TEST REQUEST ===");
error_log("Method: " . $_SERVER['REQUEST_METHOD']);
error_log("URI: " . $_SERVER['REQUEST_URI']);
error_log("GET: " . print_r($_GET, true));
error_log("POST: " . print_r($_POST, true));

try {
    // STEP 1: Include email configuration
    $email_config_files = [
        __DIR__ . '/email.php',
        __DIR__ . '/config/email.php',
        __DIR__ . '/../config/email.php',
        'email.php'
    ];
    
    $config_loaded = false;
    foreach ($email_config_files as $file) {
        if (file_exists($file)) {
            require_once $file;
            $config_loaded = true;
            error_log("Email config loaded from: $file");
            break;
        }
    }
    
    if (!$config_loaded) {
        throw new Exception('Email configuration file (email.php) not found. Please ensure email.php exists in the same directory.');
    }

    // STEP 2: Handle different request methods
    $email = '';
    $username = '';
    $full_name = '';
    $token = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle POST data
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
        $token = isset($_POST['token']) ? $_POST['token'] : bin2hex(random_bytes(32));
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Handle GET parameters
        $email = isset($_GET['email']) ? trim($_GET['email']) : '';
        $username = isset($_GET['username']) ? trim($_GET['username']) : '';
        $full_name = isset($_GET['full_name']) ? trim($_GET['full_name']) : '';
        $token = isset($_GET['token']) ? $_GET['token'] : bin2hex(random_bytes(32));
    }
    
    // STEP 3: Check if this is a direct browser access (show form)
    if (empty($email) && empty($username)) {
        // Clear output buffer and show HTML form
        ob_clean();
        showTestForm();
        exit;
    }
    
    // STEP 4: Validate input
    if (empty($email)) {
        throw new Exception('Email address is required');
    }
    
    if (empty($username)) {
        throw new Exception('Username is required');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email address format: ' . $email);
    }
    
    // Set default values
    if (empty($full_name)) {
        $full_name = 'Test User - ' . $username;
    }
    
    if (empty($token)) {
        $token = bin2hex(random_bytes(32));
    }
    
    // STEP 5: Check email system availability
    if (!function_exists('isPHPMailerAvailable')) {
        throw new Exception('Email functions not available. Please check email.php configuration.');
    }
    
    if (!isPHPMailerAvailable()) {
        $status = function_exists('getPHPMailerStatus') ? getPHPMailerStatus() : [];
        throw new Exception('PHPMailer not available. Status: ' . json_encode($status));
    }
    
    // STEP 6: Send reset email
    error_log("Attempting to send reset email to: $email, username: $username");
    
    if (!function_exists('sendResetEmail')) {
        throw new Exception('sendResetEmail function not found in email.php');
    }
    
    $result = sendResetEmail($email, $token, $username, $full_name);
    
    // STEP 7: Return result
    ob_clean();
    
    if (isset($_GET['format']) && $_GET['format'] === 'json') {
        // Return JSON response
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $result,
            'message' => $result ? 
                'Reset email sent successfully to ' . $email : 
                'Failed to send reset email. Check error logs for details.',
            'data' => [
                'email' => $email,
                'username' => $username,
                'full_name' => $full_name,
                'token_preview' => substr($token, 0, 8) . '...',
                'timestamp' => date('Y-m-d H:i:s'),
                'smtp_host' => defined('SMTP_HOST') ? SMTP_HOST : 'Not configured'
            ]
        ], JSON_PRETTY_PRINT);
    } else {
        // Return HTML response
        showResult($result, $email, $username, $token, $full_name);
    }
    
} catch (Exception $e) {
    error_log("Send reset test error: " . $e->getMessage());
    error_log("File: " . $e->getFile() . " Line: " . $e->getLine());
    
    ob_clean();
    
    if (isset($_GET['format']) && $_GET['format'] === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'error_details' => [
                'file' => basename($e->getFile()),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]
        ], JSON_PRETTY_PRINT);
    } else {
        showError($e->getMessage(), $e);
    }
} finally {
    ob_end_flush();
}

/**
 * Show HTML form for manual testing
 */
function showTestForm() {
    $default_email = defined('SMTP_USERNAME') ? SMTP_USERNAME : 'test@example.com';
    ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Reset Password Email - Fixed Version</title>
    <style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        line-height: 1.6;
        margin: 0;
        padding: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
    }

    .container {
        max-width: 600px;
        margin: 50px auto;
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }

    .header {
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
        padding: 30px;
        text-align: center;
    }

    .content {
        padding: 30px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #495057;
    }

    .form-group input {
        width: 100%;
        padding: 12px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 16px;
        transition: border-color 0.3s ease;
        box-sizing: border-box;
    }

    .form-group input:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    }

    .btn {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        border: none;
        padding: 15px 30px;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        width: 100%;
        margin-bottom: 10px;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
    }

    .btn-secondary {
        background: linear-gradient(135deg, #6c757d, #495057);
    }

    .config-info {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        margin-top: 20px;
        font-size: 14px;
    }

    .config-info h4 {
        margin-top: 0;
        color: #495057;
    }

    .status-ok {
        color: #28a745;
        font-weight: bold;
    }

    .status-error {
        color: #dc3545;
        font-weight: bold;
    }

    .alert {
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }

    .alert-info {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #b8daff;
    }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>🔑 Test Reset Password Email</h1>
            <p>Fixed Version - Ready for Localhost Testing</p>
        </div>

        <div class="content">
            <div class="alert alert-info">
                <strong>ℹ️ Info:</strong> File ini sudah diperbaiki untuk bekerja di localhost.
                Isi form di bawah untuk mengirim test email reset password.
            </div>

            <form id="testForm" method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                <div class="form-group">
                    <label for="email">📧 Email Address</label>
                    <input type="email" id="email" name="email" required
                        placeholder="Enter email address to receive test email"
                        value="<?php echo htmlspecialchars($default_email); ?>">
                </div>

                <div class="form-group">
                    <label for="username">👤 Username</label>
                    <input type="text" id="username" name="username" required placeholder="Enter username for test"
                        value="testuser">
                </div>

                <div class="form-group">
                    <label for="full_name">📝 Full Name (Optional)</label>
                    <input type="text" id="full_name" name="full_name" placeholder="Enter full name for test"
                        value="Test User">
                </div>

                <button type="submit" class="btn">
                    🚀 Send Test Reset Email
                </button>

                <button type="button" class="btn btn-secondary" onclick="sendAsJson()">
                    📊 Send Test (JSON Response)
                </button>
            </form>

            <div class="config-info">
                <h4>📋 Current Email Configuration</h4>
                <p><strong>SMTP Host:</strong>
                    <?php echo defined('SMTP_HOST') ? SMTP_HOST : '<span class="status-error">Not configured</span>'; ?>
                </p>
                <p><strong>SMTP Username:</strong>
                    <?php echo defined('SMTP_USERNAME') ? SMTP_USERNAME : '<span class="status-error">Not configured</span>'; ?>
                </p>
                <p><strong>PHPMailer Status:</strong>
                    <?php 
                        if (function_exists('isPHPMailerAvailable') && isPHPMailerAvailable()) {
                            echo '<span class="status-ok">✅ Available</span>';
                        } else {
                            echo '<span class="status-error">❌ Not Available</span>';
                        }
                        ?>
                </p>
                <p><strong>OpenSSL:</strong>
                    <?php echo extension_loaded('openssl') ? '<span class="status-ok">✅ Enabled</span>' : '<span class="status-error">❌ Disabled</span>'; ?>
                </p>
            </div>
        </div>
    </div>

    <script>
    function sendAsJson() {
        const form = document.getElementById('testForm');
        const formData = new FormData(form);

        const params = new URLSearchParams();
        for (let [key, value] of formData) {
            params.append(key, value);
        }
        params.append('format', 'json');

        window.open('?' + params.toString(), '_blank');
    }

    // Auto-focus first input
    document.getElementById('email').focus();
    </script>
</body>

</html>
<?php
}

/**
 * Show success/error result
 */
function showResult($success, $email, $username, $token, $full_name) {
    ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Result - Reset Password Email</title>
    <style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        line-height: 1.6;
        margin: 0;
        padding: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
    }

    .container {
        max-width: 600px;
        margin: 50px auto;
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }

    .header {
        background: <?php echo $success ? 'linear-gradient(135deg, #28a745, #20c997)': 'linear-gradient(135deg, #dc3545, #c82333)';
        ?>;
        color: white;
        padding: 30px;
        text-align: center;
    }

    .content {
        padding: 30px;
    }

    .result-box {
        background: <?php echo $success ? '#d4edda': '#f8d7da';
        ?>;
        color: <?php echo $success ? '#155724': '#721c24';
        ?>;
        border: 1px solid <?php echo $success ? '#c3e6cb': '#f5c6cb';
        ?>;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .details {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        margin-top: 20px;
    }

    .btn {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        margin-right: 10px;
        transition: all 0.3s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
        text-decoration: none;
        color: white;
    }

    .btn-secondary {
        background: linear-gradient(135deg, #6c757d, #495057);
    }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1><?php echo $success ? '✅ Email Sent Successfully!' : '❌ Email Failed'; ?></h1>
            <p><?php echo $success ? 'Test reset email has been sent' : 'Failed to send test email'; ?></p>
        </div>

        <div class="content">
            <div class="result-box">
                <h3><?php echo $success ? '🎉 Success!' : '⚠️ Error Occurred'; ?></h3>
                <p>
                    <?php if ($success): ?>
                    Reset password email has been successfully sent to
                    <strong><?php echo htmlspecialchars($email); ?></strong>
                    <?php else: ?>
                    Failed to send reset password email. Please check your SMTP configuration and error logs.
                    <?php endif; ?>
                </p>
            </div>

            <div class="details">
                <h4>📋 Test Details</h4>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($username); ?></p>
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($full_name); ?></p>
                <p><strong>Token (preview):</strong> <?php echo substr($token, 0, 8); ?>...</p>
                <p><strong>Timestamp:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                <p><strong>SMTP Server:</strong>
                    <?php echo defined('SMTP_HOST') ? SMTP_HOST . ':' . SMTP_PORT : 'Not configured'; ?></p>
            </div>

            <?php if (!$success): ?>
            <div class="details">
                <h4>🔧 Troubleshooting Tips</h4>
                <ul>
                    <li>Check if PHPMailer is properly installed</li>
                    <li>Verify SMTP credentials in email.php</li>
                    <li>Ensure Gmail App Password is correct (16 characters)</li>
                    <li>Check internet connection</li>
                    <li>Review PHP error logs</li>
                    <li>Test SMTP connection first</li>
                </ul>
            </div>
            <?php endif; ?>

            <div style="margin-top: 30px;">
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn">
                    🔄 Send Another Test
                </a>

                <a href="test_email.php" class="btn btn-secondary">
                    🔧 SMTP Test Tool
                </a>

                <a href="view_logs.php" class="btn btn-secondary">
                    📋 View Logs
                </a>
            </div>
        </div>
    </div>
</body>

</html>
<?php
}

/**
 * Show error page
 */
function showError($message, $exception = null) {
    ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error - Reset Password Test</title>
    <style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        line-height: 1.6;
        margin: 0;
        padding: 20px;
        background: linear-gradient(135deg, #dc3545, #c82333);
        min-height: 100vh;
    }

    .container {
        max-width: 600px;
        margin: 50px auto;
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }

    .header {
        background: linear-gradient(135deg, #dc3545, #c82333);
        color: white;
        padding: 30px;
        text-align: center;
    }

    .content {
        padding: 30px;
    }

    .error-box {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .btn {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        margin-right: 10px;
        transition: all 0.3s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
        text-decoration: none;
        color: white;
    }

    .debug-info {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        margin-top: 20px;
        font-family: monospace;
        font-size: 12px;
    }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>❌ Error Occurred</h1>
            <p>Something went wrong with the email test</p>
        </div>

        <div class="content">
            <div class="error-box">
                <h3>⚠️ Error Message</h3>
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>

            <?php if ($exception): ?>
            <div class="debug-info">
                <h4>🐛 Debug Information</h4>
                <p><strong>File:</strong> <?php echo basename($exception->getFile()); ?></p>
                <p><strong>Line:</strong> <?php echo $exception->getLine(); ?></p>
                <p><strong>Trace:</strong></p>
                <pre><?php echo htmlspecialchars($exception->getTraceAsString()); ?></pre>
            </div>
            <?php endif; ?>

            <div style="margin-top: 30px;">
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn">
                    🔄 Try Again
                </a>

                <a href="test_email.php" class="btn">
                    🔧 Check Configuration
                </a>
            </div>
        </div>
    </div>
</body>

</html>
<?php
}
?>