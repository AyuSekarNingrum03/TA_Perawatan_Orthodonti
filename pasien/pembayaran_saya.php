<?php
// (BAGIAN PHP 1: Cek Session & Koneksi & TIMEZONE)
session_start();

// Set Timezone
date_default_timezone_set('Asia/Jakarta'); 

if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

require '../koneksi.php';

$id_pasien = $_SESSION['id_pasien'];

// (BAGIAN PHP 2: DATA USER)
$query_user = mysqli_query($conn, "SELECT nama_lengkap FROM master_pasien WHERE id_pasien = '$id_pasien'");
$data_user  = mysqli_fetch_assoc($query_user);

$nama_pasien = $data_user['nama_lengkap'];
$nama_depan = explode(' ', $nama_pasien)[0]; 
$foto_profil = "../assets/images/user/avatar-1.jpg"; 

// (BAGIAN PHP 3: QUERY MENCARI JADWAL TERBARU)
$sql_jadwal = "SELECT pb.*, p.nama_paket 
               FROM penjadwalan_behel pb
               JOIN master_paket p ON pb.id_paket = p.id_paket
               WHERE pb.id_pasien = '$id_pasien' 
               ORDER BY pb.tanggal_pemasangan DESC, pb.id_jadwal_behel DESC
               LIMIT 1";

$res_jadwal   = mysqli_query($conn, $sql_jadwal);
$data_jadwal  = mysqli_fetch_assoc($res_jadwal);
$ada_jadwal   = mysqli_num_rows($res_jadwal) > 0;

// Variabel Default
$next_bill = null;
$sisa_tagihan_global = 0;
$total_terbayar_global = 0;
$persen_bayar = 0;
$denda_display = 0;
$total_biaya_global = 0;
$is_fully_paid = false; 
$tagihan_item = 0; 
$total_harus_bayar_saat_ini = 0; // Pokok + Denda

if ($ada_jadwal) {
    $id_jadwal_aktif = $data_jadwal['id_jadwal_behel'];
    $total_biaya_global = $data_jadwal['total_biaya_disepakati'];

    // 1. Cari Tagihan Berikutnya
    $sql_next = "SELECT * FROM tagihan_behel 
                 WHERE id_jadwal_behel = '$id_jadwal_aktif' AND status_tagihan = 'Belum Lunas' 
                 ORDER BY tenor_ke ASC LIMIT 1";
    $res_next = mysqli_query($conn, $sql_next);
    $next_bill = mysqli_fetch_assoc($res_next);

    // 2. Hitung Total Global
    $sql_paid = "SELECT SUM(pc.nominal_bayar) as total 
                 FROM pembayaran_cicilan pc
                 JOIN tagihan_behel tb ON pc.id_tagihan = tb.id_tagihan
                 WHERE tb.id_jadwal_behel = '$id_jadwal_aktif' AND pc.status_verifikasi = 'Diterima'";
    $data_paid = mysqli_fetch_assoc(mysqli_query($conn, $sql_paid));
    $total_terbayar_global = $data_paid['total'] ?? 0;

    $sisa_tagihan_global = $total_biaya_global - $total_terbayar_global;
    if ($sisa_tagihan_global < 0) $sisa_tagihan_global = 0; 

    // Hitung Persentase
    if ($total_biaya_global > 0) {
        $persen_bayar = round(($total_terbayar_global / $total_biaya_global) * 100);
    }

    // 3. Status Lunas
    if (!$next_bill && $total_terbayar_global >= ($total_biaya_global - 1000)) { 
        $is_fully_paid = true;
    }

    // 4. Data untuk Form Pembayaran
    if ($next_bill) {
        $tgl_jatuh_tempo = $next_bill['tgl_jatuh_tempo'];
        $today = date('Y-m-d');
        
        // Cek Telat
        if ($today > $tgl_jatuh_tempo) {
            $denda_display = 50000;
        }

        // Hitung kekurangan bayar untuk item ini
        $q_partial = mysqli_query($conn, "SELECT SUM(nominal_bayar) as sdh FROM pembayaran_cicilan WHERE id_tagihan = '{$next_bill['id_tagihan']}' AND status_verifikasi = 'Diterima'");
        $d_partial = mysqli_fetch_assoc($q_partial);
        $sudah_bayar_item = $d_partial['sdh'] ?? 0;
        
        $tagihan_item = $next_bill['nominal_tagihan'] - $sudah_bayar_item;
        
        // Total yang harus dibayar sekarang = Pokok Sisa Item + Denda
        $total_harus_bayar_saat_ini = $tagihan_item + $denda_display;
    }
}

