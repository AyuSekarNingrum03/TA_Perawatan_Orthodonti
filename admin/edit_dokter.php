<?php
// (BAGIAN PHP 1: Cek Stempel/Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];

// (BAGIAN PHP 2: Panggil Koneksi & Cek ID)
require '../koneksi.php';

// Cek apakah ada 'id' di URL
if (!isset($_GET['id'])) {
    header("Location: master_dokter.php");
    exit;
}

$id_dokter = $_GET['id'];

// (BAGIAN PHP 3: Ambil Data Dokter dari DB)
$sql = "SELECT * FROM master_dokter WHERE id_dokter = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_dokter);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$dokter = mysqli_fetch_assoc($result);

// Jika data dokter dengan ID itu tidak ada, tendang balik
if (!$dokter) {
    header("Location: master_dokter.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Edit Data Dokter | <?php echo htmlspecialchars($dokter['nama_lengkap']); ?></title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="description" content="Mantis is made using Bootstrap 5 design framework. Download the free admin template & use it for your project.">
  <meta name="keywords" content="Mantis, Dashboard UI Kit, Bootstrap 5, Admin Template, Admin Dashboard, CRM, CMS, Bootstrap Admin Template">
  <meta name="author" content="CodedThemes">

  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon"> <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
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
                <h5 class="m-b-10">Edit Data Dokter</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="master_dokter.php">Data Dokter</a></li>
                <li class="breadcrumb-item" aria-current="page">Edit Data</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-sm-12">
          <div class="card">
            <div class="card-header">
              <h5>Formulir Edit Data Dokter</h5>
            </div>
            <div class="card-body">
              
              <?php
                // (Notifikasi error, jika ada)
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

              <form action="API_edit_dokter.php" method="POST" enctype="multipart/form-data">
                
                <input type="hidden" name="id_dokter" value="<?php echo $dokter['id_dokter']; ?>">
                
                <div class="row">
                  
                  <div class="col-md-12">
                    <div class="mb-3 d-flex flex-column align-items-center">
                      <label class="form-label">Foto Profil</label>
                      <label for="foto_profil" class="image-preview-container" id="preview-box">
                          
                          <img id="image-preview" 
                               src="<?php echo (!empty($dokter['foto_profil_path'])) ? '../' . htmlspecialchars($dokter['foto_profil_path']) : '#'; ?>" 
                               alt="Image preview" 
                               style="display: <?php echo (!empty($dokter['foto_profil_path'])) ? 'block' : 'none'; ?>;" />
                          
                          <div class="placeholder-content" id="preview-placeholder" 
                               style="display: <?php echo (!empty($dokter['foto_profil_path'])) ? 'none' : 'flex'; ?>;">
                              <i class="ti ti-photo-plus"></i>
                              <span>Klik untuk ganti foto</span>
                          </div>
                      </label>
                      <input type="file" class="form-control" id="foto_profil" name="foto_profil" accept="image/jpeg, image/png" style="display: none;">
                      <small class="form-text text-muted">Kosongkan jika tidak ingin mengganti foto. Maks 2MB.</small>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="mb-3">
                      <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                      <input type="text" class="form-control" name="nama_lengkap" value="<?php echo htmlspecialchars($dokter['nama_lengkap']); ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="nik" class="form-label">NIK</label>
                      <input type="text" class="form-control" name="nik" value="<?php echo htmlspecialchars($dokter['nik']); ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                      <input type="date" class="form-control" name="tanggal_lahir" value="<?php echo $dokter['tanggal_lahir']; ?>" required>
                    </div>
                    <div class="mb-3">
                      <label class="form-label">Jenis Kelamin</label>
                      <div>
                        <div class="form-check form-check-inline">
                          <input class="form-check-input" type="radio" name="jenis_kelamin" id="jk_laki" value="Laki-laki" <?php if($dokter['jenis_kelamin'] == 'Laki-laki') echo 'checked'; ?> required>
                          <label class="form-check-label" for="jk_laki">Laki-laki</label>
                        </div>
                        <div class="form-check form-check-inline">
                          <input class="form-check-input" type="radio" name="jenis_kelamin" id="jk_perempuan" value="Perempuan" <?php if($dokter['jenis_kelamin'] == 'Perempuan') echo 'checked'; ?> required>
                          <label class="form-check-label" for="jk_perempuan">Perempuan</label>
                        </div>
                      </div>
                    </div>
                    <div class="mb-3">
                      <label for="no_telp" class="form-label">No. Telepon</label>
                      <input type="tel" class="form-control" name="no_telp" value="<?php echo htmlspecialchars($dokter['no_telp']); ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="email" class="form-label">Email</label>
                      <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($dokter['email']); ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="alamat" class="form-label">Alamat</label>
                      <textarea class="form-control" name="alamat" rows="3" required><?php echo htmlspecialchars($dokter['alamat']); ?></textarea>
                    </div>
                  </div>
                  
                  <div class="col-md-6">
                    <div class="mb-3">
                      <label for="spesialisasi" class="form-label">Spesialisasi</label>
                      <input type="text" class="form-control" name="spesialisasi" value="<?php echo htmlspecialchars($dokter['spesialisasi']); ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="no_str" class="form-label">Nomor STR</label>
                      <input type="text" class="form-control" name="no_str" value="<?php echo htmlspecialchars($dokter['no_str']); ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="tgl_kadaluwarsa_str" class="form-label">Tgl Kadaluwarsa STR</label>
                      <input type="date" class="form-control" name="tgl_kadaluwarsa_str" value="<?php echo $dokter['tgl_kadaluwarsa_str']; ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="no_sip" class="form-label">Nomor SIP</label>
                      <input type="text" class="form-control" name="no_sip" value="<?php echo htmlspecialchars($dokter['no_sip']); ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="tgl_kadaluwarsa_sip" class="form-label">Tgl Kadaluwarsa SIP</label>
                      <input type="date" class="form-control" name="tgl_kadaluwarsa_sip" value="<?php echo $dokter['tgl_kadaluwarsa_sip']; ?>" required>
                    </div>
                    <div class="mb-3">
                      <label for="status_dokter" class="form-label">Status Dokter</label>
                      <select class="form-select" name="status_dokter" required>
                        <option value="Aktif" <?php if($dokter['status_dokter'] == 'Aktif') echo 'selected'; ?>>Aktif</option>
                        <option value="Tidak Aktif" <?php if($dokter['status_dokter'] == 'Tidak Aktif') echo 'selected'; ?>>Tidak Aktif</option>
                        <option value="Cuti" <?php if($dokter['status_dokter'] == 'Cuti') echo 'selected'; ?>>Cuti</option>
                      </select>
                    </div>
                  </div>
                </div>
                
                <hr>
                <div class="text-end">
                  <a href="../admin/master_dokter.php" class="btn btn-danger me-2">Batal</a>
                  <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
              </form>
              
            </div>
          </div>
        </div>
      </div>
      </div>
  </div>
  <script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/simplebar.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/fonts/custom-font.js"></script>
  <script src="../assetsjs/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  
  <script>layout_change('light');</script>
  <script>change_box_container('false');</script>
  <script>layout_rtl_change('false');</script>
  <script>preset_change("preset-1");</script>
  <script>font_change("Public-Sans");</script>
  
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      var inputFile = document.getElementById('foto_profil');
      var previewImage = document.getElementById('image-preview');
      var previewPlaceholder = document.getElementById('preview-placeholder');
      
      inputFile.addEventListener('change', function(event) {
        var file = event.target.files[0];
        if (file) {
          var reader = new FileReader();
          reader.onload = function(e) {
            previewImage.src = e.target.result;
            previewImage.style.display = 'block';
            previewPlaceholder.style.display = 'none';
          }
          reader.readAsDataURL(file);
        } else {
          // Jika user batal pilih, jangan reset.
          // Biarkan foto lama tetap tampil.
        }
      });
    });
  </script>
</body>
</html>