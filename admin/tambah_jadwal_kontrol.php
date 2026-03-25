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

// (BAGIAN PHP 2: Ambil Data Pasien Behel + DOKTER PEMASANG)
// Kita JOIN ke master_dokter untuk tahu siapa yang dulu memasang
$sql_pasien = "SELECT pb.id_jadwal_behel, p.nama_lengkap, p.no_rm, 
                      pb.id_dokter AS id_dokter_asal, d.nama_lengkap AS nama_dokter_asal
               FROM penjadwalan_behel pb
               JOIN master_pasien p ON pb.id_pasien = p.id_pasien
               JOIN master_dokter d ON pb.id_dokter = d.id_dokter
               WHERE pb.status_pemasangan = 'Selesai' OR pb.status_pemasangan = 'Terjadwal'
               ORDER BY p.nama_lengkap ASC";
$result_pasien = mysqli_query($conn, $sql_pasien);

// Kita simpan data dokter asal ke dalam JSON array agar bisa dibaca JavaScript
$data_pasien_json = [];
$list_pasien_html = ""; // Sekalian kita buat option HTML-nya

while($pasien = mysqli_fetch_assoc($result_pasien)) {
    // Simpan ke array untuk JS
    $data_pasien_json[$pasien['id_jadwal_behel']] = [
        'id_dokter' => $pasien['id_dokter_asal'],
        'nama_dokter' => $pasien['nama_dokter_asal']
    ];
    
    // Buat HTML Option
    $list_pasien_html .= '<option value="'.$pasien['id_jadwal_behel'].'">'.
                         $pasien['no_rm'] . ' - ' . htmlspecialchars($pasien['nama_lengkap']).
                         '</option>';
}
// Encode ke JSON
$json_pasien = json_encode($data_pasien_json);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Tambah Jadwal Kontrol | Klinik Gigi</title>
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
      padding: 0.6rem 1rem; border-radius: 8px;
    }
    .choices__inner { min-height: auto !important; padding: 0.4rem 1rem !important; border-radius: 8px; }
    
    /* Tombol Jam */
    #jam-wrapper { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .btn-jam { font-size: 0.9rem; padding: 0.5rem 1rem; border-radius: 6px; }
    
    /* Wrapper Biru */
    .section-penjadwalan {
        background-color: #f0f7ff; border: 1px solid #dbe0e5;
        border-radius: 12px; padding: 25px;
    }
    
    /* Info Dokter Asal */
    .info-dokter-asal {
        font-size: 0.9rem;
        color: #0d6efd;
        background-color: #e7f1ff;
        padding: 8px 12px;
        border-radius: 6px;
        margin-top: 5px;
        display: none; /* Default hidden */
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
              <div class="page-header-title"><h5 class="m-b-10">Buat Jadwal Kontrol</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="jadwal_kontrol_behel.php">Jadwal Kontrol</a></li>
                <li class="breadcrumb-item" aria-current="page">Buat Jadwal Baru</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
          <div class="card">
            <div class="card-header">
              <h5>Formulir Kontrol Rutin</h5>
            </div>
            <div class="card-body">
              
              <form action="API_tambah_kontrol.php" method="POST" id="form-kontrol">
                
                <h4 class="mb-3 text-muted"><i class="ti ti-user me-2"></i>Pilih Pasien</h4>
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="id_jadwal_behel" class="form-label">Cari Pasien (Yang Sudah Pasang Behel)</label>
                            <select class="form-select" id="id_jadwal_behel" name="id_jadwal_behel" required>
                                <option value="">-- Ketik Nama Pasien / No RM --</option>
                                <?php echo $list_pasien_html; ?>
                            </select>
                            
                            <div id="info-dokter-wrapper" class="info-dokter-asal">
                                <i class="ti ti-info-circle me-1"></i> Dokter Pemasang: <strong id="nama_dokter_asal">-</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="py-2"></div>

                <h4 class="mb-3 text-primary"><i class="ti ti-calendar-time me-2"></i>Waktu Kontrol</h4>
                <div class="section-penjadwalan">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="tanggal_kontrol" class="form-label">1. Tanggal Kontrol</label>
                          <input type="date" class="form-control bg-white" id="tanggal_kontrol" name="tanggal_kontrol" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="id_dokter_filter" class="form-label">2. Pilih Dokter</label>
                          <select class="form-select bg-white" id="id_dokter_filter" name="id_dokter" required disabled>
                            <option value="">-- Pilih Tanggal Dulu --</option>
                          </select>
                          <div id="loading-spinner" class="form-text text-primary mt-2" style="display: none;">
                              <i class="ti ti-loader animate-spin"></i> Mencari jadwal...
                          </div>
                          <div id="warning-dokter" class="form-text text-danger mt-1" style="display: none;">
                              <i class="ti ti-alert-triangle"></i> Dokter pemasang tidak tersedia di tanggal ini.
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="row">
                      <div class="col-md-12">
                        <div class="mb-3">
                          <label class="form-label">3. Jam Kontrol</label>
                          <div id="jam-wrapper" class="card p-3 border-0 shadow-sm bg-white text-muted">
                              <small>Silakan pilih tanggal dan dokter terlebih dahulu...</small>
                          </div>
                          <input type="hidden" name="jam_kontrol" id="jam_kontrol_hidden" required>
                        </div>
                      </div>
                    </div>
                </div>

                <div class="py-2"></div>

                <h4 class="mb-3 text-muted"><i class="ti ti-note me-2"></i>Catatan Tambahan</h4>
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="keluhan" class="form-label">Keluhan Pasien (Opsional)</label>
                            <textarea class="form-control" id="keluhan" name="keluhan" rows="3" placeholder="Contoh: Kawat tusuk pipi, bracket lepas satu, ganti karet warna merah..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="mt-4 text-end">
                  <a href="jadwal_kontrol_behel.php" class="btn btn-light-danger btn-lg me-2">Batal</a>
                  <button type="submit" class="btn btn-primary btn-lg px-4" id="btn-simpan" disabled>
                      <i class="ti ti-device-floppy me-2"></i>Simpan Jadwal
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
    // Data Pasien & Dokter Asal dari PHP
    const dataPasien = <?php echo $json_pasien; ?>;

    document.addEventListener('DOMContentLoaded', function() {
      
      // Init Choices.js
      const elPasien = document.getElementById('id_jadwal_behel');
      const elDokterFilter = document.getElementById('id_dokter_filter');
      let choicesDokter;
      
      try { 
          new Choices(elPasien, { itemSelectText: 'Pilih', searchEnabled: true });
          choicesDokter = new Choices(elDokterFilter, { itemSelectText: 'Pilih', searchEnabled: true });
      } catch(e) {}

      // UI Elements
      const elInfoDokterWrapper = document.getElementById('info-dokter-wrapper');
      const elNamaDokterAsal = document.getElementById('nama_dokter_asal');
      const elWarningDokter = document.getElementById('warning-dokter');
      
      let preferredDoctorId = null;

      // 1. Saat Pasien Dipilih -> Tampilkan Info Dokter Asal
      elPasien.addEventListener('change', function() {
          const idJadwal = this.value;
          
          // Reset Peringatan & Info
          elWarningDokter.style.display = 'none';
          
          if (idJadwal && dataPasien[idJadwal]) {
              const dokterAsal = dataPasien[idJadwal];
              preferredDoctorId = dokterAsal.id_dokter; // Simpan ID dokter asal
              
              elNamaDokterAsal.textContent = dokterAsal.nama_dokter;
              elInfoDokterWrapper.style.display = 'block';
              
              // Jika tanggal sudah dipilih, trigger ulang pencarian dokter
              if (elTanggal.value) {
                  fetchDokter(elTanggal.value);
              }
          } else {
              preferredDoctorId = null;
              elInfoDokterWrapper.style.display = 'none';
          }
      });


      // 2. Logic AJAX Jadwal
      const elTanggal = document.getElementById('tanggal_kontrol');
      const elJamWrapper = document.getElementById('jam-wrapper');
      const elJamHidden = document.getElementById('jam_kontrol_hidden');
      const elLoading = document.getElementById('loading-spinner');
      const elBtnSimpan = document.getElementById('btn-simpan');
      let availableSlotsData = [];

      // Fungsi Fetch Dokter (Dipisah agar bisa dipanggil saat ganti pasien juga)
      async function fetchDokter(tanggal) {
          if (!tanggal) return;
          
          // Reset UI
          elJamHidden.value = ''; elBtnSimpan.disabled = true;
          elJamWrapper.innerHTML = '<span class="text-primary">Mencari jadwal dokter...</span>';
          elLoading.style.display = 'block';
          elWarningDokter.style.display = 'none';
          
          choicesDokter.disable();

          try {
              const response = await fetch(`API_get_slot_tersedia.php?tanggal=${tanggal}`);
              const data = await response.json();
              elLoading.style.display = 'none';
              availableSlotsData = data;

              choicesDokter.clearStore();
              
              if (data.length === 0) {
                  elJamWrapper.innerHTML = '<span class="text-danger">Tidak ada dokter tersedia.</span>';
                  choicesDokter.setChoices([{ value: '', label: 'Tidak ada dokter', disabled: true }], 'value', 'label', true);
                  return;
              }

              // Buat list dokter
              const dokterMap = new Map();
              let isPreferredDoctorAvailable = false;

              data.forEach(slot => { 
                  if (!dokterMap.has(slot.id_dokter)) {
                      dokterMap.set(slot.id_dokter, slot.nama_lengkap);
                  }
                  // Cek apakah dokter asal ada di list ini
                  if (slot.id_dokter == preferredDoctorId) {
                      isPreferredDoctorAvailable = true;
                  }
              });

              const dokterOptions = [{ value: '', label: '-- Pilih Dokter --', disabled: true }];
              dokterMap.forEach((nama, id) => dokterOptions.push({ value: id, label: nama }));
              
              choicesDokter.setChoices(dokterOptions, 'value', 'label', false);
              choicesDokter.enable();
              
              // AUTO SELECT DOKTER ASAL
              if (isPreferredDoctorAvailable && preferredDoctorId) {
                  choicesDokter.setChoiceByValue(preferredDoctorId.toString()); // Pilih otomatis
                  elJamWrapper.innerHTML = '<span class="text-success fw-bold">Dokter asal terpilih! Silakan pilih jam.</span>';
                  // Trigger event change manual agar jam langsung muncul
                  elDokterFilter.dispatchEvent(new Event('change')); 
              } else {
                  // Jika dokter asal tidak ada jadwal
                  if (preferredDoctorId) {
                      elWarningDokter.style.display = 'block'; // Tampilkan pesan warning
                  }
                  elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';
                  // Pilih option default
                  choicesDokter.setChoiceByValue(''); 
              }

          } catch (error) { 
              console.error(error);
              elJamWrapper.innerHTML = '<span class="text-danger">Gagal memuat jadwal.</span>'; 
          }
      }

      // Event: Tanggal Berubah
      elTanggal.addEventListener('change', function() {
          fetchDokter(this.value);
      });

      // Event: Dokter Berubah (Load Jam)
      elDokterFilter.addEventListener('change', function() {
          const selectedDoctorId = this.value;
          elJamHidden.value = ''; elBtnSimpan.disabled = true;
          
          if (!selectedDoctorId) { return; } // Jam wrapper dihandle di fetchDokter
          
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

    });
  </script>
</body>
</html>