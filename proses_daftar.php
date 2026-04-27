<?php
require_once __DIR__ . "/config/koneksi.php";
require_once __DIR__ . "/config/security.php";
require_once __DIR__ . "/config/notifikasi.php";

app_require_post_and_csrf("signup.php?error=Request+invalid");

$nama = trim($_POST["nama"] ?? "");
$username = trim($_POST["username"] ?? "");
$nomorHandphone = trim($_POST["nomor_handphone"] ?? "");
$jenisKelamin = trim($_POST["jenis_kelamin"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = (string) ($_POST["password"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");

$errors = [];

if (
    $nama === "" ||
    $username === "" ||
    $email === "" ||
    $password === "" ||
    $alamat === ""
) {
    $errors[] = "Semua field wajib harus diisi.";
}

if (!in_array($jenisKelamin, ["Laki-Laki", "Perempuan"], true)) {
    $errors[] = "Jenis kelamin wajib dipilih.";
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Format email tidak valid.";
}

if (!preg_match('/^[a-zA-Z0-9_\.]{4,30}$/', $username)) {
    $errors[] =
        "Username hanya boleh huruf, angka, titik, underscore (4-30 karakter).";
}

if (
    $nomorHandphone !== "" &&
    !preg_match('/^[0-9+\-\s]{6,20}$/', $nomorHandphone)
) {
    $errors[] = "Nomor telepon tidak valid.";
}

if (strlen($password) < 6) {
    $errors[] = "Password minimal 6 karakter.";
}

if (empty($errors)) {
    $stmtCheck = mysqli_prepare(
        $koneksi,
        "SELECT id_user FROM user WHERE username = ? OR email = ? LIMIT 1",
    );
    mysqli_stmt_bind_param($stmtCheck, "ss", $username, $email);
    mysqli_stmt_execute($stmtCheck);
    $checkResult = mysqli_stmt_get_result($stmtCheck);
    if ($checkResult && mysqli_num_rows($checkResult) > 0) {
        $errors[] = "Username atau email sudah terdaftar.";
    }
    mysqli_stmt_close($stmtCheck);
}

if (!empty($errors)) {
    header("Location: signup.php?error=" . urlencode(implode(" ", $errors)));
    exit();
}

$stmtInsert = mysqli_prepare(
    $koneksi,
    "INSERT INTO user (nama, jenis_kelamin, username, nomor_handphone, email, password, alamat, level) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
);
$level = "anggota";
mysqli_stmt_bind_param(
    $stmtInsert,
    "ssssssss",
    $nama,
    $jenisKelamin,
    $username,
    $nomorHandphone,
    $email,
    $password,
    $alamat,
    $level,
);
mysqli_stmt_execute($stmtInsert);
$idUserBaru = (int) mysqli_insert_id($koneksi);
mysqli_stmt_close($stmtInsert);

notif_kirim(
    "admin",
    null,
    "Anggota Baru Mendaftar",
    "Terdapat anggota baru yaitu $nama yang mendaftar sendiri ke Perpustakaan Digital.",
    "anggota",
    $idUserBaru,
    "user_self_registered",
    $idUserBaru,
);

header("Location: index.php?pesan=registrasi_berhasil");
exit();
