<?php
require_once 'config.php';
require_admin();

// پارامترهای صفحه‌بندی
$page = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
$per_page = ITEMS_PER_PAGE;

// دریافت محصولات
$products_data = get_all_products($page, $per_page);
$products = $products_data['products'];
$total_pages = $products_data['total_pages'];

// عملیات
if (isset($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];
    if (delete_product($product_id)) {
        $message = 'محصول با موفقیت حذف شد.';
        // رفرش صفحه
        header('Location: dashboard.php?page=products&message=' . urlencode($message));
        exit;
    } else {
        $error = 'خطا در حذف محصول.';
    }
}

// دریافت پیام‌ها
$message = $_GET['message'] ?? '';
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت محصولات - ویلو</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Vazirmatn', sans-serif; }
        body { background: #f1f5f9; padding: 20px; }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .admin-header {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .admin-header h1 {
            color: #1e293b;
            font-size: 1.8rem;
        }
        
        .back-btn {
            padding: 10px 20px;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .back-btn:hover {
            background: #2563eb;
        }
        
        .message-box {
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 8px;
        }
        
        .message-box.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }
        
        .message-box.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }
        
        .add-btn {
            display: inline-block;
            padding: 12px 25px;
            background: #10b981;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .add-btn:hover {
            background: #059669;
            transform: translateY(-2px);
        }
        
        .products-table {
            width: 100%;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .products-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .products-table th {
            background: #f8fafc;
            padding: 15px;
            text-align: right;
            color: #475569;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 600;
        }
        
        .products-table td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #1e293b;
        }
        
        .products-table tr:hover {
            background: #f8fafc;
        }
        
        .product-image {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-badge.published {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-badge.draft {
            background: #f1f5f9;
            color: #64748b;
        }
        
        .featured-badge {
            display: inline-block;
            padding: 3px 8px;
            background: #fef3c7;
            color: #92400e;
            border-radius: 12px;
            font-size: 0.7rem;
            margin-right: 5px;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .edit-btn {
            background: #3b82f6;
            color: white;
        }
        
        .edit-btn:hover {
            background: #2563eb;
        }
        
        .delete-btn {
            background: #ef4444;
            color: white;
        }
        
        .delete-btn:hover {
            background: #dc2626;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        
        .page-link {
            padding: 8px 15px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            color: #1e293b;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .page-link:hover {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .page-link.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .search-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .search-form {
            display: flex;
            gap: 10px;
        }
        
        .search-input {
            flex: 1;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: inherit;
        }
        
        .search-btn {
            padding: 12px 25px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #64748b;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #cbd5e1;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-box"></i> مدیریت محصولات</h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> بازگشت به داشبورد
            </a>
        </div>
        
        <?php if ($message): ?>
            <div class="message-box success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message-box error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <a href="dashboard.php?page=add_product" class="add-btn">
            <i class="fas fa-plus"></i> افزودن محصول جدید
        </a>
        
        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="hidden" name="page" value="products">
                <input type="text" name="search" placeholder="جستجوی محصول..." class="search-input">
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> جستجو
                </button>
            </form>
        </div>
        
        <div class="products-table">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>هنوز محصولی ثبت نشده است</h3>
                    <p>اولین محصول خود را اضافه کنید</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>تصویر</th>
                            <th>نام محصول</th>
                            <th>دسته‌بندی</th>
                            <th>قیمت</th>
                            <th>موجودی</th>
                            <th>وضعیت</th>
                            <th>تاریخ ایجاد</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($product['featured_image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     class="product-image"
                                     onerror="this.src='assets/images/default-product.jpg'">
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                <?php if ($product['is_featured']): ?>
                                    <span class="featured-badge">ویژه</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($product['category_name'] ?? 'بدون دسته'); ?>
                            </td>
                            <td>
                                <strong><?php echo $product['formatted_price']; ?></strong>
                            </td>
                            <td>
                                <?php echo $product['quantity']; ?>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $product['is_published'] ? 'published' : 'draft'; ?>">
                                    <?php echo $product['is_published'] ? 'منتشر شده' : 'پیش‌نویس'; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo persian_date($product['created_at'], 'Y/m/d'); ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="dashboard.php?page=add_product&id=<?php echo $product['product_id']; ?>" 
                                       class="action-btn edit-btn">
                                        <i class="fas fa-edit"></i> ویرایش
                                    </a>
                                    <a href="?page=products&delete=<?php echo $product['product_id']; ?>" 
                                       class="action-btn delete-btn"
                                       onclick="return confirm('آیا از حذف این محصول مطمئن هستید؟')">
                                        <i class="fas fa-trash"></i> حذف
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=products&page_num=<?php echo $page - 1; ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i> قبلی
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=products&page_num=<?php echo $i; ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=products&page_num=<?php echo $page + 1; ?>" class="page-link">
                            بعدی <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>