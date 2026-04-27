<?php
// Pastikan session aktif agar data login dan token bisa dipakai.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function app_e($value)
{
    // Ubah teks biasa menjadi aman saat ditampilkan ke HTML.
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function app_csrf_token()
{
    // Buat token form satu kali lalu simpan di session.
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function app_verify_csrf($token)
{
    // Cocokkan token dari form dengan token di session.
    $sessionToken = $_SESSION["csrf_token"] ?? "";
    return is_string($token) &&
        $sessionToken !== "" &&
        hash_equals($sessionToken, $token);
}

function app_require_post_and_csrf($redirectTarget)
{
    // Tolak request jika bukan POST atau token tidak cocok.
    if (
        $_SERVER["REQUEST_METHOD"] !== "POST" ||
        !app_verify_csrf($_POST["csrf_token"] ?? "")
    ) {
        header("Location: " . $redirectTarget);
        exit();
    }
}
