<?php
// (BAGIAN PHP 1: Cek Session & Koneksi)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = isset($_SESSION['role_user']) ? $_SESSION['role_user'] : 'Admin'; 
require '../koneksi.php';

// --- 0. LOGIKA SEARCH ---
$search = "";
$sql_search = ""; // String tambahan untuk query

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    // Filter berdasarkan Nama Pasien ATAU No RM
    $sql_search = " AND (p.nama_lengkap LIKE '%$search%' OR p.no_rm LIKE '%$search%') ";
}

// --- LOGIC VALIDASI (TERIMA ONLINE / TOLAK / TERIMA TUNAI) ---
if (isset($_POST['aksi_validasi'])) {
    $aksi = $_POST['aksi_validasi']; 

    // [CASE 1] TERIMA PEMBAYARAN TUNAI
    if ($aksi == 'TerimaTunai') {
        $id_tagihan_tunai = $_POST['id_tagihan_tunai'];
        $denda_tunai = isset($_POST['denda_tunai']) ? $_POST['denda_tunai'] : 0;
        
        // 1. Update Tagihan
        $sql_lunas = "UPDATE tagihan_behel SET status_tagihan = 'Lunas', janji_bayar_tunai = 0 WHERE id_tagihan = '$id_tagihan_tunai'";
        
        if (mysqli_query($conn, $sql_lunas)) {
            // 2. Insert History
            $q_get_tagihan = mysqli_query($conn, "SELECT nominal_tagihan FROM tagihan_behel WHERE id_tagihan='$id_tagihan_tunai'");
            $d_tagihan = mysqli_fetch_assoc($q_get_tagihan);
            $nominal_pokok = $d_tagihan['nominal_tagihan'];
            
            $sql_hist = "INSERT INTO pembayaran_cicilan (id_tagihan, tanggal_bayar, nominal_bayar, denda, metode_pembayaran, status_verifikasi) 
                         VALUES ('$id_tagihan_tunai', CURDATE(), '$nominal_pokok', '$denda_tunai', 'Tunai / Cash', 'Diterima')";
            
            if (mysqli_query($conn, $sql_hist)) {
                echo "<script>alert('Pembayaran Tunai Diterima!'); window.location='pembayaran_dan_cicilan.php';</script>";
            }
        }
    }

    // [CASE 2] VALIDASI TRANSFER ONLINE
    elseif ($aksi == 'Diterima' || $aksi == 'Ditolak') {
        $id_bayar = $_POST['id_pembayaran'];
        
        $q_cek = "SELECT pc.id_tagihan, pc.nominal_bayar, tb.nominal_tagihan, tb.id_jadwal_behel 
                  FROM pembayaran_cicilan pc 
                  JOIN tagihan_behel tb ON pc.id_tagihan = tb.id_tagihan 
                  WHERE pc.id_pembayaran = '$id_bayar'";
        $d_cek = mysqli_fetch_assoc(mysqli_query($conn, $q_cek));
        $id_tagihan_terkait = $d_cek['id_tagihan'];

        if ($aksi == 'Diterima') {
            $sql_upd = "UPDATE pembayaran_cicilan SET status_verifikasi = 'Diterima' WHERE id_pembayaran = '$id_bayar'";
            mysqli_query($conn, $sql_upd);

            $q_sum = "SELECT SUM(nominal_bayar) as total_masuk FROM pembayaran_cicilan 
                      WHERE id_tagihan = '$id_tagihan_terkait' AND status_verifikasi = 'Diterima'";
            $d_sum = mysqli_fetch_assoc(mysqli_query($conn, $q_sum));
            $total_masuk = $d_sum['total_masuk'];

            if ($total_masuk >= $d_cek['nominal_tagihan']) {
                mysqli_query($conn, "UPDATE tagihan_behel SET status_tagihan = 'Lunas', janji_bayar_tunai = 0 WHERE id_tagihan = '$id_tagihan_terkait'");
                echo "<script>alert('Pembayaran Valid! Tagihan LUNAS.'); window.location='pembayaran_dan_cicilan.php';</script>";
            } else {
                $kurang = number_format($d_cek['nominal_tagihan'] - $total_masuk, 0, ',', '.');
                echo "<script>alert('Pembayaran Valid! Masih kurang Rp $kurang.'); window.location='pembayaran_dan_cicilan.php';</script>";
            }

        } elseif ($aksi == 'Ditolak') {
            $alasan = $_POST['alasan_tolak'];
            $sql_upd = "UPDATE pembayaran_cicilan SET status_verifikasi = 'Ditolak', keterangan = '$alasan' WHERE id_pembayaran = '$id_bayar'";
            if(mysqli_query($conn, $sql_upd)){
                echo "<script>alert('Pembayaran Ditolak.'); window.location='pembayaran_dan_cicilan.php';</script>";
            }
        }
    }
}

