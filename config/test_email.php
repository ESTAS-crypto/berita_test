<?php
/**
 * test_email_complete_fixed.php - SMTP Testing Tool COMPLETE FIXED VERSION
 * 
 * File ini untuk testing konfigurasi SMTP dengan error handling yang sempurna
 */

// Include fixed email configuration
require_once 'email.php';

// Auto-setup untuk development
if (isset($_GET['setup'])) {
    header('Content-Type: application/json');
    ob_start();
    
    try {
        $setup_result = setupPHPMailerForDevelopment();
        ob_clean();
        echo json_encode(['success' => true, 'log' => $setup_result]);
    } catch (Exception $e) {
        ob_clean();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    ob_start();
    
    try {
        switch ($_GET['action']) {
            case 'test_connection':
                $result = testEmailConnection();
                break;
                
            case 'send_test':
                $email = $_GET['email'] ?? '';
                if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $result = ['success' => false, 'message' => 'Invalid email address'];
                } else {
                    $result = sendTestEmail($email);
                }
                break;
                
            case 'validate_app_password':
                $password = $_GET['password'] ?? '';
                $result = validateGmailAppPassword($password);
                break;
                
            case 'check_phpmailer':
                $status = getPHPMailerStatus();
                $result = [
                    'success' => $status['class_exists'],
                    'message' => $status['loaded'] ? 'PHPMailer loaded from: ' . $status['source'] : 'PHPMailer not found',
                    'details' => $status
                ];
                break;
                
            case 'send_reset_test':
                $email = $_GET['email'] ?? '';
                $username = $_GET['username'] ?? 'testuser';
                
                if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $result = ['success' => false, 'message' => 'Invalid email address'];
                } else {
                    $token = bin2hex(random_bytes(32));
                    $reset_result = sendResetEmail($email, $token, $username, 'Test User');
                    $result = [
                        'success' => $reset_result,
                        'message' => $reset_result ? 
                            'Reset email test sent successfully to ' . $email : 
                            'Failed to send reset email test'
                    ];
                }
                break;
                
            default:
                $result = ['success' => false, 'message' => 'Unknown action'];
        }
        
        ob_clean();
        echo json_encode($result);
        
    } catch (Exception $e) {
        ob_clean();
        echo json_encode([
            'success' => false, 
            'message' => 'Error: ' . $e->getMessage(),
            'file' => basename($e->getFile()),
            'line' => $e->getLine()
        ]);
    }
    exit;
}

