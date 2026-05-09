<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/header.php';
require_admin_login();

// Get counts
$videoCount = db()->query('SELECT COUNT(*) FROM videos')->fetchColumn();
$categoryCount = db()->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$starCount = db()->query('SELECT COUNT(*) FROM stars')->fetchColumn();
$siteCount = db()->query('SELECT COUNT(*) FROM sites')->fetchColumn();
$totalViews = db()->query('SELECT COALESCE(SUM(views), 0) FROM videos')->fetchColumn();

// Recent 5 videos
$recentVideos = db()->query('SELECT * FROM videos ORDER BY created_at DESC LIMIT 5')->fetchAll();
?>

<div class="admin-topbar">
    <h1>Dashboard</h1>
    <span class="admin-user">Welcome, <?= sanitize(admin_username()) ?></span>
</div>

<?= render_flash() ?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?= number_format($videoCount) ?></div>
        <div class="stat-label">Videos</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($categoryCount) ?></div>
        <div class="stat-label">Categories</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($starCount) ?></div>
        <div class="stat-label">Stars</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($siteCount) ?></div>
        <div class="stat-label">Sites</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= format_views($totalViews) ?></div>
        <div class="stat-label">Total Views</div>
    </div>
</div>

<div class="admin-section">
    <div class="section-header">
        <h2>Recent Videos</h2>
        <a href="<?= ADMIN_PATH ?>/video-add.php" class="btn btn-primary">+ Add Video</a>
    </div>

    <?php if (empty($recentVideos)): ?>
        <div class="empty-state">
            <p>No videos yet. <a href="<?= ADMIN_PATH ?>/video-add.php">Add your first video</a>.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">Thumb</th>
                        <th>Title</th>
                        <th>Views</th>
                        <th>Date</th>
                        <th style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentVideos as $video): ?>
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
                        </td>
                        <td><?= format_views($video['views']) ?></td>
                        <td><?= format_date($video['created_at']) ?></td>
                        <td class="actions">
                            <a href="<?= ADMIN_PATH ?>/video-edit.php?id=<?= $video['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                            <a href="<?= ADMIN_PATH ?>/video-delete.php?id=<?= $video['id'] ?>&csrf=<?= csrf_token() ?>" class="btn btn-sm btn-danger" data-confirm="Delete this video?">Del</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 30px; }
.stat-card { background: #1a1a1a; border: 1px solid #2a2a2a; border-radius: 12px; padding: 24px; text-align: center; }
.stat-number { font-size: 2rem; font-weight: 700; color: #f97316; }
.stat-label { color: #9ca3af; font-size: 0.875rem; margin-top: 4px; }
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
