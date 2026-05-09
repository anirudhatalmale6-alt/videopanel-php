<?php
$query = trim($_GET['q'] ?? '');
$metaTitle = $query ? "Search: {$query}" : 'Search';
$metaDescription = $query ? "Search results for '{$query}'" : 'Search our video collection';
require_once __DIR__ . '/header-public.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$videos = [];
$total = 0;

if ($query) {
    $searchTerm = "%{$query}%";

    // Count
    $stmt = db()->prepare('SELECT COUNT(*) FROM videos WHERE title LIKE ? OR description LIKE ?');
    $stmt->execute([$searchTerm, $searchTerm]);
    $total = (int) $stmt->fetchColumn();

    $pagination = paginate($total, VIDEOS_PER_PAGE, $page);

    // Fetch
    $stmt = db()->prepare("
        SELECT * FROM videos
        WHERE title LIKE ? OR description LIKE ?
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$searchTerm, $searchTerm, $pagination['per_page'], $pagination['offset']]);
    $videos = $stmt->fetchAll();
} else {
    $pagination = paginate(0, VIDEOS_PER_PAGE, 1);
}
?>

<section class="section">
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <?php if ($query): ?>
                    Search: "<?= sanitize($query) ?>"
                <?php else: ?>
                    Search
                <?php endif; ?>
            </h1>
            <?php if ($query): ?>
                <p class="page-subtitle"><?= number_format($total) ?> result<?= $total !== 1 ? 's' : '' ?> found</p>
            <?php endif; ?>
        </div>

        <!-- Search Form -->
        <form action="/search" method="GET" class="search-form-public">
            <input type="text" name="q" value="<?= sanitize($query) ?>" placeholder="Search videos, descriptions..." class="search-input-public" autofocus>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <?php if ($query && !empty($videos)): ?>
            <div class="video-grid">
                <?php foreach ($videos as $video): ?>
                    <?php $videoCats = get_video_categories($video['id']); ?>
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
                            <?php if ($video['description']): ?>
                                <p class="video-card-desc"><?= truncate_text($video['description'], 100) ?></p>
                            <?php endif; ?>
                            <div class="video-card-meta">
                                <span><?= format_views($video['views']) ?> views</span>
                                <span><?= format_date($video['created_at']) ?></span>
                            </div>
                            <?php if (!empty($videoCats)): ?>
                            <div class="video-card-tags">
                                <?php foreach ($videoCats as $c): ?>
                                    <a href="/category/<?= sanitize($c['slug']) ?>" class="tag"><?= sanitize($c['name']) ?></a>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?= render_pagination($pagination, '/search?q=' . urlencode($query)) ?>

        <?php elseif ($query): ?>
            <div class="empty-state">
                <p>No videos found for "<?= sanitize($query) ?>".</p>
                <p class="text-muted">Try different keywords or browse categories.</p>
                <a href="/" class="btn btn-primary">Browse All Videos</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/footer-public.php'; ?>
