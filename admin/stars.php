<?php
$pageTitle = 'Stars';
require_once __DIR__ . '/header.php';
require_admin_login();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrf)) {
        set_flash('error', 'Invalid security token.');
        header('Location: ' . ADMIN_PATH . '/stars.php');
        exit;
    }

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        if ($name) {
            $slug = unique_slug(slugify($name), 'stars');
            $photo = null;
            if (!empty($_FILES['photo']['name'])) {
                $photo = handle_upload($_FILES['photo'], UPLOAD_STARS);
            }
            $stmt = db()->prepare('INSERT INTO stars (name, slug, photo, bio, sort_order) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $slug, $photo, $bio, $sortOrder]);
            set_flash('success', "Star '{$name}' added.");
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        if ($id && $name) {
            $slug = unique_slug(slugify($name), 'stars', $id);
            // Get current star for photo handling
            $stmt = db()->prepare('SELECT photo FROM stars WHERE id = ?');
            $stmt->execute([$id]);
            $current = $stmt->fetch();

            $photo = $current['photo'] ?? null;
            if (!empty($_FILES['photo']['name'])) {
                // Delete old photo
                if ($photo) {
                    delete_file(UPLOAD_STARS . '/' . $photo);
                }
                $photo = handle_upload($_FILES['photo'], UPLOAD_STARS);
            }

            $stmt = db()->prepare('UPDATE stars SET name = ?, slug = ?, photo = ?, bio = ?, sort_order = ? WHERE id = ?');
            $stmt->execute([$name, $slug, $photo, $bio, $sortOrder, $id]);
            set_flash('success', "Star updated.");
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = db()->prepare('SELECT photo FROM stars WHERE id = ?');
            $stmt->execute([$id]);
            $star = $stmt->fetch();
            if ($star && $star['photo']) {
                delete_file(UPLOAD_STARS . '/' . $star['photo']);
            }
            db()->prepare('DELETE FROM video_stars WHERE star_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM stars WHERE id = ?')->execute([$id]);
            set_flash('success', 'Star deleted.');
        }
    }

    header('Location: ' . ADMIN_PATH . '/stars.php');
    exit;
}

$stars = get_stars();
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editStar = null;
if ($editId) {
    $stmt = db()->prepare('SELECT * FROM stars WHERE id = ?');
    $stmt->execute([$editId]);
    $editStar = $stmt->fetch();
}
?>

<div class="admin-topbar">
    <h1>Stars</h1>
</div>

<?= render_flash() ?>

<!-- Add/Edit Form -->
<div class="admin-card" style="margin-bottom: 30px;">
    <h3><?= $editStar ? 'Edit Star' : 'Add Star' ?></h3>
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editStar ? 'edit' : 'add' ?>">
        <?php if ($editStar): ?>
            <input type="hidden" name="id" value="<?= $editStar['id'] ?>">
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group" style="flex: 2;">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?= sanitize($editStar['name'] ?? '') ?>" required placeholder="Star name">
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="photo">Photo</label>
                <input type="file" id="photo" name="photo" accept="image/*">
                <?php if ($editStar && $editStar['photo']): ?>
                    <small class="text-muted">Current: <?= sanitize($editStar['photo']) ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group" style="flex: 0.5;">
                <label for="sort_order">Order</label>
                <input type="number" id="sort_order" name="sort_order" value="<?= $editStar['sort_order'] ?? 0 ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" rows="3" placeholder="Short biography..."><?= sanitize($editStar['bio'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary"><?= $editStar ? 'Update' : 'Add Star' ?></button>
        <?php if ($editStar): ?>
            <a href="<?= ADMIN_PATH ?>/stars.php" class="btn btn-secondary">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<!-- Stars Grid -->
<div class="stars-grid">
    <?php if (empty($stars)): ?>
        <div class="empty-state"><p>No stars yet.</p></div>
    <?php else: ?>
        <?php foreach ($stars as $star): ?>
        <div class="star-card admin-card">
            <div class="star-card-photo">
                <?php if ($star['photo']): ?>
                    <img src="<?= UPLOAD_STARS_URL ?>/<?= sanitize($star['photo']) ?>" alt="<?= sanitize($star['name']) ?>">
                <?php else: ?>
                    <div class="photo-placeholder">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="40"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                <?php endif; ?>
            </div>
            <div class="star-card-info">
                <h4><?= sanitize($star['name']) ?></h4>
                <p class="text-muted"><?= get_star_video_count($star['id']) ?> videos</p>
                <?php if ($star['bio']): ?>
                    <p class="text-sm text-muted"><?= truncate_text(sanitize($star['bio']), 80) ?></p>
                <?php endif; ?>
            </div>
            <div class="star-card-actions">
                <a href="<?= ADMIN_PATH ?>/stars.php?edit=<?= $star['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                <form method="POST" style="display: inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $star['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete star '<?= sanitize($star['name']) ?>'?">Delete</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
.stars-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
.star-card { text-align: center; padding: 20px; }
.star-card-photo { margin-bottom: 12px; }
.star-card-photo img { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid #2a2a2a; }
.photo-placeholder { width: 100px; height: 100px; border-radius: 50%; background: #2a2a2a; display: flex; align-items: center; justify-content: center; margin: 0 auto; color: #666; }
.star-card-info h4 { color: #fff; margin: 0 0 4px; }
.star-card-actions { margin-top: 12px; display: flex; gap: 8px; justify-content: center; }
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
