<?php
session_start();

// سبد خرید
$cart = $_SESSION['cart'] ?? [];
$total = 0;

// عملیات سبد خرید
if(isset($_GET['action'])) {
    $action = $_GET['action'];
    $product_id = $_GET['id'] ?? 0;
    
    switch($action) {
        case 'add':
            $name = $_GET['name'] ?? '';
            $price = $_GET['price'] ?? 0;
            $img = $_GET['img'] ?? '';
            
            if($name) {
                if(isset($cart[$product_id])) {
                    $cart[$product_id]['qty']++;
                } else {
                    $cart[$product_id] = [
                        'name' => $name,
                        'price' => $price,
                        'img' => $img,
                        'qty' => 1
                    ];
                }
                $_SESSION['cart'] = $cart;
                header('Location: cart.php?success=محصول به سبد اضافه شد');
                exit;
            }
            break;
            
        case 'remove':
            if(isset($cart[$product_id])) {
                unset($cart[$product_id]);
                $_SESSION['cart'] = $cart;
                header('Location: cart.php?success=محصول حذف شد');
                exit;
            }
            break;
            
        case 'clear':
            $_SESSION['cart'] = [];
            header('Location: cart.php?success=سبد خرید خالی شد');
            exit;
            break;
            
        case 'update':
            $qty = $_GET['qty'] ?? 1;
            if(isset($cart[$product_id])) {
                if($qty <= 0) {
                    unset($cart[$product_id]);
                } else {
                    $cart[$product_id]['qty'] = $qty;
                }
                $_SESSION['cart'] = $cart;
            }
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سبد خرید - ویلو</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Tahoma; background: #f7f9fb; }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: #0a2540;
            color: white;
            padding: 15px 0;
            text-align: center;
        }
        
        .cart-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-top: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .cart-items {
            margin-bottom: 30px;
        }
        
        .cart-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            gap: 20px;
        }
        
        .cart-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
        }
        
        .item-info {
            flex: 1;
        }
        
        .item-price {
            font-weight: bold;
            color: #0b76ef;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-control input {
            width: 60px;
            text-align: center;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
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
        
        .cart-summary {
            background: #f5f9ff;
            padding: 20px;
            border-radius: 10px;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .total {
            font-size: 20px;
            font-weight: bold;
            color: #0a2540;
            border-top: 2px solid #ddd;
            padding-top: 10px;
            margin-top: 10px;
        }
        
        .empty-cart {
            text-align: center;
            padding: 50px 0;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #ecffef;
            color: #064a1f;
            border: 1px solid #c7f0d0;
        }
        
        .alert-warning {
            background: #fff7ed;
            color: #9a3412;
            border: 1px solid #fed7aa;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🛒 سبد خرید ویلو</h1>
    </div>
    
    <div class="container">
        <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($_GET['success']) ?>
        </div>
        <?php endif; ?>
        
        <?php if(empty($cart)): ?>
        <div class="empty-cart">
            <h2>سبد خرید شما خالی است</h2>
            <p style="margin: 20px 0; color: #666;">هنوز محصولی به سبد خرید اضافه نکرده‌اید.</p>
            <a href="index.php" class="btn btn-primary">بازگشت به فروشگاه</a>
        </div>
        <?php else: ?>
        
        <div class="cart-container">
            <div class="cart-items">
                <?php foreach($cart as $id => $item): 
                    $subtotal = $item['price'] * $item['qty'];
                    $total += $subtotal;
                ?>
                <div class="cart-item">
                    <img src="<?= htmlspecialchars($item['img']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                    <div class="item-info">
                        <h3><?= htmlspecialchars($item['name']) ?></h3>
                    </div>
                    <div class="item-price">
                        <?= number_format($item['price']) ?> تومان
                    </div>
                    <div class="quantity-control">
                        <form action="cart.php" method="GET">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <input type="number" name="qty" value="<?= $item['qty'] ?>" min="1" 
                                   onchange="this.form.submit()">
                        </form>
                    </div>
                    <div class="item-subtotal">
                        <?= number_format($subtotal) ?> تومان
                    </div>
                    <a href="cart.php?action=remove&id=<?= $id ?>" class="btn btn-danger">حذف</a>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <h2>خلاصه سفارش</h2>
                <div class="summary-item">
                    <span>تعداد محصولات:</span>
                    <span><?= array_sum(array_column($cart, 'qty')) ?> عدد</span>
                </div>
                <div class="summary-item">
                    <span>جمع کل:</span>
                    <span><?= number_format($total) ?> تومان</span>
                </div>
                <div class="summary-item">
                    <span>هزینه ارسال:</span>
                    <span>رایگان</span>
                </div>
                <div class="summary-item total">
                    <span>مبلغ قابل پرداخت:</span>
                    <span><?= number_format($total) ?> تومان</span>
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <a href="index.php" class="btn btn-primary" style="flex: 1; text-align: center;">ادامه خرید</a>
                    <a href="cart.php?action=clear" class="btn btn-danger" 
                       onclick="return confirm('آیا از خالی کردن سبد خرید مطمئن هستید؟')">خالی کردن سبد</a>
                    <a href="checkout.php" class="btn btn-success" style="flex: 1; text-align: center;">تکمیل سفارش</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>