<?php
require_once __DIR__ . '/includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect_to('index.php'); }
ensure_csrf_or_redirect('index.php');
$product_id = trim($_POST['product_id'] ?? '');
$qty = max(1, (int)($_POST['quantity'] ?? 1));
$stmt = $db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$product_id]);
if (!$stmt->fetch()) { set_flash('error', 'Product not found.'); redirect_to('index.php'); }
$_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + $qty;
set_flash('success', 'Product added to cart.');
redirect_to('cart.php');
