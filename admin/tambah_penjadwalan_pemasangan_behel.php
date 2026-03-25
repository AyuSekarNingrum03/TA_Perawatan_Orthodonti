<?php
// (BAGIAN PHP 1: Cek Session & Koneksi)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = isset($_SESSION['role_user']) ? $_SESSION['role_user'] : 'Admin'; 

require '../koneksi.php';

// --- LOGIK BARU 1: Cek apakah ada ID Reservasi dari URL? ---
$nama_pasien_prefill = "";
$id_reservasi_value = "";
$no_hp_prefill = "";
$pesan_sumber_data = "";

if (isset($_GET['id_reservasi'])) {
    $id_res = mysqli_real_escape_string($conn, $_GET['id_reservasi']);
    // Ambil data dari tabel reservasi
    $sql_res = "SELECT id_reservasi, nama_pasien, no_hp_pasien FROM reservasi WHERE id_reservasi = '$id_res'";
    $result_res = mysqli_query($conn, $sql_res);
    
    if ($row_res = mysqli_fetch_assoc($result_res)) {
        $nama_pasien_prefill = $row_res['nama_pasien'];
        $no_hp_prefill = $row_res['no_hp_pasien']; 
        $id_reservasi_value = $row_res['id_reservasi'];
        $pesan_sumber_data = "Data diambil dari Reservasi (ID: #$id_res)";
    }
}

// --- LOGIK BARU 2: Ambil Daftar Nama dari Reservasi untuk SARAN/AUTOCOMPLETE ---
$sql_saran = "SELECT id_reservasi, nama_pasien, no_hp_pasien, agenda FROM reservasi WHERE status_reservasi != 'Dibatalkan' ORDER BY nama_pasien ASC";
$res_saran = mysqli_query($conn, $sql_saran);
$list_saran = [];
while($row = mysqli_fetch_assoc($res_saran)) {
    $list_saran[] = $row;
}

// (BAGIAN PHP 3: Buat No. Rekam Medis Otomatis)
$prefix = "ORT-";
$sql_rm = "SELECT MAX(CAST(SUBSTR(no_rm, 5) AS UNSIGNED)) as max_num 
            FROM master_pasien 
            WHERE no_rm LIKE '{$prefix}%'";
$result_rm = mysqli_query($conn, $sql_rm);
$row_rm = mysqli_fetch_assoc($result_rm);
$max_num = $row_rm['max_num'];
$nomor_baru = ($max_num === null) ? 1 : $max_num + 1;
$no_rm_baru = $prefix . sprintf("%05d", $nomor_baru);

// (BAGIAN PHP 4: Ambil Data Paket Behel)
$sql_paket = "SELECT id_paket, nama_paket, harga_lunas, harga_cicilan FROM master_paket WHERE status_paket = 'Aktif'";
$result_paket = mysqli_query($conn, $sql_paket);
$list_paket = mysqli_fetch_all($result_paket, MYSQLI_ASSOC);

