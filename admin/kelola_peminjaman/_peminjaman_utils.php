<?php
date_default_timezone_set("Asia/Jakarta");

require_once __DIR__ . "/../../config/koneksi.php";
require_once __DIR__ . "/../../config/notifikasi.php";

function admin_bootstrap($loadName = true)
{
    global $koneksi;

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (
        !isset($_SESSION["username"]) ||
        ($_SESSION["level"] ?? "") !== "admin"
    ) {
        header("Location: ../../index.php");
        exit();
    }

    if ($loadName && !isset($_SESSION["nama"])) {
        $username = mysqli_real_escape_string($koneksi, $_SESSION["username"]);
        $result = mysqli_query(
            $koneksi,
            "SELECT nama FROM user WHERE username = '$username' LIMIT 1",
        );
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $_SESSION["nama"] = $row["nama"];
        } else {
            $_SESSION["nama"] = $_SESSION["username"];
        }
    }
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function format_date_id($date)
{
    if (empty($date) || $date === "0000-00-00") {
        return "-";
    }

    $timestamp = strtotime($date);
    return $timestamp ? date("d/m/Y", $timestamp) : "-";
}

function redirect_peminjaman_list($pesan = "")
{
    $target = "daftarpeminjaman_admin.php";
    if ($pesan !== "") {
        $target .= "?pesan=" . urlencode($pesan);
    }

    header("Location: " . $target);
    exit();
}

function peminjaman_has_stok_column()
{
    static $hasStok = null;
    global $koneksi;

    if ($hasStok !== null) {
        return $hasStok;
    }

    $check = mysqli_query($koneksi, "SHOW COLUMNS FROM buku LIKE 'stok'");
    $hasStok = $check && mysqli_num_rows($check) > 0;
    return $hasStok;
}

function peminjaman_has_return_date_column()
{
    global $koneksi;

    if (array_key_exists("__peminjaman_has_return_date_column", $GLOBALS)) {
        return (bool) $GLOBALS["__peminjaman_has_return_date_column"];
    }

    $check = mysqli_query(
        $koneksi,
        "SHOW COLUMNS FROM peminjaman LIKE 'tanggal_dikembalikan'",
    );
    $GLOBALS["__peminjaman_has_return_date_column"] =
        $check && mysqli_num_rows($check) > 0;
    return (bool) $GLOBALS["__peminjaman_has_return_date_column"];
}

function peminjaman_ensure_return_date_column()
{
    global $koneksi;

    if (peminjaman_has_return_date_column()) {
        return true;
    }

    $alter = mysqli_query(
        $koneksi,
        "ALTER TABLE peminjaman ADD COLUMN tanggal_dikembalikan DATE NULL AFTER tanggal_pengembalian",
    );

    if ($alter) {
        // Segarkan cache hasil pengecekan kolom setelah alter berhasil.
        $GLOBALS["__peminjaman_has_return_date_column"] = true;
    }

    return peminjaman_has_return_date_column();
}

function peminjaman_set_return_date($idPeminjaman, $tanggalKembali = null)
{
    global $koneksi;

    if (!peminjaman_ensure_return_date_column()) {
        return false;
    }

    $idPeminjaman = (int) $idPeminjaman;
    $tanggalSql =
        $tanggalKembali === null
            ? "CURDATE()"
            : "'" .
                mysqli_real_escape_string($koneksi, (string) $tanggalKembali) .
                "'";

    return mysqli_query(
        $koneksi,
        "UPDATE peminjaman SET tanggal_dikembalikan = $tanggalSql WHERE id_peminjaman = $idPeminjaman",
    );
}

function peminjaman_clear_return_date($idPeminjaman)
{
    global $koneksi;

    if (!peminjaman_ensure_return_date_column()) {
        return false;
    }

    $idPeminjaman = (int) $idPeminjaman;
    return mysqli_query(
        $koneksi,
        "UPDATE peminjaman SET tanggal_dikembalikan = NULL WHERE id_peminjaman = $idPeminjaman",
    );
}

function peminjaman_fetch_receipt_data($idPeminjaman)
{
    global $koneksi;

    $idPeminjaman = (int) $idPeminjaman;
    if ($idPeminjaman <= 0) {
        return null;
    }

    $returnSelect = peminjaman_has_return_date_column()
        ? "p.tanggal_dikembalikan"
        : "NULL AS tanggal_dikembalikan";

    $query = "SELECT
                p.id_peminjaman,
                p.id_user,
                p.id_buku,
                p.tanggal_peminjaman,
                p.tanggal_pengembalian,
                $returnSelect,
                p.status_peminjaman,
                u.nama AS nama_anggota,
                u.username,
                u.email,
                b.judul,
                b.penulis,
                b.penerbit,
                b.tahun_terbit,
                b.deskripsi,
                b.cover,
                k.nama_kategori
              FROM peminjaman p
              JOIN user u ON u.id_user = p.id_user
              JOIN buku b ON b.id_buku = p.id_buku
              LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
              WHERE p.id_peminjaman = $idPeminjaman
              LIMIT 1";

    $result = mysqli_query($koneksi, $query);
    return $result ? mysqli_fetch_assoc($result) : null;
}

function book_has_available_stock($idBuku)
{
    global $koneksi;

    if (!peminjaman_has_stok_column()) {
        return true;
    }

    $idBuku = (int) $idBuku;
    $result = mysqli_query(
        $koneksi,
        "SELECT stok FROM buku WHERE id_buku = $idBuku LIMIT 1",
    );
    if (!$result || mysqli_num_rows($result) === 0) {
        return false;
    }

    $row = mysqli_fetch_assoc($result);
    return (int) $row["stok"] > 0;
}

function is_valid_date($date)
{
    if ($date === "") {
        return false;
    }

    $parsed = DateTime::createFromFormat("Y-m-d", $date);
    return $parsed && $parsed->format("Y-m-d") === $date;
}

function normalize_nullable_date($date)
{
    $date = trim((string) $date);
    return $date === "" ? null : $date;
}

function is_valid_loan_status($status)
{
    return in_array($status, ["dipinjam", "dikembalikan"], true);
}

function is_allowed_loan_date($date)
{
    if (!is_valid_date($date)) {
        return false;
    }

    $today = date("Y-m-d");
    $tomorrow = date("Y-m-d", strtotime("+1 day"));
    return $date >= $today && $date <= $tomorrow;
}

function days_since($date)
{
    if (!is_valid_date($date)) {
        return 0;
    }

    $start = new DateTime($date);
    $today = new DateTime(date("Y-m-d"));
    return (int) $start->diff($today)->format("%a");
}

function calculate_due_date($loanDate)
{
    if (!is_valid_date($loanDate)) {
        return "";
    }

    $date = new DateTime($loanDate);
    $date->modify("+7 days");
    return $date->format("Y-m-d");
}

function is_loan_late($status, $dueDate)
{
    if ($status !== "dipinjam" || !is_valid_date($dueDate)) {
        return false;
    }

    $today = new DateTime(date("Y-m-d"));
    $due = new DateTime($dueDate);
    return $today > $due;
}

function late_days($status, $dueDate)
{
    if (!is_loan_late($status, $dueDate)) {
        return 0;
    }

    $today = new DateTime(date("Y-m-d"));
    $due = new DateTime($dueDate);
    return (int) $due->diff($today)->format("%a");
}
