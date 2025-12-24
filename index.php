<?php
require 'db.php';

// Fetch Settings
$settings_stmt = $db->query("SELECT * FROM settings");
$settings = [];
while ($row = $settings_stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}

// Fetch Latest 3 Posts
$posts_stmt = $db->query("SELECT * FROM posts WHERE status = 'published' ORDER BY created_at DESC LIMIT 3");
$latest_posts = $posts_stmt->fetchAll();

// Fetch Latest 4 Podcasts
$podcasts_stmt = $db->query("SELECT * FROM podcasts ORDER BY created_at DESC LIMIT 4");
$latest_podcasts = $podcasts_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?> - Profesional & Modern</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }
        .hero-gradient {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.8)), url('https://images.unsplash.com/photo-1519817650390-64a93db51149?auto=format&fit=crop&q=80&w=1920');
            background-size: cover;
            background-position: center;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            transition: all 0.3s ease;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 overflow-x-hidden">

    <!-- Navigasi -->
    <nav class="fixed w-full z-50 bg-white/95 backdrop-blur-md shadow-sm border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                <div class="flex items-center space-x-2">
                    <?php if (!empty($settings['site_logo']) && file_exists($settings['site_logo'])): ?>
                        <img src="<?php echo htmlspecialchars($settings['site_logo']); ?>" class="w-10 h-10 rounded-lg object-contain">
                    <?php else: ?>
                        <div class="w-10 h-10 bg-sky-500 rounded-lg flex items-center justify-center text-white font-bold text-xl">AF</div>
                    <?php endif; ?>
                    <span class="text-xl font-bold text-slate-900 tracking-tight"><?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></span>
                </div>
                
                <div class="hidden md:flex space-x-8 text-sm font-semibold">
                    <a href="index.php" class="text-sky-600 border-b-2 border-sky-600 pb-1">Beranda</a>
                    <a href="#tentang" class="text-slate-600 hover:text-sky-600 transition">Tentang Kami</a>
                    <a href="#visi-misi" class="text-slate-600 hover:text-sky-600 transition">Visi & Misi</a>
                    <a href="postingan.php" class="text-slate-600 hover:text-sky-600 transition">Postingan</a>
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
        <div id="mobile-menu" class="hidden md:hidden bg-white border-b border-slate-100 px-4 py-6 space-y-4 shadow-xl">
            <a href="index.php" class="block text-sky-600 font-bold">Beranda</a>
            <a href="#tentang" class="block text-slate-600 font-medium">Tentang Kami</a>
            <a href="#visi-misi" class="block text-slate-600 font-medium">Visi & Misi</a>
            <a href="postingan.php" class="block text-slate-600 font-medium">Postingan</a>
            <a href="podcast.php" class="block text-slate-600 font-medium">Podcast</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="relative min-h-screen flex items-center justify-center text-white hero-gradient pt-20">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-4xl md:text-6xl font-serif mb-6 leading-tight">
                <?php 
                $hero_title = $settings['hero_title'] ?? "Membina Generasi Qur'ani, Menebar Cahaya Islam.";
                // Split by comma for styling if needed, or just output. The original HTML had split styling.
                // Simulating the split logic for styling if comma exists
                $parts = explode(',', $hero_title, 2);
                if (count($parts) > 1) {
                    echo htmlspecialchars($parts[0]) . ", <br><span class=\"text-sky-400\">" . htmlspecialchars($parts[1]) . "</span>";
                } else {
                    echo htmlspecialchars($hero_title);
                }
                ?>
            </h1>
            <p class="text-lg md:text-xl text-white mb-10 max-w-2xl mx-auto leading-relaxed opacity-90">
                <?php echo htmlspecialchars($settings['hero_description'] ?? "Wadah kreativitas dan pembinaan spiritual bagi pemuda Muslim untuk menjadi pribadi yang berakhlak mulia, cerdas, dan mandiri."); ?>
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="postingan.php" class="bg-sky-500 hover:bg-sky-600 px-10 py-4 rounded-full font-bold transition shadow-lg flex items-center justify-center">
                    Baca Postingan
                </a>
                <a href="podcast.php" class="bg-white/10 hover:bg-white/20 backdrop-blur-md px-10 py-4 rounded-full font-bold transition border border-white/30 flex items-center justify-center">
                    Dengarkan Podcast
                </a>
            </div>
        </div>
    </header>

    <!-- Tentang Kami -->
    <section id="tentang" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row gap-16 items-center">
                <div class="w-full md:w-1/2">
                    <img src="https://images.unsplash.com/photo-1542831371-29b0f74f9713?auto=format&fit=crop&q=80&w=800" alt="Tentang Rohis" class="rounded-[2rem] shadow-xl object-cover h-[400px] w-full">
                </div>
                <div class="w-full md:w-1/2">
                    <h2 class="text-3xl md:text-4xl font-serif text-sky-600 mb-6">Tentang <?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></h2>
                    <p class="text-slate-600 leading-relaxed mb-8">
                        <?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?> adalah organisasi yang berfokus pada pembinaan dakwah Islam di lingkungan sekolah. Kami berkomitmen untuk membentuk karakter pemuda yang seimbang antara kecerdasan emosional, spiritual, dan intelektual.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex items-center space-x-3 text-slate-700">
                            <i class="fa-solid fa-circle-check text-sky-500"></i>
                            <span class="font-medium text-slate-600 text-sm">Pembinaan Rutin</span>
                        </div>
                        <div class="flex items-center space-x-3 text-slate-700">
                            <i class="fa-solid fa-circle-check text-sky-500"></i>
                            <span class="font-medium text-slate-600 text-sm">Kajian Kreatif</span>
                        </div>
                        <div class="flex items-center space-x-3 text-slate-700">
                            <i class="fa-solid fa-circle-check text-sky-500"></i>
                            <span class="font-medium text-slate-600 text-sm">Bakti Sosial</span>
                        </div>
                        <div class="flex items-center space-x-3 text-slate-700">
                            <i class="fa-solid fa-circle-check text-sky-500"></i>
                            <span class="font-medium text-slate-600 text-sm">Rihlah Alam</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Visi & Misi -->
    <section id="visi-misi" class="py-24 bg-slate-900 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-serif text-sky-500 mb-4">Visi & Misi</h2>
                <div class="h-1 w-20 bg-sky-500 mx-auto"></div>
            </div>
            
            <div class="grid md:grid-cols-2 gap-12">
                <div class="bg-slate-800 p-10 rounded-3xl border border-slate-700 shadow-lg">
                    <h3 class="text-2xl font-bold text-sky-400 mb-6 flex items-center">
                        <i class="fa-solid fa-eye mr-3"></i> Visi
                    </h3>
                    <p class="text-white text-lg leading-relaxed italic opacity-90">
                        "Terwujudnya generasi muda yang bertaqwa, berwawasan luas, dan mampu memberikan kontribusi nyata bagi kemajuan peradaban Islam."
                    </p>
                </div>

                <div class="bg-slate-800 p-10 rounded-3xl border border-slate-700 shadow-lg">
                    <h3 class="text-2xl font-bold text-sky-400 mb-6 flex items-center">
                        <i class="fa-solid fa-bullseye mr-3"></i> Misi
                    </h3>
                    <ul class="space-y-4 text-white">
                        <li class="flex items-start">
                            <i class="fa-solid fa-chevron-right text-sky-500 mt-1.5 mr-3 text-sm"></i>
                            <span class="opacity-90">Mengadakan program penguatan akidah dan pemahaman agama secara mendalam.</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fa-solid fa-chevron-right text-sky-500 mt-1.5 mr-3 text-sm"></i>
                            <span class="opacity-90">Menumbuhkan jiwa kepemimpinan dan kemandirian melalui berbagai kegiatan organisasi.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Postingan Terbaru -->
    <section id="berita" class="py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-12 border-b border-slate-100 pb-6">
                <h2 class="text-3xl md:text-4xl font-serif text-sky-600 mb-2">Postingan Terbaru</h2>
                <p class="text-slate-500 text-sm italic">Informasi dan artikel terkini untuk ummat</p>
            </div>

            <div class="grid md:grid-cols-3 gap-8 mb-12">
                <?php foreach ($latest_posts as $post): ?>
                <article class="bg-white rounded-2xl overflow-hidden shadow-md flex flex-col h-full card-hover border border-slate-100 transition-all duration-300">
                    <img src="<?php echo htmlspecialchars($post['image'] ?: 'https://via.placeholder.com/600x400'); ?>" class="h-52 w-full object-cover">
                    <div class="p-6 flex flex-col flex-grow">
                        <span class="text-sky-600 text-xs font-bold uppercase mb-2"><?php echo htmlspecialchars($post['category']); ?></span>
                        <h3 class="text-xl font-bold text-slate-900 mb-3 line-clamp-2"><?php echo htmlspecialchars($post['title']); ?></h3>
                        <p class="text-sm mb-6 line-clamp-3 flex-grow text-slate-500">
                            <?php echo strip_tags(html_entity_decode($post['content'])); ?>
                        </p>
                        <a href="detail-postingan.php?id=<?php echo $post['id']; ?>" class="text-sky-600 font-bold text-sm mt-auto inline-flex items-center hover:underline">
                            Selengkapnya <i class="fa-solid fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
                <?php if (empty($latest_posts)): ?>
                    <div class="col-span-3 text-center text-slate-500 py-10">Belum ada postingan.</div>
                <?php endif; ?>
            </div>

            <!-- Lihat Semua Postingan di Bawah -->
            <div class="flex justify-center">
                <a href="postingan.php" class="inline-flex items-center px-8 py-3 rounded-full border border-sky-600 text-sky-600 font-bold text-sm hover:bg-sky-600 hover:text-white transition-all duration-300">
                    Lihat Semua Postingan <i class="fa-solid fa-chevron-right ml-3 text-xs"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Podcast Section -->
    <section id="podcast" class="py-24 bg-sky-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-12 border-b border-sky-100 pb-6">
                <h2 class="text-3xl md:text-4xl font-serif text-sky-600 mb-2">Podcast Al Farabi</h2>
                <p class="text-slate-500 text-sm italic text-left">Inspirasi dalam format audio</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
                <?php foreach ($latest_podcasts as $podcast): ?>
                <a href="detail-podcast.php?id=<?php echo $podcast['id']; ?>" class="block">
                    <div class="bg-white p-4 rounded-2xl flex items-center space-x-4 shadow-sm border border-sky-100 hover:border-sky-300 transition-all cursor-pointer group">
                        <div class="relative w-16 h-16 shrink-0">
                            <img src="<?php echo htmlspecialchars($podcast['cover_image'] ?: 'https://via.placeholder.com/200x200'); ?>" class="w-full h-full object-cover rounded-xl group-hover:brightness-75 transition-all">
                            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                <i class="fa-solid fa-play text-white text-xs"></i>
                            </div>
                        </div>
                        <div class="overflow-hidden">
                            <h4 class="font-bold text-slate-900 text-sm truncate"><?php echo htmlspecialchars($podcast['title']); ?></h4>
                            <p class="text-xs text-slate-400 font-medium italic"><?php echo htmlspecialchars($podcast['duration']); ?> • Eps <?php echo str_pad($podcast['episode_number'], 2, '0', STR_PAD_LEFT); ?></p>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
                <?php if (empty($latest_podcasts)): ?>
                    <div class="col-span-4 text-center text-slate-500 py-10">Belum ada podcast.</div>
                <?php endif; ?>
            </div>

            <!-- Lihat Semua Podcast di Bawah -->
            <div class="flex justify-center">
                <a href="podcast.php" class="inline-flex items-center px-8 py-3 rounded-full bg-sky-100 text-sky-700 font-bold text-sm hover:bg-sky-600 hover:text-white transition-all duration-300">
                    Dengarkan Semua Episode <i class="fa-solid fa-microphone-lines ml-3"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="kontak" class="bg-black text-white pt-20 pb-10">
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
                        <li><a href="#tentang" class="hover:text-sky-400 transition">Tentang Kami</a></li>
                        <li><a href="#visi-misi" class="hover:text-sky-400 transition">Visi & Misi</a></li>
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
                    
                    <!-- Media Sosial Sesuai Permintaan -->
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

        document.querySelectorAll('#mobile-menu a').forEach(link => {
            link.addEventListener('click', () => {
                menu.classList.add('hidden');
            });
        });
    </script>
</body>
</html>
