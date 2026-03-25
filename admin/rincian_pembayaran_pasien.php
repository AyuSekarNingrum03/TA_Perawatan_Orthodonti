<?php
session_start();
require '../koneksi.php';

// Cek Login
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

// Set Timezone
date_default_timezone_set('Asia/Jakarta');

// Ambil ID Jadwal dari URL
$id_jadwal = $_GET['id'] ?? null;
if (!$id_jadwal) { echo "<script>alert('ID Jadwal tidak ditemukan'); window.history.back();</script>"; exit; }

// 1. AMBIL DATA UTAMA (Header Pasien)
$sql_head = "SELECT b.*, p.nama_lengkap, p.no_rm, k.nama_paket 
             FROM penjadwalan_behel b
             JOIN master_pasien p ON b.id_pasien = p.id_pasien
             JOIN master_paket k ON b.id_paket = k.id_paket
             WHERE b.id_jadwal_behel = '$id_jadwal'";
$info = mysqli_fetch_assoc(mysqli_query($conn, $sql_head));

// 2. AMBIL DATA TAGIHAN & PEMBAYARAN (JOIN)
// [PERBAIKAN QUERY]: Menambahkan pc.nominal_bayar dan pc.denda agar bisa dijumlahkan
$sql_tagihan = "SELECT tb.*, 
                       (SELECT SUM(nominal_bayar) FROM pembayaran_cicilan WHERE id_tagihan = tb.id_tagihan AND status_verifikasi = 'Diterima') as total_dibayar_pokok,
                       pc.tanggal_bayar, 
                       pc.metode_pembayaran, 
                       pc.bukti_pembayaran, 
                       pc.id_pembayaran,
                       pc.nominal_bayar as bayar_pokok, 
                       pc.denda as bayar_denda
                FROM tagihan_behel tb
                LEFT JOIN pembayaran_cicilan pc ON tb.id_tagihan = pc.id_tagihan AND pc.status_verifikasi = 'Diterima'
                WHERE tb.id_jadwal_behel = '$id_jadwal'
                ORDER BY tb.tenor_ke ASC";
$res_tagihan = mysqli_query($conn, $sql_tagihan);

$list_tagihan = [];
$total_terbayar_global = 0;
$next_bill = null; 

while($row = mysqli_fetch_assoc($res_tagihan)) {
    $list_tagihan[] = $row;
    // Untuk progress bar, biasanya yang dihitung hanya pokok utang
    $total_terbayar_global += $row['total_dibayar_pokok'];

    // Cari tagihan next bill (yang belum lunas)
    if ($next_bill == null && $row['status_tagihan'] == 'Belum Lunas') {
        $next_bill = $row;
    }
}

// 3. HITUNG RINGKASAN KEUANGAN
$total_tagihan_global = $info['total_biaya_disepakati'];
$sisa_tagihan_global = $total_tagihan_global - $total_terbayar_global;
$persen_bayar = ($total_tagihan_global > 0) ? ($total_terbayar_global / $total_tagihan_global) * 100 : 0;

// 4. LOGIKA DENDA (Untuk Form Input Bayar)
$denda_default = 0;
$is_late = false;
$today = date('Y-m-d');
$tagihan_pokok_saat_ini = 0;
$total_harus_bayar_saat_ini = 0; 

