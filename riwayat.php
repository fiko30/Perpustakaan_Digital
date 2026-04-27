<?php
session_start();

if (!isset($_SESSION["level"]) || $_SESSION["level"] !== "anggota") {
    header("Location: index.php");
    exit();
}

header("Location: anggota/riwayat_pinjam.php");
exit();
