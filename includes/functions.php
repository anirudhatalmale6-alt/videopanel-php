<?php
/**
 * Helper Functions
 */

require_once __DIR__ . '/db.php';

/**
 * Generate URL-friendly slug
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'untitled';
}

/**
 * Ensure slug is unique for a table
 */
function unique_slug(string $slug, string $table, ?int $excludeId = null): string
{
    $baseSlug = $slug;
    $counter = 1;
    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = ?";
        $params = [$slug];
        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            break;
        }
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }
    return $slug;
}

/**
 * Format date for display
 */
function format_date(string $date): string
{
    return date('M j, Y', strtotime($date));
}

/**
 * Format date with time
 */
function format_datetime(string $date): string
{
    return date('M j, Y g:i A', strtotime($date));
}

/**
 * Format view count (1000 -> 1K, 1000000 -> 1M)
 */
function format_views(int $views): string
{
    if ($views >= 1000000) {
        return round($views / 1000000, 1) . 'M';
    }
    if ($views >= 1000) {
        return round($views / 1000, 1) . 'K';
    }
    return (string) $views;
}

/**
 * Truncate text to specified length
 */
function truncate_text(string $text, int $length = 150): string
{
    $text = strip_tags($text);
    if (strlen($text) <= $length) {
        return $text;
    }
    $truncated = substr($text, 0, $length);
    $lastSpace = strrpos($truncated, ' ');
    if ($lastSpace !== false) {
        $truncated = substr($truncated, 0, $lastSpace);
    }
    return $truncated . '...';
}

/**
 * Sanitize input
 */
function sanitize(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Get all categories
 */
function get_categories(): array
{
    $stmt = db()->query('SELECT * FROM categories ORDER BY sort_order ASC, name ASC');
    return $stmt->fetchAll();
}

/**
 * Get all stars
 */
function get_stars(): array
{
    $stmt = db()->query('SELECT * FROM stars ORDER BY sort_order ASC, name ASC');
    return $stmt->fetchAll();
}

/**
 * Get all sites
 */
function get_sites(): array
{
    $stmt = db()->query('SELECT * FROM sites ORDER BY sort_order ASC, name ASC');
    return $stmt->fetchAll();
}

/**
 * Get category by slug
 */
function get_category_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE slug = ?');
    $stmt->execute([$slug]);
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Get star by slug
 */
function get_star_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM stars WHERE slug = ?');
    $stmt->execute([$slug]);
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Get site by slug
 */
function get_site_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM sites WHERE slug = ?');
    $stmt->execute([$slug]);
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Get video by slug
 */
function get_video_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM videos WHERE slug = ?');
    $stmt->execute([$slug]);
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Get video by ID
 */
function get_video_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM videos WHERE id = ?');
    $stmt->execute([$id]);
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Get categories for a video
 */
function get_video_categories(int $videoId): array
{
    $stmt = db()->prepare('
        SELECT c.* FROM categories c
        INNER JOIN video_categories vc ON c.id = vc.category_id
        WHERE vc.video_id = ?
        ORDER BY c.name ASC
    ');
    $stmt->execute([$videoId]);
    return $stmt->fetchAll();
}

/**
 * Get stars for a video
 */
function get_video_stars(int $videoId): array
{
    $stmt = db()->prepare('
        SELECT s.* FROM stars s
        INNER JOIN video_stars vs ON s.id = vs.star_id
        WHERE vs.video_id = ?
        ORDER BY s.name ASC
    ');
    $stmt->execute([$videoId]);
    return $stmt->fetchAll();
}

/**
 * Get sites for a video
 */
function get_video_sites(int $videoId): array
{
    $stmt = db()->prepare('
        SELECT s.* FROM sites s
        INNER JOIN video_sites vs ON s.id = vs.site_id
        WHERE vs.video_id = ?
        ORDER BY s.name ASC
    ');
    $stmt->execute([$videoId]);
    return $stmt->fetchAll();
}

/**
 * Get video category IDs
 */
function get_video_category_ids(int $videoId): array
{
    $stmt = db()->prepare('SELECT category_id FROM video_categories WHERE video_id = ?');
    $stmt->execute([$videoId]);
    return array_column($stmt->fetchAll(), 'category_id');
}

/**
 * Get video star IDs
 */
function get_video_star_ids(int $videoId): array
{
    $stmt = db()->prepare('SELECT star_id FROM video_stars WHERE video_id = ?');
    $stmt->execute([$videoId]);
    return array_column($stmt->fetchAll(), 'star_id');
}

/**
 * Get video site IDs
 */
function get_video_site_ids(int $videoId): array
{
    $stmt = db()->prepare('SELECT site_id FROM video_sites WHERE video_id = ?');
    $stmt->execute([$videoId]);
    return array_column($stmt->fetchAll(), 'site_id');
}

/**
 * Increment video view count
 */
function increment_views(int $videoId): void
{
    $stmt = db()->prepare('UPDATE videos SET views = views + 1 WHERE id = ?');
    $stmt->execute([$videoId]);
}

/**
 * Handle file upload
 */
function handle_upload(array $file, string $destination): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] === 0) {
        return null;
    }

    if (!is_dir($destination)) {
        mkdir($destination, 0755, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid('', true) . '.' . $ext;
    $filepath = $destination . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filename;
    }
    return null;
}

/**
 * Delete a file if it exists
 */
function delete_file(string $path): void
{
    if (file_exists($path)) {
        unlink($path);
    }
}

/**
 * Format file size
 */
function format_filesize(int $bytes): string
{
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 2) . ' GB';
    }
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Format duration (seconds to HH:MM:SS or MM:SS)
 */
function format_duration(?string $duration): string
{
    if (empty($duration)) return '00:00';
    // If already in HH:MM:SS or MM:SS format, return as-is
    if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $duration)) {
        return $duration;
    }
    // If numeric seconds
    if (is_numeric($duration)) {
        $seconds = (int) $duration;
        $h = floor($seconds / 3600);
        $m = floor(($seconds % 3600) / 60);
        $s = $seconds % 60;
        if ($h > 0) {
            return sprintf('%d:%02d:%02d', $h, $m, $s);
        }
        return sprintf('%d:%02d', $m, $s);
    }
    return $duration;
}

