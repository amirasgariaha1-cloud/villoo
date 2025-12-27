<?php
// list_groups.php
try {
    // دریافت گروه‌ها با تعداد دسته‌بندی‌ها
    $sql = "SELECT g.*, 
            (SELECT COUNT(*) FROM categories c WHERE c.group_id = g.group_id) as category_count
            FROM product_groups g 
            ORDER BY g.group_name";
    
    $stmt = $pdo->query($sql);
    $groups = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = 'خطا در دریافت اطلاعات: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت گروه‌های محصول</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Vazirmatn', sans-serif; }
        body { background: #f8fafc; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .header { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; padding: 25px; border-radius: 15px; margin-bottom: 25px; }
        .header-content { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
        .header h1 { font-size: 1.8rem; display: flex; align-items: center; gap: 15px; }
        .btn-add { background: #10b981; color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 10px; }
        .groups-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .group-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border: 2px solid transparent; transition: all 0.3s; }
        .group-card:hover { border-color: #8b5cf6; transform: translateY(-5px); }
        .group-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
        .group-name { font-size: 1.3rem; color: #1f2937; font-weight: 600; }
        .category-count { background: #f0f9ff; color: #0369a1; padding: 4px 12px; border-radius: 15px; font-size: 0.9rem; }
        .group-desc { color: #6b7280; line-height: 1.6; margin-bottom: 20px; min-height: 60px; }
        .group-actions { display: flex; gap: 10px; }
        .btn { padding: 8px 15px; border: none; border-radius: 8px; cursor: pointer; font-size: 0.9rem; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { background: #8b5cf6; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 12px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <h1><i class="fas fa-layer-group"></i> مدیریت گروه‌های محصول</h1>
                <a href="manage_groups.php?action=add" class="btn-add">
                    <i class="fas fa-plus"></i> افزودن گروه جدید
                </a>
            </div>
            <p style="margin-top: 15px; opacity: 0.9;">سازماندهی محصولات در گروه‌های مختلف</p>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($groups)): ?>
            <div class="empty-state">
                <div style="font-size: 4rem; color: #d1d5db; margin-bottom: 20px;">
                    <i class="fas fa-layer-group"></i>
                </div>
                <h3 style="color: #6b7280; margin-bottom: 15px;">هیچ گروهی یافت نشد</h3>
                <p style="color: #9ca3af; margin-bottom: 25px;">برای شروع، اولین گروه محصول را ایجاد کنید</p>
                <a href="manage_groups.php?action=add" class="btn" style="background: #10b981; color: white; padding: 12px 25px;">
                    <i class="fas fa-plus"></i> ایجاد اولین گروه
                </a>
            </div>
        <?php else: ?>
            <div class="groups-grid">
                <?php foreach ($groups as $group): ?>
                <div class="group-card">
                    <div class="group-header">
                        <div class="group-name"><?php echo htmlspecialchars($group['group_name']); ?></div>
                        <div class="category-count"><?php echo $group['category_count']; ?> دسته‌بندی</div>
                    </div>
                    
                    <div class="group-desc">
                        <?php echo !empty($group['description']) ? htmlspecialchars($group['description']) : '<span style="color: #9ca3af; font-style: italic;">بدون توضیحات</span>'; ?>
                    </div>
                    
                    <div style="color: #9ca3af; font-size: 0.85rem; margin-bottom: 15px;">
                        <i class="fas fa-calendar"></i>
                        ایجاد: <?php echo date('Y/m/d', strtotime($group['created_at'])); ?>
                    </div>
                    
                    <div class="group-actions">
                        <a href="manage_groups.php?action=edit&id=<?php echo $group['group_id']; ?>" 
                           class="btn btn-primary">
                            <i class="fas fa-edit"></i> ویرایش
                        </a>
                        <a href="manage_groups.php?action=delete&id=<?php echo $group['group_id']; ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('آیا از حذف این گروه اطمینان دارید؟')">
                            <i class="fas fa-trash"></i> حذف
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding: 20px; background: #fef3c7; border-radius: 10px; border: 1px solid #fcd34d;">
            <h4 style="color: #92400e; margin-bottom: 10px;"><i class="fas fa-lightbulb"></i> راهنمای استفاده</h4>
            <ul style="color: #92400e; padding-right: 20px; line-height: 1.6;">
                <li>گروه‌ها برای دسته‌بندی کلی محصولات استفاده می‌شوند</li>
                <li>هر گروه می‌تواند شامل چندین دسته‌بندی باشد</li>
                <li>ابتدا گروه‌ها را ایجاد کنید، سپس دسته‌بندی‌ها را به آنها اختصاص دهید</li>
                <li>برای حذف یک گروه، باید ابتدا دسته‌بندی‌های آن را حذف یا منتقل کنید</li>
            </ul>
        </div>
    </div>
</body>
</html>