// (BAGIAN PHP 2: QUERY DATABASE DENGAN FILTER SEARCH)

// 1. Cek Notifikasi Pending (Transfer Online)
$sql_pending = "SELECT pc.*, p.nama_lengkap, p.no_rm, k.nama_paket, tb.tenor_ke 
                FROM pembayaran_cicilan pc
                JOIN tagihan_behel tb ON pc.id_tagihan = tb.id_tagihan
                JOIN penjadwalan_behel pb ON tb.id_jadwal_behel = pb.id_jadwal_behel
                JOIN master_pasien p ON pb.id_pasien = p.id_pasien
                JOIN master_paket k ON pb.id_paket = k.id_paket
                WHERE pc.status_verifikasi = 'Pending'
                $sql_search  
                ORDER BY pc.tanggal_bayar DESC";
$res_pending = mysqli_query($conn, $sql_pending);
$jum_pending = mysqli_num_rows($res_pending);

// 2. Cek Pasien Janji Bayar Tunai
$sql_janji_tunai = "SELECT tb.*, p.nama_lengkap, p.no_rm, k.nama_paket 
                    FROM tagihan_behel tb
                    JOIN penjadwalan_behel pb ON tb.id_jadwal_behel = pb.id_jadwal_behel
                    JOIN master_pasien p ON pb.id_pasien = p.id_pasien
                    JOIN master_paket k ON pb.id_paket = k.id_paket
                    WHERE tb.janji_bayar_tunai = 1 AND tb.status_tagihan = 'Belum Lunas'
                    $sql_search
                    ";
$res_janji = mysqli_query($conn, $sql_janji_tunai);
$jum_janji = mysqli_num_rows($res_janji);

// 3. Statistik Ringkas
$sql_stats = "SELECT COUNT(DISTINCT id_jadwal_behel) as total_pasien_cicil, SUM(nominal_tagihan) as total_piutang
              FROM tagihan_behel WHERE status_tagihan = 'Belum Lunas'";
$res_stats = mysqli_query($conn, $sql_stats);
$stats = mysqli_fetch_assoc($res_stats);

// 4. Ambil Data Cicilan Aktif
$sql_cicilan = "SELECT pb.id_jadwal_behel, pb.tanggal_pemasangan, pb.total_biaya_disepakati, pb.termin_cicilan,
                       p.nama_lengkap AS nama_pasien, p.no_rm, d.nama_lengkap AS nama_dokter, pk.nama_paket,
                       (SELECT MIN(tgl_jatuh_tempo) FROM tagihan_behel WHERE id_jadwal_behel = pb.id_jadwal_behel AND status_tagihan = 'Belum Lunas') as next_due_date,
                       (SELECT COUNT(*) FROM tagihan_behel WHERE id_jadwal_behel = pb.id_jadwal_behel AND status_tagihan = 'Belum Lunas') as sisa_termin
                FROM penjadwalan_behel pb
                JOIN master_pasien p ON pb.id_pasien = p.id_pasien
                JOIN master_dokter d ON pb.id_dokter = d.id_dokter
                JOIN master_paket pk ON pb.id_paket = pk.id_paket
                WHERE EXISTS (SELECT 1 FROM tagihan_behel tb WHERE tb.id_jadwal_behel = pb.id_jadwal_behel AND tb.status_tagihan = 'Belum Lunas')
                $sql_search
                ORDER BY next_due_date ASC";
$res_cicilan = mysqli_query($conn, $sql_cicilan);

