<?php
// (BAGIAN PHP 1: Cek Stempel/Session & Koneksi)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

// (BAGIAN PHP 2: Ambil ID Pasien dari URL)
if (!isset($_GET['id_pasien']) || empty($_GET['id_pasien'])) {
    header("Location: master_pasien.php?status=error_no_id");
    exit;
}
$id_pasien = (int)$_GET['id_pasien'];

// (BAGIAN PHP 3: Ambil Data Lengkap Pasien)
$sql = "SELECT * FROM master_pasien WHERE id_pasien = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_pasien);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$pasien = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$pasien) {
    header("Location: master_pasien.php?status=error_not_found");
    exit;
}

// (BAGIAN PHP 4: De-construct Data Checkbox)

// --- De-construct Penyakit ---
$penyakit_options = ['Diabetes', 'Hipertensi', 'Jantung', 'Asma', 'Hepatitis', 'Ggn. Pendarahan', 'Osteoporosis', 'Epilepsi'];
$penyakit_db = explode(', ', $pasien['penyakit_sistemik']);
$penyakit_terpilih = [];
$penyakit_lainnya_text = '';
foreach ($penyakit_db as $p) {
    if (in_array($p, $penyakit_options)) {
        $penyakit_terpilih[] = $p; // Add to list of checked items
    } else if ($p != 'Tidak Ada' && !empty($p)) {
        $penyakit_lainnya_text = $p; // This is the "other" text
    }
}

