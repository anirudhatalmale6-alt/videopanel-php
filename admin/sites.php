<?php
$pageTitle = 'Sites';
require_once __DIR__ . '/header.php';
require_admin_login();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf)) {
        set_flash('error', 'Invalid security token.');
        header('Location: ' . ADMIN_PATH . '/sites.php');
        exit;
    }

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        if ($name) {
            $slug = unique_slug(slugify($name), 'sites');
            $logo = null;
            if (!empty($_FILES['logo']['name'])) {
                $logo = handle_upload($_FILES['logo'], UPLOAD_SITES);
            }
            $stmt = db()->prepare('INSERT INTO sites (name, slug, logo, url, sort_order) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $slug, $logo, $url, $sortOrder]);
            set_flash('success', "Site '{$name}' added.");
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        if ($id && $name) {
            $slug = unique_slug(slugify($name), 'sites', $id);
            $stmt = db()->prepare('SELECT logo FROM sites WHERE id = ?');
            $stmt->execute([$id]);
            $current = $stmt->fetch();

            $logo = $current['logo'] ?? null;
            if (!empty($_FILES['logo']['name'])) {
                if ($logo) {
                    delete_file(UPLOAD_SITES . '/' . $logo);
                }
                $logo = handle_upload($_FILES['logo'], UPLOAD_SITES);
            }

            $stmt = db()->prepare('UPDATE sites SET name = ?, slug = ?, logo = ?, url = ?, sort_order = ? WHERE id = ?');
            $stmt->execute([$name, $slug, $logo, $url, $sortOrder, $id]);
            set_flash('success', "Site updated.");
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = db()->prepare('SELECT logo FROM sites WHERE id = ?');
            $stmt->execute([$id]);
            $site = $stmt->fetch();
            if ($site && $site['logo']) {
                delete_file(UPLOAD_SITES . '/' . $site['logo']);
            }
            db()->prepare('DELETE FROM video_sites WHERE site_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM sites WHERE id = ?')->execute([$id]);
            set_flash('success', 'Site deleted.');
        }
    }

    header('Location: ' . ADMIN_PATH . '/sites.php');
    exit;
}

$sites = get_sites();
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editSite = null;
if ($editId) {
    $stmt = db()->prepare('SELECT * FROM sites WHERE id = ?');
    $stmt->execute([$editId]);
    $editSite = $stmt->fetch();
}
?>

<div class="admin-topbar">
    <h1>Sites</h1>
</div>

<?= render_flash() ?>

<!-- Add/Edit Form -->
<div class="admin-card" style="margin-bottom: 30px;">
    <h3><?= $editSite ? 'Edit Site' : 'Add Site' ?></h3>
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editSite ? 'edit' : 'add' ?>">
        <?php if ($editSite): ?>
            <input type="hidden" name="id" value="<?= $editSite['id'] ?>">
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group" style="flex: 1.5;">
                <label for="name">Site Name</label>
                <input type="text" id="name" name="name" value="<?= sanitize($editSite['name'] ?? '') ?>" required placeholder="Site name">
            </div>
            <div class="form-group" style="flex: 2;">
                <label for="url">URL</label>
                <input type="url" id="url" name="url" value="<?= sanitize($editSite['url'] ?? '') ?>" placeholder="https://example.com">
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="logo">Logo</label>
                <input type="file" id="logo" name="logo" accept="image/*">
                <?php if ($editSite && $editSite['logo']): ?>
                    <small class="text-muted">Current: <?= sanitize($editSite['logo']) ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group" style="flex: 0.4;">
                <label for="sort_order">Order</label>
                <input type="number" id="sort_order" name="sort_order" value="<?= $editSite['sort_order'] ?? 0 ?>">
            </div>
        </div>

        <button type="submit" class="btn btn-primary"><?= $editSite ? 'Update' : 'Add Site' ?></button>
        <?php if ($editSite): ?>
            <a href="<?= ADMIN_PATH ?>/sites.php" class="btn btn-secondary">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<!-- Sites Table -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th style="width: 60px;">Logo</th>
                <th>Name</th>
                <th>URL</th>
                <th>Videos</th>
                <th>Order</th>
                <th style="width: 150px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($sites)): ?>
                <tr><td colspan="6" class="text-center">No sites yet.</td></tr>
            <?php else: ?>
                <?php foreach ($sites as $site): ?>
                <tr>
                    <td>
                        <?php if ($site['logo']): ?>
                            <img src="<?= UPLOAD_SITES_URL ?>/<?= sanitize($site['logo']) ?>" alt="" class="table-logo">
                        <?php else: ?>
                            <div class="table-logo table-logo-placeholder"></div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= sanitize($site['name']) ?></strong></td>
                    <td>
                        <?php if ($site['url']): ?>
                            <a href="<?= sanitize($site['url']) ?>" target="_blank" class="text-muted"><?= sanitize($site['url']) ?></a>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td><?= get_site_video_count($site['id']) ?></td>
                    <td><?= $site['sort_order'] ?></td>
                    <td class="actions">
                        <a href="<?= ADMIN_PATH ?>/sites.php?edit=<?= $site['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                        <form method="POST" style="display: inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $site['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete site '<?= sanitize($site['name']) ?>'?">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
.table-logo { width: 40px; height: 40px; border-radius: 6px; object-fit: cover; }
.table-logo-placeholder { width: 40px; height: 40px; border-radius: 6px; background: #2a2a2a; }
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
