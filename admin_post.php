<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;
$post = [
    'title' => '',
    'content' => '',
    'category' => '',
    'status' => 'draft',
    'image' => ''
];

if ($id) {
    $stmt = $db->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $fetched_post = $stmt->fetch();
    if ($fetched_post) {
        $post = $fetched_post;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $category = $_POST['category'] ?? 'Dakwah';
    $status = $_POST['status'] ?? 'draft';
    $image = $post['image']; // Keep existing image by default

    // Handle Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_ext = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_types)) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $filename = time() . '_' . uniqid() . '.' . $file_ext;
            $target_file = $target_dir . $filename;
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image = $target_file;
            }
        }
    }

    if ($id) {
        $stmt = $db->prepare("UPDATE posts SET title = ?, content = ?, category = ?, image = ?, status = ? WHERE id = ?");
        $stmt->execute([$title, $content, $category, $image, $status, $id]);
    } else {
        $stmt = $db->prepare("INSERT INTO posts (title, content, category, image, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $content, $category, $image, $status]);
        $id = $db->lastInsertId();
    }
    
    // Redirect or show success
    header("Location: admin.php?section=postingan");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $id ? 'Edit' : 'Tambah'; ?> Postingan - Admin Rohis Al Farabi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        /* Mobile Sidebar Transitions */
        #mobile-sidebar { transition: transform 0.3s ease-in-out; }
        .sidebar-open { transform: translateX(0); }
        .sidebar-closed { transform: translateX(-100%); }

        /* Editor Toolbar Button Styles */
        .editor-btn {
            @apply p-2 text-slate-500 hover:text-sky-600 hover:bg-sky-50 rounded transition cursor-pointer flex items-center justify-center min-w-[32px];
        }
        
        /* Content Editable Styles */
        #editor {
            min-height: 400px;
            outline: none;
        }
        #editor p { margin-bottom: 1em; line-height: 1.6; }
        #editor ul { list-style-type: disc; margin-left: 1.5em; margin-bottom: 1em; }
        #editor ol { list-style-type: decimal; margin-left: 1.5em; margin-bottom: 1em; }
        #editor blockquote { 
            border-left: 4px solid #0ea5e9; 
            padding-left: 1em; 
            margin-left: 0; 
            margin-bottom: 1em;
            font-style: italic; 
            color: #64748b;
            background: #f8fafc;
            padding: 1rem;
            border-radius: 0 0.5rem 0.5rem 0;
        }
        #editor h1 { font-size: 2em; font-weight: bold; margin-top: 1em; margin-bottom: 0.5em; color: #0f172a; line-height: 1.2; }
        #editor h2 { font-size: 1.5em; font-weight: bold; margin-top: 1em; margin-bottom: 0.5em; color: #334155; line-height: 1.3; }
        #editor a { color: #0284c7; text-decoration: underline; cursor: pointer; }
        #editor b, #editor strong { font-weight: 700; color: #1e293b; }
        #editor i, #editor em { font-style: italic; }
        #editor u { text-decoration: underline; }
        #editor img { max-width: 100%; height: auto; border-radius: 0.5rem; margin: 1em 0; display: block; }
        
        /* Placeholder */
        #editor:empty:before {
            content: attr(placeholder);
            color: #94a3b8;
            display: block;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800">

    <div class="flex h-screen overflow-hidden relative">
        
        <!-- Main Content (Full Width) -->
        <div class="flex-1 flex flex-col h-full overflow-hidden">
            
            <form id="postForm" method="POST" enctype="multipart/form-data" class="flex flex-col h-full">
            <input type="hidden" name="content" id="hiddenContent">
            
            <!-- Top Header -->
            <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-6 z-20 sticky top-0">
                <div class="flex items-center">
                    <a href="admin.php?section=postingan" class="mr-4 text-slate-400 hover:text-slate-600 transition inline-block">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <h2 class="text-lg md:text-xl font-bold text-slate-800 truncate"><?php echo $id ? 'Edit' : 'Tambah'; ?> Postingan</h2>
                </div>
                <div class="flex items-center space-x-3">
                    <button type="submit" name="status" value="draft" class="hidden sm:block px-4 py-2 text-sm font-bold text-slate-500 hover:text-slate-700 bg-white border border-slate-300 rounded-lg transition">Draft</button>
                    <button type="submit" name="status" value="published" class="px-4 py-2 text-sm font-bold text-white bg-sky-500 hover:bg-sky-600 rounded-lg transition shadow-md shadow-sky-200">Publikasi</button>
                </div>
            </header>

            <!-- Scrollable Editor Area -->
            <main class="flex-1 overflow-y-auto p-4 md:p-6 bg-slate-50">
                <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-8 pb-10">
                    
                    <!-- Kolom Kiri: Editor Utama -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Judul -->
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                            <input type="text" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required placeholder="Tulis Judul Artikel di Sini..." class="w-full text-2xl md:text-3xl font-bold text-slate-800 placeholder-slate-300 border-none outline-none focus:ring-0 bg-transparent">
                        </div>

                        <!-- WYSIWYG Editor -->
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 flex flex-col min-h-[500px]">
                            <!-- Toolbar -->
                            <div class="border-b border-slate-200 p-2 flex flex-wrap gap-1 bg-slate-50 rounded-t-2xl sticky top-0 z-10">
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('bold')" class="editor-btn" title="Bold (Tebal)"><i class="fa-solid fa-bold"></i></button>
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('italic')" class="editor-btn" title="Italic (Miring)"><i class="fa-solid fa-italic"></i></button>
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('underline')" class="editor-btn" title="Underline (Garis Bawah)"><i class="fa-solid fa-underline"></i></button>
                                <span class="w-px h-6 bg-slate-300 mx-2 self-center"></span>
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('formatBlock', 'h2')" class="editor-btn font-bold text-xs" title="Judul Besar">H1</button>
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('formatBlock', 'h3')" class="editor-btn font-bold text-xs" title="Judul Kecil">H2</button>
                                <span class="w-px h-6 bg-slate-300 mx-2 self-center"></span>
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('insertUnorderedList')" class="editor-btn" title="List"><i class="fa-solid fa-list-ul"></i></button>
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('insertOrderedList')" class="editor-btn" title="Angka"><i class="fa-solid fa-list-ol"></i></button>
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('formatBlock', 'blockquote')" class="editor-btn" title="Kutipan"><i class="fa-solid fa-quote-right"></i></button>
                                <span class="w-px h-6 bg-slate-300 mx-2 self-center"></span>
                                <button type="button" onmousedown="event.preventDefault(); addLink()" class="editor-btn" title="Link"><i class="fa-solid fa-link"></i></button>
                                <button type="button" onmousedown="event.preventDefault(); addImage()" class="editor-btn" title="Gambar"><i class="fa-regular fa-image"></i></button>
                                <button type="button" onmousedown="event.preventDefault(); formatDoc('removeFormat')" class="editor-btn text-red-400 hover:text-red-600 hover:bg-red-50" title="Hapus Format"><i class="fa-solid fa-eraser"></i></button>
                            </div>
                            
                            <!-- Area Tulis (ContentEditable) -->
                            <div id="editor" contenteditable="true" class="flex-1 p-6 w-full text-slate-600 leading-relaxed text-lg focus:outline-none" placeholder="Mulai menulis...">
                                <?php echo $post['content']; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Sidebar Pengaturan -->
                    <div class="space-y-6">
                        <!-- Kategori -->
                        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
                            <h3 class="font-bold text-slate-800 mb-4 text-sm uppercase tracking-wider">Kategori</h3>
                            <div class="space-y-2 max-h-40 overflow-y-auto">
                                <label class="flex items-center space-x-2 cursor-pointer hover:bg-slate-50 p-1 rounded">
                                    <input type="radio" name="category" value="Dakwah" class="rounded text-sky-500 focus:ring-sky-500 border-slate-300" <?php echo $post['category'] == 'Dakwah' ? 'checked' : ''; ?>>
                                    <span class="text-sm text-slate-600">Dakwah</span>
                                </label>
                                <label class="flex items-center space-x-2 cursor-pointer hover:bg-slate-50 p-1 rounded">
                                    <input type="radio" name="category" value="Kegiatan" class="rounded text-sky-500 focus:ring-sky-500 border-slate-300" <?php echo $post['category'] == 'Kegiatan' ? 'checked' : ''; ?>>
                                    <span class="text-sm text-slate-600">Kegiatan</span>
                                </label>
                                <label class="flex items-center space-x-2 cursor-pointer hover:bg-slate-50 p-1 rounded">
                                    <input type="radio" name="category" value="Opini" class="rounded text-sky-500 focus:ring-sky-500 border-slate-300" <?php echo $post['category'] == 'Opini' ? 'checked' : ''; ?>>
                                    <span class="text-sm text-slate-600">Opini</span>
                                </label>
                            </div>
                        </div>

                        <!-- Gambar -->
                        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
                            <h3 class="font-bold text-slate-800 mb-4 text-sm uppercase tracking-wider">Gambar Unggulan</h3>
                            
                             <?php if (!empty($post['image'])): ?>
                                <img src="<?php echo htmlspecialchars($post['image']); ?>" class="w-full rounded mb-3">
                            <?php endif; ?>

                            <div onclick="document.getElementById('imageInput').click()" class="border-2 border-dashed border-slate-300 rounded-xl p-6 text-center hover:bg-slate-50 transition cursor-pointer group">
                                <div class="w-12 h-12 bg-sky-100 text-sky-500 rounded-full flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition">
                                    <i class="fa-regular fa-image text-xl"></i>
                                </div>
                                <p class="text-sm font-medium text-sky-600">Upload Gambar</p>
                                <input type="file" name="image" id="imageInput" class="hidden" accept="image/*">
                            </div>
                        </div>
                    </div>
                </div>
            </main>
            </form>
        </div>
    </div>

    <script>
        // --- LOGIKA EDITOR ---
        function formatDoc(cmd, value = null) {
            document.execCommand(cmd, false, value);
            document.getElementById('editor').focus();
        }

        function addLink() {
            const url = prompt('Masukkan URL Link:', 'https://');
            if (url) formatDoc('createLink', url);
        }

        function addImage() {
            const url = prompt('Masukkan URL Gambar:', 'https://');
            if (url) formatDoc('insertImage', url);
        }

        // On Submit, copy content from div to hidden input
        document.getElementById('postForm').addEventListener('submit', function() {
            document.getElementById('hiddenContent').value = document.getElementById('editor').innerHTML;
        });

        // --- FITUR ENTER 2X UNTUK NETRALISIR EFEK ---
        document.getElementById('editor').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const selection = window.getSelection();
                if (!selection.rangeCount) return;

                const range = selection.getRangeAt(0);
                const currentNode = range.startContainer;
                const currentBlock = (currentNode.nodeType === 3) ? currentNode.parentNode : currentNode;
                const isEmpty = currentBlock.textContent.trim().length === 0 && !currentBlock.querySelector('img');
                const hasInlineStyle = document.queryCommandState('bold') || document.queryCommandState('italic') || document.queryCommandState('underline');
                const isSpecialBlock = ['H1', 'H2', 'H3', 'BLOCKQUOTE', 'LI', 'UL', 'OL'].includes(currentBlock.tagName);

                if (isEmpty && (hasInlineStyle || isSpecialBlock)) {
                    e.preventDefault();
                    document.execCommand('removeFormat', false, null);
                    document.execCommand('unlink', false, null);
                    if (isSpecialBlock) {
                        document.execCommand('formatBlock', false, 'p');
                        document.execCommand('outdent', false, null);
                    }
                    if (currentBlock.tagName !== 'P') {
                         document.execCommand('formatBlock', false, 'p');
                    }
                }
            }
        });
    </script>
</body>
</html>
