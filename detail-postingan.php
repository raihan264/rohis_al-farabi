<?php
require 'db.php';

// Fetch Settings
$settings_stmt = $db->query("SELECT * FROM settings");
$settings = [];
while ($row = $settings_stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: postingan.php");
    exit;
}

// Fetch Post
$stmt = $db->prepare("SELECT * FROM posts WHERE id = ? AND status = 'published'");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    echo "Artikel tidak ditemukan atau belum dipublikasikan.";
    exit;
}

// Increment Views
$updateStmt = $db->prepare("UPDATE posts SET views = views + 1 WHERE id = ?");
$updateStmt->execute([$id]);

// Fetch Related Posts (Same category, excluding current)
$related_stmt = $db->prepare("SELECT * FROM posts WHERE category = ? AND id != ? AND status = 'published' ORDER BY created_at DESC LIMIT 3");
$related_stmt->execute([$post['category'], $id]);
$related_posts = $related_stmt->fetchAll();

// Fetch Latest Podcasts for Sidebar
$podcast_stmt = $db->query("SELECT * FROM podcasts ORDER BY created_at DESC LIMIT 3");
$podcasts = $podcast_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - <?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }
        /* Styling konten artikel */
        .article-content p {
            margin-bottom: 1.5rem;
            line-height: 1.8;
            color: #334155; /* slate-700 */
        }
        .article-content h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.875rem; /* 30px */
            font-weight: 700;
            color: #0c4a6e; /* sky-900 */
            margin-top: 2.5rem;
            margin-bottom: 1rem;
        }
        .article-content h3 {
            font-size: 1.5rem; /* 24px */
            font-weight: 600;
            color: #0284c7; /* sky-600 */
            margin-top: 2rem;
            margin-bottom: 0.75rem;
        }
        .article-content ul {
            list-style-type: disc;
            margin-left: 1.5rem;
            margin-bottom: 1.5rem;
            color: #334155;
        }
        .article-content ol {
            list-style-type: decimal;
            margin-left: 1.5rem;
            margin-bottom: 1.5rem;
            color: #334155;
        }
        .article-content li {
            margin-bottom: 0.5rem;
        }
        .article-content blockquote {
            border-left: 4px solid #0284c7; /* sky-600 */
            padding-left: 1.5rem;
            font-style: italic;
            color: #475569; /* slate-600 */
            margin: 2rem 0;
            background-color: #f0f9ff; /* sky-50 */
            padding: 1.5rem;
            border-radius: 0 0.5rem 0.5rem 0;
        }
        .article-content img {
            max-width: 100%;
            height: auto;
            border-radius: 0.5rem;
            margin: 1.5rem 0;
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
                    <a href="postingan.php" class="text-sky-600 border-b-2 border-sky-600 pb-1">Postingan</a>
                    <a href="podcast.php" class="text-slate-600 hover:text-sky-600 transition">Podcast</a>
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
            <a href="postingan.php" class="block text-sky-600 font-bold">Postingan</a>
            <a href="podcast.php" class="block text-slate-600 font-medium">Podcast</a>
        </div>
    </nav>

    <!-- Konten Artikel -->
    <main class="pt-32 pb-20 flex-grow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Breadcrumb -->
            <nav class="flex mb-8 text-sm text-slate-500" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-2">
                    <li><a href="index.php" class="hover:text-sky-600 transition">Beranda</a></li>
                    <li><i class="fa-solid fa-chevron-right text-xs"></i></li>
                    <li><a href="postingan.php" class="hover:text-sky-600 transition">Postingan</a></li>
                    <li><i class="fa-solid fa-chevron-right text-xs"></i></li>
                    <li class="text-slate-800 font-medium truncate"><?php echo htmlspecialchars($post['title']); ?></li>
                </ol>
            </nav>

            <div class="grid lg:grid-cols-12 gap-12">
                <!-- Kolom Kiri: Artikel Utama (Lebar 8/12) -->
                <article class="lg:col-span-8">
                    <!-- Header Artikel -->
                    <header class="mb-10">
                        <span class="inline-block bg-sky-100 text-sky-700 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide mb-4">
                            <?php echo htmlspecialchars($post['category']); ?>
                        </span>
                        <h1 class="text-3xl md:text-5xl font-serif text-slate-900 leading-tight mb-6">
                            <?php echo htmlspecialchars($post['title']); ?>
                        </h1>
                        <div class="flex items-center space-x-6 text-sm text-slate-500 border-b border-slate-100 pb-8">
                            <div class="flex items-center">
                                <i class="fa-regular fa-calendar mr-2"></i> <?php echo date('d F Y', strtotime($post['created_at'])); ?>
                            </div>
                            <div class="flex items-center">
                                <i class="fa-regular fa-eye mr-2"></i> <?php echo $post['views']; ?> Views
                            </div>
                        </div>
                    </header>

                    <!-- Featured Image -->
                    <?php if (!empty($post['image'])): ?>
                    <div class="rounded-3xl overflow-hidden mb-10 shadow-lg bg-slate-200 min-h-[300px] relative group">
                        <img src="<?php echo htmlspecialchars($post['image']); ?>" 
                             alt="<?php echo htmlspecialchars($post['title']); ?>" 
                             class="w-full h-auto object-cover"
                             onerror="this.onerror=null; this.parentElement.style.display='none'">
                    </div>
                    <?php endif; ?>

                    <!-- Isi Artikel -->
                    <div class="article-content text-lg">
                        <?php echo $post['content']; // WYSIWYG content is safe to output directly if admin is trusted, otherwise use purifier ?>
                    </div>

                    <!-- Share -->
                    <div class="mt-12 pt-8 border-t border-slate-200">
                        <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                            <div class="flex items-center space-x-3">
                                <span class="text-sm font-bold text-slate-500">Bagikan:</span>
                                <a href="https://wa.me/?text=<?php echo urlencode($post['title'] . ' ' . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" target="_blank" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-green-500 hover:text-white transition flex items-center justify-center text-slate-600">
                                    <i class="fa-brands fa-whatsapp"></i>
                                </a>
                                <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($post['title']); ?>&url=<?php echo urlencode((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" target="_blank" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-sky-500 hover:text-white transition flex items-center justify-center text-slate-600">
                                    <i class="fa-brands fa-twitter"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Kolom Kanan: Sidebar (Lebar 4/12) -->
                <aside class="lg:col-span-4 space-y-8">
                    
                    <!-- Widget: Postingan Terkait -->
                    <?php if (!empty($related_posts)): ?>
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                        <h4 class="font-serif font-bold text-lg mb-4 text-slate-900">Postingan Terkait</h4>
                        <div class="space-y-4">
                            <?php foreach ($related_posts as $related): ?>
                            <a href="detail-postingan.php?id=<?php echo $related['id']; ?>" class="flex space-x-3 group">
                                <div class="w-20 h-20 rounded-lg overflow-hidden shrink-0 bg-slate-100">
                                    <img src="<?php echo htmlspecialchars($related['image'] ?: 'https://via.placeholder.com/200x200'); ?>" class="w-full h-full object-cover group-hover:opacity-80 transition" onerror="this.style.display='none'">
                                </div>
                                <div>
                                    <h5 class="text-sm font-bold text-slate-800 group-hover:text-sky-600 transition line-clamp-2"><?php echo htmlspecialchars($related['title']); ?></h5>
                                    <span class="text-xs text-slate-400 mt-1 block"><?php echo date('d M Y', strtotime($related['created_at'])); ?></span>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Widget: Podcast Terbaru -->
                    <?php if (!empty($podcasts)): ?>
                    <div class="bg-sky-50 p-6 rounded-2xl border border-sky-100">
                        <h4 class="font-serif font-bold text-lg mb-2 text-sky-800">Dengarkan Podcast</h4>
                        <p class="text-xs text-slate-600 mb-4">Lelah membaca? Dengarkan kajian singkat kami.</p>
                        
                        <?php foreach ($podcasts as $podcast): ?>
                        <a href="detail-podcast.php?id=<?php echo $podcast['id']; ?>" class="block mb-3">
                            <div class="bg-white p-3 rounded-xl flex items-center space-x-3 shadow-sm cursor-pointer hover:shadow-md transition">
                                <div class="w-10 h-10 bg-sky-500 rounded-lg flex items-center justify-center text-white shrink-0 overflow-hidden relative group-hover:opacity-90">
                                    <img src="<?php echo htmlspecialchars($podcast['cover_image'] ?: 'https://via.placeholder.com/100x100'); ?>" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 flex items-center justify-center bg-black/20">
                                        <i class="fa-solid fa-play text-xs text-white"></i>
                                    </div>
                                </div>
                                <div class="overflow-hidden">
                                    <h5 class="text-xs font-bold text-slate-900 truncate"><?php echo htmlspecialchars($podcast['title']); ?></h5>
                                    <p class="text-[10px] text-slate-500">Eps <?php echo $podcast['episode_number']; ?> • <?php echo htmlspecialchars($podcast['duration']); ?></p>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                        
                        <a href="podcast.php" class="text-xs font-bold text-sky-600 hover:underline block text-center mt-2">Lihat Semua Episode</a>
                    </div>
                    <?php endif; ?>

                </aside>
            </div>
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
