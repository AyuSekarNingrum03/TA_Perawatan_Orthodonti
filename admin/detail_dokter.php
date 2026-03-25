<?php
session_start();
require '../koneksi.php'; // Panggil koneksi

// (BAGIAN PHP 1: Cek Login)
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

// Ambil data session untuk header
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];

// (BAGIAN PHP 2: Cek ID dari URL)
if (!isset($_GET['id'])) {
    header("Location: master_dokter.php");
    exit;
}
$id_dokter = $_GET['id'];

// (BAGIAN PHP 3: Ambil Data Dokter)
$sql = "SELECT * FROM master_dokter WHERE id_dokter = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_dokter); // 'i' untuk integer
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$dokter = mysqli_fetch_assoc($result);

if (!$dokter) {
    header("Location: master_dokter.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Detail Dokter | <?php echo htmlspecialchars($dokter['nama_lengkap']); ?></title>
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
                <h5 class="m-b-10">Detail Dokter</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="master_dokter.php">Data Dokter</a></li>
                <li class="breadcrumb-item" aria-current="page"><?php echo htmlspecialchars($dokter['nama_lengkap']); ?></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-sm-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3>Detail Dokter</h3>
              <a href="edit_dokter.php?id=<?php echo $dokter['id_dokter']; ?>" class="btn btn-primary">
                <i class="ti ti-pencil me-1"></i> Edit Data
              </a>
            </div>
            <div class="card-body">
              <div class="row">
                
                <div class="col-md-4 text-center">
                  <?php
                    if (!empty($dokter['foto_profil_path'])) {
                        $foto_path = '../' . $dokter['foto_profil_path'];
                        echo '<img src="'.$foto_path.'" class="img-fluid rounded mb-3" alt="Foto Profil" style="max-width: 250px; max-height: 250px; object-fit: cover;">';
                    } else {
                        echo '<div style="width: 250px; height: 250px; background-color: #e9ecef; border: 1px solid #ced4da; display: flex; align-items: center; justify-content: center; border-radius: .25rem; margin: auto; margin-bottom: 1rem;">
                                <i class="ti ti-user" style="font-size: 8rem; color: #adb5bd;"></i>
                              </div>';
                    }
                  ?>
                  
                  <div>
                    <?php
                      // Logika untuk warna badge status
                      $status_class = '';
                      if ($dokter['status_dokter'] == 'Aktif') {
                          $status_class = 'bg-light-success';
                      } else if ($dokter['status_dokter'] == 'Cuti') {
                          $status_class = 'bg-light-warning'; // Ini untuk Kuning
                      } else {
                          // Default untuk "Tidak Aktif" atau status lainnya
                          $status_class = 'bg-light-danger'; 
                      }
                    ?>
                    <span class="badge <?php echo $status_class; ?> fs-5">
                      <?php echo htmlspecialchars($dokter['status_dokter']); ?>
                    </span>
                  </div>
                  </div>
                
                
                <div class="col-md-8">
                  <table class="table table-bordered table-striped">
                    <tbody>
                      <tr>
                        <td style="width: 30%;"><strong>Nama Lengkap</strong></td>
                        <td><?php echo htmlspecialchars($dokter['nama_lengkap']); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Spesialisasi</strong></td>
                        <td><?php echo htmlspecialchars($dokter['spesialisasi']); ?></td>
                      </tr>
                      <tr>
                        <td><strong>NIK</strong></td>
                        <td><?php echo htmlspecialchars($dokter['nik']); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Jenis Kelamin</strong></td>
                        <td><?php echo htmlspecialchars($dokter['jenis_kelamin']); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Tanggal Lahir</strong></td>
                        <td><?php echo date('d F Y', strtotime($dokter['tanggal_lahir'])); ?></td>
                      </tr>
                      <tr>
                        <td><strong>No. Telepon</strong></td>
                        <td><?php echo htmlspecialchars($dokter['no_telp']); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Email</strong></td>
                        <td><?php echo htmlspecialchars($dokter['email']); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Alamat</strong></td>
                        <td><?php echo nl2br(htmlspecialchars($dokter['alamat'])); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Nomor STR</strong></td>
                         <td><?php echo htmlspecialchars($dokter['no_str']); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Kadaluwarsa STR</strong></td>
                        <td><?php echo date('d F Y', strtotime($dokter['tgl_kadaluwarsa_str'])); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Nomor SIP</strong></td>
                        <td><?php echo htmlspecialchars($dokter['no_sip']); ?></td>
                      </tr>
                      <tr>
                        <td><strong>Kadaluwarsa SIP</strong></td>
                        <td><?php echo date('d F Y', strtotime($dokter['tgl_kadaluwarsa_sip'])); ?></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="card-footer text-end">
              <a href="master_dokter.php" class="btn btn-secondary">Kembali</a>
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
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>
  <script>change_box_container('false');</script>
  <script>layout_rtl_change('false');</script>
  <script>preset_change("preset-1");</script>
  <script>font_change("Public-Sans");</script>

</body>
</html>