<?php
// Proses pengembalian buku dari halaman riwayat anggota.
require_once __DIR__ . "/_anggota_utils.php";
require_once __DIR__ . "/../admin/kelola_peminjaman/_peminjaman_utils.php";

anggota_require_login();
app_require_post_and_csrf("riwayat_pinjam.php?pesan=request_invalid");
peminjaman_ensure_return_date_column();

$idUser = (int) ($_SESSION["id_user"] ?? 0);
$idPeminjaman = (int) ($_POST["id_peminjaman"] ?? 0);

if ($idUser <= 0 || $idPeminjaman <= 0) {
    // Tolak request jika data wajib tidak lengkap.
    anggota_redirect("riwayat_pinjam.php?pesan=request_invalid");
}

try {
    // Transaksi dipakai agar status pinjam dan stok berubah bersamaan.
    mysqli_begin_transaction($koneksi);

    $stmtLoan = anggota_stmt(
        "SELECT p.id_buku, p.status_peminjaman, p.tanggal_pengembalian, b.judul FROM peminjaman p
         JOIN buku b ON b.id_buku = p.id_buku
         WHERE p.id_peminjaman = ? AND p.id_user = ? LIMIT 1 FOR UPDATE",
        "ii",
        [$idPeminjaman, $idUser],
    );
    $resultLoan = mysqli_stmt_get_result($stmtLoan);
    $loan = $resultLoan ? mysqli_fetch_assoc($resultLoan) : null;
    mysqli_stmt_close($stmtLoan);

    if (!$loan) {
        // Batalkan proses jika data pinjaman tidak ditemukan.
        mysqli_rollback($koneksi);
        anggota_redirect("riwayat_pinjam.php?pesan=tidak_ditemukan");
    }

    if ($loan["status_peminjaman"] !== "dipinjam") {
        // Batalkan proses jika buku sudah pernah dikembalikan.
        mysqli_rollback($koneksi);
        anggota_redirect("riwayat_pinjam.php?pesan=sudah_kembali");
    }

    $stmtUpdate = anggota_stmt(
        "UPDATE peminjaman SET status_peminjaman = 'dikembalikan', tanggal_dikembalikan = CURDATE() WHERE id_peminjaman = ? AND id_user = ?",
        "ii",
        [$idPeminjaman, $idUser],
    );
    mysqli_stmt_close($stmtUpdate);

    if (anggota_has_stok_column()) {
        // Kembalikan stok buku setelah status pinjam selesai.
        $stmtStock = anggota_stmt(
            "UPDATE buku SET stok = stok + 1 WHERE id_buku = ?",
            "i",
            [(int) $loan["id_buku"]],
        );
        mysqli_stmt_close($stmtStock);
    }

    mysqli_commit($koneksi);

    $hariTerlambat = 0;
    $dueDateValue = (string) ($loan["tanggal_pengembalian"] ?? "");
    if ($dueDateValue !== "") {
        // Hitung jumlah hari terlambat berdasarkan tanggal tenggat.
        $dueTimestamp = strtotime($dueDateValue);
        if ($dueTimestamp) {
            $todayStart = strtotime(date("Y-m-d"));
            $diff = $todayStart - $dueTimestamp;
            $hariTerlambat = $diff > 0 ? (int) floor($diff / 86400) : 0;
        }
    }

    if ($hariTerlambat > 0) {
        // Beri sanksi tidak boleh meminjam sampai besok jika pengembalian terlambat.
        penalty_schedule_borrow_suspend($idUser, $idPeminjaman, $dueDateValue);
    }

    // Notifikasi ke admin: user mengembalikan buku.
    $namaUser = (string) ($_SESSION["nama"] ?? "Anggota");
    $judulBuku = (string) ($loan["judul"] ?? "Buku");
    notif_kirim(
        "admin",
        null,
        "Pengembalian Buku oleh " . $namaUser,
        $namaUser . ' mengembalikan buku "' . $judulBuku . '".',
        "anggota",
        $idUser,
        "pengembalian",
        $idPeminjaman,
    );

    // Notifikasi ke user: konfirmasi pengembalian berhasil.
    notif_kirim(
        "anggota",
        $idUser,
        "Pengembalian Berhasil",
        'Anda berhasil mengembalikan buku "' . $judulBuku . '".',
        "sistem",
        null,
        "pengembalian",
        $idPeminjaman,
    );

    if ($hariTerlambat > 0) {
        // Tampilkan pesan khusus jika buku dikembalikan dalam keadaan terlambat.
        anggota_redirect("riwayat_pinjam.php?pesan=kembali_terlambat");
    }

    anggota_redirect("riwayat_pinjam.php?pesan=kembali_berhasil");
} catch (Throwable $e) {
    mysqli_rollback($koneksi);
    anggota_redirect("riwayat_pinjam.php?pesan=kembali_gagal");
}
