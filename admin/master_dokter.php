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
$base_sql = "SELECT * FROM master_dokter"; // Query dasar
$params = []; 
$types = ""; 

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = $_GET['search'];
    $search_term = "%" . $search_query . "%";
    $base_sql .= " WHERE nama_lengkap LIKE ? OR spesialisasi LIKE ?";
    $params[] = &$search_term;
    $params[] = &$search_term;
    $types = "ss";
}
// Urutkan berdasarkan status DULU (ASC), BARU berdasarkan nama (ASC)
$base_sql .= " ORDER BY status_dokter ASC, nama_lengkap ASC";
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
  <title>Data Dokter | Mantis Bootstrap 5 Admin Template</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="description" content="Mantis is made using Bootstrap 5 design framework. Download the free admin template & use it for your project.">
  <meta name="keywords" content="Mantis, Dashboard UI Kit, Bootstrap 5, Admin Template, Admin Dashboard, CRM, CMS, Bootstrap Admin Template">
  <meta name="author" content="CodedThemes">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon"> <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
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
                <h5 class="m-b-10">Data Dokter</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="javascript: void(0)">Master Data</a></li>
                <li class="breadcrumb-item" aria-current="page">Data Dokter</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-sm-12">
          
          <h2 class="mb-3">Data Dokter</h2>

          <div class="card mb-3">
            <div class="card-body">
              <div class="row align-items-center">
                <form method="GET" action="master_dokter.php" class="col-md-8">
                  <div class="input-group">
                    <input type="search" class="form-control" name="search" placeholder="Cari nama atau spesialisasi..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
                    <?php if(!empty($search_query)): ?>
                    <a href="master_dokter.php" class="btn btn-light-success d-flex align-items-center" title="Refresh Halaman"><i class="ti ti-refresh"></i></a>
                    <?php endif; ?>
                  </div>
                </form>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                  <a href="tambah_dokter.php" class="btn btn-primary">
                      <i class="ti ti-plus me-1"></i> Tambah Dokter
                  </a>
                </div>
              </div>
            </div>
          </div>

          <?php
            if (mysqli_num_rows($result) > 0) {
              while($dokter = mysqli_fetch_assoc($result)) {
          ?>
          <div class="card mb-3">
            <div class="card-body">
              <div class="d-flex align-items-center">
                
                <div class="me-3">
                  <?php
                    if (!empty($dokter['foto_profil_path'])) {
                        $foto_path = '../' . $dokter['foto_profil_path'];
                        echo '<img src="' . htmlspecialchars($foto_path) . '" alt="Foto Dokter" style="width: 80px; height: 80px; object-fit: cover; border-radius: .25rem;">';
                    } else {
                        echo '<div style="width: 80px; height: 80px; background-color: #e9ecef; border: 1px solid #ced4da; display: flex; align-items: center; justify-content: center; border-radius: .25rem;">
                                <i class="ti ti-user" style="font-size: 2.5rem; color: #adb5bd;"></i>
                              </div>';
                    }
                  ?>
                  </div>
                
                <div class="flex-grow-1">
                  <h5 class="mb-1"><?php echo htmlspecialchars($dokter['nama_lengkap']); ?></h5>
                  <p class="mb-1 text-muted"><?php echo htmlspecialchars($dokter['spesialisasi']); ?></p>
                  <?php
                      // Logika IF-ELSEIF-ELSE yang benar untuk menentukan badge status
                      if ($dokter['status_dokter'] == 'Aktif') {
                          echo '<span class="badge bg-light-success">Aktif</span>';
                      } elseif ($dokter['status_dokter'] == 'Cuti') {
                          echo '<span class="badge bg-light-warning">Cuti</span>';
                      } else {
                          echo '<span class="badge bg-light-danger">Tidak Aktif</span>';
                      }
                  ?>
                </div>
                
                <div class="text-end">
                  
                  <p class="mb-1 text-muted"><?php echo htmlspecialchars($dokter['no_sip']); ?></p>
                  <p class="mb-2 text-muted"> <?php echo htmlspecialchars($dokter['no_telp']); ?></p>
                  <div>
                    <a href="../admin/detail_dokter.php?id=<?php echo $dokter['id_dokter']; ?>" class="btn btn-sm btn-light-info me-1" title="Detail">
                      <i class="ti ti-eye"></i>
                    </a>
                    
                    <a href="edit_dokter.php?id=<?php echo $dokter['id_dokter']; ?>" class="btn btn-sm btn-light-primary me-1" title="Edit">
                      <i class="ti ti-pencil"></i>
                    </a>
                    
                    
                  </div>
                </div>
              </div>
            </div>
          </div>
          <?php
              } // Akhir looping
            } else {
              // Jika data tidak ada
              echo '<div class="card mb-3"><div class="card-body text-center">';
              if (!empty($search_query)) {
                echo '<p class="mb-0">Tidak ada data dokter yang cocok dengan pencarian "'.htmlspecialchars($search_query).'".</p>';
              } else {
                echo '<p class="mb-0">Data dokter masih kosong. Silakan tambahkan dokter baru.</p>';
              }
              echo '</div></div>';
            }
            mysqli_stmt_close($stmt);
          ?>
        </div>
      </div>
    </div>
  </div>
  
  <div class="modal fade" id="confirmToggleModal" tabindex="-1" aria-labelledby="confirmToggleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          
          <i class="" id="modal-icon" style="font-size: 4rem;"></i>
          
          <h4 class="modal-title mt-3" id="confirmToggleModalLabel">Konfirmasi Tindakan</h4>
          
          <p class="text-muted mt-3 mb-4" id="modal-body-message">Apakah Anda yakin?</p>
          
          <div class="d-flex justify-content-center">
            <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Batal</button>
            <a href="#" id="modal-confirm-button" class="btn">Ya, Lanjutkan</a>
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
      var confirmModal = document.getElementById('confirmToggleModal');
      
      confirmModal.addEventListener('show.bs.modal', function(event) {
        var button = event.relatedTarget;
        
        var pesan = button.getAttribute('data-pesan-konfirmasi');
        var judul = button.getAttribute('data-judul-modal');
        var link = button.getAttribute('data-link-aksi');
        var btnClass = button.getAttribute('data-class-tombol');
        var btnText = button.getAttribute('data-teks-tombol');
        var iconClass = button.getAttribute('data-icon-modal');
        
        var modalIcon = confirmModal.querySelector('#modal-icon');
        var modalTitle = confirmModal.querySelector('.modal-title');
        var modalBody = confirmModal.querySelector('.modal-body p');
        var confirmButton = confirmModal.querySelector('#modal-confirm-button');
        
        modalTitle.textContent = judul;
        modalBody.innerHTML = pesan; // <-- INI YANG PENTING
        confirmButton.href = link;
        confirmButton.textContent = btnText;
        modalIcon.className = iconClass;
        
        confirmButton.className = 'btn';
        confirmButton.classList.add(btnClass);
      });
    });
  </script>

</body>
</html>