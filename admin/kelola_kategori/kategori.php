<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
require_once __DIR__ . "/../_notif_count.php";

// Pencarian dan penyaringan.
$search = isset($_GET["search"])
    ? mysqli_real_escape_string($koneksi, $_GET["search"])
    : "";
$filter = isset($_GET["filter"]) ? $_GET["filter"] : "all";
$parent_filter = isset($_GET["parent"]) ? (int) $_GET["parent"] : 0;

// Kategori utama menghitung total buku dari sub kategorinya.
$query = "SELECT k.*,
parent.nama_kategori as parent_name,
CASE 
    WHEN k.id_kategori_parent IS NULL THEN
        (SELECT COUNT(b.id_buku) 
         FROM buku b 
         INNER JOIN kategori sub ON b.id_kategori = sub.id_kategori 
         WHERE sub.id_kategori_parent = k.id_kategori)
    ELSE
        (SELECT COUNT(b.id_buku) FROM buku b WHERE b.id_kategori = k.id_kategori)
END as jumlah_buku
FROM kategori k
LEFT JOIN kategori parent ON k.id_kategori_parent = parent.id_kategori";

$where_conditions = [];

// Filter parent category (untuk lihat sub kategori dari kategori utama)
if ($parent_filter > 0) {
    $where_conditions[] = "k.id_kategori_parent = $parent_filter";
} else {
    // Jika tidak ada filter parent, tampilkan hanya kategori utama
    $where_conditions[] = "k.id_kategori_parent IS NULL";
}

// Search
if ($search != "") {
    $where_conditions[] = "k.nama_kategori LIKE '%$search%'";
}

// Status filter
if ($filter == "active") {
    $where_conditions[] = "k.status = 'active'";
} elseif ($filter == "inactive") {
    $where_conditions[] = "k.status = 'inactive'";
}

if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " ORDER BY k.nama_kategori ASC";
$result = mysqli_query($koneksi, $query);

// Ambil data statistik.
$stats_query = "SELECT
COUNT(*) as total,
SUM(CASE WHEN id_kategori_parent IS NULL THEN 1 ELSE 0 END) as main_category,
SUM(CASE WHEN id_kategori_parent IS NOT NULL THEN 1 ELSE 0 END) as sub_category
FROM kategori";
$stats = mysqli_fetch_assoc(mysqli_query($koneksi, $stats_query));

// Ambil semua kategori utama untuk pilihan filter.
$main_categories_query =
    "SELECT id_kategori, nama_kategori FROM kategori WHERE id_kategori_parent IS NULL AND status = 'active' ORDER BY nama_kategori ASC";
