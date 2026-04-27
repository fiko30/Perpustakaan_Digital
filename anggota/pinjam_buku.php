<?php
// Halaman detail buku sebelum proses pinjam.
require_once __DIR__ . "/_anggota_template.php";

anggota_require_login();
$anggota = anggota_current_user();
if (!$anggota) {
    session_destroy();
    anggota_redirect("../index.php?pesan=gagal");
}

$overdueWarning = anggota_has_overdue_in_range((int) $anggota["id_user"], 1, 2);
$lateViolation = anggota_has_overdue_in_range((int) $anggota["id_user"], 3);
if ($overdueWarning) {
    anggota_notify_admin_overdue_warning(
        (int) $anggota["id_user"],
        $anggota["nama"],
        (int) $overdueWarning["id_peminjaman"],
        (int) $overdueWarning["hari_terlambat"],
    );
}

$borrowPause = penalty_has_active_borrow_suspend((int) $anggota["id_user"]);

$idBuku = (int) ($_GET["id"] ?? 0);
if ($idBuku <= 0) {
    anggota_redirect("daftar_buku.php?pesan=request_invalid");
}

$hasStokColumn = anggota_has_stok_column();
$stokSelect = $hasStokColumn ? ", b.stok" : "";
// Ambil detail buku lengkap berdasarkan id.
$stmtBuku = anggota_stmt(
    "SELECT b.id_buku, b.judul, b.penulis, b.penerbit, b.tahun_terbit, b.deskripsi, b.cover$stokSelect, k.nama_kategori
     FROM buku b
     LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
     WHERE b.id_buku = ?
     LIMIT 1",
    "i",
    [$idBuku],
);
$resultBuku = mysqli_stmt_get_result($stmtBuku);
$buku = $resultBuku ? mysqli_fetch_assoc($resultBuku) : null;
mysqli_stmt_close($stmtBuku);

if (!$buku) {
    anggota_redirect("daftar_buku.php?pesan=request_invalid");
}

$stok = $hasStokColumn ? (int) $buku["stok"] : 1;
$isOut = $hasStokColumn ? $stok <= 0 : false;

// Cek apakah buku ini sudah sedang dipinjam oleh user ini.
$stmtLoan = anggota_stmt(
    "SELECT id_peminjaman FROM peminjaman WHERE id_user = ? AND id_buku = ? AND status_peminjaman = 'dipinjam' LIMIT 1",
    "ii",
    [(int) $anggota["id_user"], $idBuku],
);
$resultLoan = mysqli_stmt_get_result($stmtLoan);
$alreadyLoaned = $resultLoan && mysqli_num_rows($resultLoan) > 0;
mysqli_stmt_close($stmtLoan);

$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));
$coverName = trim((string) ($buku["cover"] ?? ""));
$coverPath =
    "../assets/buku/" . ($coverName !== "" ? $coverName : "default-book.jpg");
$deskripsi = trim((string) ($buku["deskripsi"] ?? ""));
if ($deskripsi === "") {
    $deskripsi = "Tidak ada deskripsi untuk buku ini.";
}

$flash = $_GET["pesan"] ?? "";
$alerts = [
    "stok_habis" => ["error", "Stok buku sedang habis, belum bisa dipinjam."],
    "sudah_pinjam" => ["error", "Buku ini masih Anda pinjam."],
    "limit_pinjam" => ["error", "Maksimal 3 buku sedang dipinjam."],
    "pinjam_gagal" => ["error", "Peminjaman gagal diproses."],
    "request_invalid" => [
        "error",
        "Permintaan tidak valid. Pilih tanggal pinjam hari ini atau besok.",
    ],
];

