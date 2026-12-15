# UrbanCart — Online Shopping System

**UrbanCart** is a clean, responsive, beginner-friendly e-commerce web application built for a university sessional project using **HTML, CSS, JavaScript, PHP (PDO), and MySQL (XAMPP)** — with zero external frameworks.

---

## 1. Features

### Customer Storefront
- **Home Page (`index.php`)**: Hero section, store stats, category browser, featured products, latest arrivals, and promotional banner.
- **Account Management (`register.php`, `login.php`, `logout.php`)**: Secure registration (bcrypt hashing via `password_hash()`), session login (`password_verify()`), and safe logout.
- **Product Catalog (`products.php`, `product-details.php`)**: Keyword search, category filtering, sorting (newest, price low-to-high, price high-to-low), stock availability badges, and detailed product pages.
- **Shopping Cart (`cart.php`)**: Persistent MySQL cart per customer, add to cart, update quantities with stock checks, remove items, and live subtotal calculation.
- **Checkout & Orders (`checkout.php`, `order-confirmation.php`, `my-orders.php`, `order-details.php`)**:
  - Delivery address form and payment method selection (**Cash on Delivery**, **Mobile Banking**, **Card — demo only**).
  - Atomic MySQL transaction (`FOR UPDATE` stock lock) to prevent overselling, save snapshotted order item prices, record payment, and clear the cart.
  - Strict ownership check so customers can only view their own orders.

### Admin Dashboard (`/admin`)
- **Secure Admin Login (`admin/login.php`)**: Verifies `role = 'admin'` and protects every admin page via `requireAdmin()`.
- **Dashboard (`admin/index.php`)**: Displays total products, total customers, total orders, valid sales revenue (excluding cancelled orders), recent orders, and low-stock alerts.
- **Product Management (`admin/products.php`)**: Add, edit, delete products, upload images (or set image path), and toggle active/featured flags.
- **Category Management (`admin/categories.php`)**: Create, edit, and delete categories (prevents deleting categories that still contain products).
- **Customer Management (`admin/customers.php`)**: View and search registered customers with order counts and total spent (passwords are never selected or displayed).
- **Order Management (`admin/orders.php`)**: View all orders, search, filter by status, inspect line items, and update statuses with transition rules (`Pending -> Confirmed -> Processing -> Shipped -> Delivered` or `Cancelled`, which restores product stock).
- **Payment Management (`admin/payments.php`)**: View payment methods and manually update payment statuses (`Pending`, `Paid`, `Failed`, `Refunded`).

---

## 2. Folder Structure

```text
UrbanCart/
├── index.php                 # Storefront homepage
├── products.php              # Product listing, search, filter, sort
├── product-details.php       # Single product view & add to cart
├── register.php              # Customer registration
├── login.php                 # Customer login
├── logout.php                # Logout and destroy session
├── cart.php                  # Shopping cart (add, update, remove)
├── checkout.php              # Checkout & atomic order placement
├── order-confirmation.php    # Order confirmation screen
├── my-orders.php             # Customer order history
├── order-details.php         # Single order details (owner-only)
├── config/
│   └── db.php                # PDO MySQL connection settings
├── includes/
│   ├── functions.php         # Auth, CSRF, XSS escaping, cart & upload helpers
│   ├── header.php            # Shared customer header & navbar
│   └── footer.php            # Shared customer footer
├── admin/
│   ├── includes/
│   │   ├── admin-header.php  # Admin sidebar & topbar
│   │   └── admin-footer.php  # Admin layout closing tags
│   ├── login.php             # Admin-only login
│   ├── logout.php            # Admin logout
│   ├── index.php             # Admin dashboard overview
│   ├── products.php          # Product CRUD
│   ├── categories.php        # Category CRUD
│   ├── customers.php         # Customer list & search
│   ├── orders.php            # Order management & status updates
│   └── payments.php          # Payment status management
├── assets/
│   ├── css/
│   │   ├── style.css         # Responsive customer stylesheet
│   │   └── admin.css         # Admin dashboard stylesheet
│   ├── js/
│   │   └── main.js           # Mobile nav, quantity +/- buttons, confirm dialogs
│   └── images/
│       ├── products/         # 17 built-in SVG product illustrations
│       └── uploads/          # Admin-uploaded product images
└── database/
    └── urbancart.sql         # Full MySQL schema + sample seed data
```

---

## 3. Installation Instructions (XAMPP)

