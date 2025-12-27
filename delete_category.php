<?php
// delete_category.php
session_start();
require_once __DIR__ . '/config.php'; // استفاده از کانفیگ اصلی

// بررسی دسترسی مدیر
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// دریافت و اعتبارسنجی ID دسته‌بندی
$category_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$category_id || $category_id <= 0) {
    $_SESSION['error'] = 'شناسه دسته‌بندی نامعتبر است';
    header('Location: dashboard.php?page=categories');
    exit;
}

// بررسی تأیید حذف
$confirmed = filter_input(INPUT_GET, 'confirm', FILTER_SANITIZE_STRING);

try {
    // دریافت اطلاعات دسته‌بندی
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        $_SESSION['error'] = 'دسته‌بندی مورد نظر یافت نشد';
        header('Location: dashboard.php?page=categories');
        exit;
    }
    
    // تعداد محصولات این دسته‌بندی
    $product_stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $product_stmt->execute([$category_id]);
    $product_count = $product_stmt->fetchColumn();
    
} catch (PDOException $e) {
    die("خطا در اتصال به دیتابیس: " . $e->getMessage());
}

// پردازش حذف در صورت تأیید
if ($confirmed === 'yes') {
    try {
        // شروع تراکنش
        $pdo->beginTransaction();
        
        // 1. به‌روزرسانی محصولات به حالت بدون دسته
        $update_products = $pdo->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?");
        $update_products->execute([$category_id]);
        
        // 2. حذف آیکون اگر وجود دارد
        $deleted_files = 0;
        if (!empty($category['icon_url']) && file_exists(__DIR__ . '/' . $category['icon_url'])) {
            if (@unlink(__DIR__ . '/' . $category['icon_url'])) {
                $deleted_files++;
            }
        }
        
        // 3. حذف دسته‌بندی از دیتابیس
        $delete_stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
        $delete_stmt->execute([$category_id]);
        
        // تایید تراکنش
        $pdo->commit();
        
        // پیام موفقیت
        $success_message = "دسته‌بندی '{$category['category_name']}' با موفقیت حذف شد.";
        if ($product_count > 0) {
            $success_message .= " ($product_count محصول به حالت بدون دسته منتقل شد)";
        }
        if ($deleted_files > 0) {
            $success_message .= " (فایل آیکون حذف شد)";
        }
        
        $_SESSION['success'] = $success_message;
        header('Location: dashboard.php?page=categories');
        exit;
        
    } catch (Exception $e) {
        // بازگشت تراکنش در صورت خطا
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        $_SESSION['error'] = 'خطا در حذف دسته‌بندی: ' . $e->getMessage();
        header("Location: delete_category.php?id=$category_id");
        exit;
    }
}

