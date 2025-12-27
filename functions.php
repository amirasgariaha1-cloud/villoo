<?php
require_once __DIR__ . '/config.php';

/* =====================================================
   Helpers
===================================================== */

function redirect($url)
{
    header("Location: $url");
    exit;
}

function is_admin()
{
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

function require_admin()
{
    if (!is_admin()) {
        redirect('/login.php');
    }
}
function is_admin_logged_in() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}
function format_price($price)
{
    return number_format((float)$price) . ' تومان';
}

function get_dashboard_stats() {
    return [
        'total_users' => 0,
        'total_orders' => 0,
        'total_sales' => 0
    ];
}

/* =====================================================
   Categories
===================================================== */

function get_all_categories()
{
    global $pdo;

    $stmt = $pdo->query("
        SELECT *
        FROM categories
        ORDER BY created_at DESC
    ");

    return $stmt->fetchAll();
}

/* =====================================================
   Products
===================================================== */

function get_all_products($page = 1, $per_page = 20)
{
    global $pdo;

    $offset = ($page - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT *
        FROM products
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset
    ");

    $stmt->bindValue(':limit', (int)$per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function get_featured_products($limit = 8)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM products
        WHERE is_featured = 1
        AND is_active = 1
        ORDER BY created_at DESC
        LIMIT :limit
    ");

    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/* =====================================================
   Sliders
===================================================== */

function get_active_sliders()
{
    global $pdo;

    $stmt = $pdo->query("
        SELECT *
        FROM sliders
        WHERE is_active = 1
        ORDER BY sort_order ASC
    ");

    return $stmt->fetchAll();
}
// ============================================
// دریافت دسته‌بندی‌ها برای صفحه اصلی
// ============================================
function get_categories($limit = 12) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.category_id, 
                c.category_name, 
                c.icon, 
                c.description,
                COUNT(p.product_id) as product_count
            FROM categories c
            LEFT JOIN products p ON c.category_id = p.category_id AND p.is_published = 1
            WHERE c.is_active = 1
            GROUP BY c.category_id
            ORDER BY c.sort_order, c.category_name
            LIMIT ?
        ");
        $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("خطا در دریافت دسته‌بندی‌ها: " . $e->getMessage());
        return [];
    }
}


// ============================================
// دریافت محصولات ویژه برای صفحه اصلی
// ============================================
function get_featured_products_for_index($limit = 10) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE is_featured = 1 ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/* =====================================================
   Users
===================================================== */

function get_user_by_id($id)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute(['id' => $id]);
    return $stmt->fetch();
}

/* =====================================================
   Orders (نمونه پایه)
===================================================== */

function get_user_orders($user_id)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM orders
        WHERE user_id = :user_id
        ORDER BY created_at DESC
    ");

    $stmt->execute(['user_id' => $user_id]);
    return $stmt->fetchAll();
}
