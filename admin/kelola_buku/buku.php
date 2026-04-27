<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
require_once __DIR__ . "/../_notif_count.php";
// Pencarian dan penyaringan kategori.
$search = isset($_GET["search"])
    ? mysqli_real_escape_string($koneksi, $_GET["search"])
    : "";
$filter_kategori = isset($_GET["kategori"]) ? (int) $_GET["kategori"] : 0;
// Build query dengan JOIN ke kategori
$query = "SELECT b.*, k.nama_kategori, k.id_kategori_parent, parent.nama_kategori as kategori_parent
FROM buku b
LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
LEFT JOIN kategori parent ON k.id_kategori_parent = parent.id_kategori";
$where_conditions = [];
// Search filter
if ($search != "") {
    $where_conditions[] = "(b.judul LIKE '%$search%' OR b.penulis LIKE '%$search%')";
}
// Kategori filter dengan hierarchy logic
if ($filter_kategori > 0) {
    $check_query = "SELECT id_kategori_parent FROM kategori WHERE id_kategori = $filter_kategori";
    $check_result = mysqli_query($koneksi, $check_query);
    $check_data = mysqli_fetch_assoc($check_result);
    if (empty($check_data["id_kategori_parent"])) {
        // Kategori Parent - tampilkan parent + semua sub-kategori
        $sub_categories_query = "SELECT id_kategori FROM kategori WHERE id_kategori_parent = $filter_kategori";
        $sub_result = mysqli_query($koneksi, $sub_categories_query);
        $sub_ids = [$filter_kategori];
        while ($sub = mysqli_fetch_assoc($sub_result)) {
            $sub_ids[] = $sub["id_kategori"];
        }
        $sub_ids_string = implode(",", $sub_ids);
        $where_conditions[] = "b.id_kategori IN ($sub_ids_string)";
    } else {
        // Kategori Sub - hanya buku dari sub-kategori ini
        $where_conditions[] = "b.id_kategori = $filter_kategori";
    }
}
if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}
$query .= " ORDER BY b.judul ASC";
$result = mysqli_query($koneksi, $query);
// Hitung total buku dengan join yang sama.
$count_query = "SELECT COUNT(*) as total FROM buku b
LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
LEFT JOIN kategori parent ON k.id_kategori_parent = parent.id_kategori";
$count_where_conditions = [];
// Search filter untuk count
if ($search != "") {
    $count_where_conditions[] = "(b.judul LIKE '%$search%' OR b.penulis LIKE '%$search%')";
}
// Kategori filter untuk count (logic sama dengan query utama)
if ($filter_kategori > 0) {
    $check_query = "SELECT id_kategori_parent FROM kategori WHERE id_kategori = $filter_kategori";
    $check_result = mysqli_query($koneksi, $check_query);
    $check_data = mysqli_fetch_assoc($check_result);
    if (empty($check_data["id_kategori_parent"])) {
        $sub_categories_query = "SELECT id_kategori FROM kategori WHERE id_kategori_parent = $filter_kategori";
        $sub_result = mysqli_query($koneksi, $sub_categories_query);
        $sub_ids = [$filter_kategori];
        while ($sub = mysqli_fetch_assoc($sub_result)) {
            $sub_ids[] = $sub["id_kategori"];
        }
        $sub_ids_string = implode(",", $sub_ids);
        $count_where_conditions[] = "b.id_kategori IN ($sub_ids_string)";
    } else {
        $count_where_conditions[] = "b.id_kategori = $filter_kategori";
    }
}
if (!empty($count_where_conditions)) {
    $count_query .= " WHERE " . implode(" AND ", $count_where_conditions);
}
$count_result = mysqli_fetch_assoc(mysqli_query($koneksi, $count_query));
// Ambil semua kategori untuk pilihan bertingkat.
$categories_query = "SELECT k.id_kategori, k.nama_kategori, k.id_kategori_parent, parent.nama_kategori as parent_name
FROM kategori k
LEFT JOIN kategori parent ON k.id_kategori_parent = parent.id_kategori
WHERE k.status = 'active'
ORDER BY k.id_kategori_parent ASC, k.nama_kategori ASC";
$categories = mysqli_query($koneksi, $categories_query);
// Get selected category info
$selected_category_name = "";
$selected_parent_category_name = "";
$selected_category_display = "";
if ($filter_kategori > 0) {
    $cat_info_query = "SELECT k.nama_kategori, parent.nama_kategori AS parent_name
FROM kategori k
LEFT JOIN kategori parent ON k.id_kategori_parent = parent.id_kategori
WHERE k.id_kategori = $filter_kategori";
    $cat_info = mysqli_fetch_assoc(mysqli_query($koneksi, $cat_info_query));
    $selected_category_name = $cat_info["nama_kategori"] ?? "";
    $selected_parent_category_name = $cat_info["parent_name"] ?? "";
    $selected_category_display =
        $selected_parent_category_name !== ""
            ? $selected_parent_category_name . " > " . $selected_category_name
            : $selected_category_name;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Kelola Buku - Perpustakaan Digital</title>
<link rel="stylesheet" type="text/css" href="../../assets/css/penerapan.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
background-color: #f8f9fa;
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
.main-container { display: flex; min-height: calc(100vh - 70px); }
.content {
flex: 1;
margin-left: 250px;
margin-top: 70px;
padding: 30px;
background-color: #f8f9fa;
}
.page-header {
display: flex;
justify-content: space-between;
align-items: center;
margin-bottom: 30px;
flex-wrap: wrap;
gap: 15px;
}
.page-header h2 { color: #333; margin: 0; }
.breadcrumb {
background: white;
padding: 15px 20px;
border-radius: 12px;
margin-bottom: 20px;
display: flex;
align-items: center;
gap: 10px;
box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}
.breadcrumb a {
color: #2aa7e2;
text-decoration: none;
font-weight: 500;
}
.breadcrumb a:hover { text-decoration: underline; }
.breadcrumb .current { color: #666; font-weight: 600; }
.breadcrumb i { color: #999; font-size: 12px; }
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
padding: 12px 25px;
text-decoration: none;
border-radius: 20px;
font-weight: 600;
transition: all 0.3s;
display: flex;
align-items: center;
gap: 8px;
}
.btn-add:hover {
background-color: #218838;
transform: translateY(-2px);
}
.btn-reset {
background-color: #6c757d;
color: white;
padding: 8px 15px;
text-decoration: none;
border-radius: 5px;
font-weight: 600;
transition: all 0.3s;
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
padding: 15px 20px;
border-radius: 20px;
margin-bottom: 20px;
border-left: 4px solid #28a745;
}
.category-info-box {
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
color: white;
padding: 20px 25px;
border-radius: 12px;
margin-bottom: 25px;
display: flex;
align-items: center;
gap: 15px;
}
.category-info-box i { font-size: 32px; opacity: 0.9; }
.category-info-box h3 { margin: 0; font-size: 18px; font-weight: 600; }
.category-info-box p { margin: 5px 0 0 0; font-size: 13px; opacity: 0.9; }
.book-grid {
display: grid;
grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
gap: 25px;
}
.book-card {
background: white;
border-radius: 16px;
overflow: visible;
box-shadow: 0 4px 20px rgba(0,0,0,0.08);
transition: all 0.3s ease;
cursor: pointer;
display: flex;
flex-direction: column;
}
.book-card:hover {
transform: translateY(-5px);
box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}
.book-card-header {
background: #ffffff;
height: 350px;
position: relative;
display: flex;
align-items: center;
justify-content: center;
overflow: visible;
padding: 30px 20px 20px 20px;
border-bottom: 1px solid #e9ecef;
}
.book-cover-img {
max-width: 100%;
max-height: 100%;
width: auto;
height: auto;
object-fit: contain;
position: relative;
border-radius: 4px;
box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}
.book-icon {
font-size: 80px;
color: #667eea;
z-index: 1;
}
.view-badge {
position: absolute;
top: 15px;
right: 15px;
background: rgba(102, 126, 234, 0.9);
backdrop-filter: blur(10px);
padding: 8px 12px;
border-radius: 20px;
display: flex;
align-items: center;
gap: 5px;
color: white;
font-size: 13px;
font-weight: 600;
z-index: 2;
}
.book-actions {
position: absolute;
top: 15px;
right: 15px;
display: flex;
gap: 8px;
opacity: 0;
transition: opacity 0.3s;
z-index: 3;
}
.book-card:hover .book-actions { opacity: 1; }
.book-actions button,
.book-actions a {
width: 36px;
height: 36px;
border-radius: 50%;
border: none;
display: flex;
align-items: center;
justify-content: center;
cursor: pointer;
transition: all 0.2s;
color: white;
text-decoration: none;
}
.btn-view { background-color: #17a2b8; }
.btn-edit { background-color: #ffc107; color: #333; }
.btn-delete { background-color: #dc3545; }
.book-actions button:hover,
.book-actions a:hover { transform: scale(1.1); }
.book-card-body {
padding: 20px;
flex: 1;
display: flex;
flex-direction: column;
}
.book-title {
font-size: 18px;
font-weight: 700;
color: #2d3748;
margin-bottom: 12px;
line-height: 1.4;
}
.category-badge {
display: inline-block;
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
color: white;
padding: 6px 14px;
border-radius: 20px;
font-size: 12px;
font-weight: 600;
margin-bottom: 15px;
}
.book-meta {
margin-bottom: 15px;
flex: 1;
}
.book-meta p {
display: flex;
align-items: center;
gap: 8px;
font-size: 14px;
color: #718096;
margin-bottom: 8px;
}
.book-meta p i { color: #667eea; width: 16px; }
.book-card-footer {
display: flex;
justify-content: space-between;
align-items: center;
padding-top: 15px;
border-top: 1px solid #e2e8f0;
margin-top: auto;
}
.stock-badge {
display: flex;
align-items: center;
gap: 6px;
background: #f0fff4;
color: #22543d;
padding: 6px 12px;
border-radius: 8px;
font-size: 13px;
font-weight: 600;
}
.stock-badge i { color: #38a169; }
.stock-badge.out-of-stock {
background: #fff5f5;
color: #742a2a;
}
.stock-badge.out-of-stock i { color: #e53e3e; }
.year-badge {
background: #f7fafc;
color: #718096;
padding: 6px 12px;
border-radius: 8px;
font-size: 13px;
font-weight: 500;
}
.empty-state {
text-align: center;
padding: 80px 20px;
color: #666;
}
.empty-state i { font-size: 80px; color: #ddd; margin-bottom: 20px; }
.empty-state h3 { font-size: 20px; margin-bottom: 10px; color: #333; }
.modal {
display: none;
position: fixed;
z-index: 10000;
left: 0;
top: 0;
width: 100%;
height: 100%;
background-color: rgba(0,0,0,0.5);
overflow-y: auto;
padding: 20px 0;
}
.modal-content {
background-color: white;
margin: 50px auto;
padding: 30px;
border-radius: 20px;
width: 90%;
max-width: 700px;
box-shadow: 0 5px 20px rgba(0,0,0,0.3);
animation: modalSlideIn 0.3s;
max-height: calc(100vh - 100px);
overflow-y: auto;
}
@keyframes modalSlideIn {
from { transform: translateY(-50px); opacity: 0; }
to { transform: translateY(0); opacity: 1; }
}
.close {
color: #aaa;
float: right;
font-size: 28px;
cursor: pointer;
position: sticky;
top: 0;
background: white;
z-index: 10;
}
.close:hover { color: #000; }
.modal-book-cover {
width: 200px;
height: 280px;
background: #ffffff;
border-radius: 10px;
display: flex;
align-items: center;
justify-content: center;
margin: 0 auto 20px;
color: #667eea;
font-size: 60px;
overflow: hidden;
}
.modal-book-cover img {
max-width: 100%;
max-height: 100%;
width: auto;
height: auto;
object-fit: contain;
}
.modal-info-grid {
display: grid;
grid-template-columns: repeat(2, 1fr);
gap: 15px;
margin-top: 20px;
}
.modal-info-item {
display: flex;
align-items: center;
gap: 10px;
padding: 15px;
background: #f8f9fa;
border-radius: 8px;
}
.modal-info-item i { color: #667eea; width: 20px; }
/* Bagian deskripsi buku. */
.modal-description-container {
grid-column: 1 / -1;
margin-top: 10px;
padding: 20px;
background: #f8f9fa;
border-radius: 8px;
border-left: 4px solid #667eea;
}
.modal-description-container h4 {
color: #333;
margin-bottom: 10px;
font-size: 16px;
display: flex;
align-items: center;
gap: 8px;
}
.modal-description-container h4 i {
color: #667eea;
}
.modal-description-content {
color: #666;
line-height: 1.6;
text-align: justify;
}
.modal-description-content.empty {
color: #999;
font-style: italic;
}
.modal-content::-webkit-scrollbar {
width: 8px;
}
.modal-content::-webkit-scrollbar-track {
background: #f1f1f1;
border-radius: 10px;
}
.modal-content::-webkit-scrollbar-thumb {
background: #667eea;
border-radius: 5px;
}
.modal-content::-webkit-scrollbar-thumb:hover {
background: #764ba2;
}
@media (max-width: 768px) {
.sidebar { display: none; }
.content { margin-left: 0; }
.book-grid { grid-template-columns: 1fr; }
.modal-info-grid { grid-template-columns: 1fr; }
.book-card-header { height: 300px; }
.modal-content {
margin: 20px auto;
max-height: calc(100vh - 40px);
}
}
</style>
</head>
<body>
<header class="header-nav">
<div class="header-container">
<div class="header-left">
<div class="logo-container">
<img src="../../assets/logo-smkn40.png" alt="Logo" class="school-logo">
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
<li><a href="buku.php" class="active"><i class="fas fa-book"></i> Kelola Buku</a></li>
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
<h2><i class="fas fa-book"></i> Kelola Buku</h2>
<a href="tambah_buku.php" class="btn-add">
<i class="fas fa-plus"></i> Tambah Buku
</a>
</div>
<?php if (isset($_GET["pesan"])) {
    if ($_GET["pesan"] == "berhasil") {
        echo "<div class='alert-success'><i class='fas fa-check-circle'></i> Data berhasil disimpan!</div>";
    } elseif ($_GET["pesan"] == "update") {
        echo "<div class='alert-success'><i class='fas fa-check-circle'></i> Data berhasil diupdate!</div>";
    } elseif ($_GET["pesan"] == "hapus") {
        echo "<div class='alert-success'><i class='fas fa-check-circle'></i> Data berhasil dihapus!</div>";
    }
} ?>
<?php if ($filter_kategori > 0): ?>
<div class="breadcrumb">
<a href="buku.php"><i class="fas fa-home"></i> Semua Buku</a>
<i class="fas fa-chevron-right"></i>
<?php if ($selected_parent_category_name !== ""): ?>
<span class="current"><?php echo htmlspecialchars(
    $selected_parent_category_name,
); ?></span>
<i class="fas fa-chevron-right"></i>
<?php endif; ?>
<span class="current"><?php echo htmlspecialchars(
    $selected_category_name,
); ?></span>
<a href="buku.php" class="btn-reset" style="margin-left: auto;">
<i class="fas fa-rotate-left"></i> Atur Ulang
</a>
</div>
<?php endif; ?>
<?php if ($filter_kategori > 0): ?>
<div class="category-info-box">
<i class="fas fa-filter"></i>
<div>
<h3>Saring: <?php echo htmlspecialchars($selected_category_display); ?></h3>
<p><i class="fas fa-book"></i> <?php echo $count_result[
    "total"
]; ?> buku ditemukan</p>
</div>
</div>
<?php endif; ?>
<div style="display: flex; gap: 15px; align-items: center; margin-bottom: 30px; flex-wrap: wrap;">
<form method="GET" style="display: flex; gap: 10px; align-items: center; flex: 1;">
<input type="text" name="search" class="search-input"
placeholder="Cari judul atau penulis..."
value="<?php echo htmlspecialchars($search); ?>">
<button type="submit" class="btn-add" style="padding: 8px 15px;">
<i class="fas fa-search"></i>
</button>
<?php if ($search != ""): ?>
<a href="buku.php<?php echo $filter_kategori > 0
    ? "?kategori=" . $filter_kategori
    : ""; ?>"
class="btn-reset" style="padding: 8px 15px;">
<i class="fas fa-rotate-left"></i> Atur Ulang
</a>
<?php endif; ?>
</form>
<div class="filter-container">
<span class="filter-label"><i class="fas fa-tags"></i> Kategori:</span>
<select class="filter-select" onchange="window.location.href='?kategori='+this.value+'<?php echo $search !=
""
    ? "&search=" . urlencode($search)
    : ""; ?>'">
<option value="0" <?php echo $filter_kategori == 0
    ? "selected"
    : ""; ?>>Semua Kategori</option>
<?php // Kelompokkan kategori utama dan sub kategori.


mysqli_data_seek($categories, 0);
$parent_categories = [];
$sub_categories = [];
while ($cat = mysqli_fetch_assoc($categories)) {
    if (empty($cat["id_kategori_parent"])) {
        // Parent category
        $parent_categories[$cat["id_kategori"]] = $cat;
    } else {
        // Sub category - group by parent
        $sub_categories[$cat["id_kategori_parent"]][] = $cat;
    }
}
// Tampilkan Parent + Sub kategori dengan hierarki yang benar
foreach ($parent_categories as $parent_id => $parent) {
    // Tampilkan parent category
    $selected = $filter_kategori == $parent["id_kategori"] ? "selected" : "";
    echo '<option value="' . $parent["id_kategori"] . '" ' . $selected . ">";
    echo "📁 " . htmlspecialchars($parent["nama_kategori"]);
    echo "</option>"; // Tampilkan sub-categories di bawah parent-nya
    if (isset($sub_categories[$parent_id])) {
        foreach ($sub_categories[$parent_id] as $sub) {
            $selected =
                $filter_kategori == $sub["id_kategori"] ? "selected" : "";
            echo '<option value="' .
                $sub["id_kategori"] .
                '" ' .
                $selected .
                ">";
            echo "├─ " . htmlspecialchars($sub["nama_kategori"]);
            echo "</option>";
        }
    }
}
?>
</select>
</div>
</div>
<div class="book-grid">
<?php if ($result && mysqli_num_rows($result) > 0): ?>
<?php while ($row = mysqli_fetch_assoc($result)) {

    $stok_class = $row["stok"] > 0 ? "" : "out-of-stock";
    $stok_text = $row["stok"] > 0 ? $row["stok"] . " Eks" : "Habis";
    $category_display = "-";
    if (!empty($row["kategori_parent"])) {
        $category_display =
            $row["kategori_parent"] . " > " . $row["nama_kategori"];
    } elseif (!empty($row["nama_kategori"])) {
        $category_display = $row["nama_kategori"];
    }
    $cover_filename = $row["cover"];
    $cover_path = "../../assets/buku/" . $cover_filename;
    $absolute_path = __DIR__ . "/../../assets/buku/" . $cover_filename;
    $has_cover = !empty($cover_filename) && file_exists($absolute_path);
    ?>
<!-- Tampilkan data buku. -->
<div class="book-card" onclick='showBookDetail(<?php echo json_encode(
    $row,
    JSON_UNESCAPED_UNICODE,
); ?>)'>
<div class="book-card-header">
<?php if ($has_cover): ?>
<img src="<?php echo htmlspecialchars($cover_path); ?>"
alt="<?php echo htmlspecialchars($row["judul"]); ?>"
class="book-cover-img"
onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
<i class="fas fa-book book-icon" style="display: none;"></i>
<?php else: ?>
<i class="fas fa-book book-icon"></i>
<?php endif; ?>
<div class="book-actions" onclick="event.stopPropagation();">
<!-- Tombol aksi buku. -->
<button class="btn-view" onclick='showBookDetail(<?php echo json_encode(
    $row,
    JSON_UNESCAPED_UNICODE,
); ?>)' title="Lihat Detail">
<i class="fas fa-eye"></i>
</button>
<a href="edit_buku.php?id=<?php echo $row[
    "id_buku"
]; ?>" class="btn-edit" title="Ubah">
<i class="fas fa-edit"></i>
</a>
<a href="proses_hapus_buku.php?id=<?php echo $row[
    "id_buku"
]; ?>" class="btn-delete"
title="Hapus" onclick="return confirm('Yakin ingin menghapus buku ini?')">
<i class="fas fa-trash"></i>
</a>
</div>
</div>
<div class="book-card-body">
<?php if ($category_display != "-"): ?>
<span class="category-badge">
<i class="fas fa-tag"></i> <?php echo htmlspecialchars($category_display); ?>
</span>
<?php endif; ?>
<h3 class="book-title"><?php echo htmlspecialchars($row["judul"]); ?></h3>
<div class="book-meta">
<p><i class="fas fa-user"></i> <?php echo htmlspecialchars(
    $row["penulis"],
); ?></p>
<p><i class="fas fa-building"></i> <?php echo htmlspecialchars(
    $row["penerbit"],
); ?></p>
</div>
<div class="book-card-footer">
<div class="stock-badge <?php echo $stok_class; ?>">
<i class="fas fa-box"></i>
<span><?php echo $stok_text; ?></span>
</div>
<span class="year-badge"><?php echo htmlspecialchars(
    $row["tahun_terbit"],
); ?></span>
</div>
</div>
</div>
<?php
} ?>
<?php else: ?>
<div class="empty-state" style="grid-column: 1 / -1;">
<i class="fas fa-book-open"></i>
<h3>Tidak Ada Buku</h3>
<p>Belum ada buku untuk ditampilkan</p>
</div>
<?php endif; ?>
</div>
</div>
</div>
<!-- Modal Detail Buku -->
<div id="bookModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeModal()">&times;</span>
<div class="modal-book-cover" id="modalCoverLarge">
<i class="fas fa-book"></i>
</div>
<h2 id="modalJudul" style="text-align: center; margin-bottom: 10px;"></h2>
<div style="text-align: center; margin-bottom: 20px;">
<span class="category-badge" id="modalKategori"></span>
</div>
<div class="modal-info-grid">
<div class="modal-info-item">
<i class="fas fa-user"></i>
<div>
<strong>Penulis</strong><br>
<span id="modalPenulis" style="color: #666;"></span>
</div>
</div>
<div class="modal-info-item">
<i class="fas fa-building"></i>
<div>
<strong>Penerbit</strong><br>
<span id="modalPenerbit" style="color: #666;"></span>
</div>
</div>
<div class="modal-info-item">
<i class="fas fa-calendar"></i>
<div>
<strong>Tahun Terbit</strong><br>
<span id="modalTahun" style="color: #666;"></span>
</div>
</div>
<div class="modal-info-item">
<i class="fas fa-box"></i>
<div>
<strong>Stok</strong><br>
<span id="modalStok" style="color: #666;"></span>
</div>
</div>
<div class="modal-info-item">
<i class="fas fa-id-card"></i>
<div>
<strong>ID Buku</strong><br>
<span id="modalId" style="color: #666;"></span>
</div>
</div>
<div class="modal-info-item">
<i class="fas fa-clock"></i>
<div>
<strong>Dibuat</strong><br>
<span id="modalCreated" style="color: #666;"></span>
</div>
</div>
<!-- Bagian deskripsi buku. -->
<div class="modal-description-container">
<h4><i class="fas fa-align-left"></i> Deskripsi Buku</h4>
<div class="modal-description-content" id="modalDeskripsi">
-
</div>
</div>
</div>
</div>
</div>
<script>
function showBookDetail(bookData) {
document.getElementById('modalJudul').textContent = bookData.judul;
document.getElementById('modalPenulis').textContent = bookData.penulis;
document.getElementById('modalPenerbit').textContent = bookData.penerbit;
document.getElementById('modalTahun').textContent = bookData.tahun_terbit;
document.getElementById('modalStok').textContent = bookData.stok + ' Eksemplar';
document.getElementById('modalId').textContent = bookData.id_buku;
document.getElementById('modalCreated').textContent = bookData.created_at || '-';
var coverLarge = document.getElementById('modalCoverLarge');
if (bookData.cover && bookData.cover.trim() !== '') {
coverLarge.innerHTML = '<img src="../../assets/buku/' + bookData.cover + '" alt="Cover Buku" onerror="this.style.display=\'none\'; this.parentElement.innerHTML=\'<i class=\\\'fas fa-book\\\'></i>\';">';
} else {
coverLarge.innerHTML = '<i class="fas fa-book"></i>';
}
var categoryDisplay = '-';
if (bookData.kategori_parent) {
categoryDisplay = bookData.kategori_parent + ' > ' + bookData.nama_kategori;
} else if (bookData.nama_kategori) {
categoryDisplay = bookData.nama_kategori;
}
document.getElementById('modalKategori').innerHTML = '<i class="fas fa-tag"></i> ' + categoryDisplay;
// Isi deskripsi buku di modal.
var deskripsiElement = document.getElementById('modalDeskripsi');
if (bookData.deskripsi && bookData.deskripsi.trim() !== '') {
deskripsiElement.textContent = bookData.deskripsi;
deskripsiElement.classList.remove('empty');
} else {
deskripsiElement.textContent = 'Tidak ada deskripsi untuk buku ini.';
deskripsiElement.classList.add('empty');
}
document.getElementById('bookModal').style.display = 'block';
document.body.style.overflow = 'hidden';
}
function closeModal() {
document.getElementById('bookModal').style.display = 'none';
document.body.style.overflow = 'auto';
}
window.onclick = function(event) {
if (event.target == document.getElementById('bookModal')) {
closeModal();
}
}
document.addEventListener('keydown', function(event) {
if (event.key === 'Escape') {
closeModal();
}
});
</script>
</body>
</html>



