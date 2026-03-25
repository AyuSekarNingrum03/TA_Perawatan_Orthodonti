<?php
// (BAGIAN PHP 1: Cek Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

// (BAGIAN PHP 2: Ambil Data Jadwal Lama)
$id_jadwal = $_GET['id'] ?? null;
if (!$id_jadwal) {
    header("Location: penjadwalan_pasang_behel.php?status=error_id");
    exit;
}

// Ambil data detail jadwal lama + nama dokter + nama pasien
$sql_get = "SELECT pb.*, 
                   p.nama_lengkap AS nama_pasien, 
                   p.no_rm,
                   d.nama_lengkap AS nama_dokter,
                   pkt.nama_paket
            FROM penjadwalan_behel pb
            JOIN master_pasien p ON pb.id_pasien = p.id_pasien
            JOIN master_dokter d ON pb.id_dokter = d.id_dokter
            JOIN master_paket pkt ON pb.id_paket = pkt.id_paket
            WHERE pb.id_jadwal_behel = ?";

$stmt_get = mysqli_prepare($conn, $sql_get);
mysqli_stmt_bind_param($stmt_get, "i", $id_jadwal);
mysqli_stmt_execute($stmt_get);
$result_get = mysqli_stmt_get_result($stmt_get);
$jadwal_lama = mysqli_fetch_assoc($result_get);

if (!$jadwal_lama) {
    header("Location: penjadwalan_pasang_behel.php?status=error_not_found");
    exit;
}

// (BAGIAN PHP 3: Ambil Data Paket untuk Dropdown)
$sql_paket = "SELECT id_paket, nama_paket, harga_lunas, harga_cicilan FROM master_paket WHERE status_paket = 'Aktif'";
$result_paket = mysqli_query($conn, $sql_paket);
$list_paket = mysqli_fetch_all($result_paket, MYSQLI_ASSOC);

