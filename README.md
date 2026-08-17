# DeepSell — E-Commerce Website

**DeepSell** is a complete, full-stack, responsive e-commerce web application built using **HTML5**, **CSS3 (Vanilla)**, **Vanilla JavaScript**, **PHP 8+ (PDO)**, and **MySQL**.

It features dynamic product browsing from a MySQL database, client-side cart management in `localStorage`, and server-verified **WhatsApp Checkout** routing with merchant configuration.

---

## 📁 Project Structure

```text
deepsell/
│
├── index.html                  # Homepage (Hero, Featured, Categories, Latest)
├── products.html               # Product Catalog (Search, Filter, Sort, Pagination)
├── product.html                # Product Details & Related Items
├── cart.html                   # Shopping Cart Page
├── checkout.html               # WhatsApp Checkout Page
│
├── css/
│   └── style.css               # Vanilla CSS Design System & Variables
│
├── js/
│   ├── main.js                 # Global utilities, navigation, toast notifications
│   ├── products.js             # Catalog filtering, search, and dynamic product rendering
│   ├── cart.js                 # Vanilla JS localStorage Cart manager
│   └── checkout.js             # Checkout form validation & WhatsApp order submission
│
├── api/
│   ├── db.php                  # PDO Database Connection & Response Helpers
│   ├── products.php            # Products Listing API (Search, Filter, Sort, Page)
│   ├── product.php             # Single Product & Related Products API
│   ├── categories.php          # Categories & Product Count API
│   ├── order.php               # Server Price/Stock Validation & WhatsApp Generator
│   └── settings.php            # Public Store Settings API
│
├── admin/
│   ├── auth_check.php          # Admin Auth, CSRF Protection, and UI Shell Helper
│   ├── login.php               # Admin Login Page (password_verify)
│   ├── logout.php              # Session Destruction & Logout
│   ├── index.php               # Admin Dashboard with Metric Cards & Recent Records
│   ├── products.php            # Product Inventory Management & Status Toggles
│   ├── add-product.php         # Add Product Form & Secure Image Uploads
│   ├── edit-product.php        # Edit Product, Price, Stock & Image Updates
│   ├── categories.php          # Category Management (CRUD)
│   ├── orders.php              # Orders Management & Status Control
│   └── settings.php            # Store Settings, WhatsApp Number, & Password Change
│
├── uploads/
│   └── products/               # Product image storage directory & sample SVGs
│
└── database/
    └── deepsell.sql            # MySQL Database Schema, Foreign Keys & Seed Data
```

---

## 🚀 Quick Setup Guide

### 1. Database Setup (MySQL)

1. Open your MySQL client (e.g. phpMyAdmin, MySQL Workbench, or CLI).
2. Create or import the database using the provided SQL file:
   ```bash
   mysql -u root -p < database/deepsell.sql
   ```
   *This will create the `deepsell` database, tables with proper indexes/foreign keys, store settings, sample categories, 12+ rich sample products, and the default administrator account.*

### 2. Configure Database Credentials (Optional)

By default, `api/db.php` connects to `localhost` with database `deepsell`, user `root`, and empty password (`""`).

If your MySQL credentials differ, either set environment variables or edit `api/db.php`:
```php
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'deepsell');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'YOUR_MYSQL_PASSWORD');
```

### 3. Run Local Web Server

#### Option A: Using PHP Built-in Server
Open your terminal in the `deepsell/` folder and run:
```bash
php -S localhost:8000
```
Then visit:
- **Storefront**: [http://localhost:8000/index.html](http://localhost:8000/index.html)
- **Admin Panel**: [http://localhost:8000/admin/login.php](http://localhost:8000/admin/login.php)

#### Option B: Using XAMPP / Laragon / WAMP
1. Move or clone the `deepsell` folder into your webroot (e.g. `C:\xampp\htdocs\deepsell`).
2. Start Apache and MySQL from the control panel.
3. Visit [http://localhost/deepsell/index.html](http://localhost/deepsell/index.html).

---

## 🔒 Admin Credentials

- **Admin Login URL**: `/admin/login.php`
- **Default Email**: `admin@deepsell.com`
- **Default Password**: `admin123`

*You can update your administrator password anytime in **Admin > Store Settings**.*

---

## 💬 WhatsApp Checkout Workflow

1. Customer adds products to the shopping cart (`localStorage`).
2. Customer navigates to `checkout.html` and enters:
   - Full Name
   - Phone / WhatsApp Number
   - Delivery Address
   - Optional Order Notes
3. When the customer clicks **Proceed with WhatsApp**:
   - The browser validates input and sends a JSON payload to `POST /api/order.php`.
   - **Server-Side Validation**: PHP verifies that each product exists, is active, has sufficient stock, and calculates unit prices and totals from MySQL (client prices are never trusted).
   - An order record is saved in `orders` and line items are saved in `order_items`.
   - Product stock in `products` is decremented.
   - The system retrieves the store's configured WhatsApp number from the `settings` table and generates a URL:
     ```text
     https://wa.me/94771234567?text=ENCODED_ORDER_DETAILS
     ```
   - WhatsApp Web or the WhatsApp App opens in a new tab with the pre-formatted order message, and the customer's cart is cleared.

---

## 🛡️ Security Features Implemented

- **Prepared SQL Statements (PDO)**: All database queries use prepared statements with parameter binding to prevent SQL injection.
- **Strict Price Verification**: Prices are always re-fetched and calculated from MySQL on the server.
- **Password Hashing**: Admin passwords use bcrypt `password_hash()` and `password_verify()`.
- **CSRF Token Protection**: All admin form submissions and sensitive actions are protected with CSRF tokens.
- **Secure File Uploads**: Image uploads are validated by MIME type (`finfo_file`), extension whitelisting, file size limits (5MB), and stored with cryptographically random filenames.
- **XSS Prevention**: All database outputs in admin templates are sanitized with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Secure Session Management**: Session cookies configured with `HttpOnly` and `SameSite`.
