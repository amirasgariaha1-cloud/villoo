<?php
// delete_product.php
session_start();
require_once __DIR__ . '/config.php';

// بررسی دسترسی مدیر
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// دریافت و اعتبارسنجی ID محصول
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$product_id || $product_id <= 0) {
    $_SESSION['error'] = 'شناسه محصول نامعتبر است';
    header('Location: dashboard.php?page=products');
    exit;
}

// بررسی تأیید حذف
$confirmed = filter_input(INPUT_GET, 'confirm', FILTER_SANITIZE_STRING);

try {
    // دریافت اطلاعات محصول
    $stmt = $pdo->prepare("
        SELECT p.*, c.category_name
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.product_id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error'] = 'محصول مورد نظر یافت نشد';
        header('Location: dashboard.php?page=products');
        exit;
    }
    
} catch (PDOException $e) {
    die("خطا در اتصال به دیتابیس: " . $e->getMessage());
}

// پردازش حذف در صورت تأیید
if ($confirmed === 'yes') {
    try {
        // 1. بررسی وجود سفارش برای این محصول
        $check_orders_stmt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
        $check_orders_stmt->execute([$product_id]);
        $order_count = $check_orders_stmt->fetchColumn();
        
        if ($order_count > 0) {
            $_SESSION['error'] = "این محصول در $order_count سفارش استفاده شده است و قابل حذف نیست.";
            header("Location: delete_product.php?id=$product_id");
            exit;
        }
        
        // 2. حذف تصویر اصلی
        $deleted_files = 0;
        if (!empty($product['featured_image_url']) && file_exists(__DIR__ . '/' . $product['featured_image_url'])) {
            if (@unlink(__DIR__ . '/' . $product['featured_image_url'])) {
                $deleted_files++;
            }
        }
        
        // 3. حذف محصول از دیتابیس
        $delete_stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
        $delete_stmt->execute([$product_id]);
        
        // 4. پیام موفقیت
        $success_message = "محصول '{$product['name']}' با موفقیت حذف شد.";
        if ($deleted_files > 0) {
            $success_message .= " (فایل تصویر نیز حذف شد)";
        }
        
        $_SESSION['success'] = $success_message;
        header('Location: dashboard.php?page=products');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error'] = 'خطا در حذف محصول: ' . $e->getMessage();
        header("Location: delete_product.php?id=$product_id");
        exit;
    }
}

