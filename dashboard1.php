<?php
// dashboard.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('display_startup_errors', 1);

session_start();

// بررسی لاگین
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'config.php';
require_once 'functions.php';

// تعیین صفحه فعلی
$page = $_GET['page'] ?? 'dashboard';
$page = preg_replace('/[^a-z_]/', '', $page); // امنیت

// دریافت داده‌ها بر اساس صفحه
switch ($page) {
    case 'products':
        $data['products'] = get_all_products();
        break;
    case 'categories':
        $data['categories'] = get_categories();
        break;
    case 'groups':
        $data['groups'] = get_product_groups();
        break;
    case 'orders':
        $data['orders'] = get_all_orders();
        break;
    case 'sliders':
        $data['sliders'] = get_all_sliders();
        break;
    case 'users':
        $data['users'] = get_all_users();
        break;
    default: // dashboard
        $data['stats'] = get_dashboard_stats();
        $data['recent_orders'] = get_all_orders(['limit' => 5]);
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
    <style>
        /* استایل‌ها همان قبلی... */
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
        
        /* بقیه استایل‌ها مانند قبلی... */
        
        /* استایل‌های اضافی برای فرم‌ها */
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
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .btn-primary {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-secondary {
            background: #64748b;
            color: white;
        }
        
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
            padding: 30px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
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
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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
                
                <a href="dashboard.php?page=settings" class="nav-item <?php echo $page == 'settings' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>تنظیمات</span>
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
                        'users' => 'مدیریت کاربران',
                        'settings' => 'تنظیمات سیستم'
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
                    <form method="POST" action="logout.php" style="display: inline;">
                        <button type="submit" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i> خروج
                        </button>
                    </form>
                </div>
            </header>
            
            <!-- نمایش پیام‌ها -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message']['type']; ?>">
                    <?php echo $_SESSION['message']['text']; ?>
                    <?php unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>
            
            <!-- محتوای صفحه -->
            <?php
            // بارگذاری محتوای صفحه موردنظر
            $page_file = "pages/{$page}.php";
            if (file_exists($page_file)) {
                include $page_file;
            } else {
                include 'pages/dashboard.php';
            }
            ?>
        </main>
    </div>
    
    <!-- Modal برای فرم‌ها -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">عنوان مودال</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <!-- محتوای مودال -->
            </div>
        </div>
    </div>
    
    <script>
        // مدیریت مودال
        const modal = document.getElementById('modal');
        const modalClose = document.querySelector('.modal-close');
        
        modalClose.addEventListener('click', () => {
            modal.classList.remove('show');
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('show');
            }
        });
        
        // تابع باز کردن مودال
        window.openModal = function(title, content) {
            document.querySelector('.modal-title').textContent = title;
            document.querySelector('.modal-body').innerHTML = content;
            modal.classList.add('show');
        };
        
        // تابع بستن مودال
        window.closeModal = function() {
            modal.classList.remove('show');
        };
        
        // تأیید حذف
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('delete-btn') || 
                e.target.closest('.delete-btn')) {
                if (!confirm('آیا از حذف این مورد مطمئن هستید؟')) {
                    e.preventDefault();
                }
            }
        });
        
        // مدیریت فرم‌های Ajax
        document.addEventListener('submit', function(e) {
            if (e.target.classList.contains('ajax-form')) {
                e.preventDefault();
                
                const form = e.target;
                const formData = new FormData(form);
                
                fetch(form.action, {
                    method: form.method,
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else {
                            location.reload();
                        }
                    } else {
                        alert(data.message || 'خطا در انجام عملیات');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('خطا در ارتباط با سرور');
                });
            }
        });
        
        // نمایش پیام‌ها
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
        });
    </script>
</body>
</html>