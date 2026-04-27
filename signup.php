<?php
require_once __DIR__ . "/config/security.php"; ?>
<!DOCTYPE html>
<html>
<head>
	<title>Daftar Akun - Perpustakaan Digital</title>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;}
body{background:#f4f7fb;}
.header-nav{background:white;padding:15px 30px;border-bottom:1px solid #eee;}
.header-container{display:flex;justify-content:space-between;align-items:center;max-width:1400px;margin:0 auto;}
.header-left{display:flex;align-items:center;}
.logo-container{display:flex;align-items:center;gap:12px;}
.school-logo{width:45px;height:45px;object-fit:contain;}
.app-name{color:#2aa7e2;font-size:28px;font-weight:700;}
.signup-text{font-size:14px;color:#555;}
.signup-link{color:#2aa7e2;font-weight:600;text-decoration:none;}
.signup-link:hover{text-decoration:underline;}

.login-container{min-height:calc(100vh - 70px);display:grid;grid-template-columns:1fr 1fr;}
.register-visual{position:relative;background:url('assets/background.png') no-repeat center center;background-size:cover;}
.register-visual::before{content:'';position:absolute;inset:0;background:rgba(13,28,44,.70);}
.visual-overlay{position:relative;z-index:1;height:100%;display:flex;flex-direction:column;justify-content:center;color:#fff;padding:48px;}
.visual-overlay h2{font-size:34px;margin-bottom:10px;}
.visual-overlay p{max-width:460px;line-height:1.7;}
.register-panel{background:#f4f8fd;display:flex;align-items:center;justify-content:center;padding:24px;}

.login-form{width:100%;max-width:460px;background:white;padding:28px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,.2);}
.login-form h2{color:#2aa7e2;}
.form-group{margin-bottom:14px;}
.form-group label{font-weight:600;font-size:14px;color:#444;display:block;margin-bottom:5px;}
.gender-options{display:flex;gap:16px;flex-wrap:wrap;}
.gender-option{display:flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;}
.gender-option input{cursor:pointer;}
.gender-option.male{color:#1f6feb;}
.gender-option.female{color:#e83e8c;}
.form-control{width:100%;padding:12px;border-radius:6px;border:1px solid #ddd;background:#f4f7fb;font-size:15px;}
.form-control:focus{outline:none;border-color:#2aa7e2;background:white;box-shadow:0 0 6px rgba(42,167,226,.3);}
textarea{resize:none;}
.input-wrapper{position:relative;}
.toggle-password{position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;color:#888;}
.btn-login{width:100%;padding:12px;background:linear-gradient(135deg,#2aa7e2,#1d8fc9);border:none;color:white;font-size:16px;border-radius:6px;cursor:pointer;font-weight:600;transition:.3s;}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 6px 15px rgba(42,167,226,.3);}
.forgot-password{text-align:center;margin-top:15px;}
.forgot-password a{color:#2aa7e2;text-decoration:none;font-size:14px;}
.forgot-password a:hover{text-decoration:underline;}
.alert{background:#fdecea;color:#d93025;border:1px solid #f5c6cb;padding:12px 15px;text-align:center;border-radius:6px;margin-bottom:15px;font-weight:600;}
.alert-success{background:#e7f3ff;color:#0b63c9;border:1px solid #b6daff;padding:12px 15px;text-align:center;border-radius:6px;margin-bottom:15px;font-weight:600;}

@media(max-width:900px){
	.header-nav{padding:15px 20px;}
	.logo-container{gap:10px;}
	.school-logo{width:40px;height:40px;}
	.login-container{grid-template-columns:1fr;}
	.register-visual{min-height:220px;}
	.visual-overlay{padding:24px;}
	.visual-overlay h2{font-size:26px;}
}
</style>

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
				<span class="signup-text">Sudah Punya Akun? <a href="index.php" class="signup-link">Masuk</a></span>
			</div>
		</div>
	</header>
 
	<div class="login-container">
		<div class="register-visual">
			<div class="visual-overlay">
				<h2>Buat Akun Baru</h2>
				<p>Daftar sebagai anggota perpustakaan untuk mulai membaca,meminjam dan memantau riwayat peminjaman buku Anda.</p>
			</div>
		</div>
		<div class="register-panel">
		<div class="login-form">
			<h2 style="text-align:center;">Daftar Akun Baru</h2><br>
			
			<?php
   if (isset($_GET["error"])) {
       echo "<div class='alert'>" . htmlspecialchars($_GET["error"]) . "</div>";
   }

   if (isset($_GET["success"])) {
       echo "<div class='alert-success'>Registrasi berhasil! Silakan login.</div>";
   }
   ?>

			<form action="proses_daftar.php" method="post">
				<input type="hidden" name="csrf_token" value="<?php echo app_e(
        app_csrf_token(),
    ); ?>">

				<div class="form-group">
					<label>Nama Lengkap <span class="required">*</span></label>
					<input type="text" name="nama" class="form-control" required>
				</div>

				<div class="form-group">
					<label>Username <span class="required">*</span></label>
					<input type="text" name="username" class="form-control" required>
				</div>

				<div class="form-group">
					<label>Nomor Telepon</label>
					<input type="text" name="nomor_handphone" class="form-control">
				</div>

				<div class="form-group">
					<label>Jenis Kelamin <span class="required">*</span></label>
					<div class="gender-options">
						<label class="gender-option male">
							<input type="radio" name="jenis_kelamin" value="Laki-Laki" required>
							&#9679; Laki-Laki
						</label>
						<label class="gender-option female">
							<input type="radio" name="jenis_kelamin" value="Perempuan" required>
							&#9679; Perempuan
						</label>
					</div>
				</div>

				<div class="form-group">
					<label>Email <span class="required">*</span></label>
					<input type="email" name="email" class="form-control" required>
				</div>

				<div class="form-group">
					<label>Password <span class="required">*</span></label>
					<div class="input-wrapper">
						<input type="password" name="password" id="password" class="form-control" required minlength="6">
						<span class="toggle-password" onclick="togglePassword()">
							<i class="fas fa-eye" id="eye-icon"></i>
						</span>
					</div>
				</div>

				<div class="form-group">
					<label>Alamat <span class="required">*</span></label>
					<textarea name="alamat" class="form-control" rows="3" required></textarea>
				</div>

				<button type="submit" class="btn-login">Daftar Sekarang</button>

				<div class="forgot-password">
					<a href="index.php">Sudah punya akun? Masuk di sini</a>
				</div>

			</form>
		</div>
		</div>
	</div>
 
<script>
function togglePassword(){
	var passwordField=document.getElementById("password");
	var eyeIcon=document.getElementById("eye-icon");

	if(passwordField.type==="password"){
		passwordField.type="text";
		eyeIcon.classList.replace("fa-eye","fa-eye-slash");
	}else{
		passwordField.type="password";
		eyeIcon.classList.replace("fa-eye-slash","fa-eye");
	}
}
</script>

</body>
</html>