// محاسبه تاریخچه
$created_date = date('Y/m/d', strtotime($product['created_at']));
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حذف محصول - ویلو</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Vazirmatn', 'Tahoma', sans-serif;
        }
        
        body { 
            background: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            width: 100%;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        .card-header h1 {
            font-size: 1.8rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .card-body {
            padding: 30px;
        }
        
        /* پیام‌ها */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        /* اطلاعات محصول */
        .product-info {
            background: #fef2f2;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid #fecaca;
        }
        
        .product-title {
            font-size: 1.4rem;
            color: #1f2937;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #fecaca;
        }
        
        .product-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 1rem;
            color: #1f2937;
            font-weight: 500;
        }
        
        /* هشدارها */
        .warning-box {
            background: #fffbeb;
            border: 1px solid #fbbf24;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .warning-title {
            color: #92400e;
            font-size: 1.1rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .warning-list {
            list-style: none;
            padding-right: 20px;
        }
        
        .warning-list li {
            margin-bottom: 10px;
            color: #92400e;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        
        /* آمار */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-item {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            display: block;
            font-size: 1.5rem;
            font-weight: bold;
            color: #ef4444;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: #6b7280;
        }
        
        /* دکمه‌ها */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 1rem;
        }
        
        .btn-delete {
            background: #ef4444;
            color: white;
        }
        
        .btn-delete:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        .btn-cancel {
            background: #f3f4f6;
            color: #4b5563;
        }
        
        .btn-cancel:hover {
            background: #e5e7eb;
            transform: translateY(-2px);
        }
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }
        
        /* لودینگ */
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #ef4444;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* ریسپانسیو */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .card-body {
                padding: 20px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .stats, .product-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- پیام خطا از سشن -->
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <!-- پیام موفقیت از سشن -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h1>
                    <i class="fas fa-exclamation-triangle"></i>
                    تأیید حذف محصول
                </h1>
                <p>این عمل غیرقابل بازگشت است</p>
            </div>
            
            <div class="card-body">
                <!-- اطلاعات محصول -->
                <div class="product-info">
                    <div class="product-title">
                        <?php echo htmlspecialchars($product['name']); ?>
                        <span style="font-size: 0.9rem; color: #6b7280; display: block; margin-top: 5px;">
                            SKU: <?php echo htmlspecialchars($product['sku']); ?>
                        </span>
                    </div>
                    
                    <div class="product-details">
                        <div class="detail-item">
                            <span class="detail-label">دسته‌بندی:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($product['category_name'] ?? 'بدون دسته'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">قیمت:</span>
                            <span class="detail-value"><?php echo number_format($product['price']); ?> تومان</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">موجودی:</span>
                            <span class="detail-value"><?php echo number_format($product['stock_quantity']); ?> عدد</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">تاریخ ایجاد:</span>
                            <span class="detail-value"><?php echo $created_date; ?></span>
                        </div>
                    </div>
                    
                    <!-- نمایش تصویر محصول -->
                    <?php if (!empty($product['featured_image_url'])): ?>
                    <div style="margin-top: 20px; text-align: center;">
                        <p style="color: #6b7280; margin-bottom: 10px; font-size: 0.9rem;">تصویر محصول:</p>
                        <img src="<?php echo $product['featured_image_url']; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             style="max-width: 200px; border-radius: 8px; border: 1px solid #e5e7eb;"
                             onerror="this.style.display='none'">
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- هشدارها -->
                <div class="warning-box">
                    <div class="warning-title">
                        <i class="fas fa-radiation-alt"></i>
                        هشدارهای مهم
                    </div>
                    <ul class="warning-list">
                        <li>
                            <i class="fas fa-ban" style="color: #dc2626;"></i>
                            تمام اطلاعات این محصول به طور دائمی حذف خواهد شد
                        </li>
                        <li>
                            <i class="fas fa-file-image" style="color: #dc2626;"></i>
                            تصاویر مرتبط با محصول از سرور حذف می‌شود
                        </li>
                        <li>
                            <i class="fas fa-history" style="color: #dc2626;"></i>
                            امکان بازیابی اطلاعات وجود ندارد
                        </li>
                    </ul>
                </div>
                
                <!-- آمار -->
                <div class="stats">
                    <div class="stat-item">
                        <span class="stat-number">#<?php echo $product_id; ?></span>
                        <span class="stat-label">شناسه محصول</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $product['stock_quantity']; ?></span>
                        <span class="stat-label">موجودی فعلی</span>
                    </div>
                    <?php if ($product['featured_image_url']): ?>
                    <div class="stat-item">
                        <span class="stat-number"><i class="fas fa-image"></i></span>
                        <span class="stat-label">دارای تصویر</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- دکمه‌های عملیات -->
                <div class="action-buttons">
                    <button type="button" class="btn btn-delete" id="deleteBtn" onclick="confirmDeletion()">
                        <i class="fas fa-trash"></i>
                        حذف محصول
                    </button>
                    
                    <a href="dashboard.php?page=products" class="btn btn-cancel">
                        <i class="fas fa-times"></i>
                        انصراف و بازگشت
                    </a>
                </div>
                
                <!-- لودینگ -->
                <div class="loading" id="loading">
                    <div class="loading-spinner"></div>
                    <p>در حال حذف محصول، لطفاً صبر کنید...</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // تأیید حذف
        function confirmDeletion() {
            const confirmed = confirm('آیا مطمئن هستید که می‌خواهید این محصول را حذف کنید؟\nاین عمل قابل بازگشت نیست!');
            
            if (confirmed) {
                // نمایش لودینگ
                const loading = document.getElementById('loading');
                const deleteBtn = document.getElementById('deleteBtn');
                
                loading.style.display = 'block';
                deleteBtn.disabled = true;
                deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> در حال حذف...';
                
                // هدایت به صفحه حذف
                setTimeout(() => {
                    window.location.href = `delete_product.php?id=<?php echo $product_id; ?>&confirm=yes`;
                }, 1000);
            }
            
            return false;
        }
        
        // اگر پیام خطا نمایش داده شده، فرم را غیرفعال کن
        document.addEventListener('DOMContentLoaded', function() {
            const errorAlert = document.querySelector('.alert-danger');
            if (errorAlert) {
                const deleteBtn = document.getElementById('deleteBtn');
                deleteBtn.disabled = true;
                deleteBtn.innerHTML = '<i class="fas fa-ban"></i> امکان حذف وجود ندارد';
                deleteBtn.style.backgroundColor = '#9ca3af';
            }
        });
    </script>
</body>
</html>