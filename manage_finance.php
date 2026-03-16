<?php
require_once 'config.php';
requireLogin();

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $finance = loadData('finance.json');
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $newFinance = [
                    'id' => uniqid(),
                    'nama' => $_POST['nama'] ?? '',
                    'tanggal' => $_POST['tanggal'] ?? date('Y-m-d'),
                    'pemasukan' => floatval($_POST['pemasukan'] ?? 0),
                    'pengeluaran' => floatval($_POST['pengeluaran'] ?? 0),
                    'keterangan' => $_POST['keterangan'] ?? ''
                ];
                
                $finance[] = $newFinance;
                saveData('finance.json', $finance);
                $message = 'Catatan keuangan berhasil ditambahkan!';
                $messageType = 'success';
                break;
                
            case 'edit':
                $id = $_POST['id'] ?? '';
                foreach ($finance as &$item) {
                    if ($item['id'] === $id) {
                        $item['nama'] = $_POST['nama'] ?? $item['nama'];
                        $item['tanggal'] = $_POST['tanggal'] ?? $item['tanggal'];
                        $item['pemasukan'] = floatval($_POST['pemasukan'] ?? $item['pemasukan']);
                        $item['pengeluaran'] = floatval($_POST['pengeluaran'] ?? $item['pengeluaran']);
                        $item['keterangan'] = $_POST['keterangan'] ?? $item['keterangan'];
                        break;
                    }
                }
                saveData('finance.json', $finance);
                $message = 'Catatan keuangan berhasil diupdate!';
                $messageType = 'success';
                break;
                
            case 'delete':
                $id = $_POST['id'] ?? '';
                $finance = array_filter($finance, function($item) use ($id) {
                    return $item['id'] !== $id;
                });
                saveData('finance.json', array_values($finance));
                $message = 'Catatan keuangan berhasil dihapus!';
                $messageType = 'success';
                break;
        }
    }
}

$finance = loadData('finance.json');

// Sort by date (newest first)
usort($finance, function($a, $b) {
    return strtotime($b['tanggal']) - strtotime($a['tanggal']);
});

// Calculate totals
$totalPemasukan = array_sum(array_column($finance, 'pemasukan'));
$totalPengeluaran = array_sum(array_column($finance, 'pengeluaran'));
$saldo = $totalPemasukan - $totalPengeluaran;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Catatan Keuangan - Warung Belokan</title>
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            text-align: center;
        }

        .stat-card h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
        }

        .stat-card.income .value {
            color: #27ae60;
        }

        .stat-card.expense .value {
            color: #e74c3c;
        }

        .stat-card.balance .value {
            color: #3498db;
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

        .badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-income {
            background: #d4edda;
            color: #155724;
        }

        .badge-expense {
            background: #f8d7da;
            color: #721c24;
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

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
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

            .stats-grid {
                grid-template-columns: 1fr;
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
            <a href="manage_holidays.php" class="menu-item">
                <span class="icon">📅</span>
                <span>Jadwal Hari Libur</span>
            </a>
            <a href="manage_finance.php" class="menu-item active">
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
                    <h1>💰 Kelola Catatan Keuangan</h1>
                </div>
            </div>
        </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card income">
                <h3>Total Pemasukan</h3>
                <div class="value">Rp <?php echo number_format($totalPemasukan, 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card expense">
                <h3>Total Pengeluaran</h3>
                <div class="value">Rp <?php echo number_format($totalPengeluaran, 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card balance">
                <h3>Saldo</h3>
                <div class="value">Rp <?php echo number_format($saldo, 0, ',', '.'); ?></div>
            </div>
        </div>

        <div class="page-header">
            <h2>Daftar Catatan Keuangan</h2>
            <button class="btn btn-success" onclick="openAddModal()">+ Tambah Catatan</button>
        </div>

        <div class="table-card">
            <?php if (empty($finance)): ?>
                <div class="empty-state">
                    <p>Belum ada catatan keuangan yang ditambahkan</p>
                    <button class="btn btn-primary" onclick="openAddModal()" style="margin-top: 1rem;">Tambah Catatan Pertama</button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama Transaksi</th>
                                <th>Pemasukan</th>
                                <th>Pengeluaran</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($finance as $item): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($item['tanggal'])); ?></td>
                                <td><strong><?php echo htmlspecialchars($item['nama']); ?></strong></td>
                                <td>
                                    <?php if ($item['pemasukan'] > 0): ?>
                                        <span class="badge badge-income">+ Rp <?php echo number_format($item['pemasukan'], 0, ',', '.'); ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['pengeluaran'] > 0): ?>
                                        <span class="badge badge-expense">- Rp <?php echo number_format($item['pengeluaran'], 0, ',', '.'); ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($item['keterangan'] ?? '-'); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <button class="btn btn-edit" onclick="editFinance('<?php echo $item['id']; ?>')">Edit</button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus catatan ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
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
                <h2>Tambah Catatan Keuangan</h2>
                <button class="modal-close" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label for="nama">Nama Transaksi *</label>
                    <input type="text" id="nama" name="nama" placeholder="contoh: Penjualan Produk A" required>
                </div>

                <div class="form-group">
                    <label for="tanggal">Tanggal *</label>
                    <input type="date" id="tanggal" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="pemasukan">Pemasukan (Rp)</label>
                        <input type="number" id="pemasukan" name="pemasukan" value="0" min="0" step="1000">
                    </div>

                    <div class="form-group">
                        <label for="pengeluaran">Pengeluaran (Rp)</label>
                        <input type="number" id="pengeluaran" name="pengeluaran" value="0" min="0" step="1000">
                    </div>
                </div>

                <div class="form-group">
                    <label for="keterangan">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" placeholder="Keterangan tambahan (opsional)"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Tambah Catatan</button>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Catatan Keuangan</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label for="edit_nama">Nama Transaksi *</label>
                    <input type="text" id="edit_nama" name="nama" required>
                </div>

                <div class="form-group">
                    <label for="edit_tanggal">Tanggal *</label>
                    <input type="date" id="edit_tanggal" name="tanggal" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_pemasukan">Pemasukan (Rp)</label>
                        <input type="number" id="edit_pemasukan" name="pemasukan" min="0" step="1000">
                    </div>

                    <div class="form-group">
                        <label for="edit_pengeluaran">Pengeluaran (Rp)</label>
                        <input type="number" id="edit_pengeluaran" name="pengeluaran" min="0" step="1000">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_keterangan">Keterangan</label>
                    <textarea id="edit_keterangan" name="keterangan"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Update Catatan</button>
            </form>
        </div>
    </div>

    <script>
        const finance = <?php echo json_encode($finance); ?>;

        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function editFinance(id) {
            const item = finance.find(f => f.id === id);
            if (!item) return;

            document.getElementById('edit_id').value = item.id;
            document.getElementById('edit_nama').value = item.nama;
            document.getElementById('edit_tanggal').value = item.tanggal;
            document.getElementById('edit_pemasukan').value = item.pemasukan;
            document.getElementById('edit_pengeluaran').value = item.pengeluaran;
            document.getElementById('edit_keterangan').value = item.keterangan || '';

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