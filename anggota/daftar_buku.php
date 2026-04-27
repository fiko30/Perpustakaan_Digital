<?php
// Halaman katalog buku anggota.
require_once __DIR__ . "/_anggota_template.php";

anggota_require_login();
$anggota = anggota_current_user();
if (!$anggota) {
    session_destroy();
    anggota_redirect("../index.php?pesan=gagal");
}

$search = trim($_GET["search"] ?? "");
$kategori = (int) ($_GET["kategori"] ?? 0);
$overdueWarning = anggota_has_overdue_in_range((int) $anggota["id_user"], 1, 2);
$lateViolation = anggota_has_overdue_in_range((int) $anggota["id_user"], 3);
$borrowPause = penalty_has_active_borrow_suspend((int) $anggota["id_user"]);
if ($overdueWarning) {
    anggota_notify_admin_overdue_warning(
        (int) $anggota["id_user"],
        $anggota["nama"],
        (int) $overdueWarning["id_peminjaman"],
        (int) $overdueWarning["hari_terlambat"],
    );
}

$hasStokColumn = anggota_has_stok_column();
$where = [];
$types = "";
$params = [];

if ($search !== "") {
    $where[] =
        "(b.judul LIKE ? OR b.penulis LIKE ? OR b.penerbit LIKE ? OR b.deskripsi LIKE ?)";
    $keyword = "%" . $search . "%";
    $types .= "ssss";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($kategori > 0) {
    $stmtKatInfo = anggota_stmt(
        "SELECT id_kategori_parent FROM kategori WHERE id_kategori = ? LIMIT 1",
        "i",
        [$kategori],
    );
    $resultKatInfo = mysqli_stmt_get_result($stmtKatInfo);
    $katInfo = $resultKatInfo ? mysqli_fetch_assoc($resultKatInfo) : null;
    mysqli_stmt_close($stmtKatInfo);

    if ($katInfo) {
        if (empty($katInfo["id_kategori_parent"])) {
            $subIds = [(int) $kategori];
            $stmtSub = anggota_stmt(
                "SELECT id_kategori FROM kategori WHERE id_kategori_parent = ?",
                "i",
                [$kategori],
            );
            $resultSub = mysqli_stmt_get_result($stmtSub);
            if ($resultSub) {
                while ($sub = mysqli_fetch_assoc($resultSub)) {
                    $subIds[] = (int) $sub["id_kategori"];
                }
            }
            mysqli_stmt_close($stmtSub);

            $placeholders = implode(",", array_fill(0, count($subIds), "?"));
            $where[] = "b.id_kategori IN ($placeholders)";
            $types .= str_repeat("i", count($subIds));
            foreach ($subIds as $idKat) {
                $params[] = $idKat;
            }
        } else {
            $where[] = "b.id_kategori = ?";
            $types .= "i";
            $params[] = $kategori;
        }
    }
}

$stokSelect = $hasStokColumn ? ", b.stok" : "";
$sqlBuku =
    "SELECT b.id_buku, b.judul, b.penulis, b.penerbit, b.tahun_terbit, b.deskripsi, b.cover" .
    $stokSelect .
    ", k.nama_kategori" .
    " FROM buku b" .
    " LEFT JOIN kategori k ON k.id_kategori = b.id_kategori";

if (!empty($where)) {
    $sqlBuku .= " WHERE " . implode(" AND ", $where);
}
$sqlBuku .= " ORDER BY b.judul ASC";

$stmtBuku = anggota_stmt($sqlBuku, $types, $params);
$resultBuku = mysqli_stmt_get_result($stmtBuku);

$stmtKategori = anggota_stmt(
    "SELECT id_kategori, id_kategori_parent, nama_kategori FROM kategori WHERE status = 'active' ORDER BY id_kategori_parent ASC, nama_kategori ASC",
);
$resultKategori = mysqli_stmt_get_result($stmtKategori);
$kategoriRows = [];
if ($resultKategori) {
    while ($rowKat = mysqli_fetch_assoc($resultKategori)) {
        $kategoriRows[] = $rowKat;
    }
}

$stmtLoan = anggota_stmt(
    "SELECT id_buku FROM peminjaman WHERE id_user = ? AND status_peminjaman = 'dipinjam'",
    "i",
    [(int) $anggota["id_user"]],
);
$resultLoan = mysqli_stmt_get_result($stmtLoan);
$loanedBookIds = [];
if ($resultLoan) {
    while ($loanRow = mysqli_fetch_assoc($resultLoan)) {
        $loanedBookIds[(int) $loanRow["id_buku"]] = true;
    }
}
mysqli_stmt_close($stmtLoan);

$flash = $_GET["pesan"] ?? "";
$alerts = [
    "pinjam_berhasil" => ["success", "Peminjaman berhasil dibuat."],
    "stok_habis" => ["error", "Buku sedang tidak tersedia."],
    "sudah_pinjam" => [
        "error",
        "Buku ini masih Anda pinjam. Kembalikan dulu sebelum meminjam lagi.",
    ],
    "limit_pinjam" => ["error", "Maksimal 3 buku sedang dipinjam."],
    "pinjam_gagal" => ["error", "Peminjaman gagal diproses. Coba lagi."],
    "request_invalid" => ["error", "Permintaan tidak valid."],
    "terlambat_kembalikan" => [
        "error",
        "Terdapat buku yang terlambat 1-2 hari. Kembalikan dahulu untuk meminjam lagi.",
    ],
    "terlambat_berat" => [
        "error",
        "Terdapat buku yang terlambat 3 hari atau lebih. Selesaikan pelanggaran ini terlebih dahulu.",
    ],
];

$pageCss = <<<'CSS'
.filter-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}
.book-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
    gap: 20px;
}
.book-card {
    background: #fff;
    border: 1px solid var(--border-soft);
    border-radius: 16px;
    box-shadow: var(--shadow-soft);
    overflow: hidden;
    transition: transform 0.22s ease, box-shadow 0.22s ease;
}
.book-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 14px 30px rgba(20, 38, 69, 0.16);
}
.book-cover-wrap {
    width: 100%;
    height: 360px;
    background: #fff;
    border-bottom: 1px solid #e8eef7;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 14px;
}
.book-cover {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.book-body {
    padding: 16px;
    display: grid;
    gap: 10px;
}
.book-title {
    margin: 0;
    font-size: 23px;
    line-height: 1.18;
    color: #213a5a;
}
.book-meta {
    display: grid;
    gap: 5px;
    color: #5e7594;
    font-size: 13px;
}
.book-desc {
    color: #4f6888;
    line-height: 1.5;
    font-size: 13px;
    min-height: 72px;
}
.action-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
}
.book-empty {
    text-align: center;
    padding: 30px 20px;
    color: #6d7f97;
    border: 1px dashed #cddcf0;
    border-radius: 12px;
    background: #f8fbff;
}
.alert.warning {
    display: flex;
    align-items: center;
    gap: 10px;
    border-radius: 12px;
    border: 1px solid #f1c40f;
    background: #fff9e6;
    color: #8a6d0f;
    padding: 12px 16px;
    margin-bottom: 18px;
    box-shadow: 0 10px 25px rgba(241, 196, 15, 0.1);
}
.alert.warning i {
    font-size: 20px;
}
@media (max-width: 900px) {
    .book-cover-wrap { height: 300px; }
}
CSS;

