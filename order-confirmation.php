<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$orderId = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    redirect('my-orders.php');
}

// Fetch order and ensure it belongs to the logged-in user (or admin)
$stmt = $pdo->prepare('
    SELECT o.*, p.method AS payment_method, p.status AS payment_status
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.id = ?
');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order || (!isAdmin() && (int)$order['user_id'] !== currentUserId())) {
    setFlash('error', 'Order not found or access denied.');
    redirect('my-orders.php');
}

$pageTitle = 'Order Confirmed';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="margin-top:40px;max-width:680px;">
    <div class="card" style="text-align:center;padding:36px 28px;">
        <div style="width:64px;height:64px;border-radius:50%;background:#dcfce7;color:#166534;font-size:2rem;display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
            &#10003;
        </div>
        <h1 style="margin:0 0 8px;color:#0f2440;">Thank You for Your Order!</h1>
        <p style="color:#64748b;margin:0 0 22px;">
            Your order <strong><?= e($order['order_number']) ?></strong> has been received and is now <strong><?= e($order['status']) ?></strong>.
        </p>

        <div style="text-align:left;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:18px;margin-bottom:24px;">
            <div class="summary-row">
                <span>Order Number</span>
                <strong><?= e($order['order_number']) ?></strong>
            </div>
            <div class="summary-row">
                <span>Total Amount</span>
                <strong><?= formatPrice($order['total_amount']) ?></strong>
            </div>
            <div class="summary-row">
                <span>Payment Method</span>
                <strong><?= e($order['payment_method'] ?? 'N/A') ?></strong>
            </div>
            <div class="summary-row" style="border-bottom:none;">
                <span>Delivery Address</span>
                <span><?= e($order['shipping_address']) ?>, <?= e($order['city']) ?></span>
            </div>
        </div>

        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="order-details.php?id=<?= (int)$order['id'] ?>" class="btn btn-primary">View Order Details</a>
            <a href="my-orders.php" class="btn btn-outline-dark">My Orders</a>
            <a href="products.php" class="btn btn-accent">Continue Shopping</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
