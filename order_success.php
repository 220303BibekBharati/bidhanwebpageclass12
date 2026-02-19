<?php
require_once __DIR__ . '/includes/init.php';
require_login($db);
$number = trim($_GET['order'] ?? '');
$page_title = 'Order Placed';
require __DIR__ . '/includes/header.php';
?>
<h2>Order Placed Successfully</h2>
<p>Your order number is <strong><?= e($number) ?></strong>.</p>
<p><a class="btn" href="<?= e(base_url('orders.php')) ?>">View Orders</a></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
