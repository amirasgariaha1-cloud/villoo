<?php
// products.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';
require_once 'functions.php';
require_admin();

// پارامترهای جستجو
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// ساخت شرط‌های WHERE
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_id) && $category_id !== 'all') {
    $where[] = "p.category_id = ?";
    $params[] = $category_id;
}

$where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";

// دریافت تعداد کل
$sql_count = "SELECT COUNT(*) as count FROM products p $where_clause";
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_count = $stmt_count->fetchColumn();

// دریافت محصولات
$sql = "SELECT p.*, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        $where_clause 
        ORDER BY p.created_at DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// دریافت دسته‌بندی‌ها برای فیلتر
$categories = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name")->fetchAll();

// تعداد صفحات
$total_pages = ceil($total_count / $limit);
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت محصولات - ویلو</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #3b82f6;
            --secondary: #1e40af;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #1e293b;
            --light: #f8fafc;
            --gray: #64748b;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Vazirmatn', 'Tahoma', sans-serif; background: #f1f5f9; }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* هدر */
        .page-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .page-title h1 {
            color: var(--dark);
            font-size: 1.8rem;
            margin-bottom: 8px;
        }
        .page-title p {
            color: var(--gray);
        }
        .btn-add {
            padding: 12px 25px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        
        /* فیلترها */
        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr auto auto;
            gap: 15px;
            align-items: flex-end;
        }
        .form-group {
            margin-bottom: 0;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: inherit;
            transition: border 0.3s;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-secondary {
            background: var(--light);
            color: var(--dark);
        }
        
        /* جدول */
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }
        th {
            background: var(--light);
            padding: 18px 20px;
            text-align: right;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }
        td {
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.2s;
        }
        tr:hover td {
            background: #f8fafc;
        }
        
        /* وضعیت‌ها */
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }
        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }
        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }
        
        /* دکمه‌های عملیات */
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        .btn-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-edit {
            background: #dbeafe;
            color: var(--primary);
        }
        .btn-view {
            background: #d1fae5;
            color: var(--success);
        }
        .btn-delete {
            background: #fee2e2;
            color: var(--danger);
        }
        .btn-icon:hover {
            transform: translateY(-2px);
        }
        
        /* صفحه‌بندی */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 30px;
        }
        .page-link {
            padding: 10px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s;
        }
        .page-link:hover {
            background: var(--light);
        }
        .page-link.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        /* پیام‌ها */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        /* ریسپانسیو */
        @media (max-width: 1024px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            .container {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- هدر صفحه -->
        <div class="page-header">
            <div class="header-content">
                <div class="page-title">
                    <h1>📦 مدیریت محصولات</h1>
                    <p><?php echo number_format($total_count); ?> محصول در سیستم وجود دارد</p>
                </div>
                <div>
                    <a href="add_product.php" class="btn-add">
                        <i class="fas fa-plus"></i>
                        افزودن محصول جدید
                    </a>
                </div>
            </div>
        </div>
        
        <!-- پیام‌ها -->
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($_GET['success']); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($_GET['error']); ?></span>
        </div>
        <?php endif; ?>
        
        <!-- فیلتر و جستجو -->
        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="form-group">
                    <label for="search">🔍 جستجو</label>
                    <input type="text" 
                           id="search" 
                           name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="جستجوی محصول، SKU یا توضیحات..."
                           class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="category_id">📁 دسته‌بندی</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="all">همه دسته‌بندی‌ها</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['category_id']; ?>" 
                                <?php echo $category_id == $category['category_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    جستجو
                </button>
                
                <a href="products.php" class="btn btn-secondary">
                    <i class="fas fa-redo"></i>
                    بازنشانی
                </a>
            </form>
        </div>
        
        <!-- جدول محصولات -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>محصول</th>
                        <th>دسته‌بندی</th>
                        <th>قیمت</th>
                        <th>موجودی</th>
                        <th>وضعیت</th>
                        <th>تاریخ ایجاد</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 60px 20px;">
                            <div style="font-size: 3rem; color: #e2e8f0; margin-bottom: 15px;">
                                <i class="fas fa-box-open"></i>
                            </div>
                            <h3 style="color: var(--dark); margin-bottom: 10px;">محصولی یافت نشد</h3>
                            <p style="color: var(--gray); margin-bottom: 20px;">
                                <?php echo $search ? 'نتیجه‌ای برای "' . htmlspecialchars($search) . '" یافت نشد.' : 'هنوز محصولی اضافه نشده است.'; ?>
                            </p>
                            <a href="add_product.php" class="btn-add">
                                <i class="fas fa-plus"></i>
                                افزودن اولین محصول
                            </a>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <?php if (!empty($product['featured_image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($product['featured_image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         style="width: 60px; height: 60px; border-radius: 8px; object-fit: cover;">
                                    <?php else: ?>
                                    <div style="width: 60px; height: 60px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 1.2rem;">
                                        <i class="fas fa-box"></i>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <div style="font-weight: 500; margin-bottom: 5px;"><?php echo htmlspecialchars($product['name']); ?></div>
                                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo $product['sku']; ?></div>
                                    </div>
                                </div>
                            </td>
                            
                            <td>
                                <?php if ($product['category_name']): ?>
                                <span class="badge badge-info"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                <?php else: ?>
                                <span style="color: var(--gray); font-size: 0.85rem;">بدون دسته</span>
                                <?php endif; ?>
                            </td>
                            
                            <td style="font-weight: 500;">
                                <?php echo number_format($product['price'] ?? 0); ?> تومان
                            </td>
                            
                            <td>
                                <?php
                                $quantity = $product['stock_quantity'] ?? 0;
                                if ($quantity == 0) {
                                    echo '<span class="badge badge-danger">ناموجود</span>';
                                } elseif ($quantity < 5) {
                                    echo '<span class="badge badge-warning">' . $quantity . ' عدد</span>';
                                } else {
                                    echo '<span class="badge badge-success">' . $quantity . ' عدد</span>';
                                }
                                ?>
                            </td>
                            
                            <td>
                                <?php if (($product['is_published'] ?? 0) == 1): ?>
                                <span class="badge badge-success">✅ فعال</span>
                                <?php else: ?>
                                <span class="badge badge-danger">⭕ غیرفعال</span>
                                <?php endif; ?>
                            </td>
                            
                            <td style="color: var(--gray); font-size: 0.9rem;">
                                <?php echo !empty($product['created_at']) ? date('Y/m/d', strtotime($product['created_at'])) : 'نامشخص'; ?>
                            </td>
                            
                            <td>
                                <div class="action-buttons">
                                    <a href="edit_product.php?id=<?php echo $product['product_id']; ?>" 
                                       class="btn-icon btn-edit" 
                                       title="ویرایش">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="view_product.php?id=<?php echo $product['product_id']; ?>" 
                                       class="btn-icon btn-view"
                                       title="مشاهده">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="delete_product.php?id=<?php echo $product['product_id']; ?>" 
                                       class="btn-icon btn-delete"
                                       title="حذف"
                                       onclick="return confirm('آیا از حذف محصول \"<?php echo addslashes($product['name']); ?>\" اطمینان دارید؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- صفحه‌بندی -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $category_id; ?>" 
               class="page-link">
                <i class="fas fa-chevron-right"></i> قبلی
            </a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == $page): ?>
                <span class="page-link active"><?php echo $i; ?></span>
                <?php else: ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $category_id; ?>" 
                   class="page-link">
                    <?php echo $i; ?>
                </a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $category_id; ?>" 
               class="page-link">
                بعدی <i class="fas fa-chevron-left"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // جستجوی سریع با اینتر
        document.getElementById('search').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
        
        // تأیید حذف با زیبایی بیشتر
        function confirmDelete(button) {
            const productName = button.getAttribute('data-name');
            if (confirm(`آیا از حذف محصول "${productName}" اطمینان دارید؟\nاین عمل قابل بازگشت نیست!`)) {
                return true;
            }
            return false;
        }
    </script>
</body>
</html>