<?php
$metaTitle = 'Browse Sites';
$metaDescription = 'Browse all partner sites. Find content from your favorite producers.';
require_once __DIR__ . '/header-public.php';

$sites = get_sites();
?>

<section class="section">
    <div class="container">
        <div class="page-header">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="/">Home</a>
                <span>/</span>
                <span>Sites</span>
            </nav>
            <h1 class="page-title">Browse Sites</h1>
            <p class="page-subtitle"><?= count($sites) ?> site<?= count($sites) !== 1 ? 's' : '' ?></p>
        </div>

        <?php if (empty($sites)): ?>
            <div class="empty-state"><p>No sites added yet.</p></div>
        <?php else: ?>
            <div class="sites-grid-public">
                <?php foreach ($sites as $site): ?>
                    <a href="/site/<?= sanitize($site['slug']) ?>" class="site-card-public" itemscope itemtype="https://schema.org/WebSite">
                        <div class="site-card-logo">
                            <?php if ($site['logo']): ?>
                                <img src="<?= UPLOAD_SITES_URL ?>/<?= sanitize($site['logo']) ?>" alt="<?= sanitize($site['name']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="site-logo-placeholder-lg"><?= strtoupper(substr($site['name'], 0, 2)) ?></div>
                            <?php endif; ?>
                        </div>
                        <h3 class="site-card-name" itemprop="name"><?= sanitize($site['name']) ?></h3>
                        <span class="site-card-count"><?= get_site_video_count($site['id']) ?> videos</span>
                        <?php if ($site['url']): ?>
                            <span class="site-card-url"><?= sanitize(parse_url($site['url'], PHP_URL_HOST) ?: $site['url']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/footer-public.php'; ?>