// JSON Paket untuk JS
$paket_data_json = [];
foreach ($list_paket as $paket) {
    $paket_data_json[$paket['id_paket']] = [
        'harga_lunas' => $paket['harga_lunas'],
        'harga_cicilan' => $paket['harga_cicilan']
    ];
}
$paket_data_json = json_encode($paket_data_json);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Reschedule Behel | Klinik Gigi</title>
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
  <link rel="stylesheet" href="../assets/css/plugins/choices.min.css">
  
  <style>
    .card-body .form-label { font-size: 1rem; font-weight: 600; color: #444; }
    .card-body .form-control, .card-body .form-select, .card-body input[type="date"] {
      padding: 0.6rem 1rem;
      border-radius: 8px;
    }
    .choices__inner { min-height: auto !important; padding: 0.4rem 1rem !important; border-radius: 8px; }
    
    #jam-wrapper { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .btn-jam { font-size: 0.9rem; padding: 0.5rem 1rem; border-radius: 6px; }
    
    /* UI Baru */
    .section-penjadwalan {
        background-color: #f0f7ff;
        border: 1px solid #dbe0e5;
        border-radius: 12px;
        padding: 25px;
    }
    .info-cicilan-card {
        background: #ffffff;
        border-left: 4px solid #7267EF;
        padding: 15px;
        border-radius: 8px;
        margin-top: 15px;
        font-size: 0.95rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .text-denda {
        color: #dc2626;
        font-size: 0.85rem;
        margin-top: 8px;
        display: flex; align-items: center; gap: 6px;
        font-weight: 500;
    }
    .info-lama-card {
        background-color: #fff3cd;
        border: 1px solid #ffecb5;
        color: #664d03;
    }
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
              <div class="page-header-title"><h5 class="m-b-10">Reschedule Jadwal Behel</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="penjadwalan_pasang_behel.php">Daftar Jadwal</a></li>
                <li class="breadcrumb-item" aria-current="page">Reschedule</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header"><h5>Jadwal Saat Ini</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="small text-muted">Pasien</label>
                        <div class="fw-bold"><?php echo htmlspecialchars($jadwal_lama['nama_pasien']); ?></div>
                        <small><?php echo htmlspecialchars($jadwal_lama['no_rm']); ?></small>
                    </div>
                    <div class="mb-3">
                        <label class="small text-muted">Dokter</label>
                        <div class="fw-bold"><?php echo htmlspecialchars($jadwal_lama['nama_dokter']); ?></div>
                    </div>
                    <div class="mb-3">
                        <label class="small text-muted">Waktu</label>
                        <div class="fw-bold text-primary">
                            <?php echo date('d M Y', strtotime($jadwal_lama['tanggal_pemasangan'])); ?>
                            <br>
                            <?php echo date('H:i', strtotime($jadwal_lama['jam_pemasangan'])); ?> WIB
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="small text-muted">Paket</label>
                        <div class="fw-bold"><?php echo htmlspecialchars($jadwal_lama['nama_paket']); ?></div>
                    </div>
                    <hr>
                    <?php if($jadwal_lama['status_pemasangan'] != 'Batal'): ?>
                    <form action="API_batal_behel.php" method="POST" onsubmit="return confirm('Yakin batalkan jadwal ini?');">
                        <input type="hidden" name="id_jadwal_behel" value="<?php echo $id_jadwal; ?>">
                        <button type="submit" class="btn btn-danger w-100">Batalkan Jadwal Ini</button>
                    </form>
                    <?php else: ?>
                        <div class="alert alert-danger text-center mb-0">Jadwal Sudah Dibatalkan</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
          <div class="card">
            <div class="card-header">
              <h5>Formulir Jadwal Baru</h5>
            </div>
            <div class="card-body">
              
              <form action="API_update_jadwal_behel.php" method="POST" id="form-reschedule">
                <input type="hidden" name="id_jadwal_behel" value="<?php echo $id_jadwal; ?>">
                
                <div class="section-penjadwalan">
                    
                    <div class="row">
                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="tanggal_pemasangan" class="form-label">1. Tanggal Pemasangan Baru</label>
                          <input type="date" class="form-control bg-white" id="tanggal_pemasangan" name="tanggal_pemasangan" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="id_dokter_filter" class="form-label">2. Dokter Tersedia</label>
                          <select class="form-select bg-white" id="id_dokter_filter" name="id_dokter" required disabled>
                            <option value="">-- Pilih Tanggal Terlebih Dahulu --</option>
                          </select>
                          <div id="loading-spinner" class="form-text text-primary mt-2" style="display: none;">
                              <i class="ti ti-loader animate-spin"></i> Mencari jadwal dokter...
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="row">
                      <div class="col-md-12">
                        <div class="mb-3">
                          <label class="form-label">3. Jam Pemasangan Baru</label>
                          <div id="jam-wrapper" class="card p-3 border-0 shadow-sm bg-white text-muted">
                              <small>Silakan pilih tanggal dan dokter terlebih dahulu...</small>
                          </div>
                          <input type="hidden" name="jam_pemasangan" id="jam_pemasangan_hidden" required>
                        </div>
                      </div>
                    </div>

                    <hr style="border-top: 1px solid #dbe0e5; margin: 1.5rem 0;">

                    <div class="row">
                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="id_paket" class="form-label">4. Jenis Behel</label>
                          <select class="form-select bg-white" id="id_paket" name="id_paket" required>
                            <option value="" data-harga-lunas="0" data-harga-cicilan="0">-- Pilih Jenis Behel --</option>
                            <?php foreach ($list_paket as $paket): ?>
                              <?php $selected = ($paket['id_paket'] == $jadwal_lama['id_paket']) ? 'selected' : ''; ?>
                              <option value="<?php echo $paket['id_paket']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($paket['nama_paket']); ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="mb-3">
                          <label class="form-label">5. Metode Pembayaran</label>
                          <div class="card bg-white border-0 shadow-sm p-2 mb-0">
                            <div class="d-flex align-items-center ps-2" style="height: 38px; gap: 1.5rem;">
                                <label class="form-check mb-0 cursor-pointer">
                                    <input class="form-check-input" type="radio" name="jenis_pembayaran" id="bayar_lunas" value="Lunas" <?php echo ($jadwal_lama['jenis_pembayaran'] == 'Lunas') ? 'checked' : ''; ?> required>
                                    <span class="form-check-label ms-1">Lunas</span>
                                </label>
                                <label class="form-check mb-0 cursor-pointer">
                                    <input class="form-check-input" type="radio" name="jenis_pembayaran" id="bayar_cicil" value="Cicil" <?php echo ($jadwal_lama['jenis_pembayaran'] == 'Cicil') ? 'checked' : ''; ?> required>
                                    <span class="form-check-label ms-1">Cicil</span>
                                </label>
                            </div>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-12" id="wrapper_termin" style="display: <?php echo ($jadwal_lama['jenis_pembayaran'] == 'Cicil') ? 'block' : 'none'; ?>;">
                        <div class="mb-3">
                          <label for="jumlah_cicilan_total" class="form-label">Jumlah Cicilan</label>
                          <select class="form-select bg-white" id="jumlah_cicilan_total" name="jumlah_cicilan_total">
                            <option value="3" <?php echo ($jadwal_lama['termin_cicilan'] == 3) ? 'selected' : ''; ?>>3x Cicilan</option>
                            <option value="6" <?php echo ($jadwal_lama['termin_cicilan'] == 6) ? 'selected' : ''; ?>>6x Cicilan</option>
                            <option value="12" <?php echo ($jadwal_lama['termin_cicilan'] == 12) ? 'selected' : ''; ?>>12x Cicilan</option>
                          </select>
                        </div>
                      </div>

                      <div class="col-md-12">
                        <div class="mb-3">
                          <label for="total_biaya" class="form-label">Total Estimasi Biaya</label>
                          <div class="input-group shadow-sm">
                              <span class="input-group-text bg-white border-end-0 text-muted">Rp</span>
                              <input type="text" class="form-control fs-4 fw-bold text-dark bg-white border-start-0" id="total_biaya_display" placeholder="0" readonly 
                                     value="<?php echo number_format($jadwal_lama['total_biaya_disepakati'], 0, ',', '.'); ?>">
                              <input type="hidden" id="total_biaya" name="total_biaya" value="<?php echo $jadwal_lama['total_biaya_disepakati']; ?>">
                          </div>
                          
                          <div id="info_cicilan_wrapper" class="info-cicilan-card" style="display: <?php echo ($jadwal_lama['jenis_pembayaran'] == 'Cicil') ? 'block' : 'none'; ?>;">
                              <div class="d-flex justify-content-between align-items-center flex-wrap">
                                  <div>
                                      <i class="ti ti-calculator text-primary me-1"></i>
                                      Estimasi: <strong class="text-dark fs-5 ms-1"><span id="display_per_bulan">0</span></strong> / bulan
                                  </div>
                                  <div class="text-denda">
                                      <i class="ti ti-alert-circle"></i>
                                      <span>Denda keterlambatan: Rp 50.000 / bulan (Flat)</span>
                                  </div>
                              </div>
                          </div>

                        </div>
                      </div>
                    </div>
                </div> <div class="mt-4 text-end">
                  <a href="penjadwalan_pasang_behel.php" class="btn btn-light-danger btn-lg me-2">Batal</a>
                  <button type="submit" class="btn btn-primary btn-lg px-4" id="btn-simpan" disabled>
                      <i class="ti ti-device-floppy me-2"></i>Simpan Perubahan
                  </button>
                </div>
                
              </form>
              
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
  <script src="../assets/js/plugins/choices.min.js"></script> 
  <script>layout_change('light');</script>

  <script>
    const dataPaket = <?php echo $paket_data_json; ?>;

    document.addEventListener('DOMContentLoaded', function() {
      
      // 1. LOGIKA JADWAL (AJAX) - Sama persis dengan form tambah
      const elTanggal = document.getElementById('tanggal_pemasangan');
      const elDokterFilter = document.getElementById('id_dokter_filter');
      const elJamWrapper = document.getElementById('jam-wrapper');
      const elJamHidden = document.getElementById('jam_pemasangan_hidden');
      const elLoading = document.getElementById('loading-spinner');
      const elBtnSimpan = document.getElementById('btn-simpan');
      
      let availableSlotsData = [];
      let choicesDokter;
      try { choicesDokter = new Choices(elDokterFilter, { itemSelectText: 'Pilih', allowHTML: true }); } catch(e) {}

      elTanggal.addEventListener('change', async function() {
          const tanggal = this.value;
          if (!tanggal) return;
          elJamHidden.value = ''; elBtnSimpan.disabled = true;
          elJamWrapper.innerHTML = '<span class="text-primary">Mencari jadwal dokter...</span>';
          elLoading.style.display = 'block';
          try {
              const response = await fetch(`API_get_slot_tersedia.php?tanggal=${tanggal}`);
              const data = await response.json();
              elLoading.style.display = 'none';
              availableSlotsData = data;

              if (data.length === 0) {
                  elJamWrapper.innerHTML = '<span class="text-danger">Tidak ada dokter tersedia.</span>';
                  choicesDokter.clearStore();
                  choicesDokter.setChoices([{ value: '', label: 'Tidak ada dokter', disabled: true }], 'value', 'label', true);
                  choicesDokter.disable(); return;
              }
              const dokterMap = new Map();
              data.forEach(slot => { if (!dokterMap.has(slot.id_dokter)) dokterMap.set(slot.id_dokter, slot.nama_lengkap); });
              const dokterOptions = [{ value: '', label: '-- Pilih Dokter --', selected: true, disabled: true }];
              dokterMap.forEach((nama, id) => dokterOptions.push({ value: id, label: nama }));
              choicesDokter.clearStore();
              choicesDokter.setChoices(dokterOptions, 'value', 'label', false);
              choicesDokter.enable();
              elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';
          } catch (error) { elJamWrapper.innerHTML = '<span class="text-danger">Gagal memuat jadwal.</span>'; }
      });

      elDokterFilter.addEventListener('change', function() {
          const selectedDoctorId = this.value;
          elJamHidden.value = ''; elBtnSimpan.disabled = true;
          if (!selectedDoctorId) { elJamWrapper.innerHTML = '<span class="text-muted">Pilih dokter...</span>'; return; }
          const slots = availableSlotsData.filter(slot => slot.id_dokter == selectedDoctorId);
          elJamWrapper.innerHTML = '';
          slots.sort((a, b) => a.jam.localeCompare(b.jam)); 
          if (slots.length === 0) { elJamWrapper.innerHTML = '<span class="text-danger">Jadwal penuh.</span>'; return; }
          slots.forEach(slot => {
              const btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'btn btn-outline-secondary btn-jam';
              btn.textContent = slot.jam;
              btn.dataset.jam = slot.jam;
              btn.addEventListener('click', function() {
                  document.querySelectorAll('.btn-jam').forEach(b => b.classList.replace('btn-primary', 'btn-outline-secondary'));
                  this.classList.replace('btn-outline-secondary', 'btn-primary');
                  elJamHidden.value = this.dataset.jam;
                  elBtnSimpan.disabled = false; 
              });
              elJamWrapper.appendChild(btn);
          });
      });

      // 2. LOGIKA HARGA (Sama persis)
      const elPaket = document.getElementById('id_paket');
      const elTermin = document.getElementById('jumlah_cicilan_total');
      const elTotalBiayaHidden = document.getElementById('total_biaya');
      const elTotalBiayaDisplay = document.getElementById('total_biaya_display');
      const elRadioLunas = document.getElementById('bayar_lunas');
      const elRadioCicil = document.getElementById('bayar_cicil');
      const elWrapperTermin = document.getElementById('wrapper_termin');
      const elInfoCicilanWrapper = document.getElementById('info_cicilan_wrapper');
      const elDisplayPerBulan = document.getElementById('display_per_bulan');
      
      try { new Choices(elPaket, { itemSelectText: 'Pilih' }); } catch(e) {}

      // Inisialisasi harga awal berdasarkan data PHP
      // [PENTING UNTUK EDIT] Kita perlu set harga awal jika user tidak mengubah paket
      let paketAwal = dataPaket[elPaket.value];
      let hargaLunasTerpilih = paketAwal ? parseFloat(paketAwal.harga_lunas) : 0;
      let hargaCicilanTerpilih = paketAwal ? parseFloat(paketAwal.harga_cicilan) : 0;
      
      const formatRupiah = (num) => new Intl.NumberFormat('id-ID').format(num);

      // Panggil sekali di awal untuk set tampilan yang benar (terutama termin cicilan)
      updateTotalHarga(); 

      elPaket.addEventListener('change', function() {
        const idPaket = this.value;
        if (idPaket && dataPaket[idPaket]) {
          hargaLunasTerpilih = parseFloat(dataPaket[idPaket].harga_lunas);
          hargaCicilanTerpilih = parseFloat(dataPaket[idPaket].harga_cicilan);
        } else { hargaLunasTerpilih = 0; hargaCicilanTerpilih = 0; }
        updateTotalHarga();
      });

      elRadioLunas.addEventListener('change', updateTotalHarga);
      elRadioCicil.addEventListener('change', updateTotalHarga);
      elTermin.addEventListener('change', updateTotalHarga);

      function updateTotalHarga() {
        let hargaFinal = 0;
        if (elRadioLunas.checked) {
          hargaFinal = hargaLunasTerpilih;
          elWrapperTermin.style.display = 'none';
          elInfoCicilanWrapper.style.display = 'none';
        } else if (elRadioCicil.checked) {
          hargaFinal = hargaCicilanTerpilih;
          elWrapperTermin.style.display = 'block';
          
          const jumlahTermin = parseInt(elTermin.value) || 1;
          const perBulan = hargaFinal / jumlahTermin;
          elDisplayPerBulan.innerText = "Rp " + formatRupiah(Math.ceil(perBulan));
          elInfoCicilanWrapper.style.display = 'block';
        }
        elTotalBiayaHidden.value = hargaFinal;
        elTotalBiayaDisplay.value = formatRupiah(hargaFinal);
      }

    });
  </script>
</body>
</html>