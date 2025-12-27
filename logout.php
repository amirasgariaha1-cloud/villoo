<?php
/**
 * logout.php - سیستم مدیریت خروج کاربر از پنل مدیریت ویلو
 * نسخه نهایی و ایمن
 */

// ============================================
// ۱. تنظیمات اولیه
// ============================================

// فعال سازی خطاها
error_reporting(E_ALL);
ini_set('display_errors', 0); // در محیط عملیاتی بهتر است 0 باشد

// شروع session (اگر قبلاً شروع نشده باشد)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// ۲. بررسی درخواست
// ============================================

// بررسی درخواست AJAX
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// ============================================
// ۳. جمع‌آوری اطلاعات برای ثبت لاگ
// ============================================

// اطلاعات کاربر
$user_info = [
    'admin_id'    => $_SESSION['admin_id'] ?? 0,
    'admin_name'  => $_SESSION['admin_name'] ?? 'ناشناس',
    'admin_email' => $_SESSION['admin_email'] ?? 'نامشخص',
    'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
    'user_agent'  => $_SERVER['HTTP_USER_AGENT'] ?? 'نامشخص',
    'logout_time' => date('Y-m-d H:i:s'),
    'session_id'  => session_id(),
];

// ============================================
// ۴. ثبت لاگ خروج در سیستم
// ============================================

try {
    // پیام لاگ
    $log_message = sprintf(
        "مدیر %s (ID: %s) در تاریخ %s از سیستم خارج شد. IP: %s",
        $user_info['admin_name'],
        $user_info['admin_id'],
        $user_info['logout_time'],
        $user_info['ip_address']
    );
    
    // ذخیره لاگ در فایل
    $file_log = sprintf(
        "[%s] LOGOUT - %s | Session: %s | IP: %s | Agent: %s\n",
        $user_info['logout_time'],
        $log_message,
        $user_info['session_id'],
        $user_info['ip_address'],
        substr($user_info['user_agent'], 0, 200)
    );
    
    // اطمینان از وجود پوشه logs
    $log_dir = __DIR__ . '/logs';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    
    @file_put_contents(
        $log_dir . '/admin_logout.log', 
        $file_log, 
        FILE_APPEND | LOCK_EX
    );
    
    // همچنین در لاگ سرور
    error_log($log_message);
    
} catch (Exception $e) {
    // خطای لاگ نویسی - به عملیات خروج ادامه دهید
    error_log("خطا در ثبت لاگ خروج: " . $e->getMessage());
}

// ============================================
// ۵. عملیات خروج ایمن از سیستم
// ============================================

// ذخیره اطلاعات کاربر قبل از پاک کردن session
$admin_name = $user_info['admin_name'];

// پاک کردن تمام متغیرهای session
$_SESSION = [];

// پاک کردن سایر کوکی‌های مرتبط
$cookies_to_clear = ['remember_me', 'user_prefs'];
foreach ($cookies_to_clear as $cookie_name) {
    if (isset($_COOKIE[$cookie_name])) {
        setcookie($cookie_name, '', time() - 3600, '/', '', true, true);
        unset($_COOKIE[$cookie_name]);
    }
}

// حذف فیزیکی کوکی session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    
    setcookie(
        session_name(),
        '',
        time() - 3600 * 24,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// نابود کردن کامل session
session_destroy();

// ============================================
// ۶. پاسخ‌دهی بر اساس نوع درخواست
// ============================================

if ($is_ajax) {
    // پاسخ JSON برای درخواست‌های AJAX
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $response = [
        'status'      => 'success',
        'message'     => 'شما با موفقیت از سیستم خارج شدید.',
        'redirect'    => 'admin_login.php',
        'user_name'   => $admin_name,
        'logout_time' => date('H:i:s'),
        'timestamp'   => time()
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit();
}

// ============================================
// ۷. هدایت به صفحه ورود
// ============================================

// تنظیم هدرهای کش برای جلوگیری از کش شدن
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// ذخیره پیام در کوکی به جای session (چون session نابود شده)
setcookie('logout_message', urlencode($admin_name), time() + 60, '/', '', true, true);

// هدایت به صفحه ورود
header("Location: admin_login.php");
exit();

// پایان فایل
?>