-- ============================================================================
-- UrbanCart - Online Shopping System
-- MySQL Database Schema & Sample Data (XAMPP / MariaDB / MySQL 8+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `urbancart`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `urbancart`;

-- Disable foreign key checks while recreating tables cleanly
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `cart`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. USERS TABLE
-- Stores both customers and admin accounts. Passwords use PHP password_hash().
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `phone` VARCHAR(30) DEFAULT '',
  `address` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. CATEGORIES TABLE
-- Stores product categories for browsing and filtering.
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. PRODUCTS TABLE
-- Stores product catalog linked to categories.
-- ----------------------------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `stock` INT UNSIGNED NOT NULL DEFAULT 0,
  `image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/products/placeholder.svg',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_active` (`is_active`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. CART TABLE
-- One shopping cart per logged-in user.
-- ----------------------------------------------------------------------------
CREATE TABLE `cart` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_user` (`user_id`),
  CONSTRAINT `fk_cart_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. CART_ITEMS TABLE
-- Products and quantities inside a user's shopping cart.
-- ----------------------------------------------------------------------------
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_product` (`cart_id`, `product_id`),
  KEY `idx_cart_items_product` (`product_id`),
  CONSTRAINT `fk_cart_items_cart`
    FOREIGN KEY (`cart_id`) REFERENCES `cart` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_cart_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. ORDERS TABLE
-- Customer orders with shipping details, total amount, and order status.
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. ORDER_ITEMS TABLE
-- Line items for each order. Saves product_name and unit_price as snapshots.
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `unit_price` DECIMAL(10, 2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. PAYMENTS TABLE
-- Records selected payment method and status for each order (demo prototype).
-- ----------------------------------------------------------------------------
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `method` ENUM('Cash on Delivery', 'Mobile Banking', 'Card') NOT NULL,
  `status` ENUM('Pending', 'Paid', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
  `amount` DECIMAL(10, 2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_order` (`order_id`),
  CONSTRAINT `fk_payments_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- Demo password for all seeded accounts below is: password
-- Hash generated with PHP PASSWORD_BCRYPT ($2y$10$...)
-- ============================================================================

INSERT INTO `users` (`name`, `email`, `password`, `role`, `phone`, `address`) VALUES
('UrbanCart Admin', 'admin@urbancart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '01700-000001', 'UrbanCart HQ, Cumilla'),
('Aisha Rahman', 'aisha@urbancart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '01711-223344', 'House 14, Road 6, Dhanmondi, Dhaka'),
('Tariq Hasan', 'tariq@urbancart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '01811-556677', 'Apartment 4B, Nasirabad, Chattogram');

INSERT INTO `categories` (`name`, `description`) VALUES
('Electronics', 'Headphones, keyboards, smartwatches, and everyday tech gadgets.'),
('Fashion & Apparel', 'Modern casual wear, jackets, shirts, and comfortable footwear.'),
('Home & Living', 'Minimalist desk lamps, ceramic mugs, and home organization.'),
('Books & Stationery', 'Software engineering books, notebooks, and desk essentials.'),
('Sports & Outdoors', 'Fitness gear, insulated bottles, and commuter backpacks.'),
('Accessories', 'Leather wallets, sunglasses, and everyday carry items.');

INSERT INTO `products` (`category_id`, `name`, `description`, `price`, `stock`, `image`, `is_featured`, `is_active`) VALUES
(1, 'Studio Wireless Headphones', 'Over-ear Bluetooth 5.3 headphones with active noise cancellation and 40-hour battery life.', 129.99, 25, 'assets/images/products/headphones.svg', 1, 1),
(1, 'Mechanical Tactile Keyboard', 'Compact 75% wireless mechanical keyboard with hot-swappable switches and aluminum frame.', 89.50, 18, 'assets/images/products/keyboard.svg', 1, 1),
(1, 'Chrono Smart Watch', 'AMOLED fitness and notification smartwatch with heart-rate monitor and 7-day battery.', 149.00, 14, 'assets/images/products/smartwatch.svg', 0, 1),
(1, 'USB-C Portable Hub 7-in-1', 'Slim anodized aluminum USB-C hub with 4K HDMI, SD card reader, and 100W PD pass-through.', 39.99, 4, 'assets/images/products/usbhub.svg', 0, 1),
(2, 'Urban Navy Bomber Jacket', 'Lightweight water-resistant bomber jacket tailored for everyday city commuting.', 74.00, 20, 'assets/images/products/jacket.svg', 1, 1),
(2, 'Classic Cotton Oxford Shirt', 'Breathable 100% combed cotton button-down shirt in crisp slate blue.', 42.00, 32, 'assets/images/products/shirt.svg', 0, 1),
(2, 'Canvas Low-Top Sneakers', 'Cushioned everyday sneakers with vulcanized rubber sole and organic canvas upper.', 58.00, 15, 'assets/images/products/sneakers.svg', 1, 1),
(3, 'Nordic LED Desk Lamp', 'Dimmable architect desk lamp with stepless warm-to-cool color temperature control.', 48.00, 22, 'assets/images/products/desklamp.svg', 1, 1),
(3, 'Matte Ceramic Coffee Mug Set', 'Set of 2 handcrafted 350ml stoneware mugs with heat-retaining matte glaze.', 24.50, 40, 'assets/images/products/mugset.svg', 0, 1),
(3, 'Bamboo Desk Organizer', 'Minimalist multi-compartment desk caddy for pens, notebooks, and charging cables.', 29.00, 3, 'assets/images/products/organizer.svg', 0, 1),
(4, 'Clean Code & Design Patterns', 'Comprehensive hardcover guide on modular software design, SOLID principles, and patterns.', 36.00, 28, 'assets/images/products/book.svg', 1, 1),
(4, 'Dot-Grid Hardcover Notebook', '192-page 120gsm fountain-pen friendly notebook with lay-flat binding.', 16.50, 50, 'assets/images/products/notebook.svg', 0, 1),
(5, 'Insulated Trail Bottle 1L', 'Double-wall vacuum stainless steel bottle keeping drinks cold for 24h or hot for 12h.', 28.00, 30, 'assets/images/products/bottle.svg', 0, 1),
(5, 'Metro Commuter Backpack 22L', 'Weather-resistant laptop backpack with padded 16-inch sleeve and hidden pocket.', 68.00, 16, 'assets/images/products/backpack.svg', 1, 1),
(6, 'Minimalist Leather Card Wallet', 'Full-grain vegetable-tanned leather bifold wallet with RFID protection.', 34.00, 26, 'assets/images/products/wallet.svg', 0, 1),
(6, 'Polarized Wayfarer Sunglasses', 'UV400 polarized lenses in lightweight matte tortoiseshell acetate frames.', 52.00, 4, 'assets/images/products/sunglasses.svg', 1, 1);

-- Sample Orders for immediate testing & viva demonstration
INSERT INTO `orders` (`order_number`, `user_id`, `full_name`, `phone`, `shipping_address`, `city`, `total_amount`, `status`) VALUES
('UC-20261210-104821', 2, 'Aisha Rahman', '01711-223344', 'House 14, Road 6, Dhanmondi', 'Dhaka', 165.99, 'Delivered'),
('UC-20261214-209314', 3, 'Tariq Hasan', '01811-556677', 'Apartment 4B, Nasirabad', 'Chattogram', 148.00, 'Confirmed');

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `unit_price`, `quantity`) VALUES
(1, 1, 'Studio Wireless Headphones', 129.99, 1),
(1, 11, 'Clean Code & Design Patterns', 36.00, 1),
(2, 5, 'Urban Navy Bomber Jacket', 74.00, 2);

INSERT INTO `payments` (`order_id`, `method`, `status`, `amount`) VALUES
(1, 'Mobile Banking', 'Paid', 165.99),
(2, 'Cash on Delivery', 'Pending', 148.00);
