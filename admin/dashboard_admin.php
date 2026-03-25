<?php
// (BAGIAN PHP 1: Cek Session & Koneksi)
session_start();
require '../koneksi.php';

// Set Timezone
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

$username = $_SESSION['username'];
$role = $_SESSION['role_user'];

// ==========================================================
// 2. QUERY STATISTIK DASHBOARD (KARTU ATAS)
// ==========================================================

// A. Total Pasien
$d_pasien = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM master_pasien"));
$total_pasien = $d_pasien['total'];

// B. Dokter Aktif
$d_dokter = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM master_dokter WHERE status_dokter = 'Aktif'"));
$total_dokter = $d_dokter['total'];

// C. Validasi Pembayaran (Pending)
$d_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pembayaran_cicilan WHERE status_verifikasi = 'Pending'"));
$total_pending_bayar = $d_pending['total'];

// D. Kunjungan Hari Ini
$today = date('Y-m-d');
$d_tr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM reservasi WHERE tanggal_reservasi = '$today' AND status_reservasi != 'Dibatalkan'"));
$d_tk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jadwal_kontrol_behel WHERE tanggal_kontrol = '$today' AND status_kontrol = 'Terjadwal'"));
$total_kunjungan_today = $d_tr['total'] + $d_tk['total'];

// D2. Total Omset (Untuk Display jika perlu)
$d_omset = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(nominal_bayar) as total FROM pembayaran_cicilan WHERE status_verifikasi = 'Diterima'"));
$total_omset = $d_omset['total'] ?? 0;


// ==========================================================
// 3. QUERY UNTUK 3 GRAFIK (LENGKAP)
// ==========================================================

// GRAFIK 1: TREN PENDAPATAN (6 Bulan)
$income_label = [];
$income_data = [];
$q_income = "SELECT DATE_FORMAT(tanggal_bayar, '%M %Y') as bulan, SUM(nominal_bayar) as total
             FROM pembayaran_cicilan
             WHERE status_verifikasi = 'Diterima'
             GROUP BY YEAR(tanggal_bayar), MONTH(tanggal_bayar)
             ORDER BY tanggal_bayar DESC LIMIT 6";
$res_income = mysqli_query($conn, $q_income);
$temp_income = [];
while($row = mysqli_fetch_assoc($res_income)){ $temp_income[] = $row; }
$temp_income = array_reverse($temp_income);
foreach($temp_income as $row){
    $income_label[] = $row['bulan'];
    $income_data[] = $row['total'];
}

// GRAFIK 2: TREN KUNJUNGAN (6 Bulan) - [DIKEMBALIKAN]
$kunjungan_label = [];
$kunjungan_data = [];
$q_kunjungan = "
    SELECT DATE_FORMAT(tgl, '%M %Y') as bulan, COUNT(*) as total FROM (
        SELECT tanggal_kontrol as tgl FROM jadwal_kontrol_behel WHERE status_kontrol = 'Selesai'
        UNION ALL
        SELECT tanggal_pemasangan as tgl FROM penjadwalan_behel WHERE status_pemasangan = 'Selesai'
    ) as gabungan
    GROUP BY YEAR(tgl), MONTH(tgl)
    ORDER BY tgl ASC LIMIT 6
";
$res_kunjungan = mysqli_query($conn, $q_kunjungan);
while($row = mysqli_fetch_assoc($res_kunjungan)){
    $kunjungan_label[] = $row['bulan'];
    $kunjungan_data[] = $row['total'];
}

// GRAFIK 3: PAKET POPULER
$paket_label = [];
$paket_data = [];
$q_paket = "SELECT mp.nama_paket, COUNT(pb.id_jadwal_behel) as total
            FROM penjadwalan_behel pb
            JOIN master_paket mp ON pb.id_paket = mp.id_paket
            GROUP BY mp.id_paket";
