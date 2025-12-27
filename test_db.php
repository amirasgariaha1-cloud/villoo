<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

echo "<h2>🔍 تست کامل سیستم</h2>";

// تست اتصال
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✅ اتصال دیتابیس موفق</p>";
    
    // 1. بررسی جدول‌ها
    echo "<h3>📊 بررسی جدول‌ها:</h3>";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    // 2. بررسی جدول products
    echo "<h3>📦 بررسی جدول products:</h3>";
    if (in_array('products', $tables)) {
        $columns = $pdo->query("DESCRIBE products")->fetchAll(PDO::FETCH_ASSOC);
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ستون</th><th>نوع</th><th>Nullable</th><th>Default</th><th>Extra</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "<td>{$col['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // تعداد محصولات
        $count = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        echo "<p>تعداد محصولات در دیتابیس: <strong>$count</strong></p>";
        
        // نمایش 5 محصول
        echo "<h3>🎯 5 محصول اول:</h3>";
        $products = $pdo->query("SELECT * FROM products LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>";
        print_r($products);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>❌ جدول products وجود ندارد!</p>";
    }
    
    // 3. بررسی جدول categories
    echo "<h3>📁 بررسی جدول categories:</h3>";
    if (in_array('categories', $tables)) {
        $count = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        echo "<p>تعداد دسته‌بندی‌ها: <strong>$count</strong></p>";
        
        // نمایش دسته‌بندی‌ها
        $categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>";
        print_r($categories);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>❌ جدول categories وجود ندارد!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ خطای دیتابیس: " . $e->getMessage() . "</p>";
}
?>