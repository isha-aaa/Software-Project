<?php
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

requireAdmin();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

// Handle Add / Edit / Delete POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid CSRF token.');
        redirect('products.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = isset($_POST['id']) && ctype_digit((string)$_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $del->execute([$id]);
            setFlash('info', 'Product deleted successfully.');
        }
        redirect('products.php');
    }

    if ($action === 'create' || $action === 'update') {
        $id          = isset($_POST['id']) && ctype_digit((string)$_POST['id']) ? (int)$_POST['id'] : 0;
        $name        = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $price       = (float)($_POST['price'] ?? 0);
        $stock       = (int)($_POST['stock'] ?? 0);
        $categoryId  = isset($_POST['category_id']) && ctype_digit((string)$_POST['category_id']) ? (int)$_POST['category_id'] : 0;
        $imagePath   = trim((string)($_POST['image_url'] ?? ''));
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;

        if (strlen($name) < 2 || strlen($description) < 5 || $price <= 0 || $stock < 0 || $categoryId <= 0) {
            setFlash('error', 'Please fill all required fields with valid price (> 0) and stock (>= 0).');
            redirect($action === 'update' ? 'products.php?edit=' . $id : 'products.php');
        }

        // Check optional file upload
        $uploadError = '';
        if (!empty($_FILES['image_file']['name'])) {
            $uploaded = handleProductImageUpload($_FILES['image_file'], $uploadError);
            if ($uploadError !== '') {
                setFlash('error', $uploadError);
                redirect($action === 'update' ? 'products.php?edit=' . $id : 'products.php');
            }
            if ($uploaded) {
                $imagePath = $uploaded;
            }
        }

        if ($imagePath === '') {
            $imagePath = 'assets/images/products/placeholder.svg';
        }

        if ($action === 'create') {
            $ins = $pdo->prepare('
                INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([$categoryId, $name, $description, $price, $stock, $imagePath, $isFeatured, $isActive]);
            setFlash('success', 'Product "' . $name . '" added successfully.');
        } else {
            $upd = $pdo->prepare('
                UPDATE products
                SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, image = ?, is_featured = ?, is_active = ?
                WHERE id = ?
            ');
            $upd->execute([$categoryId, $name, $description, $price, $stock, $imagePath, $isFeatured, $isActive, $id]);
            setFlash('success', 'Product "' . $name . '" updated successfully.');
        }
        redirect('products.php');
    }
}

// Check if editing an existing product
$editProduct = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $editStmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $editStmt->execute([(int)$_GET['edit']]);
    $editProduct = $editStmt->fetch() ?: null;
}

// Fetch all products
$products = $pdo->query('
    SELECT p.*, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    ORDER BY p.created_at DESC
')->fetchAll();

$adminPageTitle = 'Product Management';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="card" style="margin-bottom:24px;">
    <h2 style="font-size:1.15rem;margin-bottom:16px;">
        <?= $editProduct ? 'Edit Product #' . (int)$editProduct['id'] : 'Add New Product' ?>
    </h2>

    <form method="POST" action="products.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'create' ?>">
        <?php if ($editProduct): ?>
            <input type="hidden" name="id" value="<?= (int)$editProduct['id'] ?>">
        <?php endif; ?>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="name">Product Name *</label>
                <input type="text" id="name" name="name" class="form-control" value="<?= e($editProduct['name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= isset($editProduct) && (int)$editProduct['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Price ($) *</label>
                <input type="number" step="0.01" min="0.01" id="price" name="price" class="form-control" value="<?= e((string)($editProduct['price'] ?? '')) ?>" required>
            </div>

            <div class="form-group">
                <label for="stock">Stock Quantity *</label>
                <input type="number" min="0" id="stock" name="stock" class="form-control" value="<?= e((string)($editProduct['stock'] ?? '10')) ?>" required>
            </div>

            <div class="form-group">
                <label for="image_url">Image Path or URL</label>
                <input type="text" id="image_url" name="image_url" class="form-control" value="<?= e($editProduct['image'] ?? 'assets/images/products/placeholder.svg') ?>" placeholder="assets/images/products/...">
            </div>

            <div class="form-group">
                <label for="image_file">Or Upload Image (JPG, PNG, WEBP, SVG)</label>
                <input type="file" id="image_file" name="image_file" class="form-control" accept="image/*">
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description *</label>
            <textarea id="description" name="description" class="form-control" rows="3" required><?= e($editProduct['description'] ?? '') ?></textarea>
        </div>

        <div style="display:flex;gap:20px;margin-bottom:16px;flex-wrap:wrap;">
            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="is_active" value="1" <?= !isset($editProduct) || (int)$editProduct['is_active'] === 1 ? 'checked' : '' ?>>
                Active (visible in store)
            </label>
            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" <?= isset($editProduct) && (int)$editProduct['is_featured'] === 1 ? 'checked' : '' ?>>
                Featured on Homepage
            </label>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-teal">
                <?= $editProduct ? 'Save Changes' : 'Add Product' ?>
            </button>
            <?php if ($editProduct): ?>
                <a href="products.php" class="btn btn-outline-dark">Cancel Edit</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card table-responsive">
    <h2 style="font-size:1.15rem;margin-bottom:14px;">All Products (<?= count($products) ?>)</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Image</th>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $prod): ?>
                <tr>
                    <td>
                        <img src="../<?= e($prod['image']) ?>" alt="<?= e($prod['name']) ?>" class="thumb-sm">
                    </td>
                    <td>
                        <strong><?= e($prod['name']) ?></strong>
                        <?php if ((int)$prod['is_featured'] === 1): ?>
                            <span class="badge badge-info" style="margin-left:4px;">Featured</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($prod['category_name']) ?></td>
                    <td><?= formatPrice($prod['price']) ?></td>
                    <td>
                        <span class="badge <?= (int)$prod['stock'] === 0 ? 'badge-danger' : ((int)$prod['stock'] <= 5 ? 'badge-warning' : 'badge-success') ?>">
                            <?= (int)$prod['stock'] ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= (int)$prod['is_active'] === 1 ? 'badge-success' : 'badge-neutral' ?>">
                            <?= (int)$prod['is_active'] === 1 ? 'Active' : 'Hidden' ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="products.php?edit=<?= (int)$prod['id'] ?>" class="btn btn-outline-dark btn-sm">Edit</a>
                            <form method="POST" action="products.php" data-confirm="Delete this product permanently?">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
