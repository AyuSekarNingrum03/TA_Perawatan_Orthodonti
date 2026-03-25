<?php
session_start();
require '../koneksi.php'; // Path koneksi

if (isset($_SESSION['is_login_pasien'])) {
    header("Location: dashboard_pasien.php");
    exit;
}

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']); 
    $password_pasien = mysqli_real_escape_string($conn, $_POST['password_pasien']);

    // LOGIKA LOGIN: Cek No HP atau Email
    $query = "SELECT * FROM master_pasien WHERE (no_hp = '$username' OR email = '$username') AND password_pasien = '$password_pasien'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $data = mysqli_fetch_assoc($result);
        
        // Set Session
        $_SESSION['is_login_pasien'] = true;
        $_SESSION['id_pasien'] = $data['id_pasien'];
        $_SESSION['nama_pasien'] = $data['nama_lengkap'];
        $_SESSION['no_rm'] = $data['no_rm'];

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
      
      /* Style Input Password Group */
      .input-group-text {
          background-color: transparent;
          border-left: none;
          cursor: pointer;
      }
      .form-control-password {
          border-right: none;
      }
      .form-control:focus, .form-control-password:focus {
          border-color: #4680ff;
          box-shadow: none;
      }
      .input-group:focus-within {
          box-shadow: 0 0 0 0.25rem rgba(70, 128, 255, 0.25);
          border-radius: 8px;
      }
      .input-group:focus-within .form-control, .input-group:focus-within .input-group-text {
           border-color: #4680ff;
      }

      /* --- FIX: HILANGKAN MATA BAWAAN BROWSER (EDGE/CHROME) --- */
      input[type="password"]::-ms-reveal,
      input[type="password"]::-ms-clear {
          display: none;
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
                    
                    <div class="input-group">
                        <input type="password" name="password_pasien" id="passwordInput" class="form-control form-control-password" placeholder="Masukkan password" required>
                        <span class="input-group-text text-muted" onclick="togglePassword()">
                            <i class="ti ti-eye" id="toggleIcon"></i>
                        </span>
                    </div>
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
  
  <script>
      function togglePassword() {
          const passwordInput = document.getElementById('passwordInput');
          const toggleIcon = document.getElementById('toggleIcon');
          
          if (passwordInput.type === 'password') {
              passwordInput.type = 'text';
              toggleIcon.classList.remove('ti-eye');
              toggleIcon.classList.add('ti-eye-off');
          } else {
              passwordInput.type = 'password';
              toggleIcon.classList.remove('ti-eye-off');
              toggleIcon.classList.add('ti-eye');
          }
      }
  </script>
</body>
</html>s