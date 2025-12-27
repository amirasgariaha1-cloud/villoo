<?php
// debug.php - فعال کردن خطاها
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

echo "<h2>Session Status:</h2>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . "<br>";

echo "<h2>Session Data:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>Test Connection:</h2>";
try {
    require_once 'config.php';
    echo "✓ Database connection successful<br>";
    
    // تست دسته‌بندی‌ها
    $test = $pdo->query("SELECT COUNT(*) as count FROM categories")->fetch();
    echo "✓ Categories table exists with " . $test['count'] . " rows<br>";
    
    // تست محصولات
    $test2 = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch();
    echo "✓ Products table exists with " . $test2['count'] . " rows<br>";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}
?>