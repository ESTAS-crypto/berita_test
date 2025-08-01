<?php
// auth_check.php - FIXED VERSION

// Mulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Disable error display untuk production (tapi tetap log)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Function untuk cek apakah headers sudah dikirim
function canSendHeaders() {
    return !headers_sent();
}

// Function untuk logout dengan error handling
function logout() {
    // Clear all session data
    $_SESSION = array();
    
    // Destroy session cookie if exists
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        if (canSendHeaders()) {
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
    }
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login dengan JavaScript fallback
    if (canSendHeaders()) {
        header("Location: ../login.php?logout=success");
        exit();
    } else {
        // JavaScript fallback jika headers sudah dikirim
        echo '<script>window.location.href = "../login.php?logout=success";</script>';
        exit();
    }
}

// Function untuk cek role admin
function checkAdminRole() {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        error_log("Access denied for user: " . ($_SESSION['username'] ?? 'unknown') . " with role: " . ($_SESSION['user_role'] ?? 'none'));
        
        // Set error message
        $_SESSION['error_message'] = 'Akses ditolak. Anda harus login sebagai admin.';
        
        // Clear session for security
        logout();
    }
}

// Function untuk cek apakah user adalah admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Function untuk cek apakah user adalah penulis
function isPenulis() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'penulis';
}

// Function untuk cek multiple roles
function hasRole($roles) {
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    
    $userRole = $_SESSION['user_role'] ?? '';
    return in_array($userRole, $roles);
}

// Function untuk generate CSRF token
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Function untuk validasi CSRF token
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Function untuk get current user info
function getCurrentUser() {
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
        return [
            'id' => $_SESSION['user_id'] ?? 0,
            'username' => $_SESSION['username'] ?? 'Unknown',
            'role' => $_SESSION['user_role'] ?? 'user',
            'email' => $_SESSION['user_email'] ?? '',
            'full_name' => $_SESSION['full_name'] ?? ''
        ];
    }
    return null;
}

// Function untuk update last activity
function updateLastActivity() {
    $_SESSION['last_activity'] = time();
}

// Function untuk cek session timeout
function checkSessionTimeout($timeout = 1800) { // Default 30 minutes
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        // Session expired
        session_unset();
        session_destroy();
        
        if (canSendHeaders()) {
            header("Location: ../login.php?error=session_timeout");
            exit();
        } else {
            echo '<script>window.location.href = "../login.php?error=session_timeout";</script>';
            exit();
        }
    }
    
    // Update last activity
    updateLastActivity();
}

// Function untuk security headers dengan error handling
function setSecurityHeaders() {
    if (canSendHeaders()) {
        // Prevent clickjacking
        header('X-Frame-Options: DENY');
        
        // Prevent MIME sniffing
        header('X-Content-Type-Options: nosniff');
        
        // XSS Protection
        header('X-XSS-Protection: 1; mode=block');
        
        // Referrer Policy
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

// Function untuk log user activity
function logUserActivity($action, $details = '') {
    $user = getCurrentUser();
    if ($user) {
        error_log("User Activity - ID: {$user['id']}, Username: {$user['username']}, Action: $action, Details: $details");
    }
}

// Cek apakah user sudah login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    if (canSendHeaders()) {
        header("Location: ../login.php");
        exit();
    } else {
        echo '<script>window.location.href = "../login.php";</script>';
        exit();
    }
}

// Main security checks
try {
    // Set security headers
    setSecurityHeaders();
    
    // Check session timeout (30 minutes default)
    checkSessionTimeout();
    
    // Validate session data integrity
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['username']) || !isset($_SESSION['user_role'])) {
        error_log("Invalid session data detected");
        logout();
    }
    
    // For admin pages, check admin role
    $current_script = basename($_SERVER['SCRIPT_NAME']);
    $admin_only_pages = [
        'dashboard.php',
        'users.php', 
        'user.php',
        'categories.php',
        'kategori.php',
        'settings.php',
        'articles.php',
        'manage_articles.php'
    ];
    
    if (in_array($current_script, $admin_only_pages)) {
        checkAdminRole();
    }
    
    // Log page access
    logUserActivity('page_access', $_SERVER['REQUEST_URI']);
    
} catch (Exception $e) {
    error_log("Auth check error: " . $e->getMessage());
    
    // Secure fallback
    session_destroy();
    if (canSendHeaders()) {
        header("Location: ../login.php?error=security_error");
        exit();
    } else {
        echo '<script>window.location.href = "../login.php?error=security_error";</script>';
        exit();
    }
}

// Generate CSRF token for forms
$csrf_token = generateCSRFToken();

// Make current user data available globally
$current_user = getCurrentUser();

// Helper function for permission checks in views
function canAccess($required_roles) {
    return hasRole($required_roles);
}

// Helper function to display user-friendly role names
function getRoleDisplayName($role) {
    $roles = [
        'admin' => 'Administrator',
        'penulis' => 'Penulis',
        'pembaca' => 'Pembaca'
    ];
    
    return $roles[$role] ?? ucfirst($role);
}
?>