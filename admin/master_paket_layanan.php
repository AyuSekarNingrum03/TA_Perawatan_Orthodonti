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

// (BAGIAN PHP 2: Panggil Data)

// 1. Buat "Kamus Harga" (Bahan Baku)
// [CATATAN]: Logika ini tidak terpakai di halaman ini, 
// tapi mungkin terpakai di 'atur_paket.php'. Ini tidak masalah.
$kamus_harga = [];
$sql_layanan = "SELECT id_layanan, harga_layanan FROM master_layanan"; 
$result_layanan = mysqli_query($conn, $sql_layanan);
while ($row_layanan = mysqli_fetch_assoc($result_layanan)) {
    $kamus_harga[$row_layanan['id_layanan']] = $row_layanan['harga_layanan']; 
}

// 2. Buat "Kamus Resep" (Detail Paket)
// [CATATAN]: Logika ini juga tidak terpakai di halaman ini.
$kamus_resep = [];
$sql_resep = "SELECT id_paket, id_layanan, kuantitas FROM paket_detail";
$result_resep = mysqli_query($conn, $sql_resep);
while ($row_resep = mysqli_fetch_assoc($result_resep)) {
    $kamus_resep[$row_resep['id_paket']][] = [
        'id_layanan' => $row_resep['id_layanan'],
        'kuantitas' => $row_resep['kuantitas']
    ];
}

