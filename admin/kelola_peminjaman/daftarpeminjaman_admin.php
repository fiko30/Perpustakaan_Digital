<?php
require_once __DIR__ . "/_peminjaman_utils.php";

admin_bootstrap();

$is_reset = isset($_GET["reset"]);
$search = $is_reset ? "" : trim($_GET["search"] ?? "");
$status_filter = $is_reset ? "semua" : $_GET["status"] ?? "semua";
$allowed_status = ["semua", "dipinjam", "dikembalikan", "terlambat"];

if (!in_array($status_filter, $allowed_status, true)) {
    $status_filter = "semua";
}

$escaped_search = mysqli_real_escape_string($koneksi, $search);
$today = date("Y-m-d");

$where = [];
if ($search !== "") {
    $where[] = "(u.nama LIKE '%$escaped_search%' OR u.username LIKE '%$escaped_search%' OR b.judul LIKE '%$escaped_search%' OR b.penulis LIKE '%$escaped_search%')";
}

if ($status_filter === "dipinjam") {
    $where[] = "p.status_peminjaman = 'dipinjam'";
} elseif ($status_filter === "dikembalikan") {
    $where[] = "p.status_peminjaman = 'dikembalikan'";
} elseif ($status_filter === "terlambat") {
    $where[] = "p.status_peminjaman = 'dipinjam' AND p.tanggal_pengembalian < '$today'";
}

$query = "SELECT p.*, u.nama AS nama_anggota, u.username, b.judul, b.penulis,
          DATEDIFF('$today', p.tanggal_peminjaman) AS lama_pinjam,
          CASE
              WHEN p.status_peminjaman = 'dipinjam' AND p.tanggal_pengembalian < '$today'
              THEN DATEDIFF('$today', p.tanggal_pengembalian)
              ELSE 0
          END AS hari_terlambat
          FROM peminjaman p
          JOIN user u ON p.id_user = u.id_user
          JOIN buku b ON p.id_buku = b.id_buku";

if ($where) {
    $query .= " WHERE " . implode(" AND ", $where);
}

$query .= " ORDER BY
            CASE
                WHEN p.status_peminjaman = 'dipinjam' AND p.tanggal_pengembalian < '$today' THEN 0
                WHEN p.status_peminjaman = 'dipinjam' THEN 1
                ELSE 2
            END,
            p.tanggal_peminjaman DESC,
            p.id_peminjaman DESC";

$result = mysqli_query($koneksi, $query);

$stats = [
    "total" => 0,
    "dipinjam" => 0,
    "dikembalikan" => 0,
    "terlambat" => 0,
];

$stats_query = mysqli_query(
    $koneksi,
    "SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN status_peminjaman = 'dipinjam' THEN 1 ELSE 0 END) AS dipinjam,
    SUM(CASE WHEN status_peminjaman = 'dikembalikan' THEN 1 ELSE 0 END) AS dikembalikan,
    SUM(CASE WHEN status_peminjaman = 'dipinjam' AND tanggal_pengembalian < '$today' THEN 1 ELSE 0 END) AS terlambat
    FROM peminjaman",
);

if ($stats_query) {
    $stats = mysqli_fetch_assoc($stats_query) ?: $stats;
}

$alerts = [
    "berhasil" => ["success", "Data peminjaman berhasil ditambahkan."],
    "update" => ["success", "Data peminjaman berhasil diperbarui."],
    "hapus" => ["success", "Data peminjaman berhasil dihapus."],
    "kembali" => ["success", "Buku berhasil ditandai sudah kembali."],
    "stok_habis" => ["error", "Stok buku tidak mencukupi untuk transaksi ini."],
    "tidak_ditemukan" => ["error", "Data peminjaman tidak ditemukan."],
    "invalid" => ["error", "Permintaan tidak valid."],
    "sudah_kembali" => ["info", "Transaksi ini sudah berstatus dikembalikan."],
];

