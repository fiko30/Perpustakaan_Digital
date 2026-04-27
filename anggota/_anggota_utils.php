<?php
// Utilitas umum untuk seluruh halaman anggota.
require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/security.php";
require_once __DIR__ . "/../config/notifikasi.php";
require_once __DIR__ . "/../config/penalty.php";

function anggota_require_login()
{
    // Pastikan user sudah login dan level-nya anggota.
    if (
        !isset($_SESSION["id_user"], $_SESSION["level"]) ||
        $_SESSION["level"] !== "anggota"
    ) {
        header("Location: ../index.php");
        exit();
    }

    $block = penalty_get_active_block((int) ($_SESSION["id_user"] ?? 0), [
        "late_violation",
    ]);
    if ($block) {
        session_destroy();
        $query = [
            "pesan" => "blocked",
            "late" => "1",
            "status" => $block["status"],
            "identifier" => $_SESSION["username"] ?? "",
        ];

        if (!empty($block["blocked_until"])) {
            $query["blocked_until"] = date(
                "Y-m-d",
                strtotime($block["blocked_until"]),
            );
        }

        if (!empty($block["admin_note"])) {
            $query["admin_note"] = (string) $block["admin_note"];
        }

        header("Location: ../index.php?" . http_build_query($query));
        exit();
    }
}

function anggota_stmt($sql, $types = "", $params = [])
{
    // Helper query prepared statement agar aman dari SQL injection.
    global $koneksi;

    $stmt = mysqli_prepare($koneksi, $sql);
    if ($types !== "" && !empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    return $stmt;
}

function anggota_current_user()
{
    // Ambil data profil anggota yang sedang login.
    $idUser = (int) ($_SESSION["id_user"] ?? 0);
    if ($idUser <= 0) {
        return null;
    }

    $stmt = anggota_stmt(
        "SELECT id_user, nama, username, password, jenis_kelamin, nomor_handphone, email, alamat FROM user WHERE id_user = ? AND level = ? LIMIT 1",
        "is",
        [$idUser, "anggota"],
    );
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$user) {
        return null;
    }

    return $user;
}

function anggota_format_date($date)
{
    // Format tanggal ke tampilan Indonesia sederhana (dd/mm/yyyy).
    if (empty($date) || $date === "0000-00-00") {
        return "-";
    }

    $timestamp = strtotime($date);
    return $timestamp ? date("d/m/Y", $timestamp) : "-";
}

function anggota_redirect($target)
{
    // Redirect helper agar pemanggilan konsisten.
    header("Location: " . $target);
    exit();
}

function anggota_get_overdue_items($idUser)
{
    // Ambil semua pinjaman aktif yang sudah melewati tenggat.
    if ($idUser <= 0) {
        return [];
    }

    $today = date("Y-m-d");
    $stmt = anggota_stmt(
        "SELECT id_peminjaman, tanggal_pengembalian, DATEDIFF(?, tanggal_pengembalian) AS hari_terlambat
         FROM peminjaman
         WHERE id_user = ? AND status_peminjaman = 'dipinjam' AND tanggal_pengembalian < ?
         ORDER BY hari_terlambat DESC",
        "sis",
        [$today, $idUser, $today],
    );
    $result = mysqli_stmt_get_result($stmt);
    $items = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $row["hari_terlambat"] = (int) ($row["hari_terlambat"] ?? 0);
            $items[] = $row;
        }
    }
    mysqli_stmt_close($stmt);

    return $items;
}

function anggota_max_overdue_days($idUser)
{
    // Ambil jumlah hari terlambat paling besar milik user.
    $items = anggota_get_overdue_items($idUser);
    if (empty($items)) {
        return 0;
    }

    return (int) $items[0]["hari_terlambat"];
}

function anggota_has_overdue_in_range($idUser, $minDays, $maxDays = null)
{
    // Cari keterlambatan yang masuk ke rentang hari tertentu.
    $items = anggota_get_overdue_items($idUser);
    foreach ($items as $item) {
        $days = (int) $item["hari_terlambat"];
        if ($days >= $minDays && ($maxDays === null || $days <= $maxDays)) {
            return $item;
        }
    }

    return null;
}

function anggota_notify_admin_overdue_warning(
    $idUser,
    $nama,
    $peminjamanId,
    $hariTerlambat,
) {
    // Kirim peringatan ke admin jika user mulai terlambat.
    if ($idUser <= 0 || $peminjamanId <= 0) {
        return;
    }

    if (notif_sudah_ada("admin", null, "overdue_warning", $peminjamanId)) {
        return;
    }

    notif_kirim(
        "admin",
        null,
        "Peringatan Keterlambatan",
        "$nama terlambat mengembalikan buku selama $hariTerlambat hari. Mohon tindak lanjuti.",
        "anggota",
        $idUser,
        "overdue_warning",
        $peminjamanId,
    );
}

function anggota_has_stok_column()
{
    // Cek sekali apakah tabel buku memiliki kolom stok.
    static $hasStok = null;
    global $koneksi;

    if ($hasStok !== null) {
        return $hasStok;
    }

    $check = mysqli_query($koneksi, "SHOW COLUMNS FROM buku LIKE 'stok'");
    $hasStok = $check && mysqli_num_rows($check) > 0;

    return $hasStok;
}

function anggota_due_date($tanggalPinjam)
{
    // Hitung tenggat pengembalian: 7 hari dari tanggal pinjam.
    $date = DateTime::createFromFormat("Y-m-d", $tanggalPinjam);
    if (!$date) {
        return "";
    }

    $date->modify("+7 days");
    return $date->format("Y-m-d");
}

function anggota_is_allowed_loan_date($tanggalPinjam)
{
    // Validasi tanggal pinjam: hanya hari ini atau besok.
    $today = date("Y-m-d");
    $tomorrow = date("Y-m-d", strtotime("+1 day"));
    return $tanggalPinjam === $today || $tanggalPinjam === $tomorrow;
}