// 3. Logika Pencarian Paket (Tabel Utama)
$search_query = "";
$base_sql = "SELECT * FROM master_paket";
$params = []; 
$types = ""; 
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = $_GET['search'];
    $search_term = "%" . $search_query . "%";
    $base_sql .= " WHERE nama_paket LIKE ? OR jenis_behel LIKE ?"; 
    $params[] = &$search_term;
    $params[] = &$search_term;
    $types = "ss";
}
$base_sql .= " ORDER BY nama_paket ASC";
$stmt = mysqli_prepare($conn, $base_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result_paket = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Master Paket Behel | Klinik Gigi</title>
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
  <div class="loader-bg">
    <div class="loader-track">
      <div class="loader-fill"></div>
    </div>
  </div>
  
<?php include 'sidebar_admin.php'; ?>

<?php include 'header_admin.php'; ?>
  
  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title">
                <h5 class="m-b-10">Master Paket Behel</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Master Paket Behel</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
          
          <?php
            if(isset($_GET['status'])) {
              $status = $_GET['status'];
              if($status == 'tambah_sukses') {
                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        Paket baru berhasil ditambahkan. Silakan atur isi paketnya.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                      </div>';
              } else if($status == 'edit_sukses') {
                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        Data paket berhasil diperbarui.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                      </div>';
              } else if($status == 'atur_sukses') {
                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        Isi paket dan harga final berhasil diperbarui.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                      </div>';
              } else if ($status == 'error_sql') {
                  echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        Terjadi kesalahan pada database.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                      </div>';
              }
            }
          ?>

          <div class="card">
            <div class="card-body">
              <div class="row align-items-center">
                <form method="GET" action="master_paket_layanan.php" class="col-md-8">
                  <div class="input-group">
                    <input type="search" class="form-control" name="search" placeholder="Cari nama paket atau jenis behel..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
                    <?php if(!empty($search_query)): ?>
                    <a href="master_paket_layanan.php" class="btn btn-light-success d-flex align-items-center" title="Refresh"><i class="ti ti-refresh"></i></a>
                    <?php endif; ?>
                  </div>
                </form>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="tambah_paket_baru.php" class="btn btn-primary">
                        <i class="ti ti-plus me-1"></i> Tambah Paket
                    </a>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header">
              <h5>Daftar Semua Paket Behel</h5>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Nama Paket</th>
                      <th>Jenis Behel</th>
                      <th>Harga Lunas</th> <th>Harga Cicilan</th> <th>Status</th>
                      <th class="text-center" style="width: 15%;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                      if (mysqli_num_rows($result_paket) > 0) {
                        while($paket = mysqli_fetch_assoc($result_paket)) {
                          
                          // [LOGIKA HARGA]
                          // Logika ini sudah BENAR. 
                          // Halaman ini HANYA menampilkan harga dari DB.
                          // Harga dihitung & disimpan oleh 'atur_paket.php'.
                          // Jika 0, berarti data di DB Anda (lihat SQL Perbaikan C) masih 0.
                          $harga_lunas = $paket['harga_lunas'];
                          $harga_cicilan = $paket['harga_cicilan'];
                    ?>
                    <tr>
                      <td><?php echo htmlspecialchars($paket['nama_paket']); ?></td>
                      <td><?php echo htmlspecialchars($paket['jenis_behel']); ?></td>
                      
                      <td>Rp <?php echo number_format($harga_lunas, 0, ',', '.'); ?></td>
                      <td>Rp <?php echo number_format($harga_cicilan, 0, ',', '.'); ?></td>
                      
                      <td>
                        <?php
                          if ($paket['status_paket'] == 'Aktif') {
                            echo '<span class="badge bg-light-success">Aktif</span>';
                          } else {
                            echo '<span class="badge bg-light-danger">Nonaktif</span>';
                          }
                        ?>
                      </td>

                      <td class="text-center">
                        <a href="detail_paket.php?id_paket=<?php echo $paket['id_paket']; ?>" 
                           class="btn btn-sm btn-light-info me-1" 
                           title="Lihat Detail Paket">
                            <i class="ti ti-eye"></i>
                        </a>
                        
                        <a href="edit_paket.php?id_paket=<?php echo $paket['id_paket']; ?>" 
                           class="btn btn-sm btn-light-primary" 
                           title="Atur Isi Layanan Paket">
                            <i class="ti ti-pencil"></i>
                        </a>
                      </td>

                    </tr>
                    <?php
                        } // Akhir loop while
                      } else {
                        echo '<tr><td colspan="6" class="text-center">Data paket masih kosong.</td></tr>';
                      }
                      
                      // [PERBAIKAN 3: FIX PHP ERROR]
                      // Variabel statement Anda adalah $stmt, bukan $stmt_paket
                      mysqli_stmt_close($stmt); 
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
      </div>
  </div>
      </div>
    </div>
  </div>
  
  <div class="modal fade" id="editPaketModal" tabindex="-1" aria-labelledby="editPaketModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editPaketModalLabel">Edit Info Paket</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        
        <form action="API_edit_paket.php" method="POST">
          <div class="modal-body">
            <input type="hidden" name="id_paket" id="edit-id-paket">
            <div class="mb-3">
              <label for="edit-nama" class="form-label">Nama Paket</label>
              <input type="text" class="form-control" id="edit-nama" name="nama_paket" required>
            </div>
            <div class="mb-3">
              <label for="edit-jenis" class="form-label">Jenis Behel</label>
              <input type="text" class="form-control" id="edit-jenis" name="jenis_behel" required>
            </div>
            <div class="mb-3">
              <label for="edit-status" class="form-label">Status</label>
              <select class="form-select" id="edit-status" name="status_paket" required>
                <option value="Aktif">Aktif</option>
                <option value="Nonaktif">Nonaktif</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
          </div>
        </form>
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
    // Script JS Anda untuk modal Edit sudah benar, tidak perlu diubah.
    document.addEventListener('DOMContentLoaded', function() {
      var editModal = document.getElementById('editPaketModal');
      
      editModal.addEventListener('show.bs.modal', function(event) {
        var button = event.relatedTarget; 
        
        var id = button.getAttribute('data-id-paket');
        var nama = button.getAttribute('data-nama');
        var jenisBehel = button.getAttribute('data-jenis-behel');
        var status = button.getAttribute('data-status');
        
        var modal = this;
        var idInput = modal.querySelector('#edit-id-paket');
        var namaInput = modal.querySelector('#edit-nama');
        var jenisBehelInput = modal.querySelector('#edit-jenis');
        var statusInput = modal.querySelector('#edit-status');
        
        idInput.value = id;
        namaInput.value = nama;
        jenisBehelInput.value = jenisBehel;
        statusInput.value = status;
      });
    });
  </script>
</body>
</html>