<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$currentPath = current_path();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (isset($metaTitle)): ?>
        <title><?= sanitize($metaTitle) ?> - <?= SITE_NAME ?></title>
    <?php else: ?>
        <title><?= SITE_NAME ?> - <?= SITE_TAGLINE ?></title>
    <?php endif; ?>
    <?php if (isset($metaDescription)): ?>
        <meta name="description" content="<?= sanitize($metaDescription) ?>">
    <?php endif; ?>
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= SITE_URL . $currentPath ?>">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= sanitize($metaTitle ?? SITE_NAME) ?>">
    <?php if (isset($metaDescription)): ?>
        <meta property="og:description" content="<?= sanitize($metaDescription) ?>">
    <?php endif; ?>
    <?php if (isset($metaImage)): ?>
        <meta property="og:image" content="<?= sanitize($metaImage) ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= SITE_URL . $currentPath ?>">
    <meta property="og:site_name" content="<?= SITE_NAME ?>">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= sanitize($metaTitle ?? SITE_NAME) ?>">
    <?php if (isset($metaDescription)): ?>
        <meta name="twitter:description" content="<?= sanitize($metaDescription) ?>">
    <?php endif; ?>
    <?php if (isset($metaImage)): ?>
        <meta name="twitter:image" content="<?= sanitize($metaImage) ?>">
    <?php endif; ?>

    <link rel="stylesheet" href="/public/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="header-inner">
                <a href="/" class="site-logo"><?= SITE_NAME ?></a>
                <nav class="main-nav" id="mainNav">
                    <a href="/" class="<?= $currentPath === '/' ? 'active' : '' ?>">Home</a>
                    <a href="/stars" class="<?= $currentPath === '/stars' ? 'active' : '' ?>">Stars</a>
                    <a href="/sites" class="<?= $currentPath === '/sites' ? 'active' : '' ?>">Sites</a>
                </nav>
                <form action="/search" method="GET" class="header-search">
                    <input type="text" name="q" placeholder="Search videos..." value="<?= sanitize($_GET['q'] ?? '') ?>" class="header-search-input">
                    <button type="submit" class="header-search-btn" aria-label="Search">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </button>
                </form>
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Menu">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>
    </header>
    <main class="site-main">
