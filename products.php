<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Shop Products';

// Read filter parameters safely
$search = trim((string)($_GET['search'] ?? ''));
$categoryId = isset($_GET['category']) && ctype_digit((string)$_GET['category']) ? (int)$_GET['category'] : 0;
$sort = (string)($_GET['sort'] ?? 'newest');

// Fetch all categories for dropdown
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

// Build parameterized SQL query
$sql = '
    SELECT p.*, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1
';
$params = [];

if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
    $params[] = $categoryId;
}

if ($search !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    default      => 'p.created_at DESC',
};
$sql .= ' ORDER BY ' . $orderBy;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Shop Products</h1>
        <p>Showing <?= count($products) ?> product(s)<?= $search !== '' ? ' matching "' . e($search) . '"' : '' ?>.</p>
    </div>
</section>

<div class="container">
    <form method="GET" action="products.php" class="filter-bar">
        <div class="form-group">
            <label for="search">Keyword Search</label>
            <input type="text" id="search" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Search by product name or description...">
        </div>

        <div class="form-group">
            <label for="category">Category</label>
            <select id="category" name="category" class="form-control">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="sort">Sort By</label>
            <select id="sort" name="sort" class="form-control">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>
        </div>

        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">Apply</button>
            <a href="products.php" class="btn btn-outline-dark">Reset</a>
        </div>
    </form>

    <?php if (empty($products)): ?>
        <div class="empty-state">
            <h3>No products found</h3>
            <p>Try clearing your search keyword or choosing another category.</p>
            <a href="products.php" class="btn btn-primary">Show All Products</a>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <a href="product-details.php?id=<?= (int)$product['id'] ?>" class="product-thumb">
                        <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
                        <?php if ((int)$product['stock'] === 0): ?>
                            <span class="stock-pill out">Out of Stock</span>
                        <?php elseif ((int)$product['stock'] <= 5): ?>
                            <span class="stock-pill low">Only <?= (int)$product['stock'] ?> left</span>
                        <?php else: ?>
                            <span class="stock-pill"><?= (int)$product['stock'] ?> in stock</span>
                        <?php endif; ?>
                    </a>
                    <div class="product-body">
                        <span class="product-cat"><?= e($product['category_name']) ?></span>
                        <h3 class="product-title">
                            <a href="product-details.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a>
                        </h3>
                        <div class="product-price-row">
                            <span class="product-price"><?= formatPrice($product['price']) ?></span>
                            <a href="product-details.php?id=<?= (int)$product['id'] ?>" class="btn btn-primary btn-sm">View</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
