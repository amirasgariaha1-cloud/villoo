<?php
// ============================================
// ۱. نمایش خطاها (برای توسعه)
// ============================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ============================================
// ۲. Session
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'] ?? 'localhost',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// ============================================
// ۳. تنظیمات دیتابیس
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'villooir_villoo');
define('DB_USER', 'villooir_villooir');
define('DB_PASS', 'Villoo@DB2025!');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_persian_ci');

// اتصال PDO
try {
    $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    $pdo->exec("SET NAMES '".DB_CHARSET."' COLLATE '".DB_COLLATION."'");
    $pdo->exec("SET time_zone = '+03:30'");
} catch (PDOException $e) {
    die("خطا در اتصال به پایگاه داده: " . $e->getMessage());
}

// ============================================
// ۴. تنظیمات سایت
// ============================================
define('SITE_NAME', 'ویلو - تجهیزات پزشکی');
define('SITE_VERSION', '1.0.0');

// ============================================
// ۵. تنظیمات امنیتی
// ============================================
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
date_default_timezone_set('Asia/Tehran');

// ============================================
// ۶. تنظیمات فایل و آپلود
// ============================================
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg','image/png','image/gif','image/webp']);
define('ITEMS_PER_PAGE', 20);

?>
