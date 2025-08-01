<?php
/**
 * email_fixed.php - Complete Email Configuration and Functions
 * Sistem email lengkap dengan PHPMailer untuk SMTP Gmail
 * FIXED VERSION - Mengatasi masalah PHPMailer not found
 */

// LANGKAH 1: INSTALASI PHPMAILER
// Jalankan command ini di terminal/command prompt di folder project:
// composer require phpmailer/phpmailer

// LANGKAH 2: JIKA TIDAK ADA COMPOSER, DOWNLOAD MANUAL
// Download PHPMailer dari: https://github.com/PHPMailer/PHPMailer/releases
// Extract ke folder PHPMailer/ di dalam folder config/

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Inisialisasi variabel untuk tracking
$phpmailer_loaded = false;
$phpmailer_source = '';

// === METODE 1: COMPOSER AUTOLOAD ===
$composer_paths = [
    __DIR__ . '/vendor/autoload.php',
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
    dirname(__DIR__) . '/vendor/autoload.php'
];

foreach ($composer_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $phpmailer_loaded = true;
        $phpmailer_source = 'Composer: ' . $path;
        break;
    }
}

// === METODE 2: MANUAL INSTALLATION ===
if (!$phpmailer_loaded) {
    $manual_paths = [
        __DIR__ . '/PHPMailer/src/',
        __DIR__ . '/phpmailer/src/',
        __DIR__ . '/../PHPMailer/src/',
        __DIR__ . '/../lib/PHPMailer/src/',
        __DIR__ . '/libraries/PHPMailer/src/'
    ];
    
    foreach ($manual_paths as $path) {
        if (file_exists($path . 'PHPMailer.php')) {
            require_once $path . 'Exception.php';
            require_once $path . 'PHPMailer.php';
            require_once $path . 'SMTP.php';
            $phpmailer_loaded = true;
            $phpmailer_source = 'Manual: ' . $path;
            break;
        }
    }
}

// === METODE 3: DOWNLOAD OTOMATIS (EXPERIMENTAL) ===
if (!$phpmailer_loaded && function_exists('file_get_contents') && ini_get('allow_url_fopen')) {
    $download_dir = __DIR__ . '/PHPMailer/src/';
    if (!file_exists($download_dir)) {
        mkdir($download_dir, 0755, true);
    }
    
    $files_to_download = [
        'Exception.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/Exception.php',
        'PHPMailer.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/PHPMailer.php',
        'SMTP.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/SMTP.php'
    ];
    
    $download_success = true;
    foreach ($files_to_download as $filename => $url) {
        $filepath = $download_dir . $filename;
        if (!file_exists($filepath)) {
            $content = @file_get_contents($url);
            if ($content !== false) {
                file_put_contents($filepath, $content);
            } else {
                $download_success = false;
                break;
            }
        }
    }
    
    if ($download_success && file_exists($download_dir . 'PHPMailer.php')) {
        require_once $download_dir . 'Exception.php';
        require_once $download_dir . 'PHPMailer.php';
        require_once $download_dir . 'SMTP.php';
        $phpmailer_loaded = true;
        $phpmailer_source = 'Auto-downloaded: ' . $download_dir;
    }
}

// KONFIGURASI SMTP - GANTI DENGAN DATA ANDA
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls'); // Menggunakan string 'tls' sebagai fallback
define('SMTP_USERNAME', 'SorotDunia10@gmail.com'); // GANTI dengan email Gmail Anda
define('SMTP_PASSWORD', 'bektqksaxjzjficr'); // GANTI dengan App Password Gmail Anda
define('FROM_EMAIL', 'SorotDunia10@gmail.com'); // Email pengirim
define('FROM_NAME', 'Sorot Dunia'); // Nama pengirim

/**
 * Cek apakah PHPMailer tersedia
 */
function isPHPMailerAvailable() {
    global $phpmailer_loaded;
    return $phpmailer_loaded && class_exists('PHPMailer\PHPMailer\PHPMailer');
}

/**
 * Get PHPMailer status
 */
function getPHPMailerStatus() {
    global $phpmailer_loaded, $phpmailer_source;
    
    return [
        'loaded' => $phpmailer_loaded,
        'class_exists' => class_exists('PHPMailer\PHPMailer\PHPMailer'),
        'source' => $phpmailer_source,
        'version' => class_exists('PHPMailer\PHPMailer\PHPMailer') ? 'Available' : 'Not found'
    ];
}

/**
 * Membuat instance PHPMailer dengan konfigurasi SMTP
 */
