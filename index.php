<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home';

// Fetch categories with product counts
$categoriesStmt = $pdo->query('
    SELECT c.id, c.name, c.description, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
    GROUP BY c.id
    ORDER BY c.name ASC
');
$categories = $categoriesStmt->fetchAll();

// Fetch featured products
$featuredStmt = $pdo->query('
    SELECT p.*, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1 AND p.is_featured = 1
    ORDER BY p.created_at DESC
    LIMIT 8
');
$featuredProducts = $featuredStmt->fetchAll();

// Fetch latest products
$latestStmt = $pdo->query('
    SELECT p.*, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1
    ORDER BY p.created_at DESC
    LIMIT 8
');
$latestProducts = $latestStmt->fetchAll();

// Quick store stats for hero card
$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
$totalCategories = count($categories);

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-eyebrow">New Season Collection</span>
            <h1>Smart Everyday Shopping, Delivered Simply.</h1>
            <p>
                Discover curated electronics, apparel, home essentials, and books at fair prices.
                Browse easily, add to cart, and track your orders from one clean storefront.
            </p>
            <div class="hero-actions">
                <a href="products.php" class="btn btn-accent">Shop All Products</a>
                <?php if (!isLoggedIn()): ?>
                    <a href="register.php" class="btn btn-outline">Create Free Account</a>
                <?php else: ?>
                    <a href="my-orders.php" class="btn btn-outline">Track My Orders</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-card">
            <div class="hero-stats">
                <div class="hero-stat">
                    <strong><?= $totalProducts ?>+</strong>
                    <span>Active Products</span>
                </div>
                <div class="hero-stat">
                    <strong><?= $totalCategories ?></strong>
                    <span>Curated Categories</span>
                </div>
                <div class="hero-stat">
                    <strong>3 Ways</strong>
                    <span>Flexible Payment</span>
                </div>
                <div class="hero-stat">
                    <strong>100%</strong>
                    <span>Secure Checkout</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Shop by Category</h2>
                <p>Explore collections tailored to your daily needs.</p>
            </div>
            <a href="products.php" class="btn btn-outline-dark btn-sm">View Catalog</a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $cat): ?>
                <a href="products.php?category=<?= (int)$cat['id'] ?>" class="category-card">
                    <h3><?= e($cat['name']) ?></h3>
                    <p><?= (int)$cat['product_count'] ?> item(s) available</p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Featured Products</h2>
                <p>Top-picked items loved by UrbanCart shoppers.</p>
            </div>
            <a href="products.php" class="btn btn-outline-dark btn-sm">Browse All</a>
        </div>
        <div class="product-grid">
            <?php foreach ($featuredProducts as $product): ?>
                <article class="product-card">
                    <a href="product-details.php?id=<?= (int)$product['id'] ?>" class="product-thumb">
                        <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
                        <?php if ((int)$product['stock'] === 0): ?>
                            <span class="stock-pill out">Out of Stock</span>
                        <?php elseif ((int)$product['stock'] <= 5): ?>
                            <span class="stock-pill low">Only <?= (int)$product['stock'] ?> left</span>
                        <?php else: ?>
                            <span class="stock-pill">In Stock</span>
                        <?php endif; ?>
                    </a>
                    <div class="product-body">
                        <span class="product-cat"><?= e($product['category_name']) ?></span>
                        <h3 class="product-title">
                            <a href="product-details.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a>
                        </h3>
                        <div class="product-price-row">
                            <span class="product-price"><?= formatPrice($product['price']) ?></span>
                            <a href="product-details.php?id=<?= (int)$product['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="promo-banner">
            <div>
                <h3>Fast Delivery &amp; Transparent Order Tracking</h3>
                <p>Pay via Cash on Delivery, Mobile Banking, or Card and follow every status update live.</p>
            </div>
            <a href="products.php" class="btn btn-accent">Start Shopping</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Latest Arrivals</h2>
                <p>Fresh additions to the UrbanCart catalog.</p>
            </div>
            <a href="products.php?sort=newest" class="btn btn-outline-dark btn-sm">See All New</a>
        </div>
        <div class="product-grid">
            <?php foreach ($latestProducts as $product): ?>
                <article class="product-card">
                    <a href="product-details.php?id=<?= (int)$product['id'] ?>" class="product-thumb">
                        <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
                        <?php if ((int)$product['stock'] === 0): ?>
                            <span class="stock-pill out">Out of Stock</span>
                        <?php elseif ((int)$product['stock'] <= 5): ?>
                            <span class="stock-pill low">Only <?= (int)$product['stock'] ?> left</span>
                        <?php endif; ?>
                    </a>
                    <div class="product-body">
                        <span class="product-cat"><?= e($product['category_name']) ?></span>
                        <h3 class="product-title">
                            <a href="product-details.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a>
                        </h3>
                        <div class="product-price-row">
                            <span class="product-price"><?= formatPrice($product['price']) ?></span>
                            <a href="product-details.php?id=<?= (int)$product['id'] ?>" class="btn btn-teal btn-sm">Details</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
