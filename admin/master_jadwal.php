<?php
// (BAGIAN PHP 1: Cek Stempel/Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];

// (BAGIAN PHP 2: Panggil Koneksi & Siapkan Data)
require '../koneksi.php';

// 1. Buat "Kamus" Dokter (Kode Anda sudah bagus)
$dokter_list = [];
// [PERBAIKAN] Ambil dari master_dokter (Asumsi nama kolom nama_lengkap)
$sql_dokter = "SELECT id_dokter, nama_lengkap FROM master_dokter"; 
$result_dokter = mysqli_query($conn, $sql_dokter);
while ($row_dokter = mysqli_fetch_assoc($result_dokter)) {
    $dokter_list[$row_dokter['id_dokter']] = $row_dokter['nama_lengkap'];
}

// [PERUBAHAN LOGIKA TOTAL]
// 2. Buat "Kamus" Jadwal Dokter dari tabel baru
$jadwal_lookup = [];
// Format: $jadwal_lookup[id_shift][hari] = id_dokter
$sql_lookup = "SELECT id_shift, hari, id_dokter FROM jadwal_dokter";
$result_lookup = mysqli_query($conn, $sql_lookup);
while ($jd = mysqli_fetch_assoc($result_lookup)) {
    $jadwal_lookup[$jd['id_shift']][$jd['hari']] = $jd['id_dokter'];
}

// 3. Ambil Data Shift untuk Grup 1 (Minggu 1 & 3) dari tabel baru
$sql_grup1 = "SELECT * FROM jadwal_shift WHERE grup_minggu = '1&3' ORDER BY shift ASC";
$result_grup1 = mysqli_query($conn, $sql_grup1);

// 4. Ambil Data Shift untuk Grup 2 (Minggu 2 & 4) dari tabel baru
$sql_grup2 = "SELECT * FROM jadwal_shift WHERE grup_minggu = '2&4' ORDER BY shift ASC";
$result_grup2 = mysqli_query($conn, $sql_grup2);
// [AKHIR PERUBAHAN LOGIKA]


// Helper function kecil (Kode Anda sudah bagus, tapi saya modifikasi sedikit)
function getNamaDokter($id_shift_saat_ini, $nama_hari, $kamus_jadwal, $kamus_dokter) {
    // Cek apakah ada data dokter di kamus jadwal untuk shift dan hari ini
    if (isset($kamus_jadwal[$id_shift_saat_ini][$nama_hari])) {
        
        $id_dokter = $kamus_jadwal[$id_shift_saat_ini][$nama_hari];
        
        // Cek apakah ID dokter itu ada di kamus dokter
        if (isset($kamus_dokter[$id_dokter])) {
            return $kamus_dokter[$id_dokter];
        } else {
            return '<span class="text-danger">ID Dokter: ' . $id_dokter . ' (Tidak Ditemukan)</span>';
        }

    } else {
        return '<span class="text-muted fst-italic">Kosong</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Master Jadwal Praktek | Klinik Gigi</title>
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
                <h5 class="m-b-10">Master Jadwal Praktek</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Master Jadwal</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        
        <div class="col-12">
          <div class="card">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h5 class="mb-0">Template Jadwal</h5>
                <p class="text-muted mb-0">Atur jadwal dokter untuk semua minggu.</p>
              </div>
              <a href="edit_jadwal.php" class="btn btn-primary">
                <i class="ti ti-pencil me-1"></i> Edit Master Jadwal
              </a>
            </div>
          </div>
        </div>

        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h5>Jadwal Praktek - <strong>Minggu 1 & 3</strong></h5>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                  <thead class="table-light">
                    <tr>
                      <th style="width: 5%;">Shift</th>
                      <th style="width: 12%;">Jam Praktek</th>
                      <th>Senin</th>
                      <th>Selasa</th>
                      <th>Rabu</th>
                      <th>Kamis</th>
                      <th>Jum'at</th>
                      <th>Sabtu</th>
                      <th>Minggu</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while($row_shift = mysqli_fetch_assoc($result_grup1)): 
                        $id_shift_saat_ini = $row_shift['id_shift'];
                    ?>
                    <tr>
                      <td><?php echo $row_shift['shift']; ?></td>
                      <td><?php echo htmlspecialchars($row_shift['jam_praktek']); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Senin', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Selasa', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Rabu', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Kamis', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Jumat', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Sabtu', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Minggu', $jadwal_lookup, $dokter_list); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h5>Jadwal Praktek - <strong>Minggu 2 & 4</strong></h5>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                  <thead class="table-light">
                    <tr>
                      <th style="width: 5%;">Shift</th>
                      <th style="width: 12%;">Jam Praktek</th>
                      <th>Senin</th>
                      <th>Selasa</th>
                      <th>Rabu</th>
                      <th>Kamis</th>
                      <th>Jum'at</th>
                      <th>Sabtu</th>
                      <th>Minggu</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while($row_shift = mysqli_fetch_assoc($result_grup2)): 
                        $id_shift_saat_ini = $row_shift['id_shift'];
                    ?>
                    <tr>
                      <td><?php echo $row_shift['shift']; ?></td>
                      <td><?php echo htmlspecialchars($row_shift['jam_praktek']); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Senin', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Selasa', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Rabu', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Kamis', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Jumat', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Sabtu', $jadwal_lookup, $dokter_list); ?></td>
                      <td><?php echo getNamaDokter($id_shift_saat_ini, 'Minggu', $jadwal_lookup, $dokter_list); ?></td>
                    </tr>
                    <?php endwhile; ?>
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
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>
  <script>change_box_container('false');</script>
  <script>layout_rtl_change('false');</script>
  <script>preset_change("preset-1");</script>
  <script>font_change("Public-Sans");</script>

</body>
</html>