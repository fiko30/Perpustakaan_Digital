<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
include "../../config/notifikasi.php";

// Ambil dan sanitasi data dari form
$nama = mysqli_real_escape_string($koneksi, $_POST["nama"]);
$username = mysqli_real_escape_string($koneksi, $_POST["username"]);
$password = mysqli_real_escape_string($koneksi, $_POST["password"]);
$email_input = trim($_POST["email"] ?? "");
$email = mysqli_real_escape_string($koneksi, $email_input);
$jenis_kelamin = mysqli_real_escape_string(
    $koneksi,
    $_POST["jenis_kelamin"] ?? "",
);
$nomor_handphone_input = trim($_POST["nomor_handphone"] ?? "");
$nomor_handphone = mysqli_real_escape_string($koneksi, $nomor_handphone_input);
$alamat_input = trim($_POST["alamat"] ?? "");
$alamat = mysqli_real_escape_string($koneksi, $alamat_input);
$level = mysqli_real_escape_string($koneksi, $_POST["level"]);

if ($email_input === "") {
    die("Email wajib diisi.");
}
if ($nomor_handphone_input === "") {
    die("No. Telepon wajib diisi.");
}
if ($alamat_input === "") {
    die("Alamat wajib diisi.");
}

if (!in_array($jenis_kelamin, ["Laki-Laki", "Perempuan"], true)) {
    die("Jenis kelamin tidak valid.");
}

// Query insert (tanpa fitur upload)
$query = "INSERT INTO user (nama, jenis_kelamin, username, password, email, nomor_handphone, alamat, level, created_at)
          VALUES ('$nama', '$jenis_kelamin', '$username', '$password', '$email', '$nomor_handphone', '$alamat', '$level', NOW())";

if (mysqli_query($koneksi, $query)) {
    $idUserBaru = (int) mysqli_insert_id($koneksi);
    $targetRole = $level === "admin" ? "admin" : "anggota";
    $adminId = isset($_SESSION["id_user"]) ? (int) $_SESSION["id_user"] : null;
    $roleLabel = $targetRole === "admin" ? "admin" : "anggota";

    notif_kirim(
        $targetRole,
        $idUserBaru,
        "Akun Anda Ditambahkan",
        "Anda telah ditambahkan oleh Admin untuk menjadi $roleLabel Perpustakaan Digital",
        "admin",
        $adminId,
        "user_created",
        $idUserBaru,
    );

    notif_kirim(
        "admin",
        null,
        "Admin Menambahkan Anggota Baru",
        "Admin telah menambahkan anggota baru yaitu $nama.",
        "admin",
        $adminId,
        "admin_added_user",
        $idUserBaru,
    );

    header("Location: anggota.php?pesan=berhasil");
} else {
    echo "Error: " . mysqli_error($koneksi);
}
?>
