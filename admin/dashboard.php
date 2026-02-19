<?php
require_once __DIR__ . '/_auth.php';

$page_title = 'Admin Dashboard';
$counts = [
    'users' => (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'products' => (int)$db->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders' => (int)$db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'categories' => (int)$db->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
];
$pendingOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','processing')")->fetchColumn();
$recentOrders = $db->query('SELECT o.order_number, o.total_amount, o.status, o.created_at, u.full_name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 6')->fetchAll();

require __DIR__ . '/includes/admin_header.php';
?>
<section class="admin-shell">
    <section class="admin-hero-v2">
        <div>
            <p class="admin-kicker">Operations Hub</p>
            <h1>Bidhan eStore Admin</h1>
            <p>Monitor user growth, catalog size, and live order flow from a single dashboard.</p>
        </div>
        <div class="admin-hero-meta">
            <p>Open Orders</p>
            <strong><?= $pendingOrders ?></strong>
        </div>
    </section>

    <section class="admin-kpi-grid">
        <article class="admin-kpi-card users">
            <p>Registered Users</p>
            <h3><?= $counts['users'] ?></h3>
        </article>
        <article class="admin-kpi-card products">
            <p>Items In Store</p>
            <h3><?= $counts['products'] ?></h3>
        </article>
        <article class="admin-kpi-card categories">
            <p>Total Categories</p>
            <h3><?= $counts['categories'] ?></h3>
        </article>
        <article class="admin-kpi-card orders">
            <p>Total Orders</p>
            <h3><?= $counts['orders'] ?></h3>
        </article>
    </section>

    <section class="admin-main-grid">
        <section class="admin-panel">
            <header class="admin-panel-head">
                <h2>Quick Actions</h2>
                <span>Manage store workflows</span>
            </header>
            <div class="admin-action-grid">
                <a class="admin-action" href="<?= e(base_url('admin/categories.php')) ?>">
                    <h3>Categories</h3>
                    <p>Create or remove product categories.</p>
                </a>
                <a class="admin-action" href="<?= e(base_url('admin/products.php')) ?>">
                    <h3>Products</h3>
                    <p>Add new items with image, price, and stock details.</p>
                </a>
                <a class="admin-action" href="<?= e(base_url('admin/orders.php')) ?>">
                    <h3>Orders</h3>
                    <p>Update delivery status and track customer orders.</p>
                </a>
                <a class="admin-action" href="<?= e(base_url('admin/feedback.php')) ?>">
                    <h3>Feedback</h3>
                    <p>Review customer suggestions and service feedback.</p>
                </a>
            </div>
        </section>

        <section class="admin-panel">
            <header class="admin-panel-head">
                <h2>Recent Orders</h2>
                <span>Latest 6 records</span>
            </header>
            <?php if (!$recentOrders): ?>
                <p class="admin-empty">No orders yet.</p>
            <?php else: ?>
                <div class="admin-order-list">
                    <?php foreach ($recentOrders as $order): ?>
                        <div class="admin-order-item">
                            <div>
                                <p class="num"><?= e($order['order_number']) ?></p>
                                <p class="meta"><?= e($order['full_name']) ?> • <?= e(date('M d, Y', strtotime($order['created_at']))) ?></p>
                            </div>
                            <div class="right">
                                <p class="amount">$<?= number_format((float)$order['total_amount'], 2) ?></p>
                                <span class="status <?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </section>
</section>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
