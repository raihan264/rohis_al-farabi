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
    header("Location: podcast.php");
    exit;
}

$stmt = $db->prepare("SELECT * FROM podcasts WHERE id = ?");
$stmt->execute([$id]);
$podcast = $stmt->fetch();

if (!$podcast) {
    echo "Podcast tidak ditemukan.";
    exit;
}

// Fetch other podcasts for sidebar
$related_stmt = $db->prepare("SELECT * FROM podcasts WHERE id != ? ORDER BY created_at DESC LIMIT 3");
$related_stmt->execute([$id]);
$related_podcasts = $related_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eps <?php echo $podcast['episode_number']; ?>: <?php echo htmlspecialchars($podcast['title']); ?> - <?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }
        /* Animasi halus untuk tombol play */
        .play-btn-pulse {
            animation: pulse-ring 2s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }
        @keyframes pulse-ring {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(14, 165, 233, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(14, 165, 233, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(14, 165, 233, 0); }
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

    <!-- Konten Utama -->
    <main class="flex-grow pt-32 pb-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Breadcrumb -->
            <nav class="flex mb-8 text-sm text-slate-500" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-2">
                    <li><a href="index.php" class="hover:text-sky-600 transition">Beranda</a></li>
                    <li><i class="fa-solid fa-chevron-right text-xs"></i></li>
                    <li><a href="podcast.php" class="hover:text-sky-600 transition">Podcast</a></li>
                    <li><i class="fa-solid fa-chevron-right text-xs"></i></li>
                    <li class="text-slate-800 font-medium truncate">Eps <?php echo $podcast['episode_number']; ?>: <?php echo htmlspecialchars($podcast['title']); ?></li>
                </ol>
            </nav>

            <!-- Player / Header Section -->
            <div class="bg-white rounded-[2rem] shadow-xl border border-slate-100 overflow-hidden mb-12">
                <div class="flex flex-col md:flex-row">
                    <!-- Cover Image -->
                    <div class="w-full md:w-2/5 relative bg-slate-100 min-h-[300px]">
                        <img src="<?php echo htmlspecialchars($podcast['cover_image'] ?: 'https://via.placeholder.com/800x800'); ?>" 
                             alt="Cover Podcast" 
                             class="w-full h-full object-cover absolute inset-0"
                             onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'w-full h-full flex items-center justify-center text-slate-400 bg-slate-200\'><i class=\'fa-solid fa-microphone-lines text-6xl\'></i></div>'">
                        <div class="absolute top-4 left-4">
                            <span class="bg-black/70 backdrop-blur-md text-white text-xs font-bold px-3 py-1.5 rounded-full uppercase tracking-wide border border-white/20">
                                Episode <?php echo str_pad($podcast['episode_number'], 2, '0', STR_PAD_LEFT); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Info & Actions -->
                    <div class="w-full md:w-3/5 p-8 md:p-12 flex flex-col justify-center">
                        <div class="flex items-center space-x-4 text-sm text-slate-500 mb-4">
                            <span class="flex items-center"><i class="fa-regular fa-calendar mr-2"></i> <?php echo date('d M Y', strtotime($podcast['created_at'])); ?></span>
                            <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
                            <span class="flex items-center text-sky-600 font-semibold"><i class="fa-regular fa-clock mr-2"></i> <?php echo htmlspecialchars($podcast['duration']); ?></span>
                        </div>
                        
                        <h1 class="text-3xl md:text-4xl font-serif text-slate-900 mb-6 leading-tight">
                            <?php echo htmlspecialchars($podcast['title']); ?>
                        </h1>

                        <p class="text-slate-600 mb-8 leading-relaxed line-clamp-3">
                            <?php echo htmlspecialchars($podcast['description']); ?>
                        </p>

                        <div class="flex flex-col sm:flex-row gap-4">
                            <?php if ($podcast['spotify_link']): ?>
                            <a href="<?php echo htmlspecialchars($podcast['spotify_link']); ?>" target="_blank" class="bg-[#1DB954] hover:bg-[#1ed760] text-white px-8 py-4 rounded-full font-bold flex items-center justify-center transition shadow-lg hover:shadow-green-200 play-btn-pulse w-full sm:w-auto">
                                <i class="fa-brands fa-spotify text-2xl mr-3"></i> Dengarkan di Spotify
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail & Show Notes -->
            <div class="grid md:grid-cols-12 gap-12">
                <div class="md:col-span-8">
                    <h2 class="text-2xl font-serif font-bold text-slate-900 mb-6 flex items-center">
                        <span class="w-2 h-8 bg-sky-500 rounded-full mr-3"></span> Deskripsi Episode
                    </h2>
                    
                    <div class="prose prose-slate max-w-none text-slate-600 leading-8">
                        <?php echo nl2br(htmlspecialchars($podcast['description'])); ?>
                    </div>

                    <!-- Share Section -->
                    <div class="mt-10 pt-8 border-t border-slate-200 flex items-center justify-between">
                        <span class="font-bold text-slate-900">Bagikan Episode:</span>
                        <div class="flex space-x-3">
                            <a href="https://wa.me/?text=<?php echo urlencode("Dengarkan podcast ini: " . $podcast['title'] . " " . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" target="_blank" class="w-10 h-10 rounded-full bg-slate-100 text-slate-600 hover:bg-green-500 hover:text-white transition flex items-center justify-center">
                                <i class="fa-brands fa-whatsapp text-lg"></i>
                            </a>
                             <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($podcast['title']); ?>&url=<?php echo urlencode((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" target="_blank" class="w-10 h-10 rounded-full bg-slate-100 text-slate-600 hover:bg-sky-500 hover:text-white transition flex items-center justify-center">
                                <i class="fa-brands fa-twitter text-lg"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Sidebar: Episode Lainnya -->
                <div class="md:col-span-4 space-y-6">
                    <h3 class="font-serif font-bold text-xl text-slate-900 mb-4">Dengarkan Juga</h3>
                    
                    <?php foreach ($related_podcasts as $related): ?>
                    <a href="detail-podcast.php?id=<?php echo $related['id']; ?>" class="group block bg-white border border-slate-100 rounded-xl p-3 hover:shadow-md transition">
                        <div class="flex items-center space-x-3">
                            <div class="w-16 h-16 rounded-lg overflow-hidden shrink-0 relative">
                                <img src="<?php echo htmlspecialchars($related['cover_image'] ?: 'https://via.placeholder.com/200x200'); ?>" class="w-full h-full object-cover group-hover:opacity-75 transition">
                                <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100">
                                    <i class="fa-solid fa-play text-white text-xs"></i>
                                </div>
                            </div>
                            <div class="overflow-hidden">
                                <h4 class="text-sm font-bold text-slate-800 truncate group-hover:text-sky-600 transition"><?php echo htmlspecialchars($related['title']); ?></h4>
                                <p class="text-xs text-slate-500 mb-1">Eps <?php echo $related['episode_number']; ?> • <?php echo htmlspecialchars($related['duration']); ?></p>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                    
                    <a href="podcast.php" class="block text-center text-sm font-bold text-sky-600 hover:text-sky-700 mt-4 py-2 border border-sky-100 rounded-lg hover:bg-sky-50 transition">
                        Lihat Semua Episode
                    </a>
                </div>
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
                        <span class="text-xl font-bold text-white tracking-wider">ROHIS AL FARABI</span>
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
                    &copy; 2025 Rohis Al Farabi. Menebar Cahaya Islam.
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
