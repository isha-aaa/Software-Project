<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$orderId = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    setFlash('error', 'Invalid order ID.');
    redirect('my-orders.php');
}

// Fetch order and verify ownership (customers cannot view other customers' orders)
$stmt = $pdo->prepare('
    SELECT o.*, p.method AS payment_method, p.status AS payment_status
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.id = ?
');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order || (!isAdmin() && (int)$order['user_id'] !== currentUserId())) {
    setFlash('error', 'Order not found or you do not have permission to view it.');
    redirect('my-orders.php');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Order ' . $order['order_number'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h1>Order <?= e($order['order_number']) ?></h1>
            <p>Placed on <?= e(date('F d, Y \a\t h:i A', strtotime($order['created_at']))) ?></p>
        </div>
        <a href="my-orders.php" class="btn btn-outline-dark btn-sm">&larr; Back to My Orders</a>
    </div>
</section>

<div class="container">
    <div class="cart-layout">
        <div class="card table-responsive">
            <h2>Ordered Items</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Qty</th>
                        <th>Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><strong><?= e($item['product_name']) ?></strong></td>
                            <td><?= formatPrice($item['unit_price']) ?></td>
                            <td><?= (int)$item['quantity'] ?></td>
                            <td><strong><?= formatPrice((float)$item['unit_price'] * (int)$item['quantity']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <aside class="card">
            <h2>Order Summary</h2>
            <div class="summary-row">
                <span>Order Status</span>
                <span class="badge <?= getStatusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span>
            </div>
            <div class="summary-row">
                <span>Payment Method</span>
                <strong><?= e($order['payment_method'] ?? 'N/A') ?></strong>
            </div>
            <div class="summary-row">
                <span>Payment Status</span>
                <span class="badge <?= getStatusBadgeClass($order['payment_status'] ?? 'Pending') ?>">
                    <?= e($order['payment_status'] ?? 'Pending') ?>
                </span>
            </div>
            <div class="summary-total">
                <span>Total Paid / Due</span>
                <span><?= formatPrice($order['total_amount']) ?></span>
            </div>

            <h3 style="margin-top:8px;margin-bottom:8px;font-size:1rem;">Delivery Address</h3>
            <p style="margin:0;color:#475569;font-size:0.92rem;">
                <strong><?= e($order['full_name']) ?></strong><br>
                <?= e($order['phone']) ?><br>
                <?= nl2br(e($order['shipping_address'])) ?><br>
                <?= e($order['city']) ?>
            </p>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
