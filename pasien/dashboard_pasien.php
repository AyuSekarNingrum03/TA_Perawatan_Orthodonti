<?php
session_start();
require '../koneksi.php';

// Cek Login Pasien
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

$id_pasien = $_SESSION['id_pasien'];

// 1. AMBIL DATA PASIEN
$q_pasien = "SELECT * FROM master_pasien WHERE id_pasien = '$id_pasien'";
$r_pasien = mysqli_query($conn, $q_pasien);
$pasien = mysqli_fetch_assoc($r_pasien);

$nama_lengkap = $pasien['nama_lengkap'];
$no_hp = $pasien['no_hp']; 
$nama_depan = explode(' ', $nama_lengkap)[0];

// Define safe variables
$safe_nama = mysqli_real_escape_string($conn, $nama_lengkap);
$safe_hp   = mysqli_real_escape_string($conn, $no_hp);

$foto_profil = "../assets/images/user/avatar-1.jpg";

// --- [LOGIKA GLOBAL] ---
$tgl_hari_ini = date('Y-m-d');
$tgl_besok    = date('Y-m-d', strtotime('+1 day'));
$hari_ini_angka = (int)date('d'); 

// ==========================================
// [LOGIKA 1] CEK JADWAL TERLEWAT (MISSED)
// ==========================================
$missed_schedule = null;

// 1. Cek Reservasi Umum (Tidak Datang)
$q_miss_r = "SELECT id_reservasi as id, 'reservasi' as type, tanggal_reservasi as tgl 
             FROM reservasi 
             WHERE (nama_pasien='$safe_nama' OR no_hp_pasien='$safe_hp') 
             AND status_reservasi='Tidak Datang' LIMIT 1";
$res_miss_r = mysqli_query($conn, $q_miss_r);

// 2. Cek Pemasangan Behel (Tidak Datang)
$q_miss_p = "SELECT id_jadwal_behel as id, 'pemasangan' as type, tanggal_pemasangan as tgl 
             FROM penjadwalan_behel 
             WHERE id_pasien='$id_pasien' AND status_pemasangan='Tidak Datang' LIMIT 1";
$res_miss_p = mysqli_query($conn, $q_miss_p);

// 3. Cek Kontrol Behel (Tidak Datang)
$q_miss_k = "SELECT id_kontrol as id, 'kontrol' as type, tanggal_kontrol as tgl 
             FROM jadwal_kontrol_behel 
             WHERE id_pasien='$id_pasien' AND status_kontrol='Tidak Datang' LIMIT 1";
$res_miss_k = mysqli_query($conn, $q_miss_k);

// Prioritas notifikasi (Reservasi -> Pemasangan -> Kontrol)
if (mysqli_num_rows($res_miss_r) > 0) {
    $missed_schedule = mysqli_fetch_assoc($res_miss_r);
} elseif (mysqli_num_rows($res_miss_p) > 0) {
    $missed_schedule = mysqli_fetch_assoc($res_miss_p);
} elseif (mysqli_num_rows($res_miss_k) > 0) {
    $missed_schedule = mysqli_fetch_assoc($res_miss_k);
}
// ==========================================


// 2. LOGIKA JADWAL BERIKUTNYA + ID UNTUK ACTION
$next_schedule = null;
$jenis_jadwal = "";
$id_ref = "";
$tipe_ref = "";

// Prioritas 1: Pasang Behel
$q_pasang = "SELECT * FROM penjadwalan_behel WHERE id_pasien = '$id_pasien' AND status_pemasangan = 'Terjadwal' ORDER BY tanggal_pemasangan ASC LIMIT 1";
$r_pasang = mysqli_query($conn, $q_pasang);