$pesan = $_GET["pesan"] ?? "";
$activeAlert = $alerts[$pesan] ?? null;
$notifBelumDibaca = notif_jumlah_belum_dibaca_admin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Peminjaman - Perpustakaan Digital</title>
    <link rel="stylesheet" type="text/css" href="../../assets/css/penerapan.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; overflow-x: hidden; }
        .header-nav { background-color: white; padding: 10px 30px; border-bottom: 1px solid #eee; box-shadow: 0 2px 5px rgba(0,0,0,0.1); position: fixed; top: 0; left: 0; right: 0; height: 70px; z-index: 1000; }
        .header-container { display: flex; justify-content: space-between; align-items: center; max-width: 1400px; margin: 0 auto; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .school-logo { width: 45px; height: 45px; object-fit: contain; }
        .header-left .app-name {
        font-size: 24px;
        font-weight: 700;
        color: #2aa7e2;
        margin: 0;
        line-height: 1.1;
    }
        .header-right .user-info { font-size: 14px; color: #666; }
        .header-right .user-info a { color: #2aa7e2; text-decoration: none; margin-left: 10px; }
        .sidebar { width: 250px; background-color: #2c3e50; color: white; padding: 20px 0; position: fixed; top: 70px; left: 0; height: calc(100vh - 70px); overflow-y: auto; z-index: 999; }
        .user-profile { text-align: center; padding: 20px 0; border-bottom: 1px solid #34495e; margin-bottom: 20px; }
        .user-profile i { font-size: 50px; color: #3498db; margin-bottom: 10px; }
        .user-profile span { display: block; font-weight: 600; font-size: 16px; color: #3498db; }
        .sidebar h3 { margin: 20px 20px 15px 20px; color: #95a5a6; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li { margin-bottom: 5px; }
        .sidebar ul li a { display: block; padding: 12px 20px; color: #ecf0f1; text-decoration: none; transition: all 0.3s; font-size: 15px; }
        .sidebar ul li a i { margin-right: 10px; width: 20px; text-align: center; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #3498db; color: white; padding-left: 25px; }
        .main-container { display: flex; min-height: calc(100vh - 70px); }
        .content { flex: 1; margin-left: 250px; margin-top: 70px; padding: 30px; background-color: #f8f9fa; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; gap: 16px; flex-wrap: wrap; }
        .page-header h2 { color: #2c3e50; margin: 0; }
        .page-subtitle { color: #6c757d; margin-top: 8px; font-size: 14px; }
        .btn-add { background-color: #28a745; color: white; padding: 12px 22px; text-decoration: none; border-radius: 20px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease; }
        .btn-add:hover { background-color: #218838; transform: translateY(-2px); }
        .hero-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 18px; padding: 24px 28px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; gap: 18px; flex-wrap: wrap; box-shadow: 0 12px 30px rgba(102, 126, 234, 0.18); }
        .hero-card h3 { font-size: 24px; margin-bottom: 8px; }
        .hero-card p { margin: 0; opacity: 0.92; max-width: 760px; }
        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; }
        .hero-action { background: rgba(255,255,255,0.16); color: white; padding: 10px 16px; border-radius: 14px; text-decoration: none; border: 1px solid rgba(255,255,255,0.2); }
        .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(180px, 1fr)); gap: 18px; margin-bottom: 24px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 18px rgba(0,0,0,0.06); display: flex; align-items: center; gap: 14px; }
        .stat-icon { width: 52px; height: 52px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: white; font-size: 20px; flex-shrink: 0; }
        .stat-card:nth-child(1) .stat-icon { background: #2aa7e2; }
        .stat-card:nth-child(2) .stat-icon { background: #f39c12; }
        .stat-card:nth-child(3) .stat-icon { background: #28a745; }
        .stat-card:nth-child(4) .stat-icon { background: #e74c3c; }
        .stat-info h3 { color: #2c3e50; font-size: 28px; margin-bottom: 4px; }
        .stat-info p { color: #6c757d; font-size: 14px; margin: 0; }
        .toolbar-card, .table-card { background: white; border-radius: 18px; box-shadow: 0 4px 18px rgba(0,0,0,0.06); }
        .toolbar-card { padding: 18px 20px; margin-bottom: 20px; }
        .filters-form { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
        .search-box { flex: 1; min-width: 260px; position: relative; }
        .search-box i { position: absolute; top: 50%; left: 14px; transform: translateY(-50%); color: #8a94a6; }
        .form-control { width: 100%; border: 1px solid #d8e2ef; border-radius: 14px; padding: 12px 14px 12px 40px; font-size: 14px; background: #f8fafc; }
        .select-control { min-width: 190px; border: 1px solid #d8e2ef; border-radius: 14px; padding: 12px 14px; font-size: 14px; background: #f8fafc; }
        .btn-filter, .btn-reset { padding: 11px 16px; border-radius: 14px; text-decoration: none; border: none; cursor: pointer; font-weight: 600; font-size: 14px; }
        .btn-filter { background: #2aa7e2; color: white; }
        .btn-reset { background: #edf2f7; color: #4a5568; }
        .alert-box { border-radius: 16px; padding: 14px 18px; margin-bottom: 18px; font-weight: 500; }
        .alert-box.success { background: #eaf8ee; color: #19692c; border-left: 4px solid #28a745; }
        .alert-box.error { background: #fff3f3; color: #b02a37; border-left: 4px solid #dc3545; }
        .alert-box.info { background: #edf6ff; color: #0c63e4; border-left: 4px solid #0d6efd; }
        .table-header { padding: 20px 22px 14px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; border-bottom: 1px solid #eef2f7; }
        .table-header h3 { color: #2c3e50; margin: 0; font-size: 20px; }
        .table-header span { color: #6c757d; font-size: 14px; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: #f8fafc; }
        th, td { padding: 15px 16px; text-align: left; border-bottom: 1px solid #eef2f7; vertical-align: top; }
        tbody tr:hover { background: #fbfdff; }
        .member-name { font-weight: 600; color: #2d3748; margin-bottom: 4px; }
        .member-sub, .book-sub { color: #718096; font-size: 13px; }
        .status-badge, .age-badge { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 7px 12px; font-size: 12px; font-weight: 700; }
        .status-dipinjam { background: #fff7e6; color: #9a6700; }
        .status-kembali { background: #eaf8ee; color: #19692c; }
        .status-terlambat { background: #fff1f2; color: #b42318; }
        .age-badge { background: #edf6ff; color: #1d4ed8; }
        .aksi { display: flex; gap: 8px; flex-wrap: nowrap; align-items: center; }
        .aksi a { width: 38px; height: 38px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; color: white; transition: transform 0.2s ease, opacity 0.2s ease; flex: 0 0 38px; }
        .aksi a:hover { transform: translateY(-1px); opacity: 0.92; }
        .btn-edit { background: #f39c12; }
        .btn-kembali { background: #28a745; }
        .btn-struk { background: #dc2626; }
        .btn-hapus { background: #dc3545; }
        .empty-state { text-align: center; padding: 60px 20px; color: #718096; }
        .empty-state i { font-size: 54px; color: #cbd5e0; margin-bottom: 14px; }
        @media (max-width: 1100px) { .stats-grid { grid-template-columns: repeat(2, minmax(180px, 1fr)); } }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .content { margin-left: 0; padding: 20px; }
            .stats-grid { grid-template-columns: 1fr; }
            .header-nav { padding: 10px 30px; }
            .hero-card { padding: 20px; }
            .logo-container { gap: 8px; }
            .school-logo { width: 38px; height: 38px; }
            .header-left .app-name {
        font-size: 24px;
        font-weight: 700;
        color: #2aa7e2;
        margin: 0;
        line-height: 1.1;
    }
        }
    </style>
</head>
<body>
    <header class="header-nav">
        <div class="header-container">
            <div class="header-left">
                <div class="logo-container">
                    <img src="../../assets/logo-smkn40.png" alt="Logo" class="school-logo">
                    <h1 class="app-name">Perpustakaan Digital</h1>
                </div>
            </div>
            <div class="header-right">
                <span class="user-info">
                    <i class="fas fa-user-shield"></i>
                    <?php echo e($_SESSION["nama"]); ?> (Admin) |
                    <a href="../../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');">Keluar</a>
                </span>
            </div>
        </div>
    </header>
    <div class="main-container">
        <div class="sidebar">
            <div class="user-profile">
                <i class="fas fa-user-circle"></i>
                <span><?php echo e($_SESSION["nama"]); ?></span>
            </div>
            <h3>Menu Admin</h3>
            <ul>
                <li><a href="../halaman_admin.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a href="../kelola_anggota/anggota.php"><i class="fas fa-users"></i> Kelola Anggota</a></li>
                <li><a href="../kelola_buku/buku.php"><i class="fas fa-book"></i> Kelola Buku</a></li>
                <li><a href="../kelola_kategori/kategori.php"><i class="fas fa-tags"></i> Kelola Kategori</a></li>
                <li><a href="daftarpeminjaman_admin.php" class="active"><i class="fas fa-exchange-alt"></i> Kelola Peminjaman</a></li>
                <li><a href="../notifikasi.php"><i class="fas fa-bell"></i> Notifikasi<?php if (
                    $notifBelumDibaca > 0
                ): ?> <span style="display:inline-block;margin-left:8px;min-width:20px;height:20px;line-height:20px;border-radius:999px;background:#ef4444;color:#fff;text-align:center;font-size:11px;font-weight:700;padding:0 6px;vertical-align:middle;"><?php echo (int) $notifBelumDibaca; ?></span><?php endif; ?></a></li>
                <li><a href="../../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
            </ul>
        </div>
        <div class="content">
            <div class="page-header">
                <div>
                    <h2><i class="fas fa-exchange-alt"></i> Kelola Peminjaman</h2>
                    <p class="page-subtitle">Admin dapat melihat seluruh transaksi, memfilter data dengan cepat, dan menandai pengembalian tanpa mengubah tenggat 7 hari.</p>
                </div>
                <a href="tambahpeminjaman_admin.php" class="btn-add"><i class="fas fa-plus"></i> Tambah Peminjaman</a>
            </div>
            <div class="hero-card">
                <div>
                    <h3>Kontrol transaksi lebih leluasa untuk admin</h3>
                    <p>Kelola anggota mana pun, pilih buku mana pun yang tersedia, percepat proses pengembalian, dan pantau transaksi yang sudah lewat lebih dari 7 hari.</p>
                </div>
                <div class="hero-actions">
                    <a href="tambahpeminjaman_admin.php" class="hero-action"><i class="fas fa-hand-holding"></i> Transaksi Baru</a>
                    <a href="daftarpeminjaman_admin.php?status=terlambat" class="hero-action"><i class="fas fa-triangle-exclamation"></i> Lihat Terlambat</a>
                </div>
            </div>
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-layer-group"></i></div><div class="stat-info"><h3><?php echo (int) ($stats[
                    "total"
                ] ?? 0); ?></h3><p>Total Transaksi</p></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-book-reader"></i></div><div class="stat-info"><h3><?php echo (int) ($stats[
                    "dipinjam"
                ] ?? 0); ?></h3><p>Masih Dipinjam</p></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div class="stat-info"><h3><?php echo (int) ($stats[
                    "dikembalikan"
                ] ?? 0); ?></h3><p>Sudah Kembali</p></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-info"><h3><?php echo (int) ($stats[
                    "terlambat"
                ] ?? 0); ?></h3><p>Terlambat &gt; 7 Hari</p></div></div>
            </div>
            <?php if ($activeAlert): ?>
                <div class="alert-box <?php echo e(
                    $activeAlert[0],
                ); ?>"><i class="fas fa-info-circle"></i> <?php echo e(
    $activeAlert[1],
); ?></div>
            <?php endif; ?>
            <div class="toolbar-card">
                <form method="GET" class="filters-form">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="form-control" placeholder="Cari nama anggota, username, judul, atau penulis..." value="<?php echo e(
                            $search,
                        ); ?>">
                    </div>
                    <select name="status" class="select-control">
                        <option value="semua" <?php echo $status_filter ===
                        "semua"
                            ? "selected"
                            : ""; ?>>Semua Status</option>
                        <option value="dipinjam" <?php echo $status_filter ===
                        "dipinjam"
                            ? "selected"
                            : ""; ?>>Masih Dipinjam</option>
                        <option value="dikembalikan" <?php echo $status_filter ===
                        "dikembalikan"
                            ? "selected"
                            : ""; ?>>Sudah Kembali</option>
                        <option value="terlambat" <?php echo $status_filter ===
                        "terlambat"
                            ? "selected"
                            : ""; ?>>Terlambat</option>
                    </select>
                    <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Terapkan</button>
                    <a href="daftarpeminjaman_admin.php?reset=1" class="btn-reset"><i class="fas fa-rotate-left"></i> Reset Filter</a>
                </form>
            </div>
            <div class="table-card">
                <div class="table-header">
                    <div>
                        <h3>Daftar Transaksi Peminjaman</h3>
                        <span>Semua data peminjaman anggota tampil di satu tempat untuk admin.</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Anggota</th>
                                <th>Buku</th>
                                <th>Tanggal Pinjam</th>
                                <th>Tenggat Kembali</th>
                                <th>Durasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (
                                $result &&
                                mysqli_num_rows($result) > 0
                            ): ?>
                                <?php $no = 1; ?>
                                <?php while (
                                    $row = mysqli_fetch_assoc($result)
                                ): ?>
                                    <?php
                                    $lamaPinjam =
                                        (int) ($row["lama_pinjam"] ?? 0);
                                    $lateDays =
                                        (int) ($row["hari_terlambat"] ?? 0);
                                    $isLate = $lateDays > 0;
                                    $statusClass = $isLate
                                        ? "status-terlambat"
                                        : ($row["status_peminjaman"] ===
                                        "dipinjam"
                                            ? "status-dipinjam"
                                            : "status-kembali");
                                    $statusLabel = $isLate
                                        ? "Terlambat " . $lateDays . " hari"
                                        : ($row["status_peminjaman"] ===
                                        "dipinjam"
                                            ? "Dipinjam"
                                            : "Dikembalikan");
                                    ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><div class="member-name"><?php echo e(
                                            $row["nama_anggota"],
                                        ); ?></div><div class="member-sub">@<?php echo e(
    $row["username"],
); ?></div></td>
                                        <td><div class="member-name"><?php echo e(
                                            $row["judul"],
                                        ); ?></div><div class="book-sub"><?php echo e(
    $row["penulis"],
); ?></div></td>
                                        <td><?php echo format_date_id(
                                            $row["tanggal_peminjaman"],
                                        ); ?></td>
                                        <td><?php echo format_date_id(
                                            $row["tanggal_pengembalian"],
                                        ); ?></td>
                                        <td><span class="age-badge"><i class="fas fa-calendar-day"></i> <?php echo $lamaPinjam; ?> hari</span></td>
                                        <td><span class="status-badge <?php echo $statusClass; ?>"><i class="fas fa-circle"></i> <?php echo $statusLabel; ?></span></td>
                                        <td>
                                            <div class="aksi">
                                                <a href="edit_peminjaman.php?id=<?php echo (int) $row[
                                                    "id_peminjaman"
                                                ]; ?>" class="btn-edit" title="Edit"><i class="fas fa-edit"></i></a>
                                                <a href="struk_peminjaman.php?id=<?php echo (int) $row[
                                                    "id_peminjaman"
                                                ]; ?>" class="btn-struk" title="Unduh Struk PDF"><i class="fas fa-file-pdf"></i></a>
                                                <?php if (
                                                    $row[
                                                        "status_peminjaman"
                                                    ] === "dipinjam"
                                                ): ?>
                                                    <a href="proses_kembali.php?id=<?php echo (int) $row[
                                                        "id_peminjaman"
                                                    ]; ?>" class="btn-kembali" title="Tandai Kembali" onclick="return confirm('Tandai buku ini sudah kembali?')"><i class="fas fa-check"></i></a>
                                                <?php endif; ?>
                                                <a href="proseshapus_peminjaman.php?id=<?php echo (int) $row[
                                                    "id_peminjaman"
                                                ]; ?>" class="btn-hapus" title="Hapus" onclick="return confirm('Yakin ingin menghapus data peminjaman ini?')"><i class="fas fa-trash"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <i class="fas fa-folder-open"></i>
                                            <h3>Tidak ada data peminjaman</h3>
                                            <p>Coba ubah filter atau tambahkan transaksi baru.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>




