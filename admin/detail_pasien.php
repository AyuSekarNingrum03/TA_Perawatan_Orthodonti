<?php
// (BAGIAN PHP 1: Cek Stempel/Session & Koneksi)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

// (BAGIAN PHP 2: Ambil ID Pasien dari URL)
if (!isset($_GET['id_pasien']) || empty($_GET['id_pasien'])) {
    header("Location: master_pasien.php?status=error_no_id");
    exit;
}
$id_pasien = (int)$_GET['id_pasien'];

// (BAGIAN PHP 3: Ambil Data Lengkap Pasien)
$sql = "SELECT * FROM master_pasien WHERE id_pasien = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_pasien);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$pasien = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$pasien) {
    header("Location: master_pasien.php?status=error_not_found");
    exit;
}

// (BAGIAN PHP 4: Format Data untuk Tampilan)
// Hitung Usia
$dob = new DateTime($pasien['tanggal_lahir']);
$today = new DateTime('today');
$usia = $dob->diff($today)->y;
$tgl_lahir_formatted = date('d M Y', strtotime($pasien['tanggal_lahir']));
$tgl_daftar_formatted = date('d M Y, H:i', strtotime($pasien['tgl_pendaftaran']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Detail Pasien: <?php echo htmlspecialchars($pasien['nama_lengkap']); ?> | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  
  
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>
  
<?php include 'sidebar_admin.php'; ?>

<?php include 'header_admin.php'; ?>
  
  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Detail Pasien</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="master_pasien.php">Master Pasien</a></li>
                <li class="breadcrumb-item" aria-current="page">Detail Pasien</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="ti ti-user-circle me-2"></i>Profil Pasien</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">No. Rekam Medis</p>
                            <p class="detail-value text-primary"><?php echo htmlspecialchars($pasien['no_rm']); ?></p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">Nama Lengkap</p>
                            <p class="detail-value"><?php echo htmlspecialchars($pasien['nama_lengkap']); ?></p>
                        </div>
                         <div class="col-md-4 mb-3">
                            <p class="detail-label">NIK</p>
                            <p class="detail-value"><?php echo htmlspecialchars($pasien['nik']); ?></p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">Tanggal Lahir / Usia</p>
                            <p class="detail-value"><?php echo $tgl_lahir_formatted; ?> (<?php echo $usia; ?> tahun)</p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">Jenis Kelamin</p>
                            <p class="detail-value"><?php echo htmlspecialchars($pasien['jenis_kelamin']); ?></p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">Tanggal Pendaftaran</p>
                            <p class="detail-value"><?php echo $tgl_daftar_formatted; ?></p>
                        </div>
                    </div>
                    
                    <hr class="my-3">
                    
                    <h5 class="mb-3"><i class="ti ti-address-book me-2"></i>Info Kontak & Alamat</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">No. Handphone</p>
                            <p class="detail-value"><?php echo htmlspecialchars($pasien['no_hp']); ?></p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">Email</p>
                            <p class="detail-value"><?php echo htmlspecialchars($pasien['email'] ?? '-'); ?></p>
                        </div>
                        <div class="col-md-12 mb-3">
                            <p class="detail-label">Alamat Lengkap</p>
                            <p class="detail-value-long"><?php echo nl2br(htmlspecialchars($pasien['alamat'])); ?></p>
                        </div>
                    </div>

                    <hr class="my-3">

                    <h5 class="mb-3"><i class="ti ti-user-shield me-2"></i>Data Wali / Orang Tua</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">Nama Wali</p>
                            <p class="detail-value"><?php echo htmlspecialchars($pasien['nama_wali'] ?? '-'); ?></p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">Hubungan Dengan Pasien</p>
                            <p class="detail-value"><?php echo htmlspecialchars($pasien['hubungan_wali'] ?? '-'); ?></p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <p class="detail-label">No. HP Wali</p>
                            <p class="detail-value"><?php echo htmlspecialchars($pasien['no_hp_wali'] ?? '-'); ?></p>
                        </div>
                    </div>

                    <hr class="my-3">

                    <h5 class="mb-3 text-danger"><i class="ti ti-alert-triangle me-2"></i>Riwayat Medis Kritis</h5>
                    <div class="card"> <div class="card-body">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <p class="detail-label">Penyakit Sistemik</p>
                                    <p class="detail-value-long"><?php echo nl2br(htmlspecialchars($pasien['penyakit_sistemik'])); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="detail-label">Alergi (Nikel, Lateks, Makanan, dll)</p>
                                    <p class="detail-value-long"><?php echo nl2br(htmlspecialchars($pasien['alergi_lainnya'])); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="detail-label">Alergi Obat</p>
                                    <p class="detail-value-long"><?php echo nl2br(htmlspecialchars($pasien['alergi_obat'])); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="detail-label">Obat yang Sedang Dikonsumsi</p>
                                    <p class="detail-value-long"><?php echo nl2br(htmlspecialchars($pasien['obat_dikonsumsi'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                    <div class="mt-4 text-end">
                        <a href="master_pasien.php" class="btn btn-primary">
                            Kembali
                        </a>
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

</body>
</html>