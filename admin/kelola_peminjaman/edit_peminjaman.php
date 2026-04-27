<?php
require_once __DIR__ . "/_peminjaman_utils.php";

admin_bootstrap();

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    redirect_peminjaman_list("invalid");
}

$query = "SELECT p.*, u.nama AS nama_anggota, u.username, b.judul, b.penulis
          FROM peminjaman p
          JOIN user u ON p.id_user = u.id_user
          JOIN buku b ON p.id_buku = b.id_buku
          WHERE p.id_peminjaman = $id
          LIMIT 1";
$result = mysqli_query($koneksi, $query);
$peminjaman = $result ? mysqli_fetch_assoc($result) : null;

if (!$peminjaman) {
    redirect_peminjaman_list("tidak_ditemukan");
}

$anggota_result = mysqli_query(
    $koneksi,
    "SELECT id_user, nama, username FROM user WHERE level = 'anggota' ORDER BY nama ASC",
);
$buku_result = mysqli_query(
    $koneksi,
    "SELECT id_buku, judul, penulis" .
        (peminjaman_has_stok_column() ? ", stok" : "") .
        " FROM buku ORDER BY judul ASC",
);
$lama_pinjam = days_since($peminjaman["tanggal_peminjaman"]);
$is_late = is_loan_late(
    $peminjaman["status_peminjaman"],
    $peminjaman["tanggal_pengembalian"],
);
$late_days = late_days(
    $peminjaman["status_peminjaman"],
    $peminjaman["tanggal_pengembalian"],
);
$min_pinjam = date("Y-m-d");
$max_pinjam = date("Y-m-d", strtotime("+1 day"));
$notifBelumDibaca = notif_jumlah_belum_dibaca_admin(
    (int) ($_SESSION["id_user"] ?? 0),
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Peminjaman - Perpustakaan Digital</title>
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
        .page-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px; flex-wrap: wrap; }
        .page-header h2 { color: #2c3e50; margin: 0 0 8px; }
        .page-subtitle { color: #6c757d; font-size: 14px; }
        .btn-back { background: #edf2f7; color: #2d3748; padding: 12px 18px; text-decoration: none; border-radius: 18px; font-weight: 600; }
        .layout-grid { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(280px, 0.95fr); gap: 22px; }
        .card, .summary-card { background: white; border-radius: 18px; box-shadow: 0 4px 18px rgba(0,0,0,0.06); }
        .card { padding: 24px; }
        .summary-card { padding: 22px; height: fit-content; }
        .summary-banner { border-radius: 18px; padding: 18px 20px; color: white; margin-bottom: 18px; background: <?php echo $is_late
            ? "'linear-gradient(135deg, #f97316 0%, #ef4444 100%)'"
            : "'linear-gradient(135deg, #2aa7e2 0%, #4facfe 100%)'"; ?>; }
        .summary-banner h3 { margin-bottom: 6px; font-size: 20px; }
        .summary-banner p { opacity: 0.92; margin: 0; line-height: 1.6; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group.full { grid-column: 1 / -1; }
        label { color: #2d3748; font-weight: 600; font-size: 14px; }
        .required { color: #dc3545; }
        .form-control, .form-select { width: 100%; padding: 12px 14px; border: 1px solid #d8e2ef; border-radius: 14px; background: #f8fafc; font-size: 14px; color: #2d3748; }
        .form-control:focus, .form-select:focus { outline: none; border-color: #2aa7e2; box-shadow: 0 0 0 3px rgba(42, 167, 226, 0.14); }
        .helper-text { color: #718096; font-size: 12px; line-height: 1.5; }
        .status-switch { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .status-option { border: 1px solid #d8e2ef; border-radius: 16px; padding: 14px 16px; background: #f8fafc; }
        .status-option input { margin-right: 8px; }
        .form-actions { margin-top: 24px; display: flex; gap: 12px; flex-wrap: wrap; }
        .btn-save, .btn-cancel { padding: 12px 20px; border-radius: 16px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; }
        .btn-save { background: #2aa7e2; color: white; }
        .btn-cancel { background: #edf2f7; color: #2d3748; }
        .summary-card h3 { color: #2c3e50; margin-bottom: 16px; font-size: 19px; }
        .summary-list { display: grid; gap: 12px; }
        .summary-item { background: #f8fafc; border-radius: 14px; padding: 14px 16px; }
        .summary-item strong { display: block; color: #2d3748; margin-bottom: 4px; }
        .summary-item span { color: #718096; font-size: 14px; line-height: 1.6; }
        @media (max-width: 992px) { .layout-grid, .form-grid { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .content { margin-left: 0; padding: 20px; }
            .header-nav { padding: 10px 30px; }
            .logo-container { gap: 8px; }
            .school-logo { width: 38px; height: 38px; }
            .header-left .app-name {
        font-size: 24px;
        font-weight: 700;
        color: #2aa7e2;
        margin: 0;
        line-height: 1.1;
    }
            .status-switch { grid-template-columns: 1fr; }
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
                <span class="user-info"><i class="fas fa-user-shield"></i> <?php echo e(
                    $_SESSION["nama"],
                ); ?> (Admin) | <a href="../../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');">Keluar</a></span>
            </div>
        </div>
    </header>
    <div class="main-container">
        <div class="sidebar">
            <div class="user-profile"><i class="fas fa-user-circle"></i><span><?php echo e(
                $_SESSION["nama"],
            ); ?></span></div>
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
                    <h2><i class="fas fa-pen-to-square"></i> Edit Peminjaman</h2>
                    <p class="page-subtitle">Admin dapat memindahkan transaksi ke anggota atau buku lain, sementara tenggat tetap otomatis 7 hari dari tanggal pinjam.</p>
                </div>
                <a href="daftarpeminjaman_admin.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>
            <div class="layout-grid">
                <div class="card">
                    <div class="summary-banner">
                        <h3>#<?php echo (int) $peminjaman[
                            "id_peminjaman"
                        ]; ?> - <?php echo $is_late
     ? "Perlu perhatian admin"
     : "Transaksi siap diperbarui"; ?></h3>
                        <p>
                            Status saat ini: <strong><?php echo e(
                                ucfirst($peminjaman["status_peminjaman"]),
                            ); ?></strong>.
                            <?php if ($is_late): ?>
                                Terlambat <strong><?php echo $late_days; ?> hari</strong>.
                            <?php else: ?>
                                Lama pinjam: <strong><?php echo $lama_pinjam; ?> hari</strong>.
                            <?php endif; ?>
                        </p>
                    </div>
                    <form action="prosesedit_peminjaman.php" method="post">
                        <input type="hidden" name="id_peminjaman" value="<?php echo (int) $peminjaman[
                            "id_peminjaman"
                        ]; ?>">
                        <div class="form-grid">
                            <div class="form-group full">
                                <label for="id_user">Anggota <span class="required">*</span></label>
                                <select name="id_user" id="id_user" class="form-select" required>
                                    <?php if ($anggota_result): ?>
                                        <?php while (
                                            $anggota = mysqli_fetch_assoc(
                                                $anggota_result,
                                            )
                                        ): ?>
                                            <option value="<?php echo (int) $anggota[
                                                "id_user"
                                            ]; ?>" <?php echo (int) $anggota[
    "id_user"
] === (int) $peminjaman["id_user"]
    ? "selected"
    : ""; ?>><?php echo e($anggota["nama"]); ?> (@<?php echo e(
     $anggota["username"],
 ); ?>)</option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group full">
                                <label for="id_buku">Buku <span class="required">*</span></label>
                                <select name="id_buku" id="id_buku" class="form-select" required>
                                    <?php if ($buku_result): ?>
                                        <?php while (
                                            $buku = mysqli_fetch_assoc(
                                                $buku_result,
                                            )
                                        ): ?>
                                            <?php $stokLabel = array_key_exists(
                                                "stok",
                                                $buku,
                                            )
                                                ? " | Stok: " .
                                                    (int) $buku["stok"]
                                                : ""; ?>
                                            <option value="<?php echo (int) $buku[
                                                "id_buku"
                                            ]; ?>" <?php echo (int) $buku[
    "id_buku"
] === (int) $peminjaman["id_buku"]
    ? "selected"
    : ""; ?>><?php echo e($buku["judul"]); ?> - <?php
 echo e($buku["penulis"]);
 echo e($stokLabel);
 ?></option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                                <div class="helper-text">Jika buku diganti saat transaksi masih berstatus dipinjam, stok lama dan stok baru akan disesuaikan otomatis.</div>
                            </div>
                            <div class="form-group">
                                <label for="tanggal_peminjaman">Tanggal Peminjaman <span class="required">*</span></label>
                                <input type="date" name="tanggal_peminjaman" id="tanggal_peminjaman" class="form-control" value="<?php echo e(
                                    $peminjaman["tanggal_peminjaman"],
                                ); ?>" min="<?php echo e(
    $min_pinjam,
); ?>" max="<?php echo e($max_pinjam); ?>" required>
                                <div class="helper-text">Tanggal pinjam hanya boleh hari ini atau besok.</div>
                            </div>
                            <div class="form-group">
                                <label for="tanggal_pengembalian_preview">Tenggat Pengembalian</label>
                                <input type="date" id="tanggal_pengembalian_preview" class="form-control" value="<?php echo e(
                                    $peminjaman["tanggal_pengembalian"],
                                ); ?>" readonly>
                                <div class="helper-text">Tenggat akan dihitung ulang otomatis berdasarkan tanggal pinjam.</div>
                            </div>
                            <div class="form-group full">
                                <label>Status Transaksi</label>
                                <div class="status-switch">
                                    <label class="status-option"><input type="radio" name="status_peminjaman" value="dipinjam" <?php echo $peminjaman[
                                        "status_peminjaman"
                                    ] === "dipinjam"
                                        ? "checked"
                                        : ""; ?>><strong>Dipinjam</strong><br><span class="helper-text">Gunakan untuk transaksi aktif yang masih berjalan.</span></label>
                                    <label class="status-option"><input type="radio" name="status_peminjaman" value="dikembalikan" <?php echo $peminjaman[
                                        "status_peminjaman"
                                    ] === "dikembalikan"
                                        ? "checked"
                                        : ""; ?>><strong>Dikembalikan</strong><br><span class="helper-text">Gunakan bila transaksi sudah selesai atau admin ingin menutup pinjaman.</span></label>
                                </div>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-save"><i class="fas fa-save"></i> Simpan Perubahan</button>
                            <a href="daftarpeminjaman_admin.php" class="btn-cancel">Batal</a>
                        </div>
                    </form>
                </div>
                <div class="summary-card">
                    <h3>Ringkasan Saat Ini</h3>
                    <div class="summary-list">
                        <div class="summary-item"><strong>Anggota</strong><span><?php echo e(
                            $peminjaman["nama_anggota"],
                        ); ?> (@<?php echo e(
     $peminjaman["username"],
 ); ?>)</span></div>
                        <div class="summary-item"><strong>Buku</strong><span><?php echo e(
                            $peminjaman["judul"],
                        ); ?> oleh <?php echo e(
     $peminjaman["penulis"],
 ); ?></span></div>
                        <div class="summary-item"><strong>Tanggal Pinjam</strong><span><?php echo format_date_id(
                            $peminjaman["tanggal_peminjaman"],
                        ); ?></span></div>
                        <div class="summary-item"><strong>Tenggat Kembali</strong><span><?php echo format_date_id(
                            $peminjaman["tanggal_pengembalian"],
                        ); ?></span></div>
                        <div class="summary-item"><strong>Catatan Sistem</strong><span><?php echo $is_late
                            ? "Transaksi ini melewati tenggat 7 hari dan ditandai terlambat di daftar admin."
                            : "Transaksi masih dalam rentang tenggat normal sistem."; ?></span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        const tanggalPinjamInput = document.getElementById('tanggal_peminjaman');
        const tanggalKembaliPreview = document.getElementById('tanggal_pengembalian_preview');

        function updateDuePreview() {
            if (!tanggalPinjamInput.value) {
                tanggalKembaliPreview.value = '';
                return;
            }

            const selected = new Date(tanggalPinjamInput.value + 'T00:00:00');
            selected.setDate(selected.getDate() + 7);
            const year = selected.getFullYear();
            const month = String(selected.getMonth() + 1).padStart(2, '0');
            const day = String(selected.getDate()).padStart(2, '0');
            tanggalKembaliPreview.value = `${year}-${month}-${day}`;
        }

        tanggalPinjamInput.addEventListener('change', updateDuePreview);
        updateDuePreview();
    </script>
</body>
</html>





