<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

// Ambil ID Penjadwalan Behel dari URL
$id_jadwal = $_GET['id'] ?? null;

if (!$id_jadwal) {
    die("ID Jadwal tidak ditemukan.");
}

// 1. Ambil Info Utama Pasien & Total Hutang
$sql_info = "SELECT p.nama_lengkap, p.no_rm, b.total_biaya_disepakati, b.termin_cicilan, b.tanggal_pemasangan
             FROM penjadwalan_behel b
             JOIN master_pasien p ON b.id_pasien = p.id_pasien
             WHERE b.id_jadwal_behel = '$id_jadwal'";
$info = mysqli_fetch_assoc(mysqli_query($conn, $sql_info));

// 2. Cek apakah tabel cicilan sudah digenerate? Jika belum, generate sekarang (Otomatisasi)
// Logika: Total Biaya / Termin
$cek_cicilan = mysqli_query($conn, "SELECT count(*) as total FROM detail_cicilan WHERE id_jadwal_behel = '$id_jadwal'");
$row_cek = mysqli_fetch_assoc($cek_cicilan);

if ($row_cek['total'] == 0 && $info['termin_cicilan'] > 0) {
    // GENERATE DATA CICILAN PERTAMA KALI
    $nominal_per_bulan = $info['total_biaya_disepakati'] / $info['termin_cicilan'];
    $tgl_mulai = new DateTime($info['tanggal_pemasangan']); // Start bulan depan setelah pasang

    for ($i = 1; $i <= $info['termin_cicilan']; $i++) {
        $tgl_mulai->modify('+1 month'); // Jatuh tempo bulan berikutnya
        $tgl_db = $tgl_mulai->format('Y-m-d');
        
        $sql_ins = "INSERT INTO detail_cicilan (id_jadwal_behel, cicilan_ke, jatuh_tempo, nominal_tagihan) 
                    VALUES ('$id_jadwal', '$i', '$tgl_db', '$nominal_per_bulan')";
        mysqli_query($conn, $sql_ins);
    }
}

// 3. Ambil List Cicilan
$sql_list = "SELECT * FROM detail_cicilan WHERE id_jadwal_behel = '$id_jadwal' ORDER BY cicilan_ke ASC";
$result_list = mysqli_query($conn, $sql_list);