$pageCss = <<<'CSS'
.detail-layout {
    display: grid;
    grid-template-columns: minmax(280px, 360px) 1fr;
    gap: 22px;
}
.cover-box {
    background: #fff;
    border: 1px solid var(--border-soft);
    border-radius: 16px;
    box-shadow: var(--shadow-soft);
    padding: 14px;
}
.cover-box img {
    width: 100%;
    height: 520px;
    object-fit: contain;
    background: #fff;
    border-radius: 12px;
}
.info-box {
    background: #fff;
    border: 1px solid var(--border-soft);
    border-radius: 16px;
    box-shadow: var(--shadow-soft);
    padding: 20px;
    display: grid;
    gap: 14px;
}
.book-title {
    font-size: 36px;
    line-height: 1.18;
    color: #1f3960;
    margin: 0;
}
.meta-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(200px, 1fr));
    gap: 10px;
}
.meta-item {
    background: #f7fbff;
    border: 1px solid #dce9f8;
    border-radius: 10px;
    padding: 10px;
    color: #446183;
    font-size: 14px;
}
.desc-box {
    background: #f9fcff;
    border: 1px solid #dce9f8;
    border-left: 4px solid var(--primary);
    border-radius: 10px;
    padding: 12px;
    line-height: 1.6;
    color: #496685;
}
.pinjam-card {
    background: #fff;
    border: 1px solid var(--border-soft);
    border-radius: 16px;
    box-shadow: var(--shadow-soft);
    padding: 16px;
}
.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
@media (max-width: 980px) {
    .detail-layout { grid-template-columns: 1fr; }
    .cover-box img { height: 420px; }
    .book-title { font-size: 28px; }
    .meta-grid { grid-template-columns: 1fr; }
}
.alert.warning {
    display: flex;
    gap: 10px;
    align-items: center;
    border-radius: 10px;
    border: 1px solid #f1c40f;
    background: #fff9e6;
    color: #8a6d0f;
    padding: 12px 14px;
    margin-bottom: 12px;
    box-shadow: 0 12px 20px rgba(241, 196, 15, 0.08);
}
CSS;

anggota_page_start("Info & Pinjam Buku", "buku", $anggota, $pageCss);
?>

<div class="hero-banner">
    <h2><i class="fas fa-circle-info"></i> Info Buku Lengkap</h2>
    <p>Periksa detail buku terlebih dahulu, lalu pilih tanggal pinjam (hari ini atau besok).</p>
</div>

<?php if ($borrowPause): ?>
    <div class="alert warning">
        <i class="fas fa-ban"></i>
        <div>
            Karena keterlambatan sebelumnya, kamu tidak boleh meminjam buku hari ini sebagai hukuman. Silakan coba lagi besok setelah masa suspensi berakhir.
        </div>
    </div>
<?php endif; ?>

<?php if (isset($alerts[$flash])): ?>
    <div class="alert <?php echo $alerts[$flash][0]; ?>"><?php echo app_e(
    $alerts[$flash][1],
); ?></div>
<?php endif; ?>

<div class="detail-layout">
    <div class="cover-box">
        <img src="<?php echo app_e($coverPath); ?>" alt="Cover <?php echo app_e(
    $buku["judul"],
); ?>" onerror="this.onerror=null;this.src='../assets/background.jpg';">
    </div>

    <div class="info-box">
        <h3 class="book-title"><?php echo app_e($buku["judul"]); ?></h3>

        <div class="meta-grid">
            <div class="meta-item"><strong><i class="fas fa-user-pen"></i> Penulis:</strong> <?php echo app_e(
                $buku["penulis"],
            ); ?></div>
            <div class="meta-item"><strong><i class="fas fa-building"></i> Penerbit:</strong> <?php echo app_e(
                (string) ($buku["penerbit"] ?? "-"),
            ); ?></div>
            <div class="meta-item"><strong><i class="fas fa-calendar-days"></i> Tahun Terbit:</strong> <?php echo app_e(
                (string) ($buku["tahun_terbit"] ?? "-"),
            ); ?></div>
            <div class="meta-item"><strong><i class="fas fa-tag"></i> Kategori:</strong> <?php echo app_e(
                $buku["nama_kategori"] ?: "-",
            ); ?></div>
            <?php if ($hasStokColumn): ?>
                <div class="meta-item"><strong><i class="fas fa-box"></i> Stok:</strong> <?php echo $stok; ?></div>
            <?php endif; ?>
            <div class="meta-item"><strong><i class="fas fa-fingerprint"></i> ID Buku:</strong> <?php echo (int) $buku[
                "id_buku"
            ]; ?></div>
        </div>

        <div class="desc-box">
            <strong><i class="fas fa-align-left"></i> Deskripsi Buku</strong><br>
            <?php echo nl2br(app_e($deskripsi)); ?>
        </div>
    </div>
