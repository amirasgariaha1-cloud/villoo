<?php
// add_category.php - نسخه اصلاح شده

// خط 3: session_start() را حذف یا کامنت کنید
// session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

// بررسی دسترسی مدیر
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo '<script>window.location.href = "admin_login.php";</script>';
    exit;
}

// تابع برای ایجاد slug از نام
function create_slug($text) {
    // تبدیل فارسی به انگلیسی (برای حروف مشابه)
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', 'آ', 'ا', 'ب', 'پ', 'ت', 'ث', 'ج', 'چ', 'ح', 'خ', 'د', 'ذ', 'ر', 'ز', 'ژ', 'س', 'ش', 'ص', 'ض', 'ط', 'ظ', 'ع', 'غ', 'ف', 'ق', 'ک', 'گ', 'ل', 'م', 'ن', 'و', 'ه', 'ی', ' '];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', 'a', 'a', 'b', 'p', 't', 's', 'j', 'ch', 'h', 'kh', 'd', 'z', 'r', 'z', 'zh', 's', 'sh', 's', 'z', 't', 'z', 'a', 'gh', 'f', 'gh', 'k', 'g', 'l', 'm', 'n', 'v', 'h', 'y', '-'];
    
    $text = str_replace($persian, $english, $text);
    
    // حذف کاراکترهای غیرمجاز
    $text = preg_replace('/[^\w\-]+/u', '-', $text);
    $text = preg_replace('/\-+/', '-', $text);
    $text = trim($text, '-');
    
    // کوچک کردن حروف
    $text = strtolower($text);
    
    // اگر خالی شد، timestamp برمی‌گردانیم
    if (empty($text)) {
        $text = 'category-' . time();
    }
    
    return $text;
}

// دریافت گروه‌های محصول
try {
    $groups_stmt = $pdo->query("SELECT group_id, group_name FROM product_groups WHERE is_active = 1 ORDER BY group_name");
    $groups = $groups_stmt->fetchAll();
} catch (PDOException $e) {
    $groups = [];
    error_log("خطا در دریافت گروه‌ها: " . $e->getMessage());
}

