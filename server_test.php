<?php
// server_test.php
echo "<h2>🚀 تست سرور و PHP</h2>";

// تست 1: PHP کار می‌کند؟
echo "✅ PHP Version: " . phpversion() . "<br>";

// تست 2: فایل‌های اصلی
$files = ['index.php', 'config.php', '.htaccess'];
foreach ($files as $file) {
    $status = file_exists($file) ? "✅" : "❌";
    echo "$status $file<br>";
}

// تست 3: خطاها فعال هستند؟
echo "✅ display_errors: " . ini_get('display_errors') . "<br>";
echo "✅ error_reporting: " . error_reporting() . "<br>";

// تست 4: session
echo "✅ session_status: " . session_status() . "<br>";

// تست 5: متغیرهای سرور
echo "✅ Server: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'N/A') . "<br>";
echo "✅ Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "<br>";
?>