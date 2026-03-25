<?php
// (BAGIAN PHP: Cek Session & Ambil Data)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

$id_reservasi = $_GET['id'] ?? null;
if (!$id_reservasi) {
    header("Location: reservasi_pasien.php?status=error_id_kosong");
    exit;
}

// Ambil data reservasi beserta nama dokternya
$sql_get = "SELECT r.*, d.nama_lengkap AS nama_dokter 
            FROM reservasi r
            JOIN master_dokter d ON r.id_dokter = d.id_dokter
            WHERE r.id_reservasi = ?";
$stmt_get = mysqli_prepare($conn, $sql_get);
mysqli_stmt_bind_param($stmt_get, "i", $id_reservasi);
mysqli_stmt_execute($stmt_get);
$result = mysqli_stmt_get_result($stmt_get);
$reservasi = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt_get);

if (!$reservasi) {
    header("Location: reservasi_pasien.php?status=error_data_tidak_ditemukan");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Edit Reservasi | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  <link rel="stylesheet" href="../assets/css/plugins/choices.min.css">
  
  <style>
    .card-body .form-label { font-size: 1.1rem; font-weight: 500; }
    .card-body .form-control, .card-body .form-select,
    .card-body input[type="date"] {
      font-size: 1.1rem; padding: 0.75rem 1rem; height: auto;
    }
    .choices__inner, .choices__input {
      font-size: 1.1rem !important; padding: 0.5rem 1rem !important; min-height: auto !important;
    }
    .choices[data-type*="select-one"]::after { height: 10px; width: 10px; border-width: 2px; margin-top: -6px; }

    #jam-wrapper { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .btn-jam { font-size: 1rem; padding: 0.75rem 1rem; }
    .info-jadwal { font-size: 1.1rem; font-weight: 500; }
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
              <div class="page-header-title"><h5 class="m-b-10">Edit Reservasi</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="reservasi_pasien.php">Daftar Reservasi</a></li>
                <li class="breadcrumb-item" aria-current="page">Edit Reservasi</li>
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
                    <p class="mb-2"><strong>Pasien:</strong><br>
                        <span class="info-jadwal"><?php echo htmlspecialchars($reservasi['nama_pasien']); ?></span></p>
                    <p class="mb-2"><strong>Dokter:</strong><br>
                        <span class="info-jadwal"><?php echo htmlspecialchars($reservasi['nama_dokter']); ?></span></p>
                    <p class="mb-2"><strong>Tanggal:</strong><br>
                        <span class="info-jadwal"><?php echo date('d M Y', strtotime($reservasi['tanggal_reservasi'])); ?></span></p>
                    <p class="mb-2"><strong>Jam:</strong><br>
                        <span class="info-jadwal"><?php echo date('H:i', strtotime($reservasi['jam_reservasi'])); ?></span></p>
                    <p class="mb-0"><strong>Status:</strong><br>
                        <span class="info-jadwal text-primary"><?php echo htmlspecialchars($reservasi['status_reservasi']); ?></span></p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header"><h5>Batalkan Reservasi</h5></div>
                <div class="card-body">
                    <?php if ($reservasi['status_reservasi'] != 'Dibatalkan'): ?>
                        <p>Gunakan tombol ini jika pasien membatalkan janji.</p>
                        <form action="API_batal_reservasi.php" method="POST" onsubmit="return confirm('Anda yakin ingin membatalkan reservasi ini?');">
                            <input type="hidden" name="id_reservasi" value="<?php echo $reservasi['id_reservasi']; ?>">
                            <div class="d-grid">
                                <button type="submit" class="btn btn-danger">Batalkan Reservasi Ini</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="text-danger">Reservasi ini sudah dibatalkan.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header"><h5>Formulir Reschedule & Edit Data</h5></div>
                <div class="card-body">
                    <form action="API_update_reservasi.php" method="POST" id="form-reservasi">
                        <input type="hidden" name="id_reservasi" value="<?php echo $reservasi['id_reservasi']; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_reservasi" class="form-label">1. Pilih Tanggal Baru</label>
                                    <input type="date" class="form-control" id="tanggal_reservasi" name="tanggal_reservasi" required 
                                           min="<?php echo date('Y-m-d'); ?>"
                                           value="<?php echo $reservasi['tanggal_reservasi']; ?>">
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
                                    <label class="form-label">3. Pilih Jam Baru</label>
                                    <div id="jam-wrapper" class="card p-3 bg-light-secondary text-muted">
                                        Silakan pilih tanggal dan dokter terlebih dahulu...
                                    </div>
                                    <input type="hidden" name="jam_reservasi" id="jam_reservasi_hidden" value="<?php echo date('H:i', strtotime($reservasi['jam_reservasi'])); ?>" required>
                                    <input type="hidden" name="id_dokter" id="id_dokter_hidden" value="<?php echo $reservasi['id_dokter']; ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama_pasien" class="form-label">4. Nama Pasien</label>
                                    <input type="text" class="form-control" 
                                           id="nama_pasien" 
                                           name="nama_pasien" 
                                           placeholder="Masukkan nama pasien..." required
                                           value="<?php echo htmlspecialchars($reservasi['nama_pasien']); ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="no_hp_pasien" class="form-label">5. No HP Pasien</label>
                                    <input type="text" class="form-control" 
                                           id="no_hp_pasien" 
                                           name="no_hp_pasien" 
                                           placeholder="Nomor HP..." required
                                           value="<?php echo htmlspecialchars($reservasi['no_hp_pasien']); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label for="agenda" class="form-label">6. Agenda / Keluhan</label>
                                    <textarea class="form-control" 
                                              id="agenda" 
                                              name="agenda" 
                                              rows="3" 
                                              placeholder="Contoh: Konsultasi Behel, Kontrol Bulanan" 
                                              required><?php echo htmlspecialchars($reservasi['agenda']); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 text-end">
                            <a href="reservasi_pasien.php" class="btn btn-secondary">Kembali</a>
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
      
      // Data Default PHP (Jam diformat H:i)
      const defaultDokterId = "<?php echo $reservasi['id_dokter']; ?>";
      const defaultJam = "<?php echo date('H:i', strtotime($reservasi['jam_reservasi'])); ?>";

      const elTanggal = document.getElementById('tanggal_reservasi');
      const elDokterFilter = document.getElementById('id_dokter_filter');
      const elJamWrapper = document.getElementById('jam-wrapper');
      
      const elJamHidden = document.getElementById('jam_reservasi_hidden');
      const elDokterHidden = document.getElementById('id_dokter_hidden');
      const elLoading = document.getElementById('loading-spinner');
      const elBtnSimpan = document.getElementById('btn-simpan');
      
      let choicesDokter;
      try {
        choicesDokter = new Choices(elDokterFilter, { itemSelectText: 'Pilih', allowHTML: true });
      } catch(e) { console.error("Gagal memuat library Choices.js.", e); }

      let availableSlotsData = []; 

      // === INIT (Jalankan saat load) ===
      fetchSlots(true); 

      // === EVENT LISTENERS ===
      elTanggal.addEventListener('change', () => fetchSlots(false));
      elDokterFilter.addEventListener('change', () => filterJamButtons(false));

      elJamWrapper.addEventListener('click', function(e) {
        const btnAktif = e.target.closest('.btn-jam:not(:disabled)');
        if (btnAktif) {
          // Reset warna tombol lain
          elJamWrapper.querySelectorAll('.btn-jam').forEach(btn => btn.classList.replace('btn-primary', 'btn-outline-secondary'));
          // Set aktif tombol ini
          btnAktif.classList.replace('btn-outline-secondary', 'btn-primary');
          
          elJamHidden.value = btnAktif.dataset.jam;
          elDokterHidden.value = btnAktif.dataset.dokterId; 
          elBtnSimpan.disabled = false;
        }
      });
      
      // === FUNGSI FETCH SLOT ===
      async function fetchSlots(isInit = false) {
        const tanggal = elTanggal.value;
        if (!tanggal) return;

        resetFormUI(); 
        elLoading.style.display = 'block';

        try {
          const response = await fetch(`API_get_slot_tersedia.php?tanggal=${tanggal}`);
          const data = await response.json();
          elLoading.style.display = 'none';

          if (data.error) throw new Error(data.error);
          availableSlotsData = data; 

          const dokterMap = new Map();
          data.forEach(slot => {
            if (!dokterMap.has(slot.id_dokter)) {
              dokterMap.set(slot.id_dokter, slot.nama_lengkap);
            }
          });

          // Isi Dropdown Dokter
          const dokterChoices = [{ value: '', label: '-- Pilih Dokter --', selected: true, disabled: true }];
          dokterMap.forEach((nama, id) => {
            const isSelected = (isInit && id == defaultDokterId);
            dokterChoices.push({ value: id, label: nama, selected: isSelected });
          });
          
          choicesDokter.clearStore();
          choicesDokter.setChoices(dokterChoices, 'value', 'label', false);
          
          // Jika Init, pilih dokter default & trigger jam
          if (isInit && defaultDokterId) {
              choicesDokter.setChoiceByValue(defaultDokterId);
              filterJamButtons(true); 
          } else {
              elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';
              choicesDokter.enable();
          }

        } catch (error) {
          elLoading.style.display = 'none';
          elJamWrapper.innerHTML = `<span class="text-danger">Gagal mengambil jadwal: ${error.message}</span>`;
          console.error("Fetch error:", error);
        }
      }

      // === FUNGSI FILTER JAM ===
      function filterJamButtons(isInit = false) {
        const selectedDoctorId = elDokterFilter.value;
        elJamWrapper.innerHTML = ''; 

        if (selectedDoctorId) {
          let slotsToShow = availableSlotsData.filter(slot => slot.id_dokter == selectedDoctorId);
          
          // Jika Init, pastikan jam lama (defaultJam) muncul meskipun tidak ada di API (karena slot sudah diambil)
          // Bandingkan dengan format H:i (5 karakter)
          if (isInit && defaultJam) {
             const exists = slotsToShow.find(s => s.jam.substring(0, 5) === defaultJam);
             if (!exists) {
                 slotsToShow.push({ jam: defaultJam, id_dokter: defaultDokterId });
             }
          }

          slotsToShow.sort((a, b) => a.jam.localeCompare(b.jam));

          if (slotsToShow.length === 0) {
             elJamWrapper.innerHTML = '<span class="text-danger">Tidak ada jadwal tersedia.</span>';
             return;
          }

          slotsToShow.forEach(slot => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-outline-secondary btn-jam';
            
            // Format jam jadi H:i (13:00)
            const jamFormatted = slot.jam.substring(0, 5);

            // Jika Init dan jamnya sama, set aktif
            if (isInit && jamFormatted == defaultJam) {
                btn.className = 'btn btn-primary btn-jam';
                elJamHidden.value = jamFormatted;
                elDokterHidden.value = defaultDokterId;
            }

            btn.dataset.jam = jamFormatted;
            btn.textContent = jamFormatted; // Tampilan bersih
            btn.dataset.dokterId = slot.id_dokter;
            
            // Style tambahan biar lebar
            btn.style.width = "100%";
            btn.style.marginBottom = "5px";

            elJamWrapper.appendChild(btn);
          });
          
        } else {
          elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';
        }
      }

      function resetFormUI() {
        elJamWrapper.innerHTML = '<span class="text-muted">Loading...</span>';
      }

    });
  </script>
</body>
</html>