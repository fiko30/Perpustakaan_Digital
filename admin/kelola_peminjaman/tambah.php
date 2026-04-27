<?php
$query =
    isset($_SERVER["QUERY_STRING"]) && $_SERVER["QUERY_STRING"] !== ""
        ? "?" . $_SERVER["QUERY_STRING"]
        : "";
header("Location: tambahpeminjaman_admin.php" . $query);
exit();
?>
