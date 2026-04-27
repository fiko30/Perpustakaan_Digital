<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
require_once __DIR__ . "/../_notif_count.php";
?>
<!DOCTYPE html>
<html>
<head>
<title>Tambah Kategori - Perpustakaan Digital</title>
<link rel="stylesheet" type="text/css" href="../../assets/css/penerapan.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
background-color: #f5f6fa;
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
}
.page-header h2 { color: #333; margin: 0; }
.btn-back {
background-color: #6c757d;
color: white;
padding: 8px 15px;
text-decoration: none;
border-radius: 5px;
font-weight: 600;
}
.btn-back:hover { background-color: #5a6268; }
.form-container {
background-color: white;
padding: 30px;
border-radius: 8px;
box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.form-group { margin-bottom: 20px; }
.form-group label {
display: block;
margin-bottom: 8px;
font-weight: 600;
color: #555;
}
.required { color: #dc3545; }
.form-control {
width: 100%;
padding: 10px;
border: 1px solid #ddd;
border-radius: 5px;
font-size: 14px;
transition: border-color 0.3s;
box-sizing: border-box;
}
.form-control:focus {
outline: none;
border-color: #2aa7e2;
box-shadow: 0 0 5px rgba(42, 167, 226, 0.3);
}
textarea.form-control { resize: vertical; }
.form-actions {
display: flex;
gap: 10px;
margin-top: 30px;
}
.btn-save {
background-color: #28a745;
color: white;
padding: 12px 25px;
border: none;
border-radius: 5px;
font-size: 16px;
font-weight: 600;
cursor: pointer;
}
.btn-save:hover { background-color: #218838; }
.btn-cancel {
background-color: #6c757d;
color: white;
padding: 12px 25px;
text-decoration: none;
border-radius: 5px;
font-size: 16px;
font-weight: 600;
}
.btn-cancel:hover { background-color: #5a6268; }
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
<a href="../../authentication/logout.php">Keluar</a>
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
<li><a href="../kelola_anggota/anggota.php"><i class="fas fa-users"></i> Kelola Anggota</a></li>
<li><a href="../kelola_buku/buku.php"><i class="fas fa-book"></i> Kelola Buku</a></li>
<li><a href="kategori.php" class="active"><i class="fas fa-tags"></i> Kelola Kategori</a></li>
<li><a href="../kelola_peminjaman/daftarpeminjaman_admin.php"><i class="fas fa-exchange-alt"></i> Kelola Peminjaman</a></li>
<li><a href="../notifikasi.php"><i class="fas fa-bell"></i> Notifikasi<?php if (
    $notifBelumDibaca > 0
): ?> <span style="display:inline-block;margin-left:8px;min-width:20px;height:20px;line-height:20px;border-radius:999px;background:#ef4444;color:#fff;text-align:center;font-size:11px;font-weight:700;padding:0 6px;vertical-align:middle;"><?php echo (int) $notifBelumDibaca; ?></span><?php endif; ?></a></li>
<li><a href="../../authentication/logout.php"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
</ul>
</div>
<div class="content">
<div class="page-header">
<h2><i class="fas fa-plus"></i> Tambah Kategori Baru</h2>
<a href="kategori.php" class="btn-back">
<i class="fas fa-arrow-left"></i> Kembali
</a>
</div>
<div class="form-container">
<form action="proses_tambah_kategori.php" method="post">
<div class="form-group">
<label>Nama Kategori <span class="required">*</span></label>
<input type="text" name="nama_kategori" class="form-control" placeholder="Masukkan Nama Kategori" required>
</div>
<div class="form-group">
<label>Induk Kategori (Opsional)</label>
<select name="id_kategori_parent" class="form-control">
<option value="">-- Tidak Ada (Kategori Utama) --</option>
<?php
$parent_query =
    "SELECT id_kategori, nama_kategori FROM kategori WHERE id_kategori_parent IS NULL AND status = 'active' ORDER BY nama_kategori ASC";
$parent_result = mysqli_query($koneksi, $parent_query);
while ($parent = mysqli_fetch_assoc($parent_result)): ?>
<option value="<?php echo $parent[
    "id_kategori"
]; ?>"><?php echo htmlspecialchars($parent["nama_kategori"]); ?></option>
<?php endwhile;
?>
</select>
<small style="color: #666; display: block; margin-top: 5px;">
<i class="fas fa-info-circle"></i> Kosongkan jika ingin membuat kategori utama
</small>
</div>
<div class="form-group">
<label>Deskripsi</label>
<textarea name="deskripsi" class="form-control" rows="4" placeholder="Masukkan Deskripsi Kategori"></textarea>
</div>
<div class="form-actions">
<button type="submit" class="btn-save">
<i class="fas fa-save"></i> Simpan
</button>
<a href="kategori.php" class="btn-cancel">Batal</a>
</div>
</form>
</div>
</div>
</div>
</body>
</html>

