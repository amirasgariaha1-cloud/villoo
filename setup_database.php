<?php
// C:\xampp\htdocs\villoo\setup_database.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html lang='fa' dir='rtl'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>بررسی و تکمیل دیتابیس - ویلــوو</title>";
echo "<style>";
echo "* { font-family: 'Vazirmatn', Tahoma; margin: 0; padding: 0; box-sizing: border-box; }";
echo "body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; min-height: 100vh; }";
echo ".container { max-width: 1000px; margin: 0 auto; }";
echo ".card { background: white; padding: 30px; border-radius: 15px; margin: 20px 0; box-shadow: 0 20px 40px rgba(0,0,0,0.1); }";
echo ".success { color: #10b981; border-right: 5px solid #10b981; padding-right: 15px; margin: 10px 0; }";
echo ".warning { color: #f59e0b; border-right: 5px solid #f59e0b; padding-right: 15px; margin: 10px 0; }";
echo ".error { color: #ef4444; border-right: 5px solid #ef4444; padding-right: 15px; margin: 10px 0; }";
echo ".btn { display: inline-block; padding: 12px 25px; background: #667eea; color: white; border-radius: 8px; text-decoration: none; margin: 10px 5px; transition: all 0.3s; }";
echo ".btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }";
echo ".btn-success { background: #10b981; }";
echo ".btn-warning { background: #f59e0b; }";
echo ".btn-danger { background: #ef4444; }";
echo ".table { width: 100%; border-collapse: collapse; margin: 15px 0; }";
echo ".table th, .table td { padding: 12px; border-bottom: 1px solid #e2e8f0; text-align: right; }";
echo ".table th { background: #f8fafc; font-weight: 600; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<div class='container'>";

echo "<div class='card'>";
echo "<h1 style='color: #667eea; margin-bottom: 10px;'>🔍 بررسی وضعیت دیتابیس ویلــوو</h1>";
echo "<p style='color: #64748b;'>بررسی کامل جداول و داده‌های سیستم</p>";
echo "</div>";

