<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;
$podcast = [
    'title' => '',
    'episode_number' => '',
    'duration' => '',
    'description' => '',
    'spotify_link' => '',
    'cover_image' => ''
];

if ($id) {
    $stmt = $db->prepare("SELECT * FROM podcasts WHERE id = ?");
    $stmt->execute([$id]);
    $fetched = $stmt->fetch();
    if ($fetched) {
        $podcast = $fetched;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $episode_number = $_POST['episode_number'];
    $duration = $_POST['duration'];
    $description = $_POST['description'];
    $spotify_link = $_POST['spotify_link'];
    $cover_image = $podcast['cover_image'];

    // Handle Image Upload
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_ext = strtolower(pathinfo($_FILES["cover_image"]["name"], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_types)) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $filename = time() . '_p_' . uniqid() . '.' . $file_ext;
            $target_file = $target_dir . $filename;
            if (move_uploaded_file($_FILES["cover_image"]["tmp_name"], $target_file)) {
                $cover_image = $target_file;
            }
        }
    }

    if ($id) {
        $stmt = $db->prepare("UPDATE podcasts SET title = ?, episode_number = ?, duration = ?, description = ?, spotify_link = ?, cover_image = ? WHERE id = ?");
        $stmt->execute([$title, $episode_number, $duration, $description, $spotify_link, $cover_image, $id]);
    } else {
        $stmt = $db->prepare("INSERT INTO podcasts (title, episode_number, duration, description, spotify_link, cover_image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $episode_number, $duration, $description, $spotify_link, $cover_image]);
        $id = $db->lastInsertId();
    }

    header("Location: admin.php?section=podcast");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $id ? 'Edit' : 'Tambah'; ?> Podcast - Admin Rohis Al Farabi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800">

    <div class="flex h-screen overflow-hidden relative">
        <!-- Main Content -->
        <div class="flex-1 flex flex-col h-full overflow-hidden">
            
            <form method="POST" enctype="multipart/form-data" class="flex flex-col h-full">
            
            <!-- Top Header -->
            <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-6 z-20 sticky top-0">
                <div class="flex items-center">
                    <a href="admin.php?section=podcast" class="mr-4 text-slate-400 hover:text-slate-600 transition inline-block">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <h2 class="text-lg md:text-xl font-bold text-slate-800 truncate"><?php echo $id ? 'Edit' : 'Tambah'; ?> Episode</h2>
                </div>
                <div class="flex items-center space-x-3">
                    <a href="admin.php?section=podcast" class="hidden sm:block px-4 py-2 text-sm font-bold text-slate-500 hover:text-slate-700 bg-white border border-slate-300 rounded-lg transition">Batal</a>
                    <button type="submit" class="px-4 py-2 text-sm font-bold text-white bg-sky-500 hover:bg-sky-600 rounded-lg transition shadow-md shadow-sky-200">Simpan</button>
                </div>
            </header>

            <!-- Scrollable Form Area -->
            <main class="flex-1 overflow-y-auto p-4 md:p-6 bg-slate-50">
                <div class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-8 pb-10">
                    
                    <!-- Kolom Kiri: Detail Utama (Lebar 2/3) -->
                    <div class="lg:col-span-2 space-y-6">
                        
                        <!-- Informasi Dasar -->
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                            <h3 class="font-bold text-slate-800 mb-6 text-sm uppercase tracking-wider border-b border-slate-100 pb-3">Informasi Dasar</h3>
                            
                            <div class="grid gap-6">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Judul Episode</label>
                                    <input type="text" name="title" value="<?php echo htmlspecialchars($podcast['title']); ?>" required placeholder="Contoh: Hijrah Itu Mudah" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-bold text-slate-700 mb-2">Episode #</label>
                                        <input type="number" name="episode_number" value="<?php echo htmlspecialchars($podcast['episode_number']); ?>" required placeholder="01" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-bold text-slate-700 mb-2">Durasi (Menit/Format)</label>
                                        <input type="text" name="duration" value="<?php echo htmlspecialchars($podcast['duration']); ?>" placeholder="15:30" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Deskripsi Singkat</label>
                                    <textarea name="description" rows="4" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm" placeholder="Jelaskan isi episode ini..."><?php echo htmlspecialchars($podcast['description']); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Sumber Audio -->
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                            <h3 class="font-bold text-slate-800 mb-6 text-sm uppercase tracking-wider border-b border-slate-100 pb-3">Sumber Audio</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2"><i class="fa-brands fa-spotify text-green-500 mr-2"></i> Link Spotify</label>
                                    <input type="url" name="spotify_link" value="<?php echo htmlspecialchars($podcast['spotify_link']); ?>" placeholder="https://open.spotify.com/episode/..." class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none transition text-sm">
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Kolom Kanan: Sidebar Media (Lebar 1/3) -->
                    <div class="space-y-6">
                        
                        <!-- Panel Cover Art -->
                        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
                            <h3 class="font-bold text-slate-800 mb-4 text-sm uppercase tracking-wider">Sampul Podcast</h3>
                            
                            <!-- Preview Area -->
                            <div class="relative w-full aspect-square bg-slate-100 rounded-xl overflow-hidden mb-4 border border-slate-200 group">
                                <img id="cover-preview" src="<?php echo $podcast['cover_image'] ? htmlspecialchars($podcast['cover_image']) : 'https://via.placeholder.com/400x400?text=No+Cover'; ?>" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-300">
                                    <p class="text-white text-xs font-bold pointer-events-none">Ganti Gambar</p>
                                </div>
                                <input type="file" name="cover_image" onchange="previewImage(this)" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            </div>

                            <p class="text-xs text-center text-slate-400">
                                Format: JPG/PNG. Ukuran 1:1.
                            </p>
                        </div>
                    </div>
                </div>
            </main>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('cover-preview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
