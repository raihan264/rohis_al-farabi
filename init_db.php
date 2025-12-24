<?php
require 'db.php';

// Create tables
$commands = [
    "CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL
    )",
    "CREATE TABLE IF NOT EXISTS posts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        content TEXT NOT NULL,
        category TEXT NOT NULL,
        image TEXT,
        status TEXT DEFAULT 'draft',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        views INTEGER DEFAULT 0
    )",
    "CREATE TABLE IF NOT EXISTS podcasts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        episode_number INTEGER,
        duration TEXT,
        description TEXT,
        spotify_link TEXT,
        cover_image TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS settings (
        key TEXT PRIMARY KEY,
        value TEXT
    )"
];

foreach ($commands as $command) {
    $db->exec($command);
}

// Seed Admin User
$username = 'furqon';
$password = 'sholat24434';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetchColumn() == 0) {
    $stmt = $db->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->execute([$username, $hashed_password]);
    echo "Admin user created.\n";
} else {
    echo "Admin user already exists.\n";
}

// Seed Default Settings
$settings = [
    'site_name' => 'Rohis Al Farabi',
    'site_logo' => 'assets/default_logo.png', // Placeholder
    'social_instagram' => '#',
    'social_tiktok' => '#',
    'social_twitter' => '#',
    'hero_title' => "Membina Generasi Qur'ani, Menebar Cahaya Islam.",
    'hero_description' => "Wadah kreativitas dan pembinaan spiritual bagi pemuda Muslim untuk menjadi pribadi yang berakhlak mulia, cerdas, dan mandiri."
];

foreach ($settings as $key => $value) {
    $stmt = $db->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)");
    $stmt->execute([$key, $value]);
}

echo "Database initialized successfully.\n";
?>
