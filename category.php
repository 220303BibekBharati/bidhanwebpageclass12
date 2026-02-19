<?php
require_once __DIR__ . '/includes/init.php';
$id = trim($_GET['id'] ?? '');
$brand = trim($_GET['brand'] ?? '');
$stmt = $db->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$cat = $stmt->fetch();
if (!$cat) { set_flash('error', 'Category not found.'); redirect_to('index.php'); }

if ($brand !== '') {
    $pstmt = $db->prepare('SELECT * FROM products WHERE category_id = ? AND LOWER(brand) = LOWER(?) ORDER BY created_at DESC');
    $pstmt->execute([$id, $brand]);
} else {
    $pstmt = $db->prepare('SELECT * FROM products WHERE category_id = ? ORDER BY created_at DESC');
    $pstmt->execute([$id]);
}
$products = $pstmt->fetchAll();
$page_title = $brand !== '' ? ($cat['name'] . ' - ' . $brand) : $cat['name'];
require __DIR__ . '/includes/header.php';
?>
<h2><?= e($cat['name']) ?><?= $brand !== '' ? ' - ' . e($brand) : '' ?></h2>
<p><?= e($cat['description']) ?></p>
<div class="grid products">
<?php foreach ($products as $p): ?>
    <div class="card"><img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" loading="lazy" decoding="async"><div class="body"><h3><?= e($p['name']) ?></h3><p class="price">$<?= number_format((float)$p['price'], 2) ?></p><a class="btn" href="<?= e(base_url('product.php?id=' . urlencode($p['id']))) ?>">View Product</a></div></div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
