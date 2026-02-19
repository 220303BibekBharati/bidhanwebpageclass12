<?php
require_once __DIR__ . '/includes/init.php';

$page_title = 'Bidhan eStore - Home';
$selectedCategory = strtolower(trim($_GET['category'] ?? 'all'));
$allowedTabs = ['all', 'laptops', 'mobiles', 'tv', 'others'];
if (!in_array($selectedCategory, $allowedTabs, true)) {
    $selectedCategory = 'all';
}

$categories = get_categories($db);
$groupedCategoryIds = [
    'laptops' => [],
    'mobiles' => [],
    'tv' => [],
    'others' => [],
];

foreach ($categories as $cat) {
    $name = strtolower(trim($cat['name']));
    if (strpos($name, 'laptop') !== false) {
        $groupedCategoryIds['laptops'][] = $cat['id'];
    } elseif (strpos($name, 'mobile') !== false || strpos($name, 'phone') !== false) {
        $groupedCategoryIds['mobiles'][] = $cat['id'];
    } elseif ($name === 'tv' || strpos($name, 'tv') !== false || strpos($name, 'television') !== false) {
        $groupedCategoryIds['tv'][] = $cat['id'];
    } else {
        $groupedCategoryIds['others'][] = $cat['id'];
    }
}

$sql = 'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id';
$params = [];

if ($selectedCategory !== 'all') {
    $ids = $groupedCategoryIds[$selectedCategory] ?? [];
    if (!$ids) {
        $products = [];
    } else {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql .= " WHERE p.category_id IN ($placeholders)";
        $params = $ids;
    }
}

if (!isset($products)) {
    $sql .= ' ORDER BY p.is_featured DESC, p.created_at DESC LIMIT 24';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
}

$tabLabels = [
    'all' => 'All',
    'laptops' => 'Laptops',
    'mobiles' => 'Mobiles',
    'tv' => 'TV',
    'others' => 'Others',
];
$viewer = current_user($db);
$heroSlides = [
    [
        'left' => 'Bidhan Pods Pro 3',
        'right' => 'Available now.',
        'image' => 'https://images.unsplash.com/photo-1588423771073-b8903fbb85b5?w=2400&q=90',
        'alt' => 'Premium wireless earbuds',
    ],
    [
        'left' => 'iPhone 17 Pro Max',
        'right' => 'Pre-order today.',
        'image' => 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=2400&q=90',
        'alt' => 'Latest smartphone',
    ],
    [
        'left' => 'TitanBook i9',
        'right' => 'Power for creators.',
        'image' => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=2400&q=90',
        'alt' => 'High performance laptop',
    ],
    [
        'left' => 'Cinema OLED 65',
        'right' => 'Ultra HD visuals.',
        'image' => 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=2400&q=90',
        'alt' => 'Large smart TV display',
    ],
    [
        'left' => 'Smart Noise Buds',
        'right' => 'Pure sound clarity.',
        'image' => 'https://images.unsplash.com/photo-1572569511254-d8f925fe2cbb?w=2400&q=90',
        'alt' => 'Wireless earbud product shot',
    ],
];

require __DIR__ . '/includes/header.php';
?>
<section class="evo-hero">
    <div class="evo-hero-slider" data-hero-slider>
        <?php foreach ($heroSlides as $idx => $slide): ?>
            <article class="evo-slide <?= $idx === 0 ? 'active' : '' ?>" data-slide>
                <div class="evo-hero-inner">
                    <p class="left-copy"><?= e($slide['left']) ?></p>
                    <img src="<?= e($slide['image']) ?>" alt="<?= e($slide['alt']) ?>" loading="<?= $idx === 0 ? 'eager' : 'lazy' ?>" decoding="async">
                    <p class="right-copy"><?= e($slide['right']) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="evo-dots">
        <?php foreach ($heroSlides as $idx => $_): ?>
            <span class="<?= $idx === 0 ? 'active' : '' ?>" data-dot="<?= $idx ?>" aria-label="Slide <?= $idx + 1 ?>"></span>
        <?php endforeach; ?>
    </div>
</section>

<section id="catalog" class="catalog-shell">
    <div class="catalog-head">
        <h2>Browse Products</h2>
        <p>Choose a category to filter instantly.</p>
    </div>

    <div class="cat-tabs">
        <?php foreach ($tabLabels as $tabKey => $tabLabel): ?>
            <a class="cat-pill <?= $selectedCategory === $tabKey ? 'active' : '' ?>" href="<?= e(base_url('index.php?category=' . urlencode($tabKey))) ?>"><?= e($tabLabel) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$products): ?>
        <div class="empty-state">No products found in this category.</div>
    <?php else: ?>
        <div class="grid products">
            <?php foreach ($products as $p): ?>
                <div class="card">
                    <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" loading="lazy" decoding="async">
                    <div class="body">
                        <span class="badge"><?= e($p['category_name']) ?></span>
                        <h3><?= e($p['name']) ?></h3>
                        <p class="price">$<?= number_format((float)$p['price'], 2) ?></p>
                        <a class="btn" href="<?= e(base_url('product.php?id=' . urlencode($p['id']))) ?>">View Product</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section id="feedback" class="feedback-section">
    <div class="catalog-head">
        <h2>Customer Feedback</h2>
        <p>Share your experience with Bidhan eStore.</p>
    </div>
    <form class="card-form feedback-form" method="post" action="<?= e(base_url('submit_feedback.php')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="text" name="name" placeholder="Your name" value="<?= e($viewer['full_name'] ?? '') ?>" required>
        <input type="email" name="email" placeholder="Your email" value="<?= e($viewer['email'] ?? '') ?>" required>
        <textarea name="message" rows="4" placeholder="Write your feedback..." required></textarea>
        <button class="btn" type="submit">Send Feedback</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
