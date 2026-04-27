<?php
// File ini dipakai admin untuk mengirim data akun ke user yang lupa password.
require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/security.php";
require_once __DIR__ . "/../config/notifikasi.php";
if (
    !isset($_SESSION["username"], $_SESSION["level"]) ||
    $_SESSION["level"] !== "admin"
) {
    header("Location: ../index.php");
    exit();
}

app_require_post_and_csrf("notifikasi.php");

$userId = (int) ($_POST["user_id"] ?? 0);
// Id ini diambil dari tombol kirim data akun di halaman notifikasi admin.
$adminId = (int) ($_SESSION["id_user"] ?? 0);

if ($userId <= 0) {
    header("Location: notifikasi.php");
    exit();
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id_user, nama, username, email, password
     FROM user
     WHERE id_user = ? AND level = 'anggota'
     LIMIT 1",
);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$user) {
    // Tampilkan pesan gagal jika data user tidak ditemukan.
    header("Location: notifikasi.php?pesan=password_gagal");
    exit();
}

$message =
    // Susun isi notifikasi berisi data akun user saat ini.
    "Berikut data akun Anda saat ini.\n" .
    "Nama lengkap: " .
    (string) ($user["nama"] ?? "-") .
    "\n" .
    "Username: " .
    (string) ($user["username"] ?? "-") .
    "\n" .
    "Email: " .
    (string) ($user["email"] ?? "-") .
    "\n" .
    "Password: " .
    (string) ($user["password"] ?? "-");

notif_kirim(
    // Kirim data akun ke user.
    "anggota",
    $userId,
    "Informasi Akun dari Admin",
    $message,
    "admin",
    $adminId,
    "forgot_password_response",
    $userId,
);

notif_kirim(
    // Simpan juga catatan untuk admin bahwa data sudah dikirim.
    "admin",
    null,
    "Password User Dikirim",
    "Admin mengirim notifikasi data akun untuk user ID " . $userId . ".",
    "admin",
    $adminId,
    "forgot_password_response",
    $userId,
);

header("Location: notifikasi.php?pesan=password_dikirim");
exit();
