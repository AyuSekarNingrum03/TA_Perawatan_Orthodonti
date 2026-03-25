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

// (BAGIAN PHP 2: Dihapus - Tidak perlu ambil master pasien)
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Tambah Reservasi Baru | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  <link rel="stylesheet" href="../assets/css/plugins/choices.min.css">
  
  <style>
    /* Style Font Besar */
    .card-body .form-label { font-size: 1.1rem; font-weight: 500; }
    .card-body .form-control, .card-body .form-select,
    .card-body input[type="date"] {
      font-size: 1.1rem; padding: 0.75rem 1rem; height: auto;
    }
    .choices__inner, .choices__input {
      font-size: 1.1rem !important; padding: 0.5rem 1rem !important; min-height: auto !important;
    }
    .choices[data-type*="select-one"]::after { height: 10px; width: 10px; border-width: 2px; margin-top: -6px; }
    
    /* Style untuk Tombol Jam */
    #jam-wrapper { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .btn-jam { font-size: 1rem; padding: 0.75rem 1rem; }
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
              <div class="page-header-title"><h5 class="m-b-10">Tambah Reservasi Baru</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="reservasi_pasien.php">Daftar Reservasi</a></li>
                <li class="breadcrumb-item" aria-current="page">Tambah Reservasi</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header"><h5>Formulir Reservasi Janji Temu (Dinamis)</h5></div>
                <div class="card-body">
                    <form action="API_tambah_reservasi.php" method="POST" id="form-reservasi">
                        <div class="row">
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_reservasi" class="form-label">1. Pilih Tanggal</label>
                                    <input type="date" class="form-control" id="tanggal_reservasi" name="tanggal_reservasi" required 
                                           min="<?php echo date('Y-m-d'); ?>" 
                                           value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="id_dokter_filter" class="form-label">2. Pilih Dokter</label>
                                    <select class="form-select" id="id_dokter_filter">
                                        <option value="" selected>-- Pilih Dokter --</option>
                                    </select>
                                    <div id="loading-spinner" class="form-text text-muted" style="display: none;">
                                        Mencari jadwal...
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">3. Pilih Jam Tersedia</label>
                                    <div id="jam-wrapper" class="card p-3 bg-light-secondary text-muted">
                                        Silakan pilih tanggal dan dokter terlebih dahulu...
                                    </div>
                                    <input type="hidden" name="jam_reservasi" id="jam_reservasi_hidden" required>
                                    <input type="hidden" name="id_dokter" id="id_dokter_hidden" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama_pasien" class="form-label">4. Nama Pasien</label>
                                    <input type="text" class="form-control" id="nama_pasien" name="nama_pasien" 
                                           placeholder="Masukkan nama pasien..." required disabled>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="no_hp_pasien" class="form-label">5. No HP Pasien</label>
                                    <input type="number" class="form-control" id="no_hp_pasien" name="no_hp_pasien" 
                                           placeholder="Contoh: 08123456789" required disabled>
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label for="agenda" class="form-label">6. Agenda / Keluhan</label>
                                    <textarea class="form-control" id="agenda" name="agenda" rows="3" 
                                              placeholder="Contoh: Konsultasi Behel, Kontrol Bulanan" required disabled></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 text-end">
                            <a href="reservasi_pasien.php" class="btn btn-danger">Batal</a>
                            <button type="submit" class="btn btn-primary" id="btn-simpan" disabled>Simpan Reservasi</button>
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
    document.addEventListener('DOMContentLoaded', function() {
      
      // === Inisialisasi Elemen ===
      const elTanggal = document.getElementById('tanggal_reservasi');
      const elDokterFilter = document.getElementById('id_dokter_filter');
      const elJamWrapper = document.getElementById('jam-wrapper');
      
      // [PERBAIKAN] Elemen pasien, no_hp, & agenda
      const elNamaPasien = document.getElementById('nama_pasien');
      const elNoHpPasien = document.getElementById('no_hp_pasien'); // Element baru
      const elAgenda = document.getElementById('agenda');
      
      const elJamHidden = document.getElementById('jam_reservasi_hidden');
      const elDokterHidden = document.getElementById('id_dokter_hidden');
      const elLoading = document.getElementById('loading-spinner');
      const elBtnSimpan = document.getElementById('btn-simpan');
      
      let choicesDokter;
      try {
        choicesDokter = new Choices(elDokterFilter, { itemSelectText: 'Pilih', allowHTML: true });
      } catch(e) {
        console.error("Gagal memuat library Choices.js.", e);
        return; 
      }

      let availableSlotsData = []; 

      // === [FUNGSI HELPER] ===
      function getTodayString() {
          const today = new Date();
          const y = today.getFullYear();
          const m = String(today.getMonth() + 1).padStart(2, '0');
          const d = String(today.getDate()).padStart(2, '0');
          return `${y}-${m}-${d}`;
      }

      function getCurrentTimeString() {
          const today = new Date();
          const h = String(today.getHours()).padStart(2, '0');
          const m = String(today.getMinutes()).padStart(2, '0');
          return `${h}:${m}`; // Format "HH:MM"
      }
      // ============================
      
      // [PERBAIKAN] Panggil resetFormTotal di awal untuk men-disable
      resetFormTotal();
      fetchSlots();

      // === 1. Event Listener: TANGGAL BERUBAH ===
      elTanggal.addEventListener('change', fetchSlots);

      // === 2. Event Listener: DOKTER FILTER BERUBAH ===
      elDokterFilter.addEventListener('change', filterJamButtons);

      // === 3. Event Listener: KLIK TOMBOL JAM ===
      elJamWrapper.addEventListener('click', function(e) {
        const btnAktif = e.target.closest('.btn-jam:not(:disabled)');
        if (btnAktif) {
          elJamWrapper.querySelectorAll('.btn-jam').forEach(btn => btn.classList.replace('btn-primary', 'btn-outline-secondary'));
          btnAktif.classList.replace('btn-outline-secondary', 'btn-primary');
          
          elJamHidden.value = btnAktif.dataset.jam;
          elDokterHidden.value = btnAktif.dataset.dokterId; 
          
          // [PERBAIKAN] Aktifkan form terakhir termasuk No HP
          elNamaPasien.disabled = false;
          elNoHpPasien.disabled = false; // Enable No HP
          elAgenda.disabled = false;
          elBtnSimpan.disabled = false;
        }
      });
      
      // === FUNGSI: Ambil data slot dari API ===
      async function fetchSlots() {
        const tanggal = elTanggal.value;
        if (!tanggal) return;

        resetFormTotal(); 
        elLoading.style.display = 'block';
        elJamWrapper.innerHTML = '<span class="text-primary">Mencari jadwal dokter...</span>';

        try {
          const response = await fetch(`API_get_slot_tersedia.php?tanggal=${tanggal}`);
          if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
          
          const data = await response.json();
          elLoading.style.display = 'none';

          if (data.error) throw new Error(data.error);
          
          availableSlotsData = data; 

          if (data.length === 0) {
            elJamWrapper.innerHTML = '<span class="text-danger">Tidak ada jadwal dokter tersedia di tanggal ini.</span>';
            choicesDokter.clearStore();
            choicesDokter.setChoices([{ value: '', label: 'Tidak ada dokter', disabled: true }], 'value', 'label', true);
            choicesDokter.disable(); 
            return;
          }

          const dokterMap = new Map();
          data.forEach(slot => {
            if (!dokterMap.has(slot.id_dokter)) {
              dokterMap.set(slot.id_dokter, slot.nama_lengkap);
            }
          });
          
          const dokterChoices = [{ value: '', label: '-- Pilih Dokter --', selected: true, disabled: true }];
          dokterMap.forEach((nama, id) => {
            dokterChoices.push({ value: id, label: nama });
          });
          
          choicesDokter.clearStore();
          choicesDokter.setChoices(dokterChoices, 'value', 'label', false);
          choicesDokter.enable(); 

          elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';

        } catch (error) {
          elLoading.style.display = 'none';
          elJamWrapper.innerHTML = `<span class="text-danger">Gagal mengambil jadwal: ${error.message}</span>`;
          console.error("Fetch error:", error);
          choicesDokter.disable(); 
        }
      }

      // === FUNGSI: Tampilkan tombol jam ===
      function populateJamButtons(slots) {
        elJamWrapper.innerHTML = ''; 
        if (slots.length === 0) {
            elJamWrapper.innerHTML = '<span class="text-muted">Tidak ada jam tersedia untuk dokter ini.</span>';
            return;
        }
        
        const selectedDate = elTanggal.value;
        const isToday = (selectedDate === getTodayString());
        const currentTimeStr = isToday ? getCurrentTimeString() : null; 
        
        let availableButtonCount = 0;

        slots.sort((a, b) => a.jam.localeCompare(b.jam));

        slots.forEach(slot => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-outline-secondary btn-jam';
            btn.dataset.jam = slot.jam;
            btn.textContent = slot.jam;
            btn.dataset.dokterId = slot.id_dokter;
            
            if (isToday && slot.jam < currentTimeStr) {
                btn.disabled = true;
                btn.title = "Jam ini telah berlalu";
            } else {
                availableButtonCount++;
            }
            
            elJamWrapper.appendChild(btn);
        });

        if (slots.length > 0 && availableButtonCount === 0) {
            elJamWrapper.innerHTML = '<span class="text-danger">Semua jam praktik untuk dokter ini di tanggal ini telah berlalu.</span>';
        }
      }
      
      // === FUNGSI: Filter tombol jam ===
      function filterJamButtons() {
        const selectedDoctorId = elDokterFilter.value;
        resetFormLanjutan(); 

        if (selectedDoctorId) {
          const slotsToShow = availableSlotsData.filter(slot => slot.id_dokter == selectedDoctorId);
          populateJamButtons(slotsToShow);
        } else {
          elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';
        }
      }

      // === FUNGSI: Reset form bagian bawah ===
      function resetFormLanjutan() {
        elJamHidden.value = '';
        elDokterHidden.value = '';
        elJamWrapper.querySelectorAll('.btn-jam').forEach(btn => btn.classList.replace('btn-primary', 'btn-outline-secondary'));
        
        // [PERBAIKAN] Nonaktifkan kembali form terakhir
        elNamaPasien.disabled = true;
        elNamaPasien.value = '';
        elNoHpPasien.disabled = true; // Disable No HP
        elNoHpPasien.value = '';      // Reset Value No HP
        elAgenda.disabled = true;
        elAgenda.value = '';
        elBtnSimpan.disabled = true;
      }
      
      // === FUNGSI: Reset total form ===
      function resetFormTotal() {
        resetFormLanjutan(); 
        
        elJamWrapper.innerHTML = '<span class="text-muted">Pilih tanggal terlebih dahulu...</span>';
        
        if (choicesDokter) {
            choicesDokter.disable(); 
            choicesDokter.clearStore();
            choicesDokter.setChoices([{ value: '', label: 'Pilih tanggal dulu', disabled: true, selected: true }], 'value', 'label', true);
        }
      }

    });
  </script>
</body>
</html>