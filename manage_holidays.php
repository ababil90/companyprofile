<?php
require_once 'config.php';
requireLogin();

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $holidays = loadData('holidays.json');
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $newHoliday = [
                    'id' => uniqid(),
                    'name' => $_POST['name'] ?? '',
                    'date' => $_POST['date'] ?? date('Y-m-d'),
                    'description' => $_POST['description'] ?? ''
                ];
                
                $holidays[] = $newHoliday;
                saveData('holidays.json', $holidays);
                $message = 'Jadwal hari libur berhasil ditambahkan!';
                $messageType = 'success';
                break;
                
            case 'edit':
                $id = $_POST['id'] ?? '';
                foreach ($holidays as &$holiday) {
                    if ($holiday['id'] === $id) {
                        $holiday['name'] = $_POST['name'] ?? $holiday['name'];
                        $holiday['date'] = $_POST['date'] ?? $holiday['date'];
                        $holiday['description'] = $_POST['description'] ?? $holiday['description'];
                        break;
                    }
                }
                saveData('holidays.json', $holidays);
                $message = 'Jadwal hari libur berhasil diupdate!';
                $messageType = 'success';
                break;
                
            case 'delete':
                $id = $_POST['id'] ?? '';
                $holidays = array_filter($holidays, function($holiday) use ($id) {
                    return $holiday['id'] !== $id;
                });
                saveData('holidays.json', array_values($holidays));
                $message = 'Jadwal hari libur berhasil dihapus!';
                $messageType = 'success';
                break;
        }
    }
}

$holidays = loadData('holidays.json');
// Sort by date
usort($holidays, function($a, $b) {
    return strtotime($a['date']) - strtotime($b['date']);
});
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jadwal Hari Libur - Warung Belokan</title>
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
            min-height: 80px;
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
            <a href="manage_moments.php" class="menu-item">
                <span class="icon">📸</span>
                <span>Momen & Kegiatan</span>
            </a>
            <a href="manage_holidays.php" class="menu-item active">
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
                    <h1>📅 Kelola Jadwal Hari Libur</h1>
                </div>
            </div>
        </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="page-header">
            <h2>Daftar Jadwal Hari Libur</h2>
            <button class="btn btn-success" onclick="openAddModal()">+ Tambah Jadwal</button>
        </div>

        <div class="table-card">
            <?php if (empty($holidays)): ?>
                <div class="empty-state">
                    <p>Belum ada jadwal hari libur yang ditambahkan</p>
                    <button class="btn btn-primary" onclick="openAddModal()" style="margin-top: 1rem;">Tambah Jadwal Pertama</button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nama Hari Libur</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($holidays as $holiday): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($holiday['name']); ?></strong></td>
                                <td><?php echo date('d/m/Y', strtotime($holiday['date'])); ?></td>
                                <td><?php echo htmlspecialchars($holiday['description'] ?? '-'); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <button class="btn btn-edit" onclick="editHoliday('<?php echo $holiday['id']; ?>')">Edit</button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus jadwal ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $holiday['id']; ?>">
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
                <h2>Tambah Jadwal Hari Libur</h2>
                <button class="modal-close" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label for="name">Nama Hari Libur *</label>
                    <input type="text" id="name" name="name" placeholder="contoh: Tahun Baru Imlek" required>
                </div>

                <div class="form-group">
                    <label for="date">Tanggal *</label>
                    <input type="date" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="description">Keterangan</label>
                    <textarea id="description" name="description" placeholder="Keterangan tambahan (opsional)"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Tambah Jadwal</button>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Jadwal Hari Libur</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label for="edit_name">Nama Hari Libur *</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="edit_date">Tanggal *</label>
                    <input type="date" id="edit_date" name="date" required>
                </div>

                <div class="form-group">
                    <label for="edit_description">Keterangan</label>
                    <textarea id="edit_description" name="description"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Update Jadwal</button>
            </form>
        </div>
    </div>

    <script>
        const holidays = <?php echo json_encode($holidays); ?>;

        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function editHoliday(id) {
            const holiday = holidays.find(h => h.id === id);
            if (!holiday) return;

            document.getElementById('edit_id').value = holiday.id;
            document.getElementById('edit_name').value = holiday.name;
            document.getElementById('edit_date').value = holiday.date;
            document.getElementById('edit_description').value = holiday.description || '';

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