// --- De-construct Alergi ---
$alergi_options = ['Nikel', 'Lateks', 'Anestesi'];
$alergi_db = explode(', ', $pasien['alergi_lainnya']);
$alergi_terpilih = [];
$alergi_lainnya_text = '';
foreach ($alergi_db as $a) {
    if (in_array($a, $alergi_options)) {
        $alergi_terpilih[] = $a;
    } else if ($a != 'Tidak Ada' && !empty($a)) {
        $alergi_lainnya_text = $a;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Edit Pasien: <?php echo htmlspecialchars($pasien['nama_lengkap']); ?> | Klinik Gigi</title>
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
              <div class="page-header-title"><h5 class="m-b-10">Edit Data Pasien</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="master_pasien.php">Master Pasien</a></li>
                <li class="breadcrumb-item" aria-current="page">Edit Pasien</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header"><h5>Formulir Edit Pasien</h5></div>
                <div class="card-body">
                    <form action="API_edit_pasien.php" method="POST" id="form-edit-pasien">
                        
                        <input type="hidden" name="id_pasien" value="<?php echo $pasien['id_pasien']; ?>">

                        <h5 class="mb-3"><i class="ti ti-user-circle me-2"></i>Data Diri Pasien</h5>
                        <div class="row">
                            <div class="col-md-4"><div class="mb-3"><label for="no_rm" class="form-label">No. Rekam Medis</label><input type="text" class="form-control" id="no_rm" name="no_rm" value="<?php echo htmlspecialchars($pasien['no_rm']); ?>" readonly></div></div>
                            <div class="col-md-4"><div class="mb-3"><label for="nik" class="form-label">NIK (No. KTP)</label><input type="text" class="form-control" id="nik" name="nik" value="<?php echo htmlspecialchars($pasien['nik']); ?>" readonly><small class="text-muted">NIK tidak dapat diubah.</small></div></div>
                            <div class="col-md-4"><div class="mb-3"><label for="nama_lengkap" class="form-label">Nama Lengkap</label><input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($pasien['nama_lengkap']); ?>" required></div></div>
                            <div class="col-md-4"><div class="mb-3"><label for="tanggal_lahir" class="form-label">Tanggal Lahir</label><input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo htmlspecialchars($pasien['tanggal_lahir']); ?>" required></div></div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Jenis Kelamin</label>
                                    <div class="card radio-card border mb-0">
                                        <div class="d-flex" style="gap: 1.5rem;">
                                            <label class="form-check"><input class="form-check-input" type="radio" name="jenis_kelamin" value="Laki-laki" <?php if ($pasien['jenis_kelamin'] == 'Laki-laki') echo 'checked'; ?> required><span class="form-check-label">Laki-laki</span></label>
                                            <label class="form-check"><input class="form-check-input" type="radio" name="jenis_kelamin" value="Perempuan" <?php if ($pasien['jenis_kelamin'] == 'Perempuan') echo 'checked'; ?> required><span class="form-check-label">Perempuan</span></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5 class="mb-3"><i class="ti ti-address-book me-2"></i>Info Kontak & Alamat</h5>
                        <div class="row">
                             <div class="col-md-4"><div class="mb-3"><label for="no_hp" class="form-label">No. Handphone (Aktif)</label><input type="tel" class="form-control" id="no_hp" name="no_hp" value="<?php echo htmlspecialchars($pasien['no_hp']); ?>" required></div></div>
                             <div class="col-md-4"><div class="mb-3"><label for="email" class="form-label">Email (Opsional)</label><input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($pasien['email']); ?>"></div></div>
                            <div class="col-md-12"><div class="mb-3"><label for="alamat" class="form-label">Alamat Lengkap (Sesuai KTP)</label><textarea class="form-control" id="alamat" name="alamat" rows="3" required><?php echo htmlspecialchars($pasien['alamat']); ?></textarea></div></div>
                        </div>

                        <hr class="my-4">

                        <h5 class="mb-3"><i class="ti ti-user-shield me-2"></i>Data Wali / Orang Tua</h5>
                        <div class="row">
                            <div class="col-md-6"><div class="mb-3"><label for="nama_wali" class="form-label">Nama Wali</label><input type="text" class="form-control" id="nama_wali" name="nama_wali" value="<?php echo htmlspecialchars($pasien['nama_wali']); ?>"></div></div>
                            <div class="col-md-6"><div class="mb-3"><label for="hubungan_wali" class="form-label">Hubungan Dengan Pasien</label><input type="text" class="form-control" id="hubungan_wali" name="hubungan_wali" placeholder="Ayah/Ibu/Saudara"></div></div>                                                    
                            <div class="col-md-6"><div class="mb-3"><label for="no_hp_wali" class="form-label">No. HP Wali</label><input type="tel" class="form-control" id="no_hp_wali" name="no_hp_wali" value="<?php echo htmlspecialchars($pasien['no_hp_wali']); ?>"></div></div>
                        </div>

                        <hr class="my-4">

                        <h5 class="mb-3 text-danger"><i class="ti ti-alert-triangle me-2"></i>Riwayat Medis Kritis</h5>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Penyakit Sistemik</label>
                                    <div class="card p-3 bg-light-secondary">
                                        <div class="checkbox-wrapper">
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Diabetes" <?php if (in_array('Diabetes', $penyakit_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Diabetes</span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Hipertensi" <?php if (in_array('Hipertensi', $penyakit_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Hipertensi</span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Jantung" <?php if (in_array('Jantung', $penyakit_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Peny. Jantung</span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Asma" <?php if (in_array('Asma', $penyakit_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Asma</span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Hepatitis" <?php if (in_array('Hepatitis', $penyakit_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Hepatitis</span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Ggn. Pendarahan" <?php if (in_array('Ggn. Pendarahan', $penyakit_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Ggn. Pendarahan</span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Osteoporosis" <?php if (in_array('Osteoporosis', $penyakit_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Osteoporosis</span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="penyakit[]" value="Epilepsi" <?php if (in_array('Epilepsi', $penyakit_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Epilepsi</span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" data-bs-toggle="collapse" data-bs-target="#penyakit_lainnya_collapse" <?php if (!empty($penyakit_lainnya_text)) echo 'checked'; ?>> <span class="form-check-label">Lainnya...</span></label>
                                        </div>
                                        <div class="collapse mt-2 <?php if (!empty($penyakit_lainnya_text)) echo 'show'; ?>" id="penyakit_lainnya_collapse"><input type="text" class="form-control form-control-sm" name="penyakit_lainnya" placeholder="Sebutkan penyakit lainnya..." value="<?php echo htmlspecialchars($penyakit_lainnya_text); ?>"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Riwayat Alergi (Selain Obat)</label>
                                    <div class="card p-3 bg-light-secondary">
                                        <div class="checkbox-wrapper">
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="alergi_lain[]" value="Nikel" <?php if (in_array('Nikel', $alergi_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Nikel <span class="text-danger">(PENTING: Bahan Behel)</span></span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="alergi_lain[]" value="Lateks" <?php if (in_array('Lateks', $alergi_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Lateks <span class="text-muted">(Sarung Tangan)</span></span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" name="alergi_lain[]" value="Anestesi" <?php if (in_array('Anestesi', $alergi_terpilih)) echo 'checked'; ?>> <span class="form-check-label">Anestesi <span class="text-danger">(Obat Bius)</span></span></label>
                                            <label class="form-check"><input class="form-check-input" type="checkbox" data-bs-toggle="collapse" data-bs-target="#alergi_lainnya_collapse" <?php if (!empty($alergi_lainnya_text)) echo 'checked'; ?>> <span class="form-check-label">Alergi Makanan/Lainnya...</span></label>
                                        </div>
                                        <div class="collapse mt-2 <?php if (!empty($alergi_lainnya_text)) echo 'show'; ?>" id="alergi_lainnya_collapse"><input type="text" class="form-control form-control-sm" name="alergi_lainnya_text" placeholder="Sebutkan alergi makanan atau lainnya..." value="<?php echo htmlspecialchars($alergi_lainnya_text); ?>"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="alergi_obat" class="form-label">Riwayat Alergi Obat</label>
                                    <textarea class="form-control" id="alergi_obat" name="alergi_obat" rows="3" required><?php echo htmlspecialchars($pasien['alergi_obat']); ?></textarea>
                                </div>
                            </div>

                             <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="obat_dikonsumsi" class="form-label">Obat yang Sedang Dikonsumsi Rutin</label>
                                    <textarea class="form-control" id="obat_dikonsumsi" name="obat_dikonsumsi" rows="3" required><?php echo htmlspecialchars($pasien['obat_dikonsumsi']); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <a href="master_pasien.php" class="btn btn-danger">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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
  <script>layout_change('light');</script>

  <script>
    document.getElementById('form-edit-pasien').addEventListener('submit', function(e) {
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
  </script>

</body>
</html>