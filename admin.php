<?php
session_start();

// اطلاعات ورود ساده
$admin_user = 'admin';
$admin_pass = 'admin123';

// لاگین
if(isset($_POST['login'])) {
    if($_POST['username'] === $admin_user && $_POST['password'] === $admin_pass) {
        $_SESSION['admin_logged_in'] = true;
    }
}

// لاگ‌اوت
if(isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// اگر لاگین نیست، فرم لاگین نشان داده شود
if(!isset($_SESSION['admin_logged_in'])): ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود به پنل مدیریت ویلو</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Tahoma; background: #f0f7ff; }
        
        .login-container {
            max-width: 400px;
            margin: 100px auto;
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .logo {
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            color: #0a2540;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: #0b76ef;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #0a5fd4;
        }
        
        .error {
            background: #ffeaea;
            color: #dc2626;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">پنل مدیریت ویلو</div>
        
        <?php if(isset($_POST['login'])): ?>
        <div class="error">نام کاربری یا رمز عبور اشتباه است!</div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>نام کاربری</label>
                <input type="text" name="username" required>
            </div>
            
            <div class="form-group">
                <label>رمز عبور</label>
                <input type="password" name="password" required>
            </div>
            
            <button type="submit" name="login" class="btn">ورود به پنل</button>
        </form>
        
        <div style="text-align: center; margin-top: 20px; color: #666;">
            <p>اطلاعات پیش‌فرض:</p>
            <p>نام کاربری: <strong>admin</strong></p>
            <p>رمز عبور: <strong>admin123</strong></p>
        </div>
    </div>
</body>
</html>
<?php exit; endif; ?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>پنل مدیریت - ویلو</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Tahoma; background: #f7f9fb; }
        
        .sidebar {
            width: 250px;
            background: #0a2540;
            color: white;
            height: 100vh;
            position: fixed;
            right: 0;
            top: 0;
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: #ccc;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-right: 3px solid #0b76ef;
        }
        
        .main-content {
            margin-right: 250px;
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .card-icon {
            width: 60px;
            height: 60px;
            background: #f0f7ff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #0b76ef;
            margin-bottom: 15px;
        }
        
        .card h3 {
            font-size: 32px;
            color: #0a2540;
            margin-bottom: 10px;
        }
        
        .card p {
            color: #666;
        }
        
        .table {
            width: 100%;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .table th,
        .table td {
            padding: 15px;
            text-align: right;
            border-bottom: 1px solid #eee;
        }
        
        .table th {
            background: #f5f9ff;
            font-weight: bold;
            color: #0a2540;
        }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .btn-primary {
            background: #0b76ef;
            color: white;
        }
        
        .btn-danger {
            background: #dc2626;
            color: white;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-success {
            background: #ecffef;
            color: #064a1f;
        }
        
        .badge-warning {
            background: #fff7ed;
            color: #9a3412;
        }
    </style>
</head>
<body>
    <!-- سایدبار -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>ویـــلو</h2>
            <p>پنل مدیریت</p>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="#" class="active"><i>📊</i> داشبورد</a></li>
            <li><a href="#"><i>📦</i> محصولات</a></li>
            <li><a href="#"><i>🗂️</i> دسته‌بندی‌ها</a></li>
            <li><a href="#"><i>🛒</i> سفارشات</a></li>
            <li><a href="#"><i>👥</i> مشتریان</a></li>
            <li><a href="#"><i>📊</i> گزارشات</a></li>
            <li><a href="#"><i>⚙️</i> تنظیمات</a></li>
            <li><a href="admin.php?logout=1"><i>🚪</i> خروج</a></li>
        </ul>
    </div>
    
    <!-- محتوا -->
    <div class="main-content">
        <div class="header">
            <h1>داشبورد مدیریت ویلو</h1>
            <div style="color: #666;">امروز: <?= date('Y/m/d') ?></div>
        </div>
        
        <!-- کارت‌های آماری -->
        <div class="dashboard-cards">
            <div class="card">
                <div class="card-icon">📦</div>
                <h3>۲۴</h3>
                <p>تعداد محصولات</p>
            </div>
            
            <div class="card">
                <div class="card-icon">🛒</div>
                <h3>۱۲</h3>
                <p>سفارشات جدید</p>
            </div>
            
            <div class="card">
                <div class="card-icon">👥</div>
                <h3>۴۸</h3>
                <p>مشتریان</p>
            </div>
            
            <div class="card">
                <div class="card-icon">💰</div>
                <h3>۱۲,۵۰۰,۰۰۰</h3>
                <p>درآمد ماهانه (تومان)</p>
            </div>
        </div>
        
        <!-- آخرین سفارشات -->
        <div style="margin-bottom: 30px;">
            <h2 style="margin-bottom: 20px; color: #0a2540;">آخرین سفارشات</h2>
            <div class="table">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th>شماره سفارش</th>
                            <th>مشتری</th>
                            <th>تاریخ</th>
                            <th>مبلغ</th>
                            <th>وضعیت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>VIL-20231215-1234</td>
                            <td>بیمارستان تهران</td>
                            <td>۱۴۰۲/۱۲/۱۵</td>
                            <td>۲,۵۰۰,۰۰۰ تومان</td>
                            <td><span class="badge badge-success">تحویل شده</span></td>
                            <td>
                                <button class="btn btn-primary">مشاهده</button>
                            </td>
                        </tr>
                        <tr>
                            <td>VIL-20231214-1233</td>
                            <td>کلینیک سلامت</td>
                            <td>۱۴۰۲/۱۲/۱۴</td>
                            <td>۱,۸۰۰,۰۰۰ تومان</td>
                            <td><span class="badge badge-warning">در حال ارسال</span></td>
                            <td>
                                <button class="btn btn-primary">مشاهده</button>
                            </td>
                        </tr>
                        <tr>
                            <td>VIL-20231213-1232</td>
                            <td>آزمایشگاه تشخیصی</td>
                            <td>۱۴۰۲/۱۲/۱۳</td>
                            <td>۳,۲۰۰,۰۰۰ تومان</td>
                            <td><span class="badge badge-success">تحویل شده</span></td>
                            <td>
                                <button class="btn btn-primary">مشاهده</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- محصولات پرفروش -->
        <div>
            <h2 style="margin-bottom: 20px; color: #0a2540;">محصولات پرفروش</h2>
            <div class="table">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th>محصول</th>
                            <th>قیمت</th>
                            <th>تعداد فروش</th>
                            <th>موجودی</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>سرنگ استریل 5ml</td>
                            <td>۲,۵۰۰ تومان</td>
                            <td>۱۵۰ عدد</td>
                            <td>۲۰۰ عدد</td>
                            <td>
                                <button class="btn btn-primary">ویرایش</button>
                                <button class="btn btn-danger">حذف</button>
                            </td>
                        </tr>
                        <tr>
                            <td>ماسک سه لایه جراحی</td>
                            <td>۱,۵۰۰ تومان</td>
                            <td>۲۵۰ عدد</td>
                            <td>۱۵۰ عدد</td>
                            <td>
                                <button class="btn btn-primary">ویرایش</button>
                                <button class="btn btn-danger">حذف</button>
                            </td>
                        </tr>
                        <tr>
                            <td>دستکش لاتکس پزشکی</td>
                            <td>۱۲,۰۰۰ تومان</td>
                            <td>۸۰ عدد</td>
                            <td>۱۲۰ عدد</td>
                            <td>
                                <button class="btn btn-primary">ویرایش</button>
                                <button class="btn btn-danger">حذف</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>