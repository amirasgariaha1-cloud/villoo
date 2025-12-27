<?php
session_start();
require_once 'config.php';

$type = $_POST['type'];
$id   = (int)$_POST['id'];

$map = [
    'product'  => ['table'=>'products', 'pk'=>'product_id'],
    'category' => ['table'=>'categories', 'pk'=>'category_id'],
    'group'    => ['table'=>'product_groups', 'pk'=>'group_id'],
];

if (!isset($map[$type])) exit;

$sql = "DELETE FROM {$map[$type]['table']} WHERE {$map[$type]['pk']}=?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);

echo json_encode(['status'=>'success']);
?>