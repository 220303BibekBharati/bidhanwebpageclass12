<?php
require_once __DIR__ . '/includes/init.php';

$page_title = 'Search Products';
$q = trim($_GET['q'] ?? '');
$results = [];

if ($q !== '') {
    $sql = '
        SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.name LIKE ?
           OR COALESCE(p.brand, "") LIKE ?
           OR p.description LIKE ?
           OR c.name LIKE ?
        ORDER BY p.is_featured DESC, p.created_at DESC
        LIMIT 60
    ';
    $stmt = $db->prepare($sql);
    $term = '%' . $q . '%';
    $stmt->execute([$term, $term, $term, $term]);
    $results = $stmt->fetchAll();
}

require __DIR__ . '/includes/header.php';
?>
<section class="search-shell">
    <div class="catalog-head">
        <h2>Search Results</h2>
        <?php if ($q !== ''): ?>
            <p><?= count($results) ?> item(s) found for "<strong><?= e($q) ?></strong>"</p>
        <?php else: ?>
            <p>Type a keyword in the search box to find matching products.</p>
        <?php endif; ?>
    </div>

    <?php if ($q === ''): ?>
        <div class="empty-state">Try searching by product name, brand, or category. Example: iPhone, Samsung, Lenovo, TV.</div>
    <?php elseif (!$results): ?>
        <div class="empty-state">No products matched your search. Try a different keyword.</div>
    <?php else: ?>
        <div class="grid products">
            <?php foreach ($results as $p): ?>
                <div class="card">
                    <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" loading="lazy" decoding="async">
                    <div class="body">
                        <span class="badge"><?= e($p['category_name']) ?><?= !empty($p['brand']) ? ' • ' . e($p['brand']) : '' ?></span>
                        <h3><?= e($p['name']) ?></h3>
                        <p class="price">$<?= number_format((float)$p['price'], 2) ?></p>
                        <a class="btn" href="<?= e(base_url('product.php?id=' . urlencode($p['id']))) ?>">View Product</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
