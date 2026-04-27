<?php
// Proses update data profil anggota.
require_once __DIR__ . "/_anggota_utils.php";
require_once __DIR__ . "/../config/notifikasi.php";

anggota_require_login();
app_require_post_and_csrf("profil.php?pesan=request_invalid");

$idUser = (int) ($_SESSION["id_user"] ?? 0);
$nama = trim($_POST["nama"] ?? "");
$email = trim($_POST["email"] ?? "");
$nomor = trim($_POST["nomor_handphone"] ?? "");
$jenisKelamin = trim($_POST["jenis_kelamin"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");
$passwordBaru = (string) ($_POST["password_baru"] ?? "");
$konfirmasiPassword = (string) ($_POST["konfirmasi_password"] ?? "");

$stmtOldPassword = anggota_stmt(
    "SELECT password FROM user WHERE id_user = ? AND level = ? LIMIT 1",
    "is",
    [$idUser, "anggota"],
);
$resultOldPassword = mysqli_stmt_get_result($stmtOldPassword);
$oldPassword = $resultOldPassword
    ? (string) (mysqli_fetch_assoc($resultOldPassword)["password"] ?? "")
    : "";
mysqli_stmt_close($stmtOldPassword);

if (
    $idUser <= 0 ||
    $nama === "" ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $alamat === "" ||
    !in_array($jenisKelamin, ["Laki-Laki", "Perempuan"], true)
) {
    // Validasi data wajib agar data profil tetap konsisten.
    anggota_redirect("profil.php?pesan=validasi_gagal");
}

if (!preg_match('/^[0-9+\-\s]{0,20}$/', $nomor)) {
    anggota_redirect("profil.php?pesan=validasi_gagal");
}

if ($passwordBaru !== "" || $konfirmasiPassword !== "") {
    if (strlen($passwordBaru) < 6 || $passwordBaru !== $konfirmasiPassword) {
        anggota_redirect("profil.php?pesan=validasi_gagal");
    }
}

$stmtEmail = anggota_stmt(
    "SELECT id_user FROM user WHERE email = ? AND id_user <> ? LIMIT 1",
    "si",
    [$email, $idUser],
);
$resultEmail = mysqli_stmt_get_result($stmtEmail);
$usedEmail = $resultEmail && mysqli_num_rows($resultEmail) > 0;
mysqli_stmt_close($stmtEmail);

if ($usedEmail) {
    // Email tidak boleh sama dengan akun lain.
    anggota_redirect("profil.php?pesan=email_dipakai");
}

if ($passwordBaru !== "") {
    // Jika user isi password baru, update sekaligus data profil.
    $stmtUpdate = anggota_stmt(
        "UPDATE user SET nama = ?, email = ?, nomor_handphone = ?, jenis_kelamin = ?, alamat = ?, password = ? WHERE id_user = ? AND level = ?",
        "ssssssis",
        [
            $nama,
            $email,
            $nomor,
            $jenisKelamin,
            $alamat,
            $passwordBaru,
            $idUser,
            "anggota",
        ],
    );
    mysqli_stmt_close($stmtUpdate);
    $_SESSION["nama"] = $nama;

    notif_kirim(
        "anggota",
        $idUser,
        "Password Diperbarui",
        "Anda mengubah password dari $oldPassword menjadi $passwordBaru.",
        "anggota",
        $idUser,
        "user_password_changed",
        $idUser,
    );

    notif_kirim(
        "admin",
        null,
        "User Mengubah Password",
        "$nama mengganti password akunnya dari $oldPassword menjadi $passwordBaru.",
        "anggota",
        $idUser,
        "user_password_changed",
        $idUser,
    );

    anggota_redirect("profil.php?pesan=password_diubah");
}

$stmtUpdate = anggota_stmt(
    // Jika password kosong, update data profil tanpa ubah password.
    "UPDATE user SET nama = ?, email = ?, nomor_handphone = ?, jenis_kelamin = ?, alamat = ? WHERE id_user = ? AND level = ?",
    "sssssis",
    [$nama, $email, $nomor, $jenisKelamin, $alamat, $idUser, "anggota"],
);
mysqli_stmt_close($stmtUpdate);

$_SESSION["nama"] = $nama;
anggota_redirect("profil.php?pesan=profil_tersimpan");
