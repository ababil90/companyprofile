<?php
require_once 'config.php';
requireLogin();

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $moments = loadData('moments.json');
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $imageUrl = $_POST['image'] ?? '';
                
                // Jika ada file upload
                if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
                    $upload = uploadImage($_FILES['image_file']);
                    if ($upload['success']) {
                        $imageUrl = $upload['path'];
                    } else {
                        $message = $upload['message'];
                        $messageType = 'error';
                        break;
                    }
                }
                
                $newMoment = [
                    'id' => uniqid(),
                    'title' => $_POST['title'] ?? '',
                    'date' => $_POST['date'] ?? date('Y-m-d'),
                    'description' => $_POST['description'] ?? '',
                    'image' => $imageUrl
                ];
                
                $moments[] = $newMoment;
                saveData('moments.json', $moments);
                $message = 'Momen berhasil ditambahkan!';
                $messageType = 'success';
                break;
                
            case 'edit':
                $id = $_POST['id'] ?? '';
                foreach ($moments as &$moment) {
                    if ($moment['id'] === $id) {
                        $moment['title'] = $_POST['title'] ?? $moment['title'];
                        $moment['date'] = $_POST['date'] ?? $moment['date'];
                        $moment['description'] = $_POST['description'] ?? $moment['description'];
                        
                        // Update gambar jika ada file upload
                        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
                            $upload = uploadImage($_FILES['image_file']);
                            if ($upload['success']) {
                                $moment['image'] = $upload['path'];
                            }
                        } elseif (isset($_POST['image']) && !empty($_POST['image'])) {
                            $moment['image'] = $_POST['image'];
                        }
                        break;
                    }
                }
                saveData('moments.json', $moments);
                $message = 'Momen berhasil diupdate!';
                $messageType = 'success';
                break;
                
            case 'delete':
                $id = $_POST['id'] ?? '';
                $moments = array_filter($moments, function($moment) use ($id) {
                    return $moment['id'] !== $id;
                });
                saveData('moments.json', array_values($moments));
                $message = 'Momen berhasil dihapus!';
                $messageType = 'success';
                break;
        }
    }
}

