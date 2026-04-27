<?php
require_once __DIR__ . "/../config/notifikasi.php";
$notifBelumDibaca = notif_jumlah_belum_dibaca_admin(
    (int) ($_SESSION["id_user"] ?? 0),
);
