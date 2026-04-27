<?php
require_once __DIR__ . "/_peminjaman_utils.php";

admin_bootstrap();
peminjaman_ensure_return_date_column();

$idPeminjaman = isset($_POST["id_peminjaman"])
    ? (int) $_POST["id_peminjaman"]
    : 0;
$idUser = isset($_POST["id_user"]) ? (int) $_POST["id_user"] : 0;
$idBuku = isset($_POST["id_buku"]) ? (int) $_POST["id_buku"] : 0;
$tanggalPeminjaman = trim((string) ($_POST["tanggal_peminjaman"] ?? ""));
$status = trim((string) ($_POST["status_peminjaman"] ?? "dipinjam"));
$tanggalPengembalian = calculate_due_date($tanggalPeminjaman);

if (
    $idPeminjaman <= 0 ||
    $idUser <= 0 ||
    $idBuku <= 0 ||
    !is_allowed_loan_date($tanggalPeminjaman) ||
    $tanggalPengembalian === "" ||
    !is_valid_loan_status($status)
) {
    redirect_peminjaman_list("invalid");
}

$currentResult = mysqli_query(
    $koneksi,
    "SELECT * FROM peminjaman WHERE id_peminjaman = $idPeminjaman LIMIT 1",
);
$current = $currentResult ? mysqli_fetch_assoc($currentResult) : null;
if (!$current) {
    redirect_peminjaman_list("tidak_ditemukan");
}

$oldBookId = (int) ($current["id_buku"] ?? 0);
$oldStatus = (string) ($current["status_peminjaman"] ?? "dipinjam");
$oldBorrowed = $oldStatus === "dipinjam";
$newBorrowed = $status === "dipinjam";
$oldReturnDate = trim((string) ($current["tanggal_dikembalikan"] ?? ""));

mysqli_begin_transaction($koneksi);

if (peminjaman_has_stok_column()) {
    if ($oldBorrowed && (!$newBorrowed || $oldBookId !== $idBuku)) {
        mysqli_query(
            $koneksi,
            "UPDATE buku SET stok = stok + 1 WHERE id_buku = $oldBookId",
        );
    }

    if ($newBorrowed && (!$oldBorrowed || $oldBookId !== $idBuku)) {
        $check = mysqli_query(
            $koneksi,
            "SELECT stok FROM buku WHERE id_buku = $idBuku LIMIT 1",
        );
        $book = $check ? mysqli_fetch_assoc($check) : null;
        $stok = (int) ($book["stok"] ?? 0);
        if ($stok <= 0) {
            mysqli_rollback($koneksi);
            redirect_peminjaman_list("stok_habis");
        }
        mysqli_query(
            $koneksi,
            "UPDATE buku SET stok = stok - 1 WHERE id_buku = $idBuku",
        );
    }
}

$tanggalDikembalikanSql = "NULL";
if ($status === "dikembalikan") {
    if ($oldStatus === "dikembalikan" && $oldReturnDate !== "") {
        $tanggalDikembalikanSql = "'" . $oldReturnDate . "'";
    } else {
        $tanggalDikembalikanSql = "CURDATE()";
    }
}

$update = "UPDATE peminjaman
           SET id_user = $idUser,
               id_buku = $idBuku,
               tanggal_peminjaman = '$tanggalPeminjaman',
               tanggal_pengembalian = '$tanggalPengembalian',
               tanggal_dikembalikan = $tanggalDikembalikanSql,
               status_peminjaman = '$status'
           WHERE id_peminjaman = $idPeminjaman";

if (!mysqli_query($koneksi, $update)) {
    mysqli_rollback($koneksi);
    redirect_peminjaman_list("invalid");
}

mysqli_commit($koneksi);
redirect_peminjaman_list("update");
?>
