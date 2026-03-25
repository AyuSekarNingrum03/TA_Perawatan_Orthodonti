<?php
// (BAGIAN PHP 1: Cek Stempel/Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];

// (BAGIAN PHP 2: Panggil Koneksi Database)
require '../koneksi.php';

// (BAGIAN PHP 3: Logika Pencarian)
$search_query = "";
$base_sql = "SELECT * FROM master_layanan";
$params = []; 
$types = ""; 
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = $_GET['search'];
    $search_term = "%" . $search_query . "%";
    $base_sql .= " WHERE nama_layanan LIKE ? OR kategori_layanan LIKE ?";
    $params[] = &$search_term;
    $params[] = &$search_term;
    $types = "ss";
}
$base_sql .= " ORDER BY kategori_layanan ASC, nama_layanan ASC";
$stmt = mysqli_prepare($conn, $base_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Master Layanan | Klinik Gigi</title>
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
                <h5 class="m-b-10">Master Layanan</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Master Layanan</li>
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
                        Layanan baru berhasil ditambahkan.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                      </div>';
              } else if($status == 'edit_sukses') {
                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        Data layanan berhasil diperbarui.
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
                <form method="GET" action="master_layanan.php" class="col-md-8">
                  <div class="input-group">
                    <input type="search" class="form-control" name="search" placeholder="Cari nama atau kategori layanan..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
                    <?php if(!empty($search_query)): ?>
                    <a href="master_layanan.php" class="btn btn-light-success d-flex align-items-center" title="Refresh"><i class="ti ti-refresh"></i></a>
                    <?php endif; ?>
                  </div>
                </form>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahLayananModal">
                      <i class="ti ti-plus me-1"></i> Tambah Layanan
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header">
              <h5>Daftar Semua Layanan</h5>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Kategori</th>
                      <th>Nama Layanan</th>
                      <th>Harga</th>
                      <th>Status</th>
                      <th class="text-center" style="width: 10%;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                      if (mysqli_num_rows($result) > 0) {
                        while($layanan = mysqli_fetch_assoc($result)) {
                    ?>
                    <tr>
                      <td><?php echo htmlspecialchars($layanan['kategori_layanan']); ?></td>
                      <td><?php echo htmlspecialchars($layanan['nama_layanan']); ?></td>
                      <td>Rp <?php echo number_format($layanan['harga_layanan'], 0, ',', '.'); ?></td>
                      <td>
                        <?php
                          if ($layanan['status_layanan'] == 'Aktif') {
                            echo '<span class="badge bg-light-success">Aktif</span>';
                          } else {
                            echo '<span class="badge bg-light-danger">Nonaktif</span>';
                          }
                        ?>
                      </td>
                      <td class="text-center">
                        
                        <button type="button" class="btn btn-sm btn-light-primary" title="Edit"
                           data-bs-toggle="modal"
                           data-bs-target="#editLayananModal"
                           data-id-layanan="<?php echo $layanan['id_layanan']; ?>"
                           data-kategori="<?php echo htmlspecialchars($layanan['kategori_layanan']); ?>"
                           data-nama="<?php echo htmlspecialchars($layanan['nama_layanan']); ?>"
                           data-harga="<?php echo $layanan['harga_layanan']; ?>"
                           data-status="<?php echo $layanan['status_layanan']; ?>">
                           <i class="ti ti-pencil"></i>
                        </button>
                        
                      </td>
                    </tr>
                    <?php
                        } // Akhir loop while
                      } else {
                        echo '<tr><td colspan="5" class="text-center">Data layanan masih kosong.</td></tr>';
                      }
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
  
  <div class="modal fade" id="tambahLayananModal" tabindex="-1" aria-labelledby="tambahLayananModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="tambahLayananModalLabel">Tambah Layanan Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        
        <form action="API_tambah_layanan.php" method="POST">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="kategori_layanan" class="form-label">Kategori Layanan</label>
                  <input type="text" class="form-control" name="kategori_layanan" placeholder="Contoh: Behel, Konsultasi, Scaling" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="nama_layanan" class="form-label">Nama Layanan</label>
                  <input type="text" class="form-control" name="nama_layanan" placeholder="Contoh: Pasang Behel Metal" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="harga_layanan" class="form-label">Harga</label>
                  <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" class="form-control" id="tambah-harga" name="harga_layanan" placeholder="150.000" onkeyup="formatRupiah(this)" required>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="status_layanan" class="form-label">Status Awal</label>
                  <select class="form-select" name="status_layanan" required>
                    <option value="Aktif" selected>Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Layanan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="modal fade" id="editLayananModal" tabindex="-1" aria-labelledby="editLayananModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editLayananModalLabel">Edit Layanan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        
        <form action="API_edit_layanan.php" method="POST">
          <div class="modal-body">
            
            <input type="hidden" name="id_layanan" id="edit-id-layanan">
            
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="edit-kategori" class="form-label">Kategori Layanan</label>
                  <input type="text" class="form-control" id="edit-kategori" name="kategori_layanan" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="edit-nama" class="form-label">Nama Layanan</label>
                  <input type="text" class="form-control" id="edit-nama" name="nama_layanan" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="edit-harga" class="form-label">Harga</label>
                  <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" class="form-control" id="edit-harga" name="harga_layanan" onkeyup="formatRupiah(this)" required>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="edit-status" class="form-label">Status</label>
                  <select class="form-select" id="edit-status" name="status_layanan" required>
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                  </select>
                </div>
              </div>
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
    // Fungsi untuk format Rupiah
    function formatRupiah(input) {
      let value = input.value;
      let number_string = value.replace(/[^,\d]/g, '').toString();
      number_string = number_string.replace(/^0+/, '');
      let split = number_string.split(',');
      let sisa = split[0].length % 3;
      let rupiah = split[0].substr(0, sisa);
      let ribuan = split[0].substr(sisa).match(/\d{3}/gi);
      if (ribuan) {
        let separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
      }
      // Jika kosong, biarkan kosong, jangan jadi '0'
      input.value = rupiah === '0' ? '' : rupiah;
    }

    // Script untuk Modal Edit
    document.addEventListener('DOMContentLoaded', function() {
      var editModal = document.getElementById('editLayananModal');
      
      editModal.addEventListener('show.bs.modal', function(event) {
        var button = event.relatedTarget; 
        
        var id = button.getAttribute('data-id-layanan');
        var kategori = button.getAttribute('data-kategori');
        var nama = button.getAttribute('data-nama');
        var harga = button.getAttribute('data-harga');
        var status = button.getAttribute('data-status');
        
        var modal = this;
        var idInput = modal.querySelector('#edit-id-layanan');
        var kategoriInput = modal.querySelector('#edit-kategori');
        var namaInput = modal.querySelector('#edit-nama');
        var hargaInput = modal.querySelector('#edit-harga');
        var statusInput = modal.querySelector('#edit-status');
        
        idInput.value = id;
        kategoriInput.value = kategori;
        namaInput.value = nama;
        hargaInput.value = harga;
        statusInput.value = status;
        
        // Panggil fungsi formatRupiah untuk harga yang baru dimasukkan
        formatRupiah(hargaInput);
      });
    });
  </script>
  </body>
</html>