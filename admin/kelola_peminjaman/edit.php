<?php
$query =
    isset($_SERVER["QUERY_STRING"]) && $_SERVER["QUERY_STRING"] !== ""
        ? "?" . $_SERVER["QUERY_STRING"]
        : "";
header("Location: edit_peminjaman.php" . $query);
exit();
?>
