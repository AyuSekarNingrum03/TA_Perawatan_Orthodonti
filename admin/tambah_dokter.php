<?php
// (BAGIAN PHP 1: Cek Stempel/Session)
session_start();

// Cek apakah user sudah login (punya stempel)
if (!isset($_SESSION['is_login'])) {
    // Jika tidak, lempar kembali ke halaman login
    header("Location: login_admin.php");
    exit;
}

// Ambil data dari session untuk ditampilkan di header
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Tambah Data Dokter | Mantis Template</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="description" content="Mantis is made using Bootstrap 5 design framework. Download the free admin template & use it for your project.">
  <meta name="keywords" content="Mantis, Dashboard UI Kit, Bootstrap 5, Admin Template, Admin Dashboard, CRM, CMS, Bootstrap Admin Template">
  <meta name="author" content="CodedThemes">

  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon"> <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets:s/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  
  <style>
  .image-preview-container {
    width: 150px;
    height: 150px;
    border: 2px dashed #ddd;
    border-radius: .25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background-color: #f8f9fa;
    cursor: pointer;
    transition: border-color 0.3s ease;
  }
  .image-preview-container:hover {
    border-color: #0d6efd;
  }
  .image-preview-container img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: none; /* Sembunyi by default */
  }
  
  /* ===== [CSS BARU UNTUK PLACEHOLDER] ===== */
  .image-preview-container .placeholder-content {
    display: flex; /* Bikin jadi flex */
    flex-direction: column; /* Susun ke bawah */
    align-items: center; /* Rata tengah horizontal */
    justify-content: center; /* Rata tengah vertikal */
    color: #adb5bd; /* Warna teks & icon */
    transition: color 0.3s ease;
    text-align: center;
  }
  .image-preview-container .placeholder-content i {
    font-size: 2.5rem; /* Ukuran icon */
  }
  .image-preview-container .placeholder-content span {
    font-size: 0.9rem; /* Ukuran teks */
    margin-top: 8px; /* Jarak icon ke teks */
  }
  .image-preview-container:hover .placeholder-content {
    color: #0d6efd; /* Ubah warna saat hover */
  }
  /* ===== [AKHIR CSS BARU] ===== */
</style>
  </head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg">
    <div class="loader-track">
      <div class="loader-fill"></div>
    </div>
  </div>
  
<?php include 'sidebar_admin.php'; ?>
  
