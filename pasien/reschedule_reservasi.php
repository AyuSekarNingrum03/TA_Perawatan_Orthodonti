<?php
// (BAGIAN PHP 1: Cek Session & Ambil Data Reservasi Lama)
session_start();

// Pastikan yang login adalah pasien
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php"); 
    exit;
}

require '../koneksi.php';

// Validasi Parameter URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('ID Reservasi tidak ditemukan.'); window.location='dashboard_pasien.php';</script>";
    exit;
}

$id_reservasi = mysqli_real_escape_string($conn, $_GET['id']);
$id_pasien_session = $_SESSION['id_pasien']; // ID Pasien yang sedang login

// --- [FIX 1: AMBIL DATA PROFIL PASIEN LOGIN UNTUK HEADER/SIDEBAR] ---
// Ini agar foto & nama di pojok kanan atas sesuai akun yang login
$q_profil = "SELECT * FROM master_pasien WHERE id_pasien = '$id_pasien_session'";
$r_profil = mysqli_query($conn, $q_profil);
$d_profil = mysqli_fetch_assoc($r_profil);

// Variabel Khusus untuk Tampilan Header/Sidebar (Data Akun Asli)
$akun_nama_lengkap = $d_profil['nama_lengkap'];
$akun_nama_depan   = explode(' ', $akun_nama_lengkap)[0];
$akun_foto         = "../assets/images/user/avatar-1.jpg"; 
$hp_akun_login     = $d_profil['no_hp'];       // No HP asli akun login

// 2. Query Reservasi Lama DENGAN VALIDASI PEMILIK
// Kita tambahkan "AND" untuk memastikan No HP di reservasi SAMA DENGAN No HP akun login
// ATAU Nama Pasien sama dengan Nama Akun Login (untuk cover kasus penulisan)
$query_old = "SELECT * FROM reservasi 
              WHERE id_reservasi = '$id_reservasi' 
              AND (no_hp_pasien = '$hp_akun_login' OR nama_pasien = '$akun_nama_lengkap')";

$result_old = mysqli_query($conn, $query_old);

// 3. Jika tidak ada data yang cocok (berarti Lisa mencoba buka data orang lain)
if (mysqli_num_rows($result_old) == 0) {
    echo "<script>
        alert('Data reservasi tidak ditemukan atau bukan milik Anda!'); 
        window.location='dashboard_pasien.php';
    </script>";
    exit;
}

$data_old = mysqli_fetch_assoc($result_old);

// Siapkan variabel untuk Pre-fill Form (Data Tiket Reservasi)
$old_tanggal = $data_old['tanggal_reservasi'];
$old_jam = date('H:i', strtotime($data_old['jam_reservasi'])); 
$old_id_dokter = $data_old['id_dokter'];
$old_agenda = $data_old['agenda'];

// --- [FIX 2: KEMBALIKAN NAMA VARIABEL AGAR LINE 237 TIDAK ERROR] ---
// Kita pakai nama variable $nama_pasien_db lagi agar HTML di bawah tidak error
$nama_pasien_db = $data_old['nama_pasien']; 
$no_hp_pasien_db = $data_old['no_hp_pasien'];

?>