anggota_page_start("Daftar Buku", "buku", $anggota, $pageCss);
?>

<div class="hero-banner">
    <h2><i class="fas fa-book-open"></i> Daftar Buku</h2>
    <p>Klik <strong>Pinjam Buku</strong> untuk melihat detail lengkap sebelum meminjam dan pilih tanggal pinjam hari ini atau besok.</p>
</div>

<?php if ($borrowPause): ?>
    <div class="alert warning">
        <i class="fas fa-ban"></i>
        <div>
            Sebagai bentuk hukuman keterlambatan, Anda tidak dapat meminjam buku hari ini. Silakan coba lagi besok setelah semua keterlambatan selesai.
        </div>
    </div>
<?php endif; ?>

<?php if ($overdueWarning): ?>
    <div class="alert warning">
        <i class="fas fa-triangle-exclamation"></i>
        <div>
            Anda terlambat mengembalikan buku selama <?php echo (int) $overdueWarning[
                "hari_terlambat"
            ]; ?> hari. Mohon kembalikan sebelum meminjam buku baru.
        </div>
    </div>
<?php endif; ?>

<?php if ($lateViolation): ?>
    <div class="alert warning">
        <i class="fas fa-triangle-exclamation"></i>
        <div>
            Anda memiliki keterlambatan <?php echo (int) $lateViolation[
                "hari_terlambat"
            ]; ?> hari. Anda tidak dapat meminjam buku baru sampai pelanggaran ini diselesaikan.
        </div>
    </div>
<?php endif; ?>

