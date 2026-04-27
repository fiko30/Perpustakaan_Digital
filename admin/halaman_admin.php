<?php
// ========== SET TIMEZONE INDONESIA ==========
date_default_timezone_set("Asia/Jakarta");
// ============================================

session_start();

// CEK SESSION
if (!isset($_SESSION["username"])) {
    header("Location: ../index.php");
    exit();
}

// PENGECEKAN LEVEL
if ($_SESSION["level"] !== "admin") {
    header("Location: ../halaman_anggota.php");
    exit();
}

include "../config/koneksi.php";
require_once __DIR__ . "/_notif_count.php";

// MENGAMBIL DATA DARI DATABASE
if (!isset($_SESSION["nama"])) {
    $username = mysqli_real_escape_string($koneksi, $_SESSION["username"]);
    $query = "SELECT nama FROM user WHERE username='$username'";
    $result = mysqli_query($koneksi, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_assoc($result);
        $_SESSION["nama"] = $data["nama"];
    }
}

// ========== STATISTIK UTAMA ==========
$q_anggota = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) as total FROM user WHERE level='anggota'",
);
$total_anggota_data = mysqli_fetch_assoc($q_anggota);

$q_buku = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku");
$total_buku_data = mysqli_fetch_assoc($q_buku);

$q_kategori = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kategori");
$total_kategori_data = mysqli_fetch_assoc($q_kategori);

$q_pengunjung = mysqli_query(
    $koneksi,
    "SELECT COUNT(DISTINCT id_user) as total FROM login_logs WHERE level='anggota'",
);
$total_pengunjung_data = mysqli_fetch_assoc($q_pengunjung);

$q_total_peminjaman = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) as total FROM peminjaman",
);
$total_peminjaman_data = mysqli_fetch_assoc($q_total_peminjaman);

$q_dipinjam = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) as total FROM peminjaman WHERE status_peminjaman='dipinjam'",
);
$sedang_dipinjam_data = mysqli_fetch_assoc($q_dipinjam);

$tanggal_hari_ini = date("Y-m-d");
$q_kembali = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) as total FROM peminjaman WHERE status_peminjaman='dikembalikan'",
);
$sudah_dikembalikan_data = mysqli_fetch_assoc($q_kembali);

// ========== RINGKASAN PEMINJAMAN ==========
$buku_dipinjam_data = $total_peminjaman_data;
$buku_dikembalikan_data = $sudah_dikembalikan_data;

// Hitung anggota baru yang daftar hari ini.
$q_anggota_baru = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) as total FROM user WHERE level='anggota' AND DATE(created_at)='$tanggal_hari_ini'",
);
$anggota_baru_hari_ini_data = mysqli_fetch_assoc($q_anggota_baru);

// ========== DATA GRAFIK ==========
$chart_labels = [];
$chart_pinjam = [];
$chart_anggota = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date("Y-m-d", strtotime("-$i days"));
    $date_label = date("d/m", strtotime("-$i days"));
    $chart_labels[] = $date_label;

    $res_pinjam = mysqli_query(
        $koneksi,
        "SELECT COUNT(*) as total FROM peminjaman WHERE DATE(tanggal_peminjaman)='$date'",
    );
    $data_pinjam = mysqli_fetch_assoc($res_pinjam);
    $chart_pinjam[] = (int) $data_pinjam["total"];

    $res_anggota = mysqli_query(
        $koneksi,
        "SELECT COUNT(*) as total FROM user WHERE level='anggota' AND DATE(created_at)='$date'",
    );
    $data_anggota = mysqli_fetch_assoc($res_anggota);
    $chart_anggota[] = (int) $data_anggota["total"];
}

// ========== RIWAYAT PENGUNJUNG HARI INI ==========
$q_pengunjung_hari_ini = mysqli_query(
    $koneksi,
    "SELECT l.*, u.nama, u.username 
    FROM login_logs l 
    JOIN user u ON l.id_user = u.id_user 
    WHERE DATE(l.login_time)='$tanggal_hari_ini' AND l.level='anggota'
    ORDER BY l.login_time DESC, l.id_log DESC",
);

