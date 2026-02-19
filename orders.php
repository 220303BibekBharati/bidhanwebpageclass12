<?php
require_once __DIR__ . '/includes/init.php';
require_login($db);
$user = current_user($db);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    ensure_csrf_or_redirect('orders.php');
    $orderId = trim($_POST['order_id'] ?? '');
    $reason = trim($_POST['cancellation_reason'] ?? '');

    if ($reason === '') {
        set_flash('error', 'Cancellation reason is required.');
        redirect_to('orders.php');
    }

    $cancelStmt = $db->prepare("
        UPDATE orders
        SET status = 'cancelled', cancellation_reason = ?, cancelled_at = NOW()
        WHERE id = ? AND user_id = ? AND status = 'pending'
    ");
    $cancelStmt->execute([$reason, $orderId, $user['id']]);

    if ($cancelStmt->rowCount() > 0) {
        set_flash('success', 'Order cancelled successfully.');
    } else {
        set_flash('error', 'Only pending orders can be cancelled.');
    }
    redirect_to('orders.php');
}
$stmt = $db->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();
$orderItemsByOrder = [];
if ($orders) {
    $orderIds = array_column($orders, 'id');
    $itemPlaceholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemStmt = $db->prepare("
        SELECT
            oi.order_id,
            oi.product_id,
            oi.product_name AS product_name_snapshot,
            oi.quantity,
            oi.unit_price,
            p.name AS product_name
        FROM order_items oi
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id IN ($itemPlaceholders)
        ORDER BY oi.created_at ASC
    ");
    $itemStmt->execute($orderIds);
    foreach ($itemStmt->fetchAll() as $item) {
        $orderItemsByOrder[$item['order_id']][] = $item;
    }
}
$page_title = 'My Orders';
require __DIR__ . '/includes/header.php';
?>
<h2>My Orders</h2>
<div class="table-wrap">
<table>
    <tr><th>Order #</th><th>Location</th><th># Items</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th><th>Action</th></tr>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td><?= e($o['order_number']) ?></td>
            <td><?= e($o['shipping_address']) ?></td>
            <td><?= (int)($o['total_items'] ?? 0) ?></td>
            <td>
                <?php $items = $orderItemsByOrder[$o['id']] ?? []; ?>
                <?php if (!$items): ?>
                    <span>No items found</span>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php $name = $item['product_name_snapshot'] ?: ($item['product_name'] ?: ('Product ID: ' . $item['product_id'])); ?>
                        <div><?= e($name) ?> x <?= (int)$item['quantity'] ?> @ $<?= number_format((float)$item['unit_price'], 2) ?> = $<?= number_format(((float)$item['unit_price']) * ((int)$item['quantity']), 2) ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </td>
            <td>$<?= number_format((float)$o['total_amount'], 2) ?></td>
            <td>
                <?= e(ucfirst($o['status'])) ?>
                <?php if ($o['status'] === 'cancelled' && !empty($o['cancellation_reason'])): ?>
                    <div>Reason: <?= e($o['cancellation_reason']) ?></div>
                <?php endif; ?>
            </td>
            <td><?= e($o['created_at']) ?></td>
            <td>
                <?php if ($o['status'] === 'pending'): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="cancel_order">
                        <input type="hidden" name="order_id" value="<?= e($o['id']) ?>">
                        <textarea name="cancellation_reason" rows="2" placeholder="Reason for cancellation" required></textarea>
                        <button class="btn" type="submit">Cancel Order</button>
                    </form>
                <?php else: ?>
                    <span>-</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
