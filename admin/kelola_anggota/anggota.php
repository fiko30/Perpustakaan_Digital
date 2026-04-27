<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
require_once __DIR__ . "/../_notif_count.php";

// Saring data berdasarkan level dan pencarian.
$filter = isset($_GET["filter"]) ? $_GET["filter"] : "all";
$search = trim($_GET["search"] ?? "");
$escaped_search = mysqli_real_escape_string($koneksi, $search);

if ($filter !== "admin" && $filter !== "anggota") {
    $filter = "all";
}

$where = [];
if ($filter === "admin") {
    $where[] = "level='admin'";
} elseif ($filter === "anggota") {
    $where[] = "level='anggota'";
}
if ($search !== "") {
    $where[] = "(nama LIKE '%$escaped_search%' OR username LIKE '%$escaped_search%')";
}

$query = "SELECT * FROM user";
if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}
$query .= " ORDER BY 
          CASE 
            WHEN level = 'admin' THEN 0 
            WHEN level = 'anggota' THEN 1 
          END ASC, 
          nama ASC";

$result = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kelola Anggota - Perpustakaan Digital</title>
    <link rel="stylesheet" type="text/css" href="../../assets/css/penerapan.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f6fa;
            overflow-x: hidden;
        }
        .header-nav {
            background-color: white;
            padding: 10px 30px;
            border-bottom: 1px solid #eee;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            z-index: 1000;
        }
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .school-logo { width: 45px; height: 45px; object-fit: contain; }
        .header-left .app-name {
        font-size: 24px;
        font-weight: 700;
        color: #2aa7e2;
        margin: 0;
        line-height: 1.1;
        }
        
        .header-right .user-info { font-size: 14px; color: #666; }
        .header-right .user-info a {
            color: #2aa7e2;
            text-decoration: none;
            margin-left: 10px;
        }
        .sidebar {
            width: 250px;
            min-width: 250px;
            max-width: 250px;
            background-color: #2c3e50;
            color: white;
            padding: 20px 0;
            position: fixed;
            top: 70px;
            left: 0;
            height: calc(100vh - 70px);
            overflow-y: hidden;
            z-index: 999;
        }
        .user-profile {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #34495e;
            margin-bottom: 20px;
        }
        .user-profile i { font-size: 50px; color: #3498db; margin-bottom: 10px; }
        .user-profile span {
            display: block;
            font-weight: 600;
            font-size: 16px;
            color: #3498db;
        }
        .sidebar h3 {
            margin: 20px 20px 15px 20px;
            color: #95a5a6;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li { margin-bottom: 5px; }
        .sidebar ul li a {
            display: block;
            padding: 12px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 15px;
        }
        .sidebar ul li a i { margin-right: 10px; width: 20px; text-align: center; }
        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background-color: #3498db;
            color: white;
            padding-left: 25px;
        }
        .main-container { display: flex; min-height: calc(100vh - 70px); }
        .content {
            flex: 1;
            margin-left: 250px;
            margin-top: 70px;
            padding: 30px;
            background-color: #f5f6fa;
            min-height: calc(100vh - 70px);
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .page-header h2 { color: #333; margin: 0; }
        .filter-container { display: flex; gap: 10px; align-items: center; }
        .toolbar-form {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .filter-label { font-weight: 600; color: #333; }
        .filter-select {
            padding: 8px 15px;
            border: 2px solid #2aa7e2;
            border-radius: 5px;
            background-color: white;
            color: #333;
            font-size: 14px;
            cursor: pointer;
        }
        .btn-add {
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
        }
        .search-input {
            padding: 8px 12px;
            border: 2px solid #d9e2ec;
            border-radius: 5px;
            min-width: 230px;
        }
        .btn-search,
        .btn-reset {
            border: none;
            padding: 9px 14px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
        }
        .btn-search {
            background: #2aa7e2;
            color: white;
        }
        .btn-reset {
            background: #6c757d;
            color: white;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            border-left: 4px solid #28a745;
        }
        
        /* Atur tampilan tabel agar teks tidak bertumpuk. */
        .table-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            table-layout: fixed; /* Lebar kolom tetap. */
        }
        table thead { background-color: #2aa7e2; color: white; }
        table th, table td {
            padding: 15px 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
            height: 60px;
            overflow: hidden; /* Sembunyikan isi yang keluar. */
        }
        
        /* Atur lebar kolom. */
        table th:nth-child(1), table td:nth-child(1) { width: 60px; text-align: center; }
        table th:nth-child(2), table td:nth-child(2) { width: 80px; text-align: center; }
        table th:nth-child(3), table td:nth-child(3) { width: 260px; }
        table th:nth-child(4), table td:nth-child(4) { width: 120px; }
        
        /* Pecah teks email yang panjang. */
        table th:nth-child(5), table td:nth-child(5) { 
            width: 200px; 
            word-break: break-all; /* Pecah email panjang. */
            overflow-wrap: break-word;
        }
        
        table th:nth-child(6), table td:nth-child(6) { width: 150px; }
        table th:nth-child(7), table td:nth-child(7) { width: 100px; text-align: center; }
        table th:nth-child(8), table td:nth-child(8) { width: 140px; text-align: center; }
        
        table tbody tr:hover { background-color: #f8f9fa; }
        table tbody tr:last-child td { border-bottom: none; }
        
        .profil-cell { text-align: center; }
        .default-profil {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background-color: #e9ecef;
            color: #6c757d;
            font-size: 20px;
            cursor: pointer;
        }
        .default-profil.male {
            background-color: #eaf3ff;
            color: #1f6feb;
        }
        .default-profil.female {
            background-color: #ffeaf4;
            color: #e83e8c;
        }
        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-block;
        }
        .badge.admin { background-color: #dc3545; color: white; }
        .badge.anggota { background-color: #17a2b8; color: white; }
        .aksi { display: flex; gap: 6px; align-items: center; justify-content: center; }
        .btn-view, .btn-edit, .btn-hapus {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            border: none;
            cursor: pointer;
        }
        .btn-view { background-color: #17a2b8; }
        .btn-edit { background-color: #ffc107; color: #333; }
        .btn-hapus { background-color: #dc3545; }
        .btn-view:hover, .btn-edit:hover, .btn-hapus:hover { opacity: 0.9; transform: translateY(-2px); }
        
        /* ========== MODAL PROFILE ========== */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
        }
        .close { color: #aaa; float: right; font-size: 28px; cursor: pointer; }
        .profile-header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #2aa7e2;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            margin: 0 auto 15px;
        }
        .profile-name { font-size: 24px; font-weight: 600; color: #333; margin: 0; }
        .profile-level {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-top: 10px;
        }
        .profile-level.admin { background-color: #dc3545; color: white; }
        .profile-level.anggota { background-color: #17a2b8; color: white; }
        .profile-info { display: flex; flex-direction: column; gap: 15px; }
        .profile-item { display: flex; align-items: center; gap: 10px; }
        .profile-label {
            font-weight: 600;
            color: #666;
            min-width: 130px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .profile-label i { width: 20px; text-align: center; }
        .profile-label-text { white-space: nowrap; }
        .profile-colon { color: #666; font-weight: 600; margin-right: 10px; }
        .profile-value { color: #333; flex: 1; word-break: break-word; }
        .gender-badge {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .gender-badge.male { color: #1f6feb; }
        .gender-badge.female { color: #e83e8c; }
        .nama-cell {
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; top: 0; height: auto; }
            .content { margin-left: 0; }
            .header-nav { padding: 10px 30px; }
        }
    </style>
</head>
<body>
    <header class="header-nav">
        <div class="header-container">
            <div class="header-left">
                <div class="logo-container">
                    <img src="../../assets/logo-smkn40.png" alt="Logo SMKN 40" class="school-logo">
                    <h1 class="app-name">Perpustakaan Digital</h1>
                </div>
            </div>
            <div class="header-right">
                <span class="user-info">
                    <i class="fas fa-user-shield"></i>
                    <?php echo htmlspecialchars($_SESSION["nama"]); ?> (Admin) |
                    <a href="../../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');">Keluar</a>
                </span>
            </div>
        </div>
    </header>

    <div class="main-container">
        <div class="sidebar">
            <div class="user-profile">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION["nama"]); ?></span>
            </div>
            <h3>Menu Admin</h3>
            <ul>
                <li><a href="../halaman_admin.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a href="anggota.php" class="active"><i class="fas fa-users"></i> Kelola Anggota</a></li>
                <li><a href="../kelola_buku/buku.php"><i class="fas fa-book"></i> Kelola Buku</a></li>
                <li><a href="../kelola_kategori/kategori.php"><i class="fas fa-tags"></i> Kelola Kategori</a></li>
                <li><a href="../kelola_peminjaman/daftarpeminjaman_admin.php"><i class="fas fa-exchange-alt"></i> Kelola Peminjaman</a></li>
                <li><a href="../notifikasi.php"><i class="fas fa-bell"></i> Notifikasi<?php if (
                    $notifBelumDibaca > 0
                ): ?> <span style="display:inline-block;margin-left:8px;min-width:20px;height:20px;line-height:20px;border-radius:999px;background:#ef4444;color:#fff;text-align:center;font-size:11px;font-weight:700;padding:0 6px;vertical-align:middle;"><?php echo (int) $notifBelumDibaca; ?></span><?php endif; ?></a></li>
                <li><a href="../../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
            </ul>
        </div>

        <div class="content">
            <div class="page-header">
                <h2><i class="fas fa-users"></i> Kelola Anggota</h2>
                <div style="display: flex; gap: 15px; align-items: center;">
                    <form method="get" class="toolbar-form">
                        <div class="filter-container">
                            <span class="filter-label"><i class="fas fa-filter"></i> Saring:</span>
                            <select class="filter-select" name="filter">
                                <option value="all" <?php echo $filter == "all"
                                    ? "selected"
                                    : ""; ?>>Semua</option>
                                <option value="admin" <?php echo $filter ==
                                "admin"
                                    ? "selected"
                                    : ""; ?>>Admin</option>
                                <option value="anggota" <?php echo $filter ==
                                "anggota"
                                    ? "selected"
                                    : ""; ?>>Anggota</option>
                            </select>
                        </div>
                        <input type="text" class="search-input" name="search" placeholder="Cari nama atau username..." value="<?php echo htmlspecialchars(
                            $search,
                        ); ?>">
                        <button type="submit" class="btn-search"><i class="fas fa-search"></i> Cari</button>
                        <a href="anggota.php" class="btn-reset"><i class="fas fa-rotate-left"></i> Atur Ulang</a>
                    </form>
                    <a href="tambah_anggota.php" class="btn-add">
                        <i class="fas fa-plus"></i> Tambah Anggota
                    </a>
                </div>
            </div>

            <?php if (isset($_GET["pesan"])) {
                if ($_GET["pesan"] == "berhasil") {
                    echo "<div class='alert-success'>Data berhasil disimpan!</div>";
                } elseif ($_GET["pesan"] == "update") {
                    echo "<div class='alert-success'>Data berhasil diupdate!</div>";
                } elseif ($_GET["pesan"] == "hapus") {
                    echo "<div class='alert-success'>Data berhasil dihapus!</div>";
                }
            } ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Profil</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Level</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($result)) { ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td class="profil-cell">
                                <?php
                                $isFemale =
                                    ($row["jenis_kelamin"] ?? "") ===
                                    "Perempuan";
                                $profileClass = $isFemale ? "female" : "male";
                                $profileIcon = $isFemale
                                    ? "fa-person-dress"
                                    : "fa-person";
                                ?>
                                <i class="fas <?php echo $profileIcon; ?> default-profil <?php echo $profileClass; ?>" onclick="showProfile(<?php echo htmlspecialchars(
    json_encode($row),
); ?>)"></i>
                            </td>
                            <td>
                                <div class="nama-cell">
                                    <span><?php echo htmlspecialchars(
                                        $row["nama"],
                                    ); ?></span>
                                    <?php if (
                                        ($row["jenis_kelamin"] ?? "") ===
                                        "Laki-Laki"
                                    ): ?>
                                        <span class="gender-badge male">&#9679; Laki-Laki</span>
                                    <?php elseif (
                                        ($row["jenis_kelamin"] ?? "") ===
                                        "Perempuan"
                                    ): ?>
                                        <span class="gender-badge female">&#9679; Perempuan</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars(
                                $row["username"],
                            ); ?></td>
                            <td><?php echo htmlspecialchars(
                                $row["email"],
                            ); ?></td>
                            <td><?php echo htmlspecialchars(
                                $row["nomor_handphone"],
                            ); ?></td>
                            <td>
                                <span class="badge <?php echo $row[
                                    "level"
                                ]; ?>">
                                    <?php echo ucfirst($row["level"]); ?>
                                </span>
                            </td>
                            <td class="aksi">
                                <button onclick="showProfile(<?php echo htmlspecialchars(
                                    json_encode($row),
                                ); ?>)" class="btn-view" title="Lihat Profil">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="edit_anggota.php?id=<?php echo $row[
                                    "id_user"
                                ]; ?>" class="btn-edit" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="proses_hapus_anggota.php?id=<?php echo $row[
                                    "id_user"
                                ]; ?>" 
                                   class="btn-hapus" 
                                   title="Hapus"
                                   onclick="return confirm('Yakin ingin menghapus data ini?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL PROFILE -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <div class="profile-header">
                <div class="profile-avatar" id="modalAvatar"><i class="fas fa-person"></i></div>
                <h2 class="profile-name" id="modalNama"></h2>
                <span class="profile-level" id="modalLevel"></span>
            </div>
            <div class="profile-info">
                <div class="profile-item">
                    <div class="profile-label"><i class="fas fa-user"></i><span class="profile-label-text">Username</span></div>
                    <span class="profile-colon">:</span>
                    <div class="profile-value" id="modalUsername"></div>
                </div>
                <div class="profile-item">
                    <div class="profile-label"><i class="fas fa-envelope"></i><span class="profile-label-text">Email</span></div>
                    <span class="profile-colon">:</span>
                    <div class="profile-value" id="modalEmail"></div>
                </div>
                <div class="profile-item">
                    <div class="profile-label"><i class="fas fa-lock"></i><span class="profile-label-text">Password</span></div>
                    <span class="profile-colon">:</span>
                    <div class="profile-value" id="modalPassword"></div>
                </div>
                <div class="profile-item">
                    <div class="profile-label"><i class="fas fa-venus-mars"></i><span class="profile-label-text">Jenis Kelamin</span></div>
                    <span class="profile-colon">:</span>
                    <div class="profile-value" id="modalJenisKelamin"></div>
                </div>
                <div class="profile-item">
                    <div class="profile-label"><i class="fas fa-phone"></i><span class="profile-label-text">No. Telepon</span></div>
                    <span class="profile-colon">:</span>
                    <div class="profile-value" id="modalTelepon"></div>
                </div>
                <div class="profile-item">
                    <div class="profile-label"><i class="fas fa-map-marker-alt"></i><span class="profile-label-text">Alamat</span></div>
                    <span class="profile-colon">:</span>
                    <div class="profile-value" id="modalAlamat"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showProfile(userData) {
            document.getElementById('modalNama').textContent = userData.nama;
            document.getElementById('modalUsername').textContent = userData.username;
            document.getElementById('modalEmail').textContent = userData.email;
            document.getElementById('modalPassword').textContent = userData.password || '-';
            document.getElementById('modalTelepon').textContent = userData.nomor_handphone;
            document.getElementById('modalJenisKelamin').textContent = userData.jenis_kelamin ? userData.jenis_kelamin : '-';
            document.getElementById('modalAlamat').textContent = userData.alamat || '-';
            var avatar = document.getElementById('modalAvatar');
            if (userData.jenis_kelamin === 'Perempuan') {
                avatar.style.backgroundColor = '#e83e8c';
                avatar.innerHTML = '<i class="fas fa-person-dress"></i>';
            } else {
                avatar.style.backgroundColor = '#2aa7e2';
                avatar.innerHTML = '<i class="fas fa-person"></i>';
            }
            var levelBadge = document.getElementById('modalLevel');
            levelBadge.textContent = userData.level.toUpperCase();
            levelBadge.className = 'profile-level ' + userData.level;
            document.getElementById('profileModal').style.display = 'block';
        }
        function closeModal() {
            document.getElementById('profileModal').style.display = 'none';
        }
        window.onclick = function(event) {
            if (event.target == document.getElementById('profileModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html>