if ($next_bill) {
    if ($today > $next_bill['tgl_jatuh_tempo']) {
        $denda_default = 50000;
        $is_late = true;
    }
    
    // Hitung Pokok Kekurangan
    $tagihan_pokok_saat_ini = $next_bill['nominal_tagihan'] - $next_bill['total_dibayar_pokok'];
    
    // Hitung Total (Pokok + Denda) untuk form input
    $total_harus_bayar_saat_ini = $tagihan_pokok_saat_ini + $denda_default;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <title>Pembayaran - <?php echo $info['nama_lengkap']; ?></title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link">
  <link rel="stylesheet" href="../assets/css/style-preset.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
      .card-blue-info { background: linear-gradient(135deg, #0d6efd 0%, #0043a8 100%); color: white; border-radius: 12px; border: none; }
      .text-white-50 { color: rgba(255,255,255,0.7) !important; }
      .progress-white { background-color: rgba(255,255,255,0.3); height: 8px; border-radius: 4px; }
      .progress-bar-white { background-color: #fff; }
      .table-custom { border-collapse: separate; border-spacing: 0; }
      .table-custom thead th { font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; color: #64748b; background-color: #f1f5f9; padding: 18px 24px; border-bottom: 2px solid #e2e8f0; }
      .table-custom tbody td { padding: 18px 24px; vertical-align: middle; color: #334155; font-size: 0.95rem; border-bottom: 1px solid #f1f5f9; }
      .table-custom tbody td.action-col { padding-right: 32px; text-align: right; }
      .table-custom tbody tr:last-child td { border-bottom: none; }
      .payment-form-card { border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
      .payment-option-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; cursor: pointer; transition: all 0.2s; margin-bottom: 12px; position: relative; background-color: #fff; }
      .payment-option-card:hover { background-color: #f8f9fa; border-color: #0d6efd; }
      .payment-option-card.active { border-color: #0d6efd; background-color: #f0f7ff; }
      .form-check-input { cursor: pointer; }
      .upload-area { border: 2px dashed #dbe0e5; border-radius: 10px; padding: 25px 20px; text-align: center; background: #f8f9fa; cursor: pointer; transition: 0.3s; }
      .upload-area:hover { border-color: #0d6efd; background: #eef2f6; }
      .swal2-container { z-index: 10000 !important; }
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
                    <div class="page-header-title"><h5 class="m-b-10">Rincian Pembayaran</h5></div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="pembayaran_dan_cicilan.php">Daftar</a></li>
                        <li class="breadcrumb-item active"><?php echo $info['nama_lengkap']; ?></li>
                    </ul>
                </div>
            </div>
        </div>
      </div>

      <div class="row">
        
        <div class="col-lg-4 col-md-12">
            
            <div class="card card-blue-info shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="text-white mb-3">Informasi Pasien</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-white-50">Nama Pasien</span>
                        <span class="fw-bold text-white"><?php echo $info['nama_lengkap']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-white-50">No. RM</span>
                        <span class="fw-bold text-white"><?php echo $info['no_rm']; ?></span>
                    </div>
                    <h5 class="text-white mt-4 mb-2">Progress Lunas</h5>
                    <div class="progress progress-white mb-2">
                        <div class="progress-bar progress-bar-white" style="width: <?php echo $persen_bayar; ?>%"></div>
                    </div>
                    <div class="row text-center mt-3">
                        <div class="col-6 border-end border-light border-opacity-25">
                            <small class="text-white-50 d-block">Total Paket</small>
                            <h4 class="text-white mb-0">Rp <?php echo number_format($total_tagihan_global, 0, ',', '.'); ?></h4>
                        </div>
                        <div class="col-6">
                            <small class="text-white-50 d-block">Sisa Tagihan</small>
                            <h4 class="text-warning mb-0">Rp <?php echo number_format($sisa_tagihan_global, 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($next_bill): ?>
            <div class="card payment-form-card shadow-sm">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="mb-0"><i class="ti ti-credit-card me-2 text-primary"></i>Input Pembayaran</h5>
                </div>
                <div class="card-body">
                    <form id="formBayar" action="API_simpan_pembayaran.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="id_tagihan" value="<?php echo $next_bill['id_tagihan']; ?>">
                        <input type="hidden" name="status_verifikasi" value="Diterima">
                        
                        <div class="alert alert-light-primary border-primary d-flex align-items-center mb-3 p-2">
                            <i class="ti ti-info-circle fs-4 me-2 text-primary"></i>
                            <div>
                                <small class="text-muted d-block">Pembayaran Untuk:</small>
                                <strong class="text-primary">Tagihan Ke-<?php echo $next_bill['tenor_ke']; ?></strong>
                                <div class="small text-muted">Jatuh Tempo: <?php echo date('d M Y', strtotime($next_bill['tgl_jatuh_tempo'])); ?></div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Opsi Nominal</label>
                            
                            <div class="payment-option-card active" id="opt-cicilan" onclick="setJenisBayar('cicilan')">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis_bayar_radio" id="radio1" checked>
                                    <label class="form-check-label w-100" for="radio1">
                                        <div class="d-flex justify-content-between">
                                            <span class="fw-bold text-dark">Tagihan Bulan Ini</span>
                                            <div class="text-end">
                                                <small class="text-dark fw-bold d-block">Rp <?php echo number_format($total_harus_bayar_saat_ini, 0, ',', '.'); ?></small>
                                                <?php if($is_late): ?>
                                                    <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">+ Denda 50k</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div class="payment-option-card" id="opt-lunas" onclick="setJenisBayar('lunas')">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis_bayar_radio" id="radio2">
                                    <label class="form-check-label w-100" for="radio2">
                                        <div class="d-flex justify-content-between">
                                            <span class="fw-bold text-primary">Lunasi Semua Sisa</span>
                                            <div class="text-end">
                                                <small class="text-primary fw-bold">Rp <?php echo number_format($sisa_tagihan_global, 0, ',', '.'); ?></small>
                                                <?php if($is_late): ?>
                                                    <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">+ Denda 50k</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <?php if($is_late): ?>
                        <div class="alert alert-light-danger border-danger mb-3 p-2">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <i class="ti ti-alert-triangle fs-4 me-2 text-danger"></i>
                                    <div style="line-height: 1.2;">
                                        <strong class="text-danger" style="font-size: 0.85rem;">Terlambat!</strong>
                                        <div class="small text-muted" style="font-size: 0.75rem;">Denda +50rb</div>
                                    </div>
                                </div>
                                <div class="form-check form-switch ms-2">
                                    <input class="form-check-input" type="checkbox" id="checkBebasDenda" onchange="toggleDenda()">
                                    <label class="form-check-label fw-bold text-success" style="font-size: 0.75rem;" for="checkBebasDenda">Hapus</label>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Metode</label>
                            <select name="metode_pembayaran" id="metode_pembayaran" class="form-select" required onchange="toggleBukti()">
                                <option value="Tunai di Klinik">Tunai di Klinik (Cash)</option>
                                <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                                <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                                <option value="E-Wallet (OVO/Gopay)">E-Wallet</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Tgl Bayar</label>
                            <input type="date" class="form-control" name="tanggal_bayar" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Total Input (Rp)</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold bg-light">Rp</span>
                                <input type="text" class="form-control fw-bold fs-5 text-primary" 
                                       name="nominal_bayar" id="modal_nominal" required onkeyup="formatInputRupiah(this)">
                            </div>
                            <div id="info_nominal_text" class="form-text text-end mt-1" style="font-size: 0.75rem;"></div>
                            <input type="hidden" name="denda" id="input_denda" value="0">
                        </div>

                        <div class="mb-3" id="wrapper_bukti" style="display:none;">
                            <label class="form-label fw-bold">Bukti (Opsional)</label>
                            <div class="upload-area" onclick="document.getElementById('fileInput').click()" style="padding: 15px;">
                                <div id="upload_placeholder">
                                    <i class="ti ti-cloud-upload fs-2 text-primary mb-1"></i>
                                    <p class="mb-0 text-muted small">Klik upload</p>
                                </div>
                                <img id="preview_img" src="#" alt="Preview" class="img-fluid rounded d-none" style="max-height: 100px;">
                                <input type="file" name="bukti_pembayaran" id="fileInput" style="display:none" onchange="previewImage(this)" accept="image/*,application/pdf">
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary rounded-2 py-2" id="btnSimpan">
                                <i class="ti ti-send me-2"></i> Proses Bayar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php else: ?>
                <div class="alert alert-success border-success d-flex align-items-center shadow-sm" role="alert">
                    <i class="ti ti-circle-check fs-2 me-3"></i>
                    <div>
                        <strong>Lunas!</strong> Semua tagihan untuk pasien ini sudah lunas.
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <div class="col-lg-8 col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Jadwal Tagihan & Riwayat</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" width="5%">Ke</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Tgl Bayar</th> 
                                    <th class="text-center">Status</th>
                                    <th>Metode</th>
                                    <th>Nominal (Total)</th>
                                    <th class="text-end" style="padding-right: 32px;">Bukti</th> 
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($list_tagihan as $row): 
                                    $is_lunas = ($row['status_tagihan'] == 'Lunas');
                                    $is_partial = (!$is_lunas && $row['total_dibayar_pokok'] > 0);
                                    
                                    // Highlight baris yang next bill
                                    $row_class = ($next_bill && $row['id_tagihan'] == $next_bill['id_tagihan']) ? "bg-light-primary" : "";
                                ?>
                                <tr class="<?php echo $row_class; ?>">
                                    <td class="text-center fw-bold text-muted">#<?php echo $row['tenor_ke']; ?></td>
                                    
                                    <td class="fw-bold text-dark">
                                        <?php echo date('d M Y', strtotime($row['tgl_jatuh_tempo'])); ?>
                                    </td>
                                    
                                    <td>
                                        <?php echo $row['tanggal_bayar'] ? date('d M Y', strtotime($row['tanggal_bayar'])) : '<span class="text-muted">-</span>'; ?>
                                    </td>

                                    <td class="text-center">
                                        <?php if ($is_lunas): ?>
                                            <span class="badge bg-light-success text-success border border-success rounded-2">Lunas</span>
                                        <?php elseif ($is_partial): ?>
                                            <span class="badge bg-light-warning text-warning border border-warning rounded-2">Dicicil</span>
                                            <div class="small text-danger mt-1">Kurang Rp <?php echo number_format($row['nominal_tagihan'] - $row['total_dibayar_pokok'],0,',','.'); ?></div>
                                        <?php else: ?>
                                            <span class="badge bg-light-secondary text-secondary border border-secondary rounded-2">Belum</span>
                                            <?php if (date('Y-m-d') > $row['tgl_jatuh_tempo']) echo '<span class="text-danger ms-1 fw-bold" title="Telat">!</span>'; ?>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <?php echo $row['metode_pembayaran'] ?? '-'; ?>
                                    </td>
                                    
                                    <td class="fw-bold text-primary">
                                        <?php 
                                            // Jika sudah dibayar, tampilkan total asli yang masuk (pokok + denda)
                                            if ($row['bayar_pokok'] > 0) {
                                                $total_real = $row['bayar_pokok'] + $row['bayar_denda'];
                                                echo 'Rp ' . number_format($total_real, 0, ',', '.');
                                            } else {
                                                echo '-';
                                            }
                                        ?>
                                    </td>
                                    
                                    <td class="action-col">
                                        <?php if(!empty($row['bukti_pembayaran'])): ?>
                                            <a href="../uploads/bukti_pembayaran/<?php echo $row['bukti_pembayaran']; ?>" target="_blank" class="btn btn-sm btn-light-info text-info rounded-2 p-1">
                                                <i class="ti ti-photo fs-5"></i>
                                            </a>
                                        <?php elseif($is_lunas): ?>
                                            <i class="ti ti-check text-success fs-4"></i>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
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
              if (window.innerWidth >= 1025) { sidebar.classList.toggle('pc-sidebar-hide'); } 
              else { sidebar.classList.toggle('mob-sidebar-active'); }
          });
      }
    });
  </script>  
  
  <script>
      // [PERBAIKAN LOGIKA JS]
      const tagihanPokok = <?php echo isset($tagihan_pokok_saat_ini) ? $tagihan_pokok_saat_ini : 0; ?>;
      const sisaTagihanGlobal = <?php echo $sisa_tagihan_global; ?>;
      const dendaDefault = <?php echo $denda_default; ?>; 
      
      let currentDenda = dendaDefault;
      let currentBaseAmount = tagihanPokok; 

      document.addEventListener("DOMContentLoaded", function() {
          updateTotalDisplay();
          toggleBukti();
      });

      function formatInputRupiah(input) {
          let value = input.value.replace(/[^0-9]/g, '');
          input.value = value ? new Intl.NumberFormat('id-ID').format(value) : '';
      }

      function setJenisBayar(tipe) {
          const cardCicilan = document.getElementById('opt-cicilan');
          const cardLunas = document.getElementById('opt-lunas');
          const radioCicilan = document.getElementById('radio1');
          const radioLunas = document.getElementById('radio2');

          if (tipe === 'cicilan') {
              currentBaseAmount = tagihanPokok; 
              cardCicilan.classList.add('active');
              cardLunas.classList.remove('active');
              radioCicilan.checked = true;
          } else {
              currentBaseAmount = sisaTagihanGlobal; 
              cardLunas.classList.add('active');
              cardCicilan.classList.remove('active');
              radioLunas.checked = true;
          }
          updateTotalDisplay();
      }

      function toggleDenda() {
          const checkBox = document.getElementById('checkBebasDenda');
          if (checkBox && checkBox.checked) {
              currentDenda = 0; 
          } else {
              currentDenda = dendaDefault; 
          }
          updateTotalDisplay();
      }

      function updateTotalDisplay() {
          let total = currentBaseAmount + currentDenda;
          
          document.getElementById('modal_nominal').value = new Intl.NumberFormat('id-ID').format(total);
          document.getElementById('input_denda').value = currentDenda;

          let infoText = "";
          const elInfo = document.getElementById('info_nominal_text');
          
          if (currentDenda > 0) {
              infoText = '<span class="text-danger fw-bold">+ Denda Rp ' + new Intl.NumberFormat('id-ID').format(currentDenda) + '</span>';
          } else if (dendaDefault > 0 && currentDenda == 0) {
              infoText = '<span class="text-success fw-bold">Denda dihapus.</span>';
          }
          elInfo.innerHTML = infoText;
      }

      function toggleBukti() {
          const metode = document.getElementById('metode_pembayaran').value;
          const wrapper = document.getElementById('wrapper_bukti');
          
          if (metode === 'Tunai di Klinik') {
              wrapper.style.display = 'none';
          } else {
              wrapper.style.display = 'block';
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

      document.getElementById('formBayar').addEventListener('submit', function(e) {
          e.preventDefault(); 
          let nominalRaw = document.getElementById('modal_nominal').value.replace(/\./g, '');
          
          if (nominalRaw == '' || nominalRaw == '0') {
              Swal.fire({ icon: 'error', title: 'Gagal', text: 'Nominal tidak boleh 0!' });
              return;
          }
          
          Swal.fire({
              title: 'Memproses Pembayaran...',
              timer: 1500,
              didOpen: () => { Swal.showLoading() }
          }).then(() => {
              this.submit();
          });
      });
  </script>

</body>
</html>