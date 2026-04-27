<?php
// File ini dipakai user untuk meminta bantuan admin saat telat 3 hari atau lebih.
require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/security.php";
require_once __DIR__ . "/../config/notifikasi.php";
require_once __DIR__ . "/../config/penalty.php";
require_once __DIR__ . "/../anggota/_anggota_utils.php";

app_require_post_and_csrf("../index.php?pesan=gagal");

// Ambil identitas user dari halaman login.
$identifier = trim($_POST["identifier"] ?? "");
if ($identifier === "") {
    header("Location: ../index.php");
    exit();
}

$anggotaLevel = "anggota";

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id_user, nama, level FROM user WHERE (username = ? OR email = ? OR nama = ?) AND level = ? LIMIT 1",
);
mysqli_stmt_bind_param(
    $stmt,
    "ssss",
    $identifier,
    $identifier,
    $identifier,
    $anggotaLevel,
);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$user) {
    // Jika user tidak ditemukan, kembali ke halaman login.
    header("Location: ../index.php?pesan=blocked&late=1");
    exit();
}

$idUser = (int) $user["id_user"];

if (penalty_get_active_block($idUser, ["late_violation"])) {
    // Jika user masih diblokir, tampilkan status blokir terbaru.
    $activeBlock = penalty_get_active_block($idUser, ["late_violation"]);
    $params = [
        "pesan" => "blocked",
        "late" => "1",
        "status" => "blocked",
        "identifier" => $identifier,
    ];
    if (!empty($activeBlock["blocked_until"])) {
        $params["blocked_until"] = date(
            "Y-m-d",
            strtotime($activeBlock["blocked_until"]),
        );
    }
    if (!empty($activeBlock["admin_note"])) {
        $params["admin_note"] = (string) $activeBlock["admin_note"];
    }
    header("Location: ../index.php?" . http_build_query($params));
    exit();
}

if (penalty_has_pending_request($idUser, ["late_violation"])) {
    // Jangan buat request baru jika request lama masih menunggu admin.
    header(
        "Location: ../index.php?pesan=blocked&late=1&status=pending&requested=1&identifier=" .
            urlencode($identifier),
    );
    exit();
}

$stmtLate = mysqli_prepare(
    $koneksi,
    "SELECT id_peminjaman, tanggal_pengembalian, DATEDIFF(CURDATE(), tanggal_pengembalian) AS hari_terlambat
     FROM peminjaman
     WHERE id_user = ?
       AND status_peminjaman = 'dipinjam'
       AND DATEDIFF(CURDATE(), tanggal_pengembalian) >= 3
     ORDER BY hari_terlambat DESC
     LIMIT 1",
);
mysqli_stmt_bind_param($stmtLate, "i", $idUser);
mysqli_stmt_execute($stmtLate);
$resultLate = mysqli_stmt_get_result($stmtLate);
$lateRow = $resultLate ? mysqli_fetch_assoc($resultLate) : null;
mysqli_stmt_close($stmtLate);

if (!$lateRow) {
    // Jika data keterlambatan tidak lagi ada, cukup arahkan kembali.
    header(
        "Location: ../index.php?pesan=blocked&late=1&status=pending&identifier=" .
            urlencode($identifier),
    );
    exit();
}

$penaltyId = penalty_create_request(
    $idUser,
    (int) $lateRow["id_peminjaman"],
    $lateRow["tanggal_pengembalian"],
);

// Kirim notifikasi ke admin bahwa ada user yang meminta peninjauan.
notif_kirim(
    "admin",
    null,
    "Pelanggaran Pengembalian",
    $user["nama"] .
        " sudah terlambat " .
        (int) $lateRow["hari_terlambat"] .
        " hari. Kaji permintaan administrasi secepatnya.",
    "anggota",
    $idUser,
    "late_violation_request",
    $penaltyId,
);

// Beri tahu user bahwa permintaan sudah terkirim.
notif_kirim(
    "anggota",
    $idUser,
    "Permintaan Admin Terkirim",
    "Permintaan bantuan sudah terkirim. Tunggu admin meninjau pelanggaran Anda.",
    "sistem",
    null,
    "late_violation_response",
    $penaltyId,
);

// Kembali ke login dengan status request sudah dikirim.
header(
    "Location: ../index.php?pesan=blocked&late=1&status=pending&requested=1&identifier=" .
        urlencode($identifier),
);
exit();
