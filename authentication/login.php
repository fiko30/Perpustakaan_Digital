<?php
// File ini memproses login admin dan anggota.
require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/security.php";
require_once __DIR__ . "/../config/notifikasi.php";
require_once __DIR__ . "/../config/penalty.php";
require_once __DIR__ . "/../anggota/_anggota_utils.php";

app_require_post_and_csrf("../index.php?pesan=gagal");

// Ambil data login dari form.
$identifier = trim($_POST["identifier"] ?? "");
$password = (string) ($_POST["password"] ?? "");

if ($identifier === "" || $password === "") {
    // Kembalikan ke halaman login jika data belum lengkap.
    header(
        "Location: ../index.php?pesan=gagal&identifier=" .
            urlencode($identifier),
    );
    exit();
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id_user, username, level, nama, password FROM user WHERE username = ? OR email = ? OR nama = ? LIMIT 1",
);
mysqli_stmt_bind_param($stmt, "sss", $identifier, $identifier, $identifier);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$data) {
    // Tampilkan pesan khusus jika user belum pernah terdaftar.
    header(
        "Location: ../index.php?pesan=belum_terdaftar&identifier=" .
            urlencode($identifier),
    );
    exit();
}

$storedPassword = (string) ($data["password"] ?? "");
$validPassword = $storedPassword === $password;

if (!$validPassword) {
    // Tampilkan pesan jika password tidak cocok.
    header(
        "Location: ../index.php?pesan=gagal&identifier=" .
            urlencode($identifier),
    );
    exit();
}

$idUser = (int) ($data["id_user"] ?? 0);
$blockEntry = penalty_get_active_block($idUser, ["late_violation"]);
if ($blockEntry) {
    // Tolak login jika masih ada blokir aktif karena pelanggaran berat.
    $params = [
        "pesan" => "blocked",
        "late" => "1",
        "status" => $blockEntry["status"],
        "identifier" => $identifier,
    ];

    if (!empty($blockEntry["blocked_until"])) {
        $params["blocked_until"] = date(
            "Y-m-d",
            strtotime($blockEntry["blocked_until"]),
        );
    }

    if (!empty($blockEntry["admin_note"])) {
        $params["admin_note"] = (string) $blockEntry["admin_note"];
    }

    if ($blockEntry["status"] === "pending") {
        $params["requested"] = "1";
    }

    header("Location: ../index.php?" . http_build_query($params));
    exit();
}

$lateViolation = anggota_has_overdue_in_range($idUser, 3);
$approvedLateViolation = $lateViolation
    ? penalty_has_resolved_request_for_loan(
        $idUser,
        (int) ($lateViolation["id_peminjaman"] ?? 0),
        ["late_violation"],
    )
    : false;
if ($lateViolation && !$approvedLateViolation) {
    // Jika telat 3 hari atau lebih dan belum disetujui admin, arahkan ke halaman blokir.
    header(
        "Location: ../index.php?" .
            http_build_query([
                "pesan" => "blocked",
                "late" => "1",
                "status" => "pending",
                "identifier" => $identifier,
                "hari" => $lateViolation["hari_terlambat"],
            ]),
    );
    exit();
}

session_regenerate_id(true);
// Simpan data penting user ke session setelah login berhasil.
$_SESSION["id_user"] = (int) $data["id_user"];
$_SESSION["username"] = $data["username"];
$_SESSION["level"] = $data["level"];
$_SESSION["nama"] = $data["nama"];

if ($data["level"] === "anggota") {
    try {
        // Catat login pertama dan riwayat login anggota.
        $idUser = (int) $data["id_user"];
        $username = (string) $data["username"];
        $nama = (string) $data["nama"];
        $level = (string) $data["level"];
        $ipAddress = $_SERVER["REMOTE_ADDR"] ?? "-";

        $stmtFirst = mysqli_prepare(
            $koneksi,
            "SELECT id_user FROM first_login WHERE id_user = ? LIMIT 1",
        );
        mysqli_stmt_bind_param($stmtFirst, "i", $idUser);
        mysqli_stmt_execute($stmtFirst);
        $firstResult = mysqli_stmt_get_result($stmtFirst);
        $firstExists = $firstResult && mysqli_num_rows($firstResult) > 0;
        mysqli_stmt_close($stmtFirst);

        if (!$firstExists) {
            // Simpan tanda bahwa anggota sudah pernah login pertama kali.
            $stmtInsertFirst = mysqli_prepare(
                $koneksi,
                "INSERT INTO first_login (id_user, username, first_login_time) VALUES (?, ?, NOW())",
            );
            mysqli_stmt_bind_param($stmtInsertFirst, "is", $idUser, $username);
            mysqli_stmt_execute($stmtInsertFirst);
            mysqli_stmt_close($stmtInsertFirst);

            $createdByAdminResult = mysqli_query(
                $koneksi,
                "SELECT id_notifikasi, pengirim_id
                 FROM notifikasi
                 WHERE tujuan_role = 'anggota'
                   AND tujuan_id = $idUser
                   AND jenis = 'user_created'
                   AND pengirim_role = 'admin'
                 ORDER BY id_notifikasi DESC
                 LIMIT 1",
            );
            $createdByAdminNotif = $createdByAdminResult
                ? mysqli_fetch_assoc($createdByAdminResult)
                : null;
            $adminPengirimId = isset($createdByAdminNotif["pengirim_id"])
                ? (int) $createdByAdminNotif["pengirim_id"]
                : null;

            if ($createdByAdminNotif) {
                // Kirim notifikasi jika akun ini sebelumnya dibuat oleh admin.
                if (
                    !notif_sudah_ada(
                        "anggota",
                        $idUser,
                        "user_first_login_after_admin_create",
                        $idUser,
                    )
                ) {
                    notif_kirim(
                        "anggota",
                        $idUser,
                        "Login Pertama Berhasil",
                        "Anda berhasil masuk untuk pertama kali pada akun yang dibuat oleh admin.",
                        "admin",
                        $adminPengirimId,
                        "user_first_login_after_admin_create",
                        $idUser,
                    );
                }

                if (
                    !notif_sudah_ada(
                        "admin",
                        null,
                        "admin_user_first_login_after_create",
                        $idUser,
                    )
                ) {
                    notif_kirim(
                        "admin",
                        null,
                        "User Baru Sudah Login",
                        "$nama telah login pertama kali pada akun yang dibuat oleh admin.",
                        "anggota",
                        $idUser,
                        "admin_user_first_login_after_create",
                        $idUser,
                    );
                }
            }
        }

        $stmtLog = mysqli_prepare(
            $koneksi,
            "INSERT INTO login_logs (id_user, username, nama, level, ip_address) VALUES (?, ?, ?, ?, ?)",
        );
        mysqli_stmt_bind_param(
            $stmtLog,
            "issss",
            $idUser,
            $username,
            $nama,
            $level,
            $ipAddress,
        );
        mysqli_stmt_execute($stmtLog);
        mysqli_stmt_close($stmtLog);
    } catch (Throwable $e) {
        // Abaikan error log agar proses login utama tetap berjalan.
    }
}

if ($data["level"] === "admin") {
    // Arahkan admin ke dashboard admin.
    header("Location: ../admin/halaman_admin.php");
    exit();
}

if ($data["level"] === "anggota") {
    // Arahkan anggota ke dashboard anggota.
    header("Location: ../anggota/halaman_anggota.php");
    exit();
}

header("Location: ../index.php?pesan=gagal");
exit();