1. **Install XAMPP** (PHP 8.0+ and MariaDB/MySQL) from [apachefriends.org](https://www.apachefriends.org/).
2. **Copy the project folder** into your XAMPP web root:
   ```text
   C:\xampp\htdocs\UrbanCart
   ```
3. **Start Apache and MySQL** from the XAMPP Control Panel.
4. **Import the database**:
   - Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
   - Click **Import** in the top menu.
   - Choose `database/urbancart.sql` from this project and click **Go**.
   - This automatically creates the `urbancart` database, all 8 tables, and sample data (6 categories, 16 products, 1 admin, 2 customers, and 2 sample orders).
5. **Verify database credentials** in `config/db.php` (defaults match standard XAMPP: `host = 127.0.0.1`, `user = root`, `password = ""`, `dbname = urbancart`).
6. **Open the application in your browser**:
   - Customer Storefront: [http://localhost/UrbanCart/](http://localhost/UrbanCart/)
   - Admin Dashboard: [http://localhost/UrbanCart/admin/login.php](http://localhost/UrbanCart/admin/login.php)

### Demo Accounts (Local Testing Only)
| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@urbancart.com` | `password` |
| **Customer 1** | `aisha@urbancart.com` | `password` |
| **Customer 2** | `tariq@urbancart.com` | `password` |

*(Change demo passwords before any live deployment.)*

---

## 4. Database Design (8 Tables)

| Table | Purpose | Key Columns & Relationships |
| :--- | :--- | :--- |
| **`users`** | Stores customers and admins | `id` (PK), `email` (UNIQUE), `password` (bcrypt hash), `role` (`customer`/`admin`) |
| **`categories`** | Product categories | `id` (PK), `name` (UNIQUE), `description` |
| **`products`** | Product catalog | `id` (PK), `category_id` (FK → `categories.id`), `price`, `stock`, `image`, `is_active` |
| **`cart`** | One shopping cart per user | `id` (PK), `user_id` (FK → `users.id`, UNIQUE) |
| **`cart_items`** | Items inside each cart | `id` (PK), `cart_id` (FK → `cart.id`), `product_id` (FK → `products.id`), `quantity` |
| **`orders`** | Customer orders | `id` (PK), `order_number` (UNIQUE), `user_id` (FK → `users.id`), `total_amount`, `status` |
| **`order_items`** | Snapshotted line items per order | `id` (PK), `order_id` (FK → `orders.id`), `product_id` (FK → `products.id`), `product_name`, `unit_price`, `quantity` |
| **`payments`** | Payment method & status per order | `id` (PK), `order_id` (FK → `orders.id`, UNIQUE), `method`, `status`, `amount` |

**Why `order_items` stores `product_name` and `unit_price`:** If an admin later edits a product's price or deletes the product, historical customer orders keep the exact price and name from the day the order was placed.

---

## 5. How the Project Works (Viva Explanation)

1. **Request Flow**: Every page includes `config/db.php` (creates a reusable PDO connection) and `includes/functions.php` (starts the PHP session and loads helper functions).
2. **Authentication**:
   - `register.php` validates input, checks for duplicate emails, hashes the password with `password_hash()`, and inserts the user with `role = 'customer'`.
   - `login.php` and `admin/login.php` fetch the user by email using a prepared statement, verify the password with `password_verify()`, regenerate the session ID, and store `user_id` and `user_role` in `$_SESSION`.
3. **Security Controls**:
   - **SQL Injection Prevention**: Every query uses PDO prepared statements (`?` placeholders).
   - **XSS Prevention**: All dynamic values printed to HTML are wrapped in `e()` (`htmlspecialchars`).
   - **CSRF Protection**: All state-changing POST forms include a session-bound `csrf_token`.
   - **Access Control**: Admin pages call `requireAdmin()`, and `order-details.php` verifies `order.user_id === $_SESSION['user_id']`.
4. **Checkout Transaction**: `checkout.php` starts a MySQL transaction (`$pdo->beginTransaction()`), locks each product row (`SELECT ... FOR UPDATE`), verifies stock, decrements stock, inserts into `orders`, `order_items`, and `payments`, deletes `cart_items`, and commits. If any item lacks stock, the entire transaction rolls back cleanly.

---

## 6. Basic Test Cases

| ID | Feature | Steps | Expected Result |
| :--- | :--- | :--- | :--- |
| TC-01 | Customer Registration | Submit valid details on `register.php` | Account created with hashed password, redirected to `index.php` logged in |
| TC-02 | Duplicate Email | Register again with an existing email | Error message shown; duplicate row not inserted |
| TC-03 | Login Validation | Submit wrong password on `login.php` | Error shown: "Invalid email or password" |
| TC-04 | Search & Filter | Enter "Headphones" and select "Electronics" on `products.php` | Matching product card displayed |
| TC-05 | Cart Stock Guard | Try adding quantity greater than available stock | Rejected with clear available-stock error message |
| TC-06 | Cart Update & Remove | Update quantity and remove an item in `cart.php` | Subtotal updates accurately; removed item disappears |
| TC-07 | Checkout & Stock Decrement | Complete `checkout.php` with Cash on Delivery | Order & payment saved, product stock decremented, cart cleared |
| TC-08 | Order Privacy | Log in as Customer 2 and visit Customer 1's `order-details.php?id=1` | Access denied; redirected to `my-orders.php` |
| TC-09 | Admin Route Protection | Log in as a customer and visit `admin/index.php` | Blocked and redirected to `admin/login.php` |
| TC-10 | Admin Order Cancellation | Cancel a `Pending` or `Confirmed` order in `admin/orders.php` | Order status becomes `Cancelled`, stock is restored, revenue excludes it |
| TC-11 | Admin Product CRUD | Add, edit, and delete a product in `admin/products.php` | Changes persist in MySQL and reflect immediately on storefront |
| TC-12 | Admin Payment Update | Change a payment status from `Pending` to `Paid` in `admin/payments.php` | Updated status displays in both admin panel and customer order details |