// پردازش فرم
$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // دریافت داده‌های فرم
    $category_name = trim($_POST['category_name'] ?? '');
    $group_id = filter_input(INPUT_POST, 'group_id', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fas fa-folder');
    $parent_id = filter_input(INPUT_POST, 'parent_id', FILTER_VALIDATE_INT);
    $seo_title = trim($_POST['seo_title'] ?? '');
    $seo_description = trim($_POST['seo_description'] ?? '');
    
    // اعتبارسنجی
    if (empty($category_name)) {
        $errors[] = 'نام دسته‌بندی الزامی است';
    } elseif (strlen($category_name) > 100) {
        $errors[] = 'نام دسته‌بندی نباید بیشتر از ۱۰۰ کاراکتر باشد';
    }
    
    if ($group_id === false || $group_id <= 0) {
        $errors[] = 'انتخاب گروه محصول الزامی است';
    }
    
    // اگر خطایی نبود، ادامه
    if (empty($errors)) {
        // ایجاد slug از نام
        $category_slug = create_slug($category_name);
        
        // بررسی تکراری نبودن slug
        try {
            $check_sql = "SELECT COUNT(*) FROM categories WHERE category_slug = ?";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([$category_slug]);
            
            // اگر slug تکراری بود، عدد اضافه کنیم
            $counter = 1;
            $original_slug = $category_slug;
            while ($check_stmt->fetchColumn() > 0) {
                $category_slug = $original_slug . '-' . $counter;
                $check_stmt->execute([$category_slug]);
                $counter++;
            }
        } catch (PDOException $e) {
            $errors[] = 'خطا در بررسی نام تکراری: ' . $e->getMessage();
        }
    }
    
    // اگر هنوز خطایی نبود، ذخیره کن
    if (empty($errors)) {
        try {
            // ابتدا ساختار جدول را بررسی کنیم
            $columns_stmt = $pdo->query("SHOW COLUMNS FROM categories");
            $columns = $columns_stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // ایجاد کوئری داینامیک بر اساس ستون‌های موجود
            $insert_fields = ['category_name', 'category_slug', 'group_id', 'description', 'icon', 'is_active'];
            $insert_values = [':category_name', ':category_slug', ':group_id', ':description', ':icon', ':is_active'];
            
            // اضافه کردن فیلدهای اختیاری اگر وجود دارند
            if (in_array('parent_id', $columns) && $parent_id) {
                $insert_fields[] = 'parent_id';
                $insert_values[] = ':parent_id';
            }
            
            if (in_array('image_url', $columns)) {
                $insert_fields[] = 'image_url';
                $insert_values[] = ':image_url';
            }
            
            if (in_array('sort_order', $columns)) {
                $insert_fields[] = 'sort_order';
                $insert_values[] = ':sort_order';
            }
            
            if (in_array('seo_title', $columns) && !empty($seo_title)) {
                $insert_fields[] = 'seo_title';
                $insert_values[] = ':seo_title';
            }
            
            if (in_array('seo_description', $columns) && !empty($seo_description)) {
                $insert_fields[] = 'seo_description';
                $insert_values[] = ':seo_description';
            }
            
            // ساختن کوئری INSERT
            $sql = "INSERT INTO categories (" . implode(', ', $insert_fields) . ") 
                    VALUES (" . implode(', ', $insert_values) . ")";
            
            $stmt = $pdo->prepare($sql);
            
            // مقادیر اجباری
            $params = [
                ':category_name' => $category_name,
                ':category_slug' => $category_slug,
                ':group_id' => $group_id,
                ':description' => $description,
                ':icon' => $icon,
                ':is_active' => 1
            ];
            
            // مقادیر اختیاری
            if (in_array('parent_id', $columns) && $parent_id) {
                $params[':parent_id'] = $parent_id;
            }
            
            if (in_array('image_url', $columns)) {
                $params[':image_url'] = '';
            }
            
            if (in_array('sort_order', $columns)) {
                $params[':sort_order'] = 0;
            }
            
            if (in_array('seo_title', $columns) && !empty($seo_title)) {
                $params[':seo_title'] = $seo_title;
            }
            
            if (in_array('seo_description', $columns) && !empty($seo_description)) {
                $params[':seo_description'] = $seo_description;
            }
            
            $stmt->execute($params);
            
            $new_category_id = $pdo->lastInsertId();
            $success_message = "✅ دسته‌بندی '{$category_name}' با موفقیت ایجاد شد (شناسه: {$new_category_id})";
            
            // پاک کردن فرم در صورت موفقیت
            if ($success_message) {
                $_POST = [];
            }
            
        } catch (PDOException $e) {
            $errors[] = 'خطا در ایجاد دسته‌بندی: ' . $e->getMessage();
            error_log("خطای INSERT دسته‌بندی: " . $e->getMessage());
        }
    }
}

