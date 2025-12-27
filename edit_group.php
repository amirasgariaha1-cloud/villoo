<?php
session_start();
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$page_title = 'ویرایش گروه محصول';

// بررسی وجود ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: dashboard.php?page=groups');
    exit;
}

$group_id = (int)$_GET['id'];

// دریافت اطلاعات گروه
try {
    $stmt = $pdo->prepare("SELECT * FROM product_groups WHERE group_id = ?");
    $stmt->execute([$group_id]);
    $group = $stmt->fetch();
    
    if (!$group) {
        $_SESSION['error'] = 'گروه مورد نظر یافت نشد';
        header('Location: dashboard.php?page=groups');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'خطا در دریافت اطلاعات';
    header('Location: dashboard.php?page=groups');
    exit;
}

// پردازش فرم ویرایش
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_name = trim($_POST['group_name'] ?? '');
    $group_code = trim($_POST['group_code'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sort_order = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $manager_user_id = isset($_POST['manager_user_id']) ? (int)$_POST['manager_user_id'] : null;
    $image_url = trim($_POST['image_url'] ?? '');
    
    $errors = [];
    
    // اعتبارسنجی
    if (empty($group_name)) {
        $errors[] = 'نام گروه الزامی است';
    } elseif (strlen($group_name) < 2) {
        $errors[] = 'نام گروه باید حداقل ۲ کاراکتر باشد';
    }
    
    if (empty($group_code)) {
        $errors[] = 'کد گروه الزامی است';
    } elseif (!preg_match('/^[a-z0-9\-]+$/', $group_code)) {
        $errors[] = 'کد گروه باید فقط شامل حروف کوچک انگلیسی، اعداد و خط تیره باشد';
    }
    
    if (empty($errors)) {
        try {
            // بررسی تکراری نبودن نام و کد (به جز خودش)
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM product_groups 
                                       WHERE (group_name = ? OR group_code = ?) AND group_id != ?");
            $check_stmt->execute([$group_name, $group_code, $group_id]);
            
            if ($check_stmt->fetchColumn() > 0) {
                $errors[] = 'این نام یا کد گروه قبلاً استفاده شده است';
            } else {
                // به‌روزرسانی اطلاعات
                $sql = "UPDATE product_groups 
                        SET group_name = :name, group_code = :code, description = :desc, 
                            manager_user_id = :manager, is_active = :active, image_url = :image,
                            sort_order = :sort, updated_at = NOW()
                        WHERE group_id = :id";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':name' => $group_name,
                    ':code' => $group_code,
                    ':desc' => $description ?: null,
                    ':manager' => $manager_user_id ?: null,
                    ':active' => $is_active,
                    ':image' => $image_url ?: null,
                    ':sort' => $sort_order,
                    ':id' => $group_id
                ]);
                
                $_SESSION['success'] = "گروه '{$group_name}' با موفقیت ویرایش شد";
                header('Location: dashboard.php?page=groups');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'خطا در ذخیره اطلاعات: ' . $e->getMessage();
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
    }
}

$form_data = $_SESSION['form_data'] ?? [
    'group_name' => $group['group_name'],
    'group_code' => $group['group_code'],
    'description' => $group['description'],
    'manager_user_id' => $group['manager_user_id'],
    'is_active' => $group['is_active'],
    'image_url' => $group['image_url'],
    'sort_order' => $group['sort_order']
];
unset($_SESSION['form_data']);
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
        .container { max-width: 800px; margin: 0 auto; }
        .header { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; 
                  padding: 30px; border-radius: 15px; margin-bottom: 30px; 
                  box-shadow: 0 10px 30px rgba(245, 158, 11, 0.2); }
        .header h1 { font-size: 2rem; margin-bottom: 10px; display: flex; align-items: center; gap: 15px; }
        .back-link { color: white; text-decoration: none; display: inline-flex; align-items: center; 
                    gap: 8px; margin-top: 15px; padding: 8px 15px; background: rgba(255,255,255,0.1);
                    border-radius: 8px; transition: all 0.3s; }
        .back-link:hover { background: rgba(255,255,255,0.2); }
        .form-container { background: white; border-radius: 12px; padding: 30px; 
                         box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 25px; }
        label { display: block; margin-bottom: 10px; font-weight: 600; color: #374151; }
        .required { color: #ef4444; }
        input, textarea, select { width: 100%; padding: 12px 15px; border: 1px solid #d1d5db; 
                                 border-radius: 8px; font-size: 1rem; transition: border 0.3s; }
        input:focus, textarea:focus, select:focus { outline: none; border-color: #f59e0b; 
                                                    box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.1); }
        textarea { min-height: 120px; resize: vertical; }
        .half-width { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .button-group { display: flex; gap: 15px; margin-top: 30px; padding-top: 25px; 
                       border-top: 1px solid #e5e7eb; }
        .btn { padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer; 
              font-weight: 600; display: inline-flex; align-items: center; gap: 10px;
              text-decoration: none; transition: all 0.3s; font-size: 1rem; }
        .btn-primary { background: #f59e0b; color: white; }
        .btn-primary:hover { background: #d97706; transform: translateY(-2px); }
        .btn-secondary { background: #f3f4f6; color: #4b5563; }
        .btn-secondary:hover { background: #e5e7eb; transform: translateY(-2px); }
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 25px; 
                display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .counter { font-size: 0.85rem; color: #6b7280; text-align: left; margin-top: 5px; }
        .group-info { background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; 
                     padding: 20px; margin-bottom: 25px; }
        .image-preview { max-width: 200px; border-radius: 8px; margin-top: 10px; 
                        border: 2px dashed #d1d5db; padding: 10px; }
        .image-preview img { max-width: 100%; border-radius: 6px; }
        @media (max-width: 768px) { 
            .container { padding: 10px; } 
            .header { padding: 20px; } 
            .half-width { grid-template-columns: 1fr; }
            .button-group { flex-direction: column; } 
            .btn { width: 100%; justify-content: center; } 
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-edit"></i> ویرایش گروه محصول</h1>
            <p>ویرایش اطلاعات گروه <?php echo htmlspecialchars($group['group_name']); ?></p>
            <a href="dashboard.php?page=groups" class="back-link">
                <i class="fas fa-arrow-right"></i> بازگشت به لیست گروه‌ها
            </a>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['errors'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <ul style="margin: 0; padding-right: 20px;">
                    <?php foreach ($_SESSION['errors'] as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php unset($_SESSION['errors']); ?>
            </div>
        <?php endif; ?>
        
        <!-- اطلاعات گروه -->
        <div class="group-info">
            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                <?php if ($group['image_url']): ?>
                <img src="<?php echo htmlspecialchars($group['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($group['group_name']); ?>"
                     style="width: 60px; height: 60px; border-radius: 10px; object-fit: cover;">
                <?php else: ?>
                <div style="width: 60px; height: 60px; background: #fef3c7; border-radius: 10px; 
                            display: flex; align-items: center; justify-content: center; 
                            color: #d97706; font-size: 1.5rem;">
                    <i class="fas fa-layer-group"></i>
                </div>
                <?php endif; ?>
                <div>
                    <h3 style="color: #0369a1;"><?php echo htmlspecialchars($group['group_name']); ?></h3>
                    <div style="color: #6b7280; font-size: 0.9rem;">
                        <div>کد: <code><?php echo htmlspecialchars($group['group_code']); ?></code></div>
                        <div>ایجاد شده در: <?php echo date('Y/m/d H:i', strtotime($group['created_at'])); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="form-container">
            <form method="POST" id="editGroupForm">
                <!-- اطلاعات اصلی -->
                <div class="half-width">
                    <div class="form-group">
                        <label for="group_name">
                            <i class="fas fa-tag"></i> نام گروه
                            <span class="required">*</span>
                        </label>
                        <input type="text" id="group_name" name="group_name" 
                               value="<?php echo htmlspecialchars($form_data['group_name']); ?>" 
                               required placeholder="نام گروه" maxlength="100">
                        <div class="counter">حداکثر ۱۰۰ کاراکتر</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="group_code">
                            <i class="fas fa-code"></i> کد گروه
                            <span class="required">*</span>
                        </label>
                        <input type="text" id="group_code" name="group_code" 
                               value="<?php echo htmlspecialchars($form_data['group_code']); ?>" 
                               required placeholder="کد گروه" 
                               pattern="[a-z0-9\-]+" title="فقط حروف کوچک انگلیسی، اعداد و خط تیره">
                    </div>
                </div>
                
                <!-- توضیحات -->
                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> توضیحات
                    </label>
                    <textarea id="description" name="description" 
                              placeholder="توضیحات درباره این گروه..."><?php echo htmlspecialchars($form_data['description']); ?></textarea>
                    <div class="counter"><span id="desc_counter"><?php echo strlen($form_data['description']); ?></span>/500 کاراکتر</div>
                </div>
                
                <!-- اطلاعات تکمیلی -->
                <div class="half-width">
                    <div class="form-group">
                        <label for="sort_order">
                            <i class="fas fa-sort-numeric-down"></i> ترتیب نمایش
                        </label>
                        <input type="number" id="sort_order" name="sort_order" 
                               value="<?php echo $form_data['sort_order']; ?>" 
                               min="0" max="999" step="1">
                        <div class="counter">اعداد کوچکتر اول نمایش داده می‌شوند</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="manager_user_id">
                            <i class="fas fa-user-tie"></i> مدیر گروه (اختیاری)
                        </label>
                        <select id="manager_user_id" name="manager_user_id">
                            <option value="">بدون مدیر</option>
                            <?php
                            try {
                                $managers = $pdo->query("SELECT user_id, username FROM users WHERE role = 'admin' OR role = 'manager'")->fetchAll();
                                foreach ($managers as $manager) {
                                    $selected = ($form_data['manager_user_id'] ?? '') == $manager['user_id'] ? 'selected' : '';
                                    echo '<option value="' . $manager['user_id'] . '" ' . $selected . '>' 
                                         . htmlspecialchars($manager['username']) . '</option>';
                                }
                            } catch (Exception $e) {
                                // نادیده بگیر
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <!-- آدرس تصویر -->
                <div class="form-group">
                    <label for="image_url">
                        <i class="fas fa-image"></i> آدرس تصویر (اختیاری)
                    </label>
                    <input type="url" id="image_url" name="image_url" 
                           value="<?php echo htmlspecialchars($form_data['image_url']); ?>" 
                           placeholder="https://example.com/image.jpg">
                    <div class="counter">آدرس کامل تصویر گروه</div>
                    <?php if ($form_data['image_url']): ?>
                    <div class="image-preview">
                        <img src="<?php echo htmlspecialchars($form_data['image_url']); ?>" 
                             alt="تصویر فعلی" id="previewImage">
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- وضعیت -->
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" id="is_active" name="is_active" value="1" 
                               <?php echo ($form_data['is_active'] == 1) ? 'checked' : ''; ?>>
                        <span>گروه فعال باشد</span>
                    </label>
                </div>
                
                <!-- دکمه‌ها -->
                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> ذخیره تغییرات
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> بازنشانی
                    </button>
                    <a href="dashboard.php?page=groups" class="btn btn-secondary">
                        <i class="fas fa-times"></i> انصراف
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // شمارنده توضیحات
        const description = document.getElementById('description');
        const descCounter = document.getElementById('desc_counter');
        if (description && descCounter) {
            description.addEventListener('input', function() {
                descCounter.textContent = this.value.length;
            });
        }
        
        // پیش‌نمایش تصویر
        const imageUrl = document.getElementById('image_url');
        if (imageUrl) {
            imageUrl.addEventListener('input', function() {
                const previewImage = document.getElementById('previewImage');
                if (previewImage && this.value) {
                    previewImage.src = this.value;
                }
            });
        }
        
        // اعتبارسنجی فرم
        const form = document.getElementById('editGroupForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const groupName = document.getElementById('group_name').value.trim();
                const groupCode = document.getElementById('group_code').value.trim();
                
                if (!groupName) {
                    e.preventDefault();
                    alert('لطفاً نام گروه را وارد کنید');
                    document.getElementById('group_name').focus();
                    return false;
                }
                
                if (!groupCode) {
                    e.preventDefault();
                    alert('لطفاً کد گروه را وارد کنید');
                    document.getElementById('group_code').focus();
                    return false;
                }
                
                if (!/^[a-z0-9\-]+$/.test(groupCode)) {
                    e.preventDefault();
                    alert('کد گروه فقط می‌تواند شامل حروف کوچک انگلیسی، اعداد و خط تیره باشد');
                    document.getElementById('group_code').focus();
                    return false;
                }
                
                return true;
            });
        }
    </script>
</body>
</html>