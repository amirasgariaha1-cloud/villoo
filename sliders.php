<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

// بررسی لاگین
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// متغیرها
$message = '';
$error = '';

// دریافت عمل
$action = $_GET['action'] ?? 'list';
$slider_id = $_GET['id'] ?? 0;

// عملیات CRUD
switch ($action) {
    case 'add':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $data = [
                    'title' => $_POST['title'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'button_text' => $_POST['button_text'] ?? 'مشاهده محصولات',
                    'button_url' => $_POST['button_url'] ?? '#',
                    'order_number' => (int)$_POST['order_number'] ?? 0,
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                    'start_date' => !empty($_POST['start_date']) ? $_POST['start_date'] : null,
                    'end_date' => !empty($_POST['end_date']) ? $_POST['end_date'] : null
                ];
                
                // آپلود تصویر
                if (!empty($_FILES['image']['name'])) {
                    $data['image_url'] = upload_slider_image($_FILES['image']);
                } else {
                    $data['image_url'] = 'assets/images/sliders/default-slider.jpg';
                }
                
                if (save_slider($data)) {
                    $message = 'اسلایدر با موفقیت اضافه شد.';
                } else {
                    $error = 'خطا در ذخیره اسلایدر.';
                }
                
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
        break;
        
    case 'edit':
        // کد ویرایش (مشابه add)
        break;
        
    case 'delete':
        if ($slider_id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM sliders WHERE slider_id = ?");
                if ($stmt->execute([$slider_id])) {
                    $message = 'اسلایدر با موفقیت حذف شد.';
                }
            } catch (Exception $e) {
                $error = 'خطا در حذف اسلایدر.';
            }
        }
        break;
        
    case 'toggle':
        if ($slider_id > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE sliders SET is_active = NOT is_active WHERE slider_id = ?");
                $stmt->execute([$slider_id]);
                $message = 'وضعیت اسلایدر تغییر کرد.';
            } catch (Exception $e) {
                $error = 'خطا در تغییر وضعیت اسلایدر.';
            }
        }
        break;
}

