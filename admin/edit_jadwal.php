<?php
// (BAGIAN PHP 1: Cek Stempel/Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];

// (BAGIAN PHP 2: Panggil Koneksi & Siapkan Data)
require '../koneksi.php';

// 1. Buat "Kamus" Dokter
$dokter_list = [];
// [FIX] Ganti 'nama_lengkap' menjadi 'nama_lengkap' (sesuai asumsi tabel master_dokter)
$sql_dokter = "SELECT id_dokter, nama_lengkap FROM master_dokter WHERE status_dokter = 'Aktif' ORDER BY nama_lengkap ASC"; 
$result_dokter = mysqli_query($conn, $sql_dokter);
while ($row_dokter = mysqli_fetch_assoc($result_dokter)) {
    $dokter_list[$row_dokter['id_dokter']] = $row_dokter['nama_lengkap'];
}

// [LOGIKA BARU - Menggantikan kode lama Anda]
// 2. Buat "Kamus" Jadwal Dokter yang sudah ada
// Format: $jadwal_lookup[id_shift][Hari] = id_dokter
$jadwal_lookup = [];
$sql_lookup = "SELECT id_shift, hari, id_dokter FROM jadwal_dokter"; // Ambil dari tabel BARU
$result_lookup = mysqli_query($conn, $sql_lookup);
while ($jd = mysqli_fetch_assoc($result_lookup)) {
    $jadwal_lookup[$jd['id_shift']][$jd['hari']] = $jd['id_dokter'];
}

// 3. Ambil Data Shift untuk Grup 1 (Minggu 1 & 3) dari tabel baru
// [FIX] Ganti 'master_jadwal' ke 'jadwal_shift'
$sql_grup1 = "SELECT * FROM jadwal_shift WHERE grup_minggu = '1&3' ORDER BY shift ASC";
$result_grup1_query = mysqli_query($conn, $sql_grup1);
$jadwal_grup1 = [];
while ($row = mysqli_fetch_assoc($result_grup1_query)) {
    $jadwal_grup1[] = $row;
}

// 4. Ambil Data Shift untuk Grup 2 (Minggu 2 & 4) dari tabel baru
// [FIX] Ganti 'master_jadwal' ke 'jadwal_shift'
$sql_grup2 = "SELECT * FROM jadwal_shift WHERE grup_minggu = '2&4' ORDER BY shift ASC";
$result_grup2_query = mysqli_query($conn, $sql_grup2);
$jadwal_grup2 = [];
while ($row = mysqli_fetch_assoc($result_grup2_query)) {
    $jadwal_grup2[] = $row;
}
// [AKHIR LOGIKA BARU]

// 5. Daftar Hari (Sesuai Enum di tabel 'jadwal_dokter')
$hari_list = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Edit Master Jadwal Praktek</title>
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
  <style>
    /* Style agar dropdown di tabel tidak terlalu besar */
    .table .form-select {
        font-size: 0.85rem;
        padding: 0.35rem 0.5rem;
    }
  </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
<?php include 'sidebar_admin.php'; ?>

