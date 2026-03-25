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

// (BAGIAN PHP 2: Buat No. Rekam Medis Otomatis)
$prefix = "ORT-";
$sql_rm = "SELECT MAX(CAST(SUBSTR(no_rm, 5) AS UNSIGNED)) as max_num 
           FROM master_pasien 
           WHERE no_rm LIKE '{$prefix}%'";
$result_rm = mysqli_query($conn, $sql_rm);
$row_rm = mysqli_fetch_assoc($result_rm);
$max_num = $row_rm['max_num'];
$nomor_baru = ($max_num === null) ? 1 : $max_num + 1;
$no_rm_baru = $prefix . sprintf("%05d", $nomor_baru);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Tambah Pasien Baru | Klinik Gigi</title>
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
              <div class="page-header-title"><h5 class="m-b-10">Tambah Pasien Baru</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="master_pasien.php">Master Pasien</a></li>
                <li class="breadcrumb-item" aria-current="page">Tambah Pasien Baru</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header"><h3>Formulir Pendaftaran Pasien</h3></div>
                <div class="card-body">
                    <form action="API_tambah_pasien.php" method="POST" id="form-tambah-pasien">
                        
                        <h4 class="mb-3"><i class="ti ti-user-circle me-2"></i>Data Diri Pasien</h4>
                        <div class="row">
                            <div class="col-md-4"><div class="mb-3"><label for="no_rm" class="form-label">No. Rekam Medis (Otomatis)</label><input type="text" class="form-control" id="no_rm" name="no_rm" value="<?php echo $no_rm_baru; ?>" readonly><small class="text-muted">No. RM dibuat otomatis.</small></div></div>
                            <div class="col-md-4"><div class="mb-3"><label for="nik" class="form-label">NIK (No. KTP)</label><input type="text" class="form-control" id="nik" name="nik" placeholder="Masukkan 16 digit NIK" maxlength="16" required></div></div>
                            <div class="col-md-4"><div class="mb-3"><label for="nama_lengkap" class="form-label">Nama Lengkap</label><input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" placeholder="Sesuai KTP" required></div></div>
                            <div class="col-md-4"><div class="mb-3"><label for="tanggal_lahir" class="form-label">Tanggal Lahir</label><input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" required></div></div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Jenis Kelamin</label>
                                    <div class="card radio-card border mb-0">
                                        <div class="d-flex" style="gap: 1.5rem;"> <label class="form-check"><input class="form-check-input" type="radio" name="jenis_kelamin" value="Laki-laki" required><span class="form-check-label">Laki-laki</span></label>
                                            <label class="form-check"><input class="form-check-input" type="radio" name="jenis_kelamin" value="Perempuan" required><span class="form-check-label">Perempuan</span></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h4 class="mb-3"><i class="ti ti-address-book me-2"></i>Info Kontak & Alamat</h4>
                        <div class="row">
                             <div class="col-md-6"><div class="mb-3"><label for="no_hp" class="form-label">No. Handphone (Aktif)</label><input type="tel" class="form-control" id="no_hp" name="no_hp" placeholder="Contoh: 08123456..." required></div></div>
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
                                        <div class="collapse mt-2" id="penyakit_lainnya_collapse"><input type="text" class="form-control form-control-sm" name="penyakit_lainnya" placeholder="Sebutkan penyakit lainnya..."></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Riwayat Alergi (Selain Obat)</label>
                                    <div class="card p-3 bg-light-secondary">
                                        <div class="checkbox-wrapper">
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="alergi_lain[]" value="Nikel"> <span class="form-check-label">Nikel <span class="text-danger">(PENTING: Bahan Behel)</span></span></label>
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
                                    <textarea class="form-control" id="obat_dikonsumsi" name="obat_dikonsumsi" rows="3" placeholder="Cth: Obat pengencer darah, obat tulang (bisfosfonat). Tulis 'Tidak Ada' jika tidak ada." required></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <a href="master_pasien.php" class="btn btn-danger">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Data Pasien</button>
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
  <script src="../assets_js/pcoded.js"></script> <script src="../assets/js/pcoded.js"></script> <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>

  <script>
    document.getElementById('form-tambah-pasien').addEventListener('submit', function(e) {
        // Validasi NIK
        const nikInput = document.getElementById('nik');
        if (nikInput.value.length > 0 && nikInput.value.length < 16) {
            alert('NIK harus 16 digit.');
            e.preventDefault(); nikInput.focus(); return;
        }
        // Validasi No. HP
        const noHpInput = document.getElementById('no_hp');
        if (noHpInput.value.length > 0 && !/^[0-9]+$/.test(noHpInput.value)) {
             alert('No. Handphone hanya boleh berisi angka.');
             e.preventDefault(); noHpInput.focus(); return;
        }
        // Validasi No. HP Wali
        const noHpWaliInput = document.getElementById('no_hp_wali');
        if (noHpWaliInput.value.length > 0 && !/^[0-9]+$/.test(noHpWaliInput.value)) {
             alert('No. Handphone Wali hanya boleh berisi angka.');
             e.preventDefault(); noHpWaliInput.focus(); return;
        }
    });
    // Batasi input NIK hanya angka
    document.getElementById('nik').addEventListener('input', function (e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
  </script>

</body>
</html>