<?php
// ajax.php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json; charset=utf-8');

/* =======================
   🔒 Method Check
======================= */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'متد غیرمجاز'
    ]);
    exit;
}

/* =======================
   🔐 Admin Access
======================= */
require_admin_access();

/* =======================
   📥 Inputs
======================= */
$action = $_POST['action'] ?? '';
$type   = $_POST['type']   ?? '';
$id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$action || !$type || !$id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'پارامترهای ورودی نامعتبر'
    ]);
    exit;
}

try {

    /* =======================
       🗑 DELETE
    ======================= */
    if ($action === 'delete') {

        $result = match ($type) {
            'product'  => deleteProduct($id),
            'category' => deleteCategory($id),
            'group'    => deleteGroup($id),
            default    => throw new Exception('نوع عملیات نامعتبر')
        };

        if (!$result) {
            throw new Exception('عملیات حذف انجام نشد');
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'حذف با موفقیت انجام شد'
        ]);
        exit;
    }

    /* =======================
       ✏️ UPDATE
    ======================= */
    if ($action === 'update') {

        $data  = $_POST;
        $image = $_FILES['image'] ?? null;

        $result = match ($type) {
            'product'  => updateProduct($id, $data, $image),
            'category' => updateCategory($id, $data),
            'group'    => updateGroup($id, $data, $image),
            default    => throw new Exception('نوع عملیات نامعتبر')
        };

        if (!$result) {
            throw new Exception('ویرایش انجام نشد');
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'ویرایش با موفقیت انجام شد'
        ]);
        exit;
    }

    throw new Exception('اکشن نامعتبر');

} catch (Throwable $e) {

    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
    exit;
}
