<?php
/**
 * Router for PHP built-in server
 * Usage: php -S 0.0.0.0:8080 router.php
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);

// Serve static files directly
if (preg_match('/\.(css|js|png|jpg|jpeg|gif|webp|svg|ico|mp4|webm|avi|mov|mkv|wmv|flv)$/i', $uri)) {
    $file = __DIR__ . $uri;
    if (file_exists($file)) {
        return false; // Let PHP built-in server handle it
    }
}

// Clean URL routing
$routes = [
    '/^\/category\/([a-z0-9-]+)$/' => ['category.php', 'slug'],
    '/^\/star\/([a-z0-9-]+)$/' => ['star.php', 'slug'],
    '/^\/site\/([a-z0-9-]+)$/' => ['site.php', 'slug'],
    '/^\/video\/([a-z0-9-]+)$/' => ['video.php', 'slug'],
    '/^\/stars$/' => ['stars.php', null],
    '/^\/sites$/' => ['sites-page.php', null],
    '/^\/search$/' => ['search.php', null],
];

foreach ($routes as $pattern => $target) {
    if (preg_match($pattern, $uri, $matches)) {
        if ($target[1] && isset($matches[1])) {
            $_GET[$target[1]] = $matches[1];
        }
        // Preserve query string
        if ($query) {
            parse_str($query, $queryParams);
            $_GET = array_merge($_GET, $queryParams);
        }
        require __DIR__ . '/' . $target[0];
        return;
    }
}

// Admin routes - serve directly
if (strpos($uri, '/admin') === 0) {
    $adminFile = __DIR__ . $uri;
    if (is_file($adminFile)) {
        require $adminFile;
        return;
    }
    if (is_dir($adminFile) && is_file($adminFile . '/index.php')) {
        require $adminFile . '/index.php';
        return;
    }
}

// Root
if ($uri === '/' || $uri === '') {
    require __DIR__ . '/index.php';
    return;
}

// Try to serve the file directly
$file = __DIR__ . $uri;
if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
    require $file;
    return;
}

// Let static files pass through
if (is_file($file)) {
    return false;
}

// 404
http_response_code(404);
echo '<h1>404 Not Found</h1>';
