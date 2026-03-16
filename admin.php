<!-- FILE 3: admin.php -->
<?php
require_once 'config.php';
requireLogin();

// Load data
$moments = loadData('moments.json');
$holidays = loadData('holidays.json');
$finance = loadData('finance.json');

// Statistik
$totalPemasukan = array_sum(array_column($finance, 'pemasukan'));
$totalPengeluaran = array_sum(array_column($finance, 'pengeluaran'));
$saldo = $totalPemasukan - $totalPengeluaran;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Warung Belokan</title>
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

        /* Overlay untuk mobile */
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

        .header-actions {
            display: flex;
            gap: 1rem;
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

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .container {
            padding: 2rem;
        }

        .welcome-section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .welcome-section h2 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .welcome-section p {
            color: #666;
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
        }

        .stat-card h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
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

        .section-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .section-header {
            padding: 1.5rem;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-header h2 {
            color: #2c3e50;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-body {
            padding: 1.5rem;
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

        .btn-sm {
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        .btn-info {
            background: #3498db;
            color: white;
        }

        .btn-info:hover {
            background: #2980b9;
        }

        /* Table responsive wrapper */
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

            .header-actions {
                gap: 0.5rem;
            }

            .btn {
                padding: 0.5rem 0.8rem;
                font-size: 0.8rem;
            }

            .container {
                padding: 1rem;
            }

            .welcome-section {
                padding: 1.5rem;
            }

            .welcome-section h2 {
                font-size: 1.3rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-card .value {
                font-size: 1.5rem;
            }

            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
                padding: 1rem;
            }

            .section-header h2 {
                font-size: 1.1rem;
            }

            .section-body {
                padding: 1rem;
            }

            .data-table {
                font-size: 0.85rem;
            }

            .data-table th,
            .data-table td {
                padding: 0.7rem 0.5rem;
            }

            .data-table th:first-child,
            .data-table td:first-child {
                position: sticky;
                left: 0;
                background: white;
                z-index: 1;
            }

            .data-table th:first-child {
                background: #f8f9fa;
            }
        }

        @media (max-width: 480px) {
            .header h1 {
                font-size: 1rem;
            }

            .toggle-btn {
                width: 35px;
                height: 35px;
                font-size: 1.1rem;
            }

            .section-card {
                margin-bottom: 1rem;
            }

            .badge {
                font-size: 0.75rem;
                padding: 0.2rem 0.6rem;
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
            <a href="admin.php" class="menu-item active">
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

    <!-- Overlay untuk mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="header">
            <div class="header-content">
                <div class="header-left">
                    <button class="toggle-btn" id="toggleBtn" onclick="toggleSidebar()">☰</button>
                    <h1>📊 Dashboard Admin</h1>
                </div>
                <div class="header-actions">
                    <a href="logout.php" class="btn btn-danger">Logout</a>
                </div>
            </div>
        </div>

    <div class="container">
        <!-- Welcome Message -->
        <div class="welcome-section">
            <h2>Selamat Datang, Admin!</h2>
            <p>Kelola data Warung Belokan dengan mudah melalui dashboard ini</p>
        </div>

        <!-- Stats -->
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
            <div class="stat-card">
                <h3>Total Momen</h3>
                <div class="value"><?php echo count($moments); ?></div>
            </div>
        </div>

        <!-- Momen & Kegiatan -->
        <div class="section-card">
            <div class="section-header">
                <h2><span>📸</span> Momen & Kegiatan</h2>
                <a href="manage_moments.php" class="btn btn-primary btn-sm">Kelola Momen</a>
            </div>
            <div class="section-body">
                <?php if (count($moments) > 0): ?>
                    <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Tanggal</th>
                                <th>Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $displayMoments = array_slice($moments, 0, 5);
                            foreach ($displayMoments as $moment): 
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($moment['title']); ?></strong></td>
                                <td><?php echo date('d/m/Y', strtotime($moment['date'])); ?></td>
                                <td><?php echo htmlspecialchars(substr($moment['description'], 0, 80)) . (strlen($moment['description']) > 80 ? '...' : ''); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <?php if (count($moments) > 5): ?>
                        <p style="text-align: center; margin-top: 1rem; color: #666;">
                            Menampilkan 5 dari <?php echo count($moments); ?> momen. 
                            <a href="manage_moments.php" style="color: #667eea;">Lihat semua</a>
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Belum ada momen yang ditambahkan</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Jadwal Hari Libur -->
        <div class="section-card">
            <div class="section-header">
                <h2><span>📅</span> Jadwal Hari Libur</h2>
                <a href="manage_holidays.php" class="btn btn-success btn-sm">Kelola Jadwal</a>
            </div>
            <div class="section-body">
                <?php if (count($holidays) > 0): ?>
                    <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nama Hari Libur</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $displayHolidays = array_slice($holidays, 0, 5);
                            foreach ($displayHolidays as $holiday): 
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($holiday['name']); ?></strong></td>
                                <td><?php echo date('d/m/Y', strtotime($holiday['date'])); ?></td>
                                <td><?php echo htmlspecialchars($holiday['description'] ?? '-'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <?php if (count($holidays) > 5): ?>
                        <p style="text-align: center; margin-top: 1rem; color: #666;">
                            Menampilkan 5 dari <?php echo count($holidays); ?> jadwal libur. 
                            <a href="manage_holidays.php" style="color: #667eea;">Lihat semua</a>
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Belum ada jadwal hari libur yang ditambahkan</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Catatan Keuangan -->
        <div class="section-card">
            <div class="section-header">
                <h2><span>💰</span> Catatan Keuangan</h2>
                <a href="manage_finance.php" class="btn btn-info btn-sm">Kelola Keuangan</a>
            </div>
            <div class="section-body">
                <?php if (count($finance) > 0): ?>
                    <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Pemasukan</th>
                                <th>Pengeluaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $displayFinance = array_slice($finance, 0, 5);
                            foreach ($displayFinance as $item): 
                            ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($item['date'])); ?></td>
                                <td><?php echo htmlspecialchars($item['description']); ?></td>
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
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <?php if (count($finance) > 5): ?>
                        <p style="text-align: center; margin-top: 1rem; color: #666;">
                            Menampilkan 5 dari <?php echo count($finance); ?> catatan keuangan. 
                            <a href="manage_finance.php" style="color: #667eea;">Lihat semua</a>
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Belum ada catatan keuangan yang ditambahkan</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function isMobile() {
            return window.innerWidth <= 768;
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (isMobile()) {
                // Mode mobile: toggle show class dan overlay
                sidebar.classList.toggle('show');
                overlay.classList.toggle('active');
                
                // Prevent body scroll saat sidebar terbuka
                if (sidebar.classList.contains('show')) {
                    document.body.style.overflow = 'hidden';
                } else {
                    document.body.style.overflow = '';
                }
            } else {
                // Mode desktop: toggle hidden class
                sidebar.classList.toggle('hidden');
                mainContent.classList.toggle('expanded');
                
                // Simpan status di localStorage untuk desktop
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

        // Load status sidebar saat halaman dimuat
        window.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const sidebarState = localStorage.getItem('sidebarState');
            
            // Hanya apply saved state untuk desktop
            if (!isMobile() && sidebarState === 'hidden') {
                sidebar.classList.add('hidden');
                mainContent.classList.add('expanded');
            }
        });

        // Handle resize
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (!isMobile()) {
                // Reset mobile classes
                sidebar.classList.remove('show');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
                
                // Apply desktop state
                const sidebarState = localStorage.getItem('sidebarState');
                if (sidebarState === 'hidden') {
                    sidebar.classList.add('hidden');
                    mainContent.classList.add('expanded');
                } else {
                    sidebar.classList.remove('hidden');
                    mainContent.classList.remove('expanded');
                }
            } else {
                // Reset desktop classes untuk mobile
                sidebar.classList.remove('hidden');
                mainContent.classList.remove('expanded');
            }
        });
    </script>
</body>
</html>