// --- LOGIC PROSES FORM (POST) ---
$transaksi_berhasil = false; 
$pesan_error = "";

if (isset($_POST['kirim_pembayaran'])) {
    $id_tagihan_post = $_POST['id_tagihan']; 
    
    $nominal_input = str_replace('.', '', $_POST['nominal_bayar']);
    $metode        = $_POST['metode_pembayaran'];
    $tgl_bayar     = date('Y-m-d'); 
    
    // Hitung denda server-side (Validasi ulang biar aman)
    $denda_fix = 0;
    $cek_bill = mysqli_fetch_assoc(mysqli_query($conn, "SELECT tgl_jatuh_tempo FROM tagihan_behel WHERE id_tagihan = '$id_tagihan_post'"));
    if ($cek_bill && date('Y-m-d') > $cek_bill['tgl_jatuh_tempo']) {
        $denda_fix = 50000;
    }

    // Nominal Pokok = Input User - Denda
    $nominal_pokok = $nominal_input - $denda_fix;
    if ($nominal_pokok < 0) { $nominal_pokok = 0; }

    $nama_baru = "";
    $status_verifikasi = "Pending";

    if ($metode == 'Tunai di Klinik') {
        $nama_baru = null; 
        
        // Update Janji Bayar Tunai
        mysqli_query($conn, "UPDATE tagihan_behel SET janji_bayar_tunai = 1 WHERE id_tagihan = '$id_tagihan_post'");
        $transaksi_berhasil = true; // Langsung anggap berhasil request janji

    } else {
        if (!empty($_FILES['bukti_foto']['name'])) {
            $nama_file   = $_FILES['bukti_foto']['name'];
            $tmp_file    = $_FILES['bukti_foto']['tmp_name'];
            $ext         = pathinfo($nama_file, PATHINFO_EXTENSION);
            $nama_baru   = "bukti_" . time() . "_" . uniqid() . "." . $ext;
            
            $folder_upload = "../uploads/bukti_pembayaran/";
            if (!file_exists($folder_upload)) { mkdir($folder_upload, 0777, true); }
            
            if (!move_uploaded_file($tmp_file, $folder_upload . $nama_baru)) {
                $pesan_error = "Gagal mengupload gambar.";
            }
        } else {
            $pesan_error = "Harap upload bukti pembayaran!";
        }

        if (empty($pesan_error)) {
            $sql_simpan = "INSERT INTO pembayaran_cicilan 
                            (id_tagihan, tanggal_bayar, nominal_bayar, denda, metode_pembayaran, bukti_pembayaran, status_verifikasi, tgl_input)
                            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = mysqli_prepare($conn, $sql_simpan);
            mysqli_stmt_bind_param($stmt, "isdisss", 
                $id_tagihan_post, $tgl_bayar, $nominal_pokok, $denda_fix, $metode, $nama_baru, $status_verifikasi
            );
            
            if (mysqli_stmt_execute($stmt)) {
                $transaksi_berhasil = true;
            } else {
                $pesan_error = "Gagal menyimpan data: " . mysqli_error($conn);
            }
        }
    }
}

// Ambil Riwayat
$sql_riwayat = "SELECT pc.*, tb.tenor_ke 
                FROM pembayaran_cicilan pc
                JOIN tagihan_behel tb ON pc.id_tagihan = tb.id_tagihan
                JOIN penjadwalan_behel pb ON tb.id_jadwal_behel = pb.id_jadwal_behel
                WHERE pb.id_pasien = '$id_pasien' 
                ORDER BY pc.tanggal_bayar DESC, pc.id_pembayaran DESC";
