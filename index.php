<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('display_startup_errors', 1);

require_once 'config.php';
require_once 'functions.php';

$products   = get_featured_products_for_index();
$categories = get_categories();
$sliders    = get_active_sliders();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ویلو - فروشگاه تخصصی لوازم پزشکی</title>
    
    <!-- فونت‌ها -->
    <link href="https://cdn.jsdelivr.net/npm/vazir-font@30.0.0/dist/font-face.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/logo.ico">
    
    <style>
        /* استایل‌های اصلی */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Vazir', 'Tahoma', sans-serif; 
            background: #f7f9fb; 
            line-height: 1.6;
        }
        
        /* کانتینر */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* هدر */
        .header {
            background: #0a2540;
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #fff;
            font-weight: bold;
            font-size: 1.5rem;
            gap: 10px;
        }

        .logo-img {
            width: 40px;
            height: 40px;
            object-fit: contain;
        }

        .nav-links {
            display: flex;
            gap: 25px;
            list-style: none;
        }

        .nav-links li a {
            color: #fff;
            text-decoration: none;
            font-weight: 500;
            transition: 0.3s;
            position: relative;
        }

        .nav-links li a:hover {
            color: #10b981;
        }

        .nav-links li a::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -5px;
            width: 0%;
            height: 2px;
            background: #10b981;
            transition: 0.3s;
        }

        .nav-links li a:hover::after {
            width: 100%;
        }

        /* بخش‌ها */
        .section {
            padding: 80px 0;
        }
        
        .section-title {
            text-align: center;
            font-size: 2rem;
            color: #1e293b;
            margin-bottom: 50px;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            right: 50%;
            transform: translateX(50%);
            width: 60px;
            height: 3px;
            background: #3b82f6;
            border-radius: 2px;
        }

        /* اسلایدر */
        .slider-container {
            position: relative;
            width: 100%;
            height: 500px;
            overflow: hidden;
        }

        .slider {
            display: flex;
            height: 100%;
        }

        .slide {
            min-width: 100%;
            height: 100%;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            overflow: hidden;
        }

        .slide .overlay {
            position: absolute;
            top:0; left:0;
            width:100%;
            height:100%;
            background: linear-gradient(rgba(10,37,64,0.6), rgba(10,37,64,0.4));
            z-index:1;
        }

        .slide-content {
            position: relative;
            z-index: 2;
            color: #fff;
            max-width: 600px;
            margin-right: 50px;
            padding: 40px;
            background: rgba(10, 37, 64, 0.7);
            border-radius: 10px;
            animation: fadeInUp 1s ease forwards;
        }

        .slide-title {
            font-size: 2.5rem;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .slide-desc {
            font-size: 1.2rem;
            margin-bottom: 25px;
            line-height: 1.5;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .slider-btn {
            display: inline-block;
            padding: 12px 30px;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-family: inherit;
        }

        .slider-btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }

        .slider-controls {
            position: absolute;
            bottom: 30px;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            z-index: 3;
        }

        .slider-prev, .slider-next {
            background: rgba(255,255,255,0.2);
            border: none;
            padding: 12px 16px;
            border-radius: 50%;
            color: #fff;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .slider-prev:hover, .slider-next:hover {
            background: rgba(255,255,255,0.3);
            transform: scale(1.1);
        }

        .slider-dots {
            display: flex;
            gap: 10px;
        }

        .slider-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid white;
            background: transparent;
            cursor: pointer;
            transition: all 0.3s;
        }

        .slider-dot.active {
            background: white;
            transform: scale(1.2);
        }

        @keyframes fadeInUp {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* کارت محصول */
        .swiper {
            padding: 20px 0;
        }
        
        .swiper-slide {
            display: flex;
            justify-content: center;
        }

        .product-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
            width: 280px;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }

        .product-image {
            position: relative;
            overflow: hidden;
            height: 200px;
            border-bottom: 1px solid #e2e8f0;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-overlay {
            position: absolute;
            top:0; left:0;
            width:100%; height:100%;
            background: rgba(0,0,0,0.45);
            display: flex;
            justify-content: center;
            align-items: center;
            gap:10px;
            opacity:0;
            transition: 0.3s;
        }

        .product-card:hover .product-overlay {
            opacity:1;
        }

        .product-overlay .btn {
            padding: 8px 12px;
            border-radius: 8px;
            color: #fff;
            text-decoration: none;
            background: #3b82f6;
            transition: 0.3s;
        }
        
        .product-overlay .btn-add {
            background: #10b981;
        }

        .product-overlay .btn:hover {
            transform: scale(1.1);
        }

        .product-info {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .product-title {
            font-size: 1.2rem;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 10px;
        }

        .product-category {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }

        .product-desc {
            color: #475569;
            font-size: 0.85rem;
            margin: 8px 0;
            line-height: 1.5;
            flex: 1;
        }

        .product-price {
            font-size: 1.3rem;
            font-weight: bold;
            color: #10b981;
            margin-top: 10px;
        }

        /* Swiper navigation */
        .swiper-button-next, .swiper-button-prev {
            color: #3b82f6;
            background: rgba(255, 255, 255, 0.8);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .swiper-button-next:after, .swiper-button-prev:after {
            font-size: 20px;
        }
        
        .swiper-pagination-bullet-active {
            background: #10b981;
        }

        /* دسته‌بندی‌ها */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 40px;
        }

        .category-card {
            background: #ffffff;
            padding: 30px 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: all 0.3s ease-out;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.04);
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
        }

        .category-icon i {
            font-size: 45px;
            color: #3b82f6;
            margin-bottom: 20px;
            transition: 0.3s;
        }

        .category-card:hover .category-icon i {
            color: #0ea5e9;
            transform: scale(1.2);
        }

        .category-card h3 {
            font-size: 1.3rem;
            color: #1e293b;
            margin-bottom: 10px;
            font-weight: bold;
        }

        .category-card p {
            color: #64748b;
            margin-bottom: 15px;
        }

        .category-card a {
            font-weight: bold;
            color: #3b82f6 !important;
            text-decoration: none;
            transition: 0.3s;
        }

        .category-card:hover a {
            color: #0ea5e9 !important;
        }

        /* درباره ما */
        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
        }

        .about-content h3 {
            color: #1e293b;
            margin-bottom: 20px;
            font-size: 1.8rem;
        }

        .about-content p {
            line-height: 1.8;
            margin-bottom: 20px;
            color: #64748b;
        }

        .about-content ul {
            list-style: none;
            padding: 0;
        }

        .about-content li {
            margin-bottom: 15px;
            padding-right: 30px;
            position: relative;
        }

        .about-content li i {
            position: absolute;
            right: 0;
            color: #10b981;
        }

        .about-video {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .about-video video {
            width: 100%;
            border-radius: 12px;
            display: block;
        }

        /* تماس با ما */
        .contact-grid {
            margin-top: 40px;
            display: grid;
            gap: 30px;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        }

        .contact-box {
            background: #fff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 14px rgba(0,0,0,.06);
        }

        .contact-title {
            margin-bottom: 20px;
            color: #1e293b;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .contact-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            text-decoration: none;
            background: #f8fafc;
            color: #334155;
            padding: 12px 15px;
            margin: 8px 0;
            border-radius: 10px;
            transition: .2s;
            font-size: 16px;
        }

        .contact-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(0,0,0,.08);
        }

        .contact-item i {
            font-size: 20px;
        }

        .contact-item.whatsapp {
            color: #25d366;
            font-weight: bold;
        }

        .social-icons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .social {
            width: 60px;
            height: 60px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-size: 25px;
            border-radius: 50%;
            transition: .2s;
            text-decoration: none;
        }

        .social.whatsapp { background: #25D366; }
        .social.telegram { background: #0088cc; }
        .social.instagram { background: #d62976; }
        .social.phone { background: #0ea5e9; }
        .social.mail { background: #6366f1; }

        .social:hover {
            transform: scale(1.12);
            box-shadow: 0 4px 15px rgba(0,0,0,.2);
        }

        .work-list {
            list-style: none;
            margin: 0;
            padding: 0;
            line-height: 2.2;
            color: #64748b;
        }

        .work-list span {
            color: #1e293b;
            font-weight: bold;
        }

        /* فوتر */
        .footer {
            background: #0d0d0d;
            color: #fff;
            padding: 40px 0 20px;
            margin-top: 80px;
        }

        .footer-bottom {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            padding-top: 15px;
            border-top: 1px solid #222;
        }

        .footer-info {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
        }

        .footer-info h3 {
            color: #00c3ff;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }

        .footer-info p {
            margin-bottom: 8px;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        /* پیام خالی */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            max-width: 500px;
            margin: 0 auto;
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: #64748b;
            margin-bottom: 10px;
            font-size: 1.5rem;
        }

        .empty-state p {
            color: #94a3b8;
            margin-bottom: 30px;
            font-size: 1rem;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .slider-container { height: 400px; }
            .slide-title { font-size: 2rem; }
            .slide-desc { font-size: 1rem; }
            .slide-content { margin-right: 30px; padding: 30px; }
        }

        @media (max-width: 768px) {
            .header { padding: 10px 0; }
            .navbar { flex-direction: column; gap: 15px; }
            .nav-links { 
                flex-wrap: wrap; 
                justify-content: center;
                gap: 15px;
                display: flex !important;
            }
            .nav-links li a { padding: 5px 8px; font-size: 0.9rem; }
            .slider-container { height: 350px; }
            .slide-content { margin-right: 20px; padding: 20px; max-width: 90%; }
            .slide-title { font-size: 1.5rem; }
            .slide-desc { font-size: 0.9rem; }
            .section { padding: 50px 0; }
            .section-title { font-size: 1.5rem; margin-bottom: 30px; }
            .about-content { grid-template-columns: 1fr; gap: 30px; }
            .contact-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 480px) {
            .logo { font-size: 1.2rem; }
            .logo-img { width: 30px; height: 30px; }
            .slider-container { height: 300px; }
            .slide-content { padding: 15px; margin-right: 10px; }
            .slider-btn { padding: 10px 20px; font-size: 0.9rem; }
            .empty-state { padding: 40px 15px; }
            .empty-state i { font-size: 3rem; }
            .empty-state h3 { font-size: 1.2rem; }
        }
    </style>
</head>
<body>
    <!-- هدر -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">
                    <img src="assets/images/logo.ico" class="logo-img" alt="لوگوی ویلو">
                    <span>ویـــلو</span>
                </a>
                <ul class="nav-links">
                    <li><a href="index.php">خانه</a></li>
                    <li><a href="#products">محصولات</a></li>
                    <li><a href="#categories">دسته‌بندی‌ها</a></li>
                    <li><a href="#about">درباره ما</a></li>
                    <li><a href="dashboard.php">پنل مدیریت</a></li>
                    <li><a href="#contact">تماس با ما</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- اسلایدر -->
    <?php if (!empty($sliders)): ?>
    <div class="slider-container">
        <div class="slider">
            <?php foreach ($sliders as $i => $slide): ?>
            <div class="slide" 
                 style="background: url('<?= htmlspecialchars($slide['image_url']) ?>') center/cover no-repeat;">
                <div class="overlay"></div>
                <div class="container">
                    <div class="slide-content">
                        <h1 class="slide-title"><?= htmlspecialchars($slide['title']) ?></h1>
                        <?php if (!empty($slide['description'])): ?>
                            <p class="slide-desc"><?= htmlspecialchars($slide['description']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($slide['button_text'])): ?>
                            <a href="<?= htmlspecialchars($slide['button_url'] ?? '#') ?>" class="slider-btn">
                                <?= htmlspecialchars($slide['button_text']) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($sliders) > 1): ?>
        <div class="slider-controls">
            <button class="slider-prev"><i class="fas fa-chevron-left"></i></button>
            <div class="slider-dots">
                <?php foreach ($sliders as $i => $slide): ?>
                    <button class="slider-dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>"></button>
                <?php endforeach; ?>
            </div>
            <button class="slider-next"><i class="fas fa-chevron-right"></i></button>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- محصولات ویژه -->
    <section id="products" class="section" style="background: #f1f5f9;">
        <div class="container">
            <h2 class="section-title">محصولات ویژه</h2>

            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>هنوز محصول ویژه‌ای ثبت نشده است</h3>
                    <p>محصولات ویژه در این بخش نمایش داده می‌شوند.</p>
                    <a href="dashboard.php?page=add_product" class="btn">
                        <i class="fas fa-plus"></i> افزودن محصول ویژه
                    </a>
                </div>
            <?php else: ?>
                <div class="swiper mySwiper">
                    <div class="swiper-wrapper">
                        <?php foreach($products as $product): ?>
                            <div class="swiper-slide">
                                <div class="product-card">
                                    <div class="product-image">
                                        <img src="<?php echo htmlspecialchars($product['featured_image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                             onerror="this.src='assets/images/default-product.jpg'">
                                        <div class="product-overlay">
                                            <a href="product-details.php?id=<?php echo $product['product_id']; ?>" class="btn">جزئیات</a>
                                            <a href="dashboard.php?page=add_to_cart&id=<?php echo $product['product_id']; ?>" 
                                               class="btn btn-add">افزودن</a>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <h3 class="product-title"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                        <p class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                        <?php if (!empty($product['short_description'])): ?>
                                            <p class="product-desc"><?php echo htmlspecialchars($product['short_description']); ?></p>
                                        <?php endif; ?>
                                        <p class="product-price"><?php echo $product['formatted_price']; ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="swiper-button-next"></div>
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-pagination"></div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- دسته‌بندی‌ها -->
    <section id="categories" class="section" style="background: #f1f5f9;">
        <div class="container">
            <h2 class="section-title">دسته‌بندی محصولات</h2>
            
            <?php if (empty($categories)): ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <h3>هنوز دسته‌بندی‌ای ایجاد نشده</h3>
                    <p>دسته‌بندی‌ها به سازماندهی محصولات کمک می‌کنند.</p>
                    <a href="dashboard.php?page=add_category" class="btn">
                        <i class="fas fa-plus"></i> افزودن دسته‌بندی
                    </a>
                </div>
            <?php else: ?>
                <div class="categories-grid">
                    <?php foreach($categories as $category): ?>
                    <div class="category-card">
                        <div class="category-icon">
                            <?php if (!empty($category['icon'])): ?>
                                <i class="<?php echo htmlspecialchars($category['icon']); ?>"></i>
                            <?php else: ?>
                                <i class="fas fa-stethoscope"></i>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                        <p><?php echo $category['product_count']; ?> محصول</p>
                        <a href="products.php?category_id=<?php echo $category['category_id']; ?>">
                            مشاهده محصولات →
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- درباره ما -->
    <section id="about" class="section">
        <div class="container">
            <h2 class="section-title">درباره ویلو</h2>
            <div class="about-content">
                <div>
                    <h3>تخصص ما تجهیزات پزشکی است</h3>
                    <p>
                        تجهیزات پزشکی ویلو با نام حقوقی
                        <strong>عطر افشان سبلان</strong> و شناسه ملی
                        <strong>10320565220</strong>، در تاریخ
                        <strong>۱۳۹۰/۰۳/۱۷</strong> با شماره ثبت
                        <strong>50088</strong> به‌عنوان یک شرکت
                        <strong>با مسئولیت محدود</strong> در اداره ثبت شرکت‌ها و موسسات غیرتجاری کرج به ثبت رسیده است.
                        این مجموعه با بیش از ۱۰ سال سابقه تخصصی در حوزه
                        <strong>تولید و عرضه تجهیزات پزشکی یکبار مصرف</strong> فعالیت دارد.
                    </p>
                    <p>
                        ویلو با بهره‌گیری از استانداردهای جهانی
                        <strong>CE</strong> و <strong>ISO</strong>، کیفیت محصولات خود را تضمین کرده و امکان استفاده در
                        بیمارستان‌ها، کلینیک‌ها و مراکز درمانی سراسر ایران را فراهم ساخته است.
                    </p>
                    <p>
                        همکاری با تولیدکنندگان معتبر و انجام فرآیند کنترل کیفیت چندمرحله‌ای، این شرکت را به یکی
                        از تأمین‌کنندگان قابل اعتماد تجهیزات پزشکی در کشور تبدیل کرده است.
                    </p>
                    <ul>
                        <li><i class="fas fa-check"></i>تأمین مستقیم و بدون واسطه از تولیدکنندگان معتبر</li>
                        <li><i class="fas fa-check"></i>کنترل کیفیت دقیق و چندمرحله‌ای محصولات پزشکی</li>
                        <li><i class="fas fa-check"></i>گارانتی اصالت کالا و پشتیبانی کامل پس از فروش</li>
                    </ul>
                </div>
                <div class="about-video">
                    <video src="assets/videos/about-video.mp4" autoplay muted loop playsinline></video>
                </div>
            </div>
        </div>
    </section>

    <!-- تماس با ما -->
    <section id="contact" class="section" style="background: #f1f5f9; padding: 60px 0;">
        <div class="container">
            <h2 class="section-title">تماس با ما</h2>
            <div class="contact-grid">
                <div class="contact-box">
                    <h3 class="contact-title"><i class="fas fa-mobile-alt"></i> تلفن‌های همراه</h3>
                    <a href="https://wa.me/989192902274" target="_blank" class="contact-item whatsapp">
                        <span>۰۹۱۹۲۹۰۲۲۷۴</span>
                        <i class="fab fa-whatsapp"></i>
                    </a>
                    <a href="https://wa.me/989124598549" target="_blank" class="contact-item whatsapp">
                        <span>۰۹۱۲۴۵۹۸۵۴۹</span>
                        <i class="fab fa-whatsapp"></i>
                    </a>
                    <a href="https://wa.me/989198697891" target="_blank" class="contact-item whatsapp">
                        <span>۰۹۱۹۸۶۹۷۸۹۱</span>
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
                <div class="contact-box">
                    <h3 class="contact-title"><i class="fas fa-envelope"></i> ایمیل</h3>
                    <a href="mailto:info@villoo.ir" class="contact-item mail">
                        <span>info@villoo.ir</span>
                        <i class="fas fa-envelope-open"></i>
                    </a>
                </div>
                <div class="contact-box social-box">
                    <h3 class="contact-title"><i class="fas fa-share-alt"></i> شبکه‌های اجتماعی</h3>
                    <div class="social-icons">
                        <a href="https://wa.me/989192902274" class="social whatsapp" target="_blank">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="#" class="social telegram">
                            <i class="fab fa-telegram"></i>
                        </a>
                        <a href="#" class="social instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="tel:02634701338" class="social phone">
                            <i class="fas fa-phone"></i>
                        </a>
                        <a href="mailto:info@villoo.ir" class="social mail">
                            <i class="fas fa-envelope"></i>
                        </a>
                    </div>
                </div>
                <div class="contact-box">
                    <h3 class="contact-title"><i class="fas fa-clock"></i> ساعات کاری</h3>
                    <ul class="work-list">
                        <li><span>شنبه تا چهارشنبه:</span> ۸:۰۰ تا ۱۷:۰۰</li>
                        <li><span>پنجشنبه:</span> ۸:۰۰ تا ۱۳:۰۰</li>
                        <li><span>جمعه:</span> تعطیل</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- فوتر -->
    <footer class="footer">
        <div class="container">
            <h3 style="text-align:center; margin:10px 0;">نمایش موقعیت شرکت ویلو روی نقشه</h3>
            <div style="width: 100%; height: 400px; margin: 20px 0;">
                <iframe
                    width="100%"
                    height="420"
                    style="border:0; border-radius: 12px; overflow:hidden;"
                    src="https://neshan.org/maps/search/35.86842559540946,50.86762028492794#c35.868-50.910-12z-0p"
                    title="نقشه موقعیت شرکت ویلو">
                </iframe>
            </div>
            <div class="footer-info">
                <h3> ویلو | تجهیزات پزشکی </h3>
                <p>آدرس: استان البرز، کمالشهر، میدان بهشتی، اول خیابان شهید اشکانی یا باغ زمانی، ساختمان البرز، طبقه ۶ واحد ۱۸ – کدپستی ۳۱۹۹۹۲۳۹۱۲</p>
                <p>تلفن ثابت: ۰۲۶۳۴۷۰۱۳۳۸ | ۰۲۶۳۴۷۰۱۳۳۹ | ۰۲۶۳۴۷۰۱۳۴۰</p>
                <p>همراه: ۰۹۱۹۲۹۰۲۲۷۴ | ۰۹۱۲۴۵۹۸۵۴۹ | ۰۹۱۹۸۶۹۷۸۹۱</p>
            </div>
            <div class="footer-bottom">
                <p>© <?php echo date('Y'); ?> کلیه حقوق برای شرکت تجهیزات پزشکی ویلو محفوظ است.</p>
            </div>
        </div>
    </footer>

    <!-- اسکریپت‌ها -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    
    <script>
        // اسلایدر اصلی
        document.addEventListener('DOMContentLoaded', function() {
            // Swiper Carousel
            const swiper = new Swiper(".mySwiper", {
                slidesPerView: 1,
                spaceBetween: 25,
                loop: true,
                grabCursor: true,
                centeredSlides: true,
                autoplay: {
                    delay: 4000,
                    disableOnInteraction: false,
                },
                breakpoints: {
                    640: { slidesPerView: 1 },
                    768: { slidesPerView: 2 },
                    1024: { slidesPerView: 3 },
                    1280: { slidesPerView: 4 }
                },
                pagination: {
                    el: ".swiper-pagination",
                    clickable: true,
                },
                navigation: {
                    nextEl: ".swiper-button-next",
                    prevEl: ".swiper-button-prev",
                },
            });

            // اسلایدر بنر اصلی
            const slides = document.querySelectorAll('.slider-container .slide');
            const dots = document.querySelectorAll('.slider-dot');
            const prevBtn = document.querySelector('.slider-prev');
            const nextBtn = document.querySelector('.slider-next');
            
            if (slides.length > 1) {
                let currentIndex = 0;
                let autoSlideInterval;

                function showSlide(index) {
                    currentIndex = (index + slides.length) % slides.length;
                    
                    slides.forEach((slide, i) => {
                        const offset = (i - currentIndex) * 100;
                        slide.style.transform = `translateX(${offset}%)`;
                        if (dots[i]) {
                            dots[i].classList.toggle('active', i === currentIndex);
                        }
                    });
                }

                function nextSlide() {
                    showSlide(currentIndex + 1);
                }

                function prevSlide() {
                    showSlide(currentIndex - 1);
                }

                function startAutoSlide() {
                    if (autoSlideInterval) clearInterval(autoSlideInterval);
                    autoSlideInterval = setInterval(nextSlide, 5000);
                }

                function stopAutoSlide() {
                    if (autoSlideInterval) clearInterval(autoSlideInterval);
                }

                // رویدادها
                if (nextBtn) nextBtn.addEventListener('click', () => {
                    nextSlide();
                    startAutoSlide();
                });
                
                if (prevBtn) prevBtn.addEventListener('click', () => {
                    prevSlide();
                    startAutoSlide();
                });
                
                dots.forEach((dot, i) => {
                    dot.addEventListener('click', () => {
                        showSlide(i);
                        startAutoSlide();
                    });
                });

                // شروع اسلایدر خودکار
                startAutoSlide();

                // توقف هنگام هاور
                const sliderContainer = document.querySelector('.slider-container');
                if (sliderContainer) {
                    sliderContainer.addEventListener('mouseenter', stopAutoSlide);
                    sliderContainer.addEventListener('mouseleave', startAutoSlide);
                }

                showSlide(0);
            }

            // اسکرول نرم
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    const targetId = this.getAttribute('href');
                    if (targetId !== '#' && targetId !== '#!') {
                        e.preventDefault();
                        const targetElement = document.querySelector(targetId);
                        if (targetElement) {
                            window.scrollTo({
                                top: targetElement.offsetTop - 100,
                                behavior: 'smooth'
                            });
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>