$res_paket = mysqli_query($conn, $q_paket);
while($row = mysqli_fetch_assoc($res_paket)){
    $paket_label[] = $row['nama_paket'];
    $paket_data[] = (int)$row['total'];
}

// ==========================================================
// 4. QUERY TABEL JADWAL TERBARU
// ==========================================================
$q_tabel_pending = "SELECT r.*, d.nama_lengkap as nama_dokter 
                    FROM reservasi r 
                    JOIN master_dokter d ON r.id_dokter = d.id_dokter 
                    WHERE r.status_reservasi = 'Terkonfirmasi' 
                    ORDER BY r.tanggal_reservasi ASC, r.jam_reservasi ASC 
                    LIMIT 5";
$r_tabel_pending = mysqli_query($conn, $q_tabel_pending);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Dashboard Admin | Klinik Gigi</title>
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
  
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

  <style>
      .card-stat { border: none; transition: transform 0.2s; cursor: default; }
      .card-stat:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
      
      .bg-light-primary { background-color: #e3f2fd; color: #2196f3; }
      .bg-light-success { background-color: #e8f5e9; color: #4caf50; }
      .bg-light-warning { background-color: #fff3e0; color: #ff9800; }
      .bg-light-danger { background-color: #ffebee; color: #f44336; }
  </style>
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
            <div class="page-header-title"><h5 class="m-b-10">Dashboard Admin</h5></div>
            <ul class="breadcrumb">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item">Dashboard</li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 col-xl-3">
        <div class="card card-stat">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-2">Total Pasien</h6>
                    <h3 class="mb-0 fw-bold"><?php echo $total_pasien; ?></h3>
                </div>
                <div class="avtar avtar-s bg-light-primary text-primary"><i class="ti ti-users f-20"></i></div>
            </div>
            <p class="mb-0 text-muted text-sm mt-3">Terdaftar di sistem</p>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card card-stat">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-2">Dokter Aktif</h6>
                    <h3 class="mb-0 fw-bold"><?php echo $total_dokter; ?></h3>
                </div>
                <div class="avtar avtar-s bg-light-success text-success"><i class="ti ti-stethoscope f-20"></i></div>
            </div>
            <p class="mb-0 text-muted text-sm mt-3">Siap melayani</p>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card card-stat">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-2">Validasi Pembayaran</h6>
                    <h3 class="mb-0 fw-bold text-danger"><?php echo $total_pending_bayar; ?></h3>
                </div>
                <div class="avtar avtar-s bg-light-danger text-danger"><i class="ti ti-bell-ringing f-20"></i></div>
            </div>
            <p class="mb-0 text-muted text-sm mt-3"><a href="pembayaran_dan_cicilan.php" class="text-danger text-decoration-none">Segera proses <i class="ti ti-arrow-right"></i></a></p>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card card-stat">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-2">Kunjungan Hari Ini</h6>
                    <h3 class="mb-0 fw-bold"><?php echo $total_kunjungan_today; ?></h3>
                </div>
                <div class="avtar avtar-s bg-light-warning text-warning"><i class="ti ti-calendar-event f-20"></i></div>
            </div>
            <p class="mb-0 text-muted text-sm mt-3">Pasang & Kontrol</p>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
        
        <div class="col-lg-8">
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Tingkat Kesibukan Klinik (Kunjungan)</h5>
                    <i class="ti ti-chart-bar text-primary fs-4"></i>
                </div>
                <div class="card-body">
                    <div id="chartKunjungan" style="min-height: 300px;"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Tren Pendapatan Klinik</h5>
                    <i class="ti ti-chart-line text-success fs-4"></i>
                </div>
                <div class="card-body">
                    <div id="chartIncome" style="min-height: 300px;"></div>
                </div>
            </div>

            <div class="card tbl-card">
                <div class="card-header">
                    <h5 class="mb-0">Jadwal Reservasi (Akan Datang)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>TANGGAL & JAM</th>
                                    <th>PASIEN</th>
                                    <th>DOKTER</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($r_tabel_pending) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($r_tabel_pending)): ?>
                                    <tr>
                                        <td>
                                            <span class="d-block fw-bold"><?php echo date('d M Y', strtotime($row['tanggal_reservasi'])); ?></span>
                                            <small class="text-muted"><?php echo substr($row['jam_reservasi'], 0, 5); ?> WIB</small>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avtar avtar-xs bg-light-primary rounded-circle me-2">
                                                    <i class="ti ti-user"></i>
                                                </div>
                                                <h6 class="mb-0"><?php echo $row['nama_pasien']; ?></h6>
                                            </div>
                                        </td>
                                        <td><?php echo $row['nama_dokter']; ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-5 text-muted">
                                            <i class="ti ti-calendar-off f-24 mb-2 d-block"></i>
                                            Belum ada reservasi terkonfirmasi.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <div class="col-lg-4">
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Paket Populer</h5>
                    <i class="ti ti-chart-pie text-info fs-4"></i>
                </div>
                <div class="card-body d-flex justify-content-center align-items-center" style="min-height: 300px;">
                    <div id="chartPaket" class="w-100"></div>
                </div>
            </div>

            <div class="col-md-12">
                <h5 class="mb-3 fw-bold">Akses Cepat Admin</h5>
                <div class="card">
                    <div class="list-group list-group-flush">
                        <a href="reservasi_pasien.php" class="list-group-item list-group-item-action d-flex align-items-center p-3">
                            <div class="avtar avtar-s bg-light-danger rounded-circle me-3"><i class="ti ti-calendar-plus f-20"></i></div>
                            <div>
                                <h6 class="mb-1 text-dark">Kelola Reservasi</h6>
                                <p class="mb-0 text-muted f-12">Tambah atau edit janji temu</p>
                            </div>
                            <i class="ti ti-chevron-right ms-auto text-muted"></i>
                        </a>
                        <a href="master_pasien.php" class="list-group-item list-group-item-action d-flex align-items-center p-3">
                            <div class="avtar avtar-s bg-light-primary rounded-circle me-3"><i class="ti ti-user-plus f-20"></i></div>
                            <div>
                                <h6 class="mb-1 text-dark">Data Pasien</h6>
                                <p class="mb-0 text-muted f-12">Tambah atau edit data pasien</p>
                            </div>
                            <i class="ti ti-chevron-right ms-auto text-muted"></i>
                        </a>
                        <a href="master_dokter.php" class="list-group-item list-group-item-action d-flex align-items-center p-3">
                            <div class="avtar avtar-s bg-light-success rounded-circle me-3"><i class="ti ti-users f-20"></i></div>
                            <div>
                                <h6 class="mb-1 text-dark">Data Dokter</h6>
                                <p class="mb-0 text-muted f-12">Kelola dokter & jadwal praktik</p>
                            </div>
                            <i class="ti ti-chevron-right ms-auto text-muted"></i>
                        </a>
                        <a href="pembayaran_dan_cicilan.php" class="list-group-item list-group-item-action d-flex align-items-center p-3">
                            <div class="avtar avtar-s bg-light-warning rounded-circle me-3"><i class="ti ti-wallet f-20"></i></div>
                            <div>
                                <h6 class="mb-1 text-dark">Keuangan</h6>
                                <p class="mb-0 text-muted f-12">Cek status pembayaran pasien</p>
                            </div>
                            <i class="ti ti-chevron-right ms-auto text-muted"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <div class="row">
        <div class="col-12 text-center text-muted mt-4">
            <p>Sistem Informasi Klinik Gigi &copy; <?php echo date('Y'); ?></p>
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

<script>
    document.addEventListener('DOMContentLoaded', function() {
      var sidebarHideBtn = document.querySelector('#sidebar-hide');
      var sidebar = document.querySelector('.pc-sidebar');
      if (sidebarHideBtn && sidebar) {
          sidebarHideBtn.addEventListener('click', function(e) {
              e.preventDefault(); 
              if (window.innerWidth >= 1025) { sidebar.classList.toggle('pc-sidebar-hide'); } 
              else { sidebar.classList.toggle('mob-sidebar-active'); }
          });
      }
    });

    // --- DATA DARI PHP KE JS ---
    const dataIncome = <?php echo json_encode($income_data); ?>;
    const labelIncome = <?php echo json_encode($income_label); ?>;
    
    const dataKunjungan = <?php echo json_encode($kunjungan_data); ?>;
    const labelKunjungan = <?php echo json_encode($kunjungan_label); ?>;
    
    const dataPaket = <?php echo json_encode($paket_data); ?>;
    const labelPaket = <?php echo json_encode($paket_label); ?>;

    // --- CHART 1: TREN KUNJUNGAN (BAR CHART) ---
    var optionsKunjungan = {
      series: [{
        name: 'Jumlah Kunjungan',
        data: dataKunjungan
      }],
      chart: {
        type: 'bar',
        height: 300,
        toolbar: { show: false }
      },
      plotOptions: {
        bar: {
          borderRadius: 4,
          columnWidth: '50%',
          distributed: true
        }
      },
      dataLabels: { enabled: false },
      xaxis: {
        categories: labelKunjungan,
        labels: { style: { fontSize: '12px' } }
      },
      colors: ['#4680ff', '#0dcaf0', '#20c997', '#ffc107', '#fd7e14', '#dc3545']
    };
    var chartKunjungan = new ApexCharts(document.querySelector("#chartKunjungan"), optionsKunjungan);
    chartKunjungan.render();

    // --- CHART 2: TREN PENDAPATAN (AREA CHART) ---
    var optionsIncome = {
      series: [{
        name: 'Total Pendapatan',
        data: dataIncome
      }],
      chart: {
        type: 'area',
        height: 300,
        toolbar: { show: false },
        zoom: { enabled: false }
      },
      dataLabels: { enabled: false },
      stroke: { curve: 'smooth', width: 3 },
      xaxis: {
        categories: labelIncome,
        labels: { style: { fontSize: '12px', colors: '#666' } }
      },
      yaxis: {
        labels: {
            formatter: function (value) {
                return "Rp " + new Intl.NumberFormat('id-ID').format(value);
            }
        }
      },
      colors: ['#2ca87f'], 
      fill: {
        type: "gradient",
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.7,
          opacityTo: 0.2,
          stops: [0, 90, 100]
        }
      },
      grid: { borderColor: '#f1f1f1' }
    };
    var chartIncome = new ApexCharts(document.querySelector("#chartIncome"), optionsIncome);
    chartIncome.render();

    // --- CHART 3: PAKET POPULER (DONUT CHART) ---
    if (dataPaket.length > 0 && dataPaket.some(val => val > 0)) {
        var optionsPaket = {
          series: dataPaket,
          chart: {
            width: '100%',
            height: 320,
            type: 'donut',
          },
          labels: labelPaket,
          colors: ['#4680ff', '#e58a00', '#2ca87f', '#ff5252', '#20c997'], 
          legend: { position: 'bottom' },
          dataLabels: { enabled: false }, 
          plotOptions: {
            pie: {
              donut: {
                size: '65%',
                labels: {
                  show: true,
                  name: { fontSize: '14px' },
                  value: { fontSize: '16px', fontWeight: 'bold' },
                  total: {
                    show: true,
                    label: 'Total',
                    fontSize: '14px',
                    formatter: function (w) {
                      return w.globals.seriesTotals.reduce((a, b) => { return a + b }, 0)
                    }
                  }
                }
              }
            }
          }
        };
        var chartPaket = new ApexCharts(document.querySelector("#chartPaket"), optionsPaket);
        chartPaket.render();
    } else {
        document.querySelector("#chartPaket").innerHTML = "<p class='text-center text-muted mt-5'>Belum ada data paket.</p>";
    }
</script>

</body>
</html>