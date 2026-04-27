<?php
// Halaman riwayat peminjaman + aksi pengembalian cepat.
require_once __DIR__ . "/_anggota_template.php";

anggota_require_login();
$anggota = anggota_current_user();
if (!$anggota) {
    session_destroy();
    anggota_redirect("../index.php?pesan=gagal");
}

$status = $_GET["status"] ?? "semua";
$allowed = ["semua", "dipinjam", "dikembalikan", "terlambat"];
if (!in_array($status, $allowed, true)) {
    $status = "semua";
}

$where = ["p.id_user = ?"];
$whereTypes = "i";
$whereParams = [(int) $anggota["id_user"]];
$today = date("Y-m-d");

// Filter query berdasarkan status yang dipilih user.
if ($status === "dipinjam") {
    $where[] = "p.status_peminjaman = 'dipinjam'";
} elseif ($status === "dikembalikan") {
    $where[] = "p.status_peminjaman = 'dikembalikan'";
} elseif ($status === "terlambat") {
    $where[] =
        "p.status_peminjaman = 'dipinjam' AND p.tanggal_pengembalian < ?";
    $whereTypes .= "s";
    $whereParams[] = $today;
}

$sql =
    "SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.status_peminjaman,
               b.judul, b.penulis,
               CASE WHEN p.status_peminjaman = 'dipinjam' AND p.tanggal_pengembalian < ?
                    THEN DATEDIFF(?, p.tanggal_pengembalian) ELSE 0 END AS hari_terlambat
        FROM peminjaman p
        JOIN buku b ON b.id_buku = p.id_buku
        WHERE " .
    implode(" AND ", $where) .
    "
        ORDER BY
            CASE
                WHEN p.status_peminjaman = 'dipinjam' AND p.tanggal_pengembalian < ? THEN 0
                WHEN p.status_peminjaman = 'dipinjam' THEN 1
                ELSE 2
            END,
            p.tanggal_peminjaman DESC,
            p.id_peminjaman DESC";

$types = "ss" . $whereTypes . "s";
$params = array_merge([$today, $today], $whereParams, [$today]);

// Jalankan query riwayat sesuai filter.
$stmt = anggota_stmt($sql, $types, $params);
$result = mysqli_stmt_get_result($stmt);

$flash = $_GET["pesan"] ?? "";
$alerts = [
    "kembali_berhasil" => [
        "success",
        "Buku berhasil dikembalikan. Anda tidak perlu menunggu 7 hari untuk mengembalikan.",
    ],
    "kembali_terlambat" => [
        "success",
        "Buku berhasil dikembalikan. Karena pengembalian terlambat, Anda baru bisa meminjam lagi besok.",
    ],
    "kembali_gagal" => ["error", "Pengembalian gagal diproses. Coba lagi."],
    "sudah_kembali" => ["error", "Transaksi ini sudah berstatus dikembalikan."],
    "tidak_ditemukan" => ["error", "Data peminjaman tidak ditemukan."],
    "request_invalid" => ["error", "Permintaan tidak valid."],
];

$pageCss = <<<'CSS'
.filter-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}
.status-late {
    background: #fff1f2;
    color: #b42318;
}
.action-cell {
    white-space: nowrap;
}
.quick-return-form {
    display: inline;
}
CSS;

anggota_page_start("Riwayat Pinjam", "riwayat", $anggota, $pageCss);
?>

<div class="hero-banner">
    <h2><i class="fas fa-clock-rotate-left"></i> Riwayat Peminjaman</h2>
    <p>Anda bisa mengembalikan buku kapan pun saat status masih dipinjam, tanpa harus menunggu 7 hari.</p>
</div>

<?php if (isset($alerts[$flash])): ?>
    <div class="alert <?php echo $alerts[$flash][0]; ?>"><?php echo app_e(
    $alerts[$flash][1],
); ?></div>
<?php endif; ?>

<div class="card">
    <form method="GET" class="form-grid">
        <div>
            <label for="status"><i class="fas fa-filter"></i> Filter Status</label>
            <select name="status" id="status">
                <option value="semua" <?php echo $status === "semua"
                    ? "selected"
                    : ""; ?>>Semua</option>
                <option value="dipinjam" <?php echo $status === "dipinjam"
                    ? "selected"
                    : ""; ?>>Dipinjam</option>
                <option value="dikembalikan" <?php echo $status ===
                "dikembalikan"
                    ? "selected"
                    : ""; ?>>Dikembalikan</option>
                <option value="terlambat" <?php echo $status === "terlambat"
                    ? "selected"
                    : ""; ?>>Terlambat</option>
            </select>
        </div>
        <div>
            <label>&nbsp;</label>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-sliders"></i> Terapkan</button>
                <a href="riwayat_pinjam.php" class="btn btn-ghost"><i class="fas fa-rotate-left"></i> Atur Ulang</a>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Judul Buku</th>
                    <th>Penulis</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tenggat Kembali</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <?php $no = 1; ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php $isLate =
                            $row["status_peminjaman"] === "dipinjam" &&
                            (int) $row["hari_terlambat"] > 0; ?>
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
                                <?php if ($isLate): ?>
                                    <span class="badge status-late">Terlambat <?php echo (int) $row[
                                        "hari_terlambat"
                                    ]; ?> hari</span>
                                <?php elseif (
                                    $row["status_peminjaman"] === "dipinjam"
                                ): ?>
                                    <span class="badge pinjam">Dipinjam</span>
                                <?php else: ?>
                                    <span class="badge kembali">Dikembalikan</span>
                                <?php endif; ?>
                            </td>
                            <td class="action-cell">
                                <?php if (
                                    $row["status_peminjaman"] === "dipinjam"
                                ): ?>
                                    <form method="POST" action="proses_kembalikan.php" class="quick-return-form" onsubmit="return confirm('Kembalikan buku ini sekarang?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo app_e(
                                            app_csrf_token(),
                                        ); ?>">
                                        <input type="hidden" name="id_peminjaman" value="<?php echo (int) $row[
                                            "id_peminjaman"
                                        ]; ?>">
                                        <button type="submit" class="btn btn-danger"><i class="fas fa-rotate-left"></i> Kembalikan</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted"><i class="fas fa-circle-check"></i> Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">Belum ada riwayat peminjaman.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
mysqli_stmt_close($stmt);
anggota_page_end();

