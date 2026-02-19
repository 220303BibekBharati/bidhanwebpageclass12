CREATE DATABASE IF NOT EXISTS bidhanstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bidhanstore;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS product_reviews;
DROP TABLE IF EXISTS customer_feedback;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id CHAR(36) PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL
);

CREATE TABLE categories (
    id CHAR(36) PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL
);

CREATE TABLE products (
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
);

CREATE TABLE orders (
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
);

CREATE TABLE order_items (
    id CHAR(36) PRIMARY KEY,
    order_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    product_name VARCHAR(190) DEFAULT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE password_resets (
    id CHAR(36) PRIMARY KEY,
    user_id CHAR(36) NOT NULL,
    token VARCHAR(128) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE product_reviews (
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
);

CREATE TABLE customer_feedback (
    id CHAR(36) PRIMARY KEY,
    user_id CHAR(36) DEFAULT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_customer_feedback_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO categories (id, name, description, created_at) VALUES
('9f180eb7-8e2c-42ec-b67a-7f31cd8e4761', 'Mobiles', 'Smartphones and accessories', NOW()),
('53db3228-e39a-4218-b79e-18faf5f36e44', 'Laptops', 'Performance and ultrabooks', NOW()),
('01ced638-c8a4-4166-98f6-a7226451cbaf', 'TVs', 'Smart TVs and displays', NOW()),
('72415c33-8f03-4478-b56d-86e9f8f2a983', 'Electronics', 'Audio, wearables, and gadgets', NOW());

INSERT INTO products (id, category_id, name, description, price, image_url, is_featured, created_at) VALUES
('5e5f9cb1-58f2-4b54-b59e-523f86695f84', '9f180eb7-8e2c-42ec-b67a-7f31cd8e4761', 'Galaxy Pro Max', 'Flagship 5G smartphone', 999.00, 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=800', 1, NOW()),
('f27ff8b5-e251-4bd5-98c6-e4afec55f122', '53db3228-e39a-4218-b79e-18faf5f36e44', 'ZenBook Air 14', 'Lightweight laptop for creators', 1299.00, 'https://images.unsplash.com/photo-1517336714739-489689fd1ca8?w=800', 1, NOW()),
('f3a95745-8a9b-40ec-bf95-f6dd4d72f851', '01ced638-c8a4-4166-98f6-a7226451cbaf', 'Vision 55" 4K TV', 'Ultra HD smart television', 749.00, 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=800', 1, NOW()),
('67a6098d-7c88-42e6-9bc3-0f0638fc4d4e', '72415c33-8f03-4478-b56d-86e9f8f2a983', 'Smart Noise Buds', 'Wireless ANC earbuds', 149.00, 'https://images.unsplash.com/photo-1585386959984-a4155224a1ad?w=800', 1, NOW()),
('b1a8e553-7e13-4bc8-9605-4de91f7652f7', '9f180eb7-8e2c-42ec-b67a-7f31cd8e4761', 'Pixel Nova', 'Great camera and battery life', 699.00, 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=800', 1, NOW()),
('f95e4a42-9e43-4b88-a4b6-34a0f71c8d95', '53db3228-e39a-4218-b79e-18faf5f36e44', 'GameForce X15', 'Gaming laptop with RTX GPU', 1599.00, 'https://images.unsplash.com/photo-1484788984921-03950022c9ef?w=800', 1, NOW()),
('cfbb3028-c92e-4c9f-a0c3-13e3ec882f43', '01ced638-c8a4-4166-98f6-a7226451cbaf', 'Cinema 65" OLED', 'Cinematic OLED panel', 1899.00, 'https://images.unsplash.com/photo-1461151304267-38535e780c79?w=800', 0, NOW()),
('725f4e4b-d47e-4d53-89dd-6a91b5f2cf7d', '72415c33-8f03-4478-b56d-86e9f8f2a983', 'Smart Home Hub', 'Control all smart devices', 199.00, 'https://images.unsplash.com/photo-1558089687-f282ffcbc0d4?w=800', 0, NOW());
