<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";

// Ambil ID dari URL
$id = $_GET["id"];

// Query delete
$query = "DELETE FROM user WHERE id_user = '$id'";
if (mysqli_query($koneksi, $query)) {
    header("Location: anggota.php?pesan=hapus");
} else {
    echo "Error: " . mysqli_error($koneksi);
}
?>
