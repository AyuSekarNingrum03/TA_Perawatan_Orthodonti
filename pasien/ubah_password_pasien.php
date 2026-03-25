<?php
// (BAGIAN 1: Cek Session & Koneksi)
session_start();
require '../koneksi.php';

// Cek Login Pasien
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

$id_pasien = $_SESSION['id_pasien'];
$pesan_error = "";
$transaksi_berhasil = false;

// (BAGIAN 2: LOGIKA GANTI PASSWORD)
if (isset($_POST['simpan_password'])) {
    $pass_lama  = mysqli_real_escape_string($conn, $_POST['pass_lama']);
    $pass_baru  = mysqli_real_escape_string($conn, $_POST['pass_baru']);
    $pass_konf  = mysqli_real_escape_string($conn, $_POST['konfirmasi_pass']);

    // 1. Ambil Password Lama dari Database (Kolom: password_pasien)
    $query_cek = mysqli_query($conn, "SELECT password_pasien FROM master_pasien WHERE id_pasien = '$id_pasien'");
    $data_user = mysqli_fetch_assoc($query_cek);
    $password_db = $data_user['password_pasien'];

    // 2. Verifikasi Password Lama
    // Kita gunakan logika Hybrid: Cek Hash dulu, kalau gagal cek Plain Text (untuk akun lama)
    $cek_password = false;
    
    if (password_verify($pass_lama, $password_db)) {
        $cek_password = true; // Cocok dengan Hash (Akun Modern)
    } elseif ($pass_lama == $password_db) {
        $cek_password = true; // Cocok dengan Plain Text (Akun Lama/Legacy)
    }

    if (!$cek_password) {
        $pesan_error = "Password Lama salah! Harap cek kembali.";
    } 
    // 3. Cek Kesamaan Password Baru
    elseif ($pass_baru !== $pass_konf) {
        $pesan_error = "Konfirmasi Password Baru tidak cocok.";
    } 
    // 4. Validasi Panjang
    elseif (strlen($pass_baru) < 6) {
        $pesan_error = "Password baru minimal 6 karakter.";
    }
    else {
        // 5. Update Password (Menggunakan Hash)
        $password_fix = password_hash($pass_baru, PASSWORD_DEFAULT);

        // PERBAIKAN: Nama kolom adalah 'password_pasien'
        $sql_update = "UPDATE master_pasien SET password_pasien = '$password_fix' WHERE id_pasien = '$id_pasien'";
        
        if (mysqli_query($conn, $sql_update)) {
            $transaksi_berhasil = true;
        } else {
            $pesan_error = "Terjadi kesalahan sistem: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <title>Ubah Password | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>
  
  <?php include 'sidebar.php'; ?>
  <?php include 'header.php'; ?>

  <div class="pc-container">
    <div class="pc-content">
      
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Keamanan Akun</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_pasien.php">Home</a></li>
                <li class="breadcrumb-item">Ubah Password</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom d-flex align-items-center py-3">
                    <div class="avtar avtar-s bg-light-primary text-primary me-2">
                        <i class="ti ti-lock-open"></i>
                    </div>
                    <h5 class="mb-0">Form Ubah Password</h5>
                </div>
                <div class="card-body p-4">
                    
                    <form action="" method="POST">
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Password Lama</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="ti ti-key"></i></span>
                                <input type="password" name="pass_lama" id="pass_lama" class="form-control" required placeholder="Masukkan password saat ini">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('pass_lama', this)">
                                    <i class="ti ti-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex align-items-center mb-4">
                            <hr class="flex-grow-1">
                            <span class="px-2 text-muted small">Buat Password Baru</span>
                            <hr class="flex-grow-1">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Password Baru</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="ti ti-lock"></i></span>
                                <input type="password" name="pass_baru" id="pass_baru" class="form-control" required placeholder="Minimal 6 karakter">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('pass_baru', this)">
                                    <i class="ti ti-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Ulangi Password Baru</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="ti ti-lock-check"></i></span>
                                <input type="password" name="konfirmasi_pass" id="konfirmasi_pass" class="form-control" required placeholder="Ketik ulang password baru">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('konfirmasi_pass', this)">
                                    <i class="ti ti-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="simpan_password" class="btn btn-primary py-2">
                                <i class="ti ti-device-floppy me-1"></i> Simpan Perubahan
                            </button>
                            <a href="dashboard_pasien.php" class="btn btn-light-secondary">Batal</a>
                        </div>

                    </form>

                </div>
            </div>
            
            <div class="alert alert-primary d-flex align-items-center mt-3 border-0 bg-primary bg-opacity-10 text-primary" role="alert">
                <i class="ti ti-shield-lock fs-2 me-3"></i>
                <div>
                    <strong>Tips Keamanan:</strong>
                    <div class="small">Gunakan kombinasi huruf besar, huruf kecil, dan angka agar password Anda sulit ditebak.</div>
                </div>
            </div>

        </div>
      </div>

    </div>
  </div>

  <script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>

  <script>
    // Fungsi Toggle Show/Hide Password
    function togglePass(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        
        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove('ti-eye');
            icon.classList.add('ti-eye-off');
        } else {
            input.type = "password";
            icon.classList.remove('ti-eye-off');
            icon.classList.add('ti-eye');
        }
    }

    <?php if ($transaksi_berhasil): ?>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Password Anda telah diperbarui. Silakan login ulang nanti.',
            icon: 'success',
            confirmButtonText: 'OK',
            confirmButtonColor: '#0d6efd'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location = 'dashboard_pasien.php';
            }
        });
    <?php endif; ?>

    <?php if (!empty($pesan_error)): ?>
        Swal.fire({
            title: 'Gagal!',
            text: '<?php echo $pesan_error; ?>',
            icon: 'error',
            confirmButtonText: 'Tutup'
        });
    <?php endif; ?>
  </script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      var sidebarHideBtn = document.querySelector('#sidebar-hide');
      var sidebar = document.querySelector('.pc-sidebar');
      if (sidebarHideBtn && sidebar) {
          sidebarHideBtn.addEventListener('click', function(e) {
              e.preventDefault(); 
              if (window.innerWidth >= 1025) {
                  sidebar.classList.toggle('pc-sidebar-hide');
              } else {
                  sidebar.classList.toggle('mob-sidebar-active');
              }
          });
      }
      document.addEventListener('click', function(event) {
          if (window.innerWidth < 1025) {
              if (!sidebar.contains(event.target) && !sidebarHideBtn.contains(event.target) && sidebar.classList.contains('mob-sidebar-active')) {
                  sidebar.classList.remove('mob-sidebar-active');
              }
          }
      });
    });
  </script>
</body>
</html>