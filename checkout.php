<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$userId = currentUserId();
$cartId = getOrCreateCartId($pdo, $userId);

// Fetch user info to pre-fill shipping form
$userStmt = $pdo->prepare('SELECT name, email, phone, address FROM users WHERE id = ?');
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

// Fetch cart items
$itemsStmt = $pdo->prepare('
    SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock, p.is_active
    FROM cart_items ci
    INNER JOIN products p ON p.id = ci.product_id
    WHERE ci.cart_id = ?
');
$itemsStmt->execute([$cartId]);
$cartItems = $itemsStmt->fetchAll();

if (empty($cartItems)) {
    setFlash('info', 'Your cart is empty. Add products before checking out.');
    redirect('products.php');
}

$totalAmount = 0.0;
foreach ($cartItems as $item) {
    $totalAmount += (float)$item['price'] * (int)$item['quantity'];
}

$error = '';
$fullName = $user['name'] ?? '';
$phone = $user['phone'] ?? '';
$shippingAddress = $user['address'] ?? '';
$city = '';
$paymentMethod = 'Cash on Delivery';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $shippingAddress = trim((string)($_POST['shipping_address'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $paymentMethod = (string)($_POST['payment_method'] ?? '');

        $allowedMethods = ['Cash on Delivery', 'Mobile Banking', 'Card'];

        if (strlen($fullName) < 2) {
            $error = 'Please enter the recipient full name.';
        } elseif (strlen($phone) < 6) {
            $error = 'Please enter a valid contact phone number.';
        } elseif (strlen($shippingAddress) < 5) {
            $error = 'Please enter a complete delivery address.';
        } elseif (strlen($city) < 2) {
            $error = 'Please enter your city.';
        } elseif (!in_array($paymentMethod, $allowedMethods, true)) {
            $error = 'Please select a valid payment method.';
        } else {
            // Execute order placement inside a database transaction for stock consistency
            try {
                $pdo->beginTransaction();

                // Lock and re-verify every cart product's live stock and price
                $orderTotal = 0.0;
                $verifiedItems = [];

                $lockStmt = $pdo->prepare('SELECT id, name, price, stock, is_active FROM products WHERE id = ? FOR UPDATE');
                $decStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');

                foreach ($cartItems as $item) {
                    $lockStmt->execute([$item['product_id']]);
                    $liveProduct = $lockStmt->fetch();

                    if (!$liveProduct || !(int)$liveProduct['is_active']) {
                        throw new RuntimeException('Product "' . $item['name'] . '" is no longer available.');
                    }

                    $qty = (int)$item['quantity'];
                    if ((int)$liveProduct['stock'] < $qty) {
                        throw new RuntimeException('Insufficient stock for "' . $liveProduct['name'] . '". Only ' . (int)$liveProduct['stock'] . ' left.');
                    }

                    $decStmt->execute([$qty, $liveProduct['id'], $qty]);
                    if ($decStmt->rowCount() !== 1) {
                        throw new RuntimeException('Could not reserve stock for "' . $liveProduct['name'] . '".');
                    }

                    $unitPrice = (float)$liveProduct['price'];
                    $orderTotal += $unitPrice * $qty;

                    $verifiedItems[] = [
                        'product_id'   => (int)$liveProduct['id'],
                        'product_name' => $liveProduct['name'],
                        'unit_price'   => $unitPrice,
                        'quantity'     => $qty,
                    ];
                }

                $orderNumber = generateOrderNumber();

                // 1. Create order record
                $orderStmt = $pdo->prepare('
                    INSERT INTO orders (order_number, user_id, full_name, phone, shipping_address, city, total_amount, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, "Pending")
                ');
                $orderStmt->execute([
                    $orderNumber,
                    $userId,
                    $fullName,
                    $phone,
                    $shippingAddress,
                    $city,
                    round($orderTotal, 2),
                ]);
                $orderId = (int)$pdo->lastInsertId();

                // 2. Save order items with snapshotted prices
                $itemIns = $pdo->prepare('
                    INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity)
                    VALUES (?, ?, ?, ?, ?)
                ');
                foreach ($verifiedItems as $vItem) {
                    $itemIns->execute([
                        $orderId,
                        $vItem['product_id'],
                        $vItem['product_name'],
                        $vItem['unit_price'],
                        $vItem['quantity'],
                    ]);
                }

                // 3. Save payment record (academic prototype: Pending until admin updates)
                $payStmt = $pdo->prepare('
                    INSERT INTO payments (order_id, method, status, amount)
                    VALUES (?, ?, "Pending", ?)
                ');
                $payStmt->execute([$orderId, $paymentMethod, round($orderTotal, 2)]);

                // 4. Clear customer's cart
                $clearCart = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
                $clearCart->execute([$cartId]);

                $pdo->commit();

                setFlash('success', 'Order ' . $orderNumber . ' placed successfully!');
                redirect('order-confirmation.php?id=' . $orderId);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'An error occurred while placing your order. Please try again.';
            }
        }
    }
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Checkout</h1>
        <p>Complete your delivery details and choose your preferred payment method.</p>
    </div>
</section>

<div class="container">
    <?php if ($error !== ''): ?>
        <div class="alert alert-error" style="margin-top:0;margin-bottom:20px;">
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" class="checkout-layout">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="card">
            <h2>1. Delivery Information</h2>

            <div class="form-group">
                <label for="full_name">Recipient Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($fullName) ?>" required>
            </div>

            <div class="form-group">
                <label for="phone">Contact Phone Number *</label>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= e($phone) ?>" placeholder="e.g., 01711-223344" required>
            </div>

            <div class="form-group">
                <label for="shipping_address">Delivery Address *</label>
                <textarea id="shipping_address" name="shipping_address" class="form-control" rows="3" required><?= e($shippingAddress) ?></textarea>
            </div>

            <div class="form-group">
                <label for="city">City *</label>
                <input type="text" id="city" name="city" class="form-control" value="<?= e($city) ?>" placeholder="e.g., Dhaka, Cumilla, Chattogram" required>
            </div>

            <h2 style="margin-top:26px;">2. Payment Method</h2>
            <p style="font-size:0.88rem;color:#64748b;margin-top:-6px;margin-bottom:14px;">
                Academic prototype: no real online payment is charged. Your chosen method is saved with your order.
            </p>

            <div class="payment-options">
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="Cash on Delivery" <?= $paymentMethod === 'Cash on Delivery' ? 'checked' : '' ?>>
                    <div>
                        <strong>Cash on Delivery</strong>
                        <div style="font-size:0.84rem;color:#64748b;">Pay in cash when your order arrives.</div>
                    </div>
                </label>

                <label class="payment-option">
                    <input type="radio" name="payment_method" value="Mobile Banking" <?= $paymentMethod === 'Mobile Banking' ? 'checked' : '' ?>>
                    <div>
                        <strong>Mobile Banking (Demo)</strong>
                        <div style="font-size:0.84rem;color:#64748b;">Record bKash / Nagad / Rocket payment method.</div>
                    </div>
                </label>

                <label class="payment-option">
                    <input type="radio" name="payment_method" value="Card" <?= $paymentMethod === 'Card' ? 'checked' : '' ?>>
                    <div>
                        <strong>Debit / Credit Card (Demo)</strong>
                        <div style="font-size:0.84rem;color:#64748b;">Simulated card selection — no card details required.</div>
                    </div>
                </label>
            </div>
        </div>

        <aside class="card">
            <h2>Order Summary</h2>
            <?php foreach ($cartItems as $item): ?>
                <div class="summary-row">
                    <span><?= e($item['name']) ?> &times; <?= (int)$item['quantity'] ?></span>
                    <strong><?= formatPrice((float)$item['price'] * (int)$item['quantity']) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="summary-row">
                <span>Delivery</span>
                <span style="color:#0d9488;font-weight:600;">Free</span>
            </div>
            <div class="summary-total">
                <span>Total to Pay</span>
                <span><?= formatPrice($totalAmount) ?></span>
            </div>

            <button type="submit" class="btn btn-accent btn-block">Place Order</button>
            <a href="cart.php" class="btn btn-outline-dark btn-block" style="margin-top:10px;">Back to Cart</a>
        </aside>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
