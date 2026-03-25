<?php
// (BAGIAN PHP 1: Cek Session & Data Lama)
session_start();
require '../koneksi.php';

// Cek Login Pasien
if (!isset($_SESSION['id_pasien'])) {
    header("Location: index.php");
    exit;
}

$id_pasien = $_SESSION['id_pasien'];
$id_kontrol = $_GET['id'] ?? null;

if (!$id_kontrol) {
    header("Location: jadwal_kontrol.php");
    exit;
}

// AMBIL DATA JADWAL LAMA + NAMA DOKTER
// Kita JOIN ke master_dokter untuk dapat nama dokternya
$query_old = "SELECT jk.*, d.nama_lengkap AS nama_dokter_lama 
              FROM jadwal_kontrol_behel jk
              JOIN master_dokter d ON jk.id_dokter = d.id_dokter
              WHERE jk.id_kontrol = ? AND jk.id_pasien = ?";

$stmt_old = mysqli_prepare($conn, $query_old);
mysqli_stmt_bind_param($stmt_old, "ii", $id_kontrol, $id_pasien);
mysqli_stmt_execute($stmt_old);
$res_old = mysqli_stmt_get_result($stmt_old);
$data_old = mysqli_fetch_assoc($res_old);

if (!$data_old) {
    echo "Data jadwal tidak ditemukan.";
    exit;
}

// Simpan data lama ke variabel
$old_tgl     = $data_old['tanggal_kontrol'];
$old_dokter  = $data_old['id_dokter'];
$old_nama_dr = $data_old['nama_dokter_lama']; // Ini nama dokter yg menangani sekarang
$old_jam     = $data_old['jam_kontrol']; 
$old_keluhan = $data_old['keluhan'];
$old_jam_short = date('H:i', strtotime($old_jam));

