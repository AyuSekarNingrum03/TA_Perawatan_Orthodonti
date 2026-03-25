<?php
// (BAGIAN PHP 1: Cek Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
require '../koneksi.php';

// (BAGIAN PHP 2: Ambil ID Kontrol dari URL)
$id_kontrol = $_GET['id'] ?? null; 
if (!$id_kontrol) {
    echo "<script>alert('ID Kontrol tidak ditemukan!'); window.location='jadwal_kontrol_behel.php';</script>";
    exit;
}

// QUERY: Ambil Detail Kontrol Lama
$sql_get = "SELECT jk.*, 
                   p.nama_lengkap AS nama_pasien, 
                   p.no_rm,
                   d.nama_lengkap AS nama_dokter_lama,
                   pb.id_jadwal_behel
            FROM jadwal_kontrol_behel jk
            JOIN master_pasien p ON jk.id_pasien = p.id_pasien
            JOIN master_dokter d ON jk.id_dokter = d.id_dokter
            JOIN penjadwalan_behel pb ON jk.id_jadwal_behel = pb.id_jadwal_behel
            WHERE jk.id_kontrol = ?";

$stmt_get = mysqli_prepare($conn, $sql_get);
mysqli_stmt_bind_param($stmt_get, "i", $id_kontrol);
mysqli_stmt_execute($stmt_get);
$result_get = mysqli_stmt_get_result($stmt_get);
$data_lama = mysqli_fetch_assoc($result_get);

if (!$data_lama) {
    echo "<script>alert('Data kontrol tidak ditemukan!'); window.location='jadwal_kontrol_behel.php';</script>";
    exit;
}

// Variabel untuk menampung status sukses (agar bisa dipanggil SweetAlert di bawah)
$status_sukses = false;
$pesan_error = "";