// 5. Ambil Data Riwayat Lunas
$sql_lunas = "SELECT pb.*, p.nama_lengkap AS nama_pasien, p.no_rm, pk.nama_paket
              FROM penjadwalan_behel pb
              JOIN master_pasien p ON pb.id_pasien = p.id_pasien
              JOIN master_paket pk ON pb.id_paket = pk.id_paket
              WHERE NOT EXISTS (SELECT 1 FROM tagihan_behel tb WHERE tb.id_jadwal_behel = pb.id_jadwal_behel AND tb.status_tagihan = 'Belum Lunas')
              $sql_search
              ORDER BY pb.tanggal_pemasangan DESC";
$res_lunas = mysqli_query($conn, $sql_lunas);

function cekStatusTempo($tgl_jatuh_tempo) {
    if (!$tgl_jatuh_tempo) return 'Aman';
    $today = date('Y-m-d');
    return ($today > $tgl_jatuh_tempo) ? 'Telat' : 'Aman';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Pembayaran & Cicilan | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  <style>
      .card-info-blue {
          background: linear-gradient(135deg, #0d6efd 0%, #0043a8 100%);
          color: white; border-radius: 12px; border: none; margin-bottom: 25px;
      }
      .text-white-50 { color: rgba(255, 255, 255, 0.7) !important; }
      .badge-soft-warning { background-color: #fff8dd; color: #f5be0b; }
      .badge-soft-success { background-color: #d1f7c4; color: #28a745; }
      .badge-soft-danger { background-color: #fce8e6; color: #dc3545; }
      .badge-soft-info { background-color: #e3f2fd; color: #1890ff; }
      .nav-tabs .nav-link { font-weight: 500; color: #5b6b79; }
      .nav-tabs .nav-link.active { color: #4680ff; border-bottom: 2px solid #4680ff; }
      .btn-soft-success-icon {
        background-color: #e6f8e8; color: #28a745; border: none;
        border-radius: 10px; padding: 8px; font-size: 1.2rem;
        display: inline-flex; align-items: center; justify-content: center;
        transition: all 0.2s; text-decoration: none;
      }
      .btn-soft-success-icon:hover { background-color: #d4edda; transform: translateY(-1px); }
      #imgBukti { max-width: 100%; max-height: 80vh; object-fit: contain; border-radius: 8px; border: 1px solid #dee2e6; }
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
              <div class="page-header-title"><h5 class="m-b-10">Data Pembayaran & Cicilan</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Pembayaran</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        
        <div class="col-12">
            <div class="card card-info-blue shadow-lg">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <div class="d-flex align-items-center">
                                <div class="avtar avtar-l bg-white text-primary rounded-circle me-3">
                                    <i class="ti ti-wallet fs-3"></i>
                                </div>
                                <div>
                                    <h5 class="text-white mb-0">Overview Cicilan</h5>
                                    <span class="text-white-50">Bulan <?php echo date('F Y'); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3 mb-md-0 border-end border-light border-opacity-25">
                            <label class="text-white-50 d-block mb-1">Pasien Aktif Cicilan</label>
                            <h2 class="text-white fw-bold mb-0"><?php echo $stats['total_pasien_cicil'] ?? 0; ?> Orang</h2>
                        </div>
                        <div class="col-md-4">
                            <label class="text-white-50 d-block mb-1">Total Estimasi Piutang</label>
                            <h3 class="text-white fw-bold mb-0">Rp <?php echo number_format($stats['total_piutang'] ?? 0, 0, ',', '.'); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
          <div class="card">
            <div class="card-body">
              
              <div class="row mb-4 align-items-center">
                  <div class="col-md-6">
                      </div>
                  <div class="col-md-6">
                      <form action="" method="GET">
                          <div class="input-group">
                              <input type="text" name="search" class="form-control" placeholder="Cari Nama Pasien / No. RM..." value="<?php echo htmlspecialchars($search); ?>">
                              <button class="btn btn-primary" type="submit"><i class="ti ti-search me-1"></i> Cari</button>
                              <?php if(!empty($search)): ?>
                                  <a href="pembayaran_dan_cicilan.php" class="btn btn-light-secondary border" title="Reset"><i class="ti ti-refresh"></i></a>
                              <?php endif; ?>
                          </div>
                      </form>
                  </div>
              </div>

              <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="validasi-tab" data-bs-toggle="tab" data-bs-target="#validasi" type="button" role="tab">
                    <i class="ti ti-bell-ringing me-2"></i>Validasi Pembayaran
                    
                    <?php 
                        // Hitung total notifikasi gabungan
                        $total_notif = $jum_pending + $jum_janji;
                    ?>

                    <?php if($total_notif > 0): ?>
                        <span class="badge bg-danger ms-1 rounded-pill"><?php echo $total_notif; ?></span>
                    <?php endif; ?>
                    
                  </button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="cicilan-tab" data-bs-toggle="tab" data-bs-target="#cicilan" type="button" role="tab">
                    <i class="ti ti-clock me-2"></i>Dalam Cicilan
                  </button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="lunas-tab" data-bs-toggle="tab" data-bs-target="#lunas" type="button" role="tab">
                    <i class="ti ti-check-double me-2"></i>Riwayat Lunas
                  </button>
                </li>
              </ul>

              <div class="tab-content" id="myTabContent">
                
                <div class="tab-pane fade show active" id="validasi" role="tabpanel">
                    
                    <?php if($jum_janji > 0): ?>
                        <div class="card bg-light-warning border border-warning mb-4">
                            <div class="card-header bg-warning text-dark d-flex align-items-center">
                                <i class="ti ti-cash fs-4 me-2"></i> 
                                <h6 class="mb-0 text-dark">Pasien Akan Bayar Tunai (<?php echo $jum_janji; ?> Orang)</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Jatuh Tempo</th>
                                                <th>Pasien</th>
                                                <th>Keterangan</th>
                                                <th>Rincian Tagihan</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($row_janji = mysqli_fetch_assoc($res_janji)): ?>
                                                <?php
                                                    $today_date = date('Y-m-d');
                                                    $due_date = $row_janji['tgl_jatuh_tempo'];
                                                    $nominal_pokok = $row_janji['nominal_tagihan'];
                                                    $denda = ($today_date > $due_date) ? 50000 : 0;
                                                    $total_harus_bayar = $nominal_pokok + $denda;
                                                ?>
                                            <tr>
                                                <td class="text-danger fw-bold"><?php echo date('d M Y', strtotime($row_janji['tgl_jatuh_tempo'])); ?></td>
                                                <td>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($row_janji['nama_lengkap']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($row_janji['no_rm']); ?></small>
                                                </td>
                                                <td>
                                                    Cicilan Tenor ke-<?php echo $row_janji['tenor_ke']; ?>
                                                    <span class="badge bg-white border border-warning text-warning ms-1">Janji Tunai</span>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column">
                                                        <span>Pokok: Rp <?php echo number_format($nominal_pokok, 0, ',', '.'); ?></span>
                                                        <?php if($denda > 0): ?>
                                                            <span class="text-danger small">+ Denda: Rp 50.000</span>
                                                            <strong class="text-dark mt-1 border-top pt-1">Total: Rp <?php echo number_format($total_harus_bayar, 0, ',', '.'); ?></strong>
                                                        <?php else: ?>
                                                            <span class="text-success small">Tidak Ada Denda</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <form method="POST" onsubmit="return confirm('Konfirmasi terima pembayaran tunai sebesar Rp <?php echo number_format($total_harus_bayar, 0, ',', '.'); ?>?');">
                                                        <input type="hidden" name="id_tagihan_tunai" value="<?php echo $row_janji['id_tagihan']; ?>">
                                                        <input type="hidden" name="denda_tunai" value="<?php echo $denda; ?>">
                                                        <button type="submit" name="aksi_validasi" value="TerimaTunai" class="btn btn-warning btn-sm text-dark">
                                                            <i class="ti ti-hand-stop me-1"></i> Terima Tunai
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if($jum_pending > 0): ?>
                        <div class="alert alert-info d-flex align-items-center mb-3">
                            <i class="ti ti-info-circle fs-3 me-2"></i>
                            <div>Ada <strong><?php echo $jum_pending; ?> bukti transfer</strong> baru yang menunggu verifikasi.</div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tanggal Bayar</th>
                                        <th>Pasien</th>
                                        <th>Untuk Tagihan</th>
                                        <th>Bukti</th>
                                        <th>Nominal Masuk</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($row = mysqli_fetch_assoc($res_pending)): ?>
                                    <tr>
                                        <td><?php echo date('d M Y', strtotime($row['tanggal_bayar'])); ?></td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($row['no_rm']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-info text-info">Tenor ke-<?php echo $row['tenor_ke']; ?></span>
                                            <div class="small text-muted mt-1"><?php echo $row['metode_pembayaran']; ?></div>
                                        </td>
                                        <td>
                                            <?php if($row['bukti_pembayaran']): ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                        onclick="showBukti('../uploads/bukti_pembayaran/<?php echo $row['bukti_pembayaran']; ?>', '<?php echo htmlspecialchars($row['nama_lengkap']); ?>')">
                                                    <i class="ti ti-photo me-1"></i> Cek Foto
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold text-dark">
                                            <?php 
                                                $total_masuk_display = $row['nominal_bayar'] + $row['denda'];
                                                echo 'Rp ' . number_format($total_masuk_display, 0, ',', '.'); 
                                            ?>
                                            <?php if($row['denda'] > 0): ?>
                                                <div class="small text-danger">(Termasuk Denda: Rp <?php echo number_format($row['denda'], 0, ',', '.'); ?>)</div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex">
                                                <form method="POST" onsubmit="return confirm('Yakin terima pembayaran ini?');">
                                                    <input type="hidden" name="id_pembayaran" value="<?php echo $row['id_pembayaran']; ?>">
                                                    <button type="submit" name="aksi_validasi" value="Diterima" class="btn btn-success btn-sm me-1">
                                                        <i class="ti ti-check"></i> Valid
                                                    </button>
                                                </form>

                                                <button type="button" class="btn btn-danger btn-sm" 
                                                        onclick="openRejectModal('<?php echo $row['id_pembayaran']; ?>', '<?php echo htmlspecialchars($row['nama_lengkap']); ?>')">
                                                    <i class="ti ti-x"></i> Tolak
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif($jum_pending == 0 && $jum_janji == 0): ?>
                        <div class="text-center py-5 text-muted">
                            <?php if(!empty($search)): ?>
                                <i class="ti ti-search fs-1 text-secondary mb-3 opacity-50"></i>
                                <p>Tidak ditemukan data validasi untuk pencarian "<strong><?php echo htmlspecialchars($search); ?></strong>".</p>
                            <?php else: ?>
                                <i class="ti ti-circle-check fs-1 text-success mb-3 opacity-50"></i>
                                <p>Semua beres! Tidak ada pembayaran yang perlu divalidasi.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane fade" id="cicilan" role="tabpanel">
                   <div class="alert alert-light-primary d-flex align-items-center mb-4">
                        <i class="ti ti-info-circle me-2 fs-4"></i> 
                        <div>Data di bawah ini adalah pasien yang masih memiliki tagihan <strong>Status: Belum Lunas</strong>.</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No. RM</th>
                                    <th>Pasien</th>
                                    <th>Jenis Paket</th>
                                    <th>Total Kontrak</th>
                                    <th>Sisa Tenor</th>
                                    <th>Jatuh Tempo Terdekat</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($res_cicilan) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($res_cicilan)): ?>
                                        <?php 
                                            $status_tempo = cekStatusTempo($row['next_due_date']);
                                            $tgl_tempo_show = $row['next_due_date'] ? date('d M Y', strtotime($row['next_due_date'])) : '-';
                                        ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['no_rm']); ?></span></td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($row['nama_pasien']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($row['nama_dokter']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['nama_paket']); ?></td>
                                        <td class="fw-bold text-primary">Rp <?php echo number_format($row['total_biaya_disepakati'], 0, ',', '.'); ?></td>
                                        <td><span class="badge bg-light-secondary text-dark"><?php echo $row['sisa_termin']; ?>x lagi</span></td>
                                        <td>
                                            <?php if ($status_tempo == 'Telat'): ?>
                                                <span class="text-danger fw-bold"><i class="ti ti-alert-circle"></i> <?php echo $tgl_tempo_show; ?></span>
                                            <?php else: ?>
                                                <span class="text-success"><?php echo $tgl_tempo_show; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="rincian_pembayaran_pasien.php?id=<?php echo $row['id_jadwal_behel']; ?>" class="btn btn-primary btn-sm">
                                                <i class="ti ti-wallet"></i> Rincian & Bayar
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <?php echo !empty($search) ? 'Data tidak ditemukan.' : 'Tidak ada data cicilan aktif.'; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="lunas" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No. RM</th>
                                    <th>Pasien</th>
                                    <th>Tgl Pasang</th>
                                    <th>Jenis Paket</th>
                                    <th>Total Biaya</th>
                                    <th>Status</th>
                                    <th class="text-center">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($res_lunas) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($res_lunas)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['no_rm']); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_pasien']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($row['tanggal_pemasangan'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_paket']); ?></td>
                                        <td>Rp <?php echo number_format($row['total_biaya_disepakati'], 0, ',', '.'); ?></td>
                                        <td><span class="badge badge-soft-success">Lunas Selesai</span></td>
                                        <td class="text-center">
                                            <a href="rincian_pembayaran_pasien.php?id=<?php echo $row['id_jadwal_behel']; ?>" class="btn-soft-success-icon"><i class="ti ti-eye"></i></a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <?php echo !empty($search) ? 'Data tidak ditemukan.' : 'Belum ada data pelunasan.'; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div> 
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalBukti" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Bukti Pembayaran: <span id="modalPasienName" class="fw-bold"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body text-center bg-light p-4">
          <img id="imgBukti" src="" class="img-fluid rounded shadow-sm" alt="Bukti Transfer">
          <div id="imgError" class="mt-3 text-danger d-none">
              <i class="ti ti-alert-circle"></i> File gambar tidak ditemukan.
          </div>
        </div>
      </div>
    </div>
</div>

<div class="modal fade" id="modalTolak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title text-white"><i class="ti ti-alert-circle me-2"></i>Tolak Pembayaran</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <p>Anda akan menolak pembayaran dari: <strong id="tolakPasienName"></strong></p>
                <input type="hidden" name="id_pembayaran" id="tolakIdPembayaran">
                
                <div class="mb-3">
                    <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea name="alasan_tolak" class="form-control" rows="3" required placeholder="Contoh: Bukti transfer buram, Nominal tidak sesuai, dll..."></textarea>
                    <small class="text-muted">Alasan ini akan muncul di halaman pasien.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="aksi_validasi" value="Ditolak" class="btn btn-danger">Tolak Pembayaran</button>
            </div>
        </form>
      </div>
    </div>
</div>

<script src="../assets/js/plugins/popper.min.js"></script>
<script src="../assets/js/plugins/bootstrap.min.js"></script>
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
              if (window.innerWidth >= 1025) {
                  sidebar.classList.toggle('pc-sidebar-hide');
              } else {
                  sidebar.classList.toggle('mob-sidebar-active');
              }
          });
      }
      document.addEventListener('click', function(event) {
          if (window.innerWidth < 1025) {
              if (!sidebar.contains(event.target) && !sidebarHideBtn.contains(event.target) && sidebar.classList.contains('mob-sidebar-active')) {
                  sidebar.classList.remove('mob-sidebar-active');
              }
          }
      });
    });

    function showBukti(url, nama) {
        var modalImg = document.getElementById('imgBukti');
        var modalError = document.getElementById('imgError');
        
        modalImg.style.display = 'block';
        modalError.classList.add('d-none');
        document.getElementById('modalPasienName').innerText = nama;
        
        modalImg.src = url;
        modalImg.onerror = function() {
            modalImg.style.display = 'none';
            modalError.classList.remove('d-none');
        };
        
        var myModal = new bootstrap.Modal(document.getElementById('modalBukti'));
        myModal.show();
    }

    function openRejectModal(id, nama) {
        document.getElementById('tolakIdPembayaran').value = id;
        document.getElementById('tolakPasienName').innerText = nama;
        
        var rejectModal = new bootstrap.Modal(document.getElementById('modalTolak'));
        rejectModal.show();
    }
  </script>
</body>
</html>