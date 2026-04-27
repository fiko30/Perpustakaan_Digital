<?php
// Halaman pengaturan profil anggota.
require_once __DIR__ . "/_anggota_template.php";

anggota_require_login();
$anggota = anggota_current_user();
if (!$anggota) {
    session_destroy();
    anggota_redirect("../index.php?pesan=gagal");
}

$flash = $_GET["pesan"] ?? "";
$alerts = [
    "profil_tersimpan" => ["success", "Profil berhasil diperbarui."],
    "password_diubah" => [
        "success",
        "Profil dan password berhasil diperbarui.",
    ],
    "email_dipakai" => ["error", "Email sudah digunakan akun lain."],
    "validasi_gagal" => [
        "error",
        "Data belum valid. Mohon cek kembali isian formulir.",
    ],
];

$pageCss = <<<'CSS'
.profile-form-card {
    border-left: 5px solid var(--primary);
}
.password-input-wrap {
    position: relative;
}
.password-input-wrap input {
    padding-right: 42px;
}
.toggle-password-btn {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #5b6b80;
    cursor: pointer;
    width: 28px;
    height: 28px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
CSS;

anggota_page_start("Profil Saya", "profil", $anggota, $pageCss);
?>

<div class="hero-banner">
    <h2><i class="fas fa-user-gear"></i> Profil Saya</h2>
    <p>Perbarui data pribadi akun anggota Anda.</p>
</div>

<?php if (isset($alerts[$flash])): ?>
    <div class="alert <?php echo $alerts[$flash][0]; ?>"><?php echo app_e(
    $alerts[$flash][1],
); ?></div>
<?php endif; ?>

<div class="card profile-form-card">
    <form method="POST" action="proses_update_profil.php" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?php echo app_e(
            app_csrf_token(),
        ); ?>">

        <div>
            <label for="nama"><i class="fas fa-user"></i> Nama Lengkap</label>
            <input type="text" id="nama" name="nama" required value="<?php echo app_e(
                $anggota["nama"],
            ); ?>">
        </div>

        <div>
            <label for="username"><i class="fas fa-at"></i> Username</label>
            <input type="text" id="username" value="<?php echo app_e(
                $anggota["username"],
            ); ?>" readonly>
        </div>

        <div>
            <label for="email"><i class="fas fa-envelope"></i> Email</label>
            <input type="email" id="email" name="email" required value="<?php echo app_e(
                $anggota["email"],
            ); ?>">
        </div>

        <div>
            <label for="password_saat_ini"><i class="fas fa-lock"></i> Password</label>
            <div class="password-input-wrap">
                <input type="password" id="password_saat_ini" value="<?php echo app_e(
                    $anggota["password"] ?? "",
                ); ?>" readonly>
                <button type="button" class="toggle-password-btn" id="togglePasswordSaatIni" aria-label="Lihat password saat ini">
                    <i class="fas fa-eye" id="passwordSaatIniIcon"></i>
                </button>
            </div>
        </div>

        <div>
            <label for="jenis_kelamin"><i class="fas fa-venus-mars"></i> Jenis Kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin" required>
                <option value="">Pilih Jenis Kelamin</option>
                <option value="Laki-Laki" <?php echo $anggota[
                    "jenis_kelamin"
                ] === "Laki-Laki"
                    ? "selected"
                    : ""; ?>>Laki-Laki</option>
                <option value="Perempuan" <?php echo $anggota[
                    "jenis_kelamin"
                ] === "Perempuan"
                    ? "selected"
                    : ""; ?>>Perempuan</option>
            </select>
        </div>

        <div>
            <label for="nomor_handphone"><i class="fas fa-phone"></i> No. Telepon</label>
            <input type="text" id="nomor_handphone" name="nomor_handphone" maxlength="20" value="<?php echo app_e(
                $anggota["nomor_handphone"],
            ); ?>">
        </div>

        <div class="full">
            <label for="alamat"><i class="fas fa-location-dot"></i> Alamat</label>
            <textarea id="alamat" name="alamat" required><?php echo app_e(
                $anggota["alamat"],
            ); ?></textarea>
        </div>

        <div>
            <label for="password_baru"><i class="fas fa-lock"></i> Password Baru (opsional)</label>
            <input type="password" id="password_baru" name="password_baru" minlength="6" placeholder="Kosongkan jika tidak ingin ubah password">
        </div>

        <div>
            <label for="konfirmasi_password"><i class="fas fa-check-double"></i> Konfirmasi Password Baru</label>
            <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="6" placeholder="Ulangi password baru">
        </div>

        <div class="full">
            <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Simpan Perubahan</button>
        </div>
    </form>
</div>

<script>
document.getElementById('togglePasswordSaatIni').addEventListener('click', function () {
    var passwordInput = document.getElementById('password_saat_ini');
    var icon = document.getElementById('passwordSaatIniIcon');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
        this.setAttribute('aria-label', 'Sembunyikan password saat ini');
        return;
    }

    passwordInput.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
    this.setAttribute('aria-label', 'Lihat password saat ini');
});
</script>

<?php anggota_page_end();
