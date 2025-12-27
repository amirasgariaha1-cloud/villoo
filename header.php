<?php
if (session_status() == PHP_SESSION_NONE) session_start();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Villoo - فروشگاه تجهیزات پزشکی</title>
  <link rel="stylesheet" href="/villoo/assets/css/style.css">
  <style>
    /* حداقل استایل پایه (می‌توان گسترش داد) */
    body{font-family:Tahoma, sans-serif;background:#f5f7fb;margin:0;color:#101827}
    .container{max-width:1200px;margin:0 auto;padding:0 16px}
    header.site-header{background:#fff;border-bottom:1px solid #e6eef7;padding:18px 0}
    .nav{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .brand{display:flex;align-items:center;gap:12px}
    .brand img{height:44px}
    .mainnav a{margin-left:12px;color:#0b76ef;font-weight:700;text-decoration:none}
    .btn{background:#0b76ef;color:#fff;padding:8px 12px;border-radius:6px;text-decoration:none}
    .rtl{direction:rtl}
    .contact-info{font-size:13px;color:#334155}
    @media (max-width:800px){ .nav{flex-direction:column;align-items:flex-start;gap:8px} }
  </style>
</head>
<body class="rtl">
  <div class="topbar" style="background:#0a2540;color:#fff;padding:6px 0;font-size:13px">
    <div class="container" style="display:flex;justify-content:space-between;align-items:center">
      <div>📦 ارسال به سراسر کشور • تضمین کیفیت</div>
      <div>📧 sales@villoo.local &nbsp;|&nbsp; ☎ ۰۲۶-۳۴۷۰۱۳۳۸</div>
    </div>
  </div>

  <header class="site-header">
    <div class="container nav">
      <div class="brand">
        <img src="/villoo/assets/images/logo.png" alt="Villoo" onerror="this.style.display='none'">
        <div>
          <div style="font-weight:800">Villoo</div>
          <div style="font-size:12px;color:#64748b">تولیدکننده و تامین کننده لوازم پزشکی مصرفی</div>
        </div>
      </div>
      <nav class="mainnav">
        <a href="/villoo/baharestan/public/index.php">خانه</a>
        <a href="/villoo/baharestan/public/products.php">محصولات</a>
        <a href="/villoo/baharestan/public/about.php">درباره ما</a>
        <a href="/villoo/baharestan/public/contact.php">تماس</a>
        <a href="/villoo/baharestan/public/cart.php" class="btn">سبد خرید (<span id="cart-count"><?php echo isset($_SESSION['cart'])?count($_SESSION['cart']):0; ?></span>)</a>
      </nav>
    </div>
  </header>

  <main class="container" style="padding:22px 0">