function createMailer() {
    if (!isPHPMailerAvailable()) {
        throw new Exception('PHPMailer tidak tersedia. Silakan install dengan composer atau download manual.');
    }
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        
        // Handle SMTP_SECURE constant
        if (defined('PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS')) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = 'tls';
        }
        
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(FROM_EMAIL, FROM_NAME);

        // Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';

        // Debug output (set to 0 for production)
        $mail->SMTPDebug = 0;
        $mail->Debugoutput = 'error_log';

        return $mail;

    } catch (Exception $e) {
        error_log("Email configuration error: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Mengirim email reset password
 */
function sendResetEmail($email, $token, $username, $full_name = '') {
    try {
        if (!isPHPMailerAvailable()) {
            error_log("PHPMailer not available for sending reset email");
            return false;
        }

        $mail = createMailer();

        // Recipients
        $mail->addAddress($email, $full_name ?: $username);

        // Content
        $mail->Subject = 'Reset Password - Sorot Dunia';

        // Create reset URL
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $reset_url = $protocol . "://" . $host . "/project/send_reset_test.php?token=" . urlencode($token);

        // HTML body
        $mail->Body = createResetEmailTemplate($username, $full_name, $reset_url, $token);

        // Plain text body
        $mail->AltBody = createResetEmailPlainText($username, $reset_url);

        // Send email
        $result = $mail->send();
        
        if ($result) {
            error_log("Reset email sent successfully to: $email");
            return true;
        } else {
            error_log("Failed to send reset email to: $email");
            return false;
        }

    } catch (Exception $e) {
        error_log("Reset email error: " . $e->getMessage());
        return false;
    }
}

/**
 * Template HTML untuk email reset password
 */
function createResetEmailTemplate($username, $full_name, $reset_url, $token) {
    $display_name = $full_name ?: $username;
    
    return '
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reset Password - Sorot Dunia</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4; }
            .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; }
            .header { background: linear-gradient(135deg, #007bff, #0056b3); color: white; padding: 30px; text-align: center; }
            .content { padding: 30px; }
            .button { display: inline-block; background: #007bff; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .button:hover { background: #0056b3; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #666; }
            .alert { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin: 15px 0; }
            .code { background: #f8f9fa; padding: 10px; border-radius: 3px; font-family: monospace; font-size: 14px; margin: 10px 0; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🔐 Reset Password</h1>
                <p>Sorot Dunia - Portal Berita Terpercaya</p>
            </div>
            
            <div class="content">
                <h2>Halo, ' . htmlspecialchars($display_name) . '!</h2>
                
                <p>Kami menerima permintaan untuk mereset password akun Anda di <strong>Sorot Dunia</strong>.</p>
                
                <p>Jika Anda yang meminta reset password, klik tombol di bawah ini:</p>
                
                <p style="text-align: center;">
                    <a href="' . htmlspecialchars($reset_url) . '" class="button">Reset Password Saya</a>
                </p>
                
                <div class="alert">
                    <strong>⚠️ Penting:</strong>
                    <ul>
                        <li>Link ini berlaku selama <strong>1 jam</strong></li>
                        <li>Hanya dapat digunakan <strong>1 kali</strong></li>
                        <li>Jangan bagikan link ini kepada siapapun</li>
                    </ul>
                </div>
                
                <p>Jika tombol tidak berfungsi, salin dan paste URL berikut ke browser Anda:</p>
                <div class="code">' . htmlspecialchars($reset_url) . '</div>
                
                <hr style="margin: 30px 0; border: none; border-top: 1px solid #eee;">
                
                <p><strong>Tidak meminta reset password?</strong></p>
                <p>Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tetap aman dan tidak akan berubah.</p>
                
                <h3>💡 Tips Keamanan:</h3>
                <ul>
                    <li>Gunakan password yang kuat (minimal 8 karakter)</li>
                    <li>Kombinasikan huruf besar, kecil, angka, dan simbol</li>
                    <li>Jangan gunakan password yang sama di beberapa situs</li>
                    <li>Aktifkan verifikasi 2 langkah jika tersedia</li>
                </ul>
            </div>
            
            <div class="footer">
                <p>Email ini dikirim secara otomatis dari sistem Sorot Dunia</p>
                <p>Jika ada pertanyaan, hubungi: admin@sorotdunia.com</p>
                <p>&copy; ' . date('Y') . ' Sorot Dunia. All rights reserved.</p>
                <p style="font-size: 10px; color: #999;">Token: ' . substr($token, 0, 8) . '***</p>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Template plain text untuk email reset password
 */
function createResetEmailPlainText($username, $reset_url) {
    return "
Halo $username,

Kami menerima permintaan untuk mereset password akun Anda di Sorot Dunia.

Untuk mereset password, kunjungi link berikut:
$reset_url

PENTING:
- Link ini berlaku selama 1 jam
- Hanya dapat digunakan 1 kali
- Jangan bagikan link ini kepada siapapun

Jika Anda tidak meminta reset password, abaikan email ini.

---
Sorot Dunia - Portal Berita Terpercaya
Email: admin@sorotdunia.com
";
}

/**
 * Mengirim email test
 */
function sendTestEmail($email) {
    try {
        if (!isPHPMailerAvailable()) {
            return ['success' => false, 'message' => 'PHPMailer tidak tersedia'];
        }

        $mail = createMailer();

        // Recipients
        $mail->addAddress($email);

        // Content
        $mail->Subject = 'Test Email - Sorot Dunia SMTP';

        // HTML body
        $mail->Body = '
        <h2>✅ Email Test Berhasil!</h2>
        <p>Selamat! Konfigurasi SMTP Anda sudah bekerja dengan baik.</p>
        <p><strong>Detail Test:</strong></p>
        <ul>
            <li>Waktu: ' . date('Y-m-d H:i:s') . '</li>
            <li>Server: ' . SMTP_HOST . ':' . SMTP_PORT . '</li>
            <li>Dari: ' . FROM_EMAIL . '</li>
            <li>Ke: ' . htmlspecialchars($email) . '</li>
        </ul>
        <p>Sistem email sudah siap digunakan! 🎉</p>
        ';

        // Plain text body
        $mail->AltBody = 'Email test berhasil! Konfigurasi SMTP bekerja dengan baik. Waktu: ' . date('Y-m-d H:i:s');

        // Send
        $result = $mail->send();

        if ($result) {
            return ['success' => true, 'message' => 'Test email berhasil dikirim ke ' . $email];
        } else {
            return ['success' => false, 'message' => 'Gagal mengirim test email'];
        }

    } catch (Exception $e) {
        error_log("Test email error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

/**
 * Test koneksi SMTP
 */
function testEmailConnection() {
    try {
        if (!isPHPMailerAvailable()) {
            return ['success' => false, 'message' => 'PHPMailer tidak tersedia'];
        }

        $mail = createMailer();

        // Test SMTP connection
        $mail->SMTPDebug = 0;
        $mail->Timeout = 10;

        if ($mail->smtpConnect()) {
            $mail->smtpClose();
            return ['success' => true, 'message' => 'Koneksi SMTP berhasil ke ' . SMTP_HOST . ':' . SMTP_PORT];
        } else {
            return ['success' => false, 'message' => 'Gagal terhubung ke server SMTP'];
        }

    } catch (Exception $e) {
        error_log("SMTP connection test error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error koneksi: ' . $e->getMessage()];
    }
}

/**
 * Validasi Gmail App Password
 */
function validateGmailAppPassword($password) {
    $clean_password = preg_replace('/\s+/', '', $password);
    
    if (strlen($clean_password) !== 16) {
        return [
            'valid' => false,
            'message' => 'Gmail App Password harus 16 karakter. Panjang saat ini: ' . strlen($clean_password)
        ];
    }
    
    if (!ctype_alnum($clean_password)) {
        return [
            'valid' => false,
            'message' => 'App Password hanya boleh berisi huruf dan angka'
        ];
    }
    
    $formatted = chunk_split($clean_password, 4, ' ');
    
    return [
        'valid' => true,
        'message' => 'Format App Password valid! ✅',
        'formatted' => trim($formatted)
    ];
}

/**
 * Check email system requirements
 */
function checkEmailRequirements() {
    $status = getPHPMailerStatus();
    
    return [
        'PHPMailer' => $status['class_exists'],
        'OpenSSL' => extension_loaded('openssl'),
        'SMTP Password' => !empty(SMTP_PASSWORD) && SMTP_PASSWORD !== 'bektqksaxjzjficr',
        'PHPMailer Source' => $status['source']
    ];
}

/**
 * Diagnose email issues
 */
function diagnoseEmailIssues() {
    $issues = [];
    $status = getPHPMailerStatus();
    
    // PHPMailer status
    if (!$status['loaded']) {
        $issues[] = "❌ PHPMailer tidak ditemukan";
        $issues[] = "📥 Solusi 1: composer require phpmailer/phpmailer";
        $issues[] = "📥 Solusi 2: Download manual dari GitHub";
    } else if (!$status['class_exists']) {
        $issues[] = "❌ PHPMailer loaded tapi class tidak tersedia";
        $issues[] = "   Source: " . $status['source'];
    } else {
        $issues[] = "✅ PHPMailer tersedia (" . $status['source'] . ")";
    }
    
    // OpenSSL
    if (!extension_loaded('openssl')) {
        $issues[] = "❌ OpenSSL extension tidak aktif";
        $issues[] = "   Solusi: Enable extension=openssl di php.ini";
    } else {
        $issues[] = "✅ OpenSSL extension aktif";
    }
    
    // SMTP Configuration
    if (SMTP_USERNAME === 'your-email@gmail.com') {
        $issues[] = "❌ SMTP_USERNAME belum dikonfigurasi";
        $issues[] = "   Ganti 'your-email@gmail.com' dengan email Gmail Anda";
    } else {
        $issues[] = "✅ SMTP_USERNAME: " . SMTP_USERNAME;
    }
    
    if (SMTP_PASSWORD === 'kqyd yiym mlvf szwt') {
        $issues[] = "❌ SMTP_PASSWORD masih menggunakan contoh";
        $issues[] = "   Ganti dengan Gmail App Password Anda";
    } else if (empty(SMTP_PASSWORD)) {
        $issues[] = "❌ SMTP_PASSWORD kosong";
    } else {
        $issues[] = "✅ SMTP_PASSWORD dikonfigurasi (panjang: " . strlen(SMTP_PASSWORD) . " karakter)";
    }
    
    // Network connectivity
    if (function_exists('fsockopen')) {
        $connection = @fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 5);
        if ($connection) {
            fclose($connection);
            $issues[] = "✅ Dapat terhubung ke " . SMTP_HOST . ":" . SMTP_PORT;
        } else {
            $issues[] = "❌ Tidak dapat terhubung ke " . SMTP_HOST . ":" . SMTP_PORT;
            $issues[] = "   Error: $errstr ($errno)";
        }
    }
    
    return $issues;
}

/**
 * Auto-setup helper untuk development
 */
function setupPHPMailerForDevelopment() {
    $setup_log = [];
    
    // Check if already available
    if (isPHPMailerAvailable()) {
        $setup_log[] = "✅ PHPMailer sudah tersedia";
        return $setup_log;
    }
    
    // Try composer install
    if (function_exists('shell_exec') && is_writable(__DIR__)) {
        $setup_log[] = "🔄 Mencoba instalasi via Composer...";
        
        $output = shell_exec('cd ' . __DIR__ . ' && composer require phpmailer/phpmailer 2>&1');
        if ($output) {
            $setup_log[] = "Composer output: " . $output;
        }
        
        // Check if composer install worked
        if (file_exists(__DIR__ . '/vendor/autoload.php')) {
            require_once __DIR__ . '/vendor/autoload.php';
            if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                $setup_log[] = "✅ PHPMailer berhasil diinstal via Composer";
                return $setup_log;
            }
        }
    }
    
    // Try manual download
    if (function_exists('file_get_contents') && ini_get('allow_url_fopen')) {
        $setup_log[] = "🔄 Mencoba download manual...";
        
        $download_dir = __DIR__ . '/PHPMailer/src/';
        if (!file_exists($download_dir)) {
            mkdir($download_dir, 0755, true);
        }
        
        $files = [
            'Exception.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/Exception.php',
            'PHPMailer.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/PHPMailer.php',
            'SMTP.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/SMTP.php'
        ];
        
        $downloaded = 0;
        foreach ($files as $filename => $url) {
            $filepath = $download_dir . $filename;
            if (!file_exists($filepath)) {
                $content = @file_get_contents($url);
                if ($content !== false) {
                    file_put_contents($filepath, $content);
                    $downloaded++;
                    $setup_log[] = "📥 Downloaded: $filename";
                } else {
                    $setup_log[] = "❌ Failed to download: $filename";
                }
            } else {
                $downloaded++;
                $setup_log[] = "✅ Already exists: $filename";
            }
        }
        
        if ($downloaded === 3) {
            $setup_log[] = "✅ Manual download completed";
        }
    }
    
    return $setup_log;
}

// Initialize error logging
ini_set('log_errors', 1);
if (!ini_get('error_log')) {
    ini_set('error_log', __DIR__ . '/email_errors.log');
}

// Log initialization
$status = getPHPMailerStatus();
error_log("Email system initialized - PHPMailer: " . ($status['loaded'] ? 'OK' : 'MISSING') . ", Source: " . $status['source']);

?>