// Get system status
$requirements = checkEmailRequirements();
$diagnosis = diagnoseEmailIssues();
$phpmailer_status = getPHPMailerStatus();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMTP Test Tool - Complete Fixed Version</title>
    <style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        line-height: 1.6;
        margin: 0;
        padding: 20px;
        background: #f5f5f5;
    }

    .container {
        max-width: 1000px;
        margin: 0 auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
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

    .section {
        margin-bottom: 30px;
        padding: 20px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
    }

    .section h3 {
        margin-top: 0;
        color: #495057;
    }

    .btn {
        background: #007bff;
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        margin-right: 10px;
        margin-bottom: 10px;
        transition: all 0.3s ease;
    }

    .btn:hover {
        background: #0056b3;
        transform: translateY(-2px);
    }

    .btn:disabled {
        background: #6c757d;
        cursor: not-allowed;
        transform: none;
    }

    .btn-success {
        background: #28a745;
    }

    .btn-success:hover {
        background: #1e7e34;
    }

    .btn-warning {
        background: #ffc107;
        color: #212529;
    }

    .btn-warning:hover {
        background: #e0a800;
    }

    .btn-danger {
        background: #dc3545;
    }

    .btn-danger:hover {
        background: #c82333;
    }

    .input-group {
        margin-bottom: 15px;
    }

    .input-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
    }

    .input-group input {
        width: 100%;
        padding: 10px;
        border: 1px solid #ced4da;
        border-radius: 5px;
        font-size: 14px;
        box-sizing: border-box;
    }

    .alert {
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        border: 1px solid transparent;
        display: none;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }

    .alert-danger {
        background: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }

    .alert-warning {
        background: #fff3cd;
        color: #856404;
        border-color: #ffeaa7;
    }

    .alert-info {
        background: #d1ecf1;
        color: #0c5460;
        border-color: #b8daff;
    }

    .config-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    .config-table th,
    .config-table td {
        padding: 10px;
        text-align: left;
        border-bottom: 1px solid #dee2e6;
    }

    .config-table th {
        background: #f8f9fa;
        color: #495057;
        font-weight: 600;
    }

    .status-ok {
        color: #28a745;
        font-weight: bold;
    }

    .status-error {
        color: #dc3545;
        font-weight: bold;
    }

    .code-block {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 5px;
        padding: 15px;
        font-family: 'Courier New', monospace;
        font-size: 12px;
        overflow-x: auto;
        white-space: pre-wrap;
    }

    .loading {
        display: inline-block;
        width: 16px;
        height: 16px;
        border: 2px solid #f3f3f3;
        border-top: 2px solid #007bff;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin-right: 10px;
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    .phpmailer-status {
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }

    .phpmailer-found {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        color: #155724;
    }

    .phpmailer-missing {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
    }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>📧 SMTP Test Tool - Complete Fixed Version</h1>
            <p>Complete email testing tool dengan error handling sempurna</p>
        </div>

        <div class="content">
            <!-- PHPMailer Status -->
            <div class="section">
                <h3>📦 PHPMailer Status</h3>
                <div
                    class="phpmailer-status <?php echo $phpmailer_status['class_exists'] ? 'phpmailer-found' : 'phpmailer-missing'; ?>">
                    <?php if ($phpmailer_status['class_exists']): ?>
                    <h4>✅ PHPMailer Ditemukan!</h4>
                    <p><strong>Source:</strong> <?php echo $phpmailer_status['source']; ?></p>
                    <p><strong>Status:</strong> Ready to use</p>
                    <?php else: ?>
                    <h4>❌ PHPMailer Tidak Ditemukan</h4>
                    <p><strong>Status:</strong>
                        <?php echo $phpmailer_status['loaded'] ? 'Files loaded but class missing' : 'Files not found'; ?>
                    </p>
                    <button class="btn btn-warning" onclick="setupPHPMailer()">🔧 Auto Setup PHPMailer</button>
                    <?php endif; ?>
                </div>
                <button class="btn" onclick="recheckPHPMailer()">🔄 Recheck PHPMailer</button>
                <div id="phpmailerCheck" class="alert"></div>
            </div>

            <!-- Current Configuration -->
            <div class="section">
                <h3>⚙️ Current SMTP Configuration</h3>
                <table class="config-table">
                    <tr>
                        <td>SMTP Host</td>
                        <td><?php echo SMTP_HOST; ?></td>
                    </tr>
                    <tr>
                        <td>SMTP Port</td>
                        <td><?php echo SMTP_PORT; ?></td>
                    </tr>
                    <tr>
                        <td>SMTP Username</td>
                        <td><?php echo SMTP_USERNAME; ?></td>
                    </tr>
                    <tr>
                        <td>SMTP Password</td>
                        <td><?php echo empty(SMTP_PASSWORD) ? '❌ Not set' : '✅ Set (' . strlen(SMTP_PASSWORD) . ' chars)'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>From Email</td>
                        <td><?php echo FROM_EMAIL; ?></td>
                    </tr>
                    <tr>
                        <td>From Name</td>
                        <td><?php echo FROM_NAME; ?></td>
                    </tr>
                </table>
            </div>

            <!-- Connection Test -->
            <div class="section">
                <h3>🔌 SMTP Connection Test</h3>
                <p>Test koneksi ke server SMTP tanpa mengirim email.</p>
                <button class="btn" onclick="testConnection()"
                    <?php echo !$phpmailer_status['class_exists'] ? 'disabled title="PHPMailer required"' : ''; ?>>
                    🔌 Test SMTP Connection
                </button>
                <div id="connectionResult" class="alert"></div>
            </div>

            <!-- Send Test Email -->
            <div class="section">
                <h3>📨 Send Test Email</h3>
                <div class="input-group">
                    <label for="testEmail">Email Address:</label>
                    <input type="email" id="testEmail" placeholder="Enter email address to test"
                        value="<?php echo SMTP_USERNAME; ?>">
                </div>
                <button class="btn btn-success" onclick="sendTestEmail()"
                    <?php echo !$phpmailer_status['class_exists'] ? 'disabled title="PHPMailer required"' : ''; ?>>
                    📨 Send Test Email
                </button>
                <div id="emailResult" class="alert"></div>
            </div>

            <!-- Password Reset Email Test - FIXED -->
            <div class="section">
                <h3>🔑 Test Password Reset Email - FIXED</h3>
                <p>Test template email reset password dengan data dummy.</p>
                <div class="input-group">
                    <label for="resetTestEmail">Email Address:</label>
                    <input type="email" id="resetTestEmail" placeholder="Enter email address"
                        value="<?php echo SMTP_USERNAME; ?>">
                </div>
                <div class="input-group">
                    <label for="resetTestUsername">Username:</label>
                    <input type="text" id="resetTestUsername" placeholder="Enter username" value="testuser">
                </div>
                <button class="btn btn-success" onclick="sendResetTestFixed()"
                    <?php echo !$phpmailer_status['class_exists'] ? 'disabled title="PHPMailer required"' : ''; ?>>
                    🔑 Send Reset Email Test (Fixed)
                </button>
                <div id="resetResult" class="alert"></div>
            </div>

            <!-- Diagnosis -->
            <div class="section">
                <h3>🩺 Diagnosis & Troubleshooting</h3>
                <div class="code-block">
                    <?php foreach ($diagnosis as $issue): ?>
                    <?php echo htmlspecialchars($issue) . "\n"; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    function showLoading(elementId) {
        const element = document.getElementById(elementId);
        element.innerHTML = '<div class="loading"></div>Processing...';
        element.className = 'alert alert-warning';
        element.style.display = 'block';
    }

    function showResult(elementId, success, message, details = null) {
        const element = document.getElementById(elementId);
        let content = (success ? '✅ ' : '❌ ') + message;

        if (details) {
            content += '<br><small><strong>Details:</strong> ' + JSON.stringify(details, null, 2) + '</small>';
        }

        element.innerHTML = content;
        element.className = success ? 'alert alert-success' : 'alert alert-danger';
        element.style.display = 'block';
    }

    function setupPHPMailer() {
        showLoading('phpmailerCheck');

        fetch('?setup=1')
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        showResult('phpmailerCheck', true, 'Setup completed! Please refresh page.');
                        setTimeout(() => window.location.reload(), 3000);
                    } else {
                        showResult('phpmailerCheck', false, 'Setup failed: ' + data.error);
                    }
                } catch (e) {
                    showResult('phpmailerCheck', false, 'Invalid response: ' + text.substring(0, 200));
                }
            })
            .catch(error => {
                showResult('phpmailerCheck', false, 'Request failed: ' + error.message);
            });
    }

    function recheckPHPMailer() {
        showLoading('phpmailerCheck');

        fetch('?action=check_phpmailer')
            .then(response => response.json())
            .then(data => {
                showResult('phpmailerCheck', data.success, data.message, data.details);
                if (data.success) {
                    setTimeout(() => window.location.reload(), 2000);
                }
            })
            .catch(error => {
                showResult('phpmailerCheck', false, 'Request failed: ' + error.message);
            });
    }

    function testConnection() {
        showLoading('connectionResult');

        fetch('?action=test_connection')
            .then(response => response.json())
            .then(data => {
                showResult('connectionResult', data.success, data.message);
            })
            .catch(error => {
                showResult('connectionResult', false, 'Request failed: ' + error.message);
            });
    }

    function sendTestEmail() {
        const email = document.getElementById('testEmail').value;
        if (!email || !isValidEmail(email)) {
            showResult('emailResult', false, 'Please enter a valid email address');
            return;
        }

        showLoading('emailResult');

        fetch('?action=send_test&email=' + encodeURIComponent(email))
            .then(response => response.json())
            .then(data => {
                showResult('emailResult', data.success, data.message);
            })
            .catch(error => {
                showResult('emailResult', false, 'Request failed: ' + error.message);
            });
    }

    function sendResetTestFixed() {
        const email = document.getElementById('resetTestEmail').value;
        const username = document.getElementById('resetTestUsername').value;

        if (!email || !username || !isValidEmail(email)) {
            showResult('resetResult', false, 'Please enter valid email and username');
            return;
        }

        showLoading('resetResult');

        // Use GET method instead of POST to avoid JSON parsing issues
        fetch('?action=send_reset_test&email=' + encodeURIComponent(email) + '&username=' + encodeURIComponent(
                username))
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    showResult('resetResult', data.success, data.message, data.details || data.troubleshooting);
                } catch (e) {
                    showResult('resetResult', false, 'Invalid JSON response: ' + text.substring(0, 200));
                }
            })
            .catch(error => {
                showResult('resetResult', false, 'Request failed: ' + error.message);
            });
    }

    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    </script>
</body>

</html>