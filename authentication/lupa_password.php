<?php
// File ini dipakai user untuk meminta bantuan lupa password ke admin.
require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/security.php";
require_once __DIR__ . "/../config/notifikasi.php";

app_require_post_and_csrf("../index.php");

// Ambil nama, email, atau username dari form login.
$identifier = trim($_POST["identifier"] ?? "");
if ($identifier === "") {
    header("Location: ../index.php?forgot=empty");
    exit();
}

$user = notif_cari_user_anggota_by_identifier($identifier);
if (!$user) {
    // Kembalikan pesan jika data anggota tidak ditemukan.
    header(
        "Location: ../index.php?forgot=not_found&identifier=" .
            urlencode($identifier),
    );
    exit();
}

$idUser = (int) ($user["id_user"] ?? 0);
$nama = (string) ($user["nama"] ?? "");
$username = (string) ($user["username"] ?? "");
$email = (string) ($user["email"] ?? "");

// Susun isi notifikasi yang akan dikirim ke admin.
$pesan =
    "User meminta bantuan lupa password.\n" .
    "Nama lengkap: $nama\n" .
    "Username: $username\n" .
    "Email: $email";

notif_kirim(
    "admin",
    null,
    "Permintaan Lupa Password",
    $pesan,
    "anggota",
    $idUser,
    "forgot_password_request",
    $idUser,
);

// Kembalikan user ke halaman login dengan pesan berhasil.
header(
    "Location: ../index.php?forgot=requested&identifier=" .
        urlencode($identifier),
);
exit();
