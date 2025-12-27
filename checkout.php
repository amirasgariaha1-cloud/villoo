<?php
session_start();

// اگر سبد خرید خالی است، به صفحه اصلی برو
if(empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit;
}

// پردازش فرم
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ذخیره اطلاعات سفارش
    $order_number = 'VIL-' . date('Ymd') . '-' . rand(1000, 9999);
    
    // پاک کردن سبد خرید
    $_SESSION['cart'] = [];
    
    // ثبت سفارش
    $_SESSION['last_order'] = [
        'number' => $order_number,
        'date' => date('Y/m/d H:i'),
        'name' => $_POST['name'],
        'phone' => $_POST['phone']
    ];
    
    header('Location: checkout.php?success=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تکمیل سفارش - ویلو</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Tahoma; background: #f7f9fb; }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: #0a2540;
            color: white;
            padding: 15px 0;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .checkout-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
        }
        
        .btn {
            background: #0b76ef;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
            font-size: 16px;
        }
        
        .btn:hover {
            background: #0a5fd4;
        }
        
        .btn-block {
            width: 100%;
            display: block;
        }
        
        .success-message {
            background: #ecffef;
            border: 1px solid #c7f0d0;
            color: #064a1f;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .order-number {
            font-size: 24px;
            font-weight: bold;
            color: #0a2540;
            margin: 20px 0;
        }
        
        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }
        
        .steps:before {
            content: '';
            position: absolute;
            top: 15px;
            right: 0;
            left: 0;
            height: 2px;
            background: #ddd;
            z-index: 1;
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            background: white;
            padding: 0 10px;
        }
        
        .step-number {
            width: 30px;
            height: 30px;
            background: #ddd;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }
        
        .step.active .step-number {
            background: #0b76ef;
        }
        
        .step.completed .step-number {
            background: #10b981;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>تکمیل سفارش</h1>
    </div>
    
    <div class="container">
        <?php if(isset($_GET['success']) && isset($_SESSION['last_order'])): 
            $order = $_SESSION['last_order'];
        ?>
        <div class="success-message">
            <h2>✅ سفارش شما ثبت شد!</h2>
            <p style="margin: 20px 0;">با تشکر از خرید شما از فروشگاه ویلو</p>
            
            <div class="order-number">شماره سفارش: <?= $order['number'] ?></div>
            
            <p>سفارش شما در تاریخ <?= $order['date'] ?> ثبت شد.</p>
            <p>همکاران ما به زودی با شما تماس خواهند گرفت.</p>
            
            <div style="margin-top: 30px;">
                <a href="index.php" class="btn">بازگشت به فروشگاه</a>
            </div>
        </div>
        <?php else: ?>
        
        <div class="steps">
            <div class="step completed">
                <div class="step-number">1</div>
                <div>سبد خرید</div>
            </div>
            <div class="step active">
                <div class="step-number">2</div>
                <div>تکمیل اطلاعات</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div>تأیید نهایی</div>
            </div>
        </div>
        
        <div class="checkout-container">
            <h2 style="margin-bottom: 30px; color: #0a2540;">اطلاعات تحویل سفارش</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>نام و نام خانوادگی *</label>
                    <input type="text" name="name" required>
                </div>
                
                <div class="form-group">
                    <label>شماره تماس *</label>
                    <input type="tel" name="phone" required>
                </div>
                
                <div class="form-group">
                    <label>ایمیل</label>
                    <input type="email" name="email">
                </div>
                
                <div class="form-group">
                    <label>استان</label>
                    <input type="text" name="province">
                </div>
                
                <div class="form-group">
                    <label>شهر</label>
                    <input type="text" name="city">
                </div>
                
                <div class="form-group">
                    <label>آدرس کامل *</label>
                    <textarea name="address" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>کد پستی</label>
                    <input type="text" name="postal_code">
                </div>
                
                <div class="form-group">
                    <label>توضیحات سفارش (اختیاری)</label>
                    <textarea name="notes" rows="3" placeholder="یادداشت‌های اضافی درباره سفارش..."></textarea>
                </div>
                
                <div style="margin-top: 30px;">
                    <button type="submit" class="btn btn-block">ثبت و تکمیل سفارش</button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>