<?php
/**
 * Shared Admin Layout Header & Sidebar
 * Every protected admin page calls requireAdmin() before including this file.
 */
$adminPageTitle = isset($adminPageTitle) ? $adminPageTitle : 'Dashboard';
$currentAdminPage = basename($_SERVER['PHP_SELF']);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminPageTitle) ?> | UrbanCart Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <a href="index.php" class="brand">
            <span class="brand-icon">UC</span>
            <span class="brand-text">Urban<strong>Admin</strong></span>
        </a>

        <nav class="admin-nav">
            <a href="index.php" class="<?= $currentAdminPage === 'index.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="products.php" class="<?= $currentAdminPage === 'products.php' ? 'active' : '' ?>">Products</a>
            <a href="categories.php" class="<?= $currentAdminPage === 'categories.php' ? 'active' : '' ?>">Categories</a>
            <a href="customers.php" class="<?= $currentAdminPage === 'customers.php' ? 'active' : '' ?>">Customers</a>
            <a href="orders.php" class="<?= $currentAdminPage === 'orders.php' ? 'active' : '' ?>">Orders</a>
            <a href="payments.php" class="<?= $currentAdminPage === 'payments.php' ? 'active' : '' ?>">Payments</a>
            <div class="nav-divider"></div>
            <a href="../index.php" target="_blank">View Storefront &nearr;</a>
            <a href="logout.php">Logout</a>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <h1><?= e($adminPageTitle) ?></h1>
            <div style="font-size:0.9rem;color:#475569;">
                Signed in as <strong><?= e($_SESSION['user_name'] ?? 'Admin') ?></strong>
            </div>
        </header>

        <div class="admin-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" style="margin-top:0;margin-bottom:20px;" data-auto-dismiss="true">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            <?php endif; ?>
