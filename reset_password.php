<?php
session_start();

// Include database configuration
include 'config/config.php';

// Variables for messages
$error_message = '';
$success_message = '';
$token_valid = false;
$user_data = null;

// Check if user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: index.php");
    exit();
}

// Check if token is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    $error_message = "Token reset password tidak valid atau tidak ditemukan.";
} else {
    $token = sanitize_input($_GET['token']);
    
    // Validate token and check if it's not expired
    $query = "SELECT pr.*, u.username, u.email, u.full_name, u.is_banned 
              FROM password_resets pr 
              JOIN users u ON pr.user_id = u.id 
              WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()";
    
    $stmt = mysqli_prepare($koneksi, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($reset_data = mysqli_fetch_assoc($result)) {
            // Check if user is banned
            if ($reset_data['is_banned'] == 1) {
                $error_message = "Akun ini sedang di-ban. Tidak dapat melakukan reset password.";
            } else {
                $token_valid = true;
                $user_data = $reset_data;
            }
        } else {
            $error_message = "Token reset password tidak valid, sudah digunakan, atau sudah kadaluarsa.";
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $error_message = "Terjadi kesalahan sistem. Silakan coba lagi.";
    }
}

// Process password reset form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid && $user_data) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($new_password) || empty($confirm_password)) {
        $error_message = "Password baru dan konfirmasi password harus diisi!";
    } elseif (strlen($new_password) < 6) {
        $error_message = "Password harus minimal 6 karakter!";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Password baru dan konfirmasi password tidak cocok!";
    } else {
        // Hash new password
        $hashed_password = hash_password($new_password);
        
        // Update user password
        $update_query = "UPDATE users SET password = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($koneksi, $update_query);
        
        if ($update_stmt) {
            mysqli_stmt_bind_param($update_stmt, "si", $hashed_password, $user_data['user_id']);
            
            if (mysqli_stmt_execute($update_stmt)) {
                // Mark token as used
                $mark_used_query = "UPDATE password_resets SET used = 1 WHERE token = ?";
                $mark_used_stmt = mysqli_prepare($koneksi, $mark_used_query);
                mysqli_stmt_bind_param($mark_used_stmt, "s", $token);
                mysqli_stmt_execute($mark_used_stmt);
                
                // Set success message in session and redirect to login
                $_SESSION['success_message'] = "Password berhasil direset! Silakan login dengan password baru Anda.";
                header("Location: login.php");
                exit();
            } else {
                $error_message = "Gagal mengupdate password. Silakan coba lagi.";
            }
            
            mysqli_stmt_close($update_stmt);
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
    <title>Reset Password - Sorot Dunia</title>
    <link rel="icon" href="img/icon.webp" type="image/webp" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    .btn-reset:hover {
        background: linear-gradient(135deg, #20c997, #17a2b8);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(40, 167, 69, 0.3);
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
        color: #28a745;
        background: rgba(40, 167, 69, 0.1);
    }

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

    .password-strength {
        height: 4px;
        border-radius: 2px;
        margin-top: 5px;
        transition: all 0.3s ease;
    }

    .strength-weak {
        background: #dc3545;
        width: 25%;
    }

    .strength-fair {
        background: #ffc107;
        width: 50%;
    }

    .strength-good {
        background: #28a745;
        width: 75%;
    }

    .strength-strong {
        background: #20c997;
        width: 100%;
    }

    .user-info {
        background: rgba(40, 167, 69, 0.05);
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
        border-left: 3px solid #28a745;
    }

    .error-card {
        text-align: center;
        padding: 40px 20px;
    }

    .error-icon {
        font-size: 4rem;
        color: #dc3545;
        margin-bottom: 20px;
    }

    @media (max-width: 480px) {
        .login-card {
            padding: 25px 20px;
            margin: 15px;
        }

        .login-title {
            font-size: 1.5rem;
        }
    }
    </style>
</head>

<body>
    <img src="img/bg_login.webp" alt="Background Image" class="background-image">

    <div class="login-container">
        <div class="login-card">
            <?php if (!$token_valid): ?>
            <!-- Invalid Token Display -->
            <div class="error-card">
                <div class="error-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h2 style="color: #dc3545; margin-bottom: 20px;">Token Tidak Valid</h2>

                <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
                <?php endif; ?>

                <p style="color: #666; margin-bottom: 30px;">
                    Token reset password yang Anda gunakan tidak valid, sudah kadaluarsa, atau sudah pernah digunakan.
                </p>

                <div class="footer-links">
                    <a href="forgetpw.php">
                        <i class="fas fa-redo me-1"></i>
                        Minta Reset Ulang
                    </a>
                    <span style="color: #999;">|</span>
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-1"></i>
                        Kembali ke Login
                    </a>
                </div>
            </div>
            <?php else: ?>
            <!-- Valid Token - Show Reset Form -->
            <h2 class="login-title">
                <i class="fas fa-lock me-2" style="color: #28a745;"></i>
                Reset Password
            </h2>
            <p class="login-subtitle">
                Masukkan password baru untuk akun
                <strong><?php echo htmlspecialchars($user_data['username']); ?></strong>
            </p>

            <!-- User Info -->
            <div class="user-info">
                <div style="display: flex; align-items: center; margin-bottom: 10px;">
                    <i class="fas fa-user-circle me-2" style="color: #28a745; font-size: 1.2rem;"></i>
                    <strong><?php echo htmlspecialchars($user_data['username']); ?></strong>
                </div>
                <div style="display: flex; align-items: center; font-size: 0.9rem; color: #666;">
                    <i class="fas fa-envelope me-2"></i>
                    <?php echo htmlspecialchars($user_data['email']); ?>
                </div>
            </div>

            <!-- Display error message -->
            <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>

            <form id="resetPasswordForm" method="POST" action="">
                <div class="mb-3">
                    <label for="new_password" class="form-label">
                        <i class="fas fa-key me-1"></i>
                        Password Baru
                    </label>
                    <div style="position: relative;">
                        <input type="password" class="form-control" id="new_password" name="new_password"
                            placeholder="Masukkan password baru" required minlength="6">
                        <button type="button" class="btn btn-outline-secondary"
                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: none; background: none;"
                            onclick="togglePassword('new_password', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength"></div>
                    <div class="form-text" id="strengthText">Password harus minimal 6 karakter</div>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label">
                        <i class="fas fa-check-double me-1"></i>
                        Konfirmasi Password
                    </label>
                    <div style="position: relative;">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                            placeholder="Ulangi password baru" required>
                        <button type="button" class="btn btn-outline-secondary"
                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: none; background: none;"
                            onclick="togglePassword('confirm_password', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="form-text" id="matchText"></div>
                </div>

                <!-- Reset Button -->
                <button type="submit" class="btn btn-reset" id="resetBtn">
                    <i class="fas fa-save me-2"></i>
                    Reset Password
                </button>

                <!-- Footer Links -->
                <div class="footer-links">
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-1"></i>
                        Kembali ke Login
                    </a>
                </div>
            </form>

            <!-- Security Tips -->
            <div class="mt-4 p-3"
                style="background: rgba(40, 167, 69, 0.05); border-radius: 10px; border-left: 3px solid #28a745;">
                <h6 style="color: #28a745; margin-bottom: 10px;">
                    <i class="fas fa-shield-alt me-2"></i>
                    Tips Password Aman:
                </h6>
                <ul style="font-size: 12px; color: #666; margin: 0; padding-left: 20px;">
                    <li>Gunakan kombinasi huruf besar, kecil, angka, dan simbol</li>
                    <li>Minimal 8 karakter untuk keamanan optimal</li>
                    <li>Jangan gunakan informasi pribadi yang mudah ditebak</li>
                    <li>Jangan gunakan password yang sama dengan situs lain</li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Toggle password visibility
    function togglePassword(inputId, button) {
        const input = document.getElementById(inputId);
        const icon = button.querySelector('i');

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    // Password strength checker
    function checkPasswordStrength(password) {
        let strength = 0;
        let feedback = [];

        if (password.length >= 6) strength += 1;
        if (password.length >= 8) strength += 1;
        if (/[a-z]/.test(password)) strength += 1;
        if (/[A-Z]/.test(password)) strength += 1;
        if (/[0-9]/.test(password)) strength += 1;
        if (/[^A-Za-z0-9]/.test(password)) strength += 1;

        const strengthBar = document.getElementById('passwordStrength');
        const strengthText = document.getElementById('strengthText');

        if (password.length === 0) {
            strengthBar.className = 'password-strength';
            strengthText.textContent = 'Password harus minimal 6 karakter';
            strengthText.style.color = '#6c757d';
        } else if (strength <= 2) {
            strengthBar.className = 'password-strength strength-weak';
            strengthText.textContent = 'Password lemah';
            strengthText.style.color = '#dc3545';
        } else if (strength <= 3) {
            strengthBar.className = 'password-strength strength-fair';
            strengthText.textContent = 'Password cukup';
            strengthText.style.color = '#ffc107';
        } else if (strength <= 4) {
            strengthBar.className = 'password-strength strength-good';
            strengthText.textContent = 'Password baik';
            strengthText.style.color = '#28a745';
        } else {
            strengthBar.className = 'password-strength strength-strong';
            strengthText.textContent = 'Password sangat kuat';
            strengthText.style.color = '#20c997';
        }

        return strength;
    }

    // Password match checker
    function checkPasswordMatch() {
        const password = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const matchText = document.getElementById('matchText');
        const submitBtn = document.getElementById('resetBtn');

        if (confirmPassword === '') {
            matchText.textContent = '';
            return;
        }

        if (password === confirmPassword) {
            matchText.textContent = '✓ Password cocok';
            matchText.style.color = '#28a745';
            submitBtn.disabled = false;
        } else {
            matchText.textContent = '✗ Password tidak cocok';
            matchText.style.color = '#dc3545';
            submitBtn.disabled = true;
        }
    }

    // Event listeners
    document.addEventListener('DOMContentLoaded', function() {
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');

        if (newPasswordInput && confirmPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
                checkPasswordStrength(this.value);
                checkPasswordMatch();
            });

            confirmPasswordInput.addEventListener('input', checkPasswordMatch);

            // Form submission
            document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
                const btn = document.getElementById('resetBtn');
                const originalHTML = btn.innerHTML;

                // Validate passwords match
                if (newPasswordInput.value !== confirmPasswordInput.value) {
                    e.preventDefault();
                    alert('Password tidak cocok!');
                    return;
                }

                // Validate password strength
                if (newPasswordInput.value.length < 6) {
                    e.preventDefault();
                    alert('Password harus minimal 6 karakter!');
                    return;
                }

                // Show loading state
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
                btn.disabled = true;
            });
        }
    });

    // Auto-hide alerts
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 500);
            }, 8000);
        });
    });
    </script>
</body>

</html>background-image {
position: fixed;
top: 0;
left: 0;
width: 100%;
height: 100%;
object-fit: cover;
z-index: -1;
}

.login-container {
height: 100vh;
display: flex;
align-items: center;
padding: 20px;
justify-content: center;
}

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
border-color: #28a745;
box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
background: white;
}

.btn-reset {
background: linear-gradient(135deg, #28a745, #20c997);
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

.