<?php
// (BAGIAN PHP 1: Cek Session & Validasi Akses)
session_start();
require '../koneksi.php';

// Pastikan yang login adalah pasien
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

$id_pasien = $_SESSION['id_pasien'];

// --- [SECURITY CHECK: CEK TUNGGAKAN] ---
// Ini untuk mencegah pasien yang bandel (belum bayar & belum janji) mengakses halaman via URL langsung
$tanggal_hari_ini = date('Y-m-d');
$sudah_janji_tunai = isset($_SESSION['janji_bayar_tunai']) && $_SESSION['janji_bayar_tunai'] === true;

if (!$sudah_janji_tunai) {
    // Cek Database apakah ada tunggakan yang sudah jatuh tempo
    $q_cek_tunggakan = "SELECT t.id_tagihan FROM tagihan_behel t
                        JOIN penjadwalan_behel p ON t.id_jadwal_behel = p.id_jadwal_behel
                        WHERE p.id_pasien = '$id_pasien' 
                        AND t.status_tagihan = 'Belum Lunas' 
                        AND t.tgl_jatuh_tempo < '$tanggal_hari_ini'";
    
    $r_cek = mysqli_query($conn, $q_cek_tunggakan);
    
    if (mysqli_num_rows($r_cek) > 0) {
        // ADA TUNGGAKAN & BELUM JANJI -> TENDANG KEMBALI KE DASHBOARD
        echo "<script>
                alert('Maaf, Anda memiliki tagihan yang belum lunas. Silakan selesaikan pembayaran atau konfirmasi bayar tunai di Dashboard.');
                window.location.href = 'dashboard_pasien.php';
              </script>";
        exit;
    }
}
// --- [END SECURITY CHECK] ---


// (BAGIAN PHP 2: Ambil Data Pasien & Dokter Pemasang)
// PERBAIKAN: Menghapus 'p.foto_pasien' dari query agar tidak error
$query_info = "SELECT p.nama_lengkap, 
                      pb.id_dokter AS id_dokter_asal, d.nama_lengkap AS nama_dokter_asal
               FROM master_pasien p
               LEFT JOIN penjadwalan_behel pb ON p.id_pasien = pb.id_pasien 
                    AND (pb.status_pemasangan = 'Selesai' OR pb.status_pemasangan = 'Terjadwal')
               LEFT JOIN master_dokter d ON pb.id_dokter = d.id_dokter
               WHERE p.id_pasien = '$id_pasien'
               LIMIT 1";

$result_info = mysqli_query($conn, $query_info);
$user_data = mysqli_fetch_assoc($result_info);

// Variabel untuk Header
$nama_pasien_display = $user_data['nama_lengkap'];
// Nama depan untuk header
$nama_depan = explode(' ', $nama_pasien_display)[0];

// PERBAIKAN: Gunakan avatar default saja
$foto_profil = "../assets/images/user/avatar-1.jpg"; 

