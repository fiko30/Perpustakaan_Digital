<?php
require_once __DIR__ . "/_peminjaman_utils.php";

admin_bootstrap();

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    redirect_peminjaman_list("invalid");
}

$result = mysqli_query(
    $koneksi,
    "SELECT id_buku, status_peminjaman FROM peminjaman WHERE id_peminjaman = $id LIMIT 1",
);
$row = $result ? mysqli_fetch_assoc($result) : null;
if (!$row) {
    redirect_peminjaman_list("tidak_ditemukan");
}

mysqli_begin_transaction($koneksi);

if (
    ($row["status_peminjaman"] ?? "") === "dipinjam" &&
    peminjaman_has_stok_column()
) {
    $idBuku = (int) ($row["id_buku"] ?? 0);
    mysqli_query(
        $koneksi,
        "UPDATE buku SET stok = stok + 1 WHERE id_buku = $idBuku",
    );
}

$ok = mysqli_query(
    $koneksi,
    "DELETE FROM peminjaman WHERE id_peminjaman = $id",
);
if (!$ok) {
    mysqli_rollback($koneksi);
    redirect_peminjaman_list("invalid");
}

mysqli_commit($koneksi);
redirect_peminjaman_list("hapus");
?>