$moments = loadData('moments.json');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Momen - Warung Belokan</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: #2c3e50;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 1001;
        }

        .sidebar.hidden {
            transform: translateX(-260px);
        }

        .sidebar-header {
            padding: 1.5rem;
            background: #1a252f;
            border-bottom: 1px solid #34495e;
        }

        .sidebar-header h2 {
            font-size: 1.2rem;
            margin-bottom: 0.3rem;
        }

        .sidebar-header p {
            font-size: 0.85rem;
            color: #95a5a6;
        }

        .sidebar-menu {
            padding: 1rem 0;
        }

        .menu-item {
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #ecf0f1;
            text-decoration: none;
            transition: background 0.3s;
            cursor: pointer;
        }

        .menu-item:hover {
            background: #34495e;
        }

        .menu-item.active {
            background: #667eea;
            border-left: 4px solid white;
        }

        .menu-item .icon {
            font-size: 1.3rem;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            transition: margin-left 0.3s ease;
            width: 100%;
        }

        .main-content.expanded {
            margin-left: 0;
        }

        .header {
            background: #2c3e50;
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .toggle-btn {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s;
        }

        .toggle-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .header h1 {
            font-size: 1.5rem;
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-white {
            background: white;
            color: #667eea;
        }

        .btn-white:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,255,255,0.3);
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        .container {
            padding: 2rem;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-header h2 {
            color: #2c3e50;
        }

        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .table-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: #f8f9fa;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #e0e0e0;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
            color: #555;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .table-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .table-actions {
            display: flex;
            gap: 0.5rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #999;
        }

        .form-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .form-card h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-edit {
            background: #3498db;
            color: white;
            padding: 0.5rem 1rem;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
            padding: 0.5rem 1rem;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            overflow-y: auto;
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }

        .image-preview {
            width: 100%;
            max-height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 0.5rem;
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-260px);
            }

            .sidebar.show {
                transform: translateX(0);
                box-shadow: 2px 0 10px rgba(0,0,0,0.3);
            }

            .main-content {
                margin-left: 0 !important;
            }

            .header-content {
                flex-wrap: wrap;
            }

            .header h1 {
                font-size: 1.2rem;
            }

            .container {
                padding: 1rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .data-table {
                font-size: 0.85rem;
            }

            .data-table th,
            .data-table td {
                padding: 0.7rem 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>Warung Belokan</h2>
            <p>Admin Panel</p>
        </div>
        <div class="sidebar-menu">
            <a href="admin.php" class="menu-item">
                <span class="icon">📊</span>
                <span>Dashboard</span>
            </a>
            <a href="manage_moments.php" class="menu-item active">
                <span class="icon">📸</span>
                <span>Momen & Kegiatan</span>
            </a>
            <a href="manage_holidays.php" class="menu-item">
                <span class="icon">📅</span>
                <span>Jadwal Hari Libur</span>
            </a>
            <a href="manage_finance.php" class="menu-item">
                <span class="icon">💰</span>
                <span>Catatan Keuangan</span>
            </a>
            <a href="index.php" class="menu-item" target="_blank">
                <span class="icon">🌐</span>
                <span>Lihat Website</span>
            </a>
            <a href="logout.php" class="menu-item">
                <span class="icon">🚪</span>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="header">
            <div class="header-content">
                <div class="header-left">
                    <button class="toggle-btn" id="toggleBtn" onclick="toggleSidebar()">☰</button>
                    <h1>📸 Kelola Momen & Kegiatan</h1>
                </div>
            </div>
        </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="page-header">
            <h2>Daftar Momen & Kegiatan</h2>
            <button class="btn btn-success" onclick="openAddModal()">+ Tambah Momen</button>
        </div>

        <div class="table-card">
            <?php if (empty($moments)): ?>
                <div class="empty-state">
                    <p>Belum ada momen yang ditambahkan</p>
                    <button class="btn btn-primary" onclick="openAddModal()" style="margin-top: 1rem;">Tambah Momen Pertama</button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Gambar</th>
                                <th>Judul</th>
                                <th>Tanggal</th>
                                <th>Deskripsi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($moments as $moment): ?>
                            <tr>
                                <td>
                                    <img src="<?php echo htmlspecialchars($moment['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($moment['title']); ?>" 
                                         class="table-image">
                                </td>
                                <td><strong><?php echo htmlspecialchars($moment['title']); ?></strong></td>
                                <td><?php echo date('d/m/Y', strtotime($moment['date'])); ?></td>
                                <td><?php echo htmlspecialchars(substr($moment['description'], 0, 80)) . (strlen($moment['description']) > 80 ? '...' : ''); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <button class="btn btn-edit" onclick="editMoment('<?php echo $moment['id']; ?>')">Edit</button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus momen ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $moment['id']; ?>">
                                            <button type="submit" class="btn btn-delete">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Tambah Momen Baru</h2>
                <button class="modal-close" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label for="title">Judul Momen *</label>
                    <input type="text" id="title" name="title" required>
                </div>

                <div class="form-group">
                    <label for="date">Tanggal *</label>
                    <input type="date" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="description">Deskripsi *</label>
                    <textarea id="description" name="description" required></textarea>
                </div>

                <div class="form-group">
                    <label for="image_file">Upload Gambar</label>
                    <input type="file" id="image_file" name="image_file" accept="image/*">
                    <small style="color: #666;">Atau gunakan URL gambar di bawah ini</small>
                </div>

                <div class="form-group">
                    <label for="image">URL Gambar</label>
                    <input type="url" id="image" name="image" placeholder="https://example.com/image.jpg">
                </div>

                <button type="submit" class="btn btn-primary">Tambah Momen</button>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Momen</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label for="edit_title">Judul Momen *</label>
                    <input type="text" id="edit_title" name="title" required>
                </div>

                <div class="form-group">
                    <label for="edit_date">Tanggal *</label>
                    <input type="date" id="edit_date" name="date" required>
                </div>

                <div class="form-group">
                    <label for="edit_description">Deskripsi *</label>
                    <textarea id="edit_description" name="description" required></textarea>
                </div>

                <div class="form-group">
                    <label>Gambar Saat Ini</label>
                    <img id="edit_current_image" class="image-preview" src="" alt="Current image">
                </div>

                <div class="form-group">
                    <label for="edit_image_file">Upload Gambar Baru (opsional)</label>
                    <input type="file" id="edit_image_file" name="image_file" accept="image/*">
                </div>

                <div class="form-group">
                    <label for="edit_image">Atau URL Gambar Baru</label>
                    <input type="url" id="edit_image" name="image" placeholder="https://example.com/image.jpg">
                </div>

                <button type="submit" class="btn btn-primary">Update Momen</button>
            </form>
        </div>
    </div>

    <script>
        const moments = <?php echo json_encode($moments); ?>;

        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function editMoment(id) {
            const moment = moments.find(m => m.id === id);
            if (!moment) return;

            document.getElementById('edit_id').value = moment.id;
            document.getElementById('edit_title').value = moment.title;
            document.getElementById('edit_date').value = moment.date;
            document.getElementById('edit_description').value = moment.description;
            document.getElementById('edit_image').value = moment.image;
            document.getElementById('edit_current_image').src = moment.image;

            document.getElementById('editModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        // Close modal when clicking outside
        document.getElementById('addModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddModal();
            }
        });

        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>

    <script>
        function isMobile() {
            return window.innerWidth <= 768;
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (isMobile()) {
                sidebar.classList.toggle('show');
                overlay.classList.toggle('active');
                if (sidebar.classList.contains('show')) {
                    document.body.style.overflow = 'hidden';
                } else {
                    document.body.style.overflow = '';
                }
            } else {
                sidebar.classList.toggle('hidden');
                mainContent.classList.toggle('expanded');
                if (sidebar.classList.contains('hidden')) {
                    localStorage.setItem('sidebarState', 'hidden');
                } else {
                    localStorage.setItem('sidebarState', 'visible');
                }
            }
        }

        function closeSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.remove('show');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        window.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const sidebarState = localStorage.getItem('sidebarState');
            if (!isMobile() && sidebarState === 'hidden') {
                sidebar.classList.add('hidden');
                mainContent.classList.add('expanded');
            }
        });

        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const overlay = document.getElementById('sidebarOverlay');
            if (!isMobile()) {
                sidebar.classList.remove('show');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
                const sidebarState = localStorage.getItem('sidebarState');
                if (sidebarState === 'hidden') {
                    sidebar.classList.add('hidden');
                    mainContent.classList.add('expanded');
                } else {
                    sidebar.classList.remove('hidden');
                    mainContent.classList.remove('expanded');
                }
            } else {
                sidebar.classList.remove('hidden');
                mainContent.classList.remove('expanded');
            }
        });
    </script>
    </div>
</body>
</html>