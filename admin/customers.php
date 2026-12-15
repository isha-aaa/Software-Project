<?php
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

requireAdmin();

$search = trim((string)($_GET['search'] ?? ''));

// Never select the password column when listing customers
$sql = '
    SELECT u.id, u.name, u.email, u.phone, u.address, u.created_at,
           COUNT(o.id) AS order_count,
           COALESCE(SUM(CASE WHEN o.status != "Cancelled" THEN o.total_amount ELSE 0 END), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id
    WHERE u.role = "customer"
';
$params = [];

if ($search !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' GROUP BY u.id ORDER BY u.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$adminPageTitle = 'Customer Records';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="card" style="margin-bottom:20px;">
    <form method="GET" action="customers.php" class="inline-form">
        <input type="text" name="search" class="form-control" style="min-width:260px;" value="<?= e($search) ?>" placeholder="Search by name, email, or phone...">
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <?php if ($search !== ''): ?>
            <a href="customers.php" class="btn btn-outline-dark btn-sm">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="card table-responsive">
    <h2 style="font-size:1.15rem;margin-bottom:14px;">Registered Customers (<?= count($customers) ?>)</h2>
    <?php if (empty($customers)): ?>
        <p style="color:#64748b;">No matching customer records found.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $cust): ?>
                    <tr>
                        <td>#<?= (int)$cust['id'] ?></td>
                        <td>
                            <strong><?= e($cust['name']) ?></strong>
                            <div style="font-size:0.82rem;color:#64748b;"><?= e($cust['email']) ?></div>
                        </td>
                        <td><?= e($cust['phone'] ?: '—') ?></td>
                        <td><?= e($cust['address'] ?: '—') ?></td>
                        <td><span class="badge badge-info"><?= (int)$cust['order_count'] ?></span></td>
                        <td><strong><?= formatPrice($cust['total_spent']) ?></strong></td>
                        <td><?= e(date('M d, Y', strtotime($cust['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
