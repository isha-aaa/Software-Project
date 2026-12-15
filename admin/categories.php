<?php
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid CSRF token.');
        redirect('categories.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = isset($_POST['id']) && ctype_digit((string)$_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            // Prevent deleting a category that still has products
            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
            $countStmt->execute([$id]);
            if ((int)$countStmt->fetchColumn() > 0) {
                setFlash('error', 'Cannot delete category while products are assigned to it.');
            } else {
                $del = $pdo->prepare('DELETE FROM categories WHERE id = ?');
                $del->execute([$id]);
                setFlash('info', 'Category deleted successfully.');
            }
        }
        redirect('categories.php');
    }

    if ($action === 'create' || $action === 'update') {
        $id = isset($_POST['id']) && ctype_digit((string)$_POST['id']) ? (int)$_POST['id'] : 0;
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));

        if (strlen($name) < 2) {
            setFlash('error', 'Category name must be at least 2 characters.');
            redirect('categories.php');
        }

        try {
            if ($action === 'create') {
                $ins = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
                $ins->execute([$name, $description]);
                setFlash('success', 'Category "' . $name . '" created.');
            } else {
                $upd = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
                $upd->execute([$name, $description, $id]);
                setFlash('success', 'Category "' . $name . '" updated.');
            }
        } catch (PDOException $e) {
            setFlash('error', 'A category with that name already exists.');
        }
        redirect('categories.php');
    }
}

$editCategory = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editCategory = $stmt->fetch() ?: null;
}

$categories = $pdo->query('
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name ASC
')->fetchAll();

$adminPageTitle = 'Category Management';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-grid-2">
    <div class="card table-responsive">
        <h2 style="font-size:1.15rem;margin-bottom:14px;">All Categories (<?= count($categories) ?>)</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Products</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>
                            <strong><?= e($cat['name']) ?></strong>
                            <div style="font-size:0.82rem;color:#64748b;"><?= e($cat['description']) ?></div>
                        </td>
                        <td><span class="badge badge-info"><?= (int)$cat['product_count'] ?></span></td>
                        <td>
                            <div style="display:flex;gap:6px;">
                                <a href="categories.php?edit=<?= (int)$cat['id'] ?>" class="btn btn-outline-dark btn-sm">Edit</a>
                                <form method="POST" action="categories.php" data-confirm="Delete this category?">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2 style="font-size:1.15rem;margin-bottom:14px;">
            <?= $editCategory ? 'Edit Category' : 'Create Category' ?>
        </h2>
        <form method="POST" action="categories.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
            <?php if ($editCategory): ?>
                <input type="hidden" name="id" value="<?= (int)$editCategory['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="name">Category Name *</label>
                <input type="text" id="name" name="name" class="form-control" value="<?= e($editCategory['name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3"><?= e($editCategory['description'] ?? '') ?></textarea>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-teal">
                    <?= $editCategory ? 'Update Category' : 'Add Category' ?>
                </button>
                <?php if ($editCategory): ?>
                    <a href="categories.php" class="btn btn-outline-dark">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
