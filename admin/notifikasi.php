<?php
session_start();
if (!isset($_SESSION["username"]) || ($_SESSION["level"] ?? "") !== "admin") {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/security.php";
require_once __DIR__ . "/../config/notifikasi.php";
require_once __DIR__ . "/../config/penalty.php";

$notifBelumDibaca = notif_jumlah_belum_dibaca_admin(
    (int) ($_SESSION["id_user"] ?? 0),
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    app_require_post_and_csrf("notifikasi.php");

    $aksi = $_POST["aksi"] ?? "";
    if ($aksi === "hapus_semua") {
        notif_hapus_semua();
        header("Location: notifikasi.php?pesan=hapus_semua");
        exit();
    }
}

$resultNotif = notif_ambil_semua(500);
notif_tandai_dibaca_admin((int) ($_SESSION["id_user"] ?? 0));
$pesan = $_GET["pesan"] ?? "";
$iconMap = [
    "peminjaman" => "fa-book-open",
    "pengembalian" => "fa-rotate-left",
    "user_password_changed" => "fa-lock",
    "user_password_updated" => "fa-key",
    "user_first_login_after_admin_create" => "fa-user-check",
    "admin_user_first_login_after_create" => "fa-user-tie",
    "overdue_warning" => "fa-triangle-exclamation",
    "late_violation_request" => "fa-triangle-exclamation",
    "late_violation_response" => "fa-comment",
    "forgot_password_request" => "fa-envelope-open-text",
    "forgot_password_response" => "fa-paper-plane",
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f5f6fa; }
        .header-nav { background:white; padding: 10px 30px; border-bottom:1px solid #eee; box-shadow:0 2px 5px rgba(0,0,0,0.1); position:fixed; top:0; left:0; right:0; height:70px; z-index:1000; }
        .header-container { display:flex; justify-content:space-between; align-items:center; max-width:1400px; margin:0 auto; }
        .header-left { display:flex; align-items:center; }
        .logo-container { display:flex; align-items:center; gap:12px; }
        .school-logo { width:45px; height:45px; object-fit:contain; flex-shrink:0; }
        .header-left .app-name { font-size:24px; font-weight:700; color:#2aa7e2; margin:0; line-height:1.1; }
        .user-info { font-size:14px; color:#666; }
        .user-info a { color:#2aa7e2; text-decoration:none; margin-left:10px; }
        .sidebar { width:250px; background:#2c3e50; color:white; padding:20px 0; position:fixed; top:70px; left:0; height:calc(100vh - 70px); }
        .user-profile { text-align:center; padding:20px 0; border-bottom:1px solid #34495e; margin-bottom:20px; }
        .user-profile i { font-size:50px; color:#3498db; margin-bottom:10px; }
        .user-profile span { display:block; font-weight:600; font-size:16px; color:#3498db; }
        .sidebar h3 { margin:20px 20px 15px; color:#95a5a6; font-size:14px; text-transform:uppercase; letter-spacing:1px; }
        .sidebar ul { list-style:none; padding:0; margin:0; }
        .sidebar ul li { margin-bottom:5px; }
        .sidebar ul li a { display:block; padding:12px 20px; color:#ecf0f1; text-decoration:none; transition:all 0.3s; font-size:15px; }
        .sidebar ul li a i { margin-right:10px; width:20px; text-align:center; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background:#3498db; color:white; padding-left:25px; }
        .content { margin-left:250px; margin-top:70px; padding:28px; }
        .hero { background:linear-gradient(135deg,#2aa7e2 0%,#4facfe 100%); color:white; padding:22px; border-radius:12px; margin-bottom:20px; }
        .hero h2 { margin-bottom:8px; }
          .card { background:white; border-radius:18px; box-shadow:0 18px 35px rgba(15,31,64,0.08); padding:24px; }
          .notif-list { display:grid; gap:18px; }
          .notif-item { border:1px solid #e5ecf3; border-radius:16px; padding:18px; background:#fff; box-shadow:0 10px 30px rgba(15,23,42,0.08); display:flex; flex-direction:column; gap:12px; }
          .notif-item.unread { border-color:#2aa7e2; background:#f4fbff; }
          .notif-head { display:flex; gap:14px; align-items:flex-start; }
          .notif-icon { width:44px; height:44px; border-radius:14px; background:#eef3fb; display:flex; align-items:center; justify-content:center; font-size:18px; color:#2aa7e2; }
          .notif-item.unread .notif-icon { background:#2aa7e2; color:#fff; }
          .notif-title { font-weight:700; color:#1f2d3c; margin:0 0 4px; font-size:17px; }
          .notif-meta { font-size:12px; color:#70839a; margin-bottom:4px; }
          .notif-body { color:#576578; line-height:1.6; font-size:14px; }
          .notif-actions { display:flex; flex-wrap:wrap; gap:12px; }
          .notif-action-form { display:flex; flex-direction:column; gap:6px; min-width:220px; }
          .notif-action-form select, .notif-action-form textarea { border-radius:10px; border:1px solid #d1d9e6; padding:10px; font-size:14px; resize:vertical; }
          .notif-action-form textarea { min-height:80px; }
          .notif-action-form button { border:none; border-radius:10px; padding:10px 14px; font-weight:600; cursor:pointer; }
          .notif-action-form .btn-approve { background:#1d9eff; color:#fff; }
          .notif-action-form .btn-block { background:#dc3545; color:#fff; }
          .toolbar { display:flex; justify-content:flex-end; margin-bottom:14px; }
          .btn-danger { border:0; border-radius:10px; background:#dc3545; color:#fff; padding:10px 14px; font-weight:700; cursor:pointer; }
          .btn-danger:hover { background:#c82333; }
          .alert-success { background:#eaf8ee; border:1px solid #bfe7cb; color:#19692c; border-radius:10px; padding:10px 12px; margin-bottom:12px; }
          .empty { text-align:center; padding:30px 10px; color:#70839a; }
        @media (max-width:768px) {
            .sidebar { display:none; }
            .content { margin-left:0; }
            .header-nav { padding: 10px 30px; }
        }
    </style>
</head>
<body>
    <header class="header-nav">
        <div class="header-container">
            <div class="header-left">
                <div class="logo-container">
                    <img src="../assets/logo-smkn40.png" alt="Logo SMKN 40" class="school-logo">
                    <h1 class="app-name">Perpustakaan Digital</h1>
                </div>
            </div>
            <div class="user-info">
                <i class="fas fa-user-shield"></i>
                <?php echo htmlspecialchars(
                    $_SESSION["nama"] ?? $_SESSION["username"],
                ); ?> (Admin) |
                <a href="../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');">Keluar</a>
            </div>
        </div>
    </header>

    <aside class="sidebar">
        <div class="user-profile">
            <i class="fas fa-user-circle"></i>
            <span><?php echo htmlspecialchars(
                $_SESSION["nama"] ?? $_SESSION["username"],
            ); ?></span>
        </div>
        <h3>Menu Admin</h3>
        <ul>
            <li><a href="halaman_admin.php"><i class="fas fa-home"></i> Beranda</a></li>
            <li><a href="kelola_anggota/anggota.php"><i class="fas fa-users"></i> Kelola Anggota</a></li>
            <li><a href="kelola_buku/buku.php"><i class="fas fa-book"></i> Kelola Buku</a></li>
            <li><a href="kelola_kategori/kategori.php"><i class="fas fa-tags"></i> Kelola Kategori</a></li>
            <li><a href="kelola_peminjaman/daftarpeminjaman_admin.php"><i class="fas fa-exchange-alt"></i> Kelola Peminjaman</a></li>
            <li><a href="notifikasi.php" class="active"><i class="fas fa-bell"></i> Notifikasi<?php if (
                $notifBelumDibaca > 0
            ): ?> <span style="display:inline-block;margin-left:8px;min-width:20px;height:20px;line-height:20px;border-radius:999px;background:#ef4444;color:#fff;text-align:center;font-size:11px;font-weight:700;padding:0 6px;vertical-align:middle;"><?php echo (int) $notifBelumDibaca; ?></span><?php endif; ?></a></li>
            <li><a href="../authentication/logout.php" onclick="return confirm('Yakin ingin keluar?');"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
        </ul>
    </aside>

    <main class="content">
        <div class="hero">
            <h2><i class="fas fa-bell"></i> Notifikasi Admin</h2>
            <p>Admin dapat melihat seluruh aktivitas notifikasi dari semua user pada satu tempat.</p>
        </div>

        <div class="card">
            <?php if ($pesan === "hapus_semua"): ?>
                <div class="alert-success"><i class="fas fa-circle-check"></i> Semua notifikasi berhasil dihapus.</div>
            <?php elseif ($pesan === "pelanggaran_disetujui"): ?>
                <div class="alert-success"><i class="fas fa-circle-check"></i> Anda menyetujui permintaan. User bisa login kembali.</div>
            <?php elseif ($pesan === "pelanggaran_diblokir"): ?>
                <div class="alert warning"><i class="fas fa-ban"></i> User diblokir sesuai keputusan dan diberi catatan.</div>
            <?php elseif ($pesan === "password_dikirim"): ?>
                <div class="alert-success"><i class="fas fa-paper-plane"></i> Data akun user berhasil dikirim sebagai notifikasi.</div>
            <?php elseif ($pesan === "password_gagal"): ?>
                <div class="alert warning"><i class="fas fa-triangle-exclamation"></i> Data user tidak ditemukan, notifikasi gagal dikirim.</div>
            <?php endif; ?>
            <div class="toolbar">
                <form method="post" onsubmit="return confirm('Yakin ingin menghapus semua notifikasi?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(
                        app_csrf_token(),
                    ); ?>">
                    <input type="hidden" name="aksi" value="hapus_semua">
                    <button type="submit" class="btn-danger"><i class="fas fa-trash"></i> Hapus Semua Notifikasi</button>
                </form>
            </div>
            <div class="notif-list">
                  <?php if (
                      $resultNotif &&
                      mysqli_num_rows($resultNotif) > 0
                  ): ?>
                      <?php while (
                          $notif = mysqli_fetch_assoc($resultNotif)
                      ): ?>
                          <?php
                          $namaPengirim = trim(
                              (string) ($notif["nama_pengirim"] ?? ""),
                          );
                          if ($namaPengirim === "") {
                              $namaPengirim =
                                  ($notif["pengirim_role"] ?? "") === "sistem"
                                      ? "Sistem"
                                      : ucfirst(
                                          (string) ($notif["pengirim_role"] ??
                                              "Pengguna"),
                                      );
                          }
                          $icon = $iconMap[$notif["jenis"]] ?? "fa-bell";
                          $penaltyDetails = null;
                          $forgotUser = null;
                          if (
                              ($notif["jenis"] ?? "") ===
                                  "late_violation_request" &&
                              !empty($notif["referensi_id"])
                          ) {
                              $penaltyDetails = penalty_get_request_by_id(
                                  (int) $notif["referensi_id"],
                              );
                          }
                          if (
                              ($notif["jenis"] ?? "") ===
                                  "forgot_password_request" &&
                              !empty($notif["referensi_id"])
                          ) {
                              $forgotUserResult = mysqli_query(
                                  $koneksi,
                                  "SELECT id_user, nama, username, email FROM user WHERE id_user = " .
                                      (int) $notif["referensi_id"] .
                                      " AND level = 'anggota' LIMIT 1",
                              );
                              $forgotUser = $forgotUserResult
                                  ? mysqli_fetch_assoc($forgotUserResult)
                                  : null;
                          }
                          ?>
                          <div class="notif-item <?php echo (int) ($notif[
                              "dibaca"
                          ] ?? 0) === 0
                              ? "unread"
                              : ""; ?>">
                              <div class="notif-head">
                                  <div class="notif-icon"><i class="fas <?php echo $icon; ?>"></i></div>
                                  <div>
                                      <div class="notif-title"><?php echo htmlspecialchars(
                                          $notif["judul"],
                                      ); ?></div>
                                      <div class="notif-meta">
                                          <i class="fas fa-clock"></i> <?php echo htmlspecialchars(
                                              date(
                                                  "d/m/Y H:i:s",
                                                  strtotime(
                                                      $notif["created_at"],
                                                  ),
                                              ),
                                          ); ?>
                                          |
                                          <i class="fas fa-user"></i> Pengirim: <?php echo htmlspecialchars(
                                              $namaPengirim,
                                          ); ?>
                                          | <i class="fas fa-bullseye"></i>
                                          Tujuan:
                                          <?php if (
                                              ($notif["tujuan_role"] ?? "") ===
                                              "admin"
                                          ): ?>
                                              Admin
                                          <?php elseif (
                                              !empty($notif["nama_tujuan"])
                                          ): ?>
                                              <?php echo htmlspecialchars(
                                                  (string) $notif[
                                                      "nama_tujuan"
                                                  ],
                                              ); ?> (User ID <?php echo (int) ($notif[
     "tujuan_id"
 ] ?? 0); ?>)
                                          <?php else: ?>
                                              User ID <?php echo (int) ($notif[
                                                  "tujuan_id"
                                              ] ?? 0); ?>
                                          <?php endif; ?>
                                      </div>
                                  </div>
                              </div>
                              <div class="notif-body">
                                  <?php echo nl2br(
                                      htmlspecialchars($notif["pesan"]),
                                  ); ?>
                                  <?php if ($penaltyDetails): ?>
                                      <?php $dueDateLabel = !empty(
                                          $penaltyDetails["due_date"]
                                      )
                                          ? htmlspecialchars(
                                              date(
                                                  "d/m/Y",
                                                  strtotime(
                                                      $penaltyDetails[
                                                          "due_date"
                                                      ],
                                                  ),
                                              ),
                                          )
                                          : "-"; ?>
                                      <div style="margin-top:8px; font-size:13px; color:#2f3d58;">
                                          Tenggat: <?php echo $dueDateLabel; ?> | Status: <?php echo htmlspecialchars(
     $penaltyDetails["status"],
 ); ?>
                                      </div>
                                  <?php endif; ?>
                                  <?php if ($forgotUser): ?>
                                      <div style="margin-top:8px; font-size:13px; color:#2f3d58;">
                                          Nama lengkap: <?php echo htmlspecialchars(
                                              (string) ($forgotUser["nama"] ??
                                                  "-"),
                                          ); ?><br>
                                          Username: <?php echo htmlspecialchars(
                                              (string) ($forgotUser[
                                                  "username"
                                              ] ?? "-"),
                                          ); ?><br>
                                          Email: <?php echo htmlspecialchars(
                                              (string) ($forgotUser["email"] ??
                                                  "-"),
                                          ); ?>
                                      </div>
                                  <?php endif; ?>
                              </div>
                              <?php if (
                                  $penaltyDetails &&
                                  $penaltyDetails["status"] === "pending"
                              ): ?>
                                  <div class="notif-actions">
                                      <form method="post" action="proses_pelanggaran.php" class="notif-action-form">
                                          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(
                                              app_csrf_token(),
                                          ); ?>">
                                          <input type="hidden" name="request_id" value="<?php echo (int) $penaltyDetails[
                                              "id"
                                          ]; ?>">
                                          <button type="submit" name="aksi" value="approve" class="btn-approve">Setujui dan buka akses</button>
                                      </form>
                                      <form method="post" action="proses_pelanggaran.php" class="notif-action-form">
                                          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(
                                              app_csrf_token(),
                                          ); ?>">
                                          <input type="hidden" name="request_id" value="<?php echo (int) $penaltyDetails[
                                              "id"
                                          ]; ?>">
                                          <label>Catatan (opsional)</label>
                                          <textarea name="catatan" placeholder="Tambahkan catatan singkat untuk user atau diblokir."></textarea>
                                          <select name="duration">
                                              <option value="1">Bekukan 1 hari</option>
                                              <option value="3">Bekukan 3 hari</option>
                                              <option value="7">Bekukan 7 hari</option>
                                              <option value="-1">Bekukan selamanya & hapus akun</option>
                                          </select>
                                          <button type="submit" name="aksi" value="block" class="btn-block">Tolak & bekukan</button>
                                      </form>
                                  </div>
                              <?php elseif ($forgotUser): ?>
                                  <div class="notif-actions">
                                      <form method="post" action="proses_lupa_password.php" class="notif-action-form">
                                          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(
                                              app_csrf_token(),
                                          ); ?>">
                                          <input type="hidden" name="user_id" value="<?php echo (int) ($forgotUser[
                                              "id_user"
                                          ] ?? 0); ?>">
                                          <button type="submit" class="btn-approve">Kirim data akun ke user</button>
                                      </form>
                                  </div>
                              <?php endif; ?>
                          </div>
                      <?php endwhile; ?>
                  <?php else: ?>
                      <div class="empty">
                          <i class="fas fa-inbox"></i><br>
                          Belum ada notifikasi admin.
                      </div>
                  <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