// Hitung Progress
$terbayar = 0;
while($row = mysqli_fetch_assoc($result_list)) {
    if($row['status_cicilan'] == 'Lunas') $terbayar += $row['nominal_tagihan'];
}
mysqli_data_seek($result_list, 0); // Reset pointer loop
$sisa_tagihan = $info['total_biaya_disepakati'] - $terbayar;
$persen_bayar = ($terbayar / $info['total_biaya_disepakati']) * 100;
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <title>Kartu Cicilan - <?php echo $info['nama_lengkap']; ?></title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link">
  <link rel="stylesheet" href="../assets/css/style-preset.css">
  <style>
      .badge-soft-warning { background-color: #fff8dd; color: #ffc107; }
      .badge-soft-success { background-color: #d1e7dd; color: #198754; }
      .badge-soft-danger { background-color: #f8d7da; color: #dc3545; }
      .card-cicilan { border-left: 5px solid #7267EF; }
  </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">

<?php include 'sidebar_admin.php'; ?>

<?php include 'header_admin.php'; ?>

  <div class="pc-container">
    <div class="pc-content">
      
      <div class="page-header">
        <div class="page-block">
            <div class="row align-items-center">
                <div class="col-md-12">
                    <div class="page-header-title">
                        <h5 class="m-b-10">Rincian Pembayaran Cicilan</h5>
                    </div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="pembayaran_dan_cicilan.php">Kembali</a></li>
                        <li class="breadcrumb-item active"><?php echo $info['nama_lengkap']; ?></li>
                    </ul>
                </div>
            </div>
        </div>
      </div>

      <div class="row">
          <div class="col-md-4">
              <div class="card card-cicilan">
                  <div class="card-body">
                      <div class="d-flex align-items-center mb-3">
                          <div class="flex-shrink-0">
                              <span class="avatar avatar-lg bg-light-primary text-primary rounded-circle">
                                  <i class="ti ti-user fs-2"></i>
                              </span>
                          </div>
                          <div class="flex-grow-1 ms-3">
                              <h5 class="mb-1"><?php echo $info['nama_lengkap']; ?></h5>
                              <p class="mb-0 text-muted"><?php echo $info['no_rm']; ?></p>
                          </div>
                      </div>
                      <hr>
                      <div class="row text-center">
                          <div class="col-6 border-end">
                              <h6 class="text-muted mb-1">Total Paket</h6>
                              <h5 class="mb-0 text-dark">Rp <?php echo number_format($info['total_biaya_disepakati'], 0, ',', '.'); ?></h5>
                          </div>
                          <div class="col-6">
                              <h6 class="text-muted mb-1">Sisa Hutang</h6>
                              <h5 class="mb-0 text-danger">Rp <?php echo number_format($sisa_tagihan, 0, ',', '.'); ?></h5>
                          </div>
                      </div>
                      <div class="mt-4">
                          <label class="form-label d-flex justify-content-between">
                              <span>Progress Pembayaran</span>
                              <span><?php echo number_format($persen_bayar, 1); ?>%</span>
                          </label>
                          <div class="progress" style="height: 8px;">
                              <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $persen_bayar; ?>%"></div>
                          </div>
                      </div>
                  </div>
              </div>
          </div>

          <div class="col-md-8">
              <div class="card">
                  <div class="card-header d-flex justify-content-between align-items-center">
                      <h5>Kartu Cicilan</h5>
                      <small class="text-muted">Tenor: <?php echo $info['termin_cicilan']; ?> Bulan</small>
                  </div>
                  <div class="card-body p-0">
                      <div class="table-responsive">
                          <table class="table table-hover mb-0">
                              <thead class="bg-light">
                                  <tr>
                                      <th>Ke</th>
                                      <th>Jatuh Tempo</th>
                                      <th>Nominal</th>
                                      <th>Tgl Bayar</th>
                                      <th>Status</th>
                                      <th class="text-end">Aksi</th>
                                  </tr>
                              </thead>
                              <tbody>
                                  <?php 
                                  $today = date('Y-m-d');
                                  while($row = mysqli_fetch_assoc($result_list)): 
                                      // Logika Status Warna
                                      $status_badge = 'bg-light-secondary text-secondary';
                                      if ($row['status_cicilan'] == 'Lunas') {
                                          $status_badge = 'bg-light-success text-success';
                                      } elseif ($row['status_cicilan'] == 'Menunggu Validasi') {
                                          $status_badge = 'bg-light-warning text-warning';
                                      } elseif ($row['jatuh_tempo'] < $today && $row['status_cicilan'] == 'Belum Lunas') {
                                          $status_badge = 'bg-light-danger text-danger';
                                          $row['status_cicilan'] = 'Terlambat'; // Display purpose only
                                      }
                                  ?>
                                  <tr>
                                      <td><span class="fw-bold">#<?php echo $row['cicilan_ke']; ?></span></td>
                                      <td><?php echo date('d M Y', strtotime($row['jatuh_tempo'])); ?></td>
                                      <td>Rp <?php echo number_format($row['nominal_tagihan'], 0, ',', '.'); ?></td>
                                      <td>
                                          <?php echo $row['tanggal_bayar'] ? date('d/m/y H:i', strtotime($row['tanggal_bayar'])) : '-'; ?>
                                      </td>
                                      <td>
                                          <span class="badge rounded-pill <?php echo $status_badge; ?>">
                                              <?php echo $row['status_cicilan']; ?>
                                          </span>
                                      </td>
                                      <td class="text-end">
                                          <?php if($row['status_cicilan'] == 'Menunggu Validasi'): ?>
                                              <button class="btn btn-sm btn-warning" 
                                                      onclick="showValidasiModal(<?php echo $row['id_cicilan']; ?>, '<?php echo $row['bukti_pembayaran']; ?>', <?php echo $row['nominal_tagihan']; ?>)">
                                                  <i class="ti ti-eye"></i> Validasi
                                              </button>
                                          
                                          <?php elseif($row['status_cicilan'] == 'Belum Lunas' || $row['status_cicilan'] == 'Terlambat'): ?>
                                              <button class="btn btn-sm btn-primary" 
                                                      onclick="showBayarModal(<?php echo $row['id_cicilan']; ?>, <?php echo $row['nominal_tagihan']; ?>)">
                                                  <i class="ti ti-wallet"></i> Bayar
                                              </button>
                                          
                                          <?php else: ?>
                                              <button class="btn btn-sm btn-light-success disabled"><i class="ti ti-check"></i> Selesai</button>
                                          <?php endif; ?>
                                      </td>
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

  <div class="modal fade" id="modalValidasi" tabindex="-1">
    <div class="modal-dialog">
        <form action="API_proses_pembayaran.php" method="POST" class="modal-content">
            <input type="hidden" name="action" value="validasi">
            <input type="hidden" name="id_cicilan" id="val_id_cicilan">
            <div class="modal-header">
                <h5 class="modal-title">Validasi Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p>Pasien telah mengupload bukti pembayaran sebesar:</p>
                <h3 class="text-primary" id="val_nominal">Rp 0</h3>
                <div class="mt-3 mb-3 p-2 border rounded bg-light">
                    <img src="" id="val_img_bukti" class="img-fluid rounded" alt="Bukti Transfer" style="max-height: 300px;">
                    <p class="mt-2 text-muted small">Klik kanan pada gambar untuk memperbesar</p>
                </div>
                <div class="form-group text-start">
                    <label>Catatan Admin (Opsional)</label>
                    <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Dana diterima di BCA"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="keputusan" value="tolak" class="btn btn-danger">Tolak (Bukti Palsu)</button>
                <button type="submit" name="keputusan" value="terima" class="btn btn-success">Terima & Lunaskan</button>
            </div>
        </form>
    </div>
  </div>

  <div class="modal fade" id="modalBayar" tabindex="-1">
    <div class="modal-dialog">
        <form action="API_proses_pembayaran.php" method="POST" class="modal-content">
            <input type="hidden" name="action" value="bayar_manual">
            <input type="hidden" name="id_cicilan" id="bayar_id_cicilan">
            <div class="modal-header">
                <h5 class="modal-title">Input Pembayaran Tunai/Manual</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">Admin menginput pembayaran secara manual (Pasien datang ke klinik/Cash).</div>
                <div class="mb-3">
                    <label class="form-label">Nominal Tagihan</label>
                    <input type="text" class="form-control" id="bayar_nominal_display" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Metode Pembayaran</label>
                    <select name="metode" class="form-select" required>
                        <option value="Cash">Tunai (Cash)</option>
                        <option value="Transfer">Transfer Bank</option>
                        <option value="EDC">Kartu Debit/Kredit (EDC)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
  </div>

<script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // 1. Ambil elemen tombol toggle dan sidebar
      var sidebarHideBtn = document.querySelector('#sidebar-hide');
      var sidebar = document.querySelector('.pc-sidebar');
      
      // 2. Cek apakah elemen ada sebelum menambah event listener
      if (sidebarHideBtn && sidebar) {
          sidebarHideBtn.addEventListener('click', function(e) {
              e.preventDefault(); // Mencegah link pindah halaman

              // 3. Logika Toggle (Buka/Tutup)
              // Jika layar Desktop (>= 1025px), gunakan class pc-sidebar-hide
              if (window.innerWidth >= 1025) {
                  sidebar.classList.toggle('pc-sidebar-hide');
              } else {
                  // Jika layar Mobile (< 1025px), gunakan class mob-sidebar-active
                  sidebar.classList.toggle('mob-sidebar-active');
              }
          });
      }
      
      // (Opsional) Menutup sidebar saat klik di luar area sidebar pada mode mobile
      document.addEventListener('click', function(event) {
          if (window.innerWidth < 1025) {
              if (!sidebar.contains(event.target) && !sidebarHideBtn.contains(event.target) && sidebar.classList.contains('mob-sidebar-active')) {
                  sidebar.classList.remove('mob-sidebar-active');
              }
          }
      });
    });
  </script>
    
  <script>
      const formatRupiah = (num) => new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'}).format(num);

      // Trigger Modal Validasi
      function showValidasiModal(id, imgFile, nominal) {
          document.getElementById('val_id_cicilan').value = id;
          document.getElementById('val_nominal').innerText = formatRupiah(nominal);
          // Asumsi gambar ada di folder ../uploads/bukti_bayar/
          document.getElementById('val_img_bukti').src = '../uploads/bukti_bayar/' + imgFile; 
          
          new bootstrap.Modal(document.getElementById('modalValidasi')).show();
      }

      // Trigger Modal Bayar Manual
      function showBayarModal(id, nominal) {
          document.getElementById('bayar_id_cicilan').value = id;
          document.getElementById('bayar_nominal_display').value = formatRupiah(nominal);
          
          new bootstrap.Modal(document.getElementById('modalBayar')).show();
      }
  </script>
</body>
</html>