// ========== ANGGOTA BARU DETAIL ==========
$q_anggota_baru_detail = mysqli_query(
    $koneksi,
    "SELECT id_user, nama, username, email, created_at 
    FROM user 
    WHERE level='anggota' AND DATE(created_at)='$tanggal_hari_ini'
    ORDER BY created_at DESC",
);

$notif_belum_dibaca = notif_jumlah_belum_dibaca_admin(
    (int) ($_SESSION["id_user"] ?? 0),
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Admin - Perpustakaan Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f6fa;
            overflow-x: hidden;
        }

        /* ========== HEADER ========== */
        .header-nav {
            background-color: white;
            padding: 10px 30px;
            border-bottom: 1px solid #eee;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            z-index: 1000;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .school-logo {
            width: 45px;
            height: 45px;
            object-fit: contain;
        }

        .header-left .app-name {
        font-size: 24px;
        font-weight: 700;
        color: #2aa7e2;
        margin: 0;
        line-height: 1.1;
    }

        .header-right .user-info {
            font-size: 14px;
            color: #666;
        }

        .header-right .user-info a {
            color: #2aa7e2;
            text-decoration: none;
            margin-left: 10px;
        }

        .header-right .user-info a:hover {
            text-decoration: underline;
        }

        /* ========== SIDEBAR - NO SCROLL ========== */
        .sidebar {
            width: 250px;
            min-width: 250px;
            max-width: 250px;
            background-color: #2c3e50;
            color: white;
            padding: 20px 0;
            position: fixed;
            top: 70px;
            left: 0;
            height: calc(100vh - 70px);
            overflow-y: hidden; /* Sidebar tidak memakai scroll. */
            z-index: 999;
        }

        .user-profile {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #34495e;
            margin-bottom: 20px;
        }

        .user-profile i {
            font-size: 50px;
            color: #3498db;
            margin-bottom: 10px;
        }

        .user-profile span {
            display: block;
            font-weight: 600;
            font-size: 16px;
            color: #3498db;
        }

        .sidebar h3 {
            margin: 20px 20px 15px 20px;
            color: #95a5a6;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar ul li {
            margin-bottom: 5px;
        }

        .sidebar ul li a {
            display: block;
            padding: 12px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 15px;
        }

        .sidebar ul li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background-color: #3498db;
            color: white;
            padding-left: 25px;
        }

        /* ========== MAIN CONTENT ========== */
        .main-container {
            display: flex;
            min-height: calc(100vh - 70px);
        }

        .main-content {
            flex: 1;
            margin-left: 250px;
            margin-top: 70px;
            padding: 30px;
            background-color: #f5f6fa;
            min-height: calc(100vh - 70px);
        }

        .page-header h2 {
            color: #2c3e50;
            margin: 0;
            font-size: 28px;
        }

        .welcome-message {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .welcome-message h3 {
            margin: 0 0 10px 0;
            font-size: 24px;
        }

        .welcome-message p {
            margin: 0;
            opacity: 0.9;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            text-decoration: none;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            text-decoration: none;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: #2aa7e2;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            color: white;
            font-size: 24px;
            flex-shrink: 0;
        }

        .stat-card:nth-child(1) .stat-icon { background: #2aa7e2; }
        .stat-card:nth-child(2) .stat-icon { background: #28a745; }
        .stat-card:nth-child(3) .stat-icon { background: #e74c3c; }
        .stat-card:nth-child(4) .stat-icon { background: #9b59b6; }
        .stat-card:nth-child(5) .stat-icon { background: #1abc9c; }
        .stat-card:nth-child(6) .stat-icon { background: #f39c12; }

        .stat-info h3 {
            font-size: 32px;
            margin: 0 0 5px 0;
            color: #2c3e50;
        }

        .stat-info p {
            margin: 0;
            color: #6c757d;
            font-size: 14px;
        }

        .quick-actions {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .quick-actions h3 {
            margin: 0 0 20px 0;
            color: #2c3e50;
            font-size: 20px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            text-align: center;
        }

        .action-btn i {
            font-size: 40px;
            margin-bottom: 15px;
        }

        .action-btn span {
            font-size: 16px;
            font-weight: 600;
        }

        .action-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .chart-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .chart-section h3 {
            margin: 0 0 20px 0;
            color: #2c3e50;
            font-size: 20px;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .today-activity {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .today-activity h3 {
            margin: 0 0 20px 0;
            color: #2c3e50;
            font-size: 20px;
        }

        .activity-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .activity-item {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .activity-item i {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .activity-item h4 {
            font-size: 28px;
            margin: 0 0 5px 0;
        }

        .activity-item p {
            margin: 0;
            font-size: 13px;
            opacity: 0.9;
        }

        .digital-clock {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            font-weight: bold;
            margin-left: 10px;
        }

        .recent-visitors, .new-members {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .recent-visitors h3, .new-members h3 {
            margin: 0 0 20px 0;
            color: #2c3e50;
            font-size: 20px;
        }

        .visitor-table, .member-table {
            width: 100%;
            border-collapse: collapse;
        }

        .visitor-table th,
        .visitor-table td,
        .member-table th,
        .member-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .visitor-table th,
        .member-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }

        .visitor-table tr:hover,
        .member-table tr:hover {
            background-color: #f8f9fa;
        }

        .visitor-table .badge,
        .member-table .badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-online {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            animation: pulse 2s infinite;
        }

        .badge-offline {
            background-color: #6c757d;
            color: white;
        }

        .badge-info {
            background-color: #17a2b8;
            color: white;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 992px) {
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
            .actions-grid, .activity-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                min-width: 100%;
                max-width: 100%;
                position: relative;
                top: 0;
                height: auto;
            }

            .main-content {
                margin-left: 0;
            }

            .header-nav {
                padding: 10px 30px;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .stat-info h3 {
                font-size: 24px;
            }

            .actions-grid, .activity-grid {
                grid-template-columns: 1fr;
            }

            .logo-container {
                flex-direction: row;
                gap: 8px;
            }

            .school-logo {
                width: 35px;
                height: 35px;
            }

            .app-name {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header-nav">
        <div class="header-container">
            <div class="header-left">
                <div class="logo-container">
                    <img src="../assets/logo-smkn40.png" alt="Logo SMKN 40 Jakarta" class="school-logo">
                    <h1 class="app-name">Perpustakaan Digital</h1>
                </div>
            </div>
            <div class="header-right">
                <span class="user-info">
                    <i class="fas fa-user-shield"></i>
                    <?php echo htmlspecialchars($_SESSION["nama"]); ?> (Admin) |
                    <a href="../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');">Keluar</a>
                </span>
            </div>
        </div>
    </header>

    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="user-profile">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION["nama"]); ?></span>
            </div>
            <h3>Menu Admin</h3>
            <ul>
                <li><a href="halaman_admin.php" class="active"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a href="kelola_anggota/anggota.php"><i class="fas fa-users"></i> Kelola Anggota</a></li>
                <li><a href="kelola_buku/buku.php"><i class="fas fa-book"></i> Kelola Buku</a></li>
                <li><a href="kelola_kategori/kategori.php"><i class="fas fa-tags"></i> Kelola Kategori</a></li>
                <li><a href="kelola_peminjaman/daftarpeminjaman_admin.php"><i class="fas fa-exchange-alt"></i> Kelola Peminjaman</a></li>
                <li><a href="notifikasi.php"><i class="fas fa-bell"></i> Notifikasi<?php if (
                    $notifBelumDibaca > 0
                ): ?> <span style="display:inline-block;margin-left:8px;min-width:20px;height:20px;line-height:20px;border-radius:999px;background:#ef4444;color:#fff;text-align:center;font-size:11px;font-weight:700;padding:0 6px;vertical-align:middle;"><?php echo (int) $notifBelumDibaca; ?></span><?php endif; ?></a></li>
                <li><a href="../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header mb-4">
                <h2><i class="fas fa-tachometer-alt"></i> Beranda Admin</h2>
            </div>

            <div class="welcome-message">
                <h3>Selamat Datang, <?php echo htmlspecialchars(
                    $_SESSION["nama"],
                ); ?>!</h3>
                <p>Anda telah login sebagai <strong>Administrator</strong>. Anda memiliki akses penuh untuk mengelola sistem perpustakaan.</p>
            </div>

            <!-- Statistik Cards -->
            <div class="stats-container">
                <a href="kelola_anggota/anggota.php" class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_anggota_data["total"]; ?></h3>
                        <p>Total Anggota</p>
                    </div>
                </a>
                <a href="kelola_buku/buku.php" class="stat-card">
                    <div class="stat-icon"><i class="fas fa-book"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_buku_data["total"]; ?></h3>
                        <p>Total Buku</p>
                    </div>
                </a>
                <a href="kelola_kategori/kategori.php" class="stat-card">
                    <div class="stat-icon"><i class="fas fa-tags"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_kategori_data["total"]; ?></h3>
                        <p>Total Kategori</p>
                    </div>
                </a>
                <a href="kelola_anggota/anggota.php" class="stat-card">
                    <div class="stat-icon"><i class="fas fa-eye"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_pengunjung_data["total"]; ?></h3>
                        <p>Total Pengunjung</p>
                    </div>
                </a>
                <a href="kelola_peminjaman/daftarpeminjaman_admin.php?status=dipinjam" class="stat-card">
                    <div class="stat-icon"><i class="fas fa-book-reader"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $sedang_dipinjam_data["total"]; ?></h3>
                        <p>Sedang Dipinjam</p>
                    </div>
                </a>
                <a href="kelola_peminjaman/daftarpeminjaman_admin.php?status=dikembalikan" class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $sudah_dikembalikan_data[
                            "total"
                        ]; ?></h3>
                        <p>Telah Dikembalikan</p>
                    </div>
                </a>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3>Aksi Cepat</h3>
                <div class="actions-grid">
                    <a href="kelola_anggota/tambah_anggota.php" class="action-btn">
                        <i class="fas fa-user-plus"></i>
                        <span>Tambah Anggota</span>
                    </a>
                    <a href="kelola_buku/tambah_buku.php" class="action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Tambah Buku</span>
                    </a>
                    <a href="kelola_kategori/tambah_kategori.php" class="action-btn">
                        <i class="fas fa-plus-square"></i>
                        <span>Tambah Kategori</span>
                    </a>
                    <a href="kelola_peminjaman/tambah_peminjaman.php" class="action-btn">
                        <i class="fas fa-hand-holding"></i>
                        <span>Transaksi Pinjam</span>
                    </a>
                </div>
            </div>

            <!-- Chart Section -->
            <div class="chart-section">
                <h3><i class="fas fa-chart-line"></i> Grafik Peminjaman dan Anggota Baru (7 Hari Terakhir)</h3>
                <div class="chart-container">
                    <canvas id="activityChart"></canvas>
                </div>
            </div>

            <!-- Today Activity -->
            <div class="today-activity">
                <h3>
                    <i class="fas fa-calendar-day"></i>
                    Ringkasan Peminjaman
                    <span class="digital-clock" id="digitalClock"><?php echo date(
                        "H:i:s",
                    ); ?></span>
                </h3>
                <div class="activity-grid">
                    <div class="activity-item">
                        <i class="fas fa-book-open"></i>
                        <h4><?php echo $buku_dipinjam_data["total"]; ?></h4>
                        <p>Buku Dipinjam</p>
                    </div>
                    <div class="activity-item">
                        <i class="fas fa-undo"></i>
                        <h4><?php echo $buku_dikembalikan_data["total"]; ?></h4>
                        <p>Telah Dikembalikan</p>
                    </div>
                    <div class="activity-item">
                        <i class="fas fa-user-plus"></i>
                        <h4><?php echo $anggota_baru_hari_ini_data[
                            "total"
                        ]; ?></h4>
                        <p>Anggota Baru Hari Ini</p>
                    </div>
                    <div class="activity-item">
                        <i class="fas fa-clock"></i>
                        <h4><?php echo $sedang_dipinjam_data["total"]; ?></h4>
                        <p>Sedang Dipinjam</p>
                    </div>
                </div>
            </div>

            <!-- Anggota Baru -->
            <div class="new-members">
                <h3><i class="fas fa-user-plus"></i> Riwayat Anggota Baru Hari Ini</h3>
                <?php if (mysqli_num_rows($q_anggota_baru_detail) > 0): ?>
                <table class="member-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Waktu Daftar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while (
                            $member = mysqli_fetch_assoc($q_anggota_baru_detail)
                        ): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars(
                                $member["nama"],
                            ); ?></td>
                            <td><?php echo htmlspecialchars(
                                $member["username"],
                            ); ?></td>
                            <td><?php echo htmlspecialchars(
                                $member["email"],
                            ); ?></td>
                            <td><?php echo date(
                                "d/m/Y H:i:s",
                                strtotime($member["created_at"]),
                            ); ?></td>
                            <td><span class="badge badge-info">Baru</span></td>
                        </tr>
                        <?php endwhile;
                        ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="text-muted">Tidak ada anggota baru hari ini.</p>
                <?php endif; ?>
            </div>

            <!-- Recent Visitors - TANPA IP ADDRESS -->
            <div class="recent-visitors">
                <h3><i class="fas fa-history"></i> Riwayat Pengunjung Hari Ini</h3>
                <?php if (mysqli_num_rows($q_pengunjung_hari_ini) > 0): ?>
                <table class="visitor-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Level</th>
                            <th>Waktu Masuk</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while (
                            $visitor = mysqli_fetch_assoc(
                                $q_pengunjung_hari_ini,
                            )
                        ):
                            if ($visitor["logout_time"] === null) {
                                $status =
                                    '<span class="badge badge-online"><i class="fas fa-circle"></i> Online</span>';
                            } else {
                                $status =
                                    '<span class="badge badge-offline"><i class="fas fa-circle"></i> Offline</span>';
                            } ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars(
                                $visitor["nama"],
                            ); ?></td>
                            <td><?php echo htmlspecialchars(
                                $visitor["username"],
                            ); ?></td>
                            <td><?php echo htmlspecialchars(
                                ucfirst($visitor["level"]),
                            ); ?></td>
                            <td><?php echo date(
                                "d/m/Y H:i:s",
                                strtotime($visitor["login_time"]),
                            ); ?></td>
                            <td><?php echo $status; ?></td>
                        </tr>
                        <?php
                        endwhile;
                        ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="text-muted">Belum ada pengunjung yang login hari ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Digital Clock -->
    <script>
        function updateClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('digitalClock').textContent = hours + ':' + minutes + ':' + seconds;
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
    
    <!-- Chart.js -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const ctx = document.getElementById('activityChart');
            
            if (!ctx) {
                console.error('Canvas element not found!');
                return;
            }
            
            const chartCtx = ctx.getContext('2d');
            
            const labels = <?php echo json_encode($chart_labels); ?>;
            const dataPinjam = <?php echo json_encode($chart_pinjam); ?>;
            const dataAnggota = <?php echo json_encode($chart_anggota); ?>;

            const existingChart = Chart.getChart(ctx);
            if (existingChart) {
                existingChart.destroy();
            }

            const activityChart = new Chart(chartCtx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Buku Dipinjam',
                            data: dataPinjam,
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: '#667eea',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7
                        },
                        {
                            label: 'Anggota Baru',
                            data: dataAnggota,
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: '#28a745',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                font: { size: 14, family: "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif" },
                                usePointStyle: true,
                                padding: 20
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleFont: { size: 14 },
                            bodyFont: { size: 13 },
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: true
                        }
                    },
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            ticks: { stepSize: 1, font: { size: 12 } }, 
                            grid: { color: 'rgba(0, 0, 0, 0.05)' } 
                        },
                        x: { 
                            ticks: { font: { size: 12 } }, 
                            grid: { color: 'rgba(0, 0, 0, 0.05)' } 
                        }
                    },
                    interaction: { 
                        intersect: false, 
                        mode: 'index' 
                    }
                }
            });
        });
    </script>
</body>
</html>





