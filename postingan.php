<?php
require 'db.php';

// Fetch Settings
$settings_stmt = $db->query("SELECT * FROM settings");
$settings = [];
while ($row = $settings_stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}

// Search and Filter Logic
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 6;
$offset = ($page - 1) * $limit;

$where_clauses = ["status = 'published'"];
$params = [];

if ($search) {
    $where_clauses[] = "(title LIKE ? OR content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $where_clauses[] = "category = ?";
    $params[] = $category;
}

$where_sql = "WHERE " . implode(' AND ', $where_clauses);

// Count total posts for pagination
$count_sql = "SELECT COUNT(*) FROM posts $where_sql";
$stmt = $db->prepare($count_sql);
$stmt->execute($params);
$total_posts = $stmt->fetchColumn();
$total_pages = ceil($total_posts / $limit);

// Fetch posts
$sql = "SELECT * FROM posts $where_sql ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Fetch one featured post (latest published)
$featured_stmt = $db->query("SELECT * FROM posts WHERE status = 'published' ORDER BY views DESC, created_at DESC LIMIT 1");
$featured_post = $featured_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artikel & Berita - <?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }
        .page-header {
            background: linear-gradient(rgba(12, 74, 110, 0.9), rgba(12, 74, 110, 0.8)), url('https://images.unsplash.com/photo-1519817650390-64a93db51149?auto=format&fit=crop&q=80&w=1920');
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
                <!-- Logo -->
                <a href="index.php" class="flex items-center space-x-2">
                     <?php if (!empty($settings['site_logo']) && file_exists($settings['site_logo'])): ?>
                        <img src="<?php echo htmlspecialchars($settings['site_logo']); ?>" class="w-10 h-10 rounded-lg object-contain">
                    <?php else: ?>
                        <div class="w-10 h-10 bg-sky-500 rounded-lg flex items-center justify-center text-white font-bold text-xl">AF</div>
                    <?php endif; ?>
                    <span class="text-xl font-bold text-slate-900 tracking-tight"><?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></span>
                </a>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex space-x-8 text-sm font-semibold">
                    <a href="index.php" class="text-slate-600 hover:text-sky-600 transition">Beranda</a>
                    <a href="index.php#tentang" class="text-slate-600 hover:text-sky-600 transition">Tentang Kami</a>
                    <a href="index.php#visi-misi" class="text-slate-600 hover:text-sky-600 transition">Visi & Misi</a>
                    <a href="postingan.php" class="text-sky-600 border-b-2 border-sky-600 pb-1">Postingan</a>
                    <a href="podcast.php" class="text-slate-600 hover:text-sky-600 transition">Podcast</a>
                </div>

                <!-- Mobile Button -->
                <div class="md:hidden">
                    <button id="mobile-menu-button" class="text-slate-600 p-2">
                        <i class="fa-solid fa-bars text-2xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-b border-slate-100 px-4 py-6 space-y-4 shadow-xl absolute w-full top-20 left-0 z-40">
            <a href="index.php" class="block text-slate-600 font-medium">Beranda</a>
            <a href="index.php#tentang" class="block text-slate-600 font-medium">Tentang Kami</a>
            <a href="postingan.php" class="block text-sky-600 font-bold">Postingan</a>
            <a href="podcast.php" class="block text-slate-600 font-medium">Podcast</a>
        </div>
    </nav>

    <!-- Page Header -->
    <header class="page-header text-white pt-32 pb-20">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <span class="bg-sky-500/20 border border-sky-400/30 text-sky-100 px-4 py-1.5 rounded-full text-sm font-semibold mb-4 inline-block backdrop-blur-sm">
                Blog & Artikel
            </span>
            <h1 class="text-4xl md:text-5xl font-serif mb-4">Arsip Dakwah & Kegiatan</h1>
            <p class="text-sky-100 max-w-2xl mx-auto text-lg">
                Kumpulan tulisan inspiratif, dokumentasi kegiatan, dan wawasan keislaman untuk memperkaya hati dan pikiran.
            </p>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow py-16 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Search & Filter -->
            <div class="flex flex-col lg:flex-row justify-between items-center gap-6 mb-12">
                <!-- Categories -->
                <form action="" method="GET" id="filterForm" class="flex flex-wrap justify-center gap-2">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" name="category" value="" class="px-5 py-2 rounded-full font-medium text-sm transition <?php echo $category == '' ? 'bg-sky-600 text-white shadow-md' : 'bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-600 border border-slate-200'; ?>">Semua</button>
                    <button type="submit" name="category" value="Dakwah" class="px-5 py-2 rounded-full font-medium text-sm transition <?php echo $category == 'Dakwah' ? 'bg-sky-600 text-white shadow-md' : 'bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-600 border border-slate-200'; ?>">Dakwah</button>
                    <button type="submit" name="category" value="Kegiatan" class="px-5 py-2 rounded-full font-medium text-sm transition <?php echo $category == 'Kegiatan' ? 'bg-sky-600 text-white shadow-md' : 'bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-600 border border-slate-200'; ?>">Kegiatan</button>
                    <button type="submit" name="category" value="Opini" class="px-5 py-2 rounded-full font-medium text-sm transition <?php echo $category == 'Opini' ? 'bg-sky-600 text-white shadow-md' : 'bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-600 border border-slate-200'; ?>">Opini</button>
                </form>

                <!-- Search Bar -->
                <form action="" method="GET" class="relative w-full lg:w-80">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari artikel..." class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-200 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 text-sm">
                    <button type="submit" class="absolute left-4 top-3 text-slate-400 text-sm"><i class="fa-solid fa-search"></i></button>
                </form>
            </div>

            <?php if ($featured_post && $page == 1 && !$search && !$category): ?>
            <!-- Featured Post (Highlight) -->
            <div onclick="location.href='detail-postingan.php?id=<?php echo $featured_post['id']; ?>'" class="bg-white rounded-[2rem] shadow-lg overflow-hidden border border-slate-100 mb-16 flex flex-col lg:flex-row group cursor-pointer hover:shadow-2xl transition-all duration-300">
                <div class="lg:w-1/2 overflow-hidden h-64 lg:h-auto relative">
                    <img src="<?php echo htmlspecialchars($featured_post['image'] ?: 'https://via.placeholder.com/1200x800'); ?>" alt="Featured" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    <div class="absolute top-4 left-4">
                        <span class="bg-sky-600 text-white text-xs font-bold px-3 py-1.5 rounded-full uppercase tracking-wide">Terpopuler</span>
                    </div>
                </div>
                <div class="lg:w-1/2 p-8 lg:p-12 flex flex-col justify-center">
                    <div class="flex items-center text-slate-400 text-xs mb-4 font-medium">
                        <i class="fa-regular fa-calendar mr-2"></i> <?php echo date('d M Y', strtotime($featured_post['created_at'])); ?>
                        <span class="mx-2">•</span>
                        <i class="fa-regular fa-user mr-2"></i> Admin
                    </div>
                    <h2 class="text-2xl md:text-3xl font-serif text-slate-900 mb-4 group-hover:text-sky-600 transition-colors">
                        <?php echo htmlspecialchars($featured_post['title']); ?>
                    </h2>
                    <p class="text-slate-600 mb-6 leading-relaxed line-clamp-3">
                         <?php echo strip_tags(html_entity_decode($featured_post['content'])); ?>
                    </p>
                    <div>
                        <a href="detail-postingan.php?id=<?php echo $featured_post['id']; ?>" class="inline-flex items-center px-6 py-3 bg-slate-900 text-white rounded-full text-sm font-bold hover:bg-sky-600 transition-colors">
                            Baca Artikel Utama <i class="fa-solid fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Article Grid -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8 mb-16">
                <?php foreach ($posts as $post): ?>
                <article onclick="location.href='detail-postingan.php?id=<?php echo $post['id']; ?>'" class="bg-white rounded-2xl overflow-hidden shadow-sm flex flex-col h-full card-hover border border-slate-100 cursor-pointer">
                    <div class="relative h-52 overflow-hidden">
                        <img src="<?php echo htmlspecialchars($post['image'] ?: 'https://via.placeholder.com/600x400'); ?>" class="w-full h-full object-cover">
                        <div class="absolute bottom-4 left-4 bg-white/90 backdrop-blur-sm px-3 py-1 rounded-lg text-xs font-bold text-sky-700 uppercase">
                            <?php echo htmlspecialchars($post['category']); ?>
                        </div>
                    </div>
                    <div class="p-6 flex flex-col flex-grow">
                        <h3 class="text-xl font-bold text-slate-900 mb-3 line-clamp-2 hover:text-sky-600 cursor-pointer transition"><?php echo htmlspecialchars($post['title']); ?></h3>
                        <p class="text-sm mb-6 line-clamp-3 flex-grow text-slate-500">
                             <?php echo strip_tags(html_entity_decode($post['content'])); ?>
                        </p>
                        <div class="flex justify-between items-center mt-auto border-t border-slate-50 pt-4">
                            <span class="text-xs text-slate-400"><?php echo date('d M Y', strtotime($post['created_at'])); ?></span>
                            <a href="detail-postingan.php?id=<?php echo $post['id']; ?>" class="text-sky-600 font-bold text-sm hover:underline">Baca <i class="fa-solid fa-arrow-right ml-1"></i></a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
                 <?php if (empty($posts)): ?>
                    <div class="col-span-3 text-center text-slate-500 py-10">Tidak ada postingan ditemukan.</div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="flex justify-center items-center space-x-2">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="w-10 h-10 rounded-full border border-slate-200 text-slate-400 hover:bg-slate-50 hover:text-sky-600 transition flex items-center justify-center">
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
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="w-10 h-10 rounded-full border border-slate-200 text-slate-600 hover:bg-sky-50 hover:text-sky-600 font-medium transition flex items-center justify-center"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="w-10 h-10 rounded-full border border-slate-200 text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition flex items-center justify-center">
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

    <!-- Footer (Sama dengan Beranda) -->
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
