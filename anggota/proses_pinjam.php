<?php
// Proses menyimpan peminjaman buku dari sisi anggota.
require_once __DIR__ . "/_anggota_utils.php";

anggota_require_login();
app_require_post_and_csrf("daftar_buku.php?pesan=request_invalid");

$idUser = (int) ($_SESSION["id_user"] ?? 0);
$idBuku = (int) ($_POST["id_buku"] ?? 0);
$tanggalPinjam = trim($_POST["tanggal_peminjaman"] ?? "");
$returnTo = trim($_POST["return_to"] ?? "");
$redirectBase = "daftar_buku.php";

if (
    $returnTo !== "" &&
    preg_match('/^pinjam_buku\\.php\\?id=\\d+$/', $returnTo)
) {
    // Jika submit dari halaman detail buku, kembalikan ke halaman itu saat gagal.
    $redirectBase = $returnTo;
}

$withMessage = function ($msg) use ($redirectBase) {
    // Helper untuk kembali ke halaman asal dengan pesan tertentu.
    $sep = strpos($redirectBase, "?") !== false ? "&" : "?";
    anggota_redirect($redirectBase . $sep . "pesan=" . urlencode($msg));
};

if (
    $idUser <= 0 ||
    $idBuku <= 0 ||
    !anggota_is_allowed_loan_date($tanggalPinjam)
) {
    $withMessage("request_invalid");
}

$stmtActive = anggota_stmt(
    "SELECT COUNT(*) AS total FROM peminjaman WHERE id_user = ? AND status_peminjaman = 'dipinjam'",
    "i",
    [$idUser],
);
$resultActive = mysqli_stmt_get_result($stmtActive);
$activeCount = $resultActive
    ? (int) (mysqli_fetch_assoc($resultActive)["total"] ?? 0)
    : 0;
mysqli_stmt_close($stmtActive);

if ($activeCount >= 3) {
    // Batasi pinjaman aktif maksimal 3 buku.
    $withMessage("limit_pinjam");
}

$lateShort = anggota_has_overdue_in_range($idUser, 1, 2);
if ($lateShort) {
    // Tolak peminjaman baru jika masih ada telat ringan.
    $withMessage("terlambat_kembalikan");
}

$lateViolation = anggota_has_overdue_in_range($idUser, 3);
if ($lateViolation) {
    // Tolak peminjaman baru jika masih ada pelanggaran berat.
    $withMessage("terlambat_berat");
}

if (penalty_has_active_borrow_suspend($idUser)) {
    // Tolak peminjaman jika user masih terkena sanksi sampai besok.
    $withMessage("terlambat_kembalikan");
}
$stmtBookLoan = anggota_stmt(
    "SELECT id_peminjaman FROM peminjaman WHERE id_user = ? AND id_buku = ? AND status_peminjaman = 'dipinjam' LIMIT 1",
    "ii",
    [$idUser, $idBuku],
);
$resultBookLoan = mysqli_stmt_get_result($stmtBookLoan);
$alreadyLoaned = $resultBookLoan && mysqli_num_rows($resultBookLoan) > 0;
mysqli_stmt_close($stmtBookLoan);

if ($alreadyLoaned) {
    // Buku yang sama tidak boleh dipinjam ganda saat masih aktif.
    $withMessage("sudah_pinjam");
}

$dueDate = anggota_due_date($tanggalPinjam);
if ($dueDate === "") {
    $withMessage("pinjam_gagal");
}

try {
    // Gunakan transaksi agar update peminjaman + stok tetap konsisten.
    mysqli_begin_transaction($koneksi);

    $bookSql =
        "SELECT id_buku, judul" .
        (anggota_has_stok_column() ? ", stok" : "") .
        " FROM buku WHERE id_buku = ? LIMIT 1 FOR UPDATE";
    $stmtBook = anggota_stmt($bookSql, "i", [$idBuku]);
    $resultBook = mysqli_stmt_get_result($stmtBook);
    $book = $resultBook ? mysqli_fetch_assoc($resultBook) : null;
    mysqli_stmt_close($stmtBook);

    if (!$book) {
        // Batalkan proses jika data buku tidak ditemukan.
        mysqli_rollback($koneksi);
        $withMessage("pinjam_gagal");
    }

    if (anggota_has_stok_column() && (int) $book["stok"] <= 0) {
        // Batalkan proses jika stok habis saat transaksi berjalan.
        mysqli_rollback($koneksi);
        $withMessage("stok_habis");
    }

    $stmtInsert = anggota_stmt(
        "INSERT INTO peminjaman (id_user, id_buku, tanggal_peminjaman, tanggal_pengembalian, status_peminjaman) VALUES (?, ?, ?, ?, 'dipinjam')",
        "iiss",
        [$idUser, $idBuku, $tanggalPinjam, $dueDate],
    );
    mysqli_stmt_close($stmtInsert);
    $idPeminjaman = (int) mysqli_insert_id($koneksi);

    if (anggota_has_stok_column()) {
        // Kurangi stok buku setelah peminjaman berhasil disimpan.
        $stmtStock = anggota_stmt(
            "UPDATE buku SET stok = stok - 1 WHERE id_buku = ? AND stok > 0",
            "i",
            [$idBuku],
        );
        mysqli_stmt_close($stmtStock);
    }

    mysqli_commit($koneksi);

    // Notifikasi ke admin: user melakukan peminjaman buku.
    $namaUser = (string) ($_SESSION["nama"] ?? "Anggota");
    $judulBuku = (string) ($book["judul"] ?? "Buku");
    $tanggalPinjamFmt = anggota_format_date($tanggalPinjam);
    $tanggalKembaliFmt = anggota_format_date($dueDate);

    notif_kirim(
        "admin",
        null,
        "Peminjaman Buku Baru",
        $namaUser .
            ' meminjam buku "' .
            $judulBuku .
            '" pada ' .
            $tanggalPinjamFmt .
            " dan akan dikembalikan pada " .
            $tanggalKembaliFmt .
            ".",
        "anggota",
        $idUser,
        "peminjaman",
        $idPeminjaman,
    );

    // Notifikasi ke user: konfirmasi peminjaman berhasil.
    notif_kirim(
        "anggota",
        $idUser,
        "Peminjaman Berhasil",
        'Anda meminjam buku "' .
            $judulBuku .
            '" pada ' .
            $tanggalPinjamFmt .
            " dengan tenggat pengembalian " .
            $tanggalKembaliFmt .
            ".",
        "sistem",
        null,
        "peminjaman",
        $idPeminjaman,
    );

    anggota_redirect("daftar_buku.php?pesan=pinjam_berhasil");
} catch (Throwable $e) {
    mysqli_rollback($koneksi);
    $withMessage("pinjam_gagal");
}
