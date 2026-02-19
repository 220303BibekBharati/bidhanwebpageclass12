<?php
require_once __DIR__ . '/_auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('admin/orders.php');
    $order_id = trim($_POST['order_id'] ?? '');
    $status = trim($_POST['status'] ?? 'pending');
    $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (in_array($status, $allowed, true)) {
        $stmt = $db->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $order_id]);
        set_flash('success', 'Order status updated.');
    }
    redirect_to('admin/orders.php');
}
$orders = $db->query('SELECT o.*, u.full_name, u.email FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC')->fetchAll();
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
$page_title = 'Manage Orders';
require __DIR__ . '/includes/admin_header.php';
?>
<h2>Orders</h2>
<div class="table-wrap">
<table>
    <tr><th>Order #</th><th>Customer</th><th>Location</th><th># Items</th><th>Items</th><th>Total</th><th>Status</th><th>Cancel Reason</th><th>Change</th></tr>
    <?php foreach ($orders as $o): ?>
        <tr>
            <?php $customerName = $o['user_name'] ?: ($o['full_name'] ?? 'Unknown'); ?>
            <?php $customerEmail = $o['user_email'] ?: ($o['email'] ?? ''); ?>
            <td><?= e($o['order_number']) ?></td><td><?= e($customerName) ?><?php if ($customerEmail): ?> (<?= e($customerEmail) ?>)<?php endif; ?></td>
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
            <td>$<?= number_format((float)$o['total_amount'], 2) ?></td><td><?= e($o['status']) ?></td>
            <td><?= !empty($o['cancellation_reason']) ? e($o['cancellation_reason']) : '-' ?></td>
            <td><form method="post" class="admin-order-status-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="order_id" value="<?= e($o['id']) ?>"><select name="status"><?php foreach (['pending','processing','shipped','delivered','cancelled'] as $st): ?><option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option><?php endforeach; ?></select><button class="btn" type="submit">Save</button></form></td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
