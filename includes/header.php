<?php
if (!isset($page_title)) {
    $page_title = APP_NAME;
}
$user = current_user($db);
$categoryRows = get_categories($db);
$categoryMap = [];
foreach ($categoryRows as $row) {
    $categoryMap[strtolower(trim((string)$row['name']))] = (string)$row['id'];
}
$findCategoryLink = function (array $keywords, string $fallbackQuery) use ($categoryRows, $categoryMap): string {
    foreach ($keywords as $keyword) {
        $exact = strtolower($keyword);
        if (isset($categoryMap[$exact])) {
            return base_url('category.php?id=' . urlencode($categoryMap[$exact]));
        }
    }
    foreach ($categoryRows as $row) {
        $name = strtolower((string)$row['name']);
        foreach ($keywords as $keyword) {
            if (strpos($name, strtolower($keyword)) !== false) {
                return base_url('category.php?id=' . urlencode((string)$row['id']));
            }
        }
    }
    return base_url('index.php?category=' . urlencode($fallbackQuery));
};
$mobilesLink = $findCategoryLink(['mobiles', 'mobile', 'phones', 'phone'], 'mobiles');
$laptopsLink = $findCategoryLink(['laptops', 'laptop', 'notebook'], 'laptops');
$tvLink = $findCategoryLink(['tvs', 'tv', 'television'], 'tv');
$othersLink = $findCategoryLink(['electronics', 'others', 'accessories'], 'others');
$buildBrandLink = function (string $categoryLink, string $brand): string {
    return $categoryLink . (strpos($categoryLink, '?') !== false ? '&' : '?') . 'brand=' . urlencode($brand);
};
$mobilesIphoneLink = $buildBrandLink($mobilesLink, 'iPhone');
$mobilesSamsungLink = $buildBrandLink($mobilesLink, 'Samsung');
$mobilesOneplusLink = $buildBrandLink($mobilesLink, 'OnePlus');
$laptopLenovoLink = $buildBrandLink($laptopsLink, 'Lenovo');
$laptopMacbookLink = $buildBrandLink($laptopsLink, 'MacBook');
$laptopHpLink = $buildBrandLink($laptopsLink, 'HP');
$laptopDellLink = $buildBrandLink($laptopsLink, 'Dell');
$tvSonyLink = $buildBrandLink($tvLink, 'Sony');
$tvSamsungLink = $buildBrandLink($tvLink, 'Samsung');
$tvLgLink = $buildBrandLink($tvLink, 'LG');
$otherAudioLink = $buildBrandLink($othersLink, 'Audio');
$otherAccessoriesLink = $buildBrandLink($othersLink, 'Accessories');
$otherWearablesLink = $buildBrandLink($othersLink, 'Wearables');
$searchQuery = trim($_GET['q'] ?? '');
$assetVersion = (string) @filemtime(__DIR__ . '/../assets/css/style.css');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=' . urlencode($assetVersion))) ?>">
</head>
<body>
<div class="evo-strip"></div>
<header class="topbar evo-topbar">
    <div class="wrap evo-header">
        <a class="evo-logo" href="<?= e(base_url('index.php')) ?>">
            <span class="brand">BidhanStore</span>
            <span class="sub">Premium Electronics</span>
        </a>

        <button class="evo-hamburger" type="button" data-menu-toggle aria-label="Open menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <div class="evo-menu-panel" data-menu-panel>
            <nav class="evo-center-nav">
                <div class="menu-item">
                    <a href="<?= e($mobilesLink) ?>">Mobiles</a>
                    <div class="submenu">
                        <a href="<?= e($mobilesIphoneLink) ?>">iPhone</a>
                        <a href="<?= e($mobilesSamsungLink) ?>">Samsung</a>
                        <a href="<?= e($mobilesOneplusLink) ?>">OnePlus</a>
                    </div>
                </div>
                <div class="menu-item">
                    <a href="<?= e($laptopsLink) ?>">Laptops</a>
                    <div class="submenu">
                        <a href="<?= e($laptopLenovoLink) ?>">Lenovo</a>
                        <a href="<?= e($laptopMacbookLink) ?>">MacBook</a>
                        <a href="<?= e($laptopHpLink) ?>">HP</a>
                        <a href="<?= e($laptopDellLink) ?>">Dell</a>
                    </div>
                </div>
                <div class="menu-item">
                    <a href="<?= e($tvLink) ?>">TV</a>
                    <div class="submenu">
                        <a href="<?= e($tvSonyLink) ?>">Sony</a>
                        <a href="<?= e($tvSamsungLink) ?>">Samsung</a>
                        <a href="<?= e($tvLgLink) ?>">LG</a>
                    </div>
                </div>
                <div class="menu-item">
                    <a href="<?= e($othersLink) ?>">Others</a>
                    <div class="submenu">
                        <a href="<?= e($otherAudioLink) ?>">Audio</a>
                        <a href="<?= e($otherAccessoriesLink) ?>">Accessories</a>
                        <a href="<?= e($otherWearablesLink) ?>">Wearables</a>
                    </div>
                </div>
            </nav>

            <div class="evo-actions">
                <form class="evo-search-form evo-search-collapsed" data-search-form method="get" action="<?= e(base_url('search.php')) ?>">
                    <button type="button" class="search-toggle" data-search-toggle aria-label="Open search">
                        <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="M20 20L16.7 16.7"></path>
                        </svg>
                    </button>
                    <div class="search-input-wrap">
                        <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="Search products..." aria-label="Search products">
                    </div>
                    <button type="submit" class="search-submit" aria-label="Search">
                        <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="M20 20L16.7 16.7"></path>
                        </svg>
                    </button>
                </form>
                <a href="<?= e(base_url('cart.php')) ?>" title="Cart">
                    <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M7 9h10l-1 10H8L7 9z"></path>
                        <path d="M9 9V7a3 3 0 0 1 6 0v2"></path>
                    </svg>
                    <?= cart_count() ?>
                </a>
                <?php if ($user): ?>
                    <a href="<?= e(base_url('orders.php')) ?>">My Orders</a>
                    <a href="<?= e(base_url('logout.php')) ?>">Logout</a>
                <?php else: ?>
                    <a href="<?= e(base_url('login.php')) ?>">Login</a>
                    <a href="<?= e(base_url('register.php')) ?>">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
<div class="evo-menu-backdrop" data-menu-backdrop></div>
<main class="wrap">
<?php if ($msg = get_flash('success')): ?><p class="flash ok"><?= e($msg) ?></p><?php endif; ?>
<?php if ($msg = get_flash('error')): ?><p class="flash bad"><?= e($msg) ?></p><?php endif; ?>

