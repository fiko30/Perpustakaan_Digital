<?php
// Template layout dasar halaman anggota (header, sidebar, konten).
require_once __DIR__ . "/_anggota_utils.php";

function anggota_page_start($title, $activeMenu, $anggota, $extraStyles = "")
{
    // Tentukan tema warna berdasarkan jenis kelamin.
    $jenisKelamin = $anggota["jenis_kelamin"] ?? "";
    $isFemale = $jenisKelamin === "Perempuan";
    $themeClass = $isFemale ? "theme-female" : "theme-male";
    $profileIcon = $isFemale ? "fa-user-nurse" : "fa-user-tie";
    $notifBelumBaca = notif_jumlah_belum_dibaca_anggota(
        (int) ($anggota["id_user"] ?? 0),
    );
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo app_e($title); ?> - Perpustakaan Digital</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            * {  margin: 0; padding: 0; box-sizing: border-box;  }
            html, body { margin: 0 !important; padding: 0 !important; }

            :root {
                --header-height: 70px;
                --bg-soft: #f4f8ff;
                --bg-soft-2: #eef3ff;
                --text-main: #20324c;
                --text-muted: #607795;
                --card-bg: #ffffff;
                --border-soft: #dce8f8;
                --shadow-soft: 0 8px 24px rgba(19, 42, 78, 0.10);
                --header-link: #2a7de1;
            }

            body.theme-male {
                --primary: #2a7de1;
                --primary-2: #5b66db;
                --sidebar-1: #223b5d;
                --sidebar-2: #2f3f68;
                --sidebar-3: #4d3e73;
                --chip-icon: #66b7ff;
                --table-head-1: #2a7de1;
                --table-head-2: #5b66db;
                --focus-ring: rgba(42, 125, 225, 0.18);
            }

            body.theme-female {
                --primary: #e052a0;
                --primary-2: #f15bb5;
                --sidebar-1: #5e2d59;
                --sidebar-2: #75406f;
                --sidebar-3: #9a4b7e;
                --chip-icon: #ffd0ea;
                --table-head-1: #e052a0;
                --table-head-2: #f15bb5;
                --focus-ring: rgba(224, 82, 160, 0.20);
            }

            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(180deg, var(--bg-soft) 0%, var(--bg-soft-2) 100%);
                color: var(--text-main);
            }

            .header-nav {
                background: #fff;
                padding: 10px 30px;
                border-bottom: 1px solid var(--border-soft);
                box-shadow: 0 3px 12px rgba(25, 53, 93, 0.08);
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                z-index: 20;
                margin: 0;
                height: var(--header-height);
                box-sizing: border-box;
            }

            .header-container {
                max-width: 1400px;
                height: 100%;
                margin: 0 auto;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .header-left {
                display: flex;
                align-items: center;
            }

            .logo-container {
                display: flex;
                align-items: center;
                gap: 12px;
            }

            .school-logo {
                width: 45px;
                height: 45px;
                object-fit: contain;
            }

            .app-name {
                color: var(--primary);
                font-size: 24px;
                font-weight: 700;
                margin: 0;
                line-height: 1.1;
            }

            .user-info {
                color: #4b607f;
                font-weight: 600;
                font-size: 14px;
            }

            .user-info a {
                color: var(--header-link);
                text-decoration: none;
                font-weight: 700;
            }

            .user-info a:hover { text-decoration: underline; }

            .layout {
                display: block;
                min-height: calc(100vh - var(--header-height));
                margin-top: var(--header-height);
            }

            .sidebar {
                background: linear-gradient(180deg, var(--sidebar-1) 0%, var(--sidebar-2) 52%, var(--sidebar-3) 100%);
                color: #dce7f7;
                padding: 18px 14px;
                box-shadow: 4px 0 18px rgba(21, 43, 73, 0.14);
                min-height: calc(100vh - var(--header-height));
                width: 260px;
                position: fixed;
                top: var(--header-height);
                left: 0;
                overflow-y: auto;
            }

            .profile-chip {
                display: flex;
                gap: 12px;
                align-items: center;
                padding: 14px;
                border: 1px solid rgba(255, 255, 255, 0.22);
                background: rgba(255, 255, 255, 0.08);
                border-radius: 12px;
                margin-bottom: 16px;
                min-height: 82px;
            }

            .profile-chip i {
                font-size: 34px;
                color: var(--chip-icon);
            }

            .profile-chip .profile-chip-text {
                min-width: 0;
                display: grid;
                gap: 4px;
            }

            .profile-chip strong {
                color: #ffffff;
                display: block;
                line-height: 1.25;
                word-break: break-word;
            }

            .profile-chip span {
                opacity: 0.9;
                font-size: 13px;
                line-height: 1.2;
                word-break: break-word;
            }

            .sidebar nav { display: grid; gap: 6px; }

            .sidebar nav a {
                color: #eef4ff;
                text-decoration: none;
                padding: 10px 12px;
                border-radius: 10px;
                display: block;
                transition: background 0.2s ease, transform 0.2s ease;
                font-weight: 600;
                font-size: 14px;
            }

            .sidebar nav a i { margin-right: 8px; }
            .notif-badge {
                display: inline-block;
                margin-left: 8px;
                min-width: 20px;
                height: 20px;
                line-height: 20px;
                border-radius: 999px;
                background: #ef4444;
                color: #ffffff;
                text-align: center;
                font-size: 11px;
                font-weight: 700;
                padding: 0 6px;
                vertical-align: middle;
            }

            .sidebar nav a:hover,
            .sidebar nav a.active {
                background: linear-gradient(135deg, var(--primary) 0%, var(--primary-2) 100%);
                transform: translateX(3px);
            }

            .content {
                margin-left: 260px;
                padding: 24px;
            }

            .content-shell {
                width: 100%;
                max-width: 1380px;
                margin: 0 auto;
            }

            .content-shell > :first-child {
                margin-top: 0 !important;
            }

            .hero-banner {
                background: linear-gradient(135deg, var(--primary) 0%, var(--primary-2) 100%);
                color: #ffffff;
                border-radius: 16px;
                padding: 22px;
                margin-bottom: 18px;
                box-shadow: 0 10px 26px rgba(33, 73, 128, 0.20);
            }

            .hero-banner h2 { margin: 0 0 8px; font-size: 28px; }
            .hero-banner p { margin: 0; opacity: 0.95; }

            .card {
                background: var(--card-bg);
                border-radius: 14px;
                box-shadow: var(--shadow-soft);
                border: 1px solid var(--border-soft);
                padding: 18px;
                margin-bottom: 18px;
            }

            .card h3 { margin: 0 0 12px; color: #2d4568; }

            .grid-2 {
                display: grid;
                grid-template-columns: repeat(2, minmax(200px, 1fr));
                gap: 14px;
            }

            .info-row {
                background: linear-gradient(135deg, #f8fcff 0%, #eff6ff 100%);
                border: 1px solid #dce9f8;
                border-radius: 10px;
                padding: 12px;
            }

            .muted { color: var(--text-muted); }

            .table-wrap { overflow-x: auto; }
            table { width: 100%; border-collapse: collapse; }
            th, td {
                padding: 11px;
                border-bottom: 1px solid #e8eff8;
                text-align: left;
                vertical-align: middle;
            }
            th {
                background: linear-gradient(135deg, var(--table-head-1) 0%, var(--table-head-2) 100%);
                color: #ffffff;
            }
            tbody tr:hover { background: #f5f9ff; }

            .badge {
                padding: 4px 10px;
                border-radius: 999px;
                font-size: 12px;
                font-weight: 700;
                display: inline-block;
            }
            .badge.pinjam { background: #fff1d1; color: #8a5c00; }
            .badge.kembali { background: #dff7e7; color: #1e6e35; }
            .badge.habis { background: #ffe2e8; color: #9f1f35; }
            .badge.tersedia { background: #dff2ff; color: #0f6797; }

            .form-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(220px, 1fr));
                gap: 12px;
            }
            .form-grid .full { grid-column: 1 / -1; }

            label {
                display: block;
                font-weight: 700;
                margin-bottom: 6px;
                color: #35506f;
            }

            input, select, textarea {
                width: 100%;
                padding: 10px;
                border: 1px solid #ccddef;
                border-radius: 10px;
                font-size: 14px;
                background: #f9fcff;
            }

            input:focus, select:focus, textarea:focus {
                outline: none;
                border-color: var(--primary);
                box-shadow: 0 0 0 3px var(--focus-ring);
            }

            textarea { min-height: 90px; }

            .btn {
                border: 0;
                border-radius: 10px;
                padding: 10px 14px;
                cursor: pointer;
                font-weight: 700;
                text-decoration: none;
                display: inline-block;
                font-size: 14px;
            }

            .btn-primary {
                background: linear-gradient(135deg, var(--primary) 0%, var(--primary-2) 100%);
                color: #fff;
            }

            .btn-danger {
                background: linear-gradient(135deg, #d6455d 0%, #ff5f7a 100%);
                color: #fff;
            }

            .btn-ghost {
                background: #eef4fd;
                color: #2c527e;
                border: 1px solid #d4e4f8;
            }

            .btn:hover { filter: brightness(1.04); }

            .inline-form { display: inline; }

            .alert {
                padding: 12px;
                border-radius: 10px;
                margin-bottom: 14px;
                font-weight: 600;
            }
            .alert.success {
                background: #e4f8ec;
                color: #1f6b35;
                border-left: 4px solid #2ca95a;
            }
            .alert.error {
                background: #ffedf0;
                color: #9b2238;
                border-left: 4px solid #d94a67;
            }

            <?php
            // Tambahkan CSS tambahan khusus halaman tertentu.
            echo $extraStyles;
    ?>

            @media (max-width: 1000px) {
                .layout { margin-top: var(--header-height); }
                .sidebar {
                    position: static;
                    width: auto;
                    min-height: auto;
                }
                .content {
                    margin-left: 0;
                    padding: 16px;
                }
                .grid-2, .form-grid { grid-template-columns: 1fr; }
                :root { --header-height: 62px; }
                .header-nav { padding: 10px 20px; }
                .school-logo { width: 40px; height: 40px; }
                .logo-container { gap: 10px; }
                .app-name { font-size: 20px; }
            }
        </style>
    </head>
    <body class="<?php echo $themeClass; ?>">
        <header class="header-nav">
            <div class="header-container">
                <div class="header-left">
                    <div class="logo-container">
                        <img src="../assets/logo-smkn40.png" alt="Logo SMKN 40" class="school-logo">
                        <h1 class="app-name">Perpustakaan Digital</h1>
                    </div>
                </div>
                <div class="user-info">
                    <i class="fas fa-user"></i>
                    <?php echo app_e($anggota["nama"]); ?> |
                    <a href="../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');">Keluar</a>
                </div>
            </div>
        </header>

        <div class="layout">
            <aside class="sidebar">
                <div class="profile-chip">
                    <i class="fas <?php echo $profileIcon; ?>"></i>
                    <div class="profile-chip-text">
                        <strong><?php echo app_e($anggota["nama"]); ?></strong>
                        <span>@<?php echo app_e($anggota["username"]); ?></span>
                    </div>
                </div>
                <nav>
                    <a href="halaman_anggota.php" class="<?php echo $activeMenu ===
                    "dashboard"
                        ? "active"
                        : ""; ?>"><i class="fas fa-house"></i> Beranda</a>
                    <a href="profil.php" class="<?php echo $activeMenu ===
                    "profil"
                        ? "active"
                        : ""; ?>"><i class="fas fa-id-card"></i> Profil Saya</a>
                    <a href="daftar_buku.php" class="<?php echo $activeMenu ===
                    "buku"
                        ? "active"
                        : ""; ?>"><i class="fas fa-book"></i> Daftar Buku</a>
                    <a href="notifikasi.php" class="<?php echo $activeMenu ===
                    "notifikasi"
                        ? "active"
                        : ""; ?>"><i class="fas fa-bell"></i> Notifikasi<?php if ($notifBelumBaca > 0): ?> <span class="notif-badge"><?php echo (int) $notifBelumBaca; ?></span><?php endif; ?></a>
                    <a href="riwayat_pinjam.php" class="<?php echo $activeMenu ===
                    "riwayat"
                        ? "active"
                        : ""; ?>"><i class="fas fa-clock-rotate-left"></i> Riwayat Pinjam</a>
                    <a href="../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');"><i class="fas fa-right-from-bracket"></i> Keluar</a>
                </nav>
            </aside>
            <main class="content">
                <div class="content-shell">
    <?php
}

function anggota_page_end()
{
    // Penutup template halaman anggota.
    ?>
                </div>
            </main>
        </div>
    </body>
    </html>
    <?php
}
