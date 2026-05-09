<?php
require_once __DIR__ . '/includes/config.php';
$metaTitle = SITE_TAGLINE;
$metaDescription = 'Browse our premium video collection featuring top stars, categories, and exclusive content.';
require_once __DIR__ . '/header-public.php';

// Get categories
$categories = get_categories();

// Get latest 12 videos
$latestVideos = db()->query('SELECT * FROM videos ORDER BY created_at DESC LIMIT 12')->fetchAll();

// Get first 8 stars with photos
$topStars = db()->query('SELECT * FROM stars ORDER BY sort_order ASC, name ASC LIMIT 8')->fetchAll();

// Get all sites
$sites = get_sites();

// Get featured videos
$featuredVideos = db()->query('SELECT * FROM videos WHERE featured = 1 ORDER BY created_at DESC LIMIT 6')->fetchAll();
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <h1 class="hero-title"><?= SITE_NAME ?></h1>
        <p class="hero-subtitle"><?= SITE_TAGLINE ?></p>
        <form action="/search" method="GET" class="hero-search">
            <input type="text" name="q" placeholder="Search videos, stars, categories..." class="hero-search-input">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>
</section>

<!-- Categories Section -->
<?php if (!empty($categories)): ?>
<section class="section">
    <div class="container">
        <h2 class="section-title">Browse by Category</h2>
        <div class="category-buttons">
            <?php foreach ($categories as $cat): ?>
                <a href="/category/<?= sanitize($cat['slug']) ?>" class="category-btn"><?= sanitize($cat['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Featured Videos -->
<?php if (!empty($featuredVideos)): ?>
<section class="section">
    <div class="container">
        <h2 class="section-title">Featured Videos</h2>
        <div class="video-grid">
            <?php foreach ($featuredVideos as $video): ?>
                <?php $videoCats = get_video_categories($video['id']); ?>
                <article class="video-card" itemscope itemtype="https://schema.org/VideoObject">
                    <a href="/video/<?= sanitize($video['slug']) ?>" class="video-card-thumb">
                        <?php if ($video['thumbnail']): ?>
                            <img src="<?= UPLOAD_THUMBNAILS_URL ?>/<?= sanitize($video['thumbnail']) ?>" alt="<?= sanitize($video['title']) ?>" loading="lazy" itemprop="thumbnailUrl">
                        <?php else: ?>
                            <div class="thumb-placeholder">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="40"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                        <?php endif; ?>
                        <?php if ($video['duration']): ?>
                            <span class="video-duration"><?= format_duration($video['duration']) ?></span>
                        <?php endif; ?>
                        <span class="featured-badge">Featured</span>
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
    </div>
</section>
<?php endif; ?>

<!-- Latest Videos -->
<?php if (!empty($latestVideos)): ?>
<section class="section">
    <div class="container">
        <h2 class="section-title">Latest Videos</h2>
        <div class="video-grid">
            <?php foreach ($latestVideos as $video): ?>
                <?php $videoCats = get_video_categories($video['id']); ?>
                <article class="video-card" itemscope itemtype="https://schema.org/VideoObject">
                    <a href="/video/<?= sanitize($video['slug']) ?>" class="video-card-thumb">
                        <?php if ($video['thumbnail']): ?>
                            <img src="<?= UPLOAD_THUMBNAILS_URL ?>/<?= sanitize($video['thumbnail']) ?>" alt="<?= sanitize($video['title']) ?>" loading="lazy" itemprop="thumbnailUrl">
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
    </div>
</section>
<?php endif; ?>

<!-- Browse by Star -->
<?php if (!empty($topStars)): ?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <h2 class="section-title">Browse by Star</h2>
            <a href="/stars" class="btn btn-secondary btn-sm">View All Stars</a>
        </div>
        <div class="stars-showcase">
            <?php foreach ($topStars as $star): ?>
                <a href="/star/<?= sanitize($star['slug']) ?>" class="star-showcase-item">
                    <?php if ($star['photo']): ?>
                        <img src="<?= UPLOAD_STARS_URL ?>/<?= sanitize($star['photo']) ?>" alt="<?= sanitize($star['name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="star-photo-placeholder">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="32"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                    <?php endif; ?>
                    <span class="star-showcase-name"><?= sanitize($star['name']) ?></span>
                    <span class="star-showcase-count"><?= get_star_video_count($star['id']) ?> videos</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Browse by Site -->
<?php if (!empty($sites)): ?>
<section class="section">
    <div class="container">
        <h2 class="section-title">Browse by Site</h2>
        <div class="sites-showcase">
            <?php foreach ($sites as $site): ?>
                <a href="/site/<?= sanitize($site['slug']) ?>" class="site-showcase-item">
                    <?php if ($site['logo']): ?>
                        <img src="<?= UPLOAD_SITES_URL ?>/<?= sanitize($site['logo']) ?>" alt="<?= sanitize($site['name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="site-logo-placeholder"><?= strtoupper(substr($site['name'], 0, 2)) ?></div>
                    <?php endif; ?>
                    <span class="site-showcase-name"><?= sanitize($site['name']) ?></span>
                    <span class="site-showcase-count"><?= get_site_video_count($site['id']) ?> videos</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/footer-public.php'; ?>