// Siapkan JSON Paket untuk JavaScript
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
  <title>Penjadwalan Behel Baru | Klinik Gigi</title>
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
    /* Style Umum */
    .card-body .form-label { font-size: 1rem; font-weight: 500; }
    .card-body .form-control, .card-body .form-select, .card-body input[type="date"] {
      padding: 0.6rem 1rem;
    }
    .choices__inner { min-height: auto !important; padding: 0.4rem 1rem !important; }
    
    /* Tombol Jam */
    #jam-wrapper { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .btn-jam { font-size: 0.9rem; padding: 0.5rem 1rem; border-radius: 6px; }
    
    /* Style UI Penjadwalan Bawah */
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
    
    /* Alert Style */
    .alert-reservasi {
        background-color: #e3f2fd;
        border: 1px solid #90caf9;
        color: #0d47a1;
        padding: 10px 15px;
        border-radius: 6px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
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
              <div class="page-header-title"><h5 class="m-b-10">Penjadwalan Behel Baru</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="penjadwalan_pasang_behel.php">Penjadwalan Behel</a></li>
                <li class="breadcrumb-item" aria-current="page">Penjadwalan Pasang Behel</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
          <div class="card">
            <div class="card-header">
              <h5>Formulir Penjadwalan Pemasangan Behel</h5>
            </div>
            <div class="card-body">
              
              <?php if(!empty($pesan_sumber_data)): ?>
                  <div class="alert-reservasi">
                      <i class="ti ti-check-circle"></i> 
                      <strong>Data Terhubung:</strong> <?php echo $pesan_sumber_data; ?>
                  </div>
              <?php endif; ?>

              <form action="API_tambah_jadwal_behel.php" method="POST" id="form-penjadwalan">
                
                <input type="hidden" name="id_reservasi" id="id_reservasi" value="<?php echo $id_reservasi_value; ?>">

                <h4 class="mb-3"><i class="ti ti-user-circle me-2"></i>Data Diri Pasien</h4>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="no_rm" class="form-label">No. Rekam Medis (Otomatis)</label>
                            <input type="text" class="form-control" id="no_rm" name="no_rm" value="<?php echo $no_rm_baru; ?>" readonly>
                            <small class="text-muted">No. RM dibuat otomatis.</small>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="nik" class="form-label">NIK (No. KTP)</label>
                            <input type="text" class="form-control" id="nik" name="nik" placeholder="Masukkan 16 digit NIK" maxlength="16" required>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" 
                                   id="nama_lengkap" 
                                   name="nama_lengkap" 
                                   value="<?php echo $nama_pasien_prefill; ?>" 
                                   list="list_reservasi" 
                                   placeholder="Ketik nama atau pilih..." 
                                   autocomplete="off" 
                                   required>
                            
                            <datalist id="list_reservasi">
                                <?php foreach($list_saran as $saran): ?>
                                    <option value="<?php echo htmlspecialchars($saran['nama_pasien']); ?>" 
                                            data-hp="<?php echo htmlspecialchars($saran['no_hp_pasien']); ?>"
                                            data-id-res="<?php echo htmlspecialchars($saran['id_reservasi']); ?>">
                                        HP: <?php echo htmlspecialchars($saran['no_hp_pasien']); ?> - <?php echo htmlspecialchars($saran['agenda']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </datalist>
                            <small class="text-muted" style="font-size:0.75rem;">*Ketik untuk melihat rekomendasi dari reservasi.</small>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3"><label for="tanggal_lahir" class="form-label">Tanggal Lahir</label><input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" required></div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Jenis Kelamin</label>
                            <div class="card radio-card border mb-0">
                                <div class="d-flex" style="gap: 1.5rem;"> 
                                    <label class="form-check"><input class="form-check-input" type="radio" name="jenis_kelamin" value="Laki-laki" required><span class="form-check-label">Laki-laki</span></label>
                                    <label class="form-check"><input class="form-check-input" type="radio" name="jenis_kelamin" value="Perempuan" required><span class="form-check-label">Perempuan</span></label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <h4 class="mb-3"><i class="ti ti-address-book me-2"></i>Info Kontak & Alamat</h4>
                <div class="row">
                     <div class="col-md-6">
                         <div class="mb-3">
                             <label for="no_hp" class="form-label">No. Handphone (Aktif)</label>
                             <input type="tel" class="form-control" id="no_hp" name="no_hp" 
                                    value="<?php echo $no_hp_prefill; ?>" 
                                    placeholder="Contoh: 08123456..." required>
                         </div>
                     </div>
                     <div class="col-md-6"><div class="mb-3"><label for="email" class="form-label">Email (Opsional)</label><input type="email" class="form-control" id="email" name="email" placeholder="email@contoh.com"></div></div>
                    <div class="col-md-12"><div class="mb-3"><label for="alamat" class="form-label">Alamat Lengkap (Sesuai KTP)</label><textarea class="form-control" id="alamat" name="alamat" rows="3" placeholder="Masukkan alamat lengkap..." required></textarea></div></div>
                </div>

                <hr class="my-4">

                <h4 class="mb-3"><i class="ti ti-user-shield me-2"></i>Data Wali / Orang Tua</h4>
                <small class="text-muted d-block mb-3">Isi bagian ini jika pasien di bawah umur atau memiliki wali.</small>
                <div class="row">
                    <div class="col-md-6"><div class="mb-3"><label for="nama_wali" class="form-label">Nama Wali</label><input type="text" class="form-control" id="nama_wali" name="nama_wali" placeholder="Nama orang tua/wali"></div></div>
                    <div class="col-md-6"><div class="mb-3"><label for="hubungan_wali" class="form-label">Hubungan Dengan Pasien</label><input type="text" class="form-control" id="hubungan_wali" name="hubungan_wali" placeholder="Ayah/Ibu/Saudara"></div></div>                            
                    <div class="col-md-6"><div class="mb-3"><label for="no_hp_wali" class="form-label">No. HP Wali</label><input type="tel" class="form-control" id="no_hp_wali" name="no_hp_wali" placeholder="No. HP aktif wali"></div></div>
                </div>

                <hr class="my-4">

                <h4 class="mb-3 text-danger"><i class="ti ti-alert-triangle me-2"></i>Riwayat Medis Kritis</h4>
                <small class="text-danger d-block mb-3">Wajib diisi dengan jujur demi keselamatan pasien.</small>
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label class="form-label">Penyakit Sistemik (Pernah/Sedang Diidap)</label>
                            <div class="card p-3 bg-light-secondary">
                                <div class="checkbox-wrapper">
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Diabetes"> <span class="form-check-label">Diabetes</span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Hipertensi"> <span class="form-check-label">Hipertensi</span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Jantung"> <span class="form-check-label">Peny. Jantung</span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Asma"> <span class="form-check-label">Asma</span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Hepatitis"> <span class="form-check-label">Hepatitis</span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Ggn. Pendarahan"> <span class="form-check-label">Ggn. Pendarahan</span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Osteoporosis"> <span class="form-check-label">Osteoporosis</span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Epilepsi"> <span class="form-check-label">Epilepsi</span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" data-bs-toggle="collapse" data-bs-target="#penyakit_lainnya_collapse"> <span class="form-check-label">Lainnya...</span></label>
                                </div>
                                <div class="collapse mt-2" id="penyakit_lainnya_collapse"><input type="text" class="form-control form-control-sm" name="penyakit_lainnya_text" placeholder="Sebutkan penyakit lainnya..."></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label class="form-label">Riwayat Alergi (Selain Obat)</label>
                            <div class="card p-3 bg-light-secondary">
                                <div class="checkbox-wrapper">
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="alergi_lain[]" value="Nikel"> <span class="form-check-label">Nikel <span class="text-danger fw-bold">(PENTING: Bahan Behel)</span></span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="alergi_lain[]" value="Lateks"> <span class="form-check-label">Lateks <span class="text-muted">(Sarung Tangan)</span></span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="alergi_lain[]" value="Anestesi"> <span class="form-check-label">Anestesi <span class="text-muted">(Obat Bius)</span></span></label>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" data-bs-toggle="collapse" data-bs-target="#alergi_lainnya_collapse"> <span class="form-check-label">Alergi Makanan/Lainnya...</span></label>
                                </div>
                                <div class="collapse mt-2" id="alergi_lainnya_collapse"><input type="text" class="form-control form-control-sm" name="alergi_lainnya_text" placeholder="Sebutkan alergi makanan atau lainnya..."></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="alergi_obat" class="form-label">Riwayat Alergi Obat</label>
                            <textarea class="form-control" id="alergi_obat" name="alergi_obat" rows="3" placeholder="Contoh: Amoxicillin, Paracetamol. Tulis 'Tidak Ada' jika tidak ada." required></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="obat_dikonsumsi" class="form-label">Obat yang Sedang Dikonsumsi Rutin</label>
                            <textarea class="form-control" id="obat_dikonsumsi" name="obat_dikonsumsi" rows="3" placeholder="Cth: Obat pengencer darah, obat tulang. Tulis 'Tidak Ada' jika tidak ada." required></textarea>
                        </div>
                    </div>
                </div>

                <div class="py-3"></div> 

                <h4 class="mb-3 text-primary"><i class="ti ti-calendar-time me-2"></i>Penjadwalan & Rencana Bayar</h4>
                
                <div class="section-penjadwalan">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="mb-3">
                          <label for="tanggal_pemasangan" class="form-label">1. Tanggal Pemasangan</label>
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
                          <label class="form-label">3. Jam Pemasangan</label>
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
                              <option value="<?php echo $paket['id_paket']; ?>">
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
                                <label class="form-check mb-0 cursor-pointer"><input class="form-check-input" type="radio" name="jenis_pembayaran_ui" id="bayar_lunas" value="Lunas" required><span class="form-check-label ms-1">Lunas (Tunai)</span></label>
                                <label class="form-check mb-0 cursor-pointer"><input class="form-check-input" type="radio" name="jenis_pembayaran_ui" id="bayar_cicil" value="Cicil" required><span class="form-check-label ms-1">Cicilan</span></label>
                            </div>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-12" id="wrapper_termin" style="display: none;">
                        <div class="mb-3">
                          <label for="jumlah_cicilan_total" class="form-label">Jumlah Cicilan (Tenor)</label>
                          <select class="form-select bg-white" id="jumlah_cicilan_total" name="jumlah_cicilan_total">
                            <option value="3">3x Cicilan</option>
                            <option value="6" selected>6x Cicilan</option>
                            <option value="12">12x Cicilan</option>
                          </select>
                        </div>
                      </div>

                      <div class="col-md-12">
                        <div class="mb-3">
                          <label for="total_biaya" class="form-label">Total Biaya yang Disepakati</label>
                          <div class="input-group shadow-sm">
                              <span class="input-group-text bg-white border-end-0 text-muted">Rp</span>
                              <input type="text" class="form-control fs-4 fw-bold text-dark bg-white border-start-0" id="total_biaya_display" placeholder="0" readonly>
                              <input type="hidden" id="total_biaya" name="total_biaya">
                          </div>
                          
                          <div id="info_cicilan_wrapper" class="info-cicilan-card" style="display: none;">
                              <div class="d-flex justify-content-between align-items-center flex-wrap">
                                  <div>
                                      <i class="ti ti-calculator text-primary me-1"></i>
                                      Cicilan Perbulan: <strong class="text-dark fs-5 ms-1"><span id="display_per_bulan">0</span></strong> / bulan
                                  </div>
                                  <div class="text-denda">
                                      <i class="ti ti-alert-circle"></i>
                                      <span>Jatuh Tempo tgl 20 (Denda telat aktif)</span>
                                  </div>
                              </div>
                              <div class="mt-2 text-muted small">
                                  *Cicilan pertama (DP) wajib dibayarkan hari ini.
                              </div>
                          </div>

                        </div>
                      </div>
                    </div>
                </div> 

                <div class="mt-4 text-end">
                  <a href="penjadwalan_pasang_behel.php" class="btn btn-light-danger btn-lg me-2">Batal</a>
                  <button type="submit" class="btn btn-primary btn-lg px-4" id="btn-simpan" disabled>
                      <i class="ti ti-device-floppy me-2"></i>Simpan Penjadwalan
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
      
      // LOGIKA AUTOFILL
      const inputNama = document.getElementById('nama_lengkap');
      const inputHp = document.getElementById('no_hp');
      const inputIdReservasi = document.getElementById('id_reservasi'); 
      const datalist = document.getElementById('list_reservasi');

      inputNama.addEventListener('input', function() {
          const val = this.value;
          const options = datalist.getElementsByTagName('option');
          let found = false;
          
          for (let i = 0; i < options.length; i++) {
              if (options[i].value === val) {
                  const hp = options[i].getAttribute('data-hp');
                  const idRes = options[i].getAttribute('data-id-res');
                  if(hp) inputHp.value = hp; 
                  if(idRes) inputIdReservasi.value = idRes;
                  found = true;
                  break;
              }
          }
          if (!found) { inputIdReservasi.value = ""; }
      });

      // Validasi Angka NIK & HP
      document.getElementById('nik').addEventListener('input', function (e) { this.value = this.value.replace(/[^0-9]/g, ''); });
      document.getElementById('no_hp').addEventListener('input', function (e) { this.value = this.value.replace(/[^0-9]/g, ''); });

      // JAVASCRIPT: LOGIKA CARI DOKTER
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
              data.forEach(slot => { 
                if (!dokterMap.has(slot.id_dokter)) { dokterMap.set(slot.id_dokter, slot.nama_lengkap); }
              });
              
              const dokterOptions = [{ value: '', label: '-- Pilih Dokter --', selected: true, disabled: true }];
              dokterMap.forEach((nama, id) => dokterOptions.push({ value: id, label: nama }));
              
              choicesDokter.clearStore();
              choicesDokter.setChoices(dokterOptions, 'value', 'label', false);
              choicesDokter.enable();
              elJamWrapper.innerHTML = '<span class="text-muted">Silakan pilih dokter terlebih dahulu...</span>';
          } catch (error) { 
              elLoading.style.display = 'none';
              elJamWrapper.innerHTML = '<span class="text-danger">Gagal memuat jadwal.</span>'; 
          }
      });

      elDokterFilter.addEventListener('change', function() {
          const selectedDoctorId = this.value;
          elJamHidden.value = ''; elBtnSimpan.disabled = true;
          if (!selectedDoctorId) { elJamWrapper.innerHTML = '<span class="text-muted">Pilih dokter...</span>'; return; }
          
          const slots = availableSlotsData.filter(slot => slot.id_dokter == selectedDoctorId);
          elJamWrapper.innerHTML = '';
          
          if (slots.length === 0) { elJamWrapper.innerHTML = '<span class="text-danger">Jadwal penuh.</span>'; return; }
          
          const jamList = slots.map(s => s.jam);
          jamList.sort();

          jamList.forEach(jam => {
              const btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'btn btn-outline-secondary btn-jam';
              btn.textContent = jam;
              btn.dataset.jam = jam;
              btn.addEventListener('click', function() {
                  document.querySelectorAll('.btn-jam').forEach(b => {
                      b.classList.remove('btn-primary'); b.classList.add('btn-outline-secondary');
                  });
                  this.classList.remove('btn-outline-secondary'); this.classList.add('btn-primary');
                  elJamHidden.value = this.dataset.jam;
                  elBtnSimpan.disabled = false; 
              });
              elJamWrapper.appendChild(btn);
          });
      });

      // JAVASCRIPT: LOGIKA HARGA & CICILAN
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

      let hargaLunasTerpilih = 0; let hargaCicilanTerpilih = 0;
      const formatRupiah = (num) => new Intl.NumberFormat('id-ID').format(num);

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