<?php include 'header_admin.php'; ?>

  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title">
                <h5 class="m-b-10">Data Dokter</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="javascript: void(0)">Master Data</a></li>
                <li class="breadcrumb-item"><a href="master_dokter.php">Data Dokter</a></li>
                <li class="breadcrumb-item" aria-current="page">Formulir Data Dokter Baru</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-sm-12">
          
          <div class="card">
            <div class="card-header">
              <h5>Formulir Data Dokter Baru</h5>
            </div>
            <div class="card-body">
              
              <?php
                // (BAGIAN PHP 3: Tampilkan Notifikasi Error/Sukses)
                if (isset($_GET['status'])) {
                  $status = $_GET['status'];
                  if ($status == 'error_upload') {
                    echo '<div class="alert alert-danger" role="alert">Error: Gagal mengupload file.</div>';
                  } else if ($status == 'error_sql') {
                    echo '<div class="alert alert-danger" role="alert">Error: Gagal menyimpan data ke database.</div>';
                  } else if ($status == 'error_filetype') {
                    echo '<div class="alert alert-danger" role="alert">Error: Tipe file tidak diizinkan (hanya JPG, JPEG, PNG).</div>';
                  } else if ($status == 'error_filesize') {
                    echo '<div class="alert alert-danger" role="alert">Error: Ukuran file terlalu besar (maks 2MB).</div>';
                  }
                }
              ?>

              <form action="API_tambah_dokter.php" method="POST" enctype="multipart/form-data">
                
                <div class="row">
                  
                  <div class="col-md-12">
                    <div class="mb-3 d-flex flex-column align-items-center">
                      
                      <label class="form-label">Foto Profil</label>
                      
                      <label for="foto_profil" class="image-preview-container" id="preview-box">
                          <img id="image-preview" src="#" alt="Image preview" />
                          
                          <div class="placeholder-content" id="preview-placeholder">
                              <i class="ti ti-photo-plus"></i>
                              <span>Klik untuk upload</span>
                          </div>
                          
                      </label>
                      
                      <input type="file" class="form-control" id="foto_profil" name="foto_profil" accept="image/jpeg, image/png" style="display: none;">
                      <small class="form-text text-muted">Opsional. Ukuran maks 2MB. Format: JPG, PNG.</small>
                    </div>
                  </div>
                  <div class="col-md-6">
                    
                    <div class="mb-3">
                      <label for="nama_lengkap" class="form-label">Nama Lengkap (beserta gelar)</label>
                      <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" placeholder="Contoh: Dr. Stebin Ben, Sp.A" required>
                    </div>

                    <div class="mb-3">
                      <label for="nik" class="form-label">NIK</label>
                      <input type="text" class="form-control" id="nik" name="nik" placeholder="Masukkan 16 digit NIK" maxlength="16" required>
                    </div>

                    <div class="mb-3">
                      <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                      <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" required>
                    </div>

                    <div class="mb-3">
                      <label class="form-label">Jenis Kelamin</label>
                      <div>
                        <div class="form-check form-check-inline">
                          <input class="form-check-input" type="radio" name="jenis_kelamin" id="jk_laki" value="Laki-laki" required>
                          <label class="form-check-label" for="jk_laki">Laki-laki</label>
                        </div>
                        <div class="form-check form-check-inline">
                          <input class="form-check-input" type="radio" name="jenis_kelamin" id="jk_perempuan" value="Perempuan" required>
                          <label class="form-check-label" for="jk_perempuan">Perempuan</label>
                        </div>
                      </div>
                    </div>

                    <div class="mb-3">
                      <label for="no_telp" class="form-label">No. Telepon / HP</label>
                      <input type="tel" class="form-control" id="no_telp" name="no_telp" placeholder="Contoh: 081234567890" required>
                    </div>

                    <div class="mb-3">
                      <label for="email" class="form-label">Email</label>
                      <input type="email" class="form-control" id="email" name="email" placeholder="contoh@email.com" required>
                    </div>

                    <div class="mb-3">
                      <label for="alamat" class="form-label">Alamat</label>
                      <textarea class="form-control" id="alamat" name="alamat" rows="3" placeholder="Masukkan alamat lengkap" required></textarea>
                    </div>

                  </div>
                  
                  <div class="col-md-6">
                    
                    <div class="mb-3">
                      <label for="spesialisasi" class="form-label">Spesialisasi</label>
                      <input type="text" class="form-control" id="spesialisasi" name="spesialisasi" placeholder="Misal: Orthodonti" required>
                    </div>

                    <div class="mb-3">
                      <label for="no_str" class="form-label">Nomor STR</label>
                      <input type="text" class="form-control" id="no_str" name="no_str" placeholder="Masukkan nomor STR" required>
                    </div>
                    <div class="mb-3">
                      <label for="tgl_kadaluwarsa_str" class="form-label">Tanggal Kadaluwarsa STR</label>
                      <input type="date" class="form-control" id="tgl_kadaluwarsa_str" name="tgl_kadaluwarsa_str" required>
                    </div>

                    <div class="mb-3">
                      <label for="no_sip" class="form-label">Nomor SIP</label>
                      <input type="text" class="form-control" id="no_sip" name="no_sip" placeholder="Masukkan nomor SIP" required>
                    </div>
                    <div class="mb-3">
                      <label for="tgl_kadaluwarsa_sip" class="form-label">Tanggal Kadaluwarsa SIP</label>
                      <input type="date" class="form-control" id="tgl_kadaluwarsa_sip" name="tgl_kadaluwarsa_sip" required>
                    </div>

                    <div class="mb-3">
                      <label for="status_dokter" class="form-label">Status Dokter</label>
                      <select class="form-select" id="status_dokter" name="status_dokter" required>
                        <option value="">-- Pilih Status --</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Tidak Aktif">Tidak Aktif</option>
                        <option value="Cuti">Cuti</option>
                      </select>
                    </div>

                  </div>
                </div>
                
                <hr>
                
                <div class="text-end">
                  <a href="master_dokter.php" class="btn btn-danger me-2">Batal</a>
                  
                  <button type="submit" class="btn btn-primary" id="btn-simpan">Simpan Data Dokter</button>
                </div>
                
              </form>
              
            </div>
          </div>
        </div>
      </div>
      </div>
  </div>
  <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <i class="ti ti-circle-check" style="font-size: 4rem; color: #28a745;"></i> 
          <h4 class="mt-3" id="successModalLabel">Berhasil!</h4>
          <p class="mb-4">Data dokter berhasil disimpan.</p>
          <button type="button" class="btn btn-primary" id="btn-modal-oke">Oke</button>
        </div>
      </div>
    </div>
  </div>
  <script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/simplebar.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/fonts/custom-font.js"></script>
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  
  <script>layout_change('light');</script>
  <script>change_box_container('false');</script>
  <script>layout_rtl_change('false');</script>
  <script>preset_change("preset-1");</script>
  <script>font_change("Public-Sans");</script>

  <?php
    // (BAGIAN PHP 4: Cek jika status=sukses, lalu panggil modal)
    if (isset($_GET['status']) && $_GET['status'] == 'sukses') {
      echo "
      <script>
        document.addEventListener('DOMContentLoaded', function() {
          var myModal = new bootstrap.Modal(document.getElementById('successModal'));
          myModal.show();
          
          document.getElementById('btn-modal-oke').onclick = function() {
            window.location.href = 'master_dokter.php?status=tambah_sukses';
          };
        });
      </script>
      ";
    }
  ?>
  
  <script>
    // Pastikan script ini berjalan setelah halaman ter-load
    document.addEventListener('DOMContentLoaded', function() {
      
      // Ambil elemen-elemen yang kita butuhkan
      var inputFile = document.getElementById('foto_profil');
      var previewImage = document.getElementById('image-preview');
      var previewPlaceholder = document.getElementById('preview-placeholder');
      
      // Tambahkan event listener 'change' ke input file
      inputFile.addEventListener('change', function(event) {
        
        // Ambil file yang dipilih
        var file = event.target.files[0];
        
        // Cek apakah file ada
        if (file) {
          // Buat FileReader untuk membaca file
          var reader = new FileReader();
          
          // Saat file selesai dibaca
          reader.onload = function(e) {
            // Set 'src' dari <img> preview
            previewImage.src = e.target.result;
            // Tampilkan <img>
            previewImage.style.display = 'block';
            // Sembunyikan icon placeholder
            previewPlaceholder.style.display = 'none';
          }
          
          // Baca file sebagai Data URL (base64)
          reader.readAsDataURL(file);
          
        } else {
          // Jika tidak ada file (misal user klik 'cancel')
          // Kembalikan ke state awal
          previewImage.src = '#';
          previewImage.style.display = 'none';
          previewPlaceholder.style.display = 'block';
        }
      });
      
    });
  </script>
  </body>
</html>