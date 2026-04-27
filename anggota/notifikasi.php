<?php
require_once __DIR__ . "/_anggota_template.php";

anggota_require_login();
$anggota = anggota_current_user();
if (!$anggota) {
    session_destroy();
    anggota_redirect("../index.php?pesan=gagal");
}

$idUser = (int) ($anggota["id_user"] ?? 0);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    app_require_post_and_csrf("notifikasi.php");

    $aksi = $_POST["aksi"] ?? "";
    if ($aksi === "hapus_semua") {
        notif_hapus_semua_anggota($idUser);
        anggota_redirect("notifikasi.php?pesan=hapus_semua");
    }
}

$resultNotif = notif_ambil_anggota($idUser, 300);
notif_tandai_dibaca_anggota($idUser);
$pesan = $_GET["pesan"] ?? "";

$pageCss = <<<'CSS'
.notif-list {
    display: grid;
    gap: 12px;
}
.notif-item {
    border: 1px solid #dce8f8;
    border-radius: 12px;
    background: #fff;
    padding: 14px;
}
.notif-item.unread {
    border-left: 4px solid var(--primary);
    background: #f8fcff;
}
.notif-title {
    font-weight: 700;
    color: #2a4365;
    margin-bottom: 4px;
}
.notif-meta {
    font-size: 12px;
    color: #6b809b;
    margin-bottom: 8px;
}
.notif-empty {
    text-align: center;
    padding: 30px 12px;
    color: #6b809b;
}
.notif-toolbar {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 12px;
}
.btn-hapus-semua {
    border: 0;
    border-radius: 10px;
    background: #dc3545;
    color: #fff;
    padding: 10px 14px;
    font-weight: 700;
    cursor: pointer;
}
.btn-hapus-semua:hover {
    background: #c82333;
}
.notif-alert {
    background: #eaf8ee;
    border: 1px solid #bfe7cb;
    color: #19692c;
    border-radius: 10px;
    padding: 10px 12px;
    margin-bottom: 12px;
}
CSS;

anggota_page_start("Notifikasi", "notifikasi", $anggota, $pageCss);
?>

<div class="hero-banner">
    <h2><i class="fas fa-bell"></i> Notifikasi Anggota</h2>
    <p>Di sini Anda menerima pemberitahuan aktivitas peminjaman/pengembalian yang terkait dengan akun Anda.</p>
</div>

<div class="card">
    <?php if ($pesan === "hapus_semua"): ?>
        <div class="notif-alert"><i class="fas fa-circle-check"></i> Semua notifikasi Anda berhasil dihapus.</div>
    <?php endif; ?>
    <div class="notif-toolbar">
        <form method="post" onsubmit="return confirm('Yakin ingin menghapus semua notifikasi Anda?');">
            <input type="hidden" name="csrf_token" value="<?php echo app_e(
                app_csrf_token(),
            ); ?>">
            <input type="hidden" name="aksi" value="hapus_semua">
            <button type="submit" class="btn-hapus-semua"><i class="fas fa-trash"></i> Hapus Semua Notifikasi</button>
        </form>
    </div>
    <div class="notif-list">
        <?php if ($resultNotif && mysqli_num_rows($resultNotif) > 0): ?>
            <?php while ($notif = mysqli_fetch_assoc($resultNotif)): ?>
                <?php
                $namaPengirim = trim((string) ($notif["nama_pengirim"] ?? ""));
                if ($namaPengirim === "") {
                    $namaPengirim =
                        ($notif["pengirim_role"] ?? "") === "sistem"
                            ? "Sistem"
                            : ucfirst(
                                (string) ($notif["pengirim_role"] ??
                                    "Pengguna"),
                            );
                }
                ?>
                <div class="notif-item <?php echo (int) ($notif["dibaca"] ??
                    0) === 0
                    ? "unread"
                    : ""; ?>">
                    <div class="notif-title"><?php echo app_e(
                        $notif["judul"],
                    ); ?></div>
                    <div class="notif-meta">
                        <i class="fas fa-clock"></i>
                        <?php echo app_e(
                            date(
                                "d/m/Y H:i:s",
                                strtotime($notif["created_at"]),
                            ),
                        ); ?>
                        |
                        <i class="fas fa-user-shield"></i>
                        Pengirim: <?php echo app_e($namaPengirim); ?>
                    </div>
                    <div><?php echo app_e($notif["pesan"]); ?></div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="notif-empty">
                <i class="fas fa-inbox"></i><br>
                Belum ada notifikasi untuk Anda.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php anggota_page_end();
