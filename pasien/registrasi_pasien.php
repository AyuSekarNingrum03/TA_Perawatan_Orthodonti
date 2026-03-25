<?php
session_start();
require '../koneksi.php'; 

$message = "";
$message_type = "";

// 1. GENERATE NO RM OTOMATIS
$q_last = "SELECT no_rm FROM master_pasien ORDER BY id_pasien DESC LIMIT 1";
$r_last = mysqli_query($conn, $q_last);
$row_last = mysqli_fetch_assoc($r_last);

if ($row_last) {
    $last_no = intval(substr($row_last['no_rm'], 4));
    $new_no = $last_no + 1;
} else {
    $new_no = 1;
}
$new_rm = "ORT-" . str_pad($new_no, 5, "0", STR_PAD_LEFT);


// 2. PROSES PENDAFTARAN
if (isset($_POST['daftar'])) {
    $nik = htmlspecialchars($_POST['nik']);
    $nama = htmlspecialchars($_POST['nama']);
    $tgl_lahir = $_POST['tgl_lahir'];
    $jk = $_POST['jk'];
    $alamat = htmlspecialchars($_POST['alamat']);
    $hp = htmlspecialchars($_POST['hp']);
    $email = htmlspecialchars($_POST['email']);
    $password_pasien = $_POST['password_pasien']; 
    $konfirmasi_password = $_POST['konfirmasi_password']; // New input

    // Password Validation Logic
    if ($password_pasien !== $konfirmasi_password) {
        $message = "Konfirmasi password tidak cocok!";
        $message_type = "danger";
    } else {
        // Cek NIK Kembar
        $cek = mysqli_query($conn, "SELECT * FROM master_pasien WHERE nik = '$nik'");
        if (mysqli_num_rows($cek) > 0) {
            $message = "NIK sudah terdaftar! Silakan login.";
            $message_type = "danger";
        } else {
            // Query Insert (Ditambah Email)
            $query = "INSERT INTO master_pasien (no_rm, nik, nama_lengkap, tanggal_lahir, jenis_kelamin, alamat, no_hp, email, password_pasien, tgl_pendaftaran, status_perawatan) 
                      VALUES ('$new_rm', '$nik', '$nama', '$tgl_lahir', '$jk', '$alamat', '$hp', '$email', '$password_pasien', '$tgl_daftar', 'Aktif')";
            
            if (mysqli_query($conn, $query)) {
                $message = "Pendaftaran Berhasil! Silakan Login menggunakan Email atau No HP.";
                $message_type = "success";
            } else {
                $message = "Gagal mendaftar: " . mysqli_error($conn);
                $message_type = "danger";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Registrasi Pasien | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link">
  <link rel="stylesheet" href="../assets/css/style-preset.css">
  <style>
      .auth-wrapper .card {
          border-radius: 12px;
          box-shadow: 0 8px 24px rgba(0,0,0,0.05);
          border: 1px solid #f1f3f5;
      }
  </style>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="auth-main">
    <div class="auth-wrapper v3">
      <div class="auth-form">
        <div class="card my-5">
          <div class="card-body p-5">
            
            <div class="mb-4 text-start">
               <h3 class="f-w-600 mb-1">Daftar Akun</h3>
               <p class="text-muted mb-0">Lengkapi data diri Anda di bawah ini</p>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo $message; ?>
                    <?php if($message_type == 'success') echo '<br><br><a href="login_pasien.php" class="btn btn-primary w-100">Ke Halaman Login</a>'; ?>
                </div>
            <?php endif; ?>
            
            <?php if($message_type != 'success'): ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label text-muted">Nomor RM (Otomatis)</label>
                    <input type="text" class="form-control bg-light" value="<?php echo $new_rm; ?>" readonly>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">NIK (KTP)</label>
                        <input type="number" name="nik" class="form-control" required placeholder="NIK 16 digit">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required placeholder="Nama Sesuai KTP">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jk" class="form-select" required>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Alamat Domisili</label>
                    <textarea name="alamat" class="form-control" rows="2" required placeholder="Alamat lengkap..."></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nomor HP (WhatsApp)</label>
                        <input type="number" name="hp" class="form-control" required placeholder="08xxxxxxxx">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="email@contoh.com">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password_pasien" class="form-control" required placeholder="Buat password">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="konfirmasi_password" class="form-control" required placeholder="Ulangi password">
                    </div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" name="daftar" class="btn btn-primary">Daftar Sekarang</button>
                </div>
            </form>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-end mt-4">
                <h6 class="f-w-500 mb-0">Sudah punya akun?</h6>
                <a href="login_pasien.php" class="link-primary">Login di sini</a>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
</body>
</html>