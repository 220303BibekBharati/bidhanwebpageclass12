# Bidhan eStore (PHP + MySQL XAMPP)

## Setup
1. Start Apache and MySQL in XAMPP.
2. Import `database.sql` in phpMyAdmin.
3. Open `http://localhost/bidhanstore/index.php`.

## Admin Access
1. Register a user normally from the site.
2. In phpMyAdmin run:
   UPDATE users SET role='admin' WHERE email='your_email@example.com';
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
