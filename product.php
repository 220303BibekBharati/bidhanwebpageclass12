<?php
require_once __DIR__ . '/includes/init.php';
$id = trim($_GET['id'] ?? '');
$stmt = $db->prepare('SELECT p.*, c.name category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? LIMIT 1');
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { set_flash('error', 'Product not found.'); redirect_to('index.php'); }
$ratingStmt = $db->prepare('SELECT ROUND(AVG(rating), 1) avg_rating, COUNT(*) total_reviews FROM product_reviews WHERE product_id = ?');
$ratingStmt->execute([$id]);
$ratingInfo = $ratingStmt->fetch() ?: ['avg_rating' => null, 'total_reviews' => 0];
$distributionStmt = $db->prepare('SELECT rating, COUNT(*) total FROM product_reviews WHERE product_id = ? GROUP BY rating');
$distributionStmt->execute([$id]);
$distributionRows = $distributionStmt->fetchAll();
$ratingDistribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
foreach ($distributionRows as $distRow) {
    $r = (int)$distRow['rating'];
    if (isset($ratingDistribution[$r])) {
        $ratingDistribution[$r] = (int)$distRow['total'];
    }
}
$reviewsStmt = $db->prepare('
    SELECT r.rating, r.review_title, r.review_text, r.would_recommend, r.created_at, u.full_name
    FROM product_reviews r
    JOIN users u ON u.id = r.user_id
    WHERE r.product_id = ?
    ORDER BY r.created_at DESC
');
$reviewsStmt->execute([$id]);
$reviews = $reviewsStmt->fetchAll();
$viewer = current_user($db);
$page_title = $p['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="card product-detail-card">
    <img class="product-detail-image" src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" loading="eager" decoding="async">
    <div class="body">
        <span class="badge"><?= e($p['category_name']) ?></span>
        <h2><?= e($p['name']) ?></h2>
        <p><?= e($p['description']) ?></p>
        <p class="price">$<?= number_format((float)$p['price'], 2) ?></p>
        <p class="rating-summary">
            <?php if ($ratingInfo['total_reviews'] > 0): ?>
                Rating: <strong><?= e((string)$ratingInfo['avg_rating']) ?>/5</strong> (<?= e((string)$ratingInfo['total_reviews']) ?> reviews)
            <?php else: ?>
                Rating: <strong>No reviews yet</strong>
            <?php endif; ?>
        </p>
        <form method="post" action="<?= e(base_url('add_to_cart.php')) ?>">
            <input type="hidden" name="product_id" value="<?= e($p['id']) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="number" name="quantity" value="1" min="1" max="10">
            <button class="btn" type="submit">Add to Cart</button>
        </form>
    </div>
</div>

<section class="review-section">
    <div class="review-header">
        <h3>Customer Reviews & Ratings</h3>
        <?php if ($ratingInfo['total_reviews'] > 0): ?>
            <p class="review-header-meta"><?= e((string)$ratingInfo['total_reviews']) ?> verified reviews</p>
        <?php endif; ?>
    </div>

    <div class="rating-overview">
        <div class="rating-score-box">
            <p class="score"><?= $ratingInfo['total_reviews'] > 0 ? e((string)$ratingInfo['avg_rating']) : '0.0' ?></p>
            <p class="stars"><?= str_repeat('★', (int)round((float)($ratingInfo['avg_rating'] ?? 0))) ?><span><?= str_repeat('☆', 5 - (int)round((float)($ratingInfo['avg_rating'] ?? 0))) ?></span></p>
            <p class="sub">Average rating</p>
        </div>
        <div class="rating-bars">
            <?php for ($r = 5; $r >= 1; $r--): ?>
                <?php $percent = $ratingInfo['total_reviews'] > 0 ? (($ratingDistribution[$r] / (int)$ratingInfo['total_reviews']) * 100) : 0; ?>
                <div class="bar-row">
                    <span class="label"><?= $r ?>★</span>
                    <div class="bar-track"><span class="bar-fill" style="width: <?= number_format($percent, 2) ?>%;"></span></div>
                    <span class="count"><?= $ratingDistribution[$r] ?></span>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <?php if ($viewer): ?>
        <form class="card-form review-form" method="post" action="<?= e(base_url('submit_review.php')) ?>">
            <input type="hidden" name="product_id" value="<?= e($p['id']) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Overall rating</label>
            <div class="star-input">
                <input id="star5" type="radio" name="rating" value="5" required><label for="star5" title="5 stars">★</label>
                <input id="star4" type="radio" name="rating" value="4"><label for="star4" title="4 stars">★</label>
                <input id="star3" type="radio" name="rating" value="3"><label for="star3" title="3 stars">★</label>
                <input id="star2" type="radio" name="rating" value="2"><label for="star2" title="2 stars">★</label>
                <input id="star1" type="radio" name="rating" value="1"><label for="star1" title="1 star">★</label>
            </div>
            <input type="text" name="review_title" maxlength="160" placeholder="Review title (optional)">
            <textarea name="review_text" rows="4" placeholder="Write your review..." required></textarea>
            <div class="recommend-wrap">
                <span>Would you recommend this product?</span>
                <label><input type="radio" name="would_recommend" value="1"> Yes</label>
                <label><input type="radio" name="would_recommend" value="0"> No</label>
            </div>
            <button class="btn" type="submit">Submit Review</button>
        </form>
    <?php else: ?>
        <p><a href="<?= e(base_url('login.php')) ?>">Login</a> to add your review.</p>
    <?php endif; ?>

    <div class="review-list">
        <?php if (!$reviews): ?>
            <p class="empty-state">No reviews yet for this product.</p>
        <?php else: ?>
            <?php foreach ($reviews as $r): ?>
                <article class="review-card">
                    <p class="review-head"><strong><?= e($r['full_name']) ?></strong> <span><?= str_repeat('★', (int)$r['rating']) ?></span></p>
                    <?php if (!empty($r['review_title'])): ?><h4 class="review-title"><?= e($r['review_title']) ?></h4><?php endif; ?>
                    <p><?= e($r['review_text']) ?></p>
                    <?php if ($r['would_recommend'] !== null): ?>
                        <p class="recommend-badge <?= (int)$r['would_recommend'] === 1 ? 'yes' : 'no' ?>">
                            <?= (int)$r['would_recommend'] === 1 ? 'Recommends this product' : 'Does not recommend' ?>
                        </p>
                    <?php endif; ?>
                    <small><?= e(date('M d, Y', strtotime($r['created_at']))) ?></small>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
