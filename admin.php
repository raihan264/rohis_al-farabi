<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch stats
$postCount = $db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$podcastCount = $db->query("SELECT COUNT(*) FROM podcasts")->fetchColumn();
// Visitor count is mock data for now, or we can implement a simple counter. 
// Given the requirements, I'll just stick to the static "1,240" or maybe increment it on index page load if I want to be fancy.
// For now, let's keep it static or use a settings value.
$visitorCount = 1240; 

// Fetch settings
$settings_stmt = $db->query("SELECT * FROM settings");
$settings = [];
while ($row = $settings_stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_settings') {
    $updates = [
        'site_name' => $_POST['site_name'],
        'social_instagram' => $_POST['social_instagram'],
        'social_tiktok' => $_POST['social_tiktok'],
        'social_twitter' => $_POST['social_twitter'],
        'social_spotify' => $_POST['social_spotify'] ?? '' // Added spotify field
    ];

    foreach ($updates as $key => $value) {
        $stmt = $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
        $stmt->execute([$key, $value]);
    }

    // Handle Password
    if (!empty($_POST['new_password'])) {
        if ($_POST['new_password'] === $_POST['confirm_password']) {
            $hashed = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['user_id']]);
        }
    }

    // Handle Logo Upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_ext = strtolower(pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_types)) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $filename = 'logo_' . time() . '.' . $file_ext;
            $target_file = $target_dir . $filename;
            if (move_uploaded_file($_FILES["logo"]["tmp_name"], $target_file)) {
                $stmt = $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
                $stmt->execute(['site_logo', $target_file]);
            }
        }
    }
    
    // Redirect to avoid resubmission
    header("Location: admin.php?section=setting&msg=saved");
    exit;
}

// Fetch Posts
$posts_stmt = $db->query("SELECT * FROM posts ORDER BY created_at DESC");
$posts = $posts_stmt->fetchAll();

