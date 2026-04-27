<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
require_once __DIR__ . "/../_notif_count.php";

// Ambil ID anggota dari URL
$id = $_GET["id"];

// Query untuk mengambil data anggota berdasarkan ID
$query = "SELECT * FROM user WHERE id_user = '$id'";
$result = mysqli_query($koneksi, $query);
$anggota = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Anggota - Perpustakaan Digital</title>
    <link rel="stylesheet" type="text/css" href="../../assets/css/penerapan.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f6fa;
            margin: 0;
            padding: 0;
        }
        .header-nav{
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
        .main-container { display: flex; min-height: calc(100vh - 70px); }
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
            overflow-y: auto;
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
        }
        .page-header h2 { color: #333; margin: 0; }
        .btn-back {
            background-color: #6c757d;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        .btn-back:hover { background-color: #5a6268; }
        .form-container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 100%;
            overflow: hidden;
        }
        .form-group { margin-bottom: 20px; width: 100%; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        .required { color: #dc3545; }
        
        /* FORM CONTROL - FIX OVERFLOW */
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
            box-sizing: border-box; /* PENTING: Agar padding tidak menyebabkan overflow */
        }
        .form-control:focus {
            outline: none;
            border-color: #2aa7e2;
            box-shadow: 0 0 5px rgba(42, 167, 226, 0.3);
        }
        
        /* INPUT WRAPPER UNTUK PASSWORD TOGGLE - FIX OVERFLOW */
        .input-wrapper {
            position: relative;
            width: 100%;
            box-sizing: border-box;
        }
        .input-wrapper .form-control {
            width: 100%;
            padding: 10px 45px 10px 15px; /* Ruang untuk icon toggle di kanan */
            box-sizing: border-box;
        }
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            transition: color 0.3s;
            padding: 5px;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
        }
        .toggle-password:hover {
            color: #2aa7e2;
        }
        .gender-options {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .gender-option {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            cursor: pointer;
        }
        .gender-option input {
            cursor: pointer;
        }
        .gender-option.male { color: #1f6feb; }
        .gender-option.female { color: #e83e8c; }
        
        textarea.form-control { resize: vertical; }
        .foto-preview { margin-bottom: 15px; }
        .foto-anggota {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #ddd;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        .btn-save {
            background-color: #007bff;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-save:hover { background-color: #0056b3; }
        .btn-cancel {
            background-color: #6c757d;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        .btn-cancel:hover { background-color: #5a6268; }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; top: 0; height: auto; }
            .content { margin-left: 0; }
            .input-wrapper .form-control {
                padding: 10px 40px 10px 12px;
            }
            .toggle-password {
                right: 10px;
                width: 28px;
                height: 28px;
            }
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
                <li><a href="halaman_admin.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a href="anggota.php" class="active"><i class="fas fa-users"></i> Kelola Anggota</a></li>
                <li><a href="kelola_buku/buku.php"><i class="fas fa-book"></i> Kelola Buku</a></li>
                <li><a href="kelola_kategori/kategori.php"><i class="fas fa-tags"></i> Kelola Kategori</a></li>
                <li><a href="../kelola_peminjaman/daftarpeminjaman_admin.php"><i class="fas fa-exchange-alt"></i> Kelola Peminjaman</a></li>
                <li><a href="../notifikasi.php"><i class="fas fa-bell"></i> Notifikasi<?php if (
                    $notifBelumDibaca > 0
                ): ?> <span style="display:inline-block;margin-left:8px;min-width:20px;height:20px;line-height:20px;border-radius:999px;background:#ef4444;color:#fff;text-align:center;font-size:11px;font-weight:700;padding:0 6px;vertical-align:middle;"><?php echo (int) $notifBelumDibaca; ?></span><?php endif; ?></a></li>
                <li><a href="../../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
            </ul>
        </div>

        <div class="content">
            <div class="page-header">
                <h2><i class="fas fa-user-edit"></i> Edit Data Anggota</h2>
                <a href="anggota.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            <div class="form-container">
                <form action="proses_edit.php" method="post">
                    <input type="hidden" name="id_user" value="<?php echo $anggota[
                        "id_user"
                    ]; ?>">
                    
                    <div class="form-group">
                        <label>Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars(
                            $anggota["nama"],
                        ); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Username <span class="required">*</span></label>
                        <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars(
                            $anggota["username"],
                        ); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars(
                            $anggota["email"],
                        ); ?>" required>
                    </div>

                    <!-- PASSWORD DENGAN TOGGLE SHOW/HIDE - FIX OVERFLOW -->
                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <input type="password" name="password" id="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                            <span class="toggle-password" onclick="togglePassword()" title="Lihat/Sembunyikan Password">
                                <i class="fas fa-eye" id="eye-icon"></i>
                            </span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Jenis Kelamin <span class="required">*</span></label>
                        <div class="gender-options">
                            <label class="gender-option male">
                                <input type="radio" name="jenis_kelamin" value="Laki-Laki" <?php echo ($anggota[
                                    "jenis_kelamin"
                                ] ??
                                    "") ===
                                "Laki-Laki"
                                    ? "checked"
                                    : ""; ?> required>
                                &#9679; Laki-Laki
                            </label>
                            <label class="gender-option female">
                                <input type="radio" name="jenis_kelamin" value="Perempuan" <?php echo ($anggota[
                                    "jenis_kelamin"
                                ] ??
                                    "") ===
                                "Perempuan"
                                    ? "checked"
                                    : ""; ?> required>
                                &#9679; Perempuan
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>No. Telepon <span class="required">*</span></label>
                        <input type="text" name="nomor_handphone" class="form-control" value="<?php echo htmlspecialchars(
                            $anggota["nomor_handphone"],
                        ); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Alamat <span class="required">*</span></label>
                        <textarea name="alamat" class="form-control" rows="4" required><?php echo htmlspecialchars(
                            $anggota["alamat"],
                        ); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Level</label>
                        <select name="level" class="form-control">
                            <option value="anggota" <?php echo $anggota[
                                "level"
                            ] == "anggota"
                                ? "selected"
                                : ""; ?>>Anggota</option>
                            <option value="admin" <?php echo $anggota[
                                "level"
                            ] == "admin"
                                ? "selected"
                                : ""; ?>>Admin</option>
                        </select>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Update
                        </button>
                        <a href="anggota.php" class="btn-cancel">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // FUNGSI TOGGLE PASSWORD
        function togglePassword() {
            var passwordField = document.getElementById("password");
            var eyeIcon = document.getElementById("eye-icon");
            
            if (passwordField.type === "password") {
                passwordField.type = "text";
                eyeIcon.classList.remove("fa-eye");
                eyeIcon.classList.add("fa-eye-slash");
            } else {
                passwordField.type = "password";
                eyeIcon.classList.remove("fa-eye-slash");
                eyeIcon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>
