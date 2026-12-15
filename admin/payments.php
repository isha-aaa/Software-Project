<?php
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

requireAdmin();

$paymentStatuses = ['Pending', 'Paid', 'Failed', 'Refunded'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid CSRF token.');
        redirect('payments.php');
    }

    $paymentId = isset($_POST['payment_id']) && ctype_digit((string)$_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
    $status = (string)($_POST['status'] ?? '');

    if ($paymentId > 0 && in_array($status, $paymentStatuses, true)) {
        $upd = $pdo->prepare('UPDATE payments SET status = ? WHERE id = ?');
        $upd->execute([$status, $paymentId]);
        setFlash('success', 'Payment status updated to ' . $status . '.');
    } else {
        setFlash('error', 'Invalid payment status.');
    }
    redirect('payments.php');
}

$payments = $pdo->query('
    SELECT p.*, o.order_number, o.full_name, o.status AS order_status
    FROM payments p
    INNER JOIN orders o ON o.id = p.order_id
    ORDER BY p.created_at DESC
')->fetchAll();

$adminPageTitle = 'Payment Records';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="card table-responsive">
    <h2 style="font-size:1.15rem;margin-bottom:6px;">Payment Records (<?= count($payments) ?>)</h2>
    <p style="margin-top:0;color:#64748b;font-size:0.9rem;">
        Manual payment status tracking for Cash on Delivery, Mobile Banking, and Card (demo prototype).
    </p>

    <?php if (empty($payments)): ?>
        <p style="color:#64748b;">No payment records yet.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>Order Status</th>
                    <th>Payment Status</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $pay): ?>
                    <tr>
                        <td><strong><?= e($pay['order_number']) ?></strong></td>
                        <td><?= e($pay['full_name']) ?></td>
                        <td><?= e($pay['method']) ?></td>
                        <td><strong><?= formatPrice($pay['amount']) ?></strong></td>
                        <td>
                            <span class="badge <?= getStatusBadgeClass($pay['order_status']) ?>">
                                <?= e($pay['order_status']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= getStatusBadgeClass($pay['status']) ?>">
                                <?= e($pay['status']) ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="payments.php" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="payment_id" value="<?= (int)$pay['id'] ?>">
                                <select name="status" class="form-control">
                                    <?php foreach ($paymentStatuses as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $pay['status'] === $st ? 'selected' : '' ?>>
                                            <?= e($st) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-teal btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
