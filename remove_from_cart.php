<?php
require_once __DIR__ . '/includes/init.php';
$id = trim($_GET['id'] ?? '');
unset($_SESSION['cart'][$id]);
set_flash('success', 'Item removed from cart.');
redirect_to('cart.php');
