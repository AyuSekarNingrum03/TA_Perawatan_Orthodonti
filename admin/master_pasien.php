<?php
// (BAGIAN PHP 1: Cek Stempel/Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

// (BAGIAN PHP 2: Logika Pencarian)
$search_query = "";
$base_sql = "SELECT id_pasien, no_rm, nama_lengkap, tanggal_lahir, no_hp, tgl_pendaftaran 
             FROM master_pasien";
$params = []; 
$types = ""; 

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = $_GET['search'];
    $search_term = "%" . $search_query . "%";
    
    $base_sql .= " WHERE nama_lengkap LIKE ? OR no_rm LIKE ? OR nik LIKE ?"; 
    
    $params[] = &$search_term;
    $params[] = &$search_term;
    $params[] = &$search_term;
    $types = "sss";
}

$base_sql .= " ORDER BY tgl_pendaftaran DESC";
$stmt = mysqli_prepare($conn, $base_sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result_pasien = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Master Pasien | Klinik Gigi</title>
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
                <h5 class="m-b-10">Master Pasien</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Master Pasien</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
          
          <div class="card">
            <div class="card-body">
              <div class="row align-items-center">
                <form method="GET" action="master_pasien.php" class="col-md-8">
                  <div class="input-group">
                    <input type="search" class="form-control" name="search" placeholder="Cari No. RM, Nama Pasien, atau NIK..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
                    <?php if(!empty($search_query)): ?>
                    <a href="master_pasien.php" class="btn btn-light-success d-flex align-items-center" title="Refresh"><i class="ti ti-refresh"></i></a>
                    <?php endif; ?>
                  </div>
                </form>
                
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                  <a href="tambah_pasien.php" class="btn btn-primary">
                    <i class="ti ti-plus me-1"></i> Tambah Pasien Baru
                  </a>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header">
              <h5>Daftar Semua Pasien</h5>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                  <thead class="table-light">
                    <tr>
                      <th style="width: 12%;">No. Rekam Medis</th>
                      <th>Nama Pasien</th>
                      <th style="width: 15%;">No. Handphone</th>
                      <th style="width: 15%;">Usia (Tgl Lahir)</th>
                      <th style="width: 15%;">Tgl Daftar</th>
                      <th class="text-center" style="width: 10%;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                      if (mysqli_num_rows($result_pasien) > 0) {
                        while($pasien = mysqli_fetch_assoc($result_pasien)) {
                          
                          $dob = new DateTime($pasien['tanggal_lahir']);
                          $today = new DateTime('today');
                          $usia = $dob->diff($today)->y;
                          
                          $tgl_lahir_formatted = date('d M Y', strtotime($pasien['tanggal_lahir']));
                          $tgl_daftar_formatted = date('d M Y', strtotime($pasien['tgl_pendaftaran']));
                    ?>
                    <tr>
                      <td><strong><?php echo htmlspecialchars($pasien['no_rm']); ?></strong></td>
                      <td><?php echo htmlspecialchars($pasien['nama_lengkap']); ?></td>
                      <td><?php echo htmlspecialchars($pasien['no_hp']); ?></td>
                      <td>
                        <?php echo $usia; ?> tahun
                        <br><small class="text-muted">(<?php echo $tgl_lahir_formatted; ?>)</small>
                      </td>
                      <td><?php echo $tgl_daftar_formatted; ?></td>
                      <td class="text-center">
                        
                        <a href="detail_pasien.php?id_pasien=<?php echo $pasien['id_pasien']; ?>" 
                           class="btn btn-sm btn-light-info" 
                           title="Lihat Detail Pasien">
                            <i class="ti ti-eye"></i>
                        </a>
                        
                        <a href="edit_pasien.php?id_pasien=<?php echo $pasien['id_pasien']; ?>" 
                           class="btn btn-sm btn-light-primary ms-1" 
                           title="Edit Data Pasien">
                            <i class="ti ti-pencil"></i>
                        </a>
                        
                      </td>
                    </tr>
                    <?php
                        } // Akhir loop while
                      } else {
                        $colspan = 6;
                        $message = empty($search_query) ? "Belum ada data pasien." : "Data pasien tidak ditemukan.";
                        echo '<tr><td colspan="' . $colspan . '" class="text-center">' . $message . '</td></tr>';
                      }
                      mysqli_stmt_close($stmt);
                    ?>
                  </tbody>
                </table>
              </div>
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
  <script src="../assetsD/js/pcoded.js"></script> <script src="../assets/js/pcoded.js"></script> <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>

</body>
</html>