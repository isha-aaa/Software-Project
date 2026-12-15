<?php
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

requireAdmin();

$totalProducts  = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCustomers = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "customer"')->fetchColumn();
$totalOrders    = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
// Cancelled orders are excluded from completed/valid revenue
$totalRevenue   = (float)$pdo->query('SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != "Cancelled"')->fetchColumn();

$recentOrders = $pdo->query('
    SELECT o.id, o.order_number, o.full_name, o.total_amount, o.status, o.created_at
    FROM orders o
    ORDER BY o.created_at DESC
    LIMIT 6
')->fetchAll();

$lowStockProducts = $pdo->query('
    SELECT p.id, p.name, p.stock, p.price, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.stock <= 5
    ORDER BY p.stock ASC
    LIMIT 8
')->fetchAll();

$adminPageTitle = 'Dashboard Overview';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Products</div>
        <div class="stat-value"><?= $totalProducts ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Customers</div>
        <div class="stat-value"><?= $totalCustomers ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Orders</div>
        <div class="stat-value"><?= $totalOrders ?></div>
    </div>
    <div class="stat-card accent">
        <div class="stat-label">Valid Sales Revenue</div>
        <div class="stat-value"><?= formatPrice($totalRevenue) ?></div>
    </div>
</div>

<div class="admin-grid-2">
    <div class="card table-responsive">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h2 style="margin:0;font-size:1.15rem;">Recent Orders</h2>
            <a href="orders.php" class="btn btn-outline-dark btn-sm">View All</a>
        </div>
        <?php if (empty($recentOrders)): ?>
            <p style="color:#64748b;">No orders recorded yet.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['order_number']) ?></strong></td>
                            <td><?= e($order['full_name']) ?></td>
                            <td><?= formatPrice($order['total_amount']) ?></td>
                            <td>
                                <span class="badge <?= getStatusBadgeClass($order['status']) ?>">
                                    <?= e($order['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="card table-responsive">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h2 style="margin:0;font-size:1.15rem;">Low Stock Alerts (&le; 5)</h2>
            <a href="products.php" class="btn btn-outline-dark btn-sm">Manage Stock</a>
        </div>
        <?php if (empty($lowStockProducts)): ?>
            <p style="color:#64748b;">All products have healthy stock levels.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lowStockProducts as $prod): ?>
                        <tr>
                            <td><strong><?= e($prod['name']) ?></strong></td>
                            <td><?= e($prod['category_name']) ?></td>
                            <td>
                                <span class="badge <?= (int)$prod['stock'] === 0 ? 'badge-danger' : 'badge-warning' ?>">
                                    <?= (int)$prod['stock'] ?> left
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
