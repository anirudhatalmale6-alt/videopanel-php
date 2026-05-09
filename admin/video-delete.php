<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin_login();

$id = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

if (!$id || !verify_csrf($csrf)) {
    set_flash('error', 'Invalid request.');
    header('Location: ' . ADMIN_PATH . '/videos.php');
    exit;
}

$video = get_video_by_id($id);
if (!$video) {
    set_flash('error', 'Video not found.');
    header('Location: ' . ADMIN_PATH . '/videos.php');
    exit;
}

// Delete files
if ($video['video_file']) {
    delete_file(UPLOAD_VIDEOS . '/' . $video['video_file']);
}
if ($video['thumbnail']) {
    delete_file(UPLOAD_THUMBNAILS . '/' . $video['thumbnail']);
}

// Delete relations
db()->prepare('DELETE FROM video_categories WHERE video_id = ?')->execute([$id]);
db()->prepare('DELETE FROM video_stars WHERE video_id = ?')->execute([$id]);
db()->prepare('DELETE FROM video_sites WHERE video_id = ?')->execute([$id]);

// Delete video
db()->prepare('DELETE FROM videos WHERE id = ?')->execute([$id]);

set_flash('success', "Video '{$video['title']}' deleted.");
header('Location: ' . ADMIN_PATH . '/videos.php');
exit;
