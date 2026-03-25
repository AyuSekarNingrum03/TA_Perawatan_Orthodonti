<?php
// --- LOGIKA NOTIFIKASI (SESSION BASED) ---

// Pastikan session sudah dimulai (biasanya sudah ada di file induk/index, tapi kita cek lagi biar aman)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan koneksi database ($conn) sudah ada.
// if (!isset($conn)) { include '../koneksi.php'; } 

// 1. Ambil Data User untuk Profil
$h_username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
$h_role     = isset($_SESSION['role_user']) ? $_SESSION['role_user'] : 'Administrator';

// 2. Query Data Terbaru dari Database (Realtime)
// Reservasi
$q_h_pending = "SELECT COUNT(*) as total FROM reservasi WHERE status_reservasi = 'Terkonfirmasi'";
$d_h_pending = mysqli_fetch_assoc(mysqli_query($conn, $q_h_pending));
$h_total_pending = $d_h_pending['total']; // Jumlah Asli di DB

// Pembayaran
$q_h_validasi = "SELECT COUNT(*) as total FROM pembayaran_cicilan WHERE status_verifikasi = 'Pending'";
$d_h_validasi = mysqli_fetch_assoc(mysqli_query($conn, $q_h_validasi));
$h_total_validasi = $d_h_validasi['total']; // Jumlah Asli di DB

// 3. LOGIKA BANDINGKAN DENGAN SESSION (YANG SUDAH DILIHAT)
// Ambil data "terakhir dilihat" dari session. Default -1 supaya kalau belum pernah lihat, notif muncul.
$seen_reservasi  = isset($_SESSION['seen_reservasi_count']) ? $_SESSION['seen_reservasi_count'] : -1;
$seen_pembayaran = isset($_SESSION['seen_pembayaran_count']) ? $_SESSION['seen_pembayaran_count'] : -1;

// Tentukan Status Tampil:
// Tampil JIKA: (Total > 0) DAN (Total saat ini > yang terakhir dilihat)
$show_notif_reservasi  = ($h_total_pending > 0) && ($h_total_pending > $seen_reservasi);
$show_notif_pembayaran = ($h_total_validasi > 0) && ($h_total_validasi > $seen_pembayaran);

// Variabel gabungan untuk badge merah lonceng
$any_notification = $show_notif_reservasi || $show_notif_pembayaran;
?>

<header class="pc-header">
  <div class="header-wrapper"> 
    <div class="me-auto pc-mob-drp">
      <ul class="list-unstyled">
        <li class="pc-h-item header-mobile-collapse">
            <a href="#" class="pc-head-link ms-0" id="sidebar-hide"><i class="ti ti-menu-2"></i></a>
        </li>
      </ul>
    </div>
    
    <div class="ms-auto">
      <ul class="list-unstyled">
        
        <li class="dropdown pc-h-item">
          <a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
            <i class="ti ti-bell"></i>
            
            <?php if($any_notification): ?>
                <span class="badge bg-danger pc-h-badge rounded-circle p-1"> </span>
            <?php endif; ?>
          </a>
          
          <div class="dropdown-menu dropdown-notification dropdown-menu-end pc-h-dropdown">
            <div class="dropdown-header d-flex align-items-center justify-content-between">
              <h5 class="m-0">Notifikasi Admin</h5>
            </div>
            <div class="dropdown-divider"></div>
            <div class="dropdown-header px-0 text-wrap header-notification-scroll position-relative" style="max-height: calc(100vh - 215px)">
              <div class="list-group list-group-flush w-100">
                
                <?php if($show_notif_reservasi): ?>
                    <a href="reservasi_pasien.php" class="list-group-item list-group-item-action">
                      <div class="d-flex">
                        <div class="flex-shrink-0">
                          <div class="avtar avtar-s bg-light-danger"><i class="ti ti-alert-circle f-18"></i></div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                          <h6 class="mb-1">Reservasi Baru</h6>
                          <p class="text-body mb-1">Ada <b><?php echo $h_total_pending; ?></b> reservasi baru dibuat.</p>
                        </div>
                      </div>
                    </a>
                <?php endif; ?>
              
                <?php if($show_notif_pembayaran): ?>
                    <a href="pembayaran_dan_cicilan.php" class="list-group-item list-group-item-action">
                      <div class="d-flex">
                        <div class="flex-shrink-0">
                          <div class="avtar avtar-s bg-light-warning"><i class="ti ti-alert-circle f-18"></i></div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                          <h6 class="mb-1">Perlu Konfirmasi</h6>
                          <p class="text-body mb-1">Ada <b><?php echo $h_total_validasi; ?></b> pembayaran perlu dikonfirmasi.</p>
                        </div>
                      </div>
                    </a>
                <?php endif; ?>

                <?php if(!$any_notification): ?>
                    <div class="p-3 text-center text-muted">Tidak ada notifikasi baru.</div>
                <?php endif; ?>

              </div>
            </div>
          </div>
        </li>

        <li class="dropdown pc-h-item header-user-profile">
          <a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
            <img src="../assets/images/user/avatar-2.jpg" alt="user-image" class="user-avtar">
            <span><?php echo $h_username; ?></span>
          </a>
          <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
            <div class="dropdown-header">
              <div class="d-flex mb-1">
                <div class="flex-shrink-0"><img src="../assets/images/user/avatar-2.jpg" alt="user-image" class="user-avtar wid-35"></div>
                <div class="flex-grow-1 ms-3">
                  <h6 class="mb-1"><?php echo $h_username; ?></h6>
                  <span><?php echo $h_role; ?></span>
                </div>
              </div>
            </div>
            <hr class="border-secondary border-opacity-50 my-0">
            <div class="p-3">
                <div class="d-grid">
                    <a href="logout_admin.php" class="btn btn-primary"><i class="ti ti-logout me-2"></i>Logout</a>
                </div>
            </div>
          </div>
        </li>
        </ul>
    </div>
  </div>
</header>