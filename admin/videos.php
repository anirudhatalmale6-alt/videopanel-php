<?php
$pageTitle = 'Videos';
require_once __DIR__ . '/header.php';
require_admin_login();

// Search & pagination
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

// Build query
$where = '';
$params = [];
if ($search) {
    $where = 'WHERE v.title LIKE ? OR v.description LIKE ?';
    $params = ["%{$search}%", "%{$search}%"];
}

// Count total
$countSql = "SELECT COUNT(*) FROM videos v {$where}";
$stmt = db()->prepare($countSql);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$pagination = paginate($total, ADMIN_PER_PAGE, $page);

// Fetch videos
$sql = "SELECT v.* FROM videos v {$where} ORDER BY v.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$videos = $stmt->fetchAll();
?>

<div class="admin-topbar">
    <h1>Videos (<?= number_format($total) ?>)</h1>
    <a href="<?= ADMIN_PATH ?>/video-add.php" class="btn btn-primary">+ Add Video</a>
</div>

<?= render_flash() ?>

<!-- Search -->
<div class="admin-card" style="margin-bottom: 20px;">
    <form method="GET" class="search-form">
        <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="Search videos..." class="search-input">
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search): ?>
            <a href="<?= ADMIN_PATH ?>/videos.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Videos Table -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th style="width: 100px;">Thumb</th>
                <th>Title</th>
                <th>Categories</th>
                <th>Stars</th>
                <th>Views</th>
                <th>Date</th>
                <th style="width: 120px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($videos)): ?>
                <tr><td colspan="7" class="text-center"><?= $search ? 'No results found.' : 'No videos yet.' ?></td></tr>
            <?php else: ?>
                <?php foreach ($videos as $video): ?>
                <?php
                    $cats = get_video_categories($video['id']);
                    $vStars = get_video_stars($video['id']);
                ?>
                <tr>
                    <td>
                        <?php if ($video['thumbnail']): ?>
                            <img src="<?= UPLOAD_THUMBNAILS_URL ?>/<?= sanitize($video['thumbnail']) ?>" alt="" class="table-thumb">
                        <?php else: ?>
                            <div class="table-thumb table-thumb-placeholder"></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= sanitize($video['title']) ?></strong>
                        <?php if ($video['featured']): ?>
                            <span class="badge badge-orange">Featured</span>
                        <?php endif; ?>
                        <?php if ($video['duration']): ?>
                            <br><small class="text-muted"><?= format_duration($video['duration']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php foreach ($cats as $c): ?>
                            <span class="badge"><?= sanitize($c['name']) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <?php foreach ($vStars as $s): ?>
                            <span class="badge"><?= sanitize($s['name']) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td><?= format_views($video['views']) ?></td>
                    <td><?= format_date($video['created_at']) ?></td>
                    <td class="actions">
                        <a href="<?= ADMIN_PATH ?>/video-edit.php?id=<?= $video['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                        <a href="<?= ADMIN_PATH ?>/video-delete.php?id=<?= $video['id'] ?>&csrf=<?= csrf_token() ?>" class="btn btn-sm btn-danger" data-confirm="Delete this video?">Del</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
$paginationBase = ADMIN_PATH . '/videos.php' . ($search ? '?q=' . urlencode($search) : '');
echo render_pagination($pagination, $paginationBase);
?>

<style>
.search-form { display: flex; gap: 10px; align-items: center; }
.search-input { flex: 1; padding: 10px 16px; background: #0a0a0a; border: 1px solid #2a2a2a; border-radius: 8px; color: #fff; font-size: 0.9rem; outline: none; }
.search-input:focus { border-color: #f97316; }
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