<?php if (isset($alerts[$flash])): ?>
    <div class="alert <?php echo $alerts[$flash][0]; ?>">
        <?php echo app_e($alerts[$flash][1]); ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="GET" class="form-grid">
        <div>
            <label for="search"><i class="fas fa-magnifying-glass"></i> Cari Buku</label>
            <input type="text" id="search" name="search" value="<?php echo app_e(
                $search,
            ); ?>" placeholder="Judul, penulis, penerbit, atau deskripsi">
        </div>
        <div>
            <label for="kategori"><i class="fas fa-tags"></i> Kategori</label>
            <select id="kategori" name="kategori">
                <option value="0">Semua Kategori</option>
                <?php
                $parentKategori = [];
                $subKategori = [];
                foreach ($kategoriRows as $kat) {
                    if (empty($kat["id_kategori_parent"])) {
                        $parentKategori[(int) $kat["id_kategori"]] = $kat;
                    } else {
                        $subKategori[(int) $kat["id_kategori_parent"]][] = $kat;
                    }
                }

                foreach ($parentKategori as $parentId => $parent) {
                    $isSelected =
                        (int) $parent["id_kategori"] === $kategori
                            ? "selected"
                            : "";
                    echo '<option value="' .
                        (int) $parent["id_kategori"] .
                        '" ' .
                        $isSelected .
                        ">📁 " .
                        app_e($parent["nama_kategori"]) .
                        "</option>";
                    if (isset($subKategori[$parentId])) {
                        foreach ($subKategori[$parentId] as $sub) {
                            $isSelectedSub =
                                (int) $sub["id_kategori"] === $kategori
                                    ? "selected"
                                    : "";
                            echo '<option value="' .
                                (int) $sub["id_kategori"] .
                                '" ' .
                                $isSelectedSub .
                                ">├─ " .
                                app_e($sub["nama_kategori"]) .
                                "</option>";
                        }
                    }
                }
                ?>
            </select>
        </div>
        <div class="full filter-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Terapkan Filter</button>
            <a href="daftar_buku.php" class="btn btn-ghost"><i class="fas fa-rotate-left"></i> Atur Ulang</a>
        </div>
    </form>
</div>

<div class="card">
    <?php if ($resultBuku && mysqli_num_rows($resultBuku) > 0): ?>
        <div class="book-grid">
            <?php while ($row = mysqli_fetch_assoc($resultBuku)): ?>
                <?php
                $idBuku = (int) $row["id_buku"];
                $stok = array_key_exists("stok", $row) ? (int) $row["stok"] : 1;
                $isOut = $hasStokColumn ? $stok <= 0 : false;
                $alreadyLoaned = isset($loanedBookIds[$idBuku]);
                $coverName = trim((string) ($row["cover"] ?? ""));
                $coverPath =
                    "../assets/buku/" .
                    ($coverName !== "" ? $coverName : "default-book.jpg");
                $desc = trim((string) ($row["deskripsi"] ?? ""));
                if ($desc === "") {
                    $desc = "Tidak ada deskripsi buku.";
                }
                $shortDesc =
                    strlen($desc) > 220 ? substr($desc, 0, 220) . "..." : $desc;
                ?>
                <div class="book-card">
                    <div class="book-cover-wrap">
                        <img
                            src="<?php echo app_e($coverPath); ?>"
                            alt="Cover <?php echo app_e($row["judul"]); ?>"
                            class="book-cover"
                            onerror="this.onerror=null;this.src='../assets/background.jpg';"
                        >
                    </div>
                    <div class="book-body">
                        <h3 class="book-title"><?php echo app_e(
                            $row["judul"],
                        ); ?></h3>
                        <div class="book-meta">
                            <span><i class="fas fa-user-pen"></i> <strong>Penulis:</strong> <?php echo app_e(
                                $row["penulis"],
                            ); ?></span>
                            <span><i class="fas fa-building"></i> <strong>Penerbit:</strong> <?php echo app_e(
                                (string) ($row["penerbit"] ?? "-"),
                            ); ?></span>
                            <span><i class="fas fa-calendar-days"></i> <strong>Tahun Terbit:</strong> <?php echo app_e(
                                (string) ($row["tahun_terbit"] ?? "-"),
                            ); ?></span>
                            <span><i class="fas fa-tag"></i> <strong>Kategori:</strong> <?php echo app_e(
                                $row["nama_kategori"] ?: "-",
                            ); ?></span>
                        </div>
                        <div class="book-desc"><strong>Deskripsi:</strong> <?php echo app_e(
                            $shortDesc,
                        ); ?></div>

                        <div class="action-row">
                            <?php if ($hasStokColumn): ?>
                                <?php if ($isOut): ?>
                                    <span class="badge habis">Stok Habis</span>
                                <?php else: ?>
                                    <span class="badge tersedia"><?php echo $stok; ?> tersedia</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge tersedia">Tersedia</span>
                            <?php endif; ?>

                            <?php if ($alreadyLoaned): ?>
                                <span class="badge pinjam"><i class="fas fa-clock"></i> Sedang dipinjam</span>
                            <?php elseif ($isOut): ?>
                                <span class="badge habis"><i class="fas fa-ban"></i> Tidak bisa pinjam</span>
                            <?php elseif ($lateViolation): ?>
                                <span class="badge habis"><i class="fas fa-triangle-exclamation"></i> Ada pelanggaran terlambat</span>
                            <?php else: ?>
                                <a href="pinjam_buku.php?id=<?php echo $idBuku; ?>" class="btn btn-primary"><i class="fas fa-hand-holding"></i> Pinjam Buku</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="book-empty">Tidak ada buku sesuai filter.</div>
    <?php endif; ?>
</div>

<?php
mysqli_stmt_close($stmtBuku);
mysqli_stmt_close($stmtKategori);
anggota_page_end();