<!DOCTYPE html>
<html lang="en">
<head>
  <title>Reschedule Janji Temu | Klinik Gigi</title>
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
    /* Style Font Besar (Sama persis dengan halaman reservasi) */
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
  
  <?php include 'sidebar.php'; ?>

  <?php include 'header.php'; ?>
  
  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Reschedule Janji Temu</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_pasien.php">Home</a></li>
                <li class="breadcrumb-item"><a href="reservasi_saya.php">Reservasi</a></li>
                <li class="breadcrumb-item" aria-current="page">Reschedule</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
            <div class="card border-primary"> <div class="card-header bg-light-primary">
                    <h5 class="text-primary mb-0"><i class="ti ti-edit me-2"></i>Form Reschedule Reservasi</h5>
                </div>
                <div class="card-body">
                    <form action="API_update_reservasi.php" method="POST" id="form-reservasi">
                        <input type="hidden" name="id_reservasi" value="<?php echo $id_reservasi; ?>">
                        <input type="hidden" name="id_pasien" value="<?php echo $id_pasien_session; ?>">

                        <input type="hidden" id="old_id_dokter" value="<?php echo $old_id_dokter; ?>">
                        <input type="hidden" id="old_jam" value="<?php echo $old_jam; ?>">

                        <div class="row">
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_reservasi" class="form-label">1. Pilih Tanggal Baru</label>
                                    <input type="date" class="form-control" id="tanggal_reservasi" name="tanggal_reservasi" required 
                                           min="<?php echo date('Y-m-d'); ?>" 
                                           value="<?php echo $old_tanggal; ?>"> </div>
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
                                    <input type="hidden" name="jam_reservasi" id="jam_reservasi_hidden" value="<?php echo $old_jam; ?>" required>
                                    <input type="hidden" name="id_dokter" id="id_dokter_hidden" value="<?php echo $old_id_dokter; ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama_pasien" class="form-label">4. Nama Pasien</label>
                                    <input type="text" class="form-control bg-light" id="nama_pasien" name="nama_pasien" 
                                          value="<?php echo $akun_nama_lengkap; ?>" readonly>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="no_hp_pasien" class="form-label">5. No HP Pasien</label>
                                    <input type="number" class="form-control bg-light" id="no_hp_pasien" name="no_hp_pasien" 
                                          value="<?php echo $hp_akun_login; ?>" readonly>
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label for="agenda" class="form-label">6. Agenda / Keluhan (Update)</label>
                                    <textarea class="form-control" id="agenda" name="agenda" rows="3" required><?php echo $old_agenda; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 text-end">
                            <a href="dashboard_pasien.php" class="btn btn-danger">Batal</a>
                            <button type="submit" class="btn btn-primary" id="btn-simpan">Simpan Perubahan</button>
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
      
      const elAgenda = document.getElementById('agenda');
      const elJamHidden = document.getElementById('jam_reservasi_hidden');
      const elDokterHidden = document.getElementById('id_dokter_hidden');
      const elLoading = document.getElementById('loading-spinner');
      const elBtnSimpan = document.getElementById('btn-simpan');
      
      // Data Lama untuk Pre-select
      const oldIdDokter = document.getElementById('old_id_dokter').value;
      const oldJam = document.getElementById('old_jam').value; // Format H:i
      
      let choicesDokter;
      try {
        choicesDokter = new Choices(elDokterFilter, { itemSelectText: 'Pilih', allowHTML: true });
      } catch(e) { console.error("Gagal memuat library Choices.js.", e); return; }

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
          return `${h}:${m}`;
      }
      
      // === TRIGGER LOAD AWAL ===
      // Langsung load slots berdasarkan tanggal lama yang sudah terisi di value input
      fetchSlots(true); // true = mode inisialisasi awal

      // === Event Listeners ===
      elTanggal.addEventListener('change', () => fetchSlots(false));
      elDokterFilter.addEventListener('change', filterJamButtons);

      elJamWrapper.addEventListener('click', function(e) {
        const btnAktif = e.target.closest('.btn-jam:not(:disabled)');
        if (btnAktif) {
          elJamWrapper.querySelectorAll('.btn-jam').forEach(btn => btn.classList.replace('btn-primary', 'btn-outline-secondary'));
          btnAktif.classList.replace('btn-outline-secondary', 'btn-primary');
          
          elJamHidden.value = btnAktif.dataset.jam;
          elDokterHidden.value = btnAktif.dataset.dokterId; 
          
          elBtnSimpan.disabled = false;
        }
      });
      
      // === FUNGSI: Ambil data slot dari API ===
      async function fetchSlots(isInitialLoad) {
        const tanggal = elTanggal.value;
        if (!tanggal) return;

        // Jangan reset total form jika initial load (agar tidak menghapus data lama sebelum di-render)
        if(!isInitialLoad) {
            resetFormLanjutan();
        }
        
        elLoading.style.display = 'block';
        if(!isInitialLoad) elJamWrapper.innerHTML = '<span class="text-primary">Mencari jadwal dokter...</span>';

        try {
          const response = await fetch(`API_get_slot_tersedia.php?tanggal=${tanggal}`);
          if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
          
          const data = await response.json();
          elLoading.style.display = 'none';

          if (data.error) throw new Error(data.error);
          
          availableSlotsData = data; 

          // === KHUSUS MODE EDIT: Masukkan Data Lama ke Slots jika tanggal sama ===
          // Jika user sedang mengedit tanggal yang sama dengan reservasi awal, 
          // maka JAM LAMA dia harus dianggap "Tersedia" (karena slot itu memang miliknya).
          // API_get_slot_tersedia.php biasanya hanya return slot kosong.
          // Jadi kita perlu manual inject slot lama ke array availableSlotsData agar muncul tombolnya.
          
          // Cek apakah tanggal di input == tanggal reservasi asli dari DB?
          // (Anda bisa menambahkan logic ini jika perlu. Untuk simplifikasi, kita asumsikan API sudah pintar atau kita inject manual)
          // INJECT MANUAL:
          if (isInitialLoad && oldIdDokter && oldJam) {
              // Cek apakah slot lama sudah ada di data API (biasanya tidak ada karena booked)
              const exist = availableSlotsData.find(s => s.id_dokter == oldIdDokter && s.jam == oldJam);
              if (!exist) {
                  // Push slot lama kita agar muncul sebagai tombol
                  // Kita butuh nama dokter lama, tapi API mungkin tidak return jika tidak ada slot lain.
                  // Solusi: Kita cari nama dokter dari data lain atau biarkan logic berjalan.
                  // Agar aman, kita fetch ulang semua dokter dulu atau inject dummy name.
                  // Simplifikasi: Kita anggap API mengembalikan semua dokter yang praktek hari itu.
                  
                  // TAPI, nama dokter diperlukan untuk dropdown.
                  // Jika API return setidaknya 1 slot dokter tsb, kita aman.
                  // Jika dokter full booked, API return kosong untuk dokter itu.
                  // Kita perlu inject:
                  availableSlotsData.push({
                      id_dokter: oldIdDokter,
                      nama_lengkap: "Dokter Pilihan Sebelumnya", // Fallback name, idealnya dari PHP
                      jam: oldJam
                  });
              }
          }

          if (data.length === 0 && !isInitialLoad) {
            elJamWrapper.innerHTML = '<span class="text-danger">Tidak ada jadwal dokter tersedia di tanggal ini.</span>';
            choicesDokter.clearStore();
            choicesDokter.disable(); 
            return;
          }

          // Render Dropdown Dokter
          const dokterMap = new Map();
          availableSlotsData.forEach(slot => {
            if (!dokterMap.has(slot.id_dokter)) {
              dokterMap.set(slot.id_dokter, slot.nama_lengkap);
            }
          });
          
          const dokterChoices = [{ value: '', label: '-- Pilih Dokter --', selected: true, disabled: true }];
          dokterMap.forEach((nama, id) => {
            // Jika initial load, tandai dokter lama sebagai selected
            const isSelected = (isInitialLoad && id == oldIdDokter);
            dokterChoices.push({ value: id, label: nama, selected: isSelected });
          });
          
          choicesDokter.clearStore();
          choicesDokter.setChoices(dokterChoices, 'value', 'label', false);
          choicesDokter.enable(); 

          // Trigger render tombol jam
          if (isInitialLoad) {
               // Set value dropdown secara manual agar event change bisa dipanggil
               choicesDokter.setChoiceByValue(oldIdDokter);
               filterJamButtons(true); // Panggil filter dengan flag initial
          } else {
               elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';
          }

        } catch (error) {
          elLoading.style.display = 'none';
          elJamWrapper.innerHTML = `<span class="text-danger">Gagal mengambil jadwal: ${error.message}</span>`;
          console.error("Fetch error:", error);
          choicesDokter.disable(); 
        }
      }

      // === FUNGSI: Tampilkan tombol jam ===
      function populateJamButtons(slots, isInitialLoad) {
        elJamWrapper.innerHTML = ''; 
        if (slots.length === 0) {
            elJamWrapper.innerHTML = '<span class="text-muted">Tidak ada jam tersedia untuk dokter ini.</span>';
            return;
        }
        
        const selectedDate = elTanggal.value;
        const isToday = (selectedDate === getTodayString());
        const currentTimeStr = isToday ? getCurrentTimeString() : null; 
        
        slots.sort((a, b) => a.jam.localeCompare(b.jam));

        slots.forEach(slot => {
            const btn = document.createElement('button');
            btn.type = 'button';
            // Logic Style: Jika ini jam lama (saat initial load), warnai Primary
            const isOldSlot = (isInitialLoad && slot.jam == oldJam && slot.id_dokter == oldIdDokter);
            
            btn.className = isOldSlot ? 'btn btn-primary btn-jam' : 'btn btn-outline-secondary btn-jam';
            
            btn.dataset.jam = slot.jam;
            btn.textContent = slot.jam;
            btn.dataset.dokterId = slot.id_dokter;
            
            // Validasi waktu lampau (kecuali slot lama kita sendiri, biarkan aktif agar bisa disimpan ulang tanpa ubah jam)
            if (isToday && slot.jam < currentTimeStr && !isOldSlot) {
                btn.disabled = true;
                btn.title = "Jam ini telah berlalu";
            } 
            
            elJamWrapper.appendChild(btn);
        });
      }
      
      // === FUNGSI: Filter tombol jam ===
      function filterJamButtons(isInitialLoad = false) {
        const selectedDoctorId = elDokterFilter.value;
        
        if (!isInitialLoad) {
             elJamHidden.value = ''; // Reset jam jika user ganti dokter manual
             elBtnSimpan.disabled = true;
        }

        if (selectedDoctorId) {
          const slotsToShow = availableSlotsData.filter(slot => slot.id_dokter == selectedDoctorId);
          populateJamButtons(slotsToShow, isInitialLoad);
        } else {
          elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';
        }
      }

      function resetFormLanjutan() {
        elJamHidden.value = '';
        elDokterHidden.value = '';
        elJamWrapper.querySelectorAll('.btn-jam').forEach(btn => btn.classList.replace('btn-primary', 'btn-outline-secondary'));
        elBtnSimpan.disabled = true;
      }
      
    });
  </script>
</body>
</html>