</div>

<div class="pinjam-card" style="margin-top:18px;">
    <h3><i class="fas fa-hand-holding"></i> Pinjam Buku Ini</h3>
    <?php if ($alreadyLoaned): ?>
        <div class="alert error">Buku ini masih Anda pinjam. Kembalikan dulu sebelum meminjam lagi.</div>
        <div class="actions">
            <a href="riwayat_pinjam.php?status=dipinjam" class="btn btn-ghost"><i class="fas fa-clock"></i> Lihat Pinjaman Aktif</a>
            <a href="daftar_buku.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Buku</a>
        </div>
    <?php elseif ($isOut): ?>
        <div class="alert error">Stok buku sedang habis, belum bisa dipinjam.</div>
        <div class="actions">
            <a href="daftar_buku.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Buku</a>
        </div>
    <?php elseif ($overdueWarning): ?>
        <div class="alert warning">
            <i class="fas fa-triangle-exclamation"></i>
            Anda terlambat mengembalikan buku selama <?php echo (int) $overdueWarning[
                "hari_terlambat"
            ]; ?> hari, jadi Anda tidak dapat meminjam baru sampai semua pinjaman kembali.
        </div>
        <div class="actions">
            <a href="riwayat_pinjam.php?status=terlambat" class="btn btn-ghost"><i class="fas fa-clock"></i> Lihat Keterlambatan</a>
        </div>
    <?php elseif ($lateViolation): ?>
        <div class="alert warning">
            <i class="fas fa-triangle-exclamation"></i>
            Anda terlambat mengembalikan buku selama <?php echo (int) $lateViolation[
                "hari_terlambat"
            ]; ?> hari. Anda tidak dapat meminjam buku baru sampai pelanggaran ini diselesaikan.
        </div>
        <div class="actions">
            <a href="riwayat_pinjam.php?status=terlambat" class="btn btn-ghost"><i class="fas fa-clock"></i> Lihat Keterlambatan</a>
        </div>
    <?php elseif ($borrowPause): ?>
        <div class="alert warning">
            <i class="fas fa-ban"></i> Kamu harus menunggu sampai besok untuk meminjam lagi sebagai hukuman keterlambatan sebelumnya.
        </div>
        <div class="actions">
            <a href="riwayat_pinjam.php?status=terlambat" class="btn btn-ghost"><i class="fas fa-clock"></i> Lihat Riwayat</a>
        </div>
    <?php else: ?>
        <form method="POST" action="proses_pinjam.php" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?php echo app_e(
                app_csrf_token(),
            ); ?>">
            <input type="hidden" name="id_buku" value="<?php echo (int) $buku[
                "id_buku"
            ]; ?>">
            <input type="hidden" name="return_to" value="pinjam_buku.php?id=<?php echo (int) $buku[
                "id_buku"
            ]; ?>">
            <div>
                <label for="tanggal_peminjaman"><i class="fas fa-calendar-check"></i> Tanggal Pinjam</label>
                <select name="tanggal_peminjaman" id="tanggal_peminjaman" required>
                    <option value="<?php echo app_e(
                        $today,
                    ); ?>">Hari Ini (<?php echo app_e(
    anggota_format_date($today),
); ?>)</option>
                    <option value="<?php echo app_e(
                        $tomorrow,
                    ); ?>">Besok (<?php echo app_e(
    anggota_format_date($tomorrow),
); ?>)</option>
                </select>
            </div>
            <div>
                <label>&nbsp;</label>
                <div class="actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Konfirmasi Pinjam Buku</button>
                    <a href="daftar_buku.php" class="btn btn-ghost"><i class="fas fa-ban"></i> Batal</a>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php anggota_page_end();
