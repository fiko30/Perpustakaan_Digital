<?php
// Kumpulan fungsi untuk menangani sanksi dan pelanggaran user.
require_once __DIR__ . "/koneksi.php";

function penalty_setup_table()
{
    static $ready = false;
    global $koneksi;

    if ($ready || !$koneksi) {
        return;
    }

    // Buat tabel penalty otomatis jika belum ada.
    $sql = "CREATE TABLE IF NOT EXISTS penalty_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_user INT NOT NULL,
        id_peminjaman INT NULL,
        jenis VARCHAR(50) NOT NULL DEFAULT 'late_violation',
        due_date DATE NULL,
        status ENUM('pending','blocked','resolved') NOT NULL DEFAULT 'pending',
        blocked_until DATETIME NULL,
        is_permanent TINYINT(1) NOT NULL DEFAULT 0,
        admin_id INT NULL,
        admin_note TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user (id_user),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    mysqli_query($koneksi, $sql);
    $ready = true;
}

function penalty_create_request($idUser, $idPeminjaman, $dueDate = null)
{
    global $koneksi;
    penalty_setup_table();

    // Simpan permintaan pelanggaran baru milik user.
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO penalty_requests (id_user, id_peminjaman, due_date) VALUES (?, ?, ?)",
    );
    mysqli_stmt_bind_param($stmt, "iis", $idUser, $idPeminjaman, $dueDate);
    mysqli_stmt_execute($stmt);
    $insertId = (int) mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);

    return $insertId;
}

function penalty_build_type_filter(array $types = null)
{
    global $koneksi;

    // Susun filter jenis penalty agar query bisa dipakai ulang.
    if ($types === null || empty($types)) {
        return ["", ""];
    }

    $safeTypes = [];
    foreach ($types as $type) {
        $safeTypes[] =
            "'" . mysqli_real_escape_string($koneksi, (string) $type) . "'";
    }

    return [" AND jenis IN (" . implode(", ", $safeTypes) . ")", ""];
}

function penalty_get_latest_request($idUser, array $types = null)
{
    global $koneksi;
    penalty_setup_table();

    // Ambil penalty terbaru milik user, bisa dibatasi berdasarkan jenis.
    [$typeFilter] = penalty_build_type_filter($types);

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM penalty_requests WHERE id_user = ?$typeFilter ORDER BY id DESC LIMIT 1",
    );
    mysqli_stmt_bind_param($stmt, "i", $idUser);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $request = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $request;
}

function penalty_has_pending_request($idUser, array $types = null)
{
    // Cek apakah user masih punya penalty yang menunggu keputusan admin.
    $request = penalty_get_latest_request($idUser, $types);
    return $request && $request["status"] === "pending";
}

function penalty_has_resolved_request($idUser, array $types = null)
{
    // Cek apakah penalty terbaru user sudah selesai.
    $request = penalty_get_latest_request($idUser, $types);
    return $request && $request["status"] === "resolved";
}

function penalty_has_resolved_request_for_loan(
    $idUser,
    $idPeminjaman,
    array $types = null,
) {
    global $koneksi;
    penalty_setup_table();

    // Cek apakah satu pinjaman tertentu sudah pernah disetujui atau diselesaikan.
    $idUser = (int) $idUser;
    $idPeminjaman = (int) $idPeminjaman;
    if ($idUser <= 0 || $idPeminjaman <= 0) {
        return false;
    }

    [$typeFilter] = penalty_build_type_filter($types);
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id
         FROM penalty_requests
         WHERE id_user = ?
           AND id_peminjaman = ?$typeFilter
           AND status = 'resolved'
         ORDER BY id DESC
         LIMIT 1",
    );
    mysqli_stmt_bind_param($stmt, "ii", $idUser, $idPeminjaman);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $row !== null;
}

