<?php
require 'db.php';

// Fetch Settings
$settings_stmt = $db->query("SELECT * FROM settings");
$settings = [];
while ($row = $settings_stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 6;
$offset = ($page - 1) * $limit;

// Count total podcasts
$count_sql = "SELECT COUNT(*) FROM podcasts";
$total_podcasts = $db->query($count_sql)->fetchColumn();
$total_pages = ceil($total_podcasts / $limit);

// Fetch podcasts (Pagination excluding the very latest featured one could be better, but for simplicity let's list all or handle featured separately)
// Let's pick the latest as featured, and list others below.
$featured_stmt = $db->query("SELECT * FROM podcasts ORDER BY created_at DESC LIMIT 1");
$featured_podcast = $featured_stmt->fetch();

$where_sql = "";
$params = [];
if ($featured_podcast) {
    $where_sql = "WHERE id != ?";
    $params[] = $featured_podcast['id'];
}

// Fetch other episodes
$sql = "SELECT * FROM podcasts $where_sql ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$podcasts = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Podcast - <?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }
        .page-header {
            background: linear-gradient(rgba(12, 74, 110, 0.9), rgba(12, 74, 110, 0.8)), url('https://images.unsplash.com/photo-1478737270239-2f02b77fc618?auto=format&fit=crop&q=80&w=1920');
            background-size: cover;
            background-position: center;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            transition: all 0.3s ease;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 overflow-x-hidden flex flex-col min-h-screen">

    <!-- Navigasi -->
    <nav class="fixed w-full z-50 bg-white/95 backdrop-blur-md shadow-sm border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                <a href="index.php" class="flex items-center space-x-2">
                    <?php if (!empty($settings['site_logo']) && file_exists($settings['site_logo'])): ?>
                        <img src="<?php echo htmlspecialchars($settings['site_logo']); ?>" class="w-10 h-10 rounded-lg object-contain">
                    <?php else: ?>
                        <div class="w-10 h-10 bg-sky-500 rounded-lg flex items-center justify-center text-white font-bold text-xl">AF</div>
                    <?php endif; ?>
                    <span class="text-xl font-bold text-slate-900 tracking-tight"><?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></span>
                </a>
                
                <div class="hidden md:flex space-x-8 text-sm font-semibold">
                    <a href="index.php" class="text-slate-600 hover:text-sky-600 transition">Beranda</a>
                    <a href="index.php#tentang" class="text-slate-600 hover:text-sky-600 transition">Tentang Kami</a>
                    <a href="index.php#visi-misi" class="text-slate-600 hover:text-sky-600 transition">Visi & Misi</a>
                    <a href="postingan.php" class="text-slate-600 hover:text-sky-600 transition">Postingan</a>
                    <a href="podcast.php" class="text-sky-600 border-b-2 border-sky-600 pb-1">Podcast</a>
                </div>

                <div class="md:hidden">
                    <button id="mobile-menu-button" class="text-slate-600 p-2">
                        <i class="fa-solid fa-bars text-2xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Menu Mobile -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-b border-slate-100 px-4 py-6 space-y-4 shadow-xl absolute w-full top-20 left-0 z-40">
            <a href="index.php" class="block text-slate-600 font-medium">Beranda</a>
            <a href="index.php#tentang" class="block text-slate-600 font-medium">Tentang Kami</a>
            <a href="postingan.php" class="block text-slate-600 font-medium">Postingan</a>
            <a href="podcast.php" class="block text-sky-600 font-bold">Podcast</a>
        </div>
    </nav>

    <!-- Page Header -->
    <header class="page-header text-white pt-32 pb-20">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <span class="bg-sky-500/20 border border-sky-400/30 text-sky-100 px-4 py-1.5 rounded-full text-sm font-semibold mb-4 inline-block backdrop-blur-sm">
                Audio & Inspirasi
            </span>
            <h1 class="text-4xl md:text-5xl font-serif mb-4">Podcast <?php echo htmlspecialchars($settings['site_name']); ?></h1>
            <p class="text-sky-100 max-w-2xl mx-auto text-lg">
                Dengarkan obrolan santai namun bermakna seputar dunia remaja, hijrah, dan isu-isu keislaman terkini.
            </p>
            <div class="mt-8 flex justify-center space-x-4">
                 <?php if (!empty($settings['social_spotify'])): ?>
                <a href="<?php echo htmlspecialchars($settings['social_spotify']); ?>" target="_blank" class="bg-[#1DB954] hover:bg-[#1ed760] text-white px-6 py-2 rounded-full font-bold text-sm flex items-center transition shadow-lg">
                    <i class="fa-brands fa-spotify mr-2 text-xl"></i> Ikuti di Spotify
                </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow py-16 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Podcast Terbaru (Featured) -->
            <?php if ($featured_podcast && $page == 1): ?>
            <div class="mb-12">
                <h2 class="text-2xl font-serif text-slate-900 mb-6 border-l-4 border-sky-500 pl-4">Episode Terbaru</h2>
                <div class="bg-white rounded-3xl p-6 md:p-8 shadow-lg border border-slate-100 flex flex-col md:flex-row gap-8 items-center">
                    <div class="w-full md:w-1/3 relative group cursor-pointer" onclick="location.href='detail-podcast.php?id=<?php echo $featured_podcast['id']; ?>'">
                        <img src="<?php echo htmlspecialchars($featured_podcast['cover_image'] ?: 'https://via.placeholder.com/600x600'); ?>" class="rounded-2xl w-full shadow-md object-cover aspect-square">
                        <div class="absolute inset-0 bg-black/30 rounded-2xl flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                             <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center pl-1">
                                <i class="fa-solid fa-play text-sky-600 text-2xl"></i>
                             </div>
                        </div>
                    </div>
                    <div class="w-full md:w-2/3">
                        <div class="flex items-center space-x-3 mb-3">
                            <span class="bg-sky-100 text-sky-700 text-xs font-bold px-3 py-1 rounded-full">Eps. <?php echo str_pad($featured_podcast['episode_number'], 2, '0', STR_PAD_LEFT); ?></span>
                            <span class="text-slate-400 text-sm"><i class="fa-regular fa-clock mr-1"></i> <?php echo htmlspecialchars($featured_podcast['duration']); ?></span>
                        </div>
                        <h3 class="text-2xl md:text-3xl font-bold text-slate-900 mb-4 hover:text-sky-600 cursor-pointer transition" onclick="location.href='detail-podcast.php?id=<?php echo $featured_podcast['id']; ?>'"><?php echo htmlspecialchars($featured_podcast['title']); ?></h3>
                        <p class="text-slate-600 mb-6 leading-relaxed line-clamp-3">
                            <?php echo htmlspecialchars($featured_podcast['description']); ?>
                        </p>
                        <div class="flex flex-wrap gap-4">
                             <a href="detail-podcast.php?id=<?php echo $featured_podcast['id']; ?>" class="bg-slate-900 text-white px-6 py-3 rounded-full font-bold text-sm hover:bg-sky-600 transition flex items-center">
                                <i class="fa-solid fa-play mr-2"></i> Lihat Detail
                            </a>
                            <?php if ($featured_podcast['spotify_link']): ?>
                            <a href="<?php echo htmlspecialchars($featured_podcast['spotify_link']); ?>" target="_blank" class="border border-slate-300 text-slate-600 px-6 py-3 rounded-full font-bold text-sm hover:border-[#1DB954] hover:text-[#1DB954] transition flex items-center">
                                <i class="fa-brands fa-spotify mr-2"></i> Dengarkan
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Daftar Episode Lainnya -->
            <h2 class="text-2xl font-serif text-slate-900 mb-6 border-l-4 border-slate-300 pl-4">Episode Lainnya</h2>
            <div class="grid md:grid-cols-2 gap-6">

                <?php foreach ($podcasts as $podcast): ?>
                <!-- Episode Card -->
                <div class="bg-white p-5 rounded-2xl border border-slate-100 hover:shadow-xl transition-all card-hover flex flex-col sm:flex-row gap-5">
                    <div class="w-full sm:w-32 sm:h-32 shrink-0 relative cursor-pointer" onclick="location.href='detail-podcast.php?id=<?php echo $podcast['id']; ?>'">
                        <img src="<?php echo htmlspecialchars($podcast['cover_image'] ?: 'https://via.placeholder.com/300x300'); ?>" class="w-full h-full object-cover rounded-xl">
                    </div>
                    <div class="flex flex-col flex-grow justify-center">
                        <div class="flex justify-between items-start mb-2">
                            <span class="text-xs font-bold text-slate-400">Eps. <?php echo str_pad($podcast['episode_number'], 2, '0', STR_PAD_LEFT); ?> • <?php echo date('d M Y', strtotime($podcast['created_at'])); ?></span>
                            <span class="text-xs font-medium text-slate-500 bg-slate-100 px-2 py-0.5 rounded"><?php echo htmlspecialchars($podcast['duration']); ?></span>
                        </div>
                        <h4 class="text-lg font-bold text-slate-900 mb-2 leading-tight hover:text-sky-600 transition cursor-pointer" onclick="location.href='detail-podcast.php?id=<?php echo $podcast['id']; ?>'"><?php echo htmlspecialchars($podcast['title']); ?></h4>
                        <p class="text-sm text-slate-600 mb-4 line-clamp-2">
                            <?php echo htmlspecialchars($podcast['description']); ?>
                        </p>
                        <?php if ($podcast['spotify_link']): ?>
                        <a href="<?php echo htmlspecialchars($podcast['spotify_link']); ?>" target="_blank" class="text-sky-600 text-sm font-bold flex items-center hover:underline">
                            Dengarkan di Spotify <i class="fa-solid fa-arrow-up-right-from-square ml-1 text-xs"></i>
                        </a>
                        <?php else: ?>
                        <a href="detail-podcast.php?id=<?php echo $podcast['id']; ?>" class="text-sky-600 text-sm font-bold flex items-center hover:underline">
                            Lihat Detail <i class="fa-solid fa-arrow-right ml-1 text-xs"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($podcasts) && (!$featured_podcast || $page > 1)): ?>
                    <div class="col-span-2 text-center text-slate-500 py-10">Belum ada episode lainnya.</div>
                <?php endif; ?>

            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="flex justify-center items-center space-x-2 mt-12">
                 <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="w-10 h-10 rounded-full border border-slate-200 text-slate-400 hover:bg-slate-50 hover:text-sky-600 transition flex items-center justify-center">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                <?php else: ?>
                     <button class="w-10 h-10 rounded-full border border-slate-200 text-slate-300 flex items-center justify-center disabled:opacity-50" disabled>
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <button class="w-10 h-10 rounded-full bg-sky-600 text-white font-bold shadow-md flex items-center justify-center"><?php echo $i; ?></button>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>" class="w-10 h-10 rounded-full border border-slate-200 text-slate-600 hover:bg-sky-50 hover:text-sky-600 font-medium transition flex items-center justify-center"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="w-10 h-10 rounded-full border border-slate-200 text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition flex items-center justify-center">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <button class="w-10 h-10 rounded-full border border-slate-200 text-slate-300 flex items-center justify-center disabled:opacity-50" disabled>
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-black text-white pt-20 pb-10 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-3 gap-12 mb-16">
                <!-- Branding -->
                <div>
                    <div class="flex items-center space-x-2 mb-6">
                        <div class="w-8 h-8 bg-sky-500 rounded flex items-center justify-center text-white font-bold">AF</div>
                        <span class="text-xl font-bold text-white tracking-wider"><?php echo htmlspecialchars(strtoupper($settings['site_name'])); ?></span>
                    </div>
                    <p class="text-sm leading-relaxed text-slate-400">
                        Wadah pembinaan spiritual dan intelektual pemuda muslim. Menebar kebaikan melalui dakwah kreatif dan inspiratif.
                    </p>
                </div>
                
                <!-- Navigasi -->
                <div>
                    <h4 class="text-sky-500 font-bold mb-6 uppercase tracking-widest text-sm">Navigasi</h4>
                    <ul class="space-y-4 text-sm text-white font-medium">
                        <li><a href="index.php" class="hover:text-sky-400 transition">Beranda</a></li>
                        <li><a href="index.php#tentang" class="hover:text-sky-400 transition">Tentang Kami</a></li>
                        <li><a href="index.php#visi-misi" class="hover:text-sky-400 transition">Visi & Misi</a></li>
                        <li><a href="podcast.php" class="hover:text-sky-400 transition">Podcast</a></li>
                    </ul>
                </div>

                <!-- Kontak & Sosial Media -->
                <div>
                    <h4 class="text-sky-500 font-bold mb-6 uppercase tracking-widest text-sm">Hubungi Kami</h4>
                    <ul class="space-y-4 text-sm text-slate-300 mb-8 font-medium">
                        <li class="flex items-start space-x-3">
                            <i class="fa-solid fa-location-dot text-sky-500 mt-1"></i>
                            <span>Sekretariat Al Farabi, Gedung C, Indonesia</span>
                        </li>
                        <li class="flex items-center space-x-3">
                            <i class="fa-solid fa-envelope text-sky-500"></i>
                            <span>official@alfarabi.org</span>
                        </li>
                    </ul>
                    
                     <div class="flex items-center space-x-6">
                        <?php if (!empty($settings['social_instagram'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['social_instagram']); ?>" class="text-white hover:text-sky-500 transition text-2xl" title="Instagram">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($settings['social_tiktok'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['social_tiktok']); ?>" class="text-white hover:text-sky-500 transition text-2xl" title="TikTok">
                            <i class="fa-brands fa-tiktok"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($settings['social_twitter'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['social_twitter']); ?>" class="text-white hover:text-sky-500 transition text-2xl" title="X (Twitter)">
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="pt-8 border-t border-slate-900 text-center">
                <p class="text-[10px] text-slate-600 uppercase tracking-[0.2em] font-bold">
                    &copy; 2025 <?php echo htmlspecialchars($settings['site_name']); ?>. Menebar Cahaya Islam.
                </p>
            </div>
        </div>
    </footer>

    <script>
        // Toggle Menu Mobile
        const btn = document.getElementById('mobile-menu-button');
        const menu = document.getElementById('mobile-menu');

        btn.addEventListener('click', () => {
            menu.classList.toggle('hidden');
        });
    </script>
</body>
</html>
