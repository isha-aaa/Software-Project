<?php
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

requireAdmin();

$allStatuses = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

// Sensible status transition rules
$validTransitions = [
    'Pending'    => ['Confirmed', 'Processing', 'Cancelled'],
    'Confirmed'  => ['Processing', 'Shipped', 'Cancelled'],
    'Processing' => ['Shipped', 'Cancelled'],
    'Shipped'    => ['Delivered'],
    'Delivered'  => [],
    'Cancelled'  => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid CSRF token.');
        redirect('orders.php');
    }

    $orderId = isset($_POST['order_id']) && ctype_digit((string)$_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    $newStatus = (string)($_POST['status'] ?? '');

    if ($orderId <= 0 || !in_array($newStatus, $allStatuses, true)) {
        setFlash('error', 'Invalid order status update request.');
        redirect('orders.php');
    }

    $stmt = $pdo->prepare('SELECT id, order_number, status FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        setFlash('error', 'Order not found.');
        redirect('orders.php');
    }

    $currentStatus = $order['status'];
    if ($currentStatus === $newStatus) {
        redirect('orders.php');
    }

    if (!in_array($newStatus, $validTransitions[$currentStatus] ?? [], true)) {
        setFlash('error', 'Cannot change order ' . $order['order_number'] . ' from "' . $currentStatus . '" to "' . $newStatus . '".');
        redirect('orders.php');
    }

    try {
        $pdo->beginTransaction();

        // Restore product stock when an order is cancelled
        if ($newStatus === 'Cancelled') {
            $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll();

            $restoreStmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($items as $item) {
                if (!empty($item['product_id'])) {
                    $restoreStmt->execute([(int)$item['quantity'], (int)$item['product_id']]);
                }
            }
        }

        $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $upd->execute([$newStatus, $orderId]);

        $pdo->commit();
        setFlash('success', 'Order ' . $order['order_number'] . ' updated to ' . $newStatus . '.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', 'Could not update order status.');
    }

    redirect('orders.php');
}

// Filters
$statusFilter = (string)($_GET['status'] ?? '');
$search = trim((string)($_GET['search'] ?? ''));

$sql = '
    SELECT o.*, u.email AS customer_email, p.method AS payment_method, p.status AS payment_status
    FROM orders o
    INNER JOIN users u ON u.id = o.user_id
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE 1=1
';
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allStatuses, true)) {
    $sql .= ' AND o.status = ?';
    $params[] = $statusFilter;
}

if ($search !== '') {
    $sql .= ' AND (o.order_number LIKE ? OR o.full_name LIKE ? OR u.email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY o.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Optional inspect order items
$selectedOrder = null;
$selectedItems = [];
if (isset($_GET['view']) && ctype_digit((string)$_GET['view'])) {
    $viewId = (int)$_GET['view'];
    foreach ($orders as $ord) {
        if ((int)$ord['id'] === $viewId) {
            $selectedOrder = $ord;
            break;
        }
    }
    if ($selectedOrder) {
        $iStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $iStmt->execute([$viewId]);
        $selectedItems = $iStmt->fetchAll();
    }
}

$adminPageTitle = 'Order Management';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="card" style="margin-bottom:20px;">
    <form method="GET" action="orders.php" class="inline-form">
        <input type="text" name="search" class="form-control" style="min-width:220px;" value="<?= e($search) ?>" placeholder="Order #, customer name or email...">
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <?php foreach ($allStatuses as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="orders.php" class="btn btn-outline-dark btn-sm">Reset</a>
    </form>
</div>

<?php if ($selectedOrder): ?>
    <div class="card" style="margin-bottom:20px;border-left:4px solid #0d9488;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h2 style="margin:0;font-size:1.1rem;">Order Details: <?= e($selectedOrder['order_number']) ?></h2>
            <a href="orders.php" class="btn btn-outline-dark btn-sm">Close</a>
        </div>
        <p style="margin:0 0 12px;font-size:0.9rem;color:#475569;">
            <strong>Recipient:</strong> <?= e($selectedOrder['full_name']) ?> (<?= e($selectedOrder['phone']) ?>) &mdash;
            <?= e($selectedOrder['shipping_address']) ?>, <?= e($selectedOrder['city']) ?>
        </p>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Unit Price</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($selectedItems as $item): ?>
                    <tr>
                        <td><?= e($item['product_name']) ?></td>
                        <td><?= formatPrice($item['unit_price']) ?></td>
                        <td><?= (int)$item['quantity'] ?></td>
                        <td><strong><?= formatPrice((float)$item['unit_price'] * (int)$item['quantity']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="card table-responsive">
    <h2 style="font-size:1.15rem;margin-bottom:14px;">All Orders (<?= count($orders) ?>)</h2>
    <?php if (empty($orders)): ?>
        <p style="color:#64748b;">No orders match your filter.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Update Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php $nextOptions = $validTransitions[$order['status']] ?? []; ?>
                    <tr>
                        <td>
                            <strong><?= e($order['order_number']) ?></strong><br>
                            <a href="orders.php?view=<?= (int)$order['id'] ?>" style="font-size:0.8rem;color:#0d9488;font-weight:600;">View Items</a>
                        </td>
                        <td>
                            <?= e($order['full_name']) ?>
                            <div style="font-size:0.8rem;color:#64748b;"><?= e($order['customer_email']) ?></div>
                        </td>
                        <td><?= e(date('M d, Y', strtotime($order['created_at']))) ?></td>
                        <td><strong><?= formatPrice($order['total_amount']) ?></strong></td>
                        <td>
                            <div style="font-size:0.85rem;"><?= e($order['payment_method'] ?? 'N/A') ?></div>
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
                            <?php if (empty($nextOptions)): ?>
                                <span style="font-size:0.82rem;color:#64748b;">Finalized</span>
                            <?php else: ?>
                                <form method="POST" action="orders.php" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <select name="status" class="form-control">
                                        <?php foreach ($nextOptions as $opt): ?>
                                            <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-teal btn-sm">Update</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