if (mysqli_num_rows($r_pasang) > 0) {
    $row = mysqli_fetch_assoc($r_pasang);
    $next_schedule = $row;
    $next_schedule['tanggal'] = $row['tanggal_pemasangan'];
    $next_schedule['jam'] = $row['jam_pemasangan'];
    $jenis_jadwal = "Pasang Behel";
    $id_ref = $row['id_jadwal_behel']; 
    $tipe_ref = "behel";
} else {
    // Prioritas 2: Kontrol Rutin
    $q_kontrol = "SELECT * FROM jadwal_kontrol_behel WHERE id_pasien = '$id_pasien' AND status_kontrol = 'Terjadwal' ORDER BY tanggal_kontrol ASC LIMIT 1";
    $r_kontrol = mysqli_query($conn, $q_kontrol);
    
    if (mysqli_num_rows($r_kontrol) > 0) {
        $row = mysqli_fetch_assoc($r_kontrol);
        $next_schedule = $row;
        $next_schedule['tanggal'] = $row['tanggal_kontrol'];
        $next_schedule['jam'] = $row['jam_kontrol'];
        $jenis_jadwal = "Rutin";
        $id_ref = $row['id_kontrol'];
        $tipe_ref = "kontrol";
    } else {
        // Prioritas 3: Reservasi
        $q_reservasi = "SELECT * FROM reservasi 
                        WHERE (nama_pasien = '$safe_nama' OR no_hp_pasien = '$safe_hp') 
                        AND (status_reservasi = 'Menunggu' OR status_reservasi = 'Terkonfirmasi') 
                        ORDER BY tanggal_reservasi ASC LIMIT 1";
        $r_reservasi = mysqli_query($conn, $q_reservasi);

        if (mysqli_num_rows($r_reservasi) > 0) {
            $row = mysqli_fetch_assoc($r_reservasi);
            $next_schedule = $row;
            $next_schedule['tanggal'] = $row['tanggal_reservasi'];
            $next_schedule['jam'] = $row['jam_reservasi'];
            $jenis_jadwal = !empty($row['agenda']) ? $row['agenda'] : "Reservasi Dokter"; 
            $id_ref = $row['id_reservasi'];
            $tipe_ref = "reservasi";
        }
    }
}

// 3. LOGIKA KEUANGAN
$total_tagihan = 0;
$total_terbayar = 0;
$sisa_kekurangan = 0;
$cicilan_terakhir = 0;
$id_jadwal_behel_aktif = null; 

// A. Cari Jadwal Aktif
$q_paket = "SELECT id_jadwal_behel, total_biaya_disepakati 
            FROM penjadwalan_behel 
            WHERE id_pasien = '$id_pasien' 
            ORDER BY tanggal_pemasangan DESC LIMIT 1";
$r_paket = mysqli_query($conn, $q_paket);
$data_paket = mysqli_fetch_assoc($r_paket);

if ($data_paket) {
    $total_tagihan = $data_paket['total_biaya_disepakati'];
    $id_jadwal_behel_aktif = $data_paket['id_jadwal_behel'];

    // B. Hitung Total Pembayaran Valid (Join Pembayaran -> Tagihan -> Jadwal)
    $q_bayar = "SELECT SUM(pc.nominal_bayar) as total_bayar, MAX(tb.tenor_ke) as last_cicilan 
                FROM pembayaran_cicilan pc
                JOIN tagihan_behel tb ON pc.id_tagihan = tb.id_tagihan
                WHERE tb.id_jadwal_behel = '$id_jadwal_behel_aktif' AND pc.status_verifikasi = 'Diterima'";
    $r_bayar = mysqli_query($conn, $q_bayar);
    $data_bayar = mysqli_fetch_assoc($r_bayar);

    $total_terbayar = $data_bayar['total_bayar'] ?? 0;
    $cicilan_terakhir = $data_bayar['last_cicilan'] ?? 0;
    
    // Hitung Sisa
    $sisa_kekurangan = $total_tagihan - $total_terbayar;
    if($sisa_kekurangan < 0) $sisa_kekurangan = 0; // Prevent minus
}

/// 4. LOGIKA NOTIFIKASI
$notifications = [];

