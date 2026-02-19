<?php
require_once __DIR__ . '/includes/init.php';
require_login($db);
$cart = get_cart();
if (!$cart) { set_flash('error', 'Your cart is empty.'); redirect_to('cart.php'); }
$ids = array_keys($cart);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $db->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products = $stmt->fetchAll();
$total = 0;
foreach ($products as $p) { $total += ((float)$p['price']) * (int)$cart[$p['id']]; }
$totalItems = 0;
foreach ($cart as $qty) { $totalItems += (int)$qty; }
$itemsSummaryParts = [];
foreach ($products as $p) {
    $qty = (int)$cart[$p['id']];
    $itemsSummaryParts[] = $p['name'] . ' x ' . $qty . ' @ $' . number_format((float)$p['price'], 2);
}
$itemsSummary = implode('; ', $itemsSummaryParts);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('checkout.php');
    $address = trim($_POST['shipping_address'] ?? '');
    if (!$address) { set_flash('error', 'Shipping address is required.'); redirect_to('checkout.php'); }
    $user = current_user($db);
    $orderId = uuid_v4();
    $number = order_number();

    $db->beginTransaction();
    try {
        $o = $db->prepare('INSERT INTO orders (id, order_number, user_id, user_name, user_email, total_amount, total_items, items_summary, status, shipping_address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $o->execute([$orderId, $number, $user['id'], $user['full_name'], $user['email'], $total, $totalItems, $itemsSummary, 'pending', $address]);
        $oi = $db->prepare('INSERT INTO order_items (id, order_id, product_id, product_name, quantity, unit_price, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        foreach ($products as $p) {
            $qty = (int)$cart[$p['id']];
            $oi->execute([uuid_v4(), $orderId, $p['id'], $p['name'], $qty, (float)$p['price']]);
        }
        unset($_SESSION['cart']);
        $db->commit();
        redirect_to('order_success.php?order=' . urlencode($number));
    } catch (Throwable $e) {
        $db->rollBack();
        set_flash('error', 'Unable to place order.');
    }
}
$page_title = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<h2>Checkout</h2>
<p>Total: <strong>$<?= number_format($total, 2) ?></strong></p>
<form class="card-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <textarea name="shipping_address" rows="4" placeholder="Full shipping address" required></textarea>
    <button class="btn" type="submit">Place Order</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
