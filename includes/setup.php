<?php
/**
 * Database Setup - Run once to create tables and seed data
 * Usage: php includes/setup.php
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

$pdo = db();
$driver = DB_DRIVER;

echo "Setting up database ({$driver})...\n";

if ($driver === 'mysql') {
    // MySQL table creation
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE,
            sort_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS stars (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE,
            photo VARCHAR(255) DEFAULT NULL,
            bio TEXT DEFAULT NULL,
            sort_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sites (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE,
            logo VARCHAR(255) DEFAULT NULL,
            url VARCHAR(500) DEFAULT NULL,
            sort_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS videos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(280) NOT NULL UNIQUE,
            description TEXT DEFAULT NULL,
            affiliate_url VARCHAR(500) DEFAULT NULL,
            video_file VARCHAR(255) DEFAULT NULL,
            thumbnail VARCHAR(255) DEFAULT NULL,
            duration VARCHAR(20) DEFAULT NULL,
            file_size BIGINT DEFAULT NULL,
            format VARCHAR(20) DEFAULT NULL,
            views INT DEFAULT 0,
            featured BOOLEAN DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS video_categories (
            video_id INT NOT NULL,
            category_id INT NOT NULL,
            PRIMARY KEY (video_id, category_id),
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS video_stars (
            video_id INT NOT NULL,
            star_id INT NOT NULL,
            PRIMARY KEY (video_id, star_id),
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
            FOREIGN KEY (star_id) REFERENCES stars(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS video_sites (
            video_id INT NOT NULL,
            site_id INT NOT NULL,
            PRIMARY KEY (video_id, site_id),
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
            FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

} else {
    // SQLite table creation
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT DEFAULT (datetime('now'))
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            sort_order INTEGER DEFAULT 0,
            created_at TEXT DEFAULT (datetime('now'))
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS stars (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            photo TEXT DEFAULT NULL,
            bio TEXT DEFAULT NULL,
            sort_order INTEGER DEFAULT 0,
            created_at TEXT DEFAULT (datetime('now'))
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sites (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            logo TEXT DEFAULT NULL,
            url TEXT DEFAULT NULL,
            sort_order INTEGER DEFAULT 0,
            created_at TEXT DEFAULT (datetime('now'))
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS videos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            description TEXT DEFAULT NULL,
            affiliate_url TEXT DEFAULT NULL,
            video_file TEXT DEFAULT NULL,
            thumbnail TEXT DEFAULT NULL,
            duration TEXT DEFAULT NULL,
            file_size INTEGER DEFAULT NULL,
            format TEXT DEFAULT NULL,
            views INTEGER DEFAULT 0,
            featured INTEGER DEFAULT 0,
            created_at TEXT DEFAULT (datetime('now')),
            updated_at TEXT DEFAULT (datetime('now'))
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS video_categories (
            video_id INTEGER NOT NULL,
            category_id INTEGER NOT NULL,
            PRIMARY KEY (video_id, category_id),
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS video_stars (
            video_id INTEGER NOT NULL,
            star_id INTEGER NOT NULL,
            PRIMARY KEY (video_id, star_id),
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
            FOREIGN KEY (star_id) REFERENCES stars(id) ON DELETE CASCADE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS video_sites (
            video_id INTEGER NOT NULL,
            site_id INTEGER NOT NULL,
            PRIMARY KEY (video_id, site_id),
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
            FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE
        )
    ");
}

echo "Tables created.\n";

// Seed admin user
$stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
$stmt->execute(['admin']);
if (!$stmt->fetch()) {
    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
    $stmt->execute(['admin', $hash]);
    echo "Admin user created (admin / admin123).\n";
} else {
    echo "Admin user already exists.\n";
}

// Seed categories
$categories = [
    ['Blowjobs', 'blowjobs', 1],
    ['Group Sex', 'group-sex', 2],
    ['Hardcore', 'hardcore', 3],
    ['Twinks', 'twinks', 4],
    ['Gay College Men', 'gay-college-men', 5],
];

foreach ($categories as $cat) {
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = ?');
    $stmt->execute([$cat[1]]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, ?)');
        $stmt->execute($cat);
        echo "Category '{$cat[0]}' created.\n";
    }
}

// Seed sites
$sites = [
    ['Beefcakehunter', 'beefcakehunter', null, 'https://www.beefcakehunter.com', 1],
    ['Brokestraightboys', 'brokestraightboys', null, 'https://www.brokestraightboys.com', 2],
];

foreach ($sites as $site) {
    $stmt = $pdo->prepare('SELECT id FROM sites WHERE slug = ?');
    $stmt->execute([$site[1]]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare('INSERT INTO sites (name, slug, logo, url, sort_order) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute($site);
        echo "Site '{$site[0]}' created.\n";
    }
}

echo "\nSetup complete!\n";
echo "Login at: " . SITE_URL . ADMIN_PATH . "/login.php\n";
echo "Username: admin\n";
echo "Password: admin123\n";
