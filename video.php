<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) { header('Location: /'); exit; }

$video = get_video_by_slug($slug);
if (!$video) {
    http_response_code(404);
    $metaTitle = 'Video Not Found';
    require_once __DIR__ . '/header-public.php';
    echo '<div class="container"><div class="not-found"><h1>Video Not Found</h1><p>The video you are looking for does not exist.</p><a href="/" class="btn btn-primary">Go Home</a></div></div>';
    require_once __DIR__ . '/footer-public.php';
    exit;
}

// Increment view count
increment_views($video['id']);
$video['views']++; // Reflect in current display

// Get relations
$videoCats = get_video_categories($video['id']);
$videoStars = get_video_stars($video['id']);
$videoSites = get_video_sites($video['id']);

// Meta tags
$metaTitle = $video['title'];
$metaDescription = $video['description'] ? truncate_text($video['description'], 160) : "Watch {$video['title']}. Duration: " . format_duration($video['duration']);
if ($video['thumbnail']) {
    $metaImage = SITE_URL . UPLOAD_THUMBNAILS_URL . '/' . $video['thumbnail'];
}

// Related videos (same categories, exclude current)
$relatedVideos = [];
if (!empty($videoCats)) {
    $catIds = array_column($videoCats, 'id');
    $placeholders = implode(',', array_fill(0, count($catIds), '?'));
    $params = array_merge($catIds, [$video['id']]);
    $stmt = db()->prepare("
        SELECT DISTINCT v.* FROM videos v
        INNER JOIN video_categories vc ON v.id = vc.video_id
        WHERE vc.category_id IN ({$placeholders}) AND v.id != ?
        ORDER BY v.created_at DESC LIMIT 6
    ");
    $stmt->execute($params);
    $relatedVideos = $stmt->fetchAll();
}

require_once __DIR__ . '/header-public.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a>
            <?php if (!empty($videoCats)): ?>
                <span>/</span>
                <a href="/category/<?= sanitize($videoCats[0]['slug']) ?>"><?= sanitize($videoCats[0]['name']) ?></a>
            <?php endif; ?>
            <span>/</span>
            <span><?= sanitize($video['title']) ?></span>
        </nav>

        <div class="video-detail" itemscope itemtype="https://schema.org/VideoObject">
            <!-- Video Player -->
            <div class="video-player-wrap">
                <?php if ($video['video_file']): ?>
                    <video class="video-player" controls preload="metadata" poster="<?= $video['thumbnail'] ? UPLOAD_THUMBNAILS_URL . '/' . sanitize($video['thumbnail']) : '' ?>">
                        <source src="<?= UPLOAD_VIDEOS_URL ?>/<?= sanitize($video['video_file']) ?>" type="video/<?= sanitize($video['format'] ?? 'mp4') ?>">
                        Your browser does not support the video tag.
                    </video>
                <?php elseif ($video['thumbnail']): ?>
                    <div class="video-player-placeholder">
                        <img src="<?= UPLOAD_THUMBNAILS_URL ?>/<?= sanitize($video['thumbnail']) ?>" alt="<?= sanitize($video['title']) ?>">
                        <div class="play-overlay">
                            <svg fill="currentColor" viewBox="0 0 24 24" width="60"><path d="M8 5v14l11-7z"/></svg>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="video-player-empty">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="60"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        <p>No video file available</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Video Info -->
            <div class="video-info">
                <h1 class="video-title" itemprop="name"><?= sanitize($video['title']) ?></h1>

                <div class="video-meta-row">
                    <div class="video-stats">
                        <span><?= format_views($video['views']) ?> views</span>
                        <span><?= format_date($video['created_at']) ?></span>
                        <?php if ($video['duration']): ?>
                            <span itemprop="duration">Duration: <?= format_duration($video['duration']) ?></span>
                        <?php endif; ?>
                        <?php if ($video['file_size']): ?>
                            <span>Size: <?= format_filesize($video['file_size']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="video-actions">
                        <?php if ($video['affiliate_url']): ?>
                            <a href="<?= sanitize($video['affiliate_url']) ?>" target="_blank" rel="noopener nofollow" class="btn btn-primary">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                Watch Full Video
                            </a>
                        <?php endif; ?>
                        <?php if ($video['video_file']): ?>
                            <a href="<?= UPLOAD_VIDEOS_URL ?>/<?= sanitize($video['video_file']) ?>" download class="btn btn-secondary">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                Download
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($video['description']): ?>
                    <div class="video-description" itemprop="description">
                        <?= nl2br(sanitize($video['description'])) ?>
                    </div>
                <?php endif; ?>

                <!-- Tags -->
                <div class="video-tags-section">
                    <?php if (!empty($videoCats)): ?>
                        <div class="tags-group">
                            <span class="tags-label">Categories:</span>
                            <?php foreach ($videoCats as $c): ?>
                                <a href="/category/<?= sanitize($c['slug']) ?>" class="tag"><?= sanitize($c['name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($videoStars)): ?>
                        <div class="tags-group">
                            <span class="tags-label">Stars:</span>
                            <?php foreach ($videoStars as $s): ?>
                                <a href="/star/<?= sanitize($s['slug']) ?>" class="tag tag-star"><?= sanitize($s['name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($videoSites)): ?>
                        <div class="tags-group">
                            <span class="tags-label">Sites:</span>
                            <?php foreach ($videoSites as $s): ?>
                                <a href="/site/<?= sanitize($s['slug']) ?>" class="tag tag-site"><?= sanitize($s['name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Structured Data (JSON-LD) -->
        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "VideoObject",
            "name": <?= json_encode($video['title']) ?>,
            "description": <?= json_encode($video['description'] ?? $video['title']) ?>,
            "uploadDate": "<?= date('c', strtotime($video['created_at'])) ?>",
            <?php if ($video['thumbnail']): ?>
            "thumbnailUrl": "<?= SITE_URL . UPLOAD_THUMBNAILS_URL . '/' . $video['thumbnail'] ?>",
            <?php endif; ?>
            <?php if ($video['duration'] && is_numeric($video['duration'])): ?>
            "duration": "PT<?= (int)$video['duration'] ?>S",
            <?php endif; ?>
            "interactionStatistic": {
                "@type": "InteractionCounter",
                "interactionType": "https://schema.org/WatchAction",
                "userInteractionCount": <?= (int)$video['views'] ?>
            }
        }
        </script>

        <!-- Related Videos -->
        <?php if (!empty($relatedVideos)): ?>
        <div class="related-videos">
            <h2 class="section-title">Related Videos</h2>
            <div class="video-grid">
                <?php foreach ($relatedVideos as $rv): ?>
                    <article class="video-card">
                        <a href="/video/<?= sanitize($rv['slug']) ?>" class="video-card-thumb">
                            <?php if ($rv['thumbnail']): ?>
                                <img src="<?= UPLOAD_THUMBNAILS_URL ?>/<?= sanitize($rv['thumbnail']) ?>" alt="<?= sanitize($rv['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="thumb-placeholder">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="40"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            <?php endif; ?>
                            <?php if ($rv['duration']): ?>
                                <span class="video-duration"><?= format_duration($rv['duration']) ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="video-card-info">
                            <h3 class="video-card-title">
                                <a href="/video/<?= sanitize($rv['slug']) ?>"><?= sanitize($rv['title']) ?></a>
                            </h3>
                            <div class="video-card-meta">
                                <span><?= format_views($rv['views']) ?> views</span>
                                <span><?= format_date($rv['created_at']) ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/footer-public.php'; ?>