function penalty_get_active_block($idUser, array $allowedTypes = null)
{
    global $koneksi;
    penalty_setup_table();

    // Ambil penalty aktif yang masih membuat user diblokir.
    [$typeFilter] = penalty_build_type_filter($allowedTypes);
    $now = date("Y-m-d H:i:s");

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT *
         FROM penalty_requests
         WHERE id_user = ?$typeFilter
           AND (
                status = 'pending'
                OR (
                    status = 'blocked'
                    AND (
                        is_permanent = 1
                        OR blocked_until IS NULL
                        OR blocked_until >= ?
                    )
                )
           )
         ORDER BY id DESC
         LIMIT 1",
    );
    mysqli_stmt_bind_param($stmt, "is", $idUser, $now);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $request = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $request;
}

function penalty_apply_admin_decision(
    $id,
    $adminId,
    $action,
    $days = 0,
    $note = "",
) {
    global $koneksi;
    penalty_setup_table();

    // Simpan keputusan admin terhadap satu penalty.
    $request = penalty_get_request_by_id($id);
    if (!$request) {
        return false;
    }

    $blockedUntil = null;
    $isPermanent = 0;
    $status = "resolved";

    if ($action === "block") {
        $status = "blocked";
        $isPermanent = (int) ($days < 0);
        if ($isPermanent === 1) {
            $blockedUntil = null;
        } else {
            $safeDays = max(1, (int) $days);
            $blockedUntil = date("Y-m-d H:i:s", strtotime("+{$safeDays} days"));
        }
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE penalty_requests SET status = ?, blocked_until = ?, is_permanent = ?, admin_id = ?, admin_note = ?, updated_at = NOW() WHERE id = ?",
    );
    mysqli_stmt_bind_param(
        $stmt,
        "ssiisi",
        $status,
        $blockedUntil,
        $isPermanent,
        $adminId,
        $note,
        $id,
    );
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function penalty_get_request_by_id($id)
{
    global $koneksi;
    penalty_setup_table();

    // Ambil detail penalty berdasarkan id.
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM penalty_requests WHERE id = ? LIMIT 1",
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $row;
}

function penalty_schedule_borrow_suspend(
    $idUser,
    $idPeminjaman = null,
    $dueDate = null,
) {
    global $koneksi;
    penalty_setup_table();

    // Buat sanksi tidak boleh meminjam sampai besok.
    $idUser = (int) $idUser;
    if ($idUser <= 0) {
        return false;
    }

    if (penalty_has_active_borrow_suspend($idUser)) {
        return false;
    }

    $blockedUntil = date("Y-m-d 00:00:00", strtotime("+1 day"));
    $jenis = "borrow_pause";
    $status = "blocked";
    $isPermanent = 0;
    $idPeminjamanValue = $idPeminjaman > 0 ? $idPeminjaman : 0;
    $dueDateValue = $dueDate ?: null;

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO penalty_requests (id_user, id_peminjaman, jenis, due_date, status, blocked_until, is_permanent) VALUES (?, ?, ?, ?, ?, ?, ?)",
    );
    mysqli_stmt_bind_param(
        $stmt,
        "iissssi",
        $idUser,
        $idPeminjamanValue,
        $jenis,
        $dueDateValue,
        $status,
        $blockedUntil,
        $isPermanent,
    );
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function penalty_has_active_borrow_suspend($idUser)
{
    global $koneksi;
    penalty_setup_table();

    // Cek apakah user masih terkena larangan meminjam sementara.
    $idUser = (int) $idUser;
    if ($idUser <= 0) {
        return false;
    }

    $now = date("Y-m-d H:i:s");
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id
         FROM penalty_requests
         WHERE id_user = ?
           AND jenis = 'borrow_pause'
           AND status = 'blocked'
           AND (is_permanent = 1 OR blocked_until IS NULL OR blocked_until > ?)
         ORDER BY id DESC
         LIMIT 1",
    );
    mysqli_stmt_bind_param($stmt, "is", $idUser, $now);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $row !== null;
}
