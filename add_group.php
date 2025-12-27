<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$page_title = 'ایجاد گروه محصول جدید';

// پردازش فرم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_name = trim($_POST['group_name'] ?? '');
    $group_code = trim($_POST['group_code'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sort_order = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 1;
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
            // بررسی تکراری نبودن نام و کد
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM product_groups WHERE group_name = ? OR group_code = ?");
            $check_stmt->execute([$group_name, $group_code]);
            
            if ($check_stmt->fetchColumn() > 0) {
                $errors[] = 'این نام یا کد گروه قبلاً استفاده شده است';
            } else {
                // ذخیره در دیتابیس
                $sql = "INSERT INTO product_groups 
                        (group_name, group_code, description, manager_user_id, is_active, 
                         image_url, sort_order, created_at) 
                        VALUES (:name, :code, :desc, :manager, :active, :image, :sort, NOW())";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':name' => $group_name,
                    ':code' => $group_code,
                    ':desc' => $description ?: null,
                    ':manager' => $manager_user_id ?: null,
                    ':active' => $is_active,
                    ':image' => $image_url ?: null,
                    ':sort' => $sort_order
                ]);
                
                $new_group_id = $pdo->lastInsertId();
                
                $_SESSION['success'] = "گروه '{$group_name}' با موفقیت ایجاد شد (شناسه: {$new_group_id})";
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

$form_data = $_SESSION['form_data'] ?? [];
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
        .header { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; 
                  padding: 30px; border-radius: 15px; margin-bottom: 30px; 
                  box-shadow: 0 10px 30px rgba(139, 92, 246, 0.2); }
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
        input:focus, textarea:focus, select:focus { outline: none; border-color: #8b5cf6; 
                                                    box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1); }
        textarea { min-height: 120px; resize: vertical; }
        .code-help { background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 8px; 
                    padding: 10px; margin-top: 10px; font-size: 0.9rem; color: #6b7280; }
        .code-help code { background: #ede9fe; padding: 2px 6px; border-radius: 4px; 
                         font-family: monospace; }
        .half-width { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .button-group { display: flex; gap: 15px; margin-top: 30px; padding-top: 25px; 
                       border-top: 1px solid #e5e7eb; }
        .btn { padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer; 
              font-weight: 600; display: inline-flex; align-items: center; gap: 10px;
              text-decoration: none; transition: all 0.3s; font-size: 1rem; }
        .btn-primary { background: #8b5cf6; color: white; }
        .btn-primary:hover { background: #7c3aed; transform: translateY(-2px); }
        .btn-secondary { background: #f3f4f6; color: #4b5563; }
        .btn-secondary:hover { background: #e5e7eb; transform: translateY(-2px); }
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 25px; 
                display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .counter { font-size: 0.85rem; color: #6b7280; text-align: left; margin-top: 5px; }
        .image-preview { max-width: 200px; border-radius: 8px; margin-top: 10px; 
                        border: 2px dashed #d1d5db; padding: 10px; display: none; }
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
            <h1><i class="fas fa-layer-group"></i> ایجاد گروه محصول جدید</h1>
            <p>گروه‌ها به شما کمک می‌کنند محصولات را بهتر سازماندهی کنید</p>
           <a href="groups.php" class="back-link">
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
      
        <div class="form-container">
            <form method="POST" id="addGroupForm">
                <!-- اطلاعات اصلی -->
                <div class="half-width">
                    <div class="form-group">
                        <label for="group_name">
                            <i class="fas fa-tag"></i> نام گروه
                            <span class="required">*</span>
                        </label>
                        <input type="text" id="group_name" name="group_name" 
                               value="<?php echo htmlspecialchars($form_data['group_name'] ?? ''); ?>" 
                               required placeholder="مثال: تجهیزات پزشکی" maxlength="100">
                        <div class="counter">حداکثر ۱۰۰ کاراکتر</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="group_code">
                            <i class="fas fa-code"></i> کد گروه
                            <span class="required">*</span>
                        </label>
                        <input type="text" id="group_code" name="group_code" 
                               value="<?php echo htmlspecialchars($form_data['group_code'] ?? ''); ?>" 
                               required placeholder="مثال: medical-equipment" 
                               pattern="[a-z0-9\-]+" title="فقط حروف کوچک انگلیسی، اعداد و خط تیره">
                        <div class="code-help">
                            <i class="fas fa-info-circle"></i> کد گروه در URL استفاده می‌شود. 
                            فقط از <code>حروف کوچک</code>، <code>اعداد</code> و <code>خط تیره (-)</code> استفاده کنید.
                        </div>
                    </div>
                </div>
                
                <!-- توضیحات -->
                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> توضیحات
                    </label>
                    <textarea id="description" name="description" 
                              placeholder="توضیحات درباره این گروه..."><?php echo htmlspecialchars($form_data['description'] ?? ''); ?></textarea>
                    <div class="counter"><span id="desc_counter">0</span>/500 کاراکتر</div>
                </div>
                
                <!-- اطلاعات تکمیلی -->
                <div class="half-width">
                    <div class="form-group">
                        <label for="sort_order">
                            <i class="fas fa-sort-numeric-down"></i> ترتیب نمایش
                        </label>
                        <input type="number" id="sort_order" name="sort_order" 
                               value="<?php echo $form_data['sort_order'] ?? 0; ?>" 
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
                            // دریافت لیست مدیران از دیتابیس
                            try {
                                $managers = $pdo->query("SELECT user_id, username FROM users WHERE role = 'admin' OR role = 'manager'")->fetchAll();
                                foreach ($managers as $manager) {
                                    $selected = ($form_data['manager_user_id'] ?? '') == $manager['user_id'] ? 'selected' : '';
                                    echo '<option value="' . $manager['user_id'] . '" ' . $selected . '>' 
                                         . htmlspecialchars($manager['username']) . '</option>';
                                }
                            } catch (Exception $e) {
                                // اگر جدول users وجود ندارد، نادیده بگیر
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
                           value="<?php echo htmlspecialchars($form_data['image_url'] ?? ''); ?>" 
                           placeholder="https://example.com/image.jpg">
                    <div class="counter">آدرس کامل تصویر گروه</div>
                    <div class="image-preview" id="imagePreview">
                        <img id="previewImage" src="" alt="پیش‌نمایش">
                    </div>
                </div>
                
                <!-- وضعیت -->
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" id="is_active" name="is_active" value="1" 
                               <?php echo isset($form_data['is_active']) ? 'checked' : 'checked'; ?>>
                        <span>گروه فعال باشد</span>
                    </label>
                </div>
                
                <!-- دکمه‌ها -->
                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> ایجاد گروه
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
        
        <div style="margin-top: 30px; padding: 20px; background: #f0f9ff; border-radius: 10px; border: 1px solid #bae6fd;">
            <div style="display: flex; align-items: flex-start; gap: 15px;">
                <div style="color: #0369a1; font-size: 1.2rem;">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <div>
                    <h4 style="color: #0369a1; margin-bottom: 10px;">نکات مهم</h4>
                    <ul style="color: #0369a1; padding-right: 20px; margin: 0;">
                        <li>کد گروه باید یکتا باشد و در URL استفاده می‌شود</li>
                        <li>برای کد گروه فقط از حروف کوچک انگلیسی، اعداد و خط تیره استفاده کنید</li>
                        <li>ترتیب نمایش برای مرتب کردن گروه‌ها در لیست استفاده می‌شود</li>
                        <li>گروه غیرفعال در سایت نمایش داده نمی‌شود</li>
                    </ul>
                </div>
            </div>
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
            descCounter.textContent = description.value.length;
        }
        
        // پیش‌نمایش تصویر
        const imageUrl = document.getElementById('image_url');
        const imagePreview = document.getElementById('imagePreview');
        const previewImage = document.getElementById('previewImage');
        
        if (imageUrl && imagePreview && previewImage) {
            imageUrl.addEventListener('input', function() {
                if (this.value) {
                    previewImage.src = this.value;
                    imagePreview.style.display = 'block';
                } else {
                    imagePreview.style.display = 'none';
                }
            });
            
            // اگر مقدار اولیه وجود دارد
            if (imageUrl.value) {
                previewImage.src = imageUrl.value;
                imagePreview.style.display = 'block';
            }
        }
        
        // تولید خودکار کد گروه از نام
        const groupName = document.getElementById('group_name');
        const groupCode = document.getElementById('group_code');
        
        if (groupName && groupCode) {
            groupName.addEventListener('blur', function() {
                // فقط اگر کد گروه خالی است، خودکار پر شود
                if (!groupCode.value) {
                    let code = this.value
                        .toLowerCase()
                        .replace(/[^a-z0-9آ-ی\s]/g, '') // حذف کاراکترهای غیرمجاز
                        .replace(/[آ-ی]/g, function(char) {
                            // تبدیل فارسی به انگلیسی (ساده)
                            const persianMap = {
                                'ا': 'a', 'ب': 'b', 'پ': 'p', 'ت': 't', 'ث': 's',
                                'ج': 'j', 'چ': 'ch', 'ح': 'h', 'خ': 'kh', 'د': 'd',
                                'ذ': 'z', 'ر': 'r', 'ز': 'z', 'ژ': 'zh', 'س': 's',
                                'ش': 'sh', 'ص': 's', 'ض': 'z', 'ط': 't', 'ظ': 'z',
                                'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'gh', 'ک': 'k',
                                'گ': 'g', 'ل': 'l', 'م': 'm', 'ن': 'n', 'و': 'v',
                                'ه': 'h', 'ی': 'y', ' ': '-'
                            };
                            return persianMap[char] || '';
                        })
                        .replace(/\s+/g, '-') // فاصله‌ها به خط تیره
                        .replace(/-+/g, '-') // حذف خط تیره‌های تکراری
                        .replace(/^-+|-+$/g, ''); // حذف خط تیره از ابتدا و انتها
                    
                    groupCode.value = code;
                }
            });
        }
        
        // اعتبارسنجی فرم
        const form = document.getElementById('addGroupForm');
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
                <a href="groups.php" class="back-link">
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