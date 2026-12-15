<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$productId = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($productId <= 0) {
    setFlash('error', 'Invalid product requested.');
    redirect('products.php');
}

$stmt = $pdo->prepare('
    SELECT p.*, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.id = ? AND p.is_active = 1
');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Product not found or unavailable.');
    redirect('products.php');
}

// Fetch related products in the same category
$relStmt = $pdo->prepare('
    SELECT p.*, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
    LIMIT 4
');
$relStmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $relStmt->fetchAll();

$pageTitle = $product['name'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="margin-top:28px;">
    <p style="margin-bottom:16px;font-size:0.9rem;color:#64748b;">
        <a href="index.php">Home</a> /
        <a href="products.php?category=<?= (int)$product['category_id'] ?>"><?= e($product['category_name']) ?></a> /
        <strong><?= e($product['name']) ?></strong>
    </p>

    <div class="details-grid">
        <div class="details-image">
            <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
        </div>

        <div class="details-info">
            <span class="product-cat"><?= e($product['category_name']) ?></span>
            <h1><?= e($product['name']) ?></h1>
            <div class="details-price"><?= formatPrice($product['price']) ?></div>

            <p style="margin:0 0 16px;">
                <?php if ((int)$product['stock'] > 0): ?>
                    <span class="badge badge-success">In Stock (<?= (int)$product['stock'] ?> available)</span>
                <?php else: ?>
                    <span class="badge badge-danger">Out of Stock</span>
                <?php endif; ?>
            </p>

            <p class="details-desc"><?= nl2br(e($product['description'])) ?></p>

            <?php if ((int)$product['stock'] > 0): ?>
                <form action="cart.php" method="POST" style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

                    <div class="qty-control">
                        <button type="button" data-qty="dec" aria-label="Decrease quantity">&minus;</button>
                        <input
                            type="number"
                            name="quantity"
                            value="1"
                            min="1"
                            max="<?= (int)$product['stock'] ?>"
                            aria-label="Quantity"
                            required
                        >
                        <button type="button" data-qty="inc" aria-label="Increase quantity">+</button>
                    </div>

                    <button type="submit" class="btn btn-accent">Add to Cart</button>
                </form>
            <?php else: ?>
                <button type="button" class="btn btn-primary" disabled>Currently Unavailable</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($relatedProducts)): ?>
        <section class="section">
            <div class="section-header">
                <h2>Related Products</h2>
                <a href="products.php?category=<?= (int)$product['category_id'] ?>" class="btn btn-outline-dark btn-sm">More in <?= e($product['category_name']) ?></a>
            </div>
            <div class="product-grid">
                <?php foreach ($relatedProducts as $rel): ?>
                    <article class="product-card">
                        <a href="product-details.php?id=<?= (int)$rel['id'] ?>" class="product-thumb">
                            <img src="<?= e($rel['image']) ?>" alt="<?= e($rel['name']) ?>">
                        </a>
                        <div class="product-body">
                            <span class="product-cat"><?= e($rel['category_name']) ?></span>
                            <h3 class="product-title">
                                <a href="product-details.php?id=<?= (int)$rel['id'] ?>"><?= e($rel['name']) ?></a>
                            </h3>
                            <div class="product-price-row">
                                <span class="product-price"><?= formatPrice($rel['price']) ?></span>
                                <a href="product-details.php?id=<?= (int)$rel['id'] ?>" class="btn btn-primary btn-sm">View</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
