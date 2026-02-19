<?php
require_once __DIR__ . '/app.php';

function get_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = '127.0.0.1';
    $dbName = 'bidhanstore';
    $user = 'bidhan_user';
    $pass = 'StrongPass123!';

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO("mysql:host={$host};dbname={$dbName};charset=utf8mb4", $user, $pass, $options);
        ensure_schema($pdo);
        return $pdo;
    } catch (PDOException $e) {
        $errorInfo = $e->errorInfo;
        $isUnknownDb = isset($errorInfo[1]) && (int)$errorInfo[1] === 1049;

        if (!$isUnknownDb) {
            throw $e;
        }
    }

    $serverPdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, $options);
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $pdo = new PDO("mysql:host={$host};dbname={$dbName};charset=utf8mb4", $user, $pass, $options);
    ensure_schema($pdo);
    return $pdo;
}

function ensure_schema(PDO $pdo): void {
    static $bootstrapped = false;
    if ($bootstrapped) {
        return;
    }
    $bootstrapped = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id CHAR(36) PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('user','admin') NOT NULL DEFAULT 'user',
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id CHAR(36) PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            description VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id CHAR(36) PRIMARY KEY,
            category_id CHAR(36) NOT NULL,
            brand VARCHAR(80) DEFAULT NULL,
            name VARCHAR(190) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            image_url VARCHAR(500) DEFAULT NULL,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensure_product_columns($pdo);
    backfill_product_brands($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id CHAR(36) PRIMARY KEY,
            order_number VARCHAR(40) NOT NULL UNIQUE,
            user_id CHAR(36) NOT NULL,
            user_name VARCHAR(120) DEFAULT NULL,
            user_email VARCHAR(190) DEFAULT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            total_items INT NOT NULL DEFAULT 0,
            items_summary TEXT,
            status ENUM('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
            cancellation_reason TEXT,
            cancelled_at DATETIME DEFAULT NULL,
            shipping_address TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensure_order_columns($pdo);
    backfill_order_snapshots($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_items (
            id CHAR(36) PRIMARY KEY,
            order_id CHAR(36) NOT NULL,
            product_id CHAR(36) NOT NULL,
            product_name VARCHAR(190) DEFAULT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            created_at DATETIME NOT NULL,
            CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensure_order_item_columns($pdo);
    backfill_order_item_names($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS password_resets (
            id CHAR(36) PRIMARY KEY,
            user_id CHAR(36) NOT NULL,
            token VARCHAR(128) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS product_reviews (
            id CHAR(36) PRIMARY KEY,
            product_id CHAR(36) NOT NULL,
            user_id CHAR(36) NOT NULL,
            rating TINYINT NOT NULL,
            review_title VARCHAR(160) DEFAULT NULL,
            review_text TEXT NOT NULL,
            would_recommend TINYINT(1) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            CONSTRAINT fk_product_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensure_product_review_columns($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS customer_feedback (
            id CHAR(36) PRIMARY KEY,
            user_id CHAR(36) DEFAULT NULL,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            CONSTRAINT fk_customer_feedback_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $count = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    if ($count === 0) {
        $pdo->exec("
            INSERT INTO categories (id, name, description, created_at) VALUES
            ('9f180eb7-8e2c-42ec-b67a-7f31cd8e4761', 'Mobiles', 'Smartphones and accessories', NOW()),
            ('53db3228-e39a-4218-b79e-18faf5f36e44', 'Laptops', 'Performance and ultrabooks', NOW()),
            ('01ced638-c8a4-4166-98f6-a7226451cbaf', 'TVs', 'Smart TVs and displays', NOW()),
            ('72415c33-8f03-4478-b56d-86e9f8f2a983', 'Electronics', 'Audio, wearables, and gadgets', NOW())
        ");
    }

    $pcount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    if ($pcount === 0) {
        $pdo->exec("
            INSERT INTO products (id, category_id, name, description, price, image_url, is_featured, created_at) VALUES
            ('5e5f9cb1-58f2-4b54-b59e-523f86695f84', '9f180eb7-8e2c-42ec-b67a-7f31cd8e4761', 'Galaxy Pro Max', 'Flagship 5G smartphone', 999.00, 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=800', 1, NOW()),
            ('f27ff8b5-e251-4bd5-98c6-e4afec55f122', '53db3228-e39a-4218-b79e-18faf5f36e44', 'ZenBook Air 14', 'Lightweight laptop for creators', 1299.00, 'https://images.unsplash.com/photo-1517336714739-489689fd1ca8?w=800', 1, NOW()),
            ('f3a95745-8a9b-40ec-bf95-f6dd4d72f851', '01ced638-c8a4-4166-98f6-a7226451cbaf', 'Vision 55\" 4K TV', 'Ultra HD smart television', 749.00, 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=800', 1, NOW()),
            ('67a6098d-7c88-42e6-9bc3-0f0638fc4d4e', '72415c33-8f03-4478-b56d-86e9f8f2a983', 'Smart Noise Buds', 'Wireless ANC earbuds', 149.00, 'https://images.unsplash.com/photo-1585386959984-a4155224a1ad?w=800', 1, NOW())
        ");
    }

    seed_requested_catalog($pdo);
}

function db_uuid_v4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function category_id_like(PDO $pdo, array $keywords, string $fallbackId): string {
    $rows = $pdo->query("SELECT id, name FROM categories")->fetchAll();
    foreach ($rows as $row) {
        $name = strtolower((string)$row['name']);
        foreach ($keywords as $keyword) {
            if (strpos($name, strtolower($keyword)) !== false) {
                return (string)$row['id'];
            }
        }
    }
    return $fallbackId;
}

function upsert_catalog_product(PDO $pdo, string $categoryId, string $name, string $description, float $price, string $imageUrl, int $featured, ?string $brand = null): void {
    $exists = $pdo->prepare("SELECT id FROM products WHERE name = ? LIMIT 1");
    $exists->execute([$name]);
    if ($exists->fetch()) {
        return;
    }

    $insert = $pdo->prepare("
        INSERT INTO products (id, category_id, brand, name, description, price, image_url, is_featured, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $insert->execute([db_uuid_v4(), $categoryId, $brand, $name, $description, $price, $imageUrl, $featured]);
}

function seed_requested_catalog(PDO $pdo): void {
    $mobileCategoryId = category_id_like($pdo, ['mobile', 'phone'], '9f180eb7-8e2c-42ec-b67a-7f31cd8e4761');
    $laptopCategoryId = category_id_like($pdo, ['laptop', 'notebook'], '53db3228-e39a-4218-b79e-18faf5f36e44');
    $tvCategoryId = category_id_like($pdo, ['tv', 'television'], '01ced638-c8a4-4166-98f6-a7226451cbaf');
    $otherCategoryId = category_id_like($pdo, ['electronics', 'other', 'accessories'], '72415c33-8f03-4478-b56d-86e9f8f2a983');

    upsert_catalog_product(
        $pdo,
        $mobileCategoryId,
        'iPhone 15 Pro Max',
        'A17 Pro chipset, 6.7-inch Super Retina XDR OLED, 8GB RAM, 256GB storage, 48MP triple camera, USB-C, iOS.',
        1199.00,
        'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=1920',
        1,
        'iPhone'
    );

    upsert_catalog_product(
        $pdo,
        $mobileCategoryId,
        'iPhone 16 Pro Max',
        'A18 Pro chipset, 6.9-inch Super Retina XDR OLED, 8GB RAM, 256GB storage, advanced AI camera system, titanium build.',
        1299.00,
        'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=1920',
        1,
        'iPhone'
    );

    upsert_catalog_product(
        $pdo,
        $mobileCategoryId,
        'iPhone 17 Pro Max',
        'Next-gen A19 class performance, 6.9-inch OLED ProMotion display, 12GB RAM, 512GB storage, pro video and battery optimization.',
        1399.00,
        'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=1920',
        1,
        'iPhone'
    );

    upsert_catalog_product(
        $pdo,
        $laptopCategoryId,
        'TitanBook i9 Creator 16',
        'Intel Core i9, 32GB DDR5 RAM, 1TB NVMe SSD, 16-inch FHD IPS 1920x1080, RTX graphics, backlit keyboard.',
        1999.00,
        'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=1920',
        1,
        'Intel'
    );

    upsert_catalog_product(
        $pdo,
        $laptopCategoryId,
        'TitanBook i7 Performance 15',
        'Intel Core i7, 16GB RAM, 1TB SSD, 15.6-inch FHD display 1920x1080, Wi-Fi 6, all-day battery.',
        1499.00,
        'https://images.unsplash.com/photo-1593642702821-c8da6771f0c6?w=1920',
        1,
        'Intel'
    );

    upsert_catalog_product(
        $pdo,
        $laptopCategoryId,
        'TitanBook i5 Everyday 14',
        'Intel Core i5, 16GB RAM, 512GB SSD, 14-inch FHD anti-glare panel 1920x1080, lightweight productivity design.',
        1099.00,
        'https://images.unsplash.com/photo-1517336714739-489689fd1ca8?w=1920',
        1,
        'Intel'
    );

    upsert_catalog_product(
        $pdo,
        $laptopCategoryId,
        'Ryzen 9 UltraBook Pro 16',
        'AMD Ryzen 9 processor, 32GB RAM, 1TB PCIe SSD, 16-inch FHD 1920x1080 display, creator-grade thermals and performance.',
        1799.00,
        'https://images.unsplash.com/photo-1484788984921-03950022c9ef?w=1920',
        1,
        'Ryzen'
    );

    // Mobiles: Samsung (2), OnePlus (2)
    upsert_catalog_product($pdo, $mobileCategoryId, 'Samsung Galaxy S25 Ultra', '6.8-inch Dynamic AMOLED, Snapdragon class flagship, 12GB RAM, 256GB storage, pro camera zoom.', 1299.00, 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=1920', 1, 'Samsung');
    upsert_catalog_product($pdo, $mobileCategoryId, 'Samsung Galaxy A75 5G', '6.7-inch AMOLED, 8GB RAM, 256GB storage, OIS camera, all-day battery.', 699.00, 'https://images.unsplash.com/photo-1616348436168-de43ad0db179?w=1920', 0, 'Samsung');
    upsert_catalog_product($pdo, $mobileCategoryId, 'OnePlus 13 Pro', '120Hz AMOLED display, 12GB RAM, 256GB UFS storage, fast charging, flagship camera system.', 949.00, 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=1920', 1, 'OnePlus');
    upsert_catalog_product($pdo, $mobileCategoryId, 'OnePlus Nord 5', 'Smooth OLED panel, 8GB RAM, 128GB storage, 5G ready with clean UI experience.', 499.00, 'https://images.unsplash.com/photo-1585060544812-6b45742d762f?w=1920', 0, 'OnePlus');

    // Laptops: Lenovo (2), MacBook (2), HP (2), Dell (2)
    upsert_catalog_product($pdo, $laptopCategoryId, 'Lenovo Legion Pro 16', 'Intel Core i9, 32GB RAM, 1TB SSD, RTX graphics, 16-inch high refresh display.', 1899.00, 'https://images.unsplash.com/photo-1603302576837-37561b2e2302?w=1920', 1, 'Lenovo');
    upsert_catalog_product($pdo, $laptopCategoryId, 'Lenovo ThinkPad X1 Carbon', 'Business ultrabook, Intel Core i7, 16GB RAM, 1TB SSD, lightweight premium build.', 1699.00, 'https://images.unsplash.com/photo-1611078489935-0cb964de46d6?w=1920', 0, 'Lenovo');
    upsert_catalog_product($pdo, $laptopCategoryId, 'MacBook Pro 16 M4', 'Apple silicon performance, 16-inch Liquid Retina XDR, 18GB unified memory, 512GB SSD.', 2499.00, 'https://images.unsplash.com/photo-1517336714739-489689fd1ca8?w=1920', 1, 'MacBook');
    upsert_catalog_product($pdo, $laptopCategoryId, 'MacBook Air 15 M3', 'Fanless slim design, 15-inch display, 16GB memory, 512GB SSD, long battery life.', 1499.00, 'https://images.unsplash.com/photo-1484788984921-03950022c9ef?w=1920', 0, 'MacBook');
    upsert_catalog_product($pdo, $laptopCategoryId, 'HP Spectre x360 14', '2-in-1 premium laptop, Intel Core Ultra, 16GB RAM, OLED touch display, stylus support.', 1599.00, 'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?w=1920', 1, 'HP');
    upsert_catalog_product($pdo, $laptopCategoryId, 'HP Pavilion Plus 14', 'Everyday creator laptop, Intel Core i7, 16GB RAM, 512GB SSD, vibrant IPS panel.', 999.00, 'https://images.unsplash.com/photo-1531297484001-80022131f5a1?w=1920', 0, 'HP');
    upsert_catalog_product($pdo, $laptopCategoryId, 'Dell XPS 15 Creator', 'Premium aluminum body, Intel Core i7/i9 options, 32GB RAM, 1TB SSD, InfinityEdge display.', 1999.00, 'https://images.unsplash.com/photo-1593642634443-44adaa06623a?w=1920', 1, 'Dell');
    upsert_catalog_product($pdo, $laptopCategoryId, 'Dell Inspiron 14 Plus', 'Balanced productivity laptop, Intel Core i7, 16GB RAM, 512GB SSD, FHD+ display.', 1099.00, 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=1920', 0, 'Dell');

    // TVs: Sony (2), Samsung (2), LG (2)
    upsert_catalog_product($pdo, $tvCategoryId, 'Sony Bravia XR 65 OLED', '65-inch OLED 4K TV, XR cognitive processor, premium cinema picture and rich audio.', 2399.00, 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=1920', 1, 'Sony');
    upsert_catalog_product($pdo, $tvCategoryId, 'Sony Bravia 55 4K', '55-inch 4K HDR smart TV with Google TV experience and vivid color accuracy.', 1099.00, 'https://images.unsplash.com/photo-1461151304267-38535e780c79?w=1920', 0, 'Sony');
    upsert_catalog_product($pdo, $tvCategoryId, 'Samsung Neo QLED 65', 'Neo QLED mini-LED backlight, 4K smart TV, high contrast and gaming-ready refresh.', 2099.00, 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=1920', 1, 'Samsung');
    upsert_catalog_product($pdo, $tvCategoryId, 'Samsung Crystal UHD 55', '55-inch Crystal UHD, smart connectivity, clear motion and voice assistant support.', 899.00, 'https://images.unsplash.com/photo-1601944179066-29786cb9d32a?w=1920', 0, 'Samsung');
    upsert_catalog_product($pdo, $tvCategoryId, 'LG OLED C4 65', 'OLED evo panel, 4K processor, deep blacks, HDMI 2.1 gaming features.', 2299.00, 'https://images.unsplash.com/photo-1571415060716-baff5f717c37?w=1920', 1, 'LG');
    upsert_catalog_product($pdo, $tvCategoryId, 'LG QNED 55', '55-inch QNED 4K TV with webOS, precise dimming and wide color gamut.', 1199.00, 'https://images.unsplash.com/photo-1630699144867-37acec97df5d?w=1920', 0, 'LG');

    // Others: Audio (2), Accessories (2), Wearables (2)
    upsert_catalog_product($pdo, $otherCategoryId, 'AudioMax Studio Headphones', 'Over-ear wireless headphones with ANC, high-resolution audio tuning and deep bass.', 299.00, 'https://images.unsplash.com/photo-1545127398-14699f92334b?w=1920', 1, 'Audio');
    upsert_catalog_product($pdo, $otherCategoryId, 'AudioMax Soundbar 500', 'Dolby-ready soundbar with wireless subwoofer and cinema-grade room fill.', 449.00, 'https://images.unsplash.com/photo-1545454675-3531b543be5d?w=1920', 0, 'Audio');
    upsert_catalog_product($pdo, $otherCategoryId, 'PowerDock 8-in-1 Hub', 'USB-C hub with HDMI, PD charging, SD card reader and high-speed data transfer.', 129.00, 'https://images.unsplash.com/photo-1587831990711-23ca6441447b?w=1920', 1, 'Accessories');
    upsert_catalog_product($pdo, $otherCategoryId, 'ArmorCase Pro Pack', 'Protective phone case kit with tempered glass and camera ring protector.', 49.00, 'https://images.unsplash.com/photo-1625842268584-8f3296236761?w=1920', 0, 'Accessories');
    upsert_catalog_product($pdo, $otherCategoryId, 'FitPulse Watch X', 'Smartwatch with AMOLED display, GPS, health sensors and long battery mode.', 279.00, 'https://images.unsplash.com/photo-1508685096489-7aacd43bd3b1?w=1920', 1, 'Wearables');
    upsert_catalog_product($pdo, $otherCategoryId, 'FitPulse Band Pro', 'Compact fitness band with heart-rate tracking, sleep analytics and water resistance.', 99.00, 'https://images.unsplash.com/photo-1575311373937-040b8e1fd6b6?w=1920', 0, 'Wearables');
}

function ensure_product_review_columns(PDO $pdo): void {
    $columns = $pdo->query("SHOW COLUMNS FROM product_reviews")->fetchAll();
    $hasTitle = false;
    $hasRecommend = false;
    foreach ($columns as $col) {
        if (($col['Field'] ?? '') === 'review_title') {
            $hasTitle = true;
        }
        if (($col['Field'] ?? '') === 'would_recommend') {
            $hasRecommend = true;
        }
    }

    if (!$hasTitle) {
        $pdo->exec("ALTER TABLE product_reviews ADD COLUMN review_title VARCHAR(160) DEFAULT NULL AFTER rating");
    }
    if (!$hasRecommend) {
        $pdo->exec("ALTER TABLE product_reviews ADD COLUMN would_recommend TINYINT(1) DEFAULT NULL AFTER review_text");
    }
}

function ensure_product_columns(PDO $pdo): void {
    $columns = $pdo->query("SHOW COLUMNS FROM products")->fetchAll();
    $hasBrand = false;
    foreach ($columns as $col) {
        if (($col['Field'] ?? '') === 'brand') {
            $hasBrand = true;
            break;
        }
    }
    if (!$hasBrand) {
        $pdo->exec("ALTER TABLE products ADD COLUMN brand VARCHAR(80) DEFAULT NULL AFTER category_id");
    }
}

function backfill_product_brands(PDO $pdo): void {
    $pdo->exec("UPDATE products SET brand = 'iPhone' WHERE (brand IS NULL OR brand = '') AND name LIKE 'iPhone %'");
    $pdo->exec("UPDATE products SET brand = 'Samsung' WHERE (brand IS NULL OR brand = '') AND name LIKE 'Samsung %'");
    $pdo->exec("UPDATE products SET brand = 'OnePlus' WHERE (brand IS NULL OR brand = '') AND name LIKE 'OnePlus %'");
    $pdo->exec("UPDATE products SET brand = 'Lenovo' WHERE (brand IS NULL OR brand = '') AND name LIKE 'Lenovo %'");
    $pdo->exec("UPDATE products SET brand = 'MacBook' WHERE (brand IS NULL OR brand = '') AND name LIKE 'MacBook %'");
    $pdo->exec("UPDATE products SET brand = 'HP' WHERE (brand IS NULL OR brand = '') AND name LIKE 'HP %'");
    $pdo->exec("UPDATE products SET brand = 'Dell' WHERE (brand IS NULL OR brand = '') AND name LIKE 'Dell %'");
    $pdo->exec("UPDATE products SET brand = 'Sony' WHERE (brand IS NULL OR brand = '') AND name LIKE 'Sony %'");
    $pdo->exec("UPDATE products SET brand = 'LG' WHERE (brand IS NULL OR brand = '') AND name LIKE 'LG %'");
    $pdo->exec("UPDATE products SET brand = 'Audio' WHERE (brand IS NULL OR brand = '') AND name LIKE 'Audio%'");
    $pdo->exec("UPDATE products SET brand = 'Accessories' WHERE (brand IS NULL OR brand = '') AND name LIKE '%Case%'");
    $pdo->exec("UPDATE products SET brand = 'Wearables' WHERE (brand IS NULL OR brand = '') AND (name LIKE '%Watch%' OR name LIKE '%Band%')");
}

function ensure_order_columns(PDO $pdo): void {
    $columns = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll();
    $hasUserName = false;
    $hasUserEmail = false;
    $hasTotalItems = false;
    $hasItemsSummary = false;
    $hasCancellationReason = false;
    $hasCancelledAt = false;
    foreach ($columns as $col) {
        $field = $col['Field'] ?? '';
        if ($field === 'user_name') {
            $hasUserName = true;
        }
        if ($field === 'user_email') {
            $hasUserEmail = true;
        }
        if ($field === 'total_items') {
            $hasTotalItems = true;
        }
        if ($field === 'items_summary') {
            $hasItemsSummary = true;
        }
        if ($field === 'cancellation_reason') {
            $hasCancellationReason = true;
        }
        if ($field === 'cancelled_at') {
            $hasCancelledAt = true;
        }
    }

    if (!$hasUserName) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN user_name VARCHAR(120) DEFAULT NULL AFTER user_id");
    }
    if (!$hasUserEmail) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN user_email VARCHAR(190) DEFAULT NULL AFTER user_name");
    }
    if (!$hasTotalItems) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN total_items INT NOT NULL DEFAULT 0 AFTER total_amount");
    }
    if (!$hasItemsSummary) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN items_summary TEXT AFTER total_items");
    }
    if (!$hasCancellationReason) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN cancellation_reason TEXT AFTER status");
    }
    if (!$hasCancelledAt) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN cancelled_at DATETIME DEFAULT NULL AFTER cancellation_reason");
    }
}

function backfill_order_snapshots(PDO $pdo): void {
    $pdo->exec("
        UPDATE orders o
        JOIN users u ON u.id = o.user_id
        SET
            o.user_name = u.full_name,
            o.user_email = u.email
        WHERE
            o.user_name IS NULL OR o.user_name = '' OR
            o.user_email IS NULL OR o.user_email = ''
    ");

    $pdo->exec("
        UPDATE orders o
        JOIN (
            SELECT order_id, SUM(quantity) AS total_qty
            FROM order_items
            GROUP BY order_id
        ) x ON x.order_id = o.id
        SET o.total_items = x.total_qty
        WHERE o.total_items = 0
    ");

    $pdo->exec("
        UPDATE orders o
        JOIN (
            SELECT
                order_id,
                GROUP_CONCAT(CONCAT(product_name, ' x ', quantity, ' @ $', FORMAT(unit_price, 2)) SEPARATOR '; ') AS item_text
            FROM order_items
            GROUP BY order_id
        ) x ON x.order_id = o.id
        SET o.items_summary = x.item_text
        WHERE o.items_summary IS NULL OR o.items_summary = ''
    ");
}

function ensure_order_item_columns(PDO $pdo): void {
    $columns = $pdo->query("SHOW COLUMNS FROM order_items")->fetchAll();
    $hasProductName = false;
    foreach ($columns as $col) {
        if (($col['Field'] ?? '') === 'product_name') {
            $hasProductName = true;
            break;
        }
    }
    if (!$hasProductName) {
        $pdo->exec("ALTER TABLE order_items ADD COLUMN product_name VARCHAR(190) DEFAULT NULL AFTER product_id");
    }
}

function backfill_order_item_names(PDO $pdo): void {
    $pdo->exec("
        UPDATE order_items oi
        JOIN products p ON p.id = oi.product_id
        SET oi.product_name = p.name
        WHERE oi.product_name IS NULL OR oi.product_name = ''
    ");
}