$main_categories = mysqli_query($koneksi, $main_categories_query);
?>
<!DOCTYPE html>
<html>
<head>
<title>Kelola Kategori - Perpustakaan Digital</title>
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
.stats-container {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
gap: 20px;
margin-bottom: 30px;
}
.stat-card {
background: white;
padding: 20px;
border-radius: 10px;
box-shadow: 0 2px 10px rgba(0,0,0,0.1);
display: flex;
align-items: center;
gap: 15px;
}
.stat-icon {
width: 50px;
height: 50px;
border-radius: 10px;
display: flex;
align-items: center;
justify-content: center;
font-size: 24px;
color: white;
}
.stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.stat-icon.main { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.stat-icon.sub { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.stat-info h4 {
font-size: 28px;
font-weight: 700;
color: #333;
margin-bottom: 5px;
}
.stat-info p {
font-size: 14px;
color: #666;
margin: 0;
}
.filter-container { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.filter-label { font-weight: 600; color: #333; }
.filter-select, .search-input {
padding: 8px 15px;
border: 2px solid #2aa7e2;
border-radius: 5px;
background-color: white;
color: #333;
font-size: 14px;
}
.search-input { min-width: 250px; }
.btn-add {
background-color: #28a745;
color: white;
padding: 10px 20px;
text-decoration: none;
border-radius: 5px;
font-weight: 600;
display: inline-flex;
align-items: center;
gap: 8px;
}
.btn-add:hover { background-color: #218838; }
.btn-reset {
background-color: #6c757d;
color: white;
padding: 10px 20px;
text-decoration: none;
border-radius: 5px;
font-weight: 600;
display: inline-flex;
align-items: center;
gap: 8px;
}
.btn-reset:hover { background-color: #5a6268; }
.breadcrumb a.btn-reset,
.breadcrumb a.btn-reset:hover {
color: white;
text-decoration: none;
}
.breadcrumb a.btn-reset i {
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
.table-container {
background-color: white;
border-radius: 8px;
box-shadow: 0 2px 10px rgba(0,0,0,0.1);
overflow-x: auto;
}
table {
width: 100%;
border-collapse: collapse;
table-layout: fixed;
}
table thead { background-color: #2aa7e2; color: white; }
table th, table td {
padding: 15px 15px;
text-align: left;
border-bottom: 1px solid #e9ecef;
vertical-align: middle;
height: 60px;
overflow: hidden;
}
table th:nth-child(1), table td:nth-child(1) { width: 60px; text-align: center; }
table th:nth-child(2), table td:nth-child(2) { width: 250px; }
table th:nth-child(3), table td:nth-child(3) { width: 150px; }
table th:nth-child(4), table td:nth-child(4) { width: 120px; text-align: center; }
table th:nth-child(5), table td:nth-child(5) { width: 100px; text-align: center; }
table th:nth-child(6), table td:nth-child(6) { width: 140px; text-align: center; }
table tbody tr:hover { background-color: #f8f9fa; }
table tbody tr:last-child td { border-bottom: none; }
.hierarchy-indent {
padding-left: 30px;
position: relative;
}
.hierarchy-indent::before {
content: '--';
position: absolute;
left: 5px;
color: #2aa7e2;
font-weight: bold;
}
.parent-category {
background-color: #f0f7ff;
font-weight: 600;
}
.sub-category {
background-color: #fff;
}
.badge {
padding: 6px 14px;
border-radius: 20px;
font-size: 11px;
font-weight: 700;
text-transform: uppercase;
display: inline-block;
}
.badge.active { background-color: #28a745; color: white; }
.badge.inactive { background-color: #6c757d; color: white; }
.type-badge {
padding: 6px 14px;
border-radius: 20px;
font-size: 11px;
font-weight: 700;
text-transform: uppercase;
display: inline-block;
}
.type-badge.parent { background-color: #e3f2fd; color: #1976d2; }
.type-badge.sub { background-color: #fce4ec; color: #c2185b; }
.book-count {
background-color: #e3f2fd;
color: #1976d2;
padding: 6px 14px;
border-radius: 20px;
font-size: 12px;
font-weight: 600;
display: inline-flex;
align-items: center;
gap: 5px;
}
.book-count.zero {
background-color: #ffebee;
color: #c62828;
}
.aksi { display: flex; gap: 6px; align-items: center; justify-content: center; }
.btn-view, .btn-edit, .btn-hapus, .btn-toggle, .btn-sub {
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
.btn-toggle { background-color: #6c757d; }
.btn-sub { background-color: #9c27b0; }
.btn-hapus.disabled {
background-color: #e9ecef;
color: #6c757d;
cursor: not-allowed;
opacity: 0.6;
}
.btn-view:hover, .btn-edit:hover, .btn-toggle:hover, .btn-sub:hover { opacity: 0.9; transform: translateY(-2px); }
.empty-state {
text-align: center;
padding: 60px 20px;
color: #666;
}
.empty-state i {
font-size: 80px;
color: #ddd;
margin-bottom: 20px;
}
.empty-state h3 {
font-size: 20px;
margin-bottom: 10px;
color: #333;
}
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
.category-header {
text-align: center;
margin-bottom: 25px;
padding-bottom: 20px;
border-bottom: 2px solid #f0f0f0;
}
.category-icon {
width: 80px;
height: 80px;
border-radius: 50%;
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
color: white;
display: flex;
align-items: center;
justify-content: center;
font-size: 40px;
margin: 0 auto 15px;
}
.category-name { font-size: 24px; font-weight: 600; color: #333; margin: 0; }
.category-status {
display: inline-block;
padding: 5px 15px;
border-radius: 15px;
font-size: 12px;
font-weight: 600;
text-transform: uppercase;
margin-top: 10px;
}
.category-status.active { background-color: #28a745; color: white; }
.category-status.inactive { background-color: #6c757d; color: white; }
.category-info { display: flex; flex-direction: column; gap: 15px; }
.category-item { display: flex; align-items: center; gap: 10px; }
.category-label {
font-weight: 600;
color: #666;
min-width: 130px;
display: flex;
align-items: center;
gap: 8px;
}
.category-label i { width: 20px; text-align: center; }
.category-colon { color: #666; font-weight: 600; margin-right: 10px; }
.category-value { color: #333; flex: 1; word-break: break-word; }
.breadcrumb {
background: white;
padding: 15px 20px;
border-radius: 8px;
margin-bottom: 20px;
display: flex;
align-items: center;
gap: 10px;
box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}
.breadcrumb a {
color: #2aa7e2;
text-decoration: none;
}
.breadcrumb a:hover {
text-decoration: underline;
}
.breadcrumb .current {
color: #666;
font-weight: 600;
}
@media (max-width: 768px) {
.sidebar { width: 100%; position: relative; top: 0; height: auto; }
.content { margin-left: 0; }
.header-nav { padding: 10px 30px; }
.stats-container { grid-template-columns: 1fr; }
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
<li><a href="../kelola_anggota/anggota.php"><i class="fas fa-users"></i> Kelola Anggota</a></li>
<li><a href="../kelola_buku/buku.php"><i class="fas fa-book"></i> Kelola Buku</a></li>
<li><a href="kategori.php" class="active"><i class="fas fa-tags"></i> Kelola Kategori</a></li>
<li><a href="../kelola_peminjaman/daftarpeminjaman_admin.php"><i class="fas fa-exchange-alt"></i> Kelola Peminjaman</a></li>
<li><a href="../notifikasi.php"><i class="fas fa-bell"></i> Notifikasi<?php if (
    $notifBelumDibaca > 0
): ?> <span style="display:inline-block;margin-left:8px;min-width:20px;height:20px;line-height:20px;border-radius:999px;background:#ef4444;color:#fff;text-align:center;font-size:11px;font-weight:700;padding:0 6px;vertical-align:middle;"><?php echo (int) $notifBelumDibaca; ?></span><?php endif; ?></a></li>
<li><a href="../../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
</ul>
</div>
<div class="content">
<div class="page-header">
<h2><i class="fas fa-tags"></i> Kelola Kategori</h2>
<a href="tambah_kategori.php" class="btn-add">
<i class="fas fa-plus"></i> Tambah Kategori
</a>
</div>
<?php if ($parent_filter > 0):

    $parent_query = "SELECT nama_kategori FROM kategori WHERE id_kategori = $parent_filter";
    $parent_data = mysqli_fetch_assoc(mysqli_query($koneksi, $parent_query));
    ?>
<div class="breadcrumb">
<a href="kategori.php"><i class="fas fa-home"></i> Kategori Utama</a>
<i class="fas fa-chevron-right" style="font-size: 12px; color: #999;"></i>
<span class="current"><?php echo htmlspecialchars(
    $parent_data["nama_kategori"],
); ?></span>
<a href="kategori.php" class="btn-reset" style="margin-left: auto;">
<i class="fas fa-rotate-left"></i> Atur Ulang
</a>
</div>
<?php
endif; ?>
<div class="stats-container">
<div class="stat-card">
<div class="stat-icon total">
<i class="fas fa-tags"></i>
</div>
<div class="stat-info">
<h4><?php echo $stats["total"] ?? 0; ?></h4>
<p>Total Kategori</p>
</div>
</div>
<div class="stat-card">
<div class="stat-icon main">
<i class="fas fa-folder"></i>
</div>
<div class="stat-info">
<h4><?php echo $stats["main_category"] ?? 0; ?></h4>
<p>Kategori Utama</p>
</div>
</div>
<div class="stat-card">
<div class="stat-icon sub">
<i class="fas fa-folder-open"></i>
</div>
<div class="stat-info">
<h4><?php echo $stats["sub_category"] ?? 0; ?></h4>
<p>Sub Kategori</p>
</div>
</div>
</div>
<?php if (isset($_GET["pesan"])) {
    if ($_GET["pesan"] == "berhasil") {
        echo "<div class='alert-success'><i class='fas fa-check-circle'></i> Data berhasil disimpan!</div>";
    } elseif ($_GET["pesan"] == "update") {
        echo "<div class='alert-success'><i class='fas fa-check-circle'></i> Data berhasil diupdate!</div>";
    } elseif ($_GET["pesan"] == "hapus") {
        echo "<div class='alert-success'><i class='fas fa-check-circle'></i> Data berhasil dihapus!</div>";
    } elseif ($_GET["pesan"] == "gagal_hapus") {
        echo "<div class='alert-success' style='background-color: #f8d7da; color: #721c24; border-left-color: #dc3545;'>
        <i class='fas fa-exclamation-triangle'></i> Gagal menghapus! Kategori masih digunakan oleh buku.</div>";
    }
} ?>
<!-- Form pencarian dan penyaringan. -->
<div style="display: flex; gap: 15px; align-items: center; margin-bottom: 20px; flex-wrap: wrap;">
<form method="GET" style="display: flex; gap: 10px; align-items: center; flex: 1;">
<!-- Simpan nilai induk dan filter saat pencarian. -->
<input type="hidden" name="parent" value="<?php echo $parent_filter; ?>">
<input type="hidden" name="filter" value="<?php echo htmlspecialchars(
    $filter,
); ?>">

<input type="text" name="search" class="search-input"
placeholder="Cari kategori..."
value="<?php echo htmlspecialchars($search); ?>">
<button type="submit" class="btn-add" style="padding: 8px 15px;">
<i class="fas fa-search"></i>
</button>
<?php if ($search != ""): ?>
<a href="kategori.php<?php echo $parent_filter > 0
    ? "?parent=" . $parent_filter . "&filter=" . urlencode($filter)
    : "?filter=" . urlencode($filter); ?>"
class="btn-reset" style="padding: 8px 15px;">
<i class="fas fa-rotate-left"></i> Atur Ulang
</a>
<?php endif; ?>
</form>
<div class="filter-container">
<span class="filter-label"><i class="fas fa-filter"></i> Saring:</span>
<select class="filter-select" onchange="window.location.href='?filter='+this.value+'&parent=<?php echo $parent_filter; ?>'">
<option value="all" <?php echo $filter == "all"
    ? "selected"
    : ""; ?>>Semua Status</option>
<option value="active" <?php echo $filter == "active"
    ? "selected"
    : ""; ?>>Aktif</option>
<option value="inactive" <?php echo $filter == "inactive"
    ? "selected"
    : ""; ?>>Nonaktif</option>
</select>
</div>
<!-- Pilihan kategori utama. -->
<div class="filter-container">
<span class="filter-label"><i class="fas fa-folder"></i> Kategori Utama:</span>
<select class="filter-select" onchange="window.location.href='?parent='+this.value+'&filter=<?php echo $filter; ?>'">
<option value="0" <?php echo $parent_filter == 0
    ? "selected"
    : ""; ?>>-- Semua --</option>
<?php
mysqli_data_seek($main_categories, 0);
while ($main = mysqli_fetch_assoc($main_categories)): ?>
<option value="<?php echo $main["id_kategori"]; ?>" <?php echo $parent_filter ==
$main["id_kategori"]
    ? "selected"
    : ""; ?>>
<?php echo htmlspecialchars($main["nama_kategori"]); ?>
</option>
<?php endwhile;
?>
</select>
</div>
</div>
<div class="table-container">
<?php if ($result && mysqli_num_rows($result) > 0): ?>
<table>
<thead>
<tr>
<th>No</th>
<th>Nama Kategori</th>
<th>Induk Kategori</th>
<th>Jumlah Buku</th>
<th>Tipe</th>
<th>Status</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php
$no = 1;
while ($row = mysqli_fetch_assoc($result)) {

    $status_class = $row["status"] == "active" ? "active" : "inactive";
    $status_text = $row["status"] == "active" ? "Aktif" : "Nonaktif";
    $book_count_class = $row["jumlah_buku"] > 0 ? "" : "zero";
    $is_parent = empty($row["id_kategori_parent"]);
    $row_class = $is_parent ? "parent-category" : "sub-category";
    ?>
<tr class="<?php echo $row_class; ?>">
<td><?php echo $no++; ?></td>
<td class="<?php echo !$is_parent ? "hierarchy-indent" : ""; ?>">
<strong><?php echo htmlspecialchars($row["nama_kategori"]); ?></strong>
<?php if (!empty($row["deskripsi"])): ?>
<br><small style="color: #666;"><?php echo htmlspecialchars(
    substr($row["deskripsi"], 0, 50),
); ?>...</small>
<?php endif; ?>
</td>
<td>
<?php if (!empty($row["parent_name"])): ?>
<span style="color: #666;"><?php echo htmlspecialchars(
    $row["parent_name"],
); ?></span>
<?php else: ?>
<span style="color: #999;">-</span>
<?php endif; ?>
</td>
<td style="text-align: center;">
<span class="book-count <?php echo $book_count_class; ?>">
<i class="fas fa-book"></i>
<?php echo $row["jumlah_buku"]; ?> Buku
</span>
</td>
<td style="text-align: center;">
<span class="type-badge <?php echo $is_parent ? "parent" : "sub"; ?>">
<?php echo $is_parent ? "Utama" : "Sub"; ?>
</span>
</td>
<td style="text-align: center;">
<span class="badge <?php echo $status_class; ?>">
<?php echo $status_text; ?>
</span>
</td>
<td class="aksi">
<button onclick="showCategoryDetail(<?php echo htmlspecialchars(
    json_encode($row),
); ?>)"
class="btn-view" title="Lihat Detail">
<i class="fas fa-eye"></i>
</button>
<a href="edit_kategori.php?id=<?php echo $row["id_kategori"]; ?>"
class="btn-edit" title="Ubah">
<i class="fas fa-edit"></i>
</a>
<?php if ($is_parent): ?>
<a href="kategori.php?parent=<?php echo $row["id_kategori"]; ?>"
class="btn-sub"
title="Lihat Sub Kategori">
<i class="fas fa-sitemap"></i>
</a>
<?php endif; ?>
<button onclick="toggleStatus(<?php echo $row[
    "id_kategori"
]; ?>, '<?php echo $row["status"]; ?>')"
class="btn-toggle"
title="<?php echo $row["status"] == "active" ? "Nonaktifkan" : "Aktifkan"; ?>">
<i class="fas fa-<?php echo $row["status"] == "active"
    ? "pause"
    : "play"; ?>"></i>
</button>
<?php if ($row["jumlah_buku"] > 0): ?>
<button class="btn-hapus disabled" title="Tidak dapat dihapus (masih digunakan)">
<i class="fas fa-trash"></i>
</button>
<?php else: ?>
<a href="proses_hapus_kategori.php?id=<?php echo $row["id_kategori"]; ?>"
class="btn-hapus"
title="Hapus"
onclick="return confirm('Yakin ingin menghapus kategori ini?')">
<i class="fas fa-trash"></i>
</a>
<?php endif; ?>
</td>
</tr>
<?php
}
?>
</tbody>
</table>
<?php else: ?>
<div class="empty-state">
<i class="fas fa-folder-open"></i>
<h3>Belum Ada Kategori</h3>
<p>Klik tombol "Tambah Kategori" untuk membuat kategori baru</p>
</div>
<?php endif; ?>
</div>
</div>
</div>
<!-- Modal detail kategori. -->
<div id="categoryModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeModal()">&times;</span>
<div class="category-header">
<div class="category-icon"><i class="fas fa-tags"></i></div>
<h2 class="category-name" id="modalNama"></h2>
<span class="category-status" id="modalStatus"></span>
</div>
<div class="category-info">
<div class="category-item">
<div class="category-label"><i class="fas fa-folder"></i><span>Tipe</span></div>
<span class="category-colon">:</span>
<div class="category-value" id="modalTipe"></div>
</div>
<div class="category-item">
<div class="category-label"><i class="fas fa-sitemap"></i><span>Induk Kategori</span></div>
<span class="category-colon">:</span>
<div class="category-value" id="modalInduk"></div>
</div>
<div class="category-item">
<div class="category-label"><i class="fas fa-book"></i><span>Jumlah Buku</span></div>
<span class="category-colon">:</span>
<div class="category-value" id="modalJumlahBuku"></div>
</div>
<div class="category-item">
<div class="category-label"><i class="fas fa-align-left"></i><span>Deskripsi</span></div>
<span class="category-colon">:</span>
<div class="category-value" id="modalDeskripsi"></div>
</div>
<div class="category-item">
<div class="category-label"><i class="fas fa-id-card"></i><span>ID Kategori</span></div>
<span class="category-colon">:</span>
<div class="category-value" id="modalId"></div>
</div>
</div>
</div>
</div>
<script>
function showCategoryDetail(categoryData) {
    document.getElementById('modalNama').textContent = categoryData.nama_kategori;
    document.getElementById('modalJumlahBuku').textContent = categoryData.jumlah_buku + ' Buku';
    document.getElementById('modalDeskripsi').textContent = categoryData.deskripsi || '-';
    document.getElementById('modalId').textContent = categoryData.id_kategori;
    
    var isParent = categoryData.id_kategori_parent == null;
    document.getElementById('modalTipe').textContent = isParent ? 'Kategori Utama' : 'Sub Kategori';
    document.getElementById('modalInduk').textContent = categoryData.parent_name || '-';
    
    var statusBadge = document.getElementById('modalStatus');
    statusBadge.textContent = categoryData.status.toUpperCase();
    statusBadge.className = 'category-status ' + categoryData.status;
    
    document.getElementById('categoryModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('categoryModal').style.display = 'none';
}

function toggleStatus(id, currentStatus) {
    var newStatus = currentStatus == 'active' ? 'inactive' : 'active';
    var confirmMsg = currentStatus == 'active'
        ? 'Nonaktifkan kategori ini? Kategori tidak akan muncul di form buku.'
        : 'Aktifkan kategori ini? Kategori akan muncul di form buku.';
    
    if (confirm(confirmMsg)) {
        window.location.href = 'proses_toggle_status.php?id=' + id + '&status=' + newStatus;
    }
}

window.onclick = function(event) {
    if (event.target == document.getElementById('categoryModal')) {
        closeModal();
    }
}
</script>
</body>
</html>
