<?php
require_once __DIR__ . '/includes/init.php';
$cart = get_cart();
$products = [];
if ($cart) {
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();
}
$page_title = 'Your Cart';
require __DIR__ . '/includes/header.php';
?>
<h2>Your Cart</h2>
<?php if (!$products): ?>
<p>Your cart is empty.</p>
<?php else: ?>
<form method="post" action="<?= e(base_url('update_cart.php')) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="table-wrap">
<table>
    <tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th><th></th></tr>
    <?php $grand = 0; foreach ($products as $p): $qty = (int)$cart[$p['id']]; $line = $qty * (float)$p['price']; $grand += $line; ?>
    <tr>
        <td><?= e($p['name']) ?></td>
        <td>$<?= number_format((float)$p['price'], 2) ?></td>
        <td><input type="number" name="qty[<?= e($p['id']) ?>]" value="<?= $qty ?>" min="0" max="10"></td>
        <td>$<?= number_format($line, 2) ?></td>
        <td><a data-confirm="Remove this item?" href="<?= e(base_url('remove_from_cart.php?id=' . urlencode($p['id']))) ?>">Remove</a></td>
    </tr>
    <?php endforeach; ?>
    <tr><th colspan="3">Grand Total</th><th>$<?= number_format($grand, 2) ?></th><th></th></tr>
</table>
</div>
<br>
<button class="btn alt" type="submit">Update Cart</button>
<a class="btn" href="<?= e(base_url('checkout.php')) ?>">Checkout</a>
</form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