// (BAGIAN PHP 3: Proses Simpan Perubahan)
if (isset($_POST['btn_simpan'])) {
    $tgl_baru = $_POST['tanggal_kontrol'];
    $jam_baru = $_POST['jam_kontrol'];
    $dokter_baru = $_POST['id_dokter'];
    $id_kontrol_edit = $_POST['id_kontrol'];
    
    // Validasi
    if (empty($tgl_baru) || empty($jam_baru) || empty($dokter_baru)) {
        $pesan_error = "Mohon lengkapi tanggal, dokter, dan jam!";
    } else {
        $sql_update = "UPDATE jadwal_kontrol_behel SET tanggal_kontrol = ?, jam_kontrol = ?, id_dokter = ?, status_kontrol = 'Terjadwal' WHERE id_kontrol = ?";
        $stmt_up = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_up, "ssii", $tgl_baru, $jam_baru, $dokter_baru, $id_kontrol_edit);
        
        if (mysqli_stmt_execute($stmt_up)) {
            // BERHASIL: Set variabel jadi true, jangan redirect pake header PHP
            $status_sukses = true;
        } else {
            $pesan_error = "Gagal menyimpan perubahan ke database.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Edit Reservasi | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css">
  <link rel="stylesheet" href="../assets/fonts/feather.css">
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css">
  <link rel="stylesheet" href="../assets/fonts/material.css">
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link">
  <link rel="stylesheet" href="../assets/css/style-preset.css">
  <link rel="stylesheet" href="../assets/css/plugins/choices.min.css">
  
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
  <style>
      /* --- GLOBAL STYLES --- */
      body {
          background-color: #f4f7f6;
          font-family: 'Roboto', sans-serif;
      }
      .page-header-title h5 {
          font-weight: 500;
          color: #333;
      }
      .card {
          border: 1px solid #e3e6f0;
          box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.05);
          border-radius: 6px;
          margin-bottom: 24px;
      }
      .card-header {
          background-color: #fff;
          border-bottom: 1px solid #e3e6f0;
          padding: 16px 20px;
      }
      .card-header h5 {
          font-weight: 700;
          font-size: 1rem;
          margin: 0;
          color: #333;
      }
      
      /* --- INFO SECTION --- */
      .info-label {
          font-weight: 700;
          color: #2c3e50;
          display: block;
          margin-bottom: 2px;
          font-size: 0.9rem;
      }
      .info-value {
          font-size: 1rem;
          color: #555;
          margin-bottom: 16px;
          display: block;
      }
      .status-link {
          color: #0d6efd;
          text-decoration: none;
          font-weight: 500;
      }
      
      /* --- FORM STYLING --- */
      .form-section-title {
          font-size: 1rem;
          font-weight: 500;
          margin-bottom: 8px;
          color: #333;
      }
      .form-control, .choices__inner {
          background-color: #fff;
          border: 1px solid #ced4da;
          border-radius: 4px;
          padding: 10px 12px;
      }
      .form-control:disabled, .form-control[readonly] {
          background-color: #e9ecef;
          opacity: 1;
      }

      /* --- JAM WRAPPER (Sesuai Request Sebelumnya) --- */
      #jam-wrapper {
          background-color: #f8f9fa; 
          padding: 16px;
          border: 1px solid #e9ecef; 
          border-radius: 6px;
          min-height: 70px;
          display: flex;
          flex-wrap: wrap;
          gap: 12px;
          align-items: center;
      }
      
      /* --- TOMBOL JAM (Sesuai Request Sebelumnya) --- */
      .btn-jam {
          font-size: 0.95rem;
          font-weight: 500;
          padding: 8px 18px;
          border-radius: 6px;
          background-color: #ffffff; 
          border: 1px solid #0d6efd; 
          color: #0d6efd; 
          transition: all 0.2s ease;
          cursor: pointer;
      }
      
      .btn-jam:hover {
          background-color: #e7f1ff; 
          color: #0b5ed7;
      }
      
      .btn-jam.active {
          background-color: #0d6efd !important; 
          color: white !important; 
          border-color: #0d6efd !important;
          box-shadow: 0 4px 6px rgba(13, 110, 253, 0.2);
      }

      /* --- BUTTONS --- */
      .btn-danger-custom {
          background-color: #ff4d4f;
          color: white;
          width: 100%;
          border: none;
          padding: 10px;
          border-radius: 4px;
          font-weight: 500;
      }
      .btn-danger-custom:hover { background-color: #d9363e; color: white;}

  </style>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  
<?php include 'sidebar_admin.php'; ?>

<?php include 'header_admin.php'; ?>
  
  <div class="pc-container">
    <div class="pc-content">
      
      <div class="page-header mb-4">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
                <div class="d-flex align-items-baseline">
                    <h5 class="m-b-10 me-2" style="font-size: 1.25rem;">Ubah Jadwal</h5>
                    <ul class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="dashboard_admin.php" class="text-muted">Home</a></li>
                        <li class="breadcrumb-item"><a href="jadwal_kontrol_behel.php" class="text-muted">Daftar Kontrol</a></li>
                        <li class="breadcrumb-item text-muted" aria-current="page">Ubah Jadwal Kontrol</li>
                    </ul>
                </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-4">
            <div class="card bg-white">
                <div class="card-body pt-4">
                    <h5 class="card-title mb-4">Jadwal Saat Ini</h5>

                    <span class="info-label">Pasien:</span>
                    <span class="info-value"><?php echo htmlspecialchars($data_lama['nama_pasien']); ?></span>

                    <span class="info-label">Dokter:</span>
                    <span class="info-value"><?php echo htmlspecialchars($data_lama['nama_dokter_lama']); ?></span>

                    <span class="info-label">Tanggal:</span>
                    <span class="info-value"><?php echo date('d M Y', strtotime($data_lama['tanggal_kontrol'])); ?></span>

                    <span class="info-label">Jam:</span>
                    <span class="info-value"><?php echo date('H:i', strtotime($data_lama['jam_kontrol'])); ?></span>

                    <span class="info-label">Status:</span>
                    <a href="#" class="status-link">Terkonfirmasi</a>
                </div>
            </div>

            <div class="card bg-white">
                <div class="card-header border-0 pb-0">
                    <h5>Batalkan Reservasi</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Gunakan tombol ini jika pasien membatalkan janji secara penuh.</p>
                    <a href="detail_kontrol.php?id_kontrol=<?php echo $id_kontrol; ?>&action=cancel" onclick="return confirm('Yakin ingin membatalkan?')" class="btn btn-danger-custom text-center">
                        Batalkan Reservasi Ini
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card bg-white">
                <div class="card-header border-bottom-0 pb-0 pt-4">
                    <h5>Formulir Reschedule (Jadwal Baru)</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="id_kontrol" value="<?php echo $id_kontrol; ?>">
                        
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-section-title">1. Pilih Tanggal Baru</label>
                                <div class="input-group">
                                    <input type="date" class="form-control" name="tanggal_kontrol" id="tanggal_kontrol" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-section-title">2. Pilih Dokter</label>
                                <select class="form-control" name="id_dokter" id="id_dokter" disabled required>
                                    <option value="">-- Pilih Dokter --</option>
                                </select>
                                <div id="loading-dokter" class="small text-primary mt-1" style="display:none;"><i class="ti ti-loader animate-spin"></i> Mencari jadwal...</div>
                            </div>

                            <div class="col-12">
                                <label class="form-section-title">3. Jam Tersedia</label>
                                <div id="jam-wrapper">
                                    <span class="text-muted small ms-1">Silakan pilih tanggal dan dokter terlebih dahulu...</span>
                                </div>
                                <input type="hidden" name="jam_kontrol" id="jam_kontrol_hidden" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-section-title">4. Nama Pasien</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($data_lama['nama_pasien']); ?>" readonly>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-section-title">5. Agenda / Keluhan</label>
                                <textarea class="form-control" rows="2" readonly style="background-color: #e9ecef;">Kontrol Behel Rutin #<?php echo $data_lama['kontrol_ke']; ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-5 pt-3">
                            <a href="jadwal_kontrol_behel.php" class="btn btn-secondary me-2 px-4" style="background-color: #6c757d; border:none;">Kembali</a>
                            
                            <button type="submit" name="btn_simpan" id="btn-submit" class="btn btn-primary px-4" style="background-color: #5facff; border:none;" disabled>
                                Simpan Jadwal Baru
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
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/choices.min.js"></script>

  <script>
    // --- 1. LOGIKA POP UP SUKSES ---
    <?php if ($status_sukses): ?>
    Swal.fire({
      title: 'Berhasil!',
      text: 'Jadwal Kontrol Berhasil Diubah.',
      icon: 'success',
      confirmButtonText: 'OK',
      confirmButtonColor: '#0d6efd'
    }).then((result) => {
      if (result.isConfirmed) {
        // PENTING: Pastikan nama file ini benar!
        // Jika file 'detail_jadwal_pasien.php' tidak ada, ganti ke 'jadwal_kontrol_behel.php'
        window.location = 'detail_kontrol.php?id_kontrol=<?php echo $id_kontrol_edit; ?>';
      }
    });
    <?php endif; ?>

    // --- 2. LOGIKA POP UP ERROR ---
    <?php if (!empty($pesan_error)): ?>
    Swal.fire({
      title: 'Gagal!',
      text: '<?php echo $pesan_error; ?>',
      icon: 'error',
      confirmButtonText: 'Tutup'
    });
    <?php endif; ?>


    // --- 3. LOGIKA INTERAKSI FORM (Jam, Dokter, Tanggal) ---
    document.addEventListener('DOMContentLoaded', function() {
        const elTgl = document.getElementById('tanggal_kontrol');
        const elDokter = document.getElementById('id_dokter');
        const elJamWrapper = document.getElementById('jam-wrapper');
        const elJamHidden = document.getElementById('jam_kontrol_hidden');
        const elLoading = document.getElementById('loading-dokter');
        const btnSubmit = document.getElementById('btn-submit');
        
        // Inisialisasi Choices.js
        let choicesDokter;
        if(elDokter) { choicesDokter = new Choices(elDokter, { itemSelectText: '', searchEnabled: false, shouldSort: false }); }
        
        let availableSlots = [];

        // EVENT: Ganti Tanggal
        elTgl.addEventListener('change', function() {
            const tgl = this.value;
            if(!tgl) return;
            
            // Reset UI
            choicesDokter.clearStore();
            choicesDokter.setChoices([{value:'', label:'Loading...', disabled:true}], 'value', 'label', true);
            elJamWrapper.innerHTML = '<span class="text-muted small ms-1">Loading...</span>';
            elJamHidden.value = '';
            btnSubmit.disabled = true;
            btnSubmit.style.backgroundColor = "#5facff"; 
            elLoading.style.display = 'block';

            // Fetch Data dari API
            fetch(`API_get_slot_tersedia.php?tanggal=${tgl}`)
                .then(res => res.json())
                .then(data => {
                    elLoading.style.display = 'none';
                    availableSlots = data;
                    choicesDokter.clearStore();
                    
                    if(data.length === 0) {
                        choicesDokter.setChoices([{value:'', label:'Tidak ada dokter', disabled:true}]);
                        elJamWrapper.innerHTML = '<span class="text-danger small ms-1">Tidak ada jadwal dokter di tanggal ini.</span>';
                    } else {
                        const uniqueDokter = [...new Map(data.map(item => [item.id_dokter, item.nama_lengkap])).entries()];
                        const options = uniqueDokter.map(([id, nama]) => ({ value: id, label: nama }));
                        options.unshift({ value:'', label:'-- Pilih Dokter --', selected:true, disabled:true });
                        
                        choicesDokter.setChoices(options, 'value', 'label', false);
                        choicesDokter.enable();
                        elJamWrapper.innerHTML = '<span class="text-muted small ms-1">Silakan pilih dokter...</span>';
                    }
                })
                .catch(err => {
                    console.error(err);
                    elLoading.style.display = 'none';
                    // Error fetch silent saja, atau alert kecil
                });
        });

        // EVENT: Ganti Dokter
        elDokter.addEventListener('change', function() {
            const idDokter = this.value;
            elJamWrapper.innerHTML = '';
            elJamHidden.value = '';
            btnSubmit.disabled = true;
            if(!idDokter) return;

            const slots = availableSlots.filter(s => s.id_dokter == idDokter);
            slots.sort((a,b) => a.jam.localeCompare(b.jam));

            if(slots.length === 0) {
                elJamWrapper.innerHTML = '<span class="text-danger ms-1">Jadwal Penuh</span>';
            } else {
                slots.forEach(s => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn-jam'; // Style class sesuai CSS
                    btn.innerText = s.jam;
                    
                    btn.onclick = function() {
                        document.querySelectorAll('.btn-jam').forEach(b => {
                            b.classList.remove('active');
                        });
                        this.classList.add('active');
                        elJamHidden.value = s.jam;
                        btnSubmit.disabled = false;
                        btnSubmit.style.backgroundColor = "#0d6efd"; // Active Blue
                    };
                    elJamWrapper.appendChild(btn);
                });
            }
        });
    });
  </script>
</body>
</html>