// دریافت همه اسلایدرها
$sliders = get_all_sliders();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت اسلایدر - ویلو</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Vazirmatn', sans-serif; }
        body { background: #f1f5f9; }
        
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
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
            display: none;
        }
        
        .message-box.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
            display: block;
        }
        
        .message-box.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
            display: block;
        }
        
        .add-slider-btn {
            display: inline-block;
            padding: 12px 25px;
            background: #10b981;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .add-slider-btn:hover {
            background: #059669;
            transform: translateY(-2px);
        }
        
        .sliders-table {
            width: 100%;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .sliders-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .sliders-table th {
            background: #f8fafc;
            padding: 15px;
            text-align: right;
            color: #475569;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 600;
        }
        
        .sliders-table td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #1e293b;
        }
        
        .sliders-table tr:hover {
            background: #f8fafc;
        }
        
        .slider-image {
            width: 150px;
            height: 80px;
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
        
        .status-badge.active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-badge.inactive {
            background: #f1f5f9;
            color: #64748b;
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
        
        .toggle-btn {
            background: #f59e0b;
            color: white;
        }
        
        .toggle-btn:hover {
            background: #d97706;
        }
        
        /* استایل فرم */
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 0 auto;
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
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }
        
        .submit-btn {
            padding: 12px 30px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .submit-btn:hover {
            background: #2563eb;
        }
        
        .file-preview {
            margin-top: 10px;
            max-width: 300px;
        }
        
        .preview-image {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-images"></i> مدیریت اسلایدر</h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> بازگشت به داشبورد
            </a>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="message-box success">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="message-box error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($action === 'add'): ?>
            <!-- فرم افزودن اسلایدر -->
            <div class="form-container">
                <h2 style="margin-bottom: 25px; color: #1e293b;">افزودن اسلایدر جدید</h2>
                
                <form method="POST" enctype="multipart/form-data" id="sliderForm">
                    <div class="form-group">
                        <label for="title">عنوان اسلایدر <span style="color: #ef4444;">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">توضیحات</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">تصویر اسلایدر <span style="color: #ef4444;">*</span></label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*" required
                               onchange="previewImage(this)">
                        <div class="file-preview">
                            <img id="imagePreview" class="preview-image" src="" style="display: none;">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="button_text">متن دکمه</label>
                        <input type="text" id="button_text" name="button_text" class="form-control" 
                               value="مشاهده محصولات" placeholder="مشاهده محصولات">
                    </div>
                    
                    <div class="form-group">
                        <label for="button_url">لینک دکمه</label>
                        <input type="text" id="button_url" name="button_url" class="form-control" 
                               value="#products" placeholder="#products یا URL کامل">
                    </div>
                    
                    <div class="form-group">
                        <label for="order_number">ترتیب نمایش</label>
                        <input type="number" id="order_number" name="order_number" class="form-control" 
                               value="0" min="0" step="1">
                        <small style="color: #64748b; font-size: 0.9rem;">عدد کمتر = نمایش اول</small>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label for="is_active">اسلایدر فعال باشد</label>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label for="start_date">تاریخ شروع (اختیاری)</label>
                            <input type="date" id="start_date" name="start_date" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">تاریخ پایان (اختیاری)</label>
                            <input type="date" id="end_date" name="end_date" class="form-control">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 30px;">
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-save"></i> ذخیره اسلایدر
                        </button>
                        <a href="sliders.php" class="back-btn" style="background: #64748b;">
                            <i class="fas fa-times"></i> لغو
                        </a>
                    </div>
                </form>
            </div>
            
        <?php else: ?>
            <!-- لیست اسلایدرها -->
            <a href="sliders.php?action=add" class="add-slider-btn">
                <i class="fas fa-plus"></i> افزودن اسلایدر جدید
            </a>
            
            <div class="sliders-table">
                <?php if (empty($sliders)): ?>
                    <div style="padding: 50px; text-align: center; color: #64748b;">
                        <i class="fas fa-images" style="font-size: 3rem; margin-bottom: 20px; color: #cbd5e1;"></i>
                        <h3>هنوز اسلایدی ثبت نشده است</h3>
                        <p>اولین اسلایدر خود را اضافه کنید</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ترتیب</th>
                                <th>تصویر</th>
                                <th>عنوان</th>
                                <th>وضعیت</th>
                                <th>تاریخ ایجاد</th>
                                <th>عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($sliders as $slider): ?>
                            <tr>
                                <td><?php echo $slider['order_number']; ?></td>
                                <td>
                                    <?php if (!empty($slider['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($slider['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($slider['title']); ?>" 
                                             class="slider-image"
                                             onerror="this.src='assets/images/default-slider.jpg'">
                                    <?php else: ?>
                                        <img src="assets/images/default-slider.jpg" 
                                             class="slider-image">
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($slider['title']); ?></strong><br>
                                    <small style="color: #64748b;">
                                        <?php echo mb_substr($slider['description'] ?? '', 0, 50) . '...'; ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $slider['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $slider['is_active'] ? 'فعال' : 'غیرفعال'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo persian_date($slider['created_at'], 'Y/m/d'); ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="sliders.php?action=edit&id=<?php echo $slider['slider_id']; ?>" 
                                           class="action-btn edit-btn">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="sliders.php?action=toggle&id=<?php echo $slider['slider_id']; ?>" 
                                           class="action-btn toggle-btn">
                                            <i class="fas fa-power-off"></i>
                                        </a>
                                        <a href="sliders.php?action=delete&id=<?php echo $slider['slider_id']; ?>" 
                                           class="action-btn delete-btn" 
                                           onclick="return confirm('آیا از حذف این اسلایدر مطمئن هستید؟')">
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
        <?php endif; ?>
    </div>
    
    <script>
        // پیش‌نمایش تصویر
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }
        
        // اعتبارسنجی فرم
        document.getElementById('sliderForm')?.addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const image = document.getElementById('image').value;
            
            if (!title) {
                e.preventDefault();
                alert('لطفا عنوان اسلایدر را وارد کنید.');
                document.getElementById('title').focus();
                return;
            }
            
            if (!image) {
                e.preventDefault();
                alert('لطفا تصویر اسلایدر را انتخاب کنید.');
                document.getElementById('image').focus();
                return;
            }
        });
    </script>
</body>
</html>