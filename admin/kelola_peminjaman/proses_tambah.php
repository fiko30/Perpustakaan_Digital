<?php
require_once __DIR__ . "/_peminjaman_utils.php";

admin_bootstrap();
peminjaman_ensure_return_date_column();

$idUser = isset($_POST["id_user"]) ? (int) $_POST["id_user"] : 0;
$idBuku = isset($_POST["id_buku"]) ? (int) $_POST["id_buku"] : 0;
$tanggalPeminjaman = trim((string) ($_POST["tanggal_peminjaman"] ?? ""));
$status = trim((string) ($_POST["status_peminjaman"] ?? "dipinjam"));
$tanggalPengembalian = calculate_due_date($tanggalPeminjaman);

if (
    $idUser <= 0 ||
    $idBuku <= 0 ||
    !is_allowed_loan_date($tanggalPeminjaman) ||
    $tanggalPengembalian === "" ||
    !is_valid_loan_status($status)
) {
    redirect_peminjaman_list("invalid");
}

if ($status === "dipinjam" && !book_has_available_stock($idBuku)) {
    redirect_peminjaman_list("stok_habis");
}

mysqli_begin_transaction($koneksi);

$tanggalDikembalikanSql =
    $status === "dikembalikan" ? "'$tanggalPengembalian'" : "NULL";
$insert = "INSERT INTO peminjaman (id_user, id_buku, tanggal_peminjaman, tanggal_pengembalian, tanggal_dikembalikan, status_peminjaman)
           VALUES ($idUser, $idBuku, '$tanggalPeminjaman', '$tanggalPengembalian', $tanggalDikembalikanSql, '$status')";

if (!mysqli_query($koneksi, $insert)) {
    mysqli_rollback($koneksi);
    redirect_peminjaman_list("invalid");
}

$idPeminjamanBaru = (int) mysqli_insert_id($koneksi);

if ($status === "dipinjam" && peminjaman_has_stok_column()) {
    $decrement = mysqli_query(
        $koneksi,
        "UPDATE buku SET stok = stok - 1 WHERE id_buku = $idBuku AND stok > 0",
    );
    if (!$decrement || mysqli_affected_rows($koneksi) < 1) {
        mysqli_rollback($koneksi);
        redirect_peminjaman_list("stok_habis");
    }
}

mysqli_commit($koneksi);

$detailUser = mysqli_query(
    $koneksi,
    "SELECT nama FROM user WHERE id_user = $idUser LIMIT 1",
);
$rowUser = $detailUser ? mysqli_fetch_assoc($detailUser) : null;
$namaUser = (string) ($rowUser["nama"] ?? "User ID " . $idUser);

$detailBuku = mysqli_query(
    $koneksi,
    "SELECT judul FROM buku WHERE id_buku = $idBuku LIMIT 1",
);
$rowBuku = $detailBuku ? mysqli_fetch_assoc($detailBuku) : null;
$judulBuku = (string) ($rowBuku["judul"] ?? "Buku ID " . $idBuku);

$adminId = isset($_SESSION["id_user"]) ? (int) $_SESSION["id_user"] : null;

notif_kirim(
    "anggota",
    $idUser,
    "Peminjaman Baru Dari Admin",
    "Admin membuat peminjaman buku $judulBuku untuk Anda pada tanggal $tanggalPeminjaman dengan tenggat $tanggalPengembalian.",
    "admin",
    $adminId,
    "admin_created_loan",
    $idPeminjamanBaru,
);

notif_kirim(
    "admin",
    null,
    "Admin Menyetel Peminjaman User",
    "Admin membuat peminjaman untuk $namaUser dengan buku $judulBuku pada tanggal $tanggalPeminjaman sampai $tanggalPengembalian.",
    "admin",
    $adminId,
    "admin_created_loan",
    $idPeminjamanBaru,
);

redirect_peminjaman_list("berhasil");
?>