// Variabel untuk Auto-Select Dokter
$id_dokter_asal = $user_data['id_dokter_asal'] ?? ''; 
$nama_dokter_asal = $user_data['nama_dokter_asal'] ?? '-';
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <title>Tambah Jadwal Kontrol | Klinik Gigi</title>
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
        font-size: 0.95rem;
        color: #0d6efd;
        background-color: #e7f1ff;
        padding: 10px 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        border: 1px solid #b6d4fe;
        display: flex;
        align-items: center;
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
              <div class="page-header-title"><h5 class="m-b-10">Jadwal Kontrol Behel</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_pasien.php">Home</a></li>
                <li class="breadcrumb-item"><a href="jadwal_kontrol.php">Jadwal Kontrol</a></li>
                <li class="breadcrumb-item" aria-current="page">Buat Baru</li>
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
              
              <form action="API_tambah_kontrol_pasien.php" method="POST" id="form-kontrol">
                
                <input type="hidden" name="id_pasien" value="<?php echo $id_pasien; ?>">
                <input type="hidden" name="agenda" value="Kontrol Behel Rutin">
                
                <?php if (!empty($id_dokter_asal)): ?>
                <div class="info-dokter-asal">
                    <i class="ti ti-info-circle me-2 fs-4"></i> 
                    <div>
                        Dokter Pemasang Behel Anda: <strong><?php echo htmlspecialchars($nama_dokter_asal); ?></strong>
                        <div class="small text-dark opacity-75">Sistem akan memprioritaskan jadwal dokter ini.</div>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-light-primary border-primary mb-4">
                    <i class="ti ti-info-circle me-2"></i> Anda belum memiliki data pemasangan behel di sistem. Silakan pilih dokter manapun yang tersedia.
                </div>
                <?php endif; ?>

                <h4 class="mb-3 text-primary"><i class="ti ti-calendar-time me-2"></i>Waktu Kontrol</h4>
                <div class="section-penjadwalan">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="tanggal_kontrol" class="form-label">1. Tanggal Kontrol</label>
                          <input type="date" class="form-control bg-white" id="tanggal_kontrol" name="tanggal_reservasi" min="<?php echo date('Y-m-d'); ?>" required>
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
                              <i class="ti ti-alert-triangle"></i> Dokter pemasang Anda tidak tersedia di tanggal ini.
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
                          <input type="hidden" name="jam_reservasi" id="jam_kontrol_hidden" required>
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
                            <textarea class="form-control" id="keluhan" name="keluhan_tambahan" rows="3" placeholder="Contoh: Kawat tusuk pipi, bracket lepas satu, ganti karet warna merah..."></textarea>
                            <div class="form-text">Catatan ini akan digabung dengan agenda 'Kontrol Behel Rutin'.</div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 text-end">
                  <a href="jadwal_kontrol.php" class="btn btn-light-danger btn-lg me-2">Batal</a>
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
    // Data Dokter Asal dari PHP
    const preferredDoctorId = "<?php echo $id_dokter_asal; ?>"; 

    document.addEventListener('DOMContentLoaded', function() {
      
      const elDokterFilter = document.getElementById('id_dokter_filter');
      let choicesDokter;
      
      try { 
          choicesDokter = new Choices(elDokterFilter, { itemSelectText: 'Pilih', searchEnabled: true });
      } catch(e) {}

      // UI Elements
      const elWarningDokter = document.getElementById('warning-dokter');
      const elTanggal = document.getElementById('tanggal_kontrol');
      const elJamWrapper = document.getElementById('jam-wrapper');
      const elJamHidden = document.getElementById('jam_kontrol_hidden');
      const elLoading = document.getElementById('loading-spinner');
      const elBtnSimpan = document.getElementById('btn-simpan');
      let availableSlotsData = [];

      // Fungsi Fetch Dokter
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
                  // Cek ketersediaan dokter asal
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
                  choicesDokter.setChoiceByValue(preferredDoctorId.toString()); 
                  elJamWrapper.innerHTML = '<span class="text-success fw-bold">Dokter pemasang Anda tersedia! Silakan pilih jam.</span>';
                  // Trigger event manual untuk load jam
                  const event = new Event('change');
                  elDokterFilter.dispatchEvent(event);
              } else {
                  // Jika dokter asal tidak ada jadwal
                  if (preferredDoctorId) {
                      elWarningDokter.style.display = 'block'; 
                  }
                  elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter...</span>';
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
          
          if (!selectedDoctorId) { return; } 
          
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

  <?php if (isset($_SESSION['alert_sukses_tunai']) && $_SESSION['alert_sukses_tunai'] == true): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: 'Konfirmasi Diterima',
            text: 'Terima kasih atas konfirmasinya. Silakan buat jadwal kontrol Anda sekarang, dan lakukan pembayaran tunai saat datang ke klinik.',
            icon: 'success',
            confirmButtonText: 'Siap, Lanjutkan'
        });
    });
</script>
<?php 
    unset($_SESSION['alert_sukses_tunai']); 
endif; 
?>

</body>
</html>