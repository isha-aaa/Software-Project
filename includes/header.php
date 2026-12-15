<?php
/**
 * Shared Customer Header & Navigation Bar
 * Expects $pdo and optional $pageTitle to be set before including.
 */
$pageTitle = isset($pageTitle) ? $pageTitle . ' | UrbanCart' : 'UrbanCart — Online Shopping System';
$currentPage = basename($_SERVER['PHP_SELF']);
$cartCount = isset($pdo) ? getCartCount($pdo) : 0;
$flash = getFlash();
$searchValue = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="index.php" class="brand">
            <span class="brand-icon">UC</span>
            <span class="brand-text">Urban<strong>Cart</strong></span>
        </a>

        <form action="products.php" method="GET" class="header-search">
            <input
                type="text"
                name="search"
                value="<?= e($searchValue) ?>"
                placeholder="Search products, gadgets, apparel..."
                aria-label="Search products"
            >
            <button type="submit" aria-label="Search">Search</button>
        </form>

        <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle navigation">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav">
            <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
            <a href="products.php" class="<?= $currentPage === 'products.php' || $currentPage === 'product-details.php' ? 'active' : '' ?>">Shop</a>
            <?php if (isLoggedIn()): ?>
                <a href="my-orders.php" class="<?= $currentPage === 'my-orders.php' || $currentPage === 'order-details.php' ? 'active' : '' ?>">My Orders</a>
                <?php if (isAdmin()): ?>
                    <a href="admin/index.php" class="nav-admin-link">Admin Panel</a>
                <?php endif; ?>
                <a href="cart.php" class="nav-cart <?= $currentPage === 'cart.php' ? 'active' : '' ?>">
                    Cart
                    <span class="cart-badge"><?= $cartCount ?></span>
                </a>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout (<?= e($_SESSION['user_name'] ?? 'User') ?>)</a>
            <?php else: ?>
                <a href="login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
                <a href="register.php" class="btn btn-accent btn-sm">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container">
        <div class="alert alert-<?= e($flash['type']) ?>" data-auto-dismiss="true">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Close">&times;</button>
        </div>
    </div>
<?php endif; ?>

<main class="site-main">