$res_riwayat = mysqli_query($conn, $sql_riwayat);

function getStatusBadge($status) {
    if ($status == 'Diterima') return '<span class="badge bg-success rounded-pill">Diterima</span>';
    if ($status == 'Ditolak') return '<span class="badge bg-danger rounded-pill">Ditolak</span>';
    return '<span class="badge bg-warning text-dark rounded-pill">Menunggu Verifikasi</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <title>Pembayaran Saya | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
      .card-info-blue { background: linear-gradient(135deg, #0d6efd 0%, #0043a8 100%); color: white; border-radius: 12px; border: none; }
      .text-white-50 { color: rgba(255, 255, 255, 0.7) !important; }
      
      .upload-area { 
          border: 2px dashed #dbe0e5; 
          border-radius: 10px; 
          padding: 20px; 
          text-align: center; 
          background: #f8f9fa; 
          cursor: pointer; 
          transition: 0.3s;
          position: relative;
          min-height: 160px;
          display: flex;
          align-items: center;
          justify-content: center;
          overflow: hidden;
      }
      .upload-area:hover { border-color: #0d6efd; background: #f1f5f9; }
      
      .upload-placeholder { width: 100%; }

      .payment-option-card {
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 10px 15px;
        cursor: pointer;
        transition: all 0.2s;
        margin-bottom: 10px;
      }
      .payment-option-card.active {
        border-color: #0d6efd;
        background-color: #f0f7ff;
      }
      .form-check-input { cursor: pointer; }
  </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>
  
  <?php include 'sidebar.php'; ?>
  <?php include 'header.php'; ?>

  <div class="pc-container">
    <div class="pc-content">
      
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Pembayaran & Cicilan</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_pasien.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Pembayaran Saya</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row mb-5">
        
        <div class="col-12 mb-4">
            <div class="card card-info-blue shadow-lg">
                <div class="card-body p-4">
                    <?php if ($ada_jadwal): ?>
                    <div class="row align-items-center">
                        <div class="col-md-5 mb-3 mb-md-0">
                            <div class="d-flex align-items-center">
                                <div class="avtar avtar-l bg-white text-primary rounded-circle me-3">
                                    <i class="ti ti-chart-pie fs-3"></i>
                                </div>
                                <div>
                                    <?php if ($is_fully_paid): ?>
                                        <h5 class="text-white mb-0">Status: LUNAS</h5>
                                        <span class="text-white-50">Terima kasih atas kepercayaannya.</span>
                                    <?php elseif ($next_bill): ?>
                                        <h5 class="text-white mb-0">Tagihan Aktif: Cicilan Ke-<?php echo $next_bill['tenor_ke']; ?></h5>
                                        <span class="text-white-50"><?php echo htmlspecialchars($data_jadwal['nama_paket']); ?></span>
                                    <?php else: ?>
                                        <h5 class="text-white mb-0">Tidak ada tagihan aktif</h5>
                                        <span class="text-white-50">Silakan cek status pembayaran.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between text-white-50 mb-1">
                                    <small>Progress Pelunasan</small>
                                    <small><?php echo $persen_bayar; ?>%</small>
                                </div>
                                <div class="progress" style="height: 6px; background-color: rgba(255,255,255,0.3);">
                                    <div class="progress-bar bg-white" role="progressbar" style="width: <?php echo $persen_bayar; ?>%;"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 border-end border-light border-opacity-25">
                            <label class="text-white-50 d-block mb-1">Total Kontrak</label>
                            <h3 class="text-white fw-bold mb-0">Rp <?php echo number_format($total_biaya_global, 0, ',', '.'); ?></h3>
                        </div>
                        <div class="col-md-4 ps-md-4">
                            <label class="text-white-50 d-block mb-1">Sisa Tagihan Anda</label>
                            <h2 class="text-white fw-bold mb-0">Rp <?php echo number_format($sisa_tagihan_global, 0, ',', '.'); ?></h2>
                            <?php if(!$is_fully_paid && $denda_display > 0 && $next_bill): ?>
                                <small class="text-danger fw-bold bg-white px-2 py-1 rounded">
                                    <i class="ti ti-alert-triangle"></i> Telat! (Jatuh Tempo: <?php echo date('d M Y', strtotime($next_bill['tgl_jatuh_tempo'])); ?>)
                                </small>
                            <?php elseif(!$is_fully_paid && $next_bill): ?>
                                <small class="text-warning"><i class="ti ti-alert-circle"></i> Jatuh Tempo: <?php echo date('d M Y', strtotime($next_bill['tgl_jatuh_tempo'])); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="text-center">
                        <h4 class="text-white mb-0">Tidak ada jadwal behel aktif.</h4>
                        <p class="text-white-50">Silakan lakukan pendaftaran terlebih dahulu.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5><i class="ti ti-credit-card me-2"></i>Konfirmasi Pembayaran</h5>
                </div>
                <div class="card-body">
                    <?php if ($ada_jadwal && !$is_fully_paid && $next_bill): ?>
                        
                        <?php if($denda_display > 0): ?>
                            <div class="alert alert-light-danger d-flex align-items-center mb-3">
                                <i class="ti ti-info-circle fs-2 me-2"></i>
                                <div>
                                    <strong>Anda Terlambat!</strong><br>
                                    Tagihan ke-<?php echo $next_bill['tenor_ke']; ?> sudah lewat jatuh tempo. Denda <b>Rp 50.000</b>.
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Opsi Pembayaran</label>
                            
                            <div class="payment-option-card active" id="opt-cicilan" onclick="setJenisBayar('cicilan')">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis_bayar_radio" id="radio1" checked>
                                    <label class="form-check-label w-100" for="radio1">
                                        <span class="d-block fw-bold text-dark">Tagihan Ke-<?php echo $next_bill['tenor_ke']; ?></span>
                                        <small class="text-muted">Nominal: Rp <?php echo number_format($total_harus_bayar_saat_ini, 0, ',', '.'); ?></small>
                                        <?php if($denda_display > 0): ?> <span class="badge bg-danger ms-1">+Denda</span> <?php endif; ?>
                                    </label>
                                </div>
                            </div>

                            <div class="payment-option-card" id="opt-lunas" onclick="setJenisBayar('lunas')">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis_bayar_radio" id="radio2">
                                    <label class="form-check-label w-100" for="radio2">
                                        <span class="d-block fw-bold text-primary">Lunasi Seluruh Sisa</span>
                                        <small class="text-muted">Nominal: Rp <?php echo number_format($sisa_tagihan_global + $denda_display, 0, ',', '.'); ?></small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <form action="" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id_tagihan" value="<?php echo $next_bill['id_tagihan']; ?>">
                            
                            <div class="alert alert-light-primary mb-3 py-2 px-3 d-flex align-items-center" id="box_info_rekening">
                                <i class="ti ti-info-circle fs-2 me-2"></i>
                                <div>
                                    <small class="fw-bold text-primary d-block">Rekening Tujuan:</small>
                                    <span class="fw-bold text-dark" id="text_rekening">Silakan pilih metode pembayaran...</span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Metode Pembayaran</label>
                                <select name="metode_pembayaran" id="metode_pembayaran" class="form-select" required onchange="updatePaymentUI()">
                                    <option value="">-- Pilih Metode --</option>
                                    <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                                    <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                                    <option value="E-Wallet (OVO/Gopay)">E-Wallet (OVO/Gopay)</option>
                                    
                                    <?php 
                                    if (isset($next_bill) && $next_bill['tenor_ke'] == 1) {
                                        echo '<option value="Tunai di Klinik">Tunai di Klinik (Bayar Cash)</option>';
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nominal Pembayaran (Total)</label>
                                <div class="input-group">
                                    <span class="input-group-text fw-bold">Rp</span>
                                    <input type="text" name="nominal_bayar" id="input_nominal" class="form-control fw-bold fs-5 text-primary" 
                                           value="<?php echo number_format($total_harus_bayar_saat_ini, 0, ',', '.'); ?>" required onkeyup="formatRupiah(this)">
                                </div>
                                <?php if($denda_display > 0): ?>
                                    <div class="form-text text-danger">*Sudah termasuk denda Rp 50.000</div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-4" id="div_bukti" style="display:none;">
                                <label class="form-label">Bukti Transfer (Foto/Struk)</label>
                                <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                                    <div id="upload_placeholder" class="upload-placeholder">
                                        <i class="ti ti-cloud-upload fs-1 text-primary mb-2"></i>
                                        <p class="mb-0 text-muted">Klik untuk upload bukti</p>
                                    </div>
                                    <img id="preview_img" src="#" alt="Preview" class="img-fluid rounded d-none" style="max-height: 150px; object-fit: contain;">
                                    <input type="file" name="bukti_foto" id="fileInput" style="display:none" onchange="previewImage(this)">
                                </div>
                            </div>

                            <button type="submit" name="kirim_pembayaran" class="btn btn-primary w-100 py-2">
                                <i class="ti ti-send me-1"></i> Kirim Konfirmasi
                            </button>
                        </form>

                    <?php elseif ($ada_jadwal && $is_fully_paid): ?>
                        <div class="text-center py-5">
                            <i class="ti ti-circle-check fs-1 text-success mb-3"></i>
                            <h4 class="text-success">Lunas Selesai!</h4>
                            <p class="text-muted">Terima kasih, seluruh biaya perawatan Anda telah lunas.</p>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">Belum ada tagihan aktif.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-header">
                    <h5><i class="ti ti-history me-2"></i>Riwayat Pembayaran</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Tagihan Ke</th>
                                    <th>Tanggal</th>
                                    <th>Metode</th> 
                                    <th>Nominal</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Aksi</th> 
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($res_riwayat) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($res_riwayat)): ?>
                                        <?php 
                                            $metode_text = $row['metode_pembayaran'];
                                            $icon_metode = 'ti ti-wallet'; 
                                            if(strpos($metode_text, 'Tunai') !== false) { $icon_metode = 'ti ti-cash'; } 
                                            elseif(strpos($metode_text, 'BCA') !== false || strpos($metode_text, 'Mandiri') !== false) { $icon_metode = 'ti ti-building-bank'; }

                                            $info_denda = "";
                                            if (!empty($row['denda']) && $row['denda'] > 0) {
                                                $info_denda = '<br><span class="badge bg-danger" style="font-size: 0.65rem;">+Denda</span>';
                                            }
                                        ?>
                                        <tr>
                                            <td><span class="badge bg-light-secondary text-dark rounded-circle border"><?php echo $row['tenor_ke']; ?></span></td>
                                            <td>
                                                <div class="fw-bold"><?php echo date('d M Y', strtotime($row['tanggal_bayar'])); ?></div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="<?php echo $icon_metode; ?> text-muted me-2 fs-5"></i>
                                                    <span class="text-dark"><?php echo $metode_text; ?></span>
                                                </div>
                                            </td>
                                            <td class="fw-bold text-primary">
                                                Rp <?php echo number_format($row['nominal_bayar'] + $row['denda'], 0, ',', '.'); ?>
                                                <?php echo $info_denda; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php echo getStatusBadge($row['status_verifikasi']); ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if($row['status_verifikasi'] == 'Ditolak' && !empty($row['keterangan'])): ?>
                                                    <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                                            onclick="lihatAlasan('<?php echo htmlspecialchars($row['keterangan'], ENT_QUOTES); ?>')">
                                                        <i class="ti ti-eye me-1"></i>Lihat Alasan
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div> </div> </div>

<div class="modal fade" id="modalAlasan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title text-white"><i class="ti ti-info-circle me-2"></i>Alasan Penolakan</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4 text-center">
            <div class="mb-3"><i class="ti ti-alert-circle fs-1 text-danger"></i></div>
            <p class="mb-0 fs-5 text-dark" id="textAlasan"></p>
            <p class="mt-3 text-muted small">Silakan lakukan pembayaran ulang.</p>
        </div>
        <div class="modal-footer justify-content-center">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
</div>

<script src="../assets/js/plugins/popper.min.js"></script>
<script src="../assets/js/plugins/bootstrap.min.js"></script>
<script src="../assets/js/pcoded.js"></script>
<script src="../assets/js/plugins/feather.min.js"></script>
<script>layout_change('light');</script>

<script>
    // Variabel dari PHP (SUDAH TERMASUK DENDA)
    const tagihanItem = "<?php echo number_format($total_harus_bayar_saat_ini, 0, ',', '.'); ?>";
    const sisaGlobal  = "<?php echo number_format($sisa_tagihan_global + $denda_display, 0, ',', '.'); ?>";

    const infoRekening = {
        'Transfer Bank BCA': 'BCA 123-456-7890 (Klinik Gigi Sehat)',
        'Transfer Bank Mandiri': 'Mandiri 098-765-4321 (Klinik Gigi Sehat)',
        'E-Wallet (OVO/Gopay)': 'OVO/Gopay 0812-3456-7890 (Admin Klinik)',
        'Tunai di Klinik': 'Silakan bayar langsung di Meja Kasir.',
        '': 'Silakan pilih metode pembayaran...'
    };

    function setJenisBayar(tipe) {
        const inputNominal = document.getElementById('input_nominal');
        const cardCicilan = document.getElementById('opt-cicilan');
        const cardLunas = document.getElementById('opt-lunas');
        const radioCicilan = document.getElementById('radio1');
        const radioLunas = document.getElementById('radio2');

        if (tipe === 'cicilan') {
            inputNominal.value = tagihanItem;
            cardCicilan.classList.add('active');
            cardLunas.classList.remove('active');
            radioCicilan.checked = true;
        } else {
            inputNominal.value = sisaGlobal;
            cardLunas.classList.add('active');
            cardCicilan.classList.remove('active');
            radioLunas.checked = true;
        }
    }

    function formatRupiah(element) {
        let value = element.value.replace(/[^0-9]/g, '');
        let formatted = value.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        element.value = formatted;
    }

    function updatePaymentUI() {
        const metode = document.getElementById('metode_pembayaran').value;
        const textRekening = document.getElementById('text_rekening');
        const divBukti = document.getElementById('div_bukti');
        const fileInput = document.getElementById('fileInput');

        if (infoRekening[metode]) {
            textRekening.innerText = infoRekening[metode];
        } else {
            textRekening.innerText = infoRekening[''];
        }

        if (metode === 'Tunai di Klinik' || metode === '') {
            divBukti.style.display = 'none';
            fileInput.removeAttribute('required');
        } else {
            divBukti.style.display = 'block';
            fileInput.setAttribute('required', 'required');
        }
    }

    function previewImage(input) {
        const preview = document.getElementById('preview_img');
        const placeholder = document.getElementById('upload_placeholder');
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
                placeholder.style.display = 'none';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function lihatAlasan(isiAlasan) {
        document.getElementById('textAlasan').innerText = isiAlasan;
        var myModal = new bootstrap.Modal(document.getElementById('modalAlasan'));
        myModal.show();
    }

    <?php if (isset($transaksi_berhasil) && $transaksi_berhasil): ?>
        Swal.fire({
            title: 'Pembayaran Berhasil!',
            text: 'Admin akan segera mengecek dan mengonfirmasi pembayaran Anda.',
            icon: 'success',
            confirmButtonText: 'OK',
            confirmButtonColor: '#0d6efd'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location = 'pembayaran_saya.php';
            }
        });
    <?php endif; ?>

    <?php if (!empty($pesan_error)): ?>
        Swal.fire({ title: 'Gagal', text: '<?php echo $pesan_error; ?>', icon: 'error' });
    <?php endif; ?>

</script>
</body>
</html>