// ... (Bagian Notifikasi H-1 tetap sama, dipersingkat untuk kerapian) ...

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Dashboard Pasien | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css">
  <link rel="stylesheet" href="../assets/fonts/feather.css">
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css">
  <link rel="stylesheet" href="../assets/fonts/material.css">
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link">
  <link rel="stylesheet" href="../assets/css/style-preset.css">
  
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
      /* --- CARD JADWAL --- */
      .card-calendar-blue {
          background: linear-gradient(135deg, #2196f3 0%, #1e88e5 100%);
          color: white;
          border: none;
          border-radius: 12px;
          position: relative;
          overflow: hidden; 
          min-height: 220px;
          display: flex;
          flex-direction: column;
          justify-content: space-between;
      }
      .card-calendar-blue::before {
          content: ""; position: absolute; top: -30px; right: -30px;
          width: 150px; height: 150px; background: rgba(255,255,255,0.1); border-radius: 50%;
          pointer-events: none;
      }
      .cal-day { font-size: 64px; font-weight: 700; line-height: 1; }
      .cal-month { font-size: 20px; font-weight: 500; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px; }
      .time-badge {
          background: rgba(255,255,255,0.2); backdrop-filter: blur(5px);
          padding: 8px 16px; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px; font-weight: 600;
      }

      /* Style untuk Menu Action di Card */
      .card-action-menu {
          position: absolute;
          top: 15px;
          right: 15px;
          z-index: 10;
      }
      .btn-card-action {
          color: rgba(255,255,255,0.8);
          background: transparent;
          border: none;
          padding: 5px;
          border-radius: 50%;
          transition: 0.2s;
      }
      .btn-card-action:hover, .btn-card-action:focus {
          background: rgba(255,255,255,0.2);
          color: white;
      }
      .dropdown-item-danger { color: #dc3545; }
      .dropdown-item-danger:hover { background-color: #fee2e2; }

      /* --- CARD STATUS KEUANGAN --- */
      .card-status-payment {
          background: #fff;
          border: none;
          border-radius: 12px;
          box-shadow: 0 4px 12px rgba(0,0,0,0.05);
          position: relative;
          overflow: hidden; 
          height: 100%;
          display: flex;
          flex-direction: column;
          justify-content: center;
      }
      .card-status-payment::before {
          content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 6px; 
          background-color: #ffc107; z-index: 1;
      }
      .card-status-payment.lunas::before { background-color: #28a745; } 
      .card-status-payment.empty::before { background-color: #e9ecef; }
      .card-status-content { padding: 25px 25px 25px 35px; position: relative; z-index: 2; }
  </style>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  
<div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>

  <?php include 'sidebar.php'; ?>

  <?php include 'header.php'; ?>

<div class="pc-container">
  <div class="pc-content">
    
    <div class="row mb-4">
        <div class="col-12">
            <h3>Hallo, <?php echo $nama_depan; ?>! 👋</h3>
        </div>
    </div>

    <div class="row mb-5">
      <div class="col-md-6 col-xl-6 mb-3">
        <h5 class="mb-3 text-muted f-14 fw-bold text-uppercase ls-1">Jadwal Selanjutnya</h5>
        <?php if ($next_schedule): 
            $tgl = strtotime($next_schedule['tanggal']);
        ?>
            <div class="card card-calendar-blue p-4">
                
                <div class="dropdown card-action-menu">
                    <button class="btn-card-action" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti ti-dots-vertical f-20"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <a class="dropdown-item" href="reschedule_reservasi.php?action=reschedule&id=<?php echo $id_ref; ?>&tipe=<?php echo $tipe_ref; ?>">
                                <i class="ti ti-calendar-stats me-2"></i> Reschedule
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item dropdown-item-danger" href="API_batalkan_jadwal.php?id=<?php echo $id_ref; ?>&tipe=<?php echo $tipe_ref; ?>" onclick="return confirm('Apakah Anda yakin ingin membatalkan jadwal ini?')">
                                <i class="ti ti-circle-x me-2"></i> Batalkan
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="d-block text-white opacity-75 f-12 mb-1">TANGGAL</span>
                        <div class="cal-day"><?php echo date('d', $tgl); ?></div>
                        <div class="cal-month"><?php echo date('F Y', $tgl); ?></div>
                    </div>
                    <div class="text-end" style="margin-top: 35px;"> <div class="time-badge mb-2">
                            <i class="ti ti-clock"></i> <?php echo substr($next_schedule['jam'], 0, 5); ?>
                        </div>
                        <br>
                        <span class="badge bg-white text-primary rounded-pill px-3 f-12 mt-2">
                            <?php echo htmlspecialchars($jenis_jadwal); ?>
                        </span>
                    </div>
                </div>
                <div class="mt-auto pt-4 border-top border-white border-opacity-25">
                     <span class="text-white f-14"><i class="ti ti-map-pin me-1"></i> Klinik Gigi Sehat</span>
                </div>
            </div>
        <?php else: ?>
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body text-center py-5">
                    <div class="avtar avtar-xl bg-light-primary text-primary rounded-circle mb-3">
                        <i class="ti ti-calendar-off f-30"></i>
                    </div>
                    <h5>Belum ada jadwal</h5>
                    <p class="text-muted mb-4">Anda belum memiliki jadwal kontrol atau reservasi.</p>
                    <a href="reservasi_saya.php" class="btn btn-primary rounded-pill px-4">Buat Reservasi</a>
                </div>
            </div>
        <?php endif; ?>
      </div>

      <div class="col-md-6 col-xl-6 mb-3">
        <h5 class="mb-3 text-muted f-14 fw-bold text-uppercase ls-1">Status Pembayaran</h5>
        <?php if ($sisa_kekurangan > 0): ?>
            <div class="card-status-payment">
                <div class="card-status-content">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h6 class="mb-1 text-uppercase text-muted f-12 fw-bold ls-1">Pembayaran Terakhir</h6>
                            <h5 class="fw-bold text-dark mb-0">
                                <?php if($cicilan_terakhir > 0): ?>
                                    Cicilan Ke-<?php echo $cicilan_terakhir; ?>
                                <?php else: ?>
                                    Belum Ada Pembayaran
                                <?php endif; ?>
                            </h5>
                        </div>
                        <span class="badge bg-light-warning text-warning border border-warning rounded-pill px-3">Belum Lunas</span>
                    </div>
                    <div class="mb-4">
                        <span class="d-block text-muted f-13 mb-1">Sisa Kekurangan Biaya</span>
                        <h2 class="mb-0 text-danger fw-bold">Rp <?php echo number_format($sisa_kekurangan, 0, ',', '.'); ?></h2>
                    </div>

                    <div class="d-grid">
                        <a href="pembayaran_saya.php" class="btn btn-primary rounded-pill">
                            <i class="ti ti-wallet me-2"></i> Bayar Cicilan / Lihat Rincian
                        </a>
                    </div>
                </div>
            </div>
        <?php elseif ($total_terbayar > 0 && $sisa_kekurangan <= 0): ?>
            <div class="card-status-payment lunas">
                <div class="card-status-content text-center py-5">
                    <div class="avtar avtar-xl bg-light-success text-success rounded-circle mb-3 mx-auto">
                        <i class="ti ti-circle-check f-30"></i>
                    </div>
                    <h4 class="text-success fw-bold">Pembayaran Lunas!</h4>
                    <p class="text-muted mb-4">Terima kasih, administrasi Anda sudah selesai.</p>
                    <a href="pembayaran_saya.php" class="btn btn-outline-success rounded-pill px-4">Lihat Riwayat</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card-status-payment empty">
                <div class="card-status-content text-center py-5">
                    <div class="avtar avtar-xl bg-light-secondary text-secondary rounded-circle mb-3 mx-auto">
                        <i class="ti ti-receipt-off f-30"></i>
                    </div>
                    <h5 class="text-secondary">Belum Ada Tagihan</h5>
                    <p class="text-muted mb-0">Anda belum memiliki tagihan aktif saat ini.</p>
                </div>
            </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-0">
                    <div class="p-3 border-bottom">
                        <h6 class="mb-0">Aktivitas Terakhir</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <tbody>
                                <?php 
                                $q_last = "SELECT * FROM jadwal_kontrol_behel WHERE id_pasien = '$id_pasien' AND status_kontrol = 'Selesai' ORDER BY tanggal_kontrol DESC LIMIT 1";
                                $r_last = mysqli_query($conn, $q_last);
                                if(mysqli_num_rows($r_last) > 0) {
                                    $last = mysqli_fetch_assoc($r_last);
                                ?>
                                    <tr>
                                        <td class="ps-4" width="60px">
                                            <div class="avtar avtar-s bg-light-success rounded-circle">
                                                <i class="ti ti-check f-18"></i>
                                            </div>
                                        </td>
                                        <td>
                                            <h6 class="mb-1">Kontrol Rutin Selesai</h6>
                                            <small class="text-muted"><?php echo date('d F Y', strtotime($last['tanggal_kontrol'])); ?></small>
                                        </td>
                                        <td class="text-end pe-4">
                                            <span class="text-success fw-bold f-13">Selesai</span>
                                        </td>
                                    </tr>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted f-13">Belum ada riwayat aktivitas.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/pcoded.js"></script>

<?php if ($missed_schedule): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: 'Jadwal Terlewat',
            text: "Anda melewatkan jadwal pada tanggal <?php echo date('d M Y', strtotime($missed_schedule['tgl'])); ?>. Silakan hubungi admin atau buat jadwal baru.",
            icon: 'warning',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'Jadwalkan Ulang',
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Panggil API Respon Pasien -> Ini akan Redirect ke tambah_jadwal_kontrol.php
                window.location.href = "API_respon_pasien.php?id=<?php echo $missed_schedule['id']; ?>&type=<?php echo $missed_schedule['type']; ?>";
            }
        });
    });
</script>
<?php endif; ?>

<?php if (isset($_SESSION['alert_pembayaran_telat']) && $_SESSION['alert_pembayaran_telat'] == true): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: '⚠️ Pembayaran Terlambat!',
            html: 'Tagihan cicilan Anda telah <b>Jatuh Tempo</b>.<br>Silakan pilih metode penyelesaian:',
            icon: 'warning',
            showCancelButton: true,
            showDenyButton: true, // Tombol Tambahan
            
            confirmButtonColor: '#3085d6', // Biru
            denyButtonColor: '#28a745',    // Hijau
            cancelButtonColor: '#d33',     // Merah
            
            confirmButtonText: 'Transfer',
            denyButtonText: 'Bayar Tunai di Klinik',
            cancelButtonText: 'Tutup',
            
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Opsi 1: Bayar Online -> Ke halaman pembayaran
                window.location.href = 'pembayaran_saya.php';
            } else if (result.isDenied) {
                // Opsi 2: Bayar Tunai -> Panggil API untuk konfirmasi
                window.location.href = 'API_konfirmasi_tunai.php';
            }
        });
    });
</script>
<?php 
    // Hapus sesi agar alert tidak muncul terus menerus jika di-refresh
    unset($_SESSION['alert_pembayaran_telat']); 
endif; 
?>

<?php if (isset($_SESSION['alert_sukses_tunai']) && $_SESSION['alert_sukses_tunai'] == true): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: 'Konfirmasi Diterima',
            text: 'Baik, silakan lakukan pembayaran Tunai di Kasir saat jadwal kontrol Anda berikutnya.',
            icon: 'success',
            confirmButtonText: 'Siap, Terima Kasih'
        });
    });
</script>
<?php 
    unset($_SESSION['alert_sukses_tunai']); 
endif; 
?>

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
    });
</script>
</body>
</html>