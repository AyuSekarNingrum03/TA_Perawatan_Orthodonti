<?php
session_start();
require '../koneksi.php'; // Path koneksi

// Jika user sudah login sebelumnya, langsung lempar ke dashboard
if (isset($_SESSION['is_login_pasien'])) {
    header("Location: dashboard_pasien.php");
    exit;
}

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']); 
    $password_input = $_POST['password_pasien']; // Ambil input asli

    // [PERBAIKAN UTAMA]: Enkripsi password input dengan MD5
    $password_md5 = md5($password_input); 

    // LOGIKA LOGIN: Cek (No HP atau Email) DAN Password yang sudah di-MD5
    $query = "SELECT * FROM master_pasien WHERE (no_hp = '$username' OR email = '$username') AND password_pasien = '$password_md5'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $data = mysqli_fetch_assoc($result);
        
        // 1. Set Session Data User
        $_SESSION['is_login_pasien'] = true;
        $_SESSION['id_pasien'] = $data['id_pasien'];
        $_SESSION['nama_pasien'] = $data['nama_lengkap'];
        $_SESSION['no_rm'] = $data['no_rm'];

        // ===============================================================
        // [TAMBAHAN BARU] CEK TAGIHAN TELAT / JATUH TEMPO
        // ===============================================================
        $id_pasien_login = $data['id_pasien'];
        
        // Query: Hitung jumlah tagihan yang 'Belum Lunas' DAN Tanggalnya < Hari Ini
        $q_telat = "SELECT COUNT(*) as jumlah_telat 
                    FROM tagihan_behel tb
                    JOIN penjadwalan_behel pb ON tb.id_jadwal_behel = pb.id_jadwal_behel
                    WHERE pb.id_pasien = '$id_pasien_login' 
                    AND tb.status_tagihan = 'Belum Lunas' 
                    AND tb.tgl_jatuh_tempo < CURDATE()"; 
        
        $res_telat = mysqli_query($conn, $q_telat);
        $data_telat = mysqli_fetch_assoc($res_telat);

        // Jika ditemukan tagihan telat (jumlah > 0), simpan tanda 'BAHAYA' di session
        if ($data_telat && $data_telat['jumlah_telat'] > 0) {
            $_SESSION['alert_pembayaran_telat'] = true;
        } else {
            // Hapus session peringatan jika tidak ada tunggakan (biar bersih)
            unset($_SESSION['alert_pembayaran_telat']);
        }
        // ===============================================================

        header("Location: dashboard_pasien.php");
        exit;
    } else {
        $error = "Nomor HP/Email atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Login Pasien | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link">
  <link rel="stylesheet" href="../assets/css/style-preset.css">
  <style>
      .auth-wrapper .card {
          border-radius: 16px; 
          box-shadow: 0 12px 32px rgba(0,0,0,0.05);
          border: 1px solid #e9ecef;
      }
      .link-forgot {
          font-size: 13px;
          text-decoration: none;
          color: #4680ff;
          font-weight: 500;
      }
      .link-forgot:hover { text-decoration: underline; }
      
      .form-control:focus {
          border-color: #4680ff;
          box-shadow: 0 0 0 0.25rem rgba(70, 128, 255, 0.25);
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
               <h3 class="f-w-600 mb-1">Login Pasien</h3>
               <p class="text-muted mb-0">Masuk untuk melihat jadwal & riwayat</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger p-3 f-14 d-flex align-items-center" role="alert">
                    <i class="ti ti-alert-circle me-2 fs-4"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Nomor HP / Email</label>
                    <input type="text" name="username" class="form-control" placeholder="Contoh: 081234... atau nama@email.com" required>
                </div>
                
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0">Password</label>
                        <a href="lupa_password.php" class="link-forgot">Lupa Password?</a>
                    </div>
                    
                    <input type="password" name="password_pasien" class="form-control" placeholder="Masukkan password" required>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" name="login" class="btn btn-primary py-2">Masuk</button>
                </div>
            </form>
            
            <div class="d-flex justify-content-between align-items-center mt-4 pt-2 border-top">
                <h6 class="f-w-500 mb-0 text-muted">Pasien Baru?</h6>
                <a href="registrasi_pasien.php" class="link-primary fw-bold">Daftar Akun</a>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
</body>
</html>