// Fetch Podcasts
$podcasts_stmt = $db->query("SELECT * FROM podcasts ORDER BY created_at DESC");
$podcasts = $podcasts_stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo htmlspecialchars($settings['site_name'] ?? 'Rohis Al Farabi'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .fade-in { animation: fadeIn 0.3s ease-in-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .active-nav {
            background-color: #0ea5e9; /* sky-500 */
            color: white;
        }
        .active-nav i { color: white; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800">

    <div class="flex h-screen overflow-hidden relative">

        <!-- MOBILE SIDEBAR OVERLAY -->
        <div id="mobile-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden transition-opacity duration-300 md:hidden backdrop-blur-sm cursor-pointer"></div>
        
        <!-- MOBILE SIDEBAR -->
        <aside id="mobile-sidebar" class="fixed inset-y-0 left-0 w-64 bg-white shadow-2xl z-50 transform -translate-x-full transition-transform duration-300 ease-in-out md:hidden flex flex-col h-full">
            <div class="flex items-center justify-between h-20 px-6 border-b border-slate-100">
                <span class="text-lg font-bold text-slate-800">Menu Admin</span>
                <button type="button" onclick="toggleSidebar()" class="text-slate-500 hover:text-red-500 p-2 rounded-lg hover:bg-slate-100 transition cursor-pointer z-50">
                    <i class="fa-solid fa-xmark text-2xl"></i>
                </button>
            </div>
            
            <div class="flex-grow py-6 px-4 space-y-2 overflow-y-auto">
                <button onclick="showSection('dashboard'); toggleSidebar()" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition">
                    <i class="fa-solid fa-chart-pie w-5"></i> <span>Dashboard</span>
                </button>
                <button onclick="showSection('postingan'); toggleSidebar()" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition">
                    <i class="fa-solid fa-newspaper w-5"></i> <span>Post</span>
                </button>
                <button onclick="showSection('podcast'); toggleSidebar()" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition">
                    <i class="fa-solid fa-microphone-lines w-5"></i> <span>Podcast</span>
                </button>
                <button onclick="showSection('setting'); toggleSidebar()" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition">
                    <i class="fa-solid fa-gear w-5"></i> <span>Setting</span>
                </button>
            </div>
        </aside>

        <!-- DESKTOP SIDEBAR -->
        <aside class="hidden md:flex flex-col w-64 bg-white border-r border-slate-200 h-full fixed z-30">
            <div class="flex items-center justify-center h-20 border-b border-slate-100">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-sky-500 rounded flex items-center justify-center text-white font-bold">AF</div>
                    <span class="text-lg font-bold text-slate-800">Admin <span class="text-sky-600">Panel</span></span>
                </div>
            </div>
            
            <div class="flex-grow py-6 px-4 space-y-2 overflow-y-auto">
                <p class="text-xs font-bold text-slate-400 uppercase px-4 mb-2">Menu Utama</p>
                <button onclick="showSection('dashboard')" id="nav-dashboard" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium active-nav transition">
                    <i class="fa-solid fa-chart-pie w-5"></i>
                    <span>Dashboard</span>
                </button>
                <button onclick="showSection('postingan')" id="nav-postingan" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition">
                    <i class="fa-solid fa-newspaper w-5"></i>
                    <span>Post</span>
                </button>
                <button onclick="showSection('podcast')" id="nav-podcast" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition">
                    <i class="fa-solid fa-microphone-lines w-5"></i>
                    <span>Podcast</span>
                </button>
                
                <div class="border-t border-slate-100 my-4 pt-4"></div>
                
                <button onclick="showSection('setting')" id="nav-setting" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 hover:bg-sky-50 hover:text-sky-600 transition">
                    <i class="fa-solid fa-gear w-5"></i>
                    <span>Setting</span>
                </button>
            </div>

            <div class="p-4 border-t border-slate-100">
                <a href="logout.php" class="w-full flex items-center justify-center space-x-2 px-4 py-2 border border-slate-200 rounded-lg text-sm font-medium text-slate-600 hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Keluar</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col md:ml-64 h-full overflow-hidden">
            
            <!-- Top Header -->
            <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-6 z-20 sticky top-0">
                <div class="flex items-center">
                    <!-- Tombol Hamburger (Buka Sidebar) -->
                    <button type="button" onclick="toggleSidebar()" class="md:hidden text-slate-500 hover:text-sky-600 mr-4 text-2xl transition p-2 rounded-lg hover:bg-slate-50 cursor-pointer">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h2 class="text-xl font-bold text-slate-800" id="page-title">Dashboard Overview</h2>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="flex items-center space-x-3">
                        <div class="text-right hidden sm:block">
                            <p class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                            <p class="text-xs text-slate-500">Admin</p>
                        </div>
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['username']); ?>&background=0ea5e9&color=fff" class="w-10 h-10 rounded-full border-2 border-slate-100">
                    </div>
                </div>
            </header>

            <!-- Scrollable Content Area -->
            <main class="flex-1 overflow-y-auto p-6" id="main-content">
                
                <!-- SECTION: DASHBOARD -->
                <div id="section-dashboard" class="fade-in">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-sky-100 rounded-xl flex items-center justify-center text-sky-600">
                                    <i class="fa-solid fa-newspaper text-xl"></i>
                                </div>
                                <!-- Stats logic can be improved -->
                            </div>
                            <h3 class="text-slate-500 text-sm font-medium">Total Post</h3>
                            <p class="text-3xl font-bold text-slate-800"><?php echo $postCount; ?></p>
                        </div>
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center text-purple-600">
                                    <i class="fa-solid fa-microphone text-xl"></i>
                                </div>
                            </div>
                            <h3 class="text-slate-500 text-sm font-medium">Total Podcast</h3>
                            <p class="text-3xl font-bold text-slate-800"><?php echo $podcastCount; ?></p>
                        </div>
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center text-orange-600">
                                    <i class="fa-solid fa-users text-xl"></i>
                                </div>
                            </div>
                            <h3 class="text-slate-500 text-sm font-medium">Pengunjung</h3>
                            <p class="text-3xl font-bold text-slate-800"><?php echo number_format($visitorCount); ?></p>
                        </div>
                    </div>

                    <!-- Recent Activities Mockup -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                        <h3 class="font-bold text-lg mb-4">Postingan Terakhir</h3>
                        <div class="space-y-4">
                            <?php foreach (array_slice($posts, 0, 3) as $post): ?>
                            <div class="flex items-center p-3 hover:bg-slate-50 rounded-lg transition">
                                <div class="w-10 h-10 rounded-full bg-sky-100 flex items-center justify-center text-sky-600 mr-4">
                                    <i class="fa-solid fa-newspaper"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($post['title']); ?></p>
                                    <p class="text-xs text-slate-500"><?php echo date('d M Y H:i', strtotime($post['created_at'])); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- SECTION: POSTINGAN -->
                <div id="section-postingan" class="hidden fade-in">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="font-bold text-xl text-slate-800">Daftar Postingan</h3>
                        <a href="admin_post.php" class="bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-lg font-bold text-sm flex items-center transition shadow-sm">
                            <i class="fa-solid fa-plus mr-2"></i> Tambah
                        </a>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Judul Post</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider hidden sm:table-cell">Kategori</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider hidden sm:table-cell">Status</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-slate-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($post['title']); ?></div>
                                        <div class="text-xs text-slate-500"><?php echo date('d M Y', strtotime($post['created_at'])); ?></div>
                                    </td>
                                    <td class="px-6 py-4 hidden sm:table-cell">
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-800"><?php echo htmlspecialchars($post['category']); ?></span>
                                    </td>
                                     <td class="px-6 py-4 hidden sm:table-cell">
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full <?php echo $post['status'] == 'published' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                            <?php echo htmlspecialchars(ucfirst($post['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm font-medium">
                                        <a href="admin_post.php?id=<?php echo $post['id']; ?>" class="text-sky-600 hover:text-sky-900 mr-3"><i class="fa-solid fa-pen"></i></a>
                                        <a href="admin_post_delete.php?id=<?php echo $post['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus?');" class="text-red-600 hover:text-red-900"><i class="fa-solid fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- SECTION: PODCAST -->
                <div id="section-podcast" class="hidden fade-in">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="font-bold text-xl text-slate-800">Daftar Podcast</h3>
                        <a href="admin_podcast.php" class="bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-lg font-bold text-sm flex items-center transition shadow-sm">
                            <i class="fa-solid fa-plus mr-2"></i> Tambah
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($podcasts as $podcast): ?>
                        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-slate-200 rounded-lg flex items-center justify-center text-slate-400 overflow-hidden">
                                        <?php if ($podcast['cover_image']): ?>
                                            <img src="<?php echo htmlspecialchars($podcast['cover_image']); ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i class="fa-solid fa-image"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-sm line-clamp-1"><?php echo htmlspecialchars($podcast['title']); ?></h4>
                                        <p class="text-xs text-slate-500">Eps <?php echo $podcast['episode_number']; ?> • <?php echo htmlspecialchars($podcast['duration']); ?></p>
                                    </div>
                                </div>
                                <?php if ($podcast['spotify_link']): ?>
                                    <a href="<?php echo htmlspecialchars($podcast['spotify_link']); ?>" target="_blank" class="text-green-500"><i class="fa-brands fa-spotify"></i></a>
                                <?php endif; ?>
                            </div>
                            <div class="mt-auto flex justify-end space-x-2 pt-3 border-t border-slate-100">
                                <a href="admin_podcast.php?id=<?php echo $podcast['id']; ?>" class="text-xs font-bold text-slate-500 hover:text-sky-600 px-2 py-1">Edit</a>
                                <a href="admin_podcast_delete.php?id=<?php echo $podcast['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus?');" class="text-xs font-bold text-slate-500 hover:text-red-600 px-2 py-1">Hapus</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- SECTION: SETTING -->
                <div id="section-setting" class="hidden fade-in">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-8 max-w-2xl mx-auto">
                        <h3 class="font-bold text-xl mb-6 text-slate-800 border-b border-slate-100 pb-4">Pengaturan Website</h3>
                        
                        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'saved'): ?>
                            <div class="bg-green-100 text-green-700 px-4 py-3 rounded mb-4">Pengaturan tersimpan!</div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data" action="admin.php">
                            <input type="hidden" name="action" value="update_settings">
                            <div class="space-y-8">
                                
                                <!-- Logo Upload -->
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-3">Logo Website</label>
                                    <div class="flex items-center space-x-6">
                                        <div class="shrink-0">
                                            <?php if (!empty($settings['site_logo']) && file_exists($settings['site_logo'])): ?>
                                                <img src="<?php echo htmlspecialchars($settings['site_logo']); ?>" class="w-20 h-20 rounded-xl object-contain shadow-lg shadow-sky-100">
                                            <?php else: ?>
                                                <div class="w-20 h-20 bg-sky-500 rounded-xl flex items-center justify-center text-white font-bold text-3xl shadow-lg shadow-sky-100">AF</div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <label class="block">
                                                <span class="sr-only">Pilih logo</span>
                                                <input type="file" name="logo" class="block w-full text-sm text-slate-500
                                                  file:mr-4 file:py-2 file:px-4
                                                  file:rounded-full file:border-0
                                                  file:text-sm file:font-semibold
                                                  file:bg-sky-50 file:text-sky-700
                                                  hover:file:bg-sky-100
                                                "/>
                                            </label>
                                            <p class="text-xs text-slate-400 mt-2">PNG, JPG, GIF up to 2MB</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Informasi Umum -->
                                <div class="space-y-4">
                                    <h4 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">Informasi Umum</h4>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 mb-1">Nama Organisasi</label>
                                        <div class="flex items-center border border-slate-300 rounded-lg px-3 bg-white">
                                            <i class="fa-solid fa-globe text-slate-400 mr-3"></i>
                                            <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>" class="w-full py-2.5 bg-transparent focus:outline-none text-sm font-medium">
                                        </div>
                                    </div>
                                </div>

                                <!-- Media Sosial -->
                                <div class="space-y-4">
                                    <h4 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">Media Sosial</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-1"><i class="fa-brands fa-instagram mr-1"></i> Instagram</label>
                                            <input type="text" name="social_instagram" value="<?php echo htmlspecialchars($settings['social_instagram'] ?? ''); ?>" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-1"><i class="fa-brands fa-tiktok mr-1"></i> TikTok</label>
                                            <input type="text" name="social_tiktok" value="<?php echo htmlspecialchars($settings['social_tiktok'] ?? ''); ?>" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-1"><i class="fa-brands fa-x-twitter mr-1"></i> X (Twitter)</label>
                                            <input type="text" name="social_twitter" value="<?php echo htmlspecialchars($settings['social_twitter'] ?? ''); ?>" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-1"><i class="fa-brands fa-spotify mr-1"></i> Spotify</label>
                                            <input type="text" name="social_spotify" value="<?php echo htmlspecialchars($settings['social_spotify'] ?? ''); ?>" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                        </div>
                                    </div>
                                </div>

                                <!-- Keamanan -->
                                <div class="space-y-4">
                                    <h4 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">Keamanan (Biarkan kosong jika tidak diubah)</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-1">Password Baru</label>
                                            <input type="password" name="new_password" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-1">Konfirmasi Password</label>
                                            <input type="password" name="confirm_password" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-8 flex justify-end space-x-4">
                                <button type="button" class="px-6 py-2 rounded-lg border border-slate-200 text-slate-600 font-bold text-sm hover:bg-slate-50 transition">Batal</button>
                                <button type="submit" class="bg-sky-500 hover:bg-sky-600 text-white px-6 py-2 rounded-lg font-bold text-sm transition shadow-lg shadow-sky-200">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('mobile-sidebar');
            const overlay = document.getElementById('mobile-overlay');
            
            if (sidebar.classList.contains('-translate-x-full')) {
                // BUKA Sidebar
                sidebar.classList.remove('-translate-x-full');
                sidebar.classList.add('translate-x-0');
                overlay.classList.remove('hidden');
            } else {
                // TUTUP Sidebar
                sidebar.classList.remove('translate-x-0');
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        function showSection(sectionId) {
            // Sembunyikan semua section
            const sections = ['dashboard', 'postingan', 'podcast', 'setting'];
            sections.forEach(id => {
                const el = document.getElementById('section-' + id);
                if(el) el.classList.add('hidden');
            });

            // Tampilkan section yang dipilih
            const target = document.getElementById('section-' + sectionId);
            if(target) target.classList.remove('hidden');

            // Reset tombol navigasi (Desktop)
            document.querySelectorAll('aside button[id^="nav-"]').forEach(btn => {
                btn.classList.remove('active-nav', 'bg-sky-50', 'text-sky-600'); 
                btn.classList.add('text-slate-600');
                const icon = btn.querySelector('i');
                if(icon) icon.style.color = "";
            });

            // Set aktif tombol navigasi (Desktop)
            const activeBtn = document.getElementById('nav-' + sectionId);
            if(activeBtn) {
                activeBtn.classList.add('active-nav');
                activeBtn.classList.remove('text-slate-600', 'hover:bg-sky-50', 'hover:text-sky-600');
            }

            // Update Judul Halaman
            const titles = {
                'dashboard': 'Dashboard Overview',
                'postingan': 'Kelola Postingan',
                'podcast': 'Kelola Podcast',
                'setting': 'Pengaturan Website'
            };
            const titleEl = document.getElementById('page-title');
            if(titleEl) titleEl.innerText = titles[sectionId] || 'Admin Panel';
            
            // Update URL query param to allow refreshing on the same tab
            const url = new URL(window.location);
            url.searchParams.set('section', sectionId);
            window.history.pushState({}, '', url);
        }

        // On Load, check section param
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const section = urlParams.get('section') || 'dashboard';
            showSection(section);
        });
    </script>
</body>
</html>
