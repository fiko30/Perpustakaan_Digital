<?php
// File ini dipakai admin untuk menyetujui atau menolak pelanggaran user.
require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/security.php";
require_once __DIR__ . "/../config/notifikasi.php";
require_once __DIR__ . "/../config/penalty.php";

session_start();
if (
    !isset($_SESSION["username"], $_SESSION["level"]) ||
    $_SESSION["level"] !== "admin"
) {
    header("Location: ../index.php");
    exit();
}

app_require_post_and_csrf("notifikasi.php");

$requestId = isset($_POST["request_id"]) ? (int) $_POST["request_id"] : 0;
// Nilai ini menentukan keputusan admin terhadap request yang dipilih.
$aksi = trim($_POST["aksi"] ?? "");
$adminId = (int) ($_SESSION["id_user"] ?? 0);
$note = trim($_POST["catatan"] ?? "");

$penalty = penalty_get_request_by_id($requestId);
if (!$penalty) {
    // Kembali ke halaman notifikasi jika penalty tidak ditemukan.
    header("Location: notifikasi.php");
    exit();
}

$idUser = (int) $penalty["id_user"];
$userName = "";
$userRes = mysqli_query(
    $koneksi,
    "SELECT nama FROM user WHERE id_user = $idUser LIMIT 1",
);
if ($userRes) {
    $userRow = mysqli_fetch_assoc($userRes);
    $userName = (string) ($userRow["nama"] ?? "Anggota");
}

$noteText = $note !== "" ? " Catatan admin: $note" : "";

if ($aksi === "approve") {
    // Admin membuka kembali akses login user.
    penalty_apply_admin_decision($requestId, $adminId, "approve", 0, $note);
    notif_kirim(
        "anggota",
        $idUser,
        "Akses Dibuka Kembali",
        "Permintaan Anda disetujui. Silakan login ulang dan lengkapi pengembalian segera." .
            $noteText,
        "admin",
        $adminId,
        "late_violation_response",
        $requestId,
    );
    header("Location: notifikasi.php?pesan=pelanggaran_disetujui");
    exit();
}

if ($aksi === "block") {
    // Admin menolak permintaan dan memberi masa blokir tertentu.
    $duration = isset($_POST["duration"]) ? (int) $_POST["duration"] : 1;
    $isPermanent = $duration < 0;
    $days = $isPermanent ? -1 : max(1, $duration);
    penalty_apply_admin_decision($requestId, $adminId, "block", $days, $note);
    if ($isPermanent) {
        mysqli_query($koneksi, "DELETE FROM user WHERE id_user = $idUser");
    }
    $pesanUser = $isPermanent
        ? "Admin menolak permintaan dan menghapus akun Anda karena keterlambatan lebih dari 3 hari."
        : "Admin menolak permintaan dan membekukan akun Anda selama $days hari.";

    notif_kirim(
        "anggota",
        $idUser,
        "Akun Diblokir",
        $pesanUser . $noteText,
        "admin",
        $adminId,
        "late_violation_response",
        $requestId,
    );
    header("Location: notifikasi.php?pesan=pelanggaran_diblokir");
    exit();
}

header("Location: notifikasi.php");
