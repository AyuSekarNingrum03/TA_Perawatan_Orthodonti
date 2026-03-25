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

// (BAGIAN PHP 2: Logika Filter)
$filter = $_GET['filter'] ?? 'semua';
$sql_where = "";
$params = [];
$types = "";

// Filter berdasarkan kolom 'tanggal_pemasangan' di tabel penjadwalan_behel (alias pb)
if ($filter == 'hari_ini') {
    $sql_where = "WHERE pb.tanggal_pemasangan = CURDATE()";
} elseif ($filter == 'minggu_ini') {
    $sql_where = "WHERE YEARWEEK(pb.tanggal_pemasangan, 1) = YEARWEEK(CURDATE(), 1)"; 
} elseif ($filter == 'bulan_ini') {
    $sql_where = "WHERE MONTH(pb.tanggal_pemasangan) = MONTH(CURDATE()) AND YEAR(pb.tanggal_pemasangan) = YEAR(CURDATE())";
} elseif ($filter == 'tanggal' && isset($_GET['date'])) {
    $sql_where = "WHERE pb.tanggal_pemasangan = ?";
    $params[] = $_GET['date']; 
    $types = "s";
}

// (BAGIAN PHP 3: Ambil Data Penjadwalan Behel & Cek Status Tagihan)
// Perubahan: Kita menghapus kolom yang tidak ada dan menambahkan subquery untuk cek sisa tagihan
$sql = "SELECT 
            pb.id_jadwal_behel, 
            pb.tanggal_pemasangan, 
            pb.jam_pemasangan, 
            pb.status_pemasangan,
            pb.termin_cicilan,
            pb.total_biaya_disepakati,
            p.nama_lengkap AS nama_pasien,
            p.no_rm,
            d.nama_lengkap AS nama_dokter,
            pkt.nama_paket,
            -- Subquery: Menghitung berapa baris tagihan yang statusnya 'Belum Lunas' untuk jadwal ini
            (SELECT COUNT(*) FROM tagihan_behel tb WHERE tb.id_jadwal_behel = pb.id_jadwal_behel AND tb.status_tagihan = 'Belum Lunas') as sisa_tagihan
        FROM penjadwalan_behel pb
        JOIN master_pasien p ON pb.id_pasien = p.id_pasien
        JOIN master_dokter d ON pb.id_dokter = d.id_dokter
        JOIN master_paket pkt ON pb.id_paket = pkt.id_paket
        $sql_where
        ORDER BY pb.tanggal_pemasangan DESC, pb.jam_pemasangan ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result_jadwal = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Daftar Penjadwalan Behel | Klinik Gigi</title>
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
            <div class="col-md-6">
              <div class="page-header-title"><h5 class="m-b-10">Daftar Penjadwalan Behel</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Penjadwalan Behel</li>
              </ul>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="tambah_penjadwalan_pemasangan_behel.php" class="btn btn-primary">
                    <i class="ti ti-plus me-1"></i> Tambah Jadwal Baru
                </a>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
          
          <?php if (isset($_GET['status']) && $_GET['status'] == 'sukses_input'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Berhasil!</strong> Jadwal pemasangan behel dan data pasien baru berhasil disimpan.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endif; ?>

          <?php include '../komponen_kalender.php'; ?>

          <div class="btn-group w-100 mb-3" role="group" aria-label="Filter Jadwal">
            <a href="penjadwalan_pasang_behel.php?filter=semua" 
               class="btn <?php echo ($filter == 'semua') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              Semua
            </a>
            <a href="penjadwalan_pasang_behel.php?filter=hari_ini" 
               class="btn <?php echo ($filter == 'hari_ini') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              Hari Ini
            </a>
            <a href="penjadwalan_pasang_behel.php?filter=minggu_ini" 
               class="btn <?php echo ($filter == 'minggu_ini') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              Minggu Ini
            </a>
            <a href="penjadwalan_pasang_behel.php?filter=bulan_ini" 
               class="btn <?php echo ($filter == 'bulan_ini') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              Bulan Ini
            </a>
          </div>

          <div class="card">
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Pasien</th>
                      <th>Dokter</th>
                      <th>Jadwal</th>
                      <th>Paket Behel</th>
                      <th>Metode Bayar</th>
                      <th style="width: 15%;">Status Bayar</th>
                      <th class="text-center" style="width: 10%;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                      if (mysqli_num_rows($result_jadwal) > 0) {
                        while($row = mysqli_fetch_assoc($result_jadwal)) {
                          
                          $tgl_formatted = date('d M Y', strtotime($row['tanggal_pemasangan']));
                          $jam_formatted = date('H:i', strtotime($row['jam_pemasangan']));
                          
                          // Badge Status Pemasangan (Status Tindakan)
                          $status_tindakan = '';
                          switch ($row['status_pemasangan']) {
                            case 'Terjadwal': $status_tindakan = '<span class="badge bg-light-primary text-primary">Terjadwal</span>'; break;
                            case 'Selesai': $status_tindakan = '<span class="badge bg-light-success text-success">Selesai</span>'; break;
                            case 'Tidak Datang': $status_tindakan = '<span class="badge bg-light-warning text-warning">No-show</span>'; break;
                            case 'Batal': $status_tindakan = '<span class="badge bg-light-danger text-danger">Batal</span>'; break;
                          }

                          // LOGIKA BARU: Menentukan Tampilan Pembayaran berdasarkan Termin & Sisa Tagihan
                          $info_pembayaran = '';
                          $status_bayar_badge = '';
                          
                          if ($row['termin_cicilan'] <= 1) {
                              // Jika termin 1, berarti Tunai/Lunas di awal
                              $info_pembayaran = 'Tunai (Full)';
                              $status_bayar_badge = '<span class="badge bg-light-success text-success">Lunas</span>';
                          } else {
                              // Jika termin > 1, berarti Cicilan
                              $info_pembayaran = 'Cicilan (' . $row['termin_cicilan'] . 'x)';
                              
                              // Cek hasil subquery 'sisa_tagihan'
                              if ($row['sisa_tagihan'] > 0) {
                                  // Masih ada tagihan yg belum lunas
                                  $status_bayar_badge = '<span class="badge bg-light-warning text-warning">Belum Lunas</span>';
                                  $status_bayar_badge .= '<div class="small text-danger mt-1" style="font-size:11px;">Kurang '.$row['sisa_tagihan'].'x tagihan</div>';
                              } else {
                                  // Tidak ada tagihan pending, berarti Lunas
                                  $status_bayar_badge = '<span class="badge bg-light-success text-success">Lunas</span>';
                              }
                          }
                    ?>
                    <tr>
                      <td>
                          <div class="fw-bold"><?php echo htmlspecialchars($row['nama_pasien']); ?></div>
                          <small class="text-muted"><?php echo htmlspecialchars($row['no_rm']); ?></small>
                          <div class="mt-1"><?php echo $status_tindakan; ?></div>
                      </td>
                      <td><?php echo htmlspecialchars($row['nama_dokter']); ?></td>
                      <td>
                          <div><?php echo $tgl_formatted; ?></div>
                          <small class="text-muted"><?php echo $jam_formatted; ?></small>
                      </td>
                      <td>
                          <?php echo htmlspecialchars($row['nama_paket']); ?>
                          <div class="small text-muted">Rp <?php echo number_format($row['total_biaya_disepakati'], 0, ',', '.'); ?></div>
                      </td>
                      <td><?php echo $info_pembayaran; ?></td>
                      <td><?php echo $status_bayar_badge; ?></td>
                      <td class="text-center">
                        <div class="btn-group" role="group">
                             <a href="reschedule_behel.php?id=<?php echo $row['id_jadwal_behel']; ?>" class="btn btn-sm btn-icon btn-light-warning" title="Reschedule">
                                <i class="ti ti-calendar-time"></i>
                            </a>
                             <a href="detail_tagihan_behel.php?id=<?php echo $row['id_jadwal_behel']; ?>" class="btn btn-sm btn-icon btn-light-primary" title="Detail Tagihan">
                                <i class="ti ti-file-invoice"></i>
                            </a>
                        </div>
                      </td>
                    </tr>
                    <?php
                        } // Akhir loop
                      } else {
                        echo '<tr><td colspan="7" class="text-center py-4">Tidak ada jadwal pemasangan behel untuk filter ini.</td></tr>';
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
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>

</body>
</html>