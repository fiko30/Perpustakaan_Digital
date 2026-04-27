<?php
// Utilitas notifikasi sederhana untuk admin dan anggota.

function notif_setup_table()
{
    static $ready = false;
    global $koneksi;

    if ($ready || !$koneksi) {
        return;
    }

    // Buat tabel notifikasi otomatis jika belum ada.
    $sql = "CREATE TABLE IF NOT EXISTS notifikasi (
        id_notifikasi INT AUTO_INCREMENT PRIMARY KEY,
        tujuan_role ENUM('admin','anggota') NOT NULL,
        tujuan_id INT NULL,
        pengirim_role ENUM('admin','anggota','sistem') NOT NULL DEFAULT 'sistem',
        pengirim_id INT NULL,
        judul VARCHAR(255) NOT NULL,
        pesan TEXT NOT NULL,
        jenis VARCHAR(50) NULL,
        referensi_id INT NULL,
        dibaca TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_tujuan (tujuan_role, tujuan_id, created_at),
        INDEX idx_dibaca (tujuan_role, tujuan_id, dibaca)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    mysqli_query($koneksi, $sql);
    $ready = true;
}

function notif_kirim(
    $tujuanRole,
    $tujuanId,
    $judul,
    $pesan,
    $pengirimRole = "sistem",
    $pengirimId = null,
    $jenis = "umum",
    $referensiId = null,
) {
    global $koneksi;

    notif_setup_table();

    // Bersihkan nilai teks sebelum dikirim ke query.
    $tujuanRole = mysqli_real_escape_string($koneksi, (string) $tujuanRole);
    $pengirimRole = mysqli_real_escape_string($koneksi, (string) $pengirimRole);
    $judul = mysqli_real_escape_string($koneksi, (string) $judul);
    $pesan = mysqli_real_escape_string($koneksi, (string) $pesan);
    $jenis = mysqli_real_escape_string($koneksi, (string) $jenis);

    $tujuanIdSql = $tujuanId === null ? "NULL" : (int) $tujuanId;
    $pengirimIdSql = $pengirimId === null ? "NULL" : (int) $pengirimId;
    $referensiSql = $referensiId === null ? "NULL" : (int) $referensiId;

    $insert = "INSERT INTO notifikasi
        (tujuan_role, tujuan_id, pengirim_role, pengirim_id, judul, pesan, jenis, referensi_id)
        VALUES
        ('$tujuanRole', $tujuanIdSql, '$pengirimRole', $pengirimIdSql, '$judul', '$pesan', '$jenis', $referensiSql)";

    return mysqli_query($koneksi, $insert);
}

function notif_ambil_admin($limit = 200, $idUser = null)
{
    global $koneksi;
    notif_setup_table();

    // Ambil notifikasi admin, baik umum maupun khusus admin tertentu.
    $limit = max(1, (int) $limit);
    $wherePersonal = "";
    if ($idUser !== null) {
        $idUser = (int) $idUser;
        $wherePersonal = " AND (tujuan_id IS NULL OR tujuan_id = $idUser)";
    }

    return mysqli_query(
        $koneksi,
        "SELECT * FROM notifikasi WHERE tujuan_role = 'admin'$wherePersonal ORDER BY created_at DESC, id_notifikasi DESC LIMIT $limit",
    );
}

function notif_ambil_semua($limit = 500)
{
    global $koneksi;
    notif_setup_table();

    $limit = max(1, (int) $limit);
    return mysqli_query(
        $koneksi,
        "SELECT n.*, u.nama AS nama_tujuan, p.nama AS nama_pengirim
         FROM notifikasi n
         LEFT JOIN user u
            ON n.tujuan_role = 'anggota'
           AND n.tujuan_id = u.id_user
         LEFT JOIN user p
            ON n.pengirim_id = p.id_user
         ORDER BY n.created_at DESC, n.id_notifikasi DESC
         LIMIT $limit",
    );
}

function notif_ambil_anggota($idUser, $limit = 200)
{
    global $koneksi;
    notif_setup_table();

    // Ambil notifikasi milik satu anggota.
    $idUser = (int) $idUser;
    $limit = max(1, (int) $limit);
    return mysqli_query(
        $koneksi,
        "SELECT n.*, p.nama AS nama_pengirim
         FROM notifikasi n
         LEFT JOIN user p ON n.pengirim_id = p.id_user
         WHERE n.tujuan_role = 'anggota'
           AND n.tujuan_id = $idUser
         ORDER BY n.created_at DESC, n.id_notifikasi DESC
         LIMIT $limit",
    );
}

function notif_tandai_dibaca_admin($idUser = null)
{
    global $koneksi;
    notif_setup_table();

    // Tandai notifikasi admin sebagai sudah dibaca.
    if ($idUser !== null) {
        $idUser = (int) $idUser;
        mysqli_query(
            $koneksi,
            "UPDATE notifikasi SET dibaca = 1 WHERE tujuan_role = 'admin' AND (tujuan_id IS NULL OR tujuan_id = $idUser) AND dibaca = 0",
        );
        return;
    }

    mysqli_query(
        $koneksi,
        "UPDATE notifikasi SET dibaca = 1 WHERE tujuan_role = 'admin' AND dibaca = 0",
    );
}

