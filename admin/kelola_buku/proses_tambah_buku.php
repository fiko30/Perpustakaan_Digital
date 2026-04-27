<?php
// File ini dipakai admin untuk menambah buku baru.
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
include "../../config/notifikasi.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data buku dari form admin.
    $judul = mysqli_real_escape_string($koneksi, $_POST["judul"]);
    $penulis = mysqli_real_escape_string($koneksi, $_POST["penulis"]);
    $penerbit = mysqli_real_escape_string($koneksi, $_POST["penerbit"]);
    $tahun_terbit = mysqli_real_escape_string($koneksi, $_POST["tahun_terbit"]);
    $id_kategori = (int) $_POST["id_kategori"];
    $stok = (int) $_POST["stok"];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST["deskripsi"]);

    // ✅ HANDLE UPLOAD GAMBAR
    // Siapkan nama file cover dan folder tujuan upload.
    $cover_filename = "";
    $upload_dir = "../../assets/buku/";

    // Cek apakah folder ada, jika tidak buat folder
    // Buat folder cover jika belum tersedia.
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Cek apakah ada file yang diupload
    // Proses upload cover buku jika file dikirim.
    if (isset($_FILES["cover"]) && $_FILES["cover"]["error"] == 0) {
        $allowed_types = ["image/jpeg", "image/jpg", "image/png", "image/gif"];
        $file_type = $_FILES["cover"]["type"];
        $file_size = $_FILES["cover"]["size"];
        $file_tmp = $_FILES["cover"]["tmp_name"];
        $file_ext = strtolower(
            pathinfo($_FILES["cover"]["name"], PATHINFO_EXTENSION),
        );

        // Validasi tipe file
        // Batasi jenis file gambar yang diizinkan.
        if (in_array($file_type, $allowed_types)) {
            // Validasi ukuran file (max 2MB)
            // Batasi ukuran file maksimal 2MB.
            if ($file_size <= 2000000) {
                // Generate nama file unik
                // Buat nama file yang unik agar tidak bentrok.
                $cover_filename = uniqid() . "_" . time() . "." . $file_ext;
                $upload_path = $upload_dir . $cover_filename;

                // Pindahkan file ke folder tujuan
                // Pindahkan file ke folder assets buku.
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    // Lanjutkan proses simpan data jika upload berhasil.
                } else {
                    $_SESSION["error"] = "Gagal mengupload file cover!";
                    header("Location: tambah_buku.php");
                    exit();
                }
            } else {
                $_SESSION["error"] = "Ukuran file terlalu besar! Maksimal 2MB.";
                header("Location: tambah_buku.php");
                exit();
            }
        } else {
            $_SESSION["error"] =
                "Tipe file tidak didukung! Hanya JPG, PNG, GIF.";
            header("Location: tambah_buku.php");
            exit();
        }
    } else {
        $_SESSION["error"] = "Cover buku wajib diupload!";
        header("Location: tambah_buku.php");
        exit();
    }

    // ✅ INSERT KE DATABASE
    // Simpan data buku baru ke database.
    $query = "INSERT INTO buku (judul, penulis, penerbit, tahun_terbit, id_kategori, stok, deskripsi, cover, created_at, updated_at) 
              VALUES ('$judul', '$penulis', '$penerbit', '$tahun_terbit', $id_kategori, $stok, '$deskripsi', '$cover_filename', NOW(), NOW())";

    if (mysqli_query($koneksi, $query)) {
        // Kirim notifikasi ke admin dan semua anggota jika buku baru berhasil ditambah.
        $idBukuBaru = (int) mysqli_insert_id($koneksi);
        $adminId = isset($_SESSION["id_user"])
            ? (int) $_SESSION["id_user"]
            : null;

        notif_kirim(
            "admin",
            null,
            "Buku Baru Dirilis",
            "Admin merilis buku baru berjudul $judul karya $penulis.",
            "admin",
            $adminId,
            "book_released",
            $idBukuBaru,
        );

        notif_kirim_ke_semua_anggota(
            "Buku Baru Dirilis",
            "Perpustakaan Digital merilis buku baru berjudul $judul karya $penulis.",
            "admin",
            $adminId,
            "book_released",
            $idBukuBaru,
        );

        header("Location: buku.php?pesan=berhasil");
    } else {
        // Jika insert gagal, hapus file yang sudah terupload
        // Hapus file cover jika simpan data buku gagal.
        if (!empty($cover_filename) && file_exists($upload_path)) {
            unlink($upload_path);
        }
        $_SESSION["error"] = "Gagal menyimpan data: " . mysqli_error($koneksi);
        header("Location: tambah_buku.php");
    }
    exit();
} else {
    // Tolak akses langsung jika file dibuka tanpa submit form.
    header("Location: tambah_buku.php");
    exit();
}
?>
