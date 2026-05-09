<?php
$pageTitle = 'Edit Video';
require_once __DIR__ . '/header.php';
require_admin_login();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . ADMIN_PATH . '/videos.php');
    exit;
}

$video = get_video_by_id($id);
if (!$video) {
    set_flash('error', 'Video not found.');
    header('Location: ' . ADMIN_PATH . '/videos.php');
    exit;
}

$errors = [];
$formData = [
    'title' => $video['title'],
    'description' => $video['description'] ?? '',
    'affiliate_url' => $video['affiliate_url'] ?? '',
    'duration' => $video['duration'] ?? '',
    'featured' => $video['featured'],
    'categories' => get_video_category_ids($id),
    'stars' => get_video_star_ids($id),
    'sites' => get_video_site_ids($id),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($csrf)) {
        $errors[] = 'Invalid security token.';
    }

    $formData['title'] = trim($_POST['title'] ?? '');
    $formData['description'] = trim($_POST['description'] ?? '');
    $formData['affiliate_url'] = trim($_POST['affiliate_url'] ?? '');
    $formData['duration'] = trim($_POST['duration'] ?? '');
    $formData['featured'] = isset($_POST['featured']) ? 1 : 0;
    $formData['categories'] = $_POST['categories'] ?? [];
    $formData['stars'] = $_POST['stars'] ?? [];
    $formData['sites'] = $_POST['sites'] ?? [];

    if (empty($formData['title'])) {
        $errors[] = 'Title is required.';
    }

    if (empty($errors)) {
        $slug = unique_slug(slugify($formData['title']), 'videos', $id);

        // Handle video file upload
        $videoFile = $video['video_file'];
        $fileSize = $video['file_size'];
        $format = $video['format'];
        if (!empty($_FILES['video_file']['name']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            // Delete old video file
            if ($videoFile) {
                delete_file(UPLOAD_VIDEOS . '/' . $videoFile);
            }
            $videoFile = handle_upload($_FILES['video_file'], UPLOAD_VIDEOS);
            if ($videoFile) {
                $fileSize = $_FILES['video_file']['size'];
                $format = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
            }
        }

        // Handle thumbnail upload
        $thumbnail = $video['thumbnail'];
        if (!empty($_FILES['thumbnail']['name'])) {
            if ($thumbnail) {
                delete_file(UPLOAD_THUMBNAILS . '/' . $thumbnail);
            }
            $thumbnail = handle_upload($_FILES['thumbnail'], UPLOAD_THUMBNAILS);
        }

        // Update video
        $now = date('Y-m-d H:i:s');
        $stmt = db()->prepare('
            UPDATE videos SET title = ?, slug = ?, description = ?, affiliate_url = ?,
            video_file = ?, thumbnail = ?, duration = ?, file_size = ?, format = ?,
            featured = ?, updated_at = ?
            WHERE id = ?
        ');
        $stmt->execute([
            $formData['title'], $slug, $formData['description'],
            $formData['affiliate_url'] ?: null, $videoFile, $thumbnail,
            $formData['duration'] ?: null, $fileSize, $format,
            $formData['featured'], $now, $id
        ]);

        // Update category relations
        db()->prepare('DELETE FROM video_categories WHERE video_id = ?')->execute([$id]);
        foreach ($formData['categories'] as $catId) {
            db()->prepare('INSERT INTO video_categories (video_id, category_id) VALUES (?, ?)')->execute([$id, (int)$catId]);
        }

        // Update star relations
        db()->prepare('DELETE FROM video_stars WHERE video_id = ?')->execute([$id]);
        foreach ($formData['stars'] as $starId) {
            db()->prepare('INSERT INTO video_stars (video_id, star_id) VALUES (?, ?)')->execute([$id, (int)$starId]);
        }

        // Update site relations
        db()->prepare('DELETE FROM video_sites WHERE video_id = ?')->execute([$id]);
        foreach ($formData['sites'] as $siteId) {
            db()->prepare('INSERT INTO video_sites (video_id, site_id) VALUES (?, ?)')->execute([$id, (int)$siteId]);
        }

        set_flash('success', "Video updated successfully.");
        header('Location: ' . ADMIN_PATH . '/videos.php');
        exit;
    }
}

$allCategories = get_categories();
$allStars = get_stars();
$allSites = get_sites();
?>

<div class="admin-topbar">
    <h1>Edit Video</h1>
    <a href="<?= ADMIN_PATH ?>/videos.php" class="btn btn-secondary">Back to Videos</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="flash-message flash-error">
        <?php foreach ($errors as $e): ?>
            <p><?= sanitize($e) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="admin-card">
    <form method="POST" enctype="multipart/form-data" class="video-form">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="title">Title *</label>
            <input type="text" id="title" name="title" value="<?= sanitize($formData['title']) ?>" required placeholder="Video title">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="6" placeholder="Video description..."><?= sanitize($formData['description']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group" style="flex: 2;">
                <label for="affiliate_url">Affiliate URL</label>
                <input type="url" id="affiliate_url" name="affiliate_url" value="<?= sanitize($formData['affiliate_url']) ?>" placeholder="https://affiliate-link.com">
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="duration">Duration</label>
                <input type="text" id="duration" name="duration" value="<?= sanitize($formData['duration']) ?>" placeholder="e.g. 12:34 or 754">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group" style="flex: 1;">
                <label for="video_file">Video File</label>
                <input type="file" id="video_file" name="video_file" accept="video/*">
                <?php if ($video['video_file']): ?>
                    <small class="text-muted">Current: <?= sanitize($video['video_file']) ?>
                        <?php if ($video['file_size']): ?> (<?= format_filesize($video['file_size']) ?>)<?php endif; ?>
                    </small>
                <?php endif; ?>
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="thumbnail">Thumbnail</label>
                <input type="file" id="thumbnail" name="thumbnail" accept="image/*">
                <?php if ($video['thumbnail']): ?>
                    <div style="margin-top: 8px;">
                        <img src="<?= UPLOAD_THUMBNAILS_URL ?>/<?= sanitize($video['thumbnail']) ?>" alt="" style="max-width: 200px; border-radius: 8px;">
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Categories -->
        <div class="form-group">
            <label>Categories</label>
            <div class="checkbox-grid">
                <?php foreach ($allCategories as $cat): ?>
                <label class="checkbox-label">
                    <input type="checkbox" name="categories[]" value="<?= $cat['id'] ?>" <?= in_array($cat['id'], $formData['categories']) ? 'checked' : '' ?>>
                    <span><?= sanitize($cat['name']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Stars -->
        <div class="form-group">
            <label>Stars</label>
            <div class="checkbox-grid">
                <?php foreach ($allStars as $star): ?>
                <label class="checkbox-label">
                    <input type="checkbox" name="stars[]" value="<?= $star['id'] ?>" <?= in_array($star['id'], $formData['stars']) ? 'checked' : '' ?>>
                    <span><?= sanitize($star['name']) ?></span>
                </label>
                <?php endforeach; ?>
                <?php if (empty($allStars)): ?>
                    <span class="text-muted">No stars added yet.</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sites -->
        <div class="form-group">
            <label>Sites</label>
            <div class="checkbox-grid">
                <?php foreach ($allSites as $site): ?>
                <label class="checkbox-label">
                    <input type="checkbox" name="sites[]" value="<?= $site['id'] ?>" <?= in_array($site['id'], $formData['sites']) ? 'checked' : '' ?>>
                    <span><?= sanitize($site['name']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Featured -->
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="featured" value="1" <?= $formData['featured'] ? 'checked' : '' ?>>
                <span>Featured Video</span>
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-lg">Update Video</button>
            <a href="<?= ADMIN_PATH ?>/videos.php" class="btn btn-secondary btn-lg">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