try {
    // اتصال به دیتابیس
    $pdo = new PDO('mysql:host=localhost;dbname=villoo;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='card'>";
    echo "<h2>✅ اتصال به دیتابیس موفق</h2>";
    echo "<p>دیتابیس: <strong>villoo</strong></p>";
    echo "</div>";
    
    // 1. نمایش تمام جداول با ساختار
    echo "<div class='card'>";
    echo "<h2>📊 ساختار جداول دیتابیس</h2>";
    
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>تعداد جداول: <strong>" . count($tables) . "</strong></p>";
    
    foreach ($tables as $table) {
        echo "<div style='margin: 20px 0; padding: 15px; background: #f8fafc; border-radius: 10px;'>";
        echo "<h3 style='color: #2563eb; margin-bottom: 10px;'>📋 جدول: $table</h3>";
        
        // نمایش ستون‌های جدول
        try {
            $columns = $pdo->query("DESCRIBE `$table`")->fetchAll();
            echo "<div style='font-size: 0.9rem; color: #64748b;'>";
            echo "<strong>ستون‌ها:</strong> ";
            $colNames = [];
            foreach ($columns as $col) {
                $colNames[] = $col['Field'];
            }
            echo implode(', ', $colNames);
            echo "</div>";
            
            // تعداد رکوردها
            $count = $pdo->query("SELECT COUNT(*) as cnt FROM `$table`")->fetchColumn();
            echo "<div style='margin-top: 10px;'>";
            echo "<strong>تعداد رکوردها:</strong> <span style='color: " . ($count > 0 ? '#10b981' : '#64748b') . ";'>$count</span>";
            echo "</div>";
            
            // نمایش چند رکورد نمونه
            if ($count > 0 && $count <= 10) {
                $sample = $pdo->query("SELECT * FROM `$table` LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
                echo "<div style='margin-top: 10px; font-size: 0.85rem;'>";
                echo "<strong>نمونه:</strong> ";
                $sampleData = [];
                foreach ($sample as $row) {
                    $firstCol = reset($row);
                    $sampleData[] = substr($firstCol, 0, 20) . (strlen($firstCol) > 20 ? '...' : '');
                }
                echo implode(', ', $sampleData);
                echo "</div>";
            }
            
        } catch (Exception $e) {
            echo "<div style='color: #ef4444;'>❌ خطا در بررسی جدول: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        
        echo "</div>";
    }
    echo "</div>";
    
    // 2. بررسی محصولات (با ستون صحیح)
    echo "<div class='card'>";
    echo "<h2>📦 بررسی محصولات</h2>";
    
    try {
        // ابتدا ساختار جدول products را بررسی کنیم
        $productColumns = $pdo->query("DESCRIBE products")->fetchAll(PDO::FETCH_COLUMN, 0);
        echo "<p><strong>ستون‌های جدول products:</strong> " . implode(', ', $productColumns) . "</p>";
        
        // تعداد محصولات
        $productsCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        echo "<p>تعداد محصولات: <strong>$productsCount</strong></p>";
        
        if ($productsCount > 0) {
            // نمایش چند محصول
            $products = $pdo->query("SELECT * FROM products LIMIT 5")->fetchAll();
            
            echo "<h3>آخرین محصولات:</h3>";
            echo "<table class='table'>";
            echo "<thead><tr>";
            foreach (array_keys($products[0] ?? []) as $col) {
                echo "<th>$col</th>";
            }
            echo "</tr></thead>";
            echo "<tbody>";
            foreach ($products as $product) {
                echo "<tr>";
                foreach ($product as $value) {
                    echo "<td>" . substr($value, 0, 30) . (strlen($value) > 30 ? '...' : '') . "</td>";
                }
                echo "</tr>";
            }
            echo "</tbody>";
            echo "</table>";
        } else {
            echo "<p class='warning'>⚠️ هیچ محصولی در سیستم وجود ندارد</p>";
        }
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ خطا در بررسی محصولات: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    echo "</div>";
    
    // 3. اقدامات اصلاحی
    echo "<div class='card'>";
    echo "<h2>🔧 اقدامات اصلاحی</h2>";
    
    $actions = [];
    
    // بررسی و اصلاح ستون‌های جدول products
    try {
        $stmt = $pdo->query("SELECT * FROM products LIMIT 1");
        $sample = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($sample) {
            echo "<p class='success'>✅ ساختار جدول products صحیح است</p>";
            echo "<pre style='background: #f8fafc; padding: 15px; border-radius: 8px; font-size: 0.9rem;'>";
            print_r($sample);
            echo "</pre>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ مشکل در جدول products: " . $e->getMessage() . "</p>";
        
        // سعی در ایجاد جدول products اگر وجود ندارد
        if (strpos($e->getMessage(), 'doesn\'t exist') !== false) {
            echo "<p>در حال ایجاد جدول products...</p>";
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS products (
                    product_id INT PRIMARY KEY AUTO_INCREMENT,
                    name VARCHAR(200) NOT NULL,
                    sku VARCHAR(50) UNIQUE,
                    price DECIMAL(12,2) DEFAULT 0,
                    quantity INT DEFAULT 0,
                    category_id INT,
                    is_published BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            echo "<p class='success'>✅ جدول products ایجاد شد</p>";
        }
    }
    
    echo "<div style='display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px;'>";
    echo "<a href='?action=fix_tables' class='btn btn-warning'>🔧 اصلاح خودکار جداول</a>";
    echo "<a href='?action=add_sample' class='btn btn-success'>➕ افزودن داده نمونه</a>";
    echo "<a href='../' class='btn'>🏠 صفحه اصلی</a>";
    echo "</div>";
    echo "</div>";
    
    // اقدامات
    if (isset($_GET['action'])) {
        echo "<div class='card'>";
        
        switch ($_GET['action']) {
            case 'fix_tables':
                echo "<h2>🔧 اصلاح جداول</h2>";
                
                // مطمئن شویم جدول products ستون صحیح دارد
                $pdo->exec("
                    ALTER TABLE products 
                    CHANGE COLUMN product_id product_id INT AUTO_INCREMENT,
                    ADD COLUMN IF NOT EXISTS name VARCHAR(200) NOT NULL AFTER product_id,
                    ADD COLUMN IF NOT EXISTS sku VARCHAR(50) AFTER name,
                    ADD COLUMN IF NOT EXISTS price DECIMAL(12,2) DEFAULT 0 AFTER sku,
                    ADD COLUMN IF NOT EXISTS quantity INT DEFAULT 0 AFTER price,
                    ADD COLUMN IF NOT EXISTS category_id INT AFTER quantity,
                    ADD COLUMN IF NOT EXISTS is_published BOOLEAN DEFAULT TRUE AFTER category_id,
                    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER is_published
                ");
                
                echo "<p class='success'>✅ جدول products اصلاح شد</p>";
                break;
                
            case 'add_sample':
                echo "<h2>➕ افزودن داده‌های نمونه</h2>";
                
                // افزودن دسته‌بندی‌های نمونه
                $categories = [
                    ['الکترونیک', 'electronics'],
                    ['پوشاک', 'clothing'],
                    ['خانه و آشپزخانه', 'home-kitchen']
                ];
                
                foreach ($categories as $cat) {
                    $pdo->prepare("INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)")->execute($cat);
                }
                echo "<p class='success'>✅ دسته‌بندی‌های نمونه اضافه شدند</p>";
                
                // افزودن محصولات نمونه
                $products = [
                    ['گوشی سامسونگ Galaxy S23', 'SM-S23U', 35000000, 15, 1, 1],
                    ['لپ‌تاپ ایسوس ROG Strix', 'AS-ROG01', 55000000, 8, 1, 1],
                    ['تی‌شرت مردانه نایک', 'NK-TS001', 450000, 50, 2, 1],
                    ['قابلمه استیل ۵ لیتری', 'KT-POT01', 680000, 25, 3, 1]
                ];
                
                foreach ($products as $product) {
                    $pdo->prepare("
                        INSERT IGNORE INTO products (name, sku, price, quantity, category_id, is_published) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ")->execute($product);
                }
                echo "<p class='success'>✅ ۴ محصول نمونه اضافه شدند</p>";
                break;
        }
        
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='card' style='background: #fef2f2; border: 2px solid #fecaca;'>";
    echo "<h2 style='color: #991b1b;'>❌ خطا در بررسی دیتابیس</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>اطمینان حاصل کنید:</p>";
    echo "<ol>";
    echo "<li>دیتابیس villoo وجود دارد</li>";
    echo "<li>کاربر root دسترسی دارد</li>";
    echo "<li>جدول products ایجاد شده است</li>";
    echo "</ol>";
    echo "</div>";
}

echo "</div>";
echo "</body>";
echo "</html>";
?>