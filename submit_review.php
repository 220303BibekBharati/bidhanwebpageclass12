<?php
require_once __DIR__ . '/includes/init.php';
require_login($db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('index.php');
}

$productId = trim($_POST['product_id'] ?? '');
ensure_csrf_or_redirect('product.php?id=' . urlencode($productId));
$rating = (int)($_POST['rating'] ?? 0);
$reviewTitle = trim($_POST['review_title'] ?? '');
$reviewText = trim($_POST['review_text'] ?? '');
$wouldRecommendRaw = $_POST['would_recommend'] ?? '';
$wouldRecommend = null;
if ($wouldRecommendRaw === '1') {
    $wouldRecommend = 1;
} elseif ($wouldRecommendRaw === '0') {
    $wouldRecommend = 0;
}

if ($productId === '' || $rating < 1 || $rating > 5 || $reviewText === '') {
    set_flash('error', 'Rating and review text are required.');
    redirect_to('product.php?id=' . urlencode($productId));
}

$productCheck = $db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$productCheck->execute([$productId]);
if (!$productCheck->fetch()) {
    set_flash('error', 'Product not found.');
    redirect_to('index.php');
}

$user = current_user($db);
$insert = $db->prepare('
    INSERT INTO product_reviews (id, product_id, user_id, rating, review_title, review_text, would_recommend, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
');
$insert->execute([uuid_v4(), $productId, $user['id'], $rating, $reviewTitle, $reviewText, $wouldRecommend]);

set_flash('success', 'Thanks! Your review has been submitted.');
redirect_to('product.php?id=' . urlencode($productId));
