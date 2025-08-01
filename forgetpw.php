<?php
session_start();

// Include database configuration
include 'config/config.php';

// Variables for messages
$error_message = '';
$success_message = '';
$info_message = '';

// Check if user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: index.php");
    exit();
}

// Create password_resets table if not exists (run this once)
$create_table_query = "
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `token_index` (`token`),
  KEY `user_id` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
";

mysqli_query($koneksi, $create_table_query);


require_once 'config/email.php';

// Function to send email (dummy implementation - replace with real email service)
function sendResetEmail($email, $token, $username, $full_name = '') {
    // DEVELOPMENT MODE - Hanya log untuk testing
    // Ganti dengan function dari email_config.php untuk production
    
    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/reset_password.php?token=" . $token;
    
    // Log untuk development
    $log_message = "
    =================
    PASSWORD RESET REQUEST (DEVELOPMENT MODE)
    =================
    To: $email
    Username: $username
    Full Name: $full_name
    Reset Link: $reset_link
    Token: $token
    Expires: " . date('Y-m-d H:i:s', strtotime('+1 hour')) . "
    =================
    ";
    
    error_log($log_message);
    
    // Untuk production, uncomment baris berikut dan comment return true di bawah:
    // return sendResetEmailDummy($email, $token, $username, $full_name);
    
    require_once 'config/email.php';
return sendResetEmailDummy($email, $token, $username, $full_name); // Return true untuk development/demo
}

// Function untuk rate limiting (mencegah spam)
function checkResetRateLimit($email, $limit_minutes = 5) {
    global $koneksi;
    
    $query = "SELECT COUNT(*) as reset_count 
              FROM password_resets 
              WHERE email = ? 
              AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)";
    
    $stmt = mysqli_prepare($koneksi, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "si", $email, $limit_minutes);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        
        return $row['reset_count'] == 0;
    }
    
    require_once 'config/email.php';
return sendResetEmailDummy($email, $token, $username, $full_name);
}

