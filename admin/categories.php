<?php
$pageTitle = 'Categories';
require_once __DIR__ . '/header.php';
require_admin_login();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf)) {
        set_flash('error', 'Invalid security token. Please try again.');
        header('Location: ' . ADMIN_PATH . '/categories.php');
        exit;
    }

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        if ($name) {
            $slug = unique_slug(slugify($name), 'categories');
            $stmt = db()->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, ?)');
            $stmt->execute([$name, $slug, $sortOrder]);
            set_flash('success', "Category '{$name}' added.");
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        if ($id && $name) {
            $slug = unique_slug(slugify($name), 'categories', $id);
            $stmt = db()->prepare('UPDATE categories SET name = ?, slug = ?, sort_order = ? WHERE id = ?');
            $stmt->execute([$name, $slug, $sortOrder, $id]);
            set_flash('success', "Category updated.");
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            db()->prepare('DELETE FROM video_categories WHERE category_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            set_flash('success', 'Category deleted.');
        }
    }

    header('Location: ' . ADMIN_PATH . '/categories.php');
    exit;
}

$categories = get_categories();
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
?>

<div class="admin-topbar">
    <h1>Categories</h1>
</div>

<?= render_flash() ?>

<!-- Add Form -->
<div class="admin-card" style="margin-bottom: 30px;">
    <h3><?= $editId ? 'Edit Category' : 'Add Category' ?></h3>
    <?php
    $editCat = null;
    if ($editId) {
        $stmt = db()->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$editId]);
        $editCat = $stmt->fetch();
    }
    ?>
    <form method="POST" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editCat ? 'edit' : 'add' ?>">
        <?php if ($editCat): ?>
            <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
        <?php endif; ?>
        <div class="form-row">
            <div class="form-group" style="flex: 2;">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?= sanitize($editCat['name'] ?? '') ?>" required placeholder="Category name">
            </div>
            <div class="form-group" style="flex: 0.5;">
                <label for="sort_order">Order</label>
                <input type="number" id="sort_order" name="sort_order" value="<?= $editCat['sort_order'] ?? 0 ?>">
            </div>
            <div class="form-group" style="align-self: flex-end;">
                <button type="submit" class="btn btn-primary"><?= $editCat ? 'Update' : 'Add' ?></button>
                <?php if ($editCat): ?>
                    <a href="<?= ADMIN_PATH ?>/categories.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<!-- Categories Table -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Slug</th>
                <th>Videos</th>
                <th>Order</th>
                <th style="width: 150px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($categories)): ?>
                <tr><td colspan="5" class="text-center">No categories yet.</td></tr>
            <?php else: ?>
                <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><strong><?= sanitize($cat['name']) ?></strong></td>
                    <td class="text-muted"><?= sanitize($cat['slug']) ?></td>
                    <td><?= get_category_video_count($cat['id']) ?></td>
                    <td><?= $cat['sort_order'] ?></td>
                    <td class="actions">
                        <a href="<?= ADMIN_PATH ?>/categories.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                        <form method="POST" style="display: inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete category '<?= sanitize($cat['name']) ?>'?">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
