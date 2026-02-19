<?php
if (!isset($page_title)) {
    $page_title = 'Admin Panel';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Admin</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>">
</head>
<body>
<header class="admin-topbar">
    <div class="admin-wrap admin-nav">
        <a class="admin-brand" href="<?= e(base_url('admin/dashboard.php')) ?>">
            <span class="dot"></span>
            <span>Bidhan Admin</span>
        </a>
        <nav>
            <a href="<?= e(base_url('admin/dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(base_url('admin/categories.php')) ?>">Categories</a>
            <a href="<?= e(base_url('admin/products.php')) ?>">Products</a>
            <a href="<?= e(base_url('admin/orders.php')) ?>">Orders</a>
            <a href="<?= e(base_url('admin/feedback.php')) ?>">Feedback</a>
            <a href="<?= e(base_url('index.php')) ?>">Storefront</a>
            <a href="<?= e(base_url('logout.php')) ?>">Logout</a>
        </nav>
    </div>
</header>
<main class="admin-wrap">
<?php if ($msg = get_flash('success')): ?><p class="flash ok"><?= e($msg) ?></p><?php endif; ?>
<?php if ($msg = get_flash('error')): ?><p class="flash bad"><?= e($msg) ?></p><?php endif; ?>
