<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) { header('Location: /sites'); exit; }

$site = get_site_by_slug($slug);
if (!$site) {
    http_response_code(404);
    $metaTitle = 'Site Not Found';
    require_once __DIR__ . '/header-public.php';
    echo '<div class="container"><div class="not-found"><h1>Site Not Found</h1><p>The site you are looking for does not exist.</p><a href="/sites" class="btn btn-primary">Browse Sites</a></div></div>';
    require_once __DIR__ . '/footer-public.php';
    exit;
}

$metaTitle = $site['name'] . ' Videos';
$metaDescription = "Watch all videos from {$site['name']}. Browse the complete collection.";
if ($site['logo']) {
    $metaImage = SITE_URL . UPLOAD_SITES_URL . '/' . $site['logo'];
}

require_once __DIR__ . '/header-public.php';

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$stmt = db()->prepare('SELECT COUNT(*) FROM video_sites WHERE site_id = ?');
$stmt->execute([$site['id']]);
$total = (int) $stmt->fetchColumn();
$pagination = paginate($total, VIDEOS_PER_PAGE, $page);

// Fetch videos
$stmt = db()->prepare("
    SELECT v.* FROM videos v
    INNER JOIN video_sites vs ON v.id = vs.video_id
    WHERE vs.site_id = ?
    ORDER BY v.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$site['id'], $pagination['per_page'], $pagination['offset']]);
$videos = $stmt->fetchAll();
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a>
            <span>/</span>
            <a href="/sites">Sites</a>
            <span>/</span>
            <span><?= sanitize($site['name']) ?></span>
        </nav>

        <!-- Site Profile -->
        <div class="site-profile">
            <div class="site-profile-logo">
                <?php if ($site['logo']): ?>
                    <img src="<?= UPLOAD_SITES_URL ?>/<?= sanitize($site['logo']) ?>" alt="<?= sanitize($site['name']) ?>">
                <?php else: ?>
                    <div class="site-profile-placeholder"><?= strtoupper(substr($site['name'], 0, 2)) ?></div>
                <?php endif; ?>
            </div>
            <div class="site-profile-info">
                <h1 class="site-profile-name"><?= sanitize($site['name']) ?></h1>
                <p class="site-profile-stats"><?= number_format($total) ?> video<?= $total !== 1 ? 's' : '' ?></p>
                <?php if ($site['url']): ?>
                    <a href="<?= sanitize($site['url']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Visit Site</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($videos)): ?>
            <h2 class="section-title" style="margin-top: 30px;">Videos</h2>
            <div class="video-grid">
                <?php foreach ($videos as $video): ?>
                    <article class="video-card">
                        <a href="/video/<?= sanitize($video['slug']) ?>" class="video-card-thumb">
                            <?php if ($video['thumbnail']): ?>
                                <img src="<?= UPLOAD_THUMBNAILS_URL ?>/<?= sanitize($video['thumbnail']) ?>" alt="<?= sanitize($video['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="thumb-placeholder">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="40"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            <?php endif; ?>
                            <?php if ($video['duration']): ?>
                                <span class="video-duration"><?= format_duration($video['duration']) ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="video-card-info">
                            <h3 class="video-card-title">
                                <a href="/video/<?= sanitize($video['slug']) ?>"><?= sanitize($video['title']) ?></a>
                            </h3>
                            <div class="video-card-meta">
                                <span><?= format_views($video['views']) ?> views</span>
                                <span><?= format_date($video['created_at']) ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?= render_pagination($pagination, '/site/' . sanitize($site['slug'])) ?>
        <?php else: ?>
            <div class="empty-state"><p>No videos from this site yet.</p></div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/footer-public.php'; ?>
