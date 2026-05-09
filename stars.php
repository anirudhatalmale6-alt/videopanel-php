<?php
$metaTitle = 'Browse Stars';
$metaDescription = 'Browse all stars A-Z. Find your favorite performers and watch their videos.';
require_once __DIR__ . '/header-public.php';

// Get all stars
$allStars = db()->query('SELECT * FROM stars ORDER BY name ASC')->fetchAll();

// Group stars by first letter
$grouped = [];
foreach ($allStars as $star) {
    $letter = strtoupper(substr($star['name'], 0, 1));
    if (!ctype_alpha($letter)) $letter = '#';
    $grouped[$letter][] = $star;
}
ksort($grouped);

// Available letters
$letters = array_keys($grouped);
$filterLetter = strtoupper($_GET['letter'] ?? '');
?>

<section class="section">
    <div class="container">
        <div class="page-header">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="/">Home</a>
                <span>/</span>
                <span>Stars</span>
            </nav>
            <h1 class="page-title">Browse Stars</h1>
            <p class="page-subtitle"><?= count($allStars) ?> star<?= count($allStars) !== 1 ? 's' : '' ?></p>
        </div>

        <!-- Letter Filter -->
        <div class="letter-filter">
            <a href="/stars" class="letter-link <?= !$filterLetter ? 'active' : '' ?>">All</a>
            <?php foreach (range('A', 'Z') as $l): ?>
                <a href="/stars?letter=<?= $l ?>" class="letter-link <?= $filterLetter === $l ? 'active' : '' ?> <?= !in_array($l, $letters) ? 'disabled' : '' ?>"><?= $l ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($allStars)): ?>
            <div class="empty-state"><p>No stars added yet.</p></div>
        <?php else: ?>
            <div class="stars-directory">
                <?php foreach ($grouped as $letter => $starGroup): ?>
                    <?php if ($filterLetter && $filterLetter !== $letter) continue; ?>
                    <div class="letter-section" id="letter-<?= $letter ?>">
                        <h2 class="letter-heading"><?= $letter ?></h2>
                        <div class="stars-grid-public">
                            <?php foreach ($starGroup as $star): ?>
                                <a href="/star/<?= sanitize($star['slug']) ?>" class="star-card-public" itemscope itemtype="https://schema.org/Person">
                                    <div class="star-card-photo-public">
                                        <?php if ($star['photo']): ?>
                                            <img src="<?= UPLOAD_STARS_URL ?>/<?= sanitize($star['photo']) ?>" alt="<?= sanitize($star['name']) ?>" loading="lazy" itemprop="image">
                                        <?php else: ?>
                                            <div class="star-photo-placeholder-public">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="36"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="star-name-public" itemprop="name"><?= sanitize($star['name']) ?></h3>
                                    <span class="star-count-public"><?= get_star_video_count($star['id']) ?> videos</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/footer-public.php'; ?>