<?php include 'header_admin.php'; ?>
  
  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Edit Master Jadwal</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="master_jadwal.php">Master Jadwal</a></li>
                <li class="breadcrumb-item" aria-current="page">Edit Semua Jadwal</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <form action="API_edit_jadwal.php" method="POST" id="form-edit-jadwal">
        <div class="row">
        
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3>Mengedit Jadwal - <strong>Minggu 1 & 3</strong></h3>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                      <tr>
                        <th style="width: 5%;">Shift</th>
                        <th style="width: 12%;">Jam Praktek</th>
                        <th>Senin</th>
                        <th>Selasa</th>
                        <th>Rabu</th>
                        <th>Kamis</th>
                        <th>Jum'at</th>
                        <th>Sabtu</th>
                        <th>Minggu</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                        // [LOGIKA BARU] Loop data shift grup 1
                        foreach ($jadwal_grup1 as $row_shift):
                          $id_shift_current = $row_shift['id_shift'];
                      ?>
                      <tr>
                        <td><?php echo $row_shift['shift']; ?></td>
                        <td><?php echo htmlspecialchars($row_shift['jam_praktek']); ?></td>
                        
                        <?php 
                          // Loop 7 hari
                          foreach ($hari_list as $hari): // $hari = 'Senin', 'Selasa', dst.
                            // Cek di kamus, apakah shift ini & hari ini ada dokter?
                            $id_dokter_terpilih = $jadwal_lookup[$id_shift_current][$hari] ?? null;
                        ?>
                        <td>
                          <select name="jadwal[<?php echo $id_shift_current; ?>][<?php echo $hari; ?>]" class="form-select">
                            <option value="">-- Kosong --</option>
                            <?php 
                              foreach ($dokter_list as $id_dokter => $nama_lengkap): 
                            ?>
                              <option value="<?php echo $id_dokter; ?>" <?php if($id_dokter_terpilih == $id_dokter) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($nama_lengkap); ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </td>
                        <?php endforeach; // Akhir loop hari ?>
                      </tr>
                      <?php endforeach; // Akhir loop shift ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3>Mengedit Jadwal - <strong>Minggu 2 & 4</strong></h3>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                      <tr>
                        <th style="width: 5%;">Shift</th>
                        <th style="width: 12%;">Jam Praktek</th>
                        <th>Senin</th>
                        <th>Selasa</th>
                        <th>Rabu</th>
                        <th>Kamis</th>
                        <th>Jum'at</th>
                        <th>Sabtu</th>
                        <th>Minggu</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                        // [LOGIKA BARU] Loop data shift grup 2
                        foreach ($jadwal_grup2 as $row_shift):
                          $id_shift_current = $row_shift['id_shift'];
                      ?>
                      <tr>
                        <td><?php echo $row_shift['shift']; ?></td>
                        <td><?php echo htmlspecialchars($row_shift['jam_praktek']); ?></td>
                        
                        <?php 
                          foreach ($hari_list as $hari): 
                            $id_dokter_terpilih = $jadwal_lookup[$id_shift_current][$hari] ?? null;
                        ?>
                        <td>
                          <select name="jadwal[<?php echo $id_shift_current; ?>][<?php echo $hari; ?>]" class="form-select">
                            <option value="">-- Kosong --</option>
                            <?php 
                              foreach ($dokter_list as $id_dokter => $nama_lengkap): 
                            ?>
                              <option value="<?php echo $id_dokter; ?>" <?php if($id_dokter_terpilih == $id_dokter) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($nama_lengkap); ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </td>
                        <?php endforeach; // Akhir loop hari ?>
                      </tr>
                      <?php endforeach; // Akhir loop shift ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12">
            <div class="card">
              <div class="card-body text-end">
                <a href="master_jadwal.php" class="btn btn-danger me-2">Batal</a>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#confirmSimpanModal">Simpan Jadwal</button>
              </div>
            </div>
          </div>
          
        </div>
      </form>
      </div>
  </div>
  
  <div class="modal fade" id="confirmSimpanModal" tabindex="-1" aria-labelledby="confirmSimpanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <i class="ti ti-alert-circle text-warning" style="font-size: 4rem;"></i>
          <h4 class="modal-title mt-3" id="confirmSimpanModalLabel">Simpan Perubahan?</h4>
          <p class="text-muted mt-3 mb-4">Apakah Anda yakin ingin menyimpan semua perubahan pada jadwal ini?</p>
          <div class="d-flex justify-content-center">
            <button type="button" class="btn btn-danger me-2" data-bs-dismiss="modal">Batal</button>
            <button type="button" id="btn-modal-simpan" class="btn btn-primary">Ya, Simpan</button>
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
  <script>change_box_container('false');</script>
  <script>layout_rtl_change('false');</script>
  <script>preset_change("preset-1");</script>
  <script>font_change("Public-Sans");</script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      var simpanButton = document.getElementById('btn-modal-simpan');
      var form = document.getElementById('form-edit-jadwal');
      
      simpanButton.addEventListener('click', function() {
        form.submit();
      });
    });
  </script>
</body>
</html>