// Process forget password form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_or_username = sanitize_input($_POST['email_or_username']);
    
    if (empty($email_or_username)) {
        $error_message = "Email atau username harus diisi!";
    } else {
        // Check if user exists
        $query = "SELECT id, username, email, full_name, is_banned FROM users WHERE email = ? OR username = ?";
        $stmt = mysqli_prepare($koneksi, $query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $email_or_username, $email_or_username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($user = mysqli_fetch_assoc($result)) {
                // Check if user is banned
                if ($user['is_banned'] == 1) {
                    $error_message = "Akun ini sedang di-ban. Tidak dapat melakukan reset password.";
                } else {
                    // Check rate limiting (max 1 request per 5 minutes)
                    if (!checkResetRateLimit($user['email'], 10)) {
                        $error_message = "Anda sudah meminta reset password dalam 5 menit terakhir. Silakan tunggu sebentar sebelum mencoba lagi.";
                    } else {
                        // Generate reset token
                        $token = bin2hex(random_bytes(32));
                        $expires_at = date('Y-m-d H:i:s', strtotime('+30 minutes')); // Token expires in 1 hour
                        
                        // Delete old reset tokens for this user
                        $delete_old = "DELETE FROM password_resets WHERE user_id = ?";
                        $delete_stmt = mysqli_prepare($koneksi, $delete_old);
                        mysqli_stmt_bind_param($delete_stmt, "i", $user['id']);
                        mysqli_stmt_execute($delete_stmt);
                        
                        // Insert new reset token
                        $insert_query = "INSERT INTO password_resets (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)";
                        $insert_stmt = mysqli_prepare($koneksi, $insert_query);
                        
                        if ($insert_stmt) {
                            mysqli_stmt_bind_param($insert_stmt, "isss", $user['id'], $user['email'], $token, $expires_at);
                            
                            if (mysqli_stmt_execute($insert_stmt)) {
                                // Send reset email
                                if (sendResetEmail($user['email'], $token, $user['username'], $user['full_name'])) {
                                    $success_message = "Link reset password telah dikirim ke email Anda. Silakan cek email (termasuk folder spam).";
                                    $info_message = "Link akan kadaluarsa dalam 1 jam. Jika tidak menerima email dalam 5 menit, coba request ulang.";
                                    
                                    // Log aktivitas
                                    error_log("Password reset requested for user: " . $user['username'] . " (ID: " . $user['id'] . ")");
                                } else {
                                    $error_message = "Gagal mengirim email reset. Silakan coba lagi nanti atau hubungi administrator.";
                                }
                            } else {
                                $error_message = "Terjadi kesalahan sistem. Silakan coba lagi.";
                            }
                            
                            mysqli_stmt_close($insert_stmt);
                        } else {
                            $error_message = "Terjadi kesalahan sistem. Silakan coba lagi.";
                        }
                    }
                }
            } else {
                // Don't reveal if user exists or not for security
                $success_message = "Jika email/username tersebut terdaftar, link reset password akan dikirim ke email yang terkait.";
                $info_message = "Link akan kadaluarsa dalam 1 jam. Jika tidak menerima email, pastikan email/username yang dimasukkan benar.";
                
                // Log attempt untuk monitoring
                error_log("Password reset attempt for non-existent user/email: " . $email_or_username);
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $error_message = "Terjadi kesalahan sistem. Silakan coba lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forget Password - Sorot Dunia</title>
    <link rel="icon" href="img/icon.webp" type="image/webp" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
    .d-flex a {
        text-decoration: none;
        color: #333;
    }

    .d-flex a:hover {
        text-decoration: none;
    }

    .background-image {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        z-index: -1;
    }

    .btn-outline-primary {
        color: #007bff;
        border-color: #007bff;
    }

    .btn-outline-primary:hover {
        color: #fff;
        background-color: #007bff;
        border-color: #007bff;
    }

    /* Main Container */
    .login-container {
        height: 100vh;
        display: flex;
        align-items: center;
        padding: 20px;
    }

    /* Login Card */
    .login-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        padding: 40px 35px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        width: 100%;
        max-width: 450px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        animation: slideIn 0.6s ease-out;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .login-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
    }

    /* Title */
    .login-title {
        font-size: 2rem;
        font-weight: 600;
        text-align: center;
        margin-bottom: 15px;
        color: #333;
        letter-spacing: -0.5px;
    }

    .login-subtitle {
        text-align: center;
        color: #666;
        font-size: 14px;
        margin-bottom: 30px;
        line-height: 1.6;
    }

    /* Form Elements */
    .form-label {
        font-weight: 500;
        color: #555;
        margin-bottom: 8px;
    }

    .form-control {
        border: 2px solid #e1e5e9;
        border-radius: 12px;
        padding: 12px 16px;
        font-size: 16px;
        transition: all 0.3s ease;
        background: rgba(255, 255, 255, 0.9);
    }

    .form-control:focus {
        border-color: #ff6b35;
        box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
        background: white;
    }

    .btn-reset {
        background: linear-gradient(135deg, #ff6b35, #f7931e);
        border: none;
        border-radius: 12px;
        padding: 14px 20px;
        font-size: 16px;
        font-weight: 600;
        color: white;
        width: 100%;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-reset:hover {
        background: linear-gradient(135deg, #f7931e, #e67e22);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(255, 107, 53, 0.3);
    }

    .btn-reset:active {
        transform: translateY(0);
    }

    .btn-reset:disabled {
        background: linear-gradient(135deg, #6c757d, #495057);
        transform: none;
        box-shadow: none;
        cursor: not-allowed;
    }

    .footer-links {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 15px;
        margin-top: 25px;
        flex-wrap: wrap;
    }

    .footer-links a {
        color: #666;
        text-decoration: none;
        font-size: 14px;
        transition: color 0.3s ease;
        padding: 5px 10px;
        border-radius: 6px;
    }

    .footer-links a:hover {
        color: #ff6b35;
        background: rgba(255, 107, 53, 0.1);
    }

    .divider {
        color: #999;
        font-weight: 300;
    }

    /* Alert Messages */
    .alert {
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 20px;
        border: none;
        font-size: 14px;
    }

    .alert-danger {
        background-color: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-left: 4px solid #dc3545;
    }

    .alert-success {
        background-color: rgba(40, 167, 69, 0.1);
        color: #28a745;
        border-left: 4px solid #28a745;
    }

    .alert-info {
        background-color: rgba(23, 162, 184, 0.1);
        color: #17a2b8;
        border-left: 4px solid #17a2b8;
    }

    /* Loading spinner */
    .spinner-border-sm {
        width: 1rem;
        height: 1rem;
    }

    /* Password strength indicator */
    .form-text {
        font-size: 12px;
        color: #6c757d;
        margin-top: 5px;
    }

    /* Responsive Design */
    @media (max-width: 991px) {
        .login-card {
            margin: 20px;
            padding: 30px 25px;
            max-width: 450px;
        }

        .login-title {
            font-size: 1.75rem;
        }

        .footer-links {
            flex-direction: row;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .divider {
            display: block;
            text-align: center;
            margin: 5px 0;
        }

        .login-container {
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .login-container {
            padding: 15px;
        }

        .login-card {
            padding: 25px 20px;
            margin: 15px;
        }

        .login-title {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .login-subtitle {
            font-size: 13px;
            margin-bottom: 25px;
        }
    }

    @media (min-width: 992px) {
        .login-card {
            max-width: 420px;
            width: 420px;
        }

        .login-container {
            justify-content: flex-start;
            padding-left: 8%;
        }
    }

    /* Success animation */
    .success-animation {
        animation: successPulse 0.6s ease-out;
    }

    @keyframes successPulse {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.05);
        }

        100% {
            transform: scale(1);
        }
    }
    </style>
</head>

<body>
    <img src="img/bg_login.webp" alt="Background Image" class="background-image">

    <div class="login-container">
        <div class="login-card">
            <h2 class="login-title">
                <i class="fas fa-key me-2" style="color: #ff6b35;"></i>
                Reset Password
            </h2>
            <p class="login-subtitle">
                Masukkan email atau username Anda dan kami akan mengirimkan link untuk reset password ke email yang
                terdaftar.
            </p>

            <!-- Display error message -->
            <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>

            <!-- Display success message -->
            <?php if (!empty($success_message)): ?>
            <div class="alert alert-success success-animation" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
            <?php endif; ?>

            <!-- Display info message -->
            <?php if (!empty($info_message)): ?>
            <div class="alert alert-info" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <?php echo htmlspecialchars($info_message); ?>
            </div>
            <?php endif; ?>

            <form id="resetForm" method="POST" action="">
                <div class="mb-4">
                    <label for="email_or_username" class="form-label">
                        <i class="fas fa-envelope me-1"></i>
                        Email atau Username
                    </label>
                    <input type="text" class="form-control" id="email_or_username" name="email_or_username"
                        placeholder="Masukkan email atau username Anda"
                        value="<?php echo isset($_POST['email_or_username']) ? htmlspecialchars($_POST['email_or_username']) : ''; ?>"
                        required autocomplete="username">
                    <div class="form-text">
                        <i class="fas fa-shield-alt me-1"></i>
                        Link reset akan dikirim ke email yang terdaftar pada akun tersebut.
                    </div>
                </div>

                <!-- Reset Button -->
                <button type="submit" class="btn btn-reset" id="resetBtn">
                    <i class="fas fa-paper-plane me-2"></i>
                    Kirim Link Reset
                </button>

                <!-- Footer Links -->
                <div class="footer-links">
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-1"></i>
                        Kembali ke Login
                    </a>
                    <span class="divider">|</span>
                    <a href="register.php">
                        <i class="fas fa-user-plus me-1"></i>
                        Daftar Akun Baru
                    </a>
                </div>
            </form>

            <!-- Additional Info -->
            <div class="mt-4 p-3"
                style="background: rgba(23, 162, 184, 0.05); border-radius: 10px; border-left: 3px solid #17a2b8;">
                <h6 style="color: #17a2b8; margin-bottom: 10px;">
                    <i class="fas fa-lightbulb me-2"></i>
                    Tips Keamanan:
                </h6>
                <ul style="font-size: 12px; color: #666; margin: 0; padding-left: 20px;">
                    <li>Link reset hanya berlaku selama 1 jam</li>
                    <li>Gunakan password yang kuat (minimal 8 karakter)</li>
                    <li>Jangan bagikan link reset kepada orang lain</li>
                    <li>Cek folder spam jika email tidak masuk</li>
                </ul>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Input focus effects
    document.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'translateY(-2px)';
        });

        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'translateY(0)';
        });
    });

    // Form submission with loading state
    document.getElementById('resetForm').addEventListener('submit', function(e) {
        const btn = document.getElementById('resetBtn');
        const originalHTML = btn.innerHTML;

        // Show loading state
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...';
        btn.disabled = true;

        // Re-enable button after 5 seconds if form doesn't submit properly
        setTimeout(() => {
            if (btn.disabled) {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }
        }, 5000);
    });

    // Email/Username validation
    document.getElementById('email_or_username').addEventListener('input', function() {
        const value = this.value.trim();
        const btn = document.getElementById('resetBtn');

        if (value.length < 3) {
            this.style.borderColor = '#dc3545';
            btn.disabled = true;
        } else {
            this.style.borderColor = '#e1e5e9';
            btn.disabled = false;
        }
    });

    // Auto-hide alerts after 10 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            // Don't auto-hide success messages as they contain important info
            if (!alert.classList.contains('alert-success')) {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        if (alert.parentNode) {
                            alert.remove();
                        }
                    }, 500);
                }, 10000);
            }
        });
    });

    // Add typing effect to placeholder
    const input = document.getElementById('email_or_username');
    const placeholders = [
        'Masukkan email Anda...',
        'Atau username Anda...',
        'contoh: user@email.com',
        'contoh: username123'
    ];

    let placeholderIndex = 0;
    let charIndex = 0;
    let isDeleting = false;

    function typePlaceholder() {
        if (!input.matches(':focus')) {
            const currentPlaceholder = placeholders[placeholderIndex];

            if (!isDeleting) {
                input.placeholder = currentPlaceholder.substring(0, charIndex + 1);
                charIndex++;

                if (charIndex === currentPlaceholder.length) {
                    setTimeout(() => isDeleting = true, 2000);
                }
            } else {
                input.placeholder = currentPlaceholder.substring(0, charIndex - 1);
                charIndex--;

                if (charIndex === 0) {
                    isDeleting = false;
                    placeholderIndex = (placeholderIndex + 1) % placeholders.length;
                }
            }
        }

        setTimeout(typePlaceholder, isDeleting ? 50 : 100);
    }

    // Start placeholder animation after page load
    setTimeout(typePlaceholder, 1000);

    // Stop animation when input is focused
    input.addEventListener('focus', function() {
        this.placeholder = 'Masukkan email atau username Anda';
    });
    </script>
</body>

</html>