// شروع HTML
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>افزودن دسته‌بندی جدید - ویلو</title>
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
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.2);
        }
        
        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .back-link {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 15px;
            padding: 8px 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .back-link:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        
        .required {
            color: #ef4444;
        }
        
        input, textarea, select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 1rem;
            transition: border 0.3s;
        }
        
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        
        textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #e5e7eb;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 1rem;
        }
        
        .btn-primary {
            background: #10b981;
            color: white;
        }
        
        .btn-primary:hover {
            background: #059669;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .icon-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .icon-option {
            text-align: center;
            padding: 10px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .icon-option:hover {
            border-color: #10b981;
            background: #f0fdf4;
        }
        
        .icon-option.selected {
            border-color: #10b981;
            background: #d1fae5;
        }
        
        .icon-option i {
            font-size: 24px;
            margin-bottom: 5px;
            color: #374151;
        }
        
        .tips {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .tips h3 {
            color: #065f46;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tips ul {
            padding-right: 20px;
            color: #047857;
        }
        
        .tips li {
            margin-bottom: 8px;
        }
        
        .counter {
            text-align: left;
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .icon-selector {
                grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- هدر -->
        <div class="header">
            <h1>
                <i class="fas fa-folder-plus"></i>
                افزودن دسته‌بندی جدید
            </h1>
            <p>ایجاد دسته‌بندی جدید برای سازماندهی محصولات</p>
            <a href="dashboard.php?page=categories" class="back-link">
                <i class="fas fa-arrow-right"></i>
                بازگشت به لیست دسته‌بندی‌ها
            </a>
        </div>
        
        <!-- پیام موفقیت -->
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success_message); ?>
                <div style="margin-top: 10px;">
                    <a href="dashboard.php?page=add_category" class="btn" style="background: #10b981; padding: 8px 15px; font-size: 0.9rem;">
                        <i class="fas fa-plus"></i> افزودن دسته‌بندی جدید
                    </a>
                    <a href="dashboard.php?page=categories" class="btn" style="background: #3b82f6; padding: 8px 15px; font-size: 0.9rem;">
                        <i class="fas fa-list"></i> مشاهده همه دسته‌بندی‌ها
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- پیام خطا -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <ul style="margin: 0; padding-right: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <!-- فرم -->
        <div class="form-container">
            <form method="POST" id="addCategoryForm">
                <!-- نام دسته‌بندی -->
                <div class="form-group">
                    <label for="category_name">
                        <i class="fas fa-tag"></i> نام دسته‌بندی
                        <span class="required">*</span>
                    </label>
                    <input type="text" 
                           id="category_name" 
                           name="category_name" 
                           value="<?php echo htmlspecialchars($_POST['category_name'] ?? ''); ?>" 
                           required
                           maxlength="100"
                           placeholder="مثال: سرنگ و سوزن">
                    <div class="counter">حداکثر ۱۰۰ کاراکتر</div>
                </div>
                
                <!-- گروه محصول -->
                <div class="form-group">
                    <label for="group_id">
                        <i class="fas fa-layer-group"></i> گروه محصول
                        <span class="required">*</span>
                    </label>
                    <select id="group_id" name="group_id" required>
                        <option value="">انتخاب کنید...</option>
                        <?php foreach ($groups as $group): ?>
                        <option value="<?php echo $group['group_id']; ?>"
                            <?php echo ($_POST['group_id'] ?? '') == $group['group_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($group['group_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div style="margin-top: 10px;">
                        <a href="dashboard.php?page=add_group" class="btn" style="background: #f3f4f6; color: #374151; padding: 8px 15px; font-size: 0.9rem;">
                            <i class="fas fa-plus"></i> ایجاد گروه جدید
                        </a>
                    </div>
                </div>
                
                <!-- توضیحات -->
                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> توضیحات
                    </label>
                    <textarea id="description" 
                              name="description" 
                              maxlength="500"
                              placeholder="توضیحات درباره این دسته‌بندی..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    <div class="counter">
                        <span id="desc_counter">0</span>/500 کاراکتر
                    </div>
                </div>
                
                <!-- انتخاب آیکون -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-icons"></i> انتخاب آیکون
                    </label>
                    <div class="icon-selector">
                        <?php 
                        $icons = [
                            'fas fa-folder' => 'پوشه',
                            'fas fa-stethoscope' => 'پزشکی',
                            'fas fa-heart' => 'قلب',
                            'fas fa-syringe' => 'سرنگ',
                            'fas fa-stethoscope' => 'استتوسکوپ',
                            'fas fa-band-aid' => 'چسب زخم',
                            'fas fa-pills' => 'دارو',
                            'fas fa-hospital' => 'بیمارستان',
                            'fas fa-user-md' => 'پزشک',
                            'fas fa-ambulance' => 'آمبولانس',
                            'fas fa-prescription-bottle' => 'داروخانه',
                            'fas fa-thermometer' => 'دماسنج',
                            'fas fa-weight' => 'ترازو',
                            'fas fa-microscope' => 'میکروسکوپ',
                            'fas fa-vial' => 'لوله آزمایش'
                        ];
                        
                        $selected_icon = $_POST['icon'] ?? 'fas fa-folder';
                        
                        foreach ($icons as $icon_class => $icon_name): 
                        ?>
                        <div class="icon-option <?php echo $selected_icon == $icon_class ? 'selected' : ''; ?>"
                             onclick="selectIcon('<?php echo $icon_class; ?>')">
                            <i class="<?php echo $icon_class; ?>"></i>
                            <div style="font-size: 0.8rem;"><?php echo $icon_name; ?></div>
                            <input type="radio" 
                                   name="icon" 
                                   value="<?php echo $icon_class; ?>" 
                                   <?php echo $selected_icon == $icon_class ? 'checked' : ''; ?>
                                   style="display: none;">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- SEO Fields (اختیاری) -->
                <div style="border: 1px dashed #d1d5db; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <h3 style="color: #374151; margin-bottom: 15px;">
                        <i class="fas fa-search"></i> تنظیمات SEO (اختیاری)
                    </h3>
                    
                    <div class="form-group">
                        <label for="seo_title">
                            عنوان SEO
                        </label>
                        <input type="text" 
                               id="seo_title" 
                               name="seo_title" 
                               value="<?php echo htmlspecialchars($_POST['seo_title'] ?? ''); ?>" 
                               maxlength="255"
                               placeholder="عنوان برای موتورهای جستجو">
                    </div>
                    
                    <div class="form-group">
                        <label for="seo_description">
                            توضیحات SEO
                        </label>
                        <textarea id="seo_description" 
                                  name="seo_description" 
                                  maxlength="500"
                                  placeholder="توضیحات مختصر برای موتورهای جستجو"><?php echo htmlspecialchars($_POST['seo_description'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <!-- دکمه‌ها -->
                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        ذخیره دسته‌بندی
                    </button>
                    
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-redo"></i>
                        بازنشانی فرم
                    </button>
                    
                    <a href="dashboard.php?page=categories" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        انصراف
                    </a>
                </div>
            </form>
        </div>
        
        <!-- نکات مهم -->
        <div class="tips">
            <h3>
                <i class="fas fa-lightbulb"></i>
                نکات مهم
            </h3>
            <ul>
                <li>هر دسته‌بندی باید به یک گروه محصول تعلق داشته باشد</li>
                <li>نام دسته‌بندی باید منحصربفرد باشد</li>
                <li>برای ایجاد گروه جدید، از دکمه "ایجاد گروه جدید" استفاده کنید</li>
                <li>آیکون‌ها برای نمایش بهتر در سایت استفاده می‌شوند</li>
                <li>تنظیمات SEO برای بهینه‌سازی موتورهای جستجو است</li>
            </ul>
        </div>
    </div>
    
    <script>
        // شمارنده توضیحات
        const descTextarea = document.getElementById('description');
        const descCounter = document.getElementById('desc_counter');
        
        descTextarea.addEventListener('input', function() {
            descCounter.textContent = this.value.length;
        });
        
        // مقدار اولیه
        descCounter.textContent = descTextarea.value.length;
        
        // انتخاب آیکون
        function selectIcon(iconClass) {
            // حذف کلاس selected از همه
            document.querySelectorAll('.icon-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // اضافه کردن به انتخاب شده
            const selectedOption = document.querySelector(`.icon-option input[value="${iconClass}"]`);
            if (selectedOption) {
                selectedOption.checked = true;
                selectedOption.parentElement.classList.add('selected');
            }
        }
        
        // اعتبارسنجی فرم
        document.getElementById('addCategoryForm').addEventListener('submit', function(e) {
            const categoryName = document.getElementById('category_name').value.trim();
            const groupId = document.getElementById('group_id').value;
            
            if (!categoryName) {
                e.preventDefault();
                alert('نام دسته‌بندی الزامی است');
                document.getElementById('category_name').focus();
                return false;
            }
            
            if (categoryName.length > 100) {
                e.preventDefault();
                alert('نام دسته‌بندی نباید بیشتر از ۱۰۰ کاراکتر باشد');
                document.getElementById('category_name').focus();
                return false;
            }
            
            if (!groupId) {
                e.preventDefault();
                alert('انتخاب گروه محصول الزامی است');
                document.getElementById('group_id').focus();
                return false;
            }
            
            return true;
        });
        
        // تولید خودکار slug از نام
        document.getElementById('category_name').addEventListener('blur', function() {
            // این تابع می‌تواند برای نمایش پیش‌نمایش slug استفاده شود
            const name = this.value.trim();
            if (name) {
                // می‌توانید پیش‌نمایش slug را اینجا نشان دهید
                console.log('Slug پیش‌نهادی: ' + name.toLowerCase().replace(/ /g, '-'));
            }
        });
    </script>
</body>
</html>