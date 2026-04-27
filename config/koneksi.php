<?php
// File ini dipakai untuk membuat koneksi utama ke database.
$koneksi = mysqli_connect("localhost", "root", "", "perpustakaan_percobaan");

if ($koneksi) {
    // Gunakan utf8mb4 agar teks umum dan simbol tetap aman disimpan.
    mysqli_set_charset($koneksi, "utf8mb4");
}

if (mysqli_connect_errno()) {
    // Tampilkan pesan jika koneksi database gagal.
    echo "Koneksi database gagal: " . mysqli_connect_error();
}
?>
