<?php
session_start();
include "../config/koneksi.php";

// Update logout_time di login_logs (hanya untuk anggota)
if (
    isset($_SESSION["id_user"]) &&
    isset($_SESSION["level"]) &&
    $_SESSION["level"] == "anggota"
) {
    try {
        $id_user = (int) $_SESSION["id_user"];
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE login_logs
            SET logout_time = NOW()
            WHERE id_user = ?
            AND logout_time IS NULL
            ORDER BY login_time DESC
            LIMIT 1",
        );
        mysqli_stmt_bind_param($stmt, "i", $id_user);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (Throwable $e) {
        // Abaikan error logging saat logout.
    }
}

// Hapus semua session
session_destroy();

// Redirect ke halaman login
header("Location: ../index.php");
exit();
?>
