<?php
// groups.php - مدیریت گروه‌های محصول
session_start();
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$page_title = 'مدیریت گروه‌های محصول';

// دریافت گروه‌ها از دیتابیس
try {
    $sql = "SELECT pg.*, 
                   (SELECT COUNT(*) FROM categories c WHERE c.group_id = pg.group_id) as category_count,
                   (SELECT COUNT(*) FROM products p WHERE p.category_id IN 
                    (SELECT category_id FROM categories WHERE group_id = pg.group_id)) as product_count
            FROM product_groups pg 
            ORDER BY pg.sort_order ASC, pg.group_name ASC";
    $stmt = $pdo->query($sql);
    $groups = $stmt->fetchAll();
} catch (PDOException $e) {
    $groups = [];
}

// حذف گروه
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $group_id = (int)$_GET['delete'];
    
    // بررسی وجود دسته‌بندی در گروه
    $check_categories = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE group_id = ?");
    $check_categories->execute([$group_id]);
    $has_categories = $check_categories->fetchColumn() > 0;
    
    if ($has_categories) {
        $_SESSION['error'] = 'این گروه دارای دسته‌بندی است. ابتدا دسته‌بندی‌های آن را حذف کنید.';
    } else {
        try {
            $delete_stmt = $pdo->prepare("DELETE FROM product_groups WHERE group_id = ?");
            $delete_stmt->execute([$group_id]);
            $_SESSION['success'] = 'گروه با موفقیت حذف شد';
        } catch (PDOException $e) {
            $_SESSION['error'] = 'خطا در حذف گروه: ' . $e->getMessage();
        }
    }
    header('Location: dashboard.php?page=groups');
    exit;
}

