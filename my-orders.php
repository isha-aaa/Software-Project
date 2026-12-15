<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$stmt = $pdo->prepare('
    SELECT o.*, p.method AS payment_method, p.status AS payment_status
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
');
$stmt->execute([currentUserId()]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>My Order History</h1>
        <p>Track your past and active UrbanCart orders.</p>
    </div>
</section>

<div class="container">
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <h3>No orders yet</h3>
            <p>Once you place an order, it will appear here with live status updates.</p>
            <a href="products.php" class="btn btn-accent">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="card table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['order_number']) ?></strong></td>
                            <td><?= e(date('M d, Y', strtotime($order['created_at']))) ?></td>
                            <td><strong><?= formatPrice($order['total_amount']) ?></strong></td>
                            <td>
                                <div><?= e($order['payment_method'] ?? 'N/A') ?></div>
                                <span class="badge <?= getStatusBadgeClass($order['payment_status'] ?? 'Pending') ?>">
                                    <?= e($order['payment_status'] ?? 'Pending') ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= getStatusBadgeClass($order['status']) ?>">
                                    <?= e($order['status']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="order-details.php?id=<?= (int)$order['id'] ?>" class="btn btn-outline-dark btn-sm">View Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
