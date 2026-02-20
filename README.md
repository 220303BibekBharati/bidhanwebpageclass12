# Bidhan eStore (PHP + MySQL)

## Full Setup (New Laptop or Mac)

### Prerequisites
- PHP 8.x with `pdo_mysql` enabled
- MySQL 8+ (or MariaDB)
- Apache web server
- XAMPP (Windows) or MAMP (macOS)

### 1) Copy Project
- Windows (XAMPP): `C:\xampp\htdocs\bidhanstore`
- macOS (MAMP): `/Applications/MAMP/htdocs/bidhanstore`

### 2) Start Services
- Start `Apache` and `MySQL` from XAMPP/MAMP control panel.

### 3) Create Database + User Privileges
Run this in phpMyAdmin SQL tab (or MySQL client):

```sql
CREATE DATABASE IF NOT EXISTS bidhanstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'bidhan_user'@'127.0.0.1' IDENTIFIED BY 'StrongPass123!';
CREATE USER IF NOT EXISTS 'bidhan_user'@'localhost' IDENTIFIED BY 'StrongPass123!';

GRANT ALL PRIVILEGES ON bidhanstore.* TO 'bidhan_user'@'127.0.0.1';
GRANT ALL PRIVILEGES ON bidhanstore.* TO 'bidhan_user'@'localhost';
FLUSH PRIVILEGES;
```

### 4) Import `database.sql` in phpMyAdmin
1. Open phpMyAdmin:
   - XAMPP: `http://localhost/phpmyadmin`
   - MAMP: `http://localhost:8888/phpMyAdmin`
2. In the left sidebar, click `bidhanstore` database.
3. Click the `Import` tab.
4. Click `Choose File` and select project file `database.sql`.
5. Keep format as `SQL` and click `Go`.
6. Wait for success message: import finished successfully.
7. Confirm tables are created (for example: `users`, `products`, `orders`).

### 5) Confirm App DB Config
Check `config/database.php`:
- host: `127.0.0.1`
- database: `bidhanstore`
- username: `bidhan_user`
- password: `StrongPass123!`

### 6) Run the App
- XAMPP: `http://localhost/bidhanstore/index.php`
- MAMP: `http://localhost:8888/bidhanstore/index.php`

## Admin Access
1. Register a user normally from the site.
2. In phpMyAdmin run:
   `UPDATE users SET role='admin' WHERE email='your_email@example.com';`
3. Login again and open `/admin/dashboard.php`.

## Features
- Big branded BIDHAN eStore logo and responsive UI
- User register/login/logout
- Forgot password and secure token reset
- Categories + featured products (mobiles, laptops, TVs, electronics)
- Product page, cart, checkout, order placement
- User order history
- Admin category/product/order management
- UUID unique IDs for users, categories, products, orders, order items, resets
