<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
include "../../config/notifikasi.php";

// Ambil dan sanitasi data dari form
$id = (int) $_POST["id_user"];
$nama = mysqli_real_escape_string($koneksi, $_POST["nama"]);
$username = mysqli_real_escape_string($koneksi, $_POST["username"]);
$password = $_POST["password"];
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

$targetUserQuery = mysqli_query(
    $koneksi,
    "SELECT * FROM user WHERE id_user = '$id' LIMIT 1",
);
$targetUser = $targetUserQuery ? mysqli_fetch_assoc($targetUserQuery) : null;

if (!in_array($jenis_kelamin, ["Laki-Laki", "Perempuan"], true)) {
    die("Jenis kelamin tidak valid.");
}

// Handle password - TANPA HASH
$password_query = "";
if (!empty($password)) {
    $password = mysqli_real_escape_string($koneksi, $password);
    $password_query = ", password = '$password'";
}

// Query update dengan password plain text
$query = "UPDATE user SET
    nama = '$nama',
    jenis_kelamin = '$jenis_kelamin',
    username = '$username',
    email = '$email',
    nomor_handphone = '$nomor_handphone',
    alamat = '$alamat',
    level = '$level'
    $password_query
    WHERE id_user = '$id'";

if (mysqli_query($koneksi, $query)) {
    $targetRole = $level === "admin" ? "admin" : "anggota";
    $adminId = isset($_SESSION["id_user"]) ? (int) $_SESSION["id_user"] : null;
    $passwordLama = (string) ($targetUser["password"] ?? "");

    if (!empty($password)) {
        $credentialMessage =
            "Admin telah mengubah password akun Anda.\n" .
            "Nama lengkap: $nama\n" .
            "Username: $username\n" .
            "Email: $email\n" .
            "Password: $password";

        notif_kirim(
            $targetRole,
            $id,
            "Password Diperbarui Admin",
            $credentialMessage,
            "admin",
            $adminId,
            "user_password_updated",
            $id,
        );

        notif_kirim(
            "admin",
            null,
            "Password User Diubah Admin",
            "Admin mengubah password akun $nama dari $passwordLama menjadi $password",
            "admin",
            $adminId,
            "admin_user_password_updated",
            $id,
        );
    }

    if ($targetUser) {
        $changedFields = [];

        if (($targetUser["nama"] ?? "") !== $nama) {
            $changedFields[] = "nama";
        }
        if (($targetUser["jenis_kelamin"] ?? "") !== $jenis_kelamin) {
            $changedFields[] = "jenis kelamin";
        }
        if (($targetUser["username"] ?? "") !== $username) {
            $changedFields[] = "username";
        }
        if (($targetUser["email"] ?? "") !== $email) {
            $changedFields[] = "email";
        }
        if (($targetUser["nomor_handphone"] ?? "") !== $nomor_handphone) {
            $changedFields[] = "nomor handphone";
        }
        if (($targetUser["alamat"] ?? "") !== $alamat) {
            $changedFields[] = "alamat";
        }
        if (($targetUser["level"] ?? "") !== $level) {
            $changedFields[] = "level";
        }

        if (!empty($changedFields)) {
            $fieldList = implode(", ", $changedFields);
            notif_kirim(
                $targetRole,
                $id,
                "Data Akun Diperbarui Admin",
                "Admin telah memperbarui data Anda: $fieldList",
                "admin",
                $adminId,
                "user_profile_updated",
                $id,
            );
        }
    }

    header("Location: anggota.php?pesan=update");
} else {
    echo "Error: " . mysqli_error($koneksi);
}
?>