/**
 * Get pagination data
 */
function paginate(int $total, int $perPage, int $currentPage): array
{
    $totalPages = max(1, (int) ceil($total / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
    ];
}

/**
 * Render pagination HTML
 */
function render_pagination(array $pagination, string $baseUrl): string
{
    if ($pagination['total_pages'] <= 1) return '';

    $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
    $html = '<div class="pagination">';

    if ($pagination['has_prev']) {
        $html .= '<a href="' . $baseUrl . $separator . 'page=' . ($pagination['current_page'] - 1) . '" class="pagination-link">&laquo; Previous</a>';
    }

    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);

    if ($start > 1) {
        $html .= '<a href="' . $baseUrl . $separator . 'page=1" class="pagination-link">1</a>';
        if ($start > 2) $html .= '<span class="pagination-dots">...</span>';
    }

    for ($i = $start; $i <= $end; $i++) {
        $activeClass = $i === $pagination['current_page'] ? ' active' : '';
        $html .= '<a href="' . $baseUrl . $separator . 'page=' . $i . '" class="pagination-link' . $activeClass . '">' . $i . '</a>';
    }

    if ($end < $pagination['total_pages']) {
        if ($end < $pagination['total_pages'] - 1) $html .= '<span class="pagination-dots">...</span>';
        $html .= '<a href="' . $baseUrl . $separator . 'page=' . $pagination['total_pages'] . '" class="pagination-link">' . $pagination['total_pages'] . '</a>';
    }

    if ($pagination['has_next']) {
        $html .= '<a href="' . $baseUrl . $separator . 'page=' . ($pagination['current_page'] + 1) . '" class="pagination-link">Next &raquo;</a>';
    }

    $html .= '</div>';
    return $html;
}

/**
 * Set flash message
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Render flash message HTML
 */
function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) return '';
    $class = $flash['type'] === 'success' ? 'flash-success' : 'flash-error';
    return '<div class="flash-message ' . $class . '">' . sanitize($flash['message']) . '</div>';
}

/**
 * Get video count for a category
 */
function get_category_video_count(int $categoryId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM video_categories WHERE category_id = ?');
    $stmt->execute([$categoryId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Get video count for a star
 */
function get_star_video_count(int $starId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM video_stars WHERE star_id = ?');
    $stmt->execute([$starId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Get video count for a site
 */
function get_site_video_count(int $siteId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM video_sites WHERE site_id = ?');
    $stmt->execute([$siteId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Get current URL path for active nav detection
 */
function current_path(): string
{
    return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
}
