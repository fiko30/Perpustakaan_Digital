<?php
// Halaman utama dashboard anggota.
require_once __DIR__ . "/_anggota_template.php";

anggota_require_login();
$anggota = anggota_current_user();

if (!$anggota) {
    session_destroy();
    anggota_redirect("../index.php?pesan=gagal");
}

$_SESSION["nama"] = $anggota["nama"];

$stats = [
    "total" => 0,
    "dipinjam" => 0,
    "dikembalikan" => 0,
];

$stmtStats = anggota_stmt(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status_peminjaman = 'dipinjam' THEN 1 ELSE 0 END) AS dipinjam,
        SUM(CASE WHEN status_peminjaman = 'dikembalikan' THEN 1 ELSE 0 END) AS dikembalikan
     FROM peminjaman
     WHERE id_user = ?",
    "i",
    [(int) $anggota["id_user"]],
);
$resultStats = mysqli_stmt_get_result($stmtStats);
if ($resultStats) {
    $rowStats = mysqli_fetch_assoc($resultStats);
    if ($rowStats) {
        $stats["total"] = (int) ($rowStats["total"] ?? 0);
        $stats["dipinjam"] = (int) ($rowStats["dipinjam"] ?? 0);
        $stats["dikembalikan"] = (int) ($rowStats["dikembalikan"] ?? 0);
    }
}
mysqli_stmt_close($stmtStats);

$stmtRecent = anggota_stmt(
    'SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.status_peminjaman, b.judul, b.penulis
     FROM peminjaman p
     JOIN buku b ON b.id_buku = p.id_buku
     WHERE p.id_user = ?
     ORDER BY p.tanggal_peminjaman DESC, p.id_peminjaman DESC
     LIMIT 5',
    "i",
    [(int) $anggota["id_user"]],
);
$resultRecent = mysqli_stmt_get_result($stmtRecent);

$pageCss = <<<'CSS'
.stats-grid .card {
    background: linear-gradient(135deg, #edf5ff 0%, #dfefff 100%);
}
body.theme-female .stats-grid .card {
    background: linear-gradient(135deg, #ffedf8 0%, #ffe3f4 100%);
}
.stat-number {
    margin-top: 4px;
    font-size: 34px;
    font-weight: 800;
    color: #1f3d66;
}
body.theme-female .stat-number { color: #8d2f6d; }
.stats-grid .card h3 i { margin-right: 8px; }
CSS;

anggota_page_start("Beranda Anggota", "dashboard", $anggota, $pageCss);
?>

<div class="hero-banner">
    <h2><i class="fas fa-gauge-high"></i> Beranda Anggota</h2>
    <p>Halo <?php echo app_e(
        $anggota["nama"],
    ); ?>, selamat datang di Perpustakaan Digital.</p>
</div>

<div class="grid-2 stats-grid" style="grid-template-columns: repeat(3, minmax(180px, 1fr));">
    <div class="card">
        <h3><i class="fas fa-book-open"></i> Jumlah Dipinjam</h3>
        <p class="stat-number"><?php echo $stats["total"]; ?></p>
    </div>
    <div class="card">
        <h3><i class="fas fa-book-open-reader"></i> Sedang Dipinjam</h3>
        <p class="stat-number"><?php echo $stats["dipinjam"]; ?></p>
    </div>
    <div class="card">
        <h3><i class="fas fa-circle-check"></i> Sudah Dikembalikan</h3>
        <p class="stat-number"><?php echo $stats["dikembalikan"]; ?></p>
    </div>
</div>

<div class="card">
    <h3><i class="fas fa-id-card"></i> Ringkasan Profil</h3>
    <div class="grid-2">
        <div class="info-row"><strong><i class="fas fa-user"></i> Nama Lengkap</strong><br><?php echo app_e(
            $anggota["nama"],
        ); ?></div>
        <div class="info-row"><strong><i class="fas fa-user"></i> Username</strong><br><?php echo app_e(
            $anggota["username"],
        ); ?></div>
        <div class="info-row"><strong><i class="fas fa-envelope"></i> Email</strong><br><?php echo app_e(
            $anggota["email"],
        ); ?></div>
        <div class="info-row"><strong><i class="fas fa-venus-mars"></i> Jenis Kelamin</strong><br><?php echo app_e(
            $anggota["jenis_kelamin"] ?: "-",
        ); ?></div>
    </div>
</div>

<div class="card">
    <h3><i class="fas fa-clock-rotate-left"></i> Riwayat Terakhir</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Judul</th>
                    <th>Penulis</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tenggat</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (
                    $resultRecent &&
                    mysqli_num_rows($resultRecent) > 0
                ): ?>
                    <?php $no = 1; ?>
                    <?php while ($row = mysqli_fetch_assoc($resultRecent)): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo app_e($row["judul"]); ?></td>
                            <td><?php echo app_e($row["penulis"]); ?></td>
                            <td><?php echo app_e(
                                anggota_format_date($row["tanggal_peminjaman"]),
                            ); ?></td>
                            <td><?php echo app_e(
                                anggota_format_date(
                                    $row["tanggal_pengembalian"],
                                ),
                            ); ?></td>
                            <td>
                                <?php if (
                                    $row["status_peminjaman"] === "dipinjam"
                                ): ?>
                                    <span class="badge pinjam">Dipinjam</span>
                                <?php else: ?>
                                    <span class="badge kembali">Dikembalikan</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">Belum ada data peminjaman.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
mysqli_stmt_close($stmtRecent);
anggota_page_end();