// تاریخ ایجاد
$created_date = date('Y/m/d', strtotime($category['created_at']));
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حذف دسته‌بندی - ویلو</title>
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
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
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
        
        /* اطلاعات دسته‌بندی */
        .category-info {
            background: #fffbeb;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid #fbbf24;
        }
        
        .category-title {
            font-size: 1.4rem;
            color: #92400e;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #fbbf24;
        }
        
        .category-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-size: 0.85rem;
            color: #92400e;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 1rem;
            color: #78350f;
            font-weight: 500;
        }
        
        /* هشدارها */
        .warning-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .warning-title {
            color: #991b1b;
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
            color: #991b1b;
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
        
        .stat-item.warning {
            background: #fffbeb;
            border: 1px solid #fbbf24;
        }
        
        .stat-number {
            display: block;
            font-size: 1.5rem;
            font-weight: bold;
            color: #d97706;
            margin-bottom: 5px;
        }
        
        .stat-number.warning {
            color: #dc2626;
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
            
            .stats, .category-details {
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
        
        <div class="card">
            <div class="card-header">
                <h1>
                    <i class="fas fa-exclamation-triangle"></i>
                    تأیید حذف دسته‌بندی
                </h1>
                <p>این عمل غیرقابل بازگشت است</p>
            </div>
            
            <div class="card-body">
                <!-- اطلاعات دسته‌بندی -->
                <div class="category-info">
                    <div class="category-title">
                        <?php echo htmlspecialchars($category['category_name']); ?>
                    </div>
                    
                    <div class="category-details">
                        <div class="detail-item">
                            <span class="detail-label">شناسه:</span>
                            <span class="detail-value">#<?php echo $category_id; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">تاریخ ایجاد:</span>
                            <span class="detail-value"><?php echo $created_date; ?></span>
                        </div>
                        <?php if (!empty($category['description'])): ?>
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <span class="detail-label">توضیحات:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($category['description']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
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
                            تمام اطلاعات این دسته‌بندی به طور دائمی حذف خواهد شد
                        </li>
                        <li>
                            <i class="fas fa-box" style="color: #f59e0b;"></i>
                            <?php echo $product_count; ?> محصول به حالت "بدون دسته" منتقل می‌شوند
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
                        <span class="stat-number">#<?php echo $category_id; ?></span>
                        <span class="stat-label">شناسه دسته‌بندی</span>
                    </div>
                    <div class="stat-item <?php echo $product_count > 0 ? 'warning' : ''; ?>">
                        <span class="stat-number <?php echo $product_count > 0 ? 'warning' : ''; ?>">
                            <?php echo $product_count; ?>
                        </span>
                        <span class="stat-label">تعداد محصولات</span>
                    </div>
                    <?php if (!empty($category['icon_url'])): ?>
                    <div class="stat-item">
                        <span class="stat-number"><i class="fas fa-image"></i></span>
                        <span class="stat-label">دارای آیکون</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- دکمه‌های عملیات -->
                <div class="action-buttons">
                    <button type="button" class="btn btn-delete" id="deleteBtn" onclick="confirmDeletion()">
                        <i class="fas fa-trash"></i>
                        حذف دسته‌بندی
                    </button>
                    
                    <a href="dashboard.php?page=categories" class="btn btn-cancel">
                        <i class="fas fa-times"></i>
                        انصراف و بازگشت
                    </a>
                </div>
                
                <!-- لینک‌های اضافی -->
                <div style="margin-top: 25px; text-align: center;">
                    <?php if ($product_count > 0): ?>
                    <a href="dashboard.php?page=products&category=<?php echo $category_id; ?>" 
                       style="color: #d97706; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; margin: 0 15px;">
                        <i class="fas fa-eye"></i>
                        مشاهده محصولات
                    </a>
                    <?php endif; ?>
                    
                    <a href="edit_category.php?id=<?php echo $category_id; ?>" 
                       style="color: #3b82f6; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; margin: 0 15px;">
                        <i class="fas fa-edit"></i>
                        بازگشت به ویرایش
                    </a>
                </div>
                
                <!-- لودینگ -->
                <div class="loading" id="loading">
                    <div class="loading-spinner"></div>
                    <p>در حال حذف دسته‌بندی، لطفاً صبر کنید...</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // تأیید حذف
        function confirmDeletion() {
            const productCount = <?php echo $product_count; ?>;
            let message;
            
            if (productCount > 0) {
                message = `⚠️ هشدار!\n\nاین دسته‌بندی شامل ${productCount} محصول است.\n\nبا حذف این دسته‌بندی:\n`;
                message += '• تمام محصولات به حالت "بدون دسته" منتقل می‌شوند\n';
                message += '• اطلاعات دسته‌بندی به طور کامل حذف خواهد شد\n';
                message += '• امکان بازیابی وجود ندارد\n\n';
                message += 'آیا مطمئن هستید که می‌خواهید ادامه دهید؟';
            } else {
                message = 'آیا مطمئن هستید که می‌خواهید این دسته‌بندی را حذف کنید؟\nاین عمل قابل بازگشت نیست!';
            }
            
            const confirmed = confirm(message);
            
            if (confirmed) {
                // نمایش لودینگ
                const loading = document.getElementById('loading');
                const deleteBtn = document.getElementById('deleteBtn');
                
                loading.style.display = 'block';
                deleteBtn.disabled = true;
                deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> در حال حذف...';
                
                // هدایت به صفحه حذف
                setTimeout(() => {
                    window.location.href = `delete_category.php?id=<?php echo $category_id; ?>&confirm=yes`;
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