<?php
require_once __DIR__ . '/includes/init.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('cart.php');
    $items = $_POST['qty'] ?? [];
    foreach ($items as $pid => $qty) {
        $q = (int)$qty;
        if ($q <= 0) { unset($_SESSION['cart'][$pid]); }
        else { $_SESSION['cart'][$pid] = min(10, $q); }
    }
    set_flash('success', 'Cart updated.');
}
redirect_to('cart.php');
