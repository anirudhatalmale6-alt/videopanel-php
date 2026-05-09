<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentPage = basename($_SERVER['SCRIPT_NAME'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' : '' ?>Admin - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="/public/css/style.css">
    <style>
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar {
            width: 250px; background: #111; border-right: 1px solid #2a2a2a;
            position: fixed; top: 0; left: 0; bottom: 0; overflow-y: auto; z-index: 100;
        }
        .admin-sidebar .sidebar-brand {
            padding: 20px; font-size: 1.25rem; font-weight: 700; color: #f97316;
            border-bottom: 1px solid #2a2a2a; text-decoration: none; display: block;
        }
        .admin-sidebar nav { padding: 10px 0; }
        .admin-sidebar nav a {
            display: flex; align-items: center; gap: 10px; padding: 12px 20px;
            color: #9ca3af; text-decoration: none; transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .admin-sidebar nav a:hover, .admin-sidebar nav a.active {
            background: #1a1a1a; color: #fff; border-left-color: #f97316;
        }
        .admin-sidebar nav a svg { width: 20px; height: 20px; flex-shrink: 0; }
        .admin-main { flex: 1; margin-left: 250px; padding: 30px; background: #0a0a0a; min-height: 100vh; }
        .admin-topbar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #2a2a2a;
        }
        .admin-topbar h1 { font-size: 1.5rem; color: #fff; margin: 0; }
        .admin-topbar .admin-user { color: #9ca3af; font-size: 0.875rem; }
    </style>
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="<?= ADMIN_PATH ?>/" class="sidebar-brand"><?= SITE_NAME ?> Admin</a>
        <nav>
            <a href="<?= ADMIN_PATH ?>/" class="<?= $currentPage === 'index' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0h4"/></svg>
                Dashboard
            </a>
            <a href="<?= ADMIN_PATH ?>/videos.php" class="<?= in_array($currentPage, ['videos','video-add','video-edit']) ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                Videos
            </a>
            <a href="<?= ADMIN_PATH ?>/categories.php" class="<?= $currentPage === 'categories' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                Categories
            </a>
            <a href="<?= ADMIN_PATH ?>/stars.php" class="<?= $currentPage === 'stars' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                Stars
            </a>
            <a href="<?= ADMIN_PATH ?>/sites.php" class="<?= $currentPage === 'sites' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                Sites
            </a>
            <a href="/" style="border-top: 1px solid #2a2a2a; margin-top: 10px; padding-top: 15px;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                View Site
            </a>
            <a href="<?= ADMIN_PATH ?>/logout.php">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Logout
            </a>
        </nav>
    </aside>
    <main class="admin-main">
