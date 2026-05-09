<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) { header('Location: /'); exit; }

$category = get_category_by_slug($slug);
if (!$category) {
    http_response_code(404);
    $metaTitle = 'Category Not Found';
    require_once __DIR__ . '/header-public.php';
    echo '<div class="container"><div class="not-found"><h1>Category Not Found</h1><p>The category you are looking for does not exist.</p><a href="/" class="btn btn-primary">Go Home</a></div></div>';
    require_once __DIR__ . '/footer-public.php';
    exit;
}

$metaTitle = $category['name'] . ' Videos';
$metaDescription = "Browse all {$category['name']} videos. Watch the best {$category['name']} content in our collection.";

require_once __DIR__ . '/header-public.php';

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$stmt = db()->prepare('SELECT COUNT(*) FROM video_categories WHERE category_id = ?');
$stmt->execute([$category['id']]);
$total = (int) $stmt->fetchColumn();
$pagination = paginate($total, VIDEOS_PER_PAGE, $page);

// Fetch videos
$stmt = db()->prepare("
    SELECT v.* FROM videos v
    INNER JOIN video_categories vc ON v.id = vc.video_id
    WHERE vc.category_id = ?
    ORDER BY v.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$category['id'], $pagination['per_page'], $pagination['offset']]);
$videos = $stmt->fetchAll();
?>

<section class="section">
    <div class="container">
        <div class="page-header">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="/">Home</a>
                <span>/</span>
                <span><?= sanitize($category['name']) ?></span>
            </nav>
            <h1 class="page-title"><?= sanitize($category['name']) ?></h1>
            <p class="page-subtitle"><?= number_format($total) ?> video<?= $total !== 1 ? 's' : '' ?></p>
        </div>

        <?php if (!empty($videos)): ?>
            <div class="video-grid">
                <?php foreach ($videos as $video): ?>
                    <article class="video-card" itemscope itemtype="https://schema.org/VideoObject">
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
                            <h3 class="video-card-title" itemprop="name">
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

            <?= render_pagination($pagination, '/category/' . sanitize($category['slug'])) ?>
        <?php else: ?>
            <div class="empty-state">
                <p>No videos in this category yet.</p>
                <a href="/" class="btn btn-primary">Browse All Videos</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/footer-public.php'; ?>