// تغییر وضعیت فعال/غیرفعال
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $group_id = (int)$_GET['toggle'];
    try {
        $toggle_stmt = $pdo->prepare("UPDATE product_groups SET is_active = NOT is_active WHERE group_id = ?");
        $toggle_stmt->execute([$group_id]);
        $_SESSION['success'] = 'وضعیت گروه تغییر کرد';
    } catch (PDOException $e) {
        $_SESSION['error'] = 'خطا در تغییر وضعیت';
    }
    header('Location: dashboard.php?page=groups');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - ویلو</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Vazirmatn', sans-serif; }
        body { background: #f8fafc; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        .header {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white; padding: 30px; border-radius: 15px;
            margin-bottom: 30px; box-shadow: 0 10px 30px rgba(139, 92, 246, 0.2);
        }
        
        .header h1 { 
            font-size: 2rem; margin-bottom: 10px; 
            display: flex; align-items: center; gap: 15px; 
        }
        
        .back-link { 
            color: white; text-decoration: none; 
            display: inline-flex; align-items: center; gap: 8px;
            margin-top: 15px; padding: 8px 15px; 
            background: rgba(255,255,255,0.1);
            border-radius: 8px; transition: all 0.3s; 
        }
        
        .back-link:hover { background: rgba(255,255,255,0.2); }
        
        .stats { 
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; margin-bottom: 30px; 
        }
        
        .stat-card { 
            background: white; padding: 20px; border-radius: 10px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.05); text-align: center; 
        }
        
        .stat-value { font-size: 2rem; font-weight: bold; color: #8b5cf6; margin-bottom: 5px; }
        .stat-label { color: #6b7280; font-size: 0.9rem; }
        
        .table-container { 
            background: white; border-radius: 12px; overflow: hidden; 
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); 
        }
        
        table { width: 100%; border-collapse: collapse; }
        th { background: #f5f3ff; color: #5b21b6; padding: 15px; text-align: right; font-weight: 600; }
        td { padding: 12px 15px; border-bottom: 1px solid #f3f4f6; }
        tr:hover td { background: #fafafa; }
        
        .group-info { display: flex; align-items: center; gap: 15px; }
        
        .group-name { font-weight: 500; }
        .group-code { 
            font-size: 0.85rem; color: #6b7280; 
            background: #f3f4f6; padding: 2px 8px; 
            border-radius: 4px; display: inline-block; margin-top: 3px; 
        }
        
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 500; }
        .badge-active { background: #d1fae5; color: #065f46; }
        .badge-inactive { background: #fee2e2; color: #991b1b; }
        
        .btn { 
            padding: 6px 12px; border: none; border-radius: 6px; 
            cursor: pointer; font-size: 0.85rem; text-decoration: none; 
            display: inline-flex; align-items: center; gap: 5px; transition: all 0.3s; 
        }
        
        .btn-sm { padding: 4px 8px; font-size: 0.8rem; }
        .btn-edit { background: #dbeafe; color: #1e40af; }
        .btn-edit:hover { background: #bfdbfe; }
        
        .btn-delete { background: #fee2e2; color: #dc2626; }
        .btn-delete:hover { background: #fecaca; }
        
        .btn-toggle { background: #fef3c7; color: #d97706; }
        .btn-toggle:hover { background: #fde68a; }
        
        .btn-add { 
            background: #8b5cf6; color: white; padding: 10px 20px; 
            border-radius: 8px; text-decoration: none; 
            display: inline-flex; align-items: center; gap: 8px; 
            transition: all 0.3s; margin-bottom: 20px; 
        }
        
        .btn-add:hover { background: #7c3aed; transform: translateY(-2px); }
        
        .alert { 
            padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; 
            display: flex; align-items: center; gap: 12px; 
        }
        
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        
        .empty-state { text-align: center; padding: 50px; color: #6b7280; }
        .actions { display: flex; gap: 5px; }
        
        @media (max-width: 768px) { 
            .container { padding: 10px; } 
            .header { padding: 20px; } 
            .stats { grid-template-columns: 1fr; } 
            table { display: block; overflow-x: auto; } 
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-layer-group"></i> مدیریت گروه‌های محصول</h1>
            <p>سازماندهی محصولات با ایجاد گروه‌های مختلف</p>
           <a href="dashboard.php" class="back-link">
    <i class="fas fa-arrow-right"></i> بازگشت به داشبورد
</a>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <!-- آمار کلی -->
        <?php
        $total_groups = count($groups);
        $active_groups = array_filter($groups, fn($g) => $g['is_active']);
        $total_products = array_sum(array_column($groups, 'product_count'));
        $total_categories = array_sum(array_column($groups, 'category_count'));
        ?>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($total_groups); ?></div>
                <div class="stat-label">کل گروه‌ها</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format(count($active_groups)); ?></div>
                <div class="stat-label">گروه‌های فعال</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($total_categories); ?></div>
                <div class="stat-label">دسته‌بندی‌ها</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($total_products); ?></div>
                <div class="stat-label">محصولات</div>
            </div>
        </div>
        
        <!-- دکمه‌های اکشن -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <a href="dashboard.php?page=add_group" class="btn-add">
                <i class="fas fa-plus"></i> ایجاد گروه جدید
            </a>
            
            <div style="display: flex; gap: 10px;">
                <a href="dashboard.php?page=categories" class="btn" style="background: #10b981; color: white;">
                    <i class="fas fa-folder"></i> دسته‌بندی‌ها
                </a>
                <a href="dashboard.php?page=products" class="btn" style="background: #3b82f6; color: white;">
                    <i class="fas fa-box"></i> محصولات
                </a>
            </div>
        </div>
        
        <!-- جدول گروه‌ها -->
        <div class="table-container">
            <?php if (empty($groups)): ?>
                <div class="empty-state">
                    <i class="fas fa-layer-group" style="font-size: 3rem; margin-bottom: 15px; color: #d1d5db;"></i>
                    <h3 style="color: #6b7280; margin-bottom: 10px;">هنوز گروهی ایجاد نشده است</h3>
                    <p style="color: #9ca3af; margin-bottom: 20px;">برای شروع، اولین گروه خود را ایجاد کنید</p>
                    <a href="dashboard.php?page=add_group" class="btn-add">
                        <i class="fas fa-plus"></i> ایجاد اولین گروه
                    </a>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th width="50">ترتیب</th>
                            <th>گروه</th>
                            <th>کد</th>
                            <th>آمار</th>
                            <th>وضعیت</th>
                            <th>تاریخ ایجاد</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($groups as $group): ?>
                        <tr>
                            <td style="text-align: center; font-weight: bold; color: #8b5cf6;">
                                <?php echo $group['sort_order']; ?>
                            </td>
                            <td>
                                <div class="group-info">
                                    <?php if ($group['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($group['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($group['group_name']); ?>"
                                         style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 2px solid #e5e7eb;">
                                    <?php else: ?>
                                    <div style="width: 50px; height: 50px; background: #f5f3ff; border-radius: 8px; 
                                                display: flex; align-items: center; justify-content: center; 
                                                color: #8b5cf6; font-size: 1.2rem;">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="group-name"><?php echo htmlspecialchars($group['group_name']); ?></div>
                                        <div style="font-size: 0.85rem; color: #6b7280; margin-top: 3px;">
                                            <?php echo htmlspecialchars($group['description'] ?? 'بدون توضیح'); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="group-code"><?php echo htmlspecialchars($group['group_code']); ?></span>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 5px;">
                                    <div style="font-size: 0.85rem;">
                                        <span style="color: #6b7280;">دسته‌بندی:</span>
                                        <span style="font-weight: 500;"><?php echo $group['category_count']; ?></span>
                                    </div>
                                    <div style="font-size: 0.85rem;">
                                        <span style="color: #6b7280;">محصول:</span>
                                        <span style="font-weight: 500;"><?php echo $group['product_count']; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo $group['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                    <?php echo $group['is_active'] ? 'فعال' : 'غیرفعال'; ?>
                                </span>
                            </td>
                            <td>
                                <div style="font-size: 0.9rem;">
                                    <?php echo date('Y/m/d', strtotime($group['created_at'])); ?>
                                </div>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="dashboard.php?page=edit_group&id=<?php echo $group['group_id']; ?>" 
                                       class="btn btn-edit btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="dashboard.php?page=groups&toggle=<?php echo $group['group_id']; ?>" 
                                       class="btn btn-toggle btn-sm" 
                                       onclick="return confirm('آیا از تغییر وضعیت گروه اطمینان دارید؟')">
                                        <i class="fas fa-exchange-alt"></i>
                                    </a>
                                    <a href="dashboard.php?page=groups&delete=<?php echo $group['group_id']; ?>" 
                                       class="btn btn-delete btn-sm"
                                       onclick="return confirm('آیا از حذف این گروه اطمینان دارید؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>