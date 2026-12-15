<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$userId = currentUserId();
$cartId = getOrCreateCartId($pdo, $userId);

// Handle POST actions: add, update, remove
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid request token. Please try again.');
        redirect('cart.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $productId = isset($_POST['product_id']) && ctype_digit((string)$_POST['product_id'])
        ? (int)$_POST['product_id']
        : 0;

    if ($productId <= 0) {
        setFlash('error', 'Invalid product selected.');
        redirect('cart.php');
    }

    if ($action === 'add') {
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));

        $prodStmt = $pdo->prepare('SELECT id, name, stock, is_active FROM products WHERE id = ?');
        $prodStmt->execute([$productId]);
        $product = $prodStmt->fetch();

        if (!$product || !(int)$product['is_active']) {
            setFlash('error', 'This product is no longer available.');
            redirect('products.php');
        }

        if ((int)$product['stock'] < 1) {
            setFlash('error', 'Sorry, this product is currently out of stock.');
            redirect('product-details.php?id=' . $productId);
        }

        // Check if already in cart
        $existingStmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?');
        $existingStmt->execute([$cartId, $productId]);
        $existing = $existingStmt->fetch();

        $newQty = $existing ? ((int)$existing['quantity'] + $quantity) : $quantity;
        if ($newQty > (int)$product['stock']) {
            setFlash('error', 'Only ' . (int)$product['stock'] . ' unit(s) of "' . $product['name'] . '" are available.');
            redirect('product-details.php?id=' . $productId);
        }

        if ($existing) {
            $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
            $upd->execute([$newQty, $existing['id']]);
        } else {
            $ins = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
            $ins->execute([$cartId, $productId, $newQty]);
        }

        setFlash('success', '"' . $product['name'] . '" added to your cart.');
        redirect('cart.php');
    }

    if ($action === 'update') {
        $quantity = (int)($_POST['quantity'] ?? 0);
        if ($quantity < 1) {
            setFlash('error', 'Quantity must be at least 1.');
            redirect('cart.php');
        }

        $prodStmt = $pdo->prepare('SELECT name, stock, is_active FROM products WHERE id = ?');
        $prodStmt->execute([$productId]);
        $product = $prodStmt->fetch();

        if (!$product || !(int)$product['is_active']) {
            setFlash('error', 'Product is unavailable.');
            redirect('cart.php');
        }

        if ($quantity > (int)$product['stock']) {
            setFlash('error', 'Only ' . (int)$product['stock'] . ' unit(s) available for "' . $product['name'] . '".');
            redirect('cart.php');
        }

        $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?');
        $upd->execute([$quantity, $cartId, $productId]);
        setFlash('success', 'Cart quantity updated.');
        redirect('cart.php');
    }

    if ($action === 'remove') {
        $del = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?');
        $del->execute([$cartId, $productId]);
        setFlash('info', 'Item removed from cart.');
        redirect('cart.php');
    }
}

// Load current cart items with live product price and stock
$itemsStmt = $pdo->prepare('
    SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock, p.image, p.is_active
    FROM cart_items ci
    INNER JOIN products p ON p.id = ci.product_id
    WHERE ci.cart_id = ?
    ORDER BY ci.id DESC
');
$itemsStmt->execute([$cartId]);
$cartItems = $itemsStmt->fetchAll();

$subtotal = 0.0;
$hasStockIssue = false;
foreach ($cartItems as $item) {
    $subtotal += (float)$item['price'] * (int)$item['quantity'];
    if (!(int)$item['is_active'] || (int)$item['quantity'] > (int)$item['stock']) {
        $hasStockIssue = true;
    }
}

$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Your Shopping Cart</h1>
        <p>Review your items, adjust quantities, and proceed to checkout.</p>
    </div>
</section>

<div class="container">
    <?php if (empty($cartItems)): ?>
        <div class="empty-state">
            <h3>Your cart is empty</h3>
            <p>Browse our catalog and add items you love to get started.</p>
            <a href="products.php" class="btn btn-accent">Explore Products</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="card table-responsive">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <?php $lineTotal = (float)$item['price'] * (int)$item['quantity']; ?>
                            <tr>
                                <td>
                                    <div class="cart-product-cell">
                                        <img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>">
                                        <div>
                                            <a href="product-details.php?id=<?= (int)$item['product_id'] ?>" style="font-weight:600;color:#0f2440;">
                                                <?= e($item['name']) ?>
                                            </a>
                                            <div style="font-size:0.8rem;color:#64748b;">
                                                Available stock: <?= (int)$item['stock'] ?>
                                            </div>
                                            <?php if ((int)$item['quantity'] > (int)$item['stock']): ?>
                                                <div style="font-size:0.8rem;color:#dc2626;font-weight:600;">
                                                    Exceeds available stock! Please reduce quantity.
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= formatPrice($item['price']) ?></td>
                                <td>
                                    <form method="POST" action="cart.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                                        <input
                                            type="number"
                                            name="quantity"
                                            value="<?= (int)$item['quantity'] ?>"
                                            min="1"
                                            max="<?= max(1, (int)$item['stock']) ?>"
                                            class="form-control"
                                            style="width:74px;"
                                            required
                                        >
                                        <button type="submit" class="btn btn-outline-dark btn-sm">Update</button>
                                    </form>
                                </td>
                                <td><strong><?= formatPrice($lineTotal) ?></strong></td>
                                <td>
                                    <form method="POST" action="cart.php" data-confirm="Remove this item from your cart?">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <aside class="card">
                <h2>Order Summary</h2>
                <div class="summary-row">
                    <span>Items Subtotal</span>
                    <strong><?= formatPrice($subtotal) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery Fee</span>
                    <span style="color:#0d9488;font-weight:600;">Free</span>
                </div>
                <div class="summary-total">
                    <span>Total Amount</span>
                    <span><?= formatPrice($subtotal) ?></span>
                </div>

                <?php if ($hasStockIssue): ?>
                    <p style="color:#dc2626;font-size:0.88rem;margin-top:0;">
                        Please update out-of-stock or excess quantities before checking out.
                    </p>
                    <button type="button" class="btn btn-accent btn-block" disabled>Proceed to Checkout</button>
                <?php else: ?>
                    <a href="checkout.php" class="btn btn-accent btn-block">Proceed to Checkout</a>
                <?php endif; ?>

                <a href="products.php" class="btn btn-outline-dark btn-block" style="margin-top:10px;">Continue Shopping</a>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
