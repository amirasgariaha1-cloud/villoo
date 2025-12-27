<?php
// dashboard.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('display_startup_errors', 1);

require_once 'config.php';
require_once 'functions.php';

// بررسی لاگین ادمین
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// پردازش فرم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

   if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
    } else {
        $error = 'نام کاربری یا رمز عبور اشتباه است!';
    }


// تعیین صفحه فعلی
$page = $_GET['page'] ?? 'dashboard';
$page = preg_replace('/[^a-z_]/', '', $page); // امنیت

// پردازش درخواست‌های Ajax
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = process_ajax_request();
    echo json_encode($response);
    exit();
}

// دریافت داده‌ها بر اساس صفحه
$data = [];
switch ($page) {
    case 'products':
        $data['products'] = get_all_products();
        $data['categories'] = get_all_categories();
        $data['groups'] = get_all_groups();
        break;
    case 'categories':
        $data['categories'] = get_all_categories();
        $data['groups'] = get_all_groups();
        break;
    case 'groups':
        $data['groups'] = get_all_groups();
        break;
    case 'orders':
        $data['orders'] = get_all_orders();
        $data['stats'] = get_orders_stats();
        break;
    case 'sliders':
        $data['sliders'] = get_all_sliders();
        break;
    case 'users':
        $data['users'] = get_all_users();
        break; // ✅ تابع دیگر اینجا تعریف نمی‌شود
    default: // dashboard
        $data['stats'] = get_dashboard_stats(); // ✅ فقط فراخوانی تابع
        $data['recent_orders'] = get_all_orders(['limit' => 5]);
        $data['products_stats'] = get_products_stats();
        break;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>پنل مدیریت ویلو - <?php echo ucfirst($page); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/vazir-font@30.0.0/dist/font-face.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Vazir', sans-serif;
            background: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* سایدبار */
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .logo {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .logo h1 {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .logo span {
            font-size: 0.9rem;
            opacity: 0.9;
            display: block;
            margin-top: 5px;
        }
        
        .nav-menu {
            padding: 20px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-right: 4px solid transparent;
        }
        
        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            border-right-color: #10b981;
        }
        
        .nav-item.active {
            background: rgba(255,255,255,0.15);
            color: white;
            border-right-color: #10b981;
        }
        
        .nav-item i {
            margin-left: 10px;
            font-size: 1.1rem;
            width: 24px;
        }
        
        /* محتوای اصلی */
        .main-content {
            flex: 1;
            overflow-x: hidden;
        }
        
        .header {
            background: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .header h2 {
            color: #1e293b;
            font-size: 1.5rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: #3b82f6;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .logout-btn {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-family: inherit;
            font-size: 0.9rem;
        }
        
        /* محتوای صفحه */
        .content {
            padding: 30px;
        }
        
        /* کارت‌ها */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }
        
        .stat-icon.blue { background: #dbeafe; color: #1d4ed8; }
        .stat-icon.green { background: #d1fae5; color: #047857; }
        .stat-icon.yellow { background: #fef3c7; color: #b45309; }
        .stat-icon.red { background: #fee2e2; color: #b91c1c; }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #64748b;
            font-size: 0.95rem;
        }
        
        /* جداول */
        .data-table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .table-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-header h3 {
            color: #1e293b;
            font-size: 1.2rem;
        }
        
        .add-btn {
            background: #10b981;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th {
            background: #f8fafc;
            padding: 15px;
            text-align: right;
            color: #475569;
            font-weight: 600;
            border-bottom: 1px solid #e2e8f0;
        }
        
        table td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #334155;
        }
        
        table tr:hover {
            background: #f8fafc;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-edit, .btn-delete {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-family: inherit;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-edit {
            background: #3b82f6;
            color: white;
        }
        
        .btn-delete {
            background: #ef4444;
            color: white;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fef3c7; color: #b45309; }
        .status-published { background: #d1fae5; color: #047857; }
        .status-cancelled { background: #fee2e2; color: #b91c1c; }
        
        /* فرم‌ها */
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e293b;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
            transition: border 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-start;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }
        
        .btn-primary {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 1rem;
        }
        
        .btn-secondary {
            background: #64748b;
            color: white;
        }
        
        /* مودال */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 0;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 1.3rem;
            color: #1e293b;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #64748b;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        /* هشدارها */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }
        
        .alert.show {
            display: block;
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
        
        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        
        /* ریسپانسیو */
        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
            }
            
            .content {
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .table-header {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .add-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- سایدبار -->
        <aside class="sidebar">
            <div class="logo">
                <h1>ویـــلو <span>ادمین</span></h1>
            </div>
            
            <nav class="nav-menu">
                <a href="dashboard.php" class="nav-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>داشبورد</span>
                </a>
                
                <a href="dashboard.php?page=products" class="nav-item <?php echo $page == 'products' ? 'active' : ''; ?>">
                    <i class="fas fa-box"></i>
                    <span>محصولات</span>
                </a>
                
                <a href="dashboard.php?page=categories" class="nav-item <?php echo $page == 'categories' ? 'active' : ''; ?>">
                    <i class="fas fa-folder"></i>
                    <span>دسته‌بندی‌ها</span>
                </a>
                
                <a href="dashboard.php?page=groups" class="nav-item <?php echo $page == 'groups' ? 'active' : ''; ?>">
                    <i class="fas fa-layer-group"></i>
                    <span>گروه‌ها</span>
                </a>
                
                <a href="dashboard.php?page=orders" class="nav-item <?php echo $page == 'orders' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    <span>سفارشات</span>
                </a>
                
                <a href="dashboard.php?page=sliders" class="nav-item <?php echo $page == 'sliders' ? 'active' : ''; ?>">
                    <i class="fas fa-images"></i>
                    <span>اسلایدرها</span>
                </a>
                
                <a href="dashboard.php?page=users" class="nav-item <?php echo $page == 'users' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>کاربران</span>
                </a>
            </nav>
        </aside>
        
        <!-- محتوای اصلی -->
        <main class="main-content">
            <header class="header">
                <h2>
                    <?php 
                    $page_titles = [
                        'dashboard' => 'داشبورد مدیریت',
                        'products' => 'مدیریت محصولات',
                        'categories' => 'مدیریت دسته‌بندی‌ها',
                        'groups' => 'مدیریت گروه‌ها',
                        'orders' => 'مدیریت سفارشات',
                        'sliders' => 'مدیریت اسلایدرها',
                        'users' => 'مدیریت کاربران'
                    ];
                    echo $page_titles[$page] ?? 'پنل مدیریت';
                    ?>
                </h2>
                
                <div class="user-info">
                    <div class="user-avatar">
                        <?php 
                        $username = $_SESSION['username'] ?? 'ادمین';
                        echo mb_substr($username, 0, 1);
                        ?>
                    </div>
                    <button class="logout-btn" onclick="window.location.href='logout.php'">
                        <i class="fas fa-sign-out-alt"></i> خروج
                    </button>
                </div>
            </header>
            
            <!-- هشدارها -->
            <div id="alert-container" style="margin: 20px 30px 0 30px;"></div>
            
            <!-- محتوای صفحه -->
            <div class="content">
                <?php if ($page == 'dashboard'): ?>
                    <!-- داشبورد -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon blue">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="stat-value"><?php echo $data['stats']['total_products'] ?? 0; ?></div>
                            <div class="stat-label">محصولات</div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon green">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-value"><?php echo $data['stats']['today_orders'] ?? 0; ?></div>
                            <div class="stat-label">سفارشات امروز</div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon yellow">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-value"><?php echo $data['stats']['total_users'] ?? 0; ?></div>
                            <div class="stat-label">کاربران</div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon red">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-value"><?php echo number_format($data['stats']['today_revenue'] ?? 0); ?> ریال</div>
                            <div class="stat-label">درآمد امروز</div>
                        </div>
                    </div>
                    
                    <div class="data-table-container">
                        <div class="table-header">
                            <h3>آخرین سفارشات</h3>
                        </div>
                        <?php if (!empty($data['recent_orders'])): ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>شماره سفارش</th>
                                        <th>مشتری</th>
                                        <th>مبلغ</th>
                                        <th>وضعیت</th>
                                        <th>تاریخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data['recent_orders'] as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['order_number']; ?></td>
                                            <td><?php echo $order['customer_name']; ?></td>
                                            <td><?php echo number_format($order['final_amount']); ?> ریال</td>
                                            <td>
                                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                                    <?php echo $order['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo persian_date($order['order_date']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div style="padding: 40px; text-align: center; color: #64748b;">
                                هیچ سفارشی یافت نشد
                            </div>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($page == 'products'): ?>
                    <!-- مدیریت محصولات -->
                    <div class="data-table-container">
                        <div class="table-header">
                            <h3>لیست محصولات</h3>
                            <button class="add-btn" onclick="openProductModal()">
                                <i class="fas fa-plus"></i> افزودن محصول
                            </button>
                        </div>
                        
                        <?php if (!empty($data['products'])): ?>
                            <table id="productsTable">
                                <thead>
                                    <tr>
                                        <th>شناسه</th>
                                        <th>نام محصول</th>
                                        <th>SKU</th>
                                        <th>دسته‌بندی</th>
                                        <th>قیمت (ریال)</th>
                                        <th>موجودی</th>
                                        <th>وضعیت</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data['products'] as $product): ?>
                                        <tr id="product-<?php echo $product['product_id']; ?>">
                                            <td><?php echo $product['product_id']; ?></td>
                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                            <td><?php echo $product['category_name'] ?? 'بدون دسته'; ?></td>
                                            <td><?php echo number_format($product['price']); ?></td>
                                            <td>
                                                <span class="<?php echo $product['quantity'] < 10 ? 'status-badge status-pending' : ''; ?>">
                                                    <?php echo $product['quantity']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $product['is_published'] ? 'published' : 'pending'; ?>">
                                                    <?php echo $product['is_published'] ? 'منتشر شده' : 'پیش‌نویس'; ?>
                                                </span>
                                            </td>
                                            <td class="actions">
                                                <button class="btn-edit" onclick="editProduct(<?php echo $product['product_id']; ?>)">
                                                    <i class="fas fa-edit"></i> ویرایش
                                                </button>
                                                <button class="btn-delete" onclick="deleteProduct(<?php echo $product['product_id']; ?>)">
                                                    <i class="fas fa-trash"></i> حذف
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div style="padding: 40px; text-align: center; color: #64748b;">
                                هیچ محصولی یافت نشد
                            </div>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($page == 'categories'): ?>
                    <!-- مدیریت دسته‌بندی‌ها -->
                    <div class="data-table-container">
                        <div class="table-header">
                            <h3>لیست دسته‌بندی‌ها</h3>
                            <button class="add-btn" onclick="openCategoryModal()">
                                <i class="fas fa-plus"></i> افزودن دسته‌بندی
                            </button>
                        </div>
                        
                        <?php if (!empty($data['categories'])): ?>
                            <table id="categoriesTable">
                                <thead>
                                    <tr>
                                        <th>شناسه</th>
                                        <th>نام دسته</th>
                                        <th>اسلاگ</th>
                                        <th>گروه</th>
                                        <th>دسته والد</th>
                                        <th>وضعیت</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data['categories'] as $category): ?>
                                        <tr id="category-<?php echo $category['category_id']; ?>">
                                            <td><?php echo $category['category_id']; ?></td>
                                            <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                                            <td><?php echo htmlspecialchars($category['category_slug']); ?></td>
                                            <td><?php echo $category['group_name'] ?? 'بدون گروه'; ?></td>
                                            <td><?php 
                                                if ($category['parent_id']) {
                                                    $parent = array_filter($data['categories'], function($cat) use ($category) {
                                                        return $cat['category_id'] == $category['parent_id'];
                                                    });
                                                    echo !empty($parent) ? current($parent)['category_name'] : '?';
                                                } else {
                                                    echo 'اصلی';
                                                }
                                            ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $category['is_active'] ? 'published' : 'pending'; ?>">
                                                    <?php echo $category['is_active'] ? 'فعال' : 'غیرفعال'; ?>
                                                </span>
                                            </td>
                                            <td class="actions">
                                                <button class="btn-edit" onclick="editCategory(<?php echo $category['category_id']; ?>)">
                                                    <i class="fas fa-edit"></i> ویرایش
                                                </button>
                                                <button class="btn-delete" onclick="deleteCategory(<?php echo $category['category_id']; ?>)">
                                                    <i class="fas fa-trash"></i> حذف
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div style="padding: 40px; text-align: center; color: #64748b;">
                                هیچ دسته‌بندی یافت نشد
                            </div>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($page == 'groups'): ?>
                    <!-- مدیریت گروه‌ها -->
                    <div class="data-table-container">
                        <div class="table-header">
                            <h3>لیست گروه‌ها</h3>
                            <button class="add-btn" onclick="openGroupModal()">
                                <i class="fas fa-plus"></i> افزودن گروه
                            </button>
                        </div>
                        
                        <?php if (!empty($data['groups'])): ?>
                            <table id="groupsTable">
                                <thead>
                                    <tr>
                                        <th>شناسه</th>
                                        <th>نام گروه</th>
                                        <th>کد گروه</th>
                                        <th>توضیحات</th>
                                        <th>وضعیت</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data['groups'] as $group): ?>
                                        <tr id="group-<?php echo $group['group_id']; ?>">
                                            <td><?php echo $group['group_id']; ?></td>
                                            <td><?php echo htmlspecialchars($group['group_name']); ?></td>
                                            <td><?php echo htmlspecialchars($group['group_code']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($group['description'] ?? '', 0, 50)) . (strlen($group['description'] ?? '') > 50 ? '...' : ''); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $group['is_active'] ? 'published' : 'pending'; ?>">
                                                    <?php echo $group['is_active'] ? 'فعال' : 'غیرفعال'; ?>
                                                </span>
                                            </td>
                                            <td class="actions">
                                                <button class="btn-edit" onclick="editGroup(<?php echo $group['group_id']; ?>)">
                                                    <i class="fas fa-edit"></i> ویرایش
                                                </button>
                                                <button class="btn-delete" onclick="deleteGroup(<?php echo $group['group_id']; ?>)">
                                                    <i class="fas fa-trash"></i> حذف
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div style="padding: 40px; text-align: center; color: #64748b;">
                                هیچ گروهی یافت نشد
                            </div>
                        <?php endif; ?>
                    </div>
                    
                <?php else: ?>
                    <!-- صفحات دیگر... -->
                    <div style="padding: 40px; text-align: center; color: #64748b;">
                        صفحه در حال توسعه...
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- مودال محصولات -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="productModalTitle">افزودن محصول جدید</h3>
                <button class="modal-close" onclick="closeModal('productModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="productForm" onsubmit="saveProduct(event)" enctype="multipart/form-data">
                    <input type="hidden" id="product_id" name="product_id" value="">
                    <input type="hidden" name="action" id="productAction" value="add_product">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">نام محصول *</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="sku">SKU *</label>
                            <input type="text" id="sku" name="sku" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">قیمت (ریال) *</label>
                            <input type="number" id="price" name="price" class="form-control" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantity">موجودی *</label>
                            <input type="number" id="quantity" name="quantity" class="form-control" min="0" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="category_id">دسته‌بندی</label>
                            <select id="category_id" name="category_id" class="form-control">
                                <option value="">-- انتخاب کنید --</option>
                                <?php foreach ($data['categories'] ?? [] as $category): ?>
                                    <option value="<?php echo $category['category_id']; ?>">
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="compare_price">قیمت مقایسه‌ای</label>
                            <input type="number" id="compare_price" name="compare_price" class="form-control" min="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="weight">وزن (گرم)</label>
                            <input type="number" id="weight" name="weight" class="form-control" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="low_stock_threshold">حداقل موجودی هشدار</label>
                            <input type="number" id="low_stock_threshold" name="low_stock_threshold" class="form-control" min="1" value="5">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">توضیحات</label>
                        <textarea id="description" name="description" class="form-control" rows="4"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="featured_image">تصویر شاخص</label>
                        <input type="file" id="featured_image" name="featured_image" class="form-control" accept="image/*">
                        <small class="text-muted">حداکثر حجم: 5MB، فرمت‌های مجاز: JPG, PNG, GIF, WebP</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>
                                <input type="checkbox" id="is_published" name="is_published" value="1" checked> منتشر شود
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" id="is_featured" name="is_featured" value="1"> محصول ویژه
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" id="is_digital" name="is_digital" value="1"> محصول دیجیتال
                            </label>
                        </div>
                    </div>
                    
                    <div id="digitalFields" style="display: none;">
                        <div class="form-group">
                            <label for="download_url">لینک دانلود</label>
                            <input type="url" id="download_url" name="download_url" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> ذخیره
                        </button>
                        <button type="button" class="btn-secondary" onclick="closeModal('productModal')">
                            <i class="fas fa-times"></i> انصراف
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال دسته‌بندی‌ها -->
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="categoryModalTitle">افزودن دسته‌بندی جدید</h3>
                <button class="modal-close" onclick="closeModal('categoryModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="categoryForm" onsubmit="saveCategory(event)" enctype="multipart/form-data">
                    <input type="hidden" id="category_id" name="category_id" value="">
                    <input type="hidden" name="action" id="categoryAction" value="add_category">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="category_name">نام دسته *</label>
                            <input type="text" id="category_name" name="category_name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category_slug">اسلاگ *</label>
                            <input type="text" id="category_slug" name="category_slug" class="form-control" required>
                            <small class="text-muted">برای URL استفاده می‌شود. فقط حروف، اعداد و خط تیره</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="group_id">گروه *</label>
                            <select id="group_id" name="group_id" class="form-control" required>
                                <option value="">-- انتخاب کنید --</option>
                                <?php foreach ($data['groups'] ?? [] as $group): ?>
                                    <option value="<?php echo $group['group_id']; ?>">
                                        <?php echo htmlspecialchars($group['group_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="parent_id">دسته والد</label>
                            <select id="parent_id" name="parent_id" class="form-control">
                                <option value="">اصلی (بدون والد)</option>
                                <?php foreach ($data['categories'] ?? [] as $category): ?>
                                    <option value="<?php echo $category['category_id']; ?>">
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="icon">آیکون</label>
                            <input type="text" id="icon" name="icon" class="form-control" placeholder="fas fa-folder">
                            <small class="text-muted">نام کلاس آیکون Font Awesome</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="sort_order">ترتیب نمایش</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control" value="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">توضیحات</label>
                        <textarea id="description" name="description" class="form-control" rows="4"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="image_url">تصویر دسته‌بندی</label>
                        <input type="file" id="image_url" name="image_url" class="form-control" accept="image/*">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="seo_title">عنوان SEO</label>
                            <input type="text" id="seo_title" name="seo_title" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" id="is_active" name="is_active" value="1" checked> فعال
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="seo_description">توضیحات SEO</label>
                        <textarea id="seo_description" name="seo_description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> ذخیره
                        </button>
                        <button type="button" class="btn-secondary" onclick="closeModal('categoryModal')">
                            <i class="fas fa-times"></i> انصراف
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال گروه‌ها -->
    <div id="groupModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="groupModalTitle">افزودن گروه جدید</h3>
                <button class="modal-close" onclick="closeModal('groupModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="groupForm" onsubmit="saveGroup(event)">
                    <input type="hidden" id="group_id" name="group_id" value="">
                    <input type="hidden" name="action" id="groupAction" value="add_group">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="group_name">نام گروه *</label>
                            <input type="text" id="group_name" name="group_name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="group_code">کد گروه *</label>
                            <input type="text" id="group_code" name="group_code" class="form-control" required>
                            <small class="text-muted">کد یکتا برای شناسایی گروه</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="sort_order">ترتیب نمایش</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" id="is_active" name="is_active" value="1" checked> فعال
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">توضیحات</label>
                        <textarea id="description" name="description" class="form-control" rows="4"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> ذخیره
                        </button>
                        <button type="button" class="btn-secondary" onclick="closeModal('groupModal')">
                            <i class="fas fa-times"></i> انصراف
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        // فعال‌سازی DataTables
        $(document).ready(function() {
            if ($('#productsTable').length) {
                $('#productsTable').DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/fa.json'
                    },
                    pageLength: 25
                });
            }
            
            if ($('#categoriesTable').length) {
                $('#categoriesTable').DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/fa.json'
                    },
                    pageLength: 25
                });
            }
            
            if ($('#groupsTable').length) {
                $('#groupsTable').DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/fa.json'
                    },
                    pageLength: 25
                });
            }
        });
        
        // توابع عمومی
        function showAlert(message, type = 'success') {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} show`;
            alert.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <span>${message}</span>
                </div>
            `;
            
            const container = document.getElementById('alert-container');
            container.innerHTML = '';
            container.appendChild(alert);
            
            setTimeout(() => {
                alert.remove();
            }, 5000);
        }
        
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
            document.getElementById(modalId.replace('Modal', 'Form')).reset();
        }
        
        // توابع محصولات
        function openProductModal(productId = null) {
            const modal = document.getElementById('productModal');
            const title = document.getElementById('productModalTitle');
            const form = document.getElementById('productForm');
            const actionField = document.getElementById('productAction');
            
            if (productId) {
                title.textContent = 'ویرایش محصول';
                actionField.value = 'edit_product';
                
                // بارگذاری اطلاعات محصول
                fetch(`get_product.php?id=${productId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const product = data.product;
                            document.getElementById('product_id').value = product.product_id;
                            document.getElementById('name').value = product.name;
                            document.getElementById('sku').value = product.sku;
                            document.getElementById('price').value = product.price;
                            document.getElementById('quantity').value = product.quantity;
                            document.getElementById('category_id').value = product.category_id;
                            document.getElementById('compare_price').value = product.compare_price || '';
                            document.getElementById('weight').value = product.weight || '';
                            document.getElementById('low_stock_threshold').value = product.low_stock_threshold || 5;
                            document.getElementById('description').value = product.description || '';
                            document.getElementById('is_published').checked = product.is_published == 1;
                            document.getElementById('is_featured').checked = product.is_featured == 1;
                            document.getElementById('is_digital').checked = product.is_digital == 1;
                            document.getElementById('download_url').value = product.download_url || '';
                            
                            // نمایش/پنهان کردن فیلدهای دیجیتال
                            toggleDigitalFields(product.is_digital == 1);
                        } else {
                            showAlert('خطا در دریافت اطلاعات محصول', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('خطا در ارتباط با سرور', 'error');
                    });
            } else {
                title.textContent = 'افزودن محصول جدید';
                actionField.value = 'add_product';
                form.reset();
                document.getElementById('product_id').value = '';
                toggleDigitalFields(false);
            }
            
            modal.classList.add('show');
        }
        
        function editProduct(productId) {
            openProductModal(productId);
        }
        
        function saveProduct(e) {
            e.preventDefault();
            
            const form = document.getElementById('productForm');
            const formData = new FormData(form);
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeModal('productModal');
                    
                    if (data.redirect) {
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1500);
                    } else {
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('خطا در ارتباط با سرور', 'error');
            });
        }
        
        function deleteProduct(productId) {
            if (!confirm('آیا از حذف این محصول مطمئن هستید؟')) return;
            
            const formData = new FormData();
            formData.append('action', 'delete_product');
            formData.append('product_id', productId);
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    // حذف ردیف از جدول
                    const row = document.getElementById(`product-${productId}`);
                    if (row) {
                        row.remove();
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('خطا در ارتباط با سرور', 'error');
            });
        }
        
        function toggleDigitalFields(isDigital) {
            const digitalFields = document.getElementById('digitalFields');
            if (isDigital) {
                digitalFields.style.display = 'block';
            } else {
                digitalFields.style.display = 'none';
            }
        }
        
        // رویداد تغییر چک‌باکس محصول دیجیتال
        document.getElementById('is_digital').addEventListener('change', function() {
            toggleDigitalFields(this.checked);
        });
        
        // توابع دسته‌بندی‌ها
        function openCategoryModal(categoryId = null) {
            const modal = document.getElementById('categoryModal');
            const title = document.getElementById('categoryModalTitle');
            const actionField = document.getElementById('categoryAction');
            
            if (categoryId) {
                title.textContent = 'ویرایش دسته‌بندی';
                actionField.value = 'edit_category';
                
                // بارگذاری اطلاعات دسته‌بندی
                fetch(`get_category.php?id=${categoryId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const category = data.category;
                            document.getElementById('category_id').value = category.category_id;
                            document.getElementById('category_name').value = category.category_name;
                            document.getElementById('category_slug').value = category.category_slug;
                            document.getElementById('group_id').value = category.group_id;
                            document.getElementById('parent_id').value = category.parent_id || '';
                            document.getElementById('icon').value = category.icon || 'fas fa-folder';
                            document.getElementById('sort_order').value = category.sort_order || 0;
                            document.getElementById('description').value = category.description || '';
                            document.getElementById('seo_title').value = category.seo_title || '';
                            document.getElementById('seo_description').value = category.seo_description || '';
                            document.getElementById('is_active').checked = category.is_active == 1;
                        } else {
                            showAlert('خطا در دریافت اطلاعات دسته‌بندی', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('خطا در ارتباط با سرور', 'error');
                    });
            } else {
                title.textContent = 'افزودن دسته‌بندی جدید';
                actionField.value = 'add_category';
                document.getElementById('categoryForm').reset();
                document.getElementById('category_id').value = '';
            }
            
            modal.classList.add('show');
        }
        
        function editCategory(categoryId) {
            openCategoryModal(categoryId);
        }
        
        function saveCategory(e) {
            e.preventDefault();
            
            const form = document.getElementById('categoryForm');
            const formData = new FormData(form);
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeModal('categoryModal');
                    
                    if (data.redirect) {
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1500);
                    } else {
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('خطا در ارتباط با سرور', 'error');
            });
        }
        
        function deleteCategory(categoryId) {
            if (!confirm('آیا از حذف این دسته‌بندی مطمئن هستید؟')) return;
            
            const formData = new FormData();
            formData.append('action', 'delete_category');
            formData.append('category_id', categoryId);
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    // حذف ردیف از جدول
                    const row = document.getElementById(`category-${categoryId}`);
                    if (row) {
                        row.remove();
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('خطا در ارتباط با سرور', 'error');
            });
        }
        
        // توابع گروه‌ها
        function openGroupModal(groupId = null) {
            const modal = document.getElementById('groupModal');
            const title = document.getElementById('groupModalTitle');
            const actionField = document.getElementById('groupAction');
            
            if (groupId) {
                title.textContent = 'ویرایش گروه';
                actionField.value = 'edit_group';
                
                // بارگذاری اطلاعات گروه
                fetch(`get_group.php?id=${groupId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const group = data.group;
                            document.getElementById('group_id').value = group.group_id;
                            document.getElementById('group_name').value = group.group_name;
                            document.getElementById('group_code').value = group.group_code;
                            document.getElementById('sort_order').value = group.sort_order || 0;
                            document.getElementById('description').value = group.description || '';
                            document.getElementById('is_active').checked = group.is_active == 1;
                        } else {
                            showAlert('خطا در دریافت اطلاعات گروه', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('خطا در ارتباط با سرور', 'error');
                    });
            } else {
                title.textContent = 'افزودن گروه جدید';
                actionField.value = 'add_group';
                document.getElementById('groupForm').reset();
                document.getElementById('group_id').value = '';
            }
            
            modal.classList.add('show');
        }
        
        function editGroup(groupId) {
            openGroupModal(groupId);
        }
        
        function saveGroup(e) {
            e.preventDefault();
            
            const form = document.getElementById('groupForm');
            const formData = new FormData(form);
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeModal('groupModal');
                    
                    if (data.redirect) {
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1500);
                    } else {
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('خطا در ارتباط با سرور', 'error');
            });
        }
        
        function deleteGroup(groupId) {
            if (!confirm('آیا از حذف این گروه مطمئن هستید؟')) return;
            
            const formData = new FormData();
            formData.append('action', 'delete_group');
            formData.append('group_id', groupId);
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    // حذف ردیف از جدول
                    const row = document.getElementById(`group-${groupId}`);
                    if (row) {
                        row.remove();
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('خطا در ارتباط با سرور', 'error');
            });
        }
        
        // تولید خودکار اسلاگ از نام
        document.getElementById('category_name').addEventListener('input', function() {
            const slugInput = document.getElementById('category_slug');
            if (!slugInput.value) {
                const slug = this.value
                    .toLowerCase()
                    .replace(/[^\u0600-\u06FF\w\s]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/--+/g, '-')
                    .replace(/^-+/, '')
                    .replace(/-+$/, '');
                slugInput.value = slug;
            }
        });
    </script>
</body>
</html>