function notif_tandai_dibaca_anggota($idUser)
{
    global $koneksi;
    notif_setup_table();

    // Tandai semua notifikasi anggota ini sebagai sudah dibaca.
    $idUser = (int) $idUser;
    mysqli_query(
        $koneksi,
        "UPDATE notifikasi SET dibaca = 1 WHERE tujuan_role = 'anggota' AND tujuan_id = $idUser AND dibaca = 0",
    );
}

function notif_jumlah_belum_dibaca_admin($idUser = null)
{
    global $koneksi;
    notif_setup_table();

    $wherePersonal = "";
    if ($idUser !== null) {
        $idUser = (int) $idUser;
        $wherePersonal = " AND (tujuan_id IS NULL OR tujuan_id = $idUser)";
    }

    $result = mysqli_query(
        $koneksi,
        "SELECT COUNT(*) AS total FROM notifikasi WHERE tujuan_role = 'admin'$wherePersonal AND dibaca = 0",
    );
    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int) ($row["total"] ?? 0);
}

function notif_jumlah_belum_dibaca_anggota($idUser)
{
    global $koneksi;
    notif_setup_table();

    $idUser = (int) $idUser;
    $result = mysqli_query(
        $koneksi,
        "SELECT COUNT(*) AS total FROM notifikasi WHERE tujuan_role = 'anggota' AND tujuan_id = $idUser AND dibaca = 0",
    );
    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int) ($row["total"] ?? 0);
}

function notif_hapus_semua()
{
    global $koneksi;
    notif_setup_table();
    return mysqli_query($koneksi, "DELETE FROM notifikasi");
}

function notif_hapus_semua_anggota($idUser)
{
    global $koneksi;
    notif_setup_table();

    $idUser = (int) $idUser;
    return mysqli_query(
        $koneksi,
        "DELETE FROM notifikasi WHERE tujuan_role = 'anggota' AND tujuan_id = $idUser",
    );
}

function notif_sudah_ada($tujuanRole, $tujuanId, $jenis, $referensiId = null)
{
    global $koneksi;
    notif_setup_table();

    // Cek apakah notifikasi sejenis dengan referensi yang sama sudah pernah dibuat.
    $tujuanRole = mysqli_real_escape_string($koneksi, (string) $tujuanRole);
    $jenis = mysqli_real_escape_string($koneksi, (string) $jenis);
    $tujuanIdSql = $tujuanId === null ? "IS NULL" : "= " . (int) $tujuanId;
    $referensiSql =
        $referensiId === null ? "IS NULL" : "= " . (int) $referensiId;

    $result = mysqli_query(
        $koneksi,
        "SELECT id_notifikasi
         FROM notifikasi
         WHERE tujuan_role = '$tujuanRole'
           AND tujuan_id $tujuanIdSql
           AND jenis = '$jenis'
           AND referensi_id $referensiSql
         LIMIT 1",
    );

    return $result && mysqli_num_rows($result) > 0;
}

function notif_kirim_ke_semua_anggota(
    $judul,
    $pesan,
    $pengirimRole = "sistem",
    $pengirimId = null,
    $jenis = "umum",
    $referensiId = null,
) {
    global $koneksi;
    notif_setup_table();

    // Kirim notifikasi yang sama ke semua user dengan level anggota.
    $resultUser = mysqli_query(
        $koneksi,
        "SELECT id_user FROM user WHERE level = 'anggota' ORDER BY id_user ASC",
    );
    if (!$resultUser) {
        return false;
    }

    $berhasil = true;
    while ($rowUser = mysqli_fetch_assoc($resultUser)) {
        $idUser = (int) ($rowUser["id_user"] ?? 0);
        if ($idUser <= 0) {
            continue;
        }

        if (
            !notif_kirim(
                "anggota",
                $idUser,
                $judul,
                $pesan,
                $pengirimRole,
                $pengirimId,
                $jenis,
                $referensiId,
            )
        ) {
            $berhasil = false;
        }
    }

    return $berhasil;
}

function notif_cari_user_anggota_by_identifier($identifier)
{
    global $koneksi;

    // Cari user anggota berdasarkan username, email, atau nama.
    $identifier = trim((string) $identifier);
    if ($identifier === "") {
        return null;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id_user, nama, username, email, password, level
         FROM user
         WHERE level = 'anggota'
           AND (username = ? OR email = ? OR nama = ?)
         LIMIT 1",
    );
    mysqli_stmt_bind_param($stmt, "sss", $identifier, $identifier, $identifier);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $user;
}

function notif_ambil_login_notice_anggota($identifier)
{
    global $koneksi;
    notif_setup_table();

    // Ambil notifikasi penting yang perlu muncul di halaman login.
    $user = notif_cari_user_anggota_by_identifier($identifier);
    if (!$user) {
        return null;
    }

    $idUser = (int) ($user["id_user"] ?? 0);
    if ($idUser <= 0) {
        return null;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT *
         FROM notifikasi
         WHERE tujuan_role = 'anggota'
           AND tujuan_id = ?
           AND jenis IN ('forgot_password_response', 'user_password_updated')
         ORDER BY created_at DESC, id_notifikasi DESC
         LIMIT 1",
    );
    mysqli_stmt_bind_param($stmt, "i", $idUser);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $notice = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$notice) {
        return null;
    }

    $notice["user"] = $user;
    return $notice;
}