// (BAGIAN PHP 2: Ambil Data Pasien untuk Header)
$query_user = mysqli_query($conn, "SELECT * FROM master_pasien WHERE id_pasien = '$id_pasien'");
$user = mysqli_fetch_assoc($query_user);
$nama_pasien_display = $user['nama_lengkap'];
$foto_profil = !empty($user['foto_pasien']) ? "../assets/images/user/".$user['foto_pasien'] : "../assets/images/user/avatar-2.jpg";
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <title>Reschedule Jadwal | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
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
    /* Styling Form */
    .card-body .form-label { font-size: 1rem; font-weight: 600; color: #444; }
    .card-body .form-control, .card-body .form-select, .card-body input[type="date"] {
      padding: 0.6rem 1rem; border-radius: 8px;
    }
    .choices__inner { min-height: auto !important; padding: 0.4rem 1rem !important; border-radius: 8px; }
    
    #jam-wrapper { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .btn-jam { font-size: 0.9rem; padding: 0.5rem 1rem; border-radius: 6px; }
    
    /* Wrapper Biru Muda */
    .section-penjadwalan {
        background-color: #f0f7ff; 
        border: 1px solid #dbe0e5;
        border-radius: 12px; padding: 25px;
    }
    
    /* Info Jadwal Lama */
    .info-old-schedule {
        background-color: #e3f2fd;
        border-left: 5px solid #2196f3;
        border-radius: 8px;
        padding: 15px 20px;
        margin-bottom: 25px;
    }

    /* Header Dropdown */
    .dropdown-user-profile .dropdown-header { background: transparent; padding: 16px; border-bottom: 1px solid #e9ecef; }
    .dropdown-user-profile .media img { width: 45px; height: 45px; border-radius: 50%; margin-right: 15px; }
    .logout-btn-wrapper { padding: 10px 16px; }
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
              <div class="page-header-title"><h5 class="m-b-10">Reschedule Jadwal</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_pasien.php">Home</a></li>
                <li class="breadcrumb-item"><a href="jadwal_kontrol.php">Jadwal Kontrol</a></li>
                <li class="breadcrumb-item" aria-current="page">Reschedule</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
          <div class="card">
            <div class="card-header bg-primary bg-opacity-10">
              <h5 class="text-primary mb-0"><i class="ti ti-pencil me-2"></i>Formulir Perubahan Jadwal</h5>
            </div>
            <div class="card-body">
              
              <div class="info-old-schedule d-flex align-items-center gap-3">
                  <div class="bg-white p-2 rounded-circle text-primary">
                      <i class="ti ti-calendar-event fs-3"></i>
                  </div>
                  <div>
                      <div class="text-muted small text-uppercase fw-bold">Jadwal Saat Ini</div>
                      <div class="h6 mb-0 text-dark">
                          <?php echo date('d F Y', strtotime($old_tgl)); ?> • <?php echo $old_jam_short; ?>
                      </div>
                      <div class="text-primary small mt-1">
                          <i class="ti ti-stethoscope me-1"></i> drg. <?php echo htmlspecialchars($old_nama_dr); ?>
                      </div>
                  </div>
              </div>

              <form action="API_reschedule_kontrol_pasien.php" method="POST" id="form-kontrol">
                
                <input type="hidden" name="id_kontrol" value="<?php echo $id_kontrol; ?>">
                <input type="hidden" id="exclude_id" value="<?php echo $id_kontrol; ?>">

                <h4 class="mb-3 text-dark"><i class="ti ti-calendar-time me-2"></i>Pilih Waktu Baru</h4>
                <div class="section-penjadwalan">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="tanggal_kontrol" class="form-label">1. Tanggal Baru</label>
                          <input type="date" class="form-control bg-white" id="tanggal_kontrol" name="tanggal_baru" 
                                 min="<?php echo date('Y-m-d'); ?>" 
                                 value="<?php echo $old_tgl; ?>" required>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="id_dokter_filter" class="form-label">2. Pilih Dokter</label>
                          <select class="form-select bg-white" id="id_dokter_filter" name="id_dokter_baru" required>
                            </select>
                          <div id="loading-spinner" class="form-text text-primary mt-2" style="display: none;">
                              <i class="ti ti-loader animate-spin"></i> Mencari jadwal...
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="row">
                      <div class="col-md-12">
                        <div class="mb-3">
                          <label class="form-label">3. Jam Kontrol Baru</label>
                          <div id="jam-wrapper" class="card p-3 border-0 shadow-sm bg-white text-muted">
                              <small>Memuat jam...</small>
                          </div>
                          <input type="hidden" name="jam_baru" id="jam_kontrol_hidden" value="<?php echo $old_jam_short; ?>" required>
                        </div>
                      </div>
                    </div>
                </div>

                <div class="py-2"></div>

                <h4 class="mb-3 text-muted"><i class="ti ti-note me-2"></i>Catatan Tambahan</h4>
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="keluhan" class="form-label">Keluhan / Pesan (Opsional)</label>
                            <textarea class="form-control" id="keluhan" name="keluhan_baru" rows="3" 
                                      placeholder="Contoh: Kawat tusuk pipi..."><?php echo htmlspecialchars($old_keluhan); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="mt-4 text-end">
                  <a href="jadwal_kontrol.php" class="btn btn-light-danger btn-lg me-2">Batal</a>
                  <button type="submit" class="btn btn-primary btn-lg px-4" id="btn-simpan">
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
    const oldDokterId = "<?php echo $old_dokter; ?>";
    const oldJam = "<?php echo $old_jam_short; ?>";
    const excludeId = document.getElementById('exclude_id').value;

    document.addEventListener('DOMContentLoaded', function() {
      
      const elDokterFilter = document.getElementById('id_dokter_filter');
      let choicesDokter;
      
      try { 
          choicesDokter = new Choices(elDokterFilter, { itemSelectText: 'Pilih', searchEnabled: true });
      } catch(e) {}

      const elTanggal = document.getElementById('tanggal_kontrol');
      const elJamWrapper = document.getElementById('jam-wrapper');
      const elJamHidden = document.getElementById('jam_kontrol_hidden');
      const elLoading = document.getElementById('loading-spinner');
      const elBtnSimpan = document.getElementById('btn-simpan');
      let availableSlotsData = [];

      // Trigger Load Awal
      fetchDokter(elTanggal.value, true); 

      async function fetchDokter(tanggal, isFirstLoad = false) {
          if (!tanggal) return;
          
          elJamWrapper.innerHTML = '<span class="text-primary">Mencari jadwal dokter...</span>';
          elLoading.style.display = 'block';
          choicesDokter.disable();

          try {
              const response = await fetch(`API_get_slot_tersedia.php?tanggal=${tanggal}&exclude_id=${excludeId}`);
              const data = await response.json();
              elLoading.style.display = 'none';
              availableSlotsData = data;

              choicesDokter.clearStore();
              
              if (data.length === 0) {
                  elJamWrapper.innerHTML = '<span class="text-danger">Tidak ada dokter tersedia.</span>';
                  choicesDokter.setChoices([{ value: '', label: 'Tidak ada dokter', disabled: true }], 'value', 'label', true);
                  return;
              }

              const dokterMap = new Map();
              data.forEach(slot => { 
                  if (!dokterMap.has(slot.id_dokter)) {
                      dokterMap.set(slot.id_dokter, slot.nama_lengkap);
                  }
              });

              const dokterOptions = [{ value: '', label: '-- Pilih Dokter --', disabled: true }];
              dokterMap.forEach((nama, id) => dokterOptions.push({ value: id, label: nama }));
              
              choicesDokter.setChoices(dokterOptions, 'value', 'label', false);
              choicesDokter.enable();
              
              if (isFirstLoad && oldDokterId) {
                  choicesDokter.setChoiceByValue(oldDokterId.toString());
                  renderJam(oldDokterId, isFirstLoad);
              } else {
                  elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter...</span>';
                  choicesDokter.setChoiceByValue(''); 
              }

          } catch (error) { 
              console.error(error);
              elJamWrapper.innerHTML = '<span class="text-danger">Gagal memuat jadwal.</span>'; 
          }
      }

      function renderJam(selectedDoctorId, isFirstLoad = false) {
          if (!selectedDoctorId) return;
          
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
              
              // Tandai jam lama jika cocok
              if (isFirstLoad && slot.jam === oldJam) {
                  btn.classList.replace('btn-outline-secondary', 'btn-primary'); 
                  elJamHidden.value = slot.jam; 
              }

              btn.addEventListener('click', function() {
                  document.querySelectorAll('.btn-jam').forEach(b => {
                      b.classList.replace('btn-primary', 'btn-outline-secondary');
                  });
                  this.classList.replace('btn-outline-secondary', 'btn-primary');
                  elJamHidden.value = this.dataset.jam;
              });
              elJamWrapper.appendChild(btn);
          });
      }

      elTanggal.addEventListener('change', function() {
          elJamHidden.value = ''; 
          fetchDokter(this.value, false);
      });

      elDokterFilter.addEventListener('change', function() {
          elJamHidden.value = ''; 
          renderJam(this.value, false);
      });

    });
  </script>
</body>
</html>