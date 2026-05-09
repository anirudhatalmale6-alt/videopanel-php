<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) { header('Location: /stars'); exit; }

$star = get_star_by_slug($slug);
if (!$star) {
    http_response_code(404);
    $metaTitle = 'Star Not Found';
    require_once __DIR__ . '/header-public.php';
    echo '<div class="container"><div class="not-found"><h1>Star Not Found</h1><p>The star you are looking for does not exist.</p><a href="/stars" class="btn btn-primary">Browse Stars</a></div></div>';
    require_once __DIR__ . '/footer-public.php';
    exit;
}

$metaTitle = $star['name'] . ' Videos';
$metaDescription = $star['bio'] ? truncate_text($star['bio'], 160) : "Watch all videos featuring {$star['name']}.";
if ($star['photo']) {
    $metaImage = SITE_URL . UPLOAD_STARS_URL . '/' . $star['photo'];
}

require_once __DIR__ . '/header-public.php';

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$stmt = db()->prepare('SELECT COUNT(*) FROM video_stars WHERE star_id = ?');
$stmt->execute([$star['id']]);
$total = (int) $stmt->fetchColumn();
$pagination = paginate($total, VIDEOS_PER_PAGE, $page);

// Fetch videos
$stmt = db()->prepare("
    SELECT v.* FROM videos v
    INNER JOIN video_stars vs ON v.id = vs.video_id
    WHERE vs.star_id = ?
    ORDER BY v.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$star['id'], $pagination['per_page'], $pagination['offset']]);
$videos = $stmt->fetchAll();
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a>
            <span>/</span>
            <a href="/stars">Stars</a>
            <span>/</span>
            <span><?= sanitize($star['name']) ?></span>
        </nav>

        <!-- Star Profile -->
        <div class="star-profile" itemscope itemtype="https://schema.org/Person">
            <div class="star-profile-photo">
                <?php if ($star['photo']): ?>
                    <img src="<?= UPLOAD_STARS_URL ?>/<?= sanitize($star['photo']) ?>" alt="<?= sanitize($star['name']) ?>" itemprop="image">
                <?php else: ?>
                    <div class="star-profile-placeholder">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="60"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                <?php endif; ?>
            </div>
            <div class="star-profile-info">
                <h1 class="star-profile-name" itemprop="name"><?= sanitize($star['name']) ?></h1>
                <p class="star-profile-stats"><?= number_format($total) ?> video<?= $total !== 1 ? 's' : '' ?></p>
                <?php if ($star['bio']): ?>
                    <p class="star-profile-bio" itemprop="description"><?= nl2br(sanitize($star['bio'])) ?></p>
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

            <?= render_pagination($pagination, '/star/' . sanitize($star['slug'])) ?>
        <?php else: ?>
            <div class="empty-state"><p>No videos yet for this star.</p></div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/footer-public.php'; ?>
