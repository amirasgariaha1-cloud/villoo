<?php
require_once 'config.php';

echo "<h2>🔍 بررسی محصولات در دیتابیس</h2>";

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    
    // تعداد کل محصولات
    $count = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    echo "<p>تعداد کل محصولات: <strong>$count</strong></p>";
    
    // محصولات ویژه
    $featured_count = $pdo->query("SELECT COUNT(*) FROM products WHERE is_featured = 1")->fetchColumn();
    echo "<p>تعداد محصولات ویژه: <strong>$featured_count</strong></p>";
    
    // نمایش 10 محصول آخر
    echo "<h3>📦 10 محصول آخر:</h3>";
    $products = $pdo->query("SELECT product_id, name, price, is_featured, is_published FROM products ORDER BY created_at DESC LIMIT 10")->fetchAll();
    
    echo "<table border='1' cellpadding='5' style='width:100%;'>";
    echo "<tr><th>ID</th><th>نام</th><th>قیمت</th><th>ویژه</th><th>منتشر شده</th></tr>";
    foreach ($products as $product) {
        echo "<tr>";
        echo "<td>{$product['product_id']}</td>";
        echo "<td>{$product['name']}</td>";
        echo "<td>" . number_format($product['price']) . " ریال</td>";
        echo "<td>" . ($product['is_featured'] ? '✅' : '❌') . "</td>";
        echo "<td>" . ($product['is_published'] ? '✅' : '❌') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>خطا: " . $e->getMessage() . "</p>";
}
?>