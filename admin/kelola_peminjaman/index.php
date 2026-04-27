<?php
$query =
    isset($_SERVER["QUERY_STRING"]) && $_SERVER["QUERY_STRING"] !== ""
        ? "?" . $_SERVER["QUERY_STRING"]
        : "";
header("Location: daftarpeminjaman_admin.php" . $query);
exit();
?>
