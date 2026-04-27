<?php
require_once __DIR__ . "/config/security.php";
require_once __DIR__ . "/config/koneksi.php";
require_once __DIR__ . "/config/notifikasi.php";

$blockedStatus = "";
$blockedUntil = "";
$requestedHelp = false;
$identifierField = trim((string) ($_GET["identifier"] ?? ""));
$blockedHari = 0;
$blockedAdminNote = trim((string) ($_GET["admin_note"] ?? ""));
$loginNotice = null;
$forgotStatus = trim((string) ($_GET["forgot"] ?? ""));

if ($identifierField !== "") {
    $loginNotice = notif_ambil_login_notice_anggota($identifierField);
}
?>
<!DOCTYPE html>
<html>
<head>
	<title>Masuk Perpustakaan</title>
	<link rel="stylesheet" type="text/css" href="assets/penerapan.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>	
<body>
 
	<header class="header-nav">
		<div class="header-container">
			<div class="header-left">
				<div class="logo-container">
					<img src="assets/logo-smkn40.png" alt="Logo SMKN 40" class="school-logo">
					<h1 class="app-name">Perpustakaan Digital</h1>
				</div>
			</div>
			<div class="header-right">
				<span class="signup-text">Belum Punya Akun? <a href="signup.php" class="signup-link">Daftar</a></span>
			</div>
		</div>
	</header>
 
	<!-- Main split: kiri visual, kanan form -->
	<div class="login-container">
		<div class="login-visual">
			<div class="visual-overlay">
				<h2>Selamat Datang</h2>
				<p>Baca dan pinjam buku perpustakaan digital dengan lebih mudah.</p>
			</div>
		</div>
		<div class="login-panel">
		<div class="login-form">
			<h2 style="text-align: center;">Masuk</h2> <br>
 
			<?php
   if (isset($_GET["pesan"])) {
       if ($_GET["pesan"] === "gagal") {
           echo "<div class='alert'>Username dan Password tidak sesuai!</div>";
       } elseif ($_GET["pesan"] === "belum_terdaftar") {
           echo "<div class='alert'>Kamu belum terdaftar menjadi anggota perpustakaan digital.</div>";
       } elseif ($_GET["pesan"] === "registrasi_berhasil") {
           echo "<div class='alert-success'>Registrasi berhasil! Silakan masuk.</div>";
       } elseif (
           $_GET["pesan"] === "blocked" &&
           ($_GET["late"] ?? "") === "1"
       ) {
           $blockedStatus = $_GET["status"] ?? "pending";
           $blockedUntil = $_GET["blocked_until"] ?? "";
           $requestedHelp = ($_GET["requested"] ?? "") === "1";
           $blockedHari = (int) ($_GET["hari"] ?? 0);

           if ($blockedStatus === "blocked") {
               $message =
                   "Akun Anda ditangguhkan karena peminjaman melebihi 3 hari keterlambatan.";
               if ($blockedUntil !== "") {
                   $message .=
                       " Akses akan dipulihkan pada " .
                       htmlspecialchars($blockedUntil) .
                       "<br><br>";
               }
               if ($blockedAdminNote !== "") {
                   $message .=
                       " Pesan admin: " .
                       htmlspecialchars($blockedAdminNote) .
                       ".";
               }
           } elseif ($requestedHelp) {
               $message =
                   "Permintaan bantuan telah dikirim ke admin. Tunggu balasan untuk membuka akses.";
           } else {
               $message =
                   "Anda terlambat mengembalikan buku selama " .
                   $blockedHari .
                   " hari. Silahkan hubungi admin agar Anda bisa kembali masuk.";
           }

           echo '<div class="alert warning">' . $message . "</div>";
       }
   }

   if ($forgotStatus === "requested") {
       echo "<div class='alert-success'>Permintaan lupa password sudah dikirim ke admin. Tunggu admin mengirim data akun Anda.</div>";
   } elseif ($forgotStatus === "not_found") {
       echo "<div class='alert'>Data anggota dengan nama lengkap/username/email tersebut tidak ditemukan.</div>";
   } elseif ($forgotStatus === "empty") {
       echo "<div class='alert'>Isi dulu nama lengkap, username, atau email untuk menghubungi admin.</div>";
   }

   if ($loginNotice) {
       echo '<div class="alert-success">' .
           nl2br(app_e($loginNotice["pesan"])) .
           "</div>";
   }
   ?>

			<?php if ($blockedStatus === "pending" && !$requestedHelp): ?>
				<form method="post" action="authentication/kontak_admin_terlambat.php" class="blocked-form">
					<input type="hidden" name="csrf_token" value="<?php echo app_e(
         app_csrf_token(),
     ); ?>">
					<input type="hidden" name="identifier" value="<?php echo app_e(
         $identifierField,
     ); ?>">
					<button type="submit" class="btn-login" style="background:#f0ad4e;">Hubungi Admin</button>
				</form>
			<?php elseif ($blockedStatus === "pending" && $requestedHelp): ?>
				<div class="alert-success" style="margin-bottom:16px;">Permintaan Anda sudah dikirim. <br>
				 Admin akan meninjau pelanggaran.</div>
			<?php endif; ?>
 
			<form action="authentication/login.php" method="post">
				<input type="hidden" name="csrf_token" value="<?php echo app_e(
        app_csrf_token(),
    ); ?>">
				<div class="form-group">
					<label>Nama Lengkap / Username / Email</label>
					<input type="text" name="identifier" id="identifier" class="form-control" placeholder="Masukkan Nama Lengkap, Username, atau Email" value="<?php echo app_e(
         $identifierField,
     ); ?>" required>
				</div>
 
				<div class="form-group">
					<label>Password</label>
					<div class="input-wrapper">
						<input type="password" name="password" id="password" class="form-control" placeholder="Masukkan Password Anda" required>
						<span class="toggle-password" onclick="togglePassword()">
							<i class="fas fa-eye" id="eye-icon"></i>
						</span>
					</div>
				</div>
 
				<button type="submit" class="btn-login">Masuk</button>
 
				<div class="forgot-password">
					<a href="#" id="forgotPasswordLink">Lupa Password?</a>
				</div>
			</form>

			<form action="authentication/lupa_password.php" method="post" id="forgotPasswordForm" style="display:none;">
				<input type="hidden" name="csrf_token" value="<?php echo app_e(
        app_csrf_token(),
    ); ?>">
				<input type="hidden" name="identifier" id="forgotIdentifier" value="<?php echo app_e(
        $identifierField,
    ); ?>">
			</form>
		</div>
		</div>
	</div>
 
	<script>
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

		document.getElementById("forgotPasswordLink").addEventListener("click", function (event) {
			event.preventDefault();
			var identifierInput = document.getElementById("identifier");
			var forgotIdentifier = document.getElementById("forgotIdentifier");
			var value = identifierInput.value.trim();

			if (value === "") {
				alert("Masukkan dulu nama lengkap, username, atau email Anda.");
				identifierInput.focus();
				return;
			}

			forgotIdentifier.value = value;
			document.getElementById("forgotPasswordForm").submit();
		});
	</script>
 
</body>
</html>
