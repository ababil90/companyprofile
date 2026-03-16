<!-- ==================== FILE 2: index.php (WEBSITE PUBLIC) ==================== -->
<?php
echo "Loading..."; // Pesan sementara saat data sedang dimuat
session_start();
$companyName = "Warung Belokan";

// Load data dari file JSON
$moments = loadData('moments.json');
if (empty($moments)) {
    // Default moments jika belum ada
    $moments = [
        [
            'id' => uniqid(),
            'title' => 'Rapat Koordinasi',
            'date' => '2024-01-15',
            'description' => 'Rapat koordinasi tim bulanan untuk evaluasi kinerja dan perencanaan strategi ke depan',
            'image' => 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=400&h=300&fit=crop'
        ]
    ];
}

$holidays = loadData('holidays.json');
$finance = loadData('finance.json');

// Hitung total keuangan
$totalPemasukan = array_sum(array_column($finance, 'pemasukan'));
$totalPengeluaran = array_sum(array_column($finance, 'pengeluaran'));
$saldo = $totalPemasukan - $totalPengeluaran;

function loadData($filename) {
    if (file_exists($filename)) {
        return json_decode(file_get_contents($filename), true) ?? [];
    }
    return [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $companyName; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
        }

        header {
            background: #2c3e50;
            color: white;
            padding: 1rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
        }

        nav ul {
            list-style: none;
            display: flex;
            gap: 2rem;
        }

        nav a {
            color: white;
            text-decoration: none;
            transition: color 0.3s;
        }

        nav a:hover {
            color: #3498db;
        }

        .admin-link {
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 5px;
            font-size: 0.9rem;
        }

        .admin-link:hover {
            background: rgba(255,255,255,0.3);
        }

        .toggle-btn {
            display: none;
            flex-direction: column;
            gap: 4px;
            cursor: pointer;
            background: rgba(255,255,255,0.2);
            padding: 8px;
            border-radius: 5px;
            border: none;
        }

        .toggle-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .toggle-btn span {
            width: 25px;
            height: 3px;
            background: white;
            transition: all 0.3s;
            border-radius: 2px;
        }

        .toggle-btn.active span:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }

        .toggle-btn.active span:nth-child(2) {
            opacity: 0;
        }

        .toggle-btn.active span:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -6px);
        }

        .nav-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .nav-overlay.active {
            display: block;
            opacity: 1;
        }

        main {
            margin-top: 60px;
        }

        section {
            min-height: 100vh;
            padding: 60px 20px;
        }

        .section-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Home Section */
        #home {
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .home-wrapper {
            display: flex;
            align-items: center;
            gap: 4rem;
            width: 100%;
        }

        .welcome-content {
            flex: 1;
        }

        .welcome-box {
            background: white;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-left: 5px solid #3498db;
        }

        .welcome-box h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #2c3e50;
        }

        .welcome-box p {
            font-size: 1.1rem;
            color: #555;
            line-height: 1.8;
        }

        .id-card {
            flex: 0 0 350px;
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            color: white;
        }

        .id-card-header {
            text-align: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(255,255,255,0.3);
        }

        .id-photo {
            width: 150px;
            height: 150px;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: #2c3e50;
        }

        .id-info {
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 10px;
        }

        .id-info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .id-info-row:last-child {
            border-bottom: none;
        }

        /* About Section */
        #about {
            background: #f8f9fa;
        }

        #about h2 {
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2c3e50;
            text-align: center;
        }

        .about-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .about-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .about-card:hover {
            transform: translateY(-5px);
        }

        .about-card-icon {
            font-size: 3rem;
            text-align: center;
            margin-bottom: 1rem;
        }

        .about-card h3 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 1rem;
        }

        .about-card ul {
            list-style: none;
            color: #666;
        }

        .about-card ul li {
            padding: 0.5rem 0;
            padding-left: 1.5rem;
            position: relative;
        }

        .about-card ul li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #3498db;
            font-weight: bold;
        }

        /* Moments Section */
        #moments {
            background: white;
        }

        #moments h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #2c3e50;
            text-align: center;
        }

        .section-subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 3rem;
        }

        .moments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
        }

        .moment-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .moment-card:hover {
            transform: translateY(-8px);
        }

        .moment-image {
            width: 100%;
            height: 220px;
            overflow: hidden;
        }

        .moment-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .moment-content {
            padding: 1.5rem;
        }

        .moment-card h3 {
            color: #2c3e50;
            margin-bottom: 0.8rem;
        }

        .moment-date {
            color: #3498db;
            font-weight: 600;
            margin-bottom: 0.8rem;
        }

        /* Holiday & Finance Section */
        #holiday {
            background: #f8f9fa;
        }

        #holiday h2 {
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2c3e50;
            text-align: center;
        }

        .holiday-finance-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .content-box {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .content-box h3 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            text-align: center;
            font-size: 1.4rem;
        }

        .holiday-item, .finance-item {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .holiday-item {
            border-left: 4px solid #e74c3c;
        }

        .finance-item {
            border-left: 4px solid #3498db;
        }

        .holiday-item h4, .finance-item h4 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .holiday-date {
            color: #e74c3c;
            font-weight: bold;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .finance-date {
            color: #3498db;
            font-weight: bold;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .finance-amounts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .amount-box {
            padding: 0.5rem;
            border-radius: 5px;
            text-align: center;
        }

        .income {
            background: #d5f4e6;
            color: #27ae60;
        }

        .expense {
            background: #fadbd8;
            color: #e74c3c;
        }

        .finance-summary {
            background: linear-gradient(135deg, #2c3e50 0%, #2c3e50 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .summary-item {
            text-align: center;
        }

        .summary-item .label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .summary-item .value {
            font-size: 1.5rem;
            font-weight: bold;
            margin-top: 0.3rem;
        }

        .no-data {
            text-align: center;
            padding: 2rem;
            color: #999;
            font-style: italic;
        }

        footer {
            background: #2c3e50;
            color: white;
            text-align: center;
            padding: 2rem;
        }

        @media (max-width: 768px) {
            .toggle-btn {
                display: flex;
            }

            .logo {
                font-size: 1.2rem;
            }

            nav {
                position: fixed;
                top: 0;
                left: -100%;
                width: 280px;
                height: 100vh;
                background: #2c3e50;
                padding-top: 80px;
                transition: left 0.3s ease;
                z-index: 1000;
                box-shadow: 2px 0 10px rgba(0,0,0,0.3);
            }

            nav.active {
                left: 0;
            }

            nav ul {
                flex-direction: column;
                gap: 0;
            }

            nav ul li {
                border-bottom: 1px solid rgba(255,255,255,0.1);
            }

            nav a {
                display: block;
                padding: 1.2rem 2rem;
            }

            nav a:hover {
                background: rgba(255,255,255,0.1);
            }

            .home-wrapper {
                flex-direction: column;
                gap: 2rem;
            }

            .home-wrapper, .holiday-finance-layout {
                grid-template-columns: 1fr;
            }

            .id-card {
                width: 100%;
                flex: 1;
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }

            .moments-grid {
                grid-template-columns: 1fr;
            }

            .about-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-left">
                <button class="toggle-btn" id="navToggle" onclick="toggleNav()">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <div class="logo"><?php echo $companyName; ?></div>
            </div>
            <nav id="navMenu">
                <ul>
                    <li><a href="#home" onclick="closeNav()">Home</a></li>
                    <li><a href="#about" onclick="closeNav()">About</a></li>
                    <li><a href="#moments" onclick="closeNav()">Moments</a></li>
                    <li><a href="#holiday" onclick="closeNav()">Jadwal & Keuangan</a></li>
                    <li><a href="login.php" class="admin-link">🔐 Login Admin</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="nav-overlay" id="navOverlay" onclick="closeNav()"></div>

    <main>
        <section id="home">
            <div class="section-container">
                <div class="home-wrapper">
                    <div class="welcome-content">
                        <div class="welcome-box">
                            <h2>Selamat Datang</h2>
                            <p>Selamat datang di <?php echo $companyName; ?>.</p>
                            <p>Website ini berisi informasi tentang perusahaan kami, kegiatan yang telah dilakukan, jadwal hari libur, dan catatan keuangan.</p>
                        </div>
                    </div>
                    
                    <div class="id-card">
                        <div class="id-card-header">
                            <h3><?php echo $companyName; ?></h3>
                            <p>ID Card</p>
                        </div>
                        <div class="id-photo">👤</div>
                        <div class="id-info">
                            <div class="id-info-row">
                                <span>Nama:</span>
                                <span>Warung Belokan</span>
                            </div>
                            <div class="id-info-row">
                                <span>Bidang:</span>
                                <span>Kuliner</span>
                            </div>
                            <div class="id-info-row">
                                <span>Status:</span>
                                <span>Aktif</span>
                            </div>
                            <div class="id-info-row">
                                <span>Sejak:</span>
                                <span>2024</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="about">
            <div class="section-container">
                <h2>Tentang Kami</h2>
                <div class="about-grid">
                    <div class="about-card">
                        <div class="about-card-icon">🎯</div>
                        <h3>Visi</h3>
                        <p style="text-align:center; color:#666;">Menjadi Tongkrongan yang terpercaya dan memberikan manfaat bagi anak muda.</p>
                    </div>
                    <div class="about-card">
                        <div class="about-card-icon">🚀</div>
                        <h3>Misi</h3>
                        <ul>
                            <li>Memberikan Produk dan Layanan Perkopian</li>
                            <li>Menjalin Perkopian dengan baik</li>
                            <li>Meningkatkan kesejahteraan anak muda</li>
                        </ul>
                    </div>
                    <div class="about-card">
                        <div class="about-card-icon">💎</div>
                        <h3>Nilai</h3>
                        <ul>
                            <li>Integritas dan kejujuran</li>
                            <li>Pelayanan prima</li>
                            <li>Inovasi berkelanjutan</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section id="moments">
            <div class="section-container">
                <h2>Momen & Kegiatan</h2>
                <p class="section-subtitle">Dokumentasi kegiatan dan pencapaian yang telah kami raih bersama</p>
                
                <div class="moments-grid">
                    <?php if (empty($moments)): ?>
                        <div class="no-data">Belum ada momen yang ditambahkan</div>
                    <?php else: ?>
                        <?php foreach ($moments as $moment): ?>
                        <div class="moment-card">
                            <div class="moment-image">
                                <img src="<?php echo $moment['image']; ?>" alt="<?php echo $moment['title']; ?>">
                            </div>
                            <div class="moment-content">
                                <h3><?php echo $moment['title']; ?></h3>
                                <div class="moment-date">📅 <?php echo date('d F Y', strtotime($moment['date'])); ?></div>
                                <p style="color:#666;"><?php echo $moment['description']; ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section id="holiday">
            <div class="section-container">
                <h2>Jadwal Hari Libur & Catatan Keuangan</h2>
                
                <div class="holiday-finance-layout">
                    <!-- Jadwal Hari Libur -->
                    <div class="content-box">
                        <h3>📅 Jadwal Hari Libur</h3>
                        <?php if (empty($holidays)): ?>
                            <div class="no-data">Belum ada jadwal libur</div>
                        <?php else: ?>
                            <?php 
                            usort($holidays, function($a, $b) {
                                return strtotime($a['date']) - strtotime($b['date']);
                            });
                            foreach ($holidays as $holiday): 
                            ?>
                            <div class="holiday-item">
                                <h4><?php echo $holiday['name']; ?></h4>
                                <div class="holiday-date"><?php echo date('d F Y', strtotime($holiday['date'])); ?></div>
                                <p style="color:#666; font-size:0.9rem;"><?php echo $holiday['description']; ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Catatan Keuangan -->
                    <div class="content-box">
                        <h3>💰 Catatan Keuangan</h3>
                        
                        <div class="finance-summary">
                            <div style="text-align:center; margin-bottom:1rem;">
                                <strong style="font-size:1.1rem;">Ringkasan Keuangan</strong>
                            </div>
                            <div class="summary-grid">
                                <div class="summary-item">
                                    <div class="label">Pemasukan</div>
                                    <div class="value">Rp <?php echo number_format($totalPemasukan, 0, ',', '.'); ?></div>
                                </div>
                                <div class="summary-item">
                                    <div class="label">Pengeluaran</div>
                                    <div class="value">Rp <?php echo number_format($totalPengeluaran, 0, ',', '.'); ?></div>
                                </div>
                                <div class="summary-item">
                                    <div class="label">Saldo</div>
                                    <div class="value">Rp <?php echo number_format($saldo, 0, ',', '.'); ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if (empty($finance)): ?>
                            <div class="no-data">Belum ada catatan keuangan</div>
                        <?php else: ?>
                            <?php 
                            usort($finance, function($a, $b) {
                                return strtotime($b['tanggal']) - strtotime($a['tanggal']);
                            });
                            foreach (array_slice($finance, 0, 5) as $item): 
                            ?>
                            <div class="finance-item">
                                <h4><?php echo $item['nama']; ?></h4>
                                <div class="finance-date"><?php echo date('d F Y', strtotime($item['tanggal'])); ?></div>
                                <div class="finance-amounts">
                                    <div class="amount-box income">
                                        <div style="font-size:0.8rem;">Pemasukan</div>
                                        <strong>Rp <?php echo number_format($item['pemasukan'], 0, ',', '.'); ?></strong>
                                    </div>
                                    <div class="amount-box expense">
                                        <div style="font-size:0.8rem;">Pengeluaran</div>
                                        <strong>Rp <?php echo number_format($item['pengeluaran'], 0, ',', '.'); ?></strong>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <p>&copy; <?php echo date('N'); ?> <?php echo $companyName; ?>.</p>
    </footer>

    <script>
        function toggleNav() {
            const navMenu = document.getElementById('navMenu');
            const navToggle = document.getElementById('navToggle');
            const navOverlay = document.getElementById('navOverlay');
            
            navMenu.classList.toggle('active');
            navToggle.classList.toggle('active');
            navOverlay.classList.toggle('active');
            
            if (navMenu.classList.contains('active')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }

        function closeNav() {
            const navMenu = document.getElementById('navMenu');
            const navToggle = document.getElementById('navToggle');
            const navOverlay = document.getElementById('navOverlay');
            
            navMenu.classList.remove('active');
            navToggle.classList.remove('active');
            navOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        // Close menu when window is resized to desktop size
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeNav();
            }
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>