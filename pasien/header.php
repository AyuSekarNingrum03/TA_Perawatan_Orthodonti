<?php
// Cek session start agar tidak double
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Pastikan koneksi sudah ada (jika file ini di-include setelah koneksi, require_once aman)
require_once __DIR__ . '/../koneksi.php'; // Menggunakan __DIR__ agar path lebih aman

$id_pasien = $_SESSION['id_pasien'];

// --- 1. AMBIL DATA PASIEN (Samakan variabel dengan Dashboard) ---
// Kita pakai variabel yang sama ($nama_lengkap, $nama_depan, dll) agar HTML di bawah tidak error
$q_head = mysqli_query($conn, "SELECT * FROM master_pasien WHERE id_pasien = '$id_pasien'");
$d_head = mysqli_fetch_assoc($q_head);

$nama_lengkap = $d_head['nama_lengkap'] ?? 'User';
$nama_depan   = explode(' ', $nama_lengkap)[0];
$foto_profil  = "../assets/images/user/avatar-1.jpg"; // Default foto

// --- 2. LOGIKA NOTIFIKASI (Versi Ringkas & Aman) ---
// Kita inisialisasi array kosong dulu
$notifications = [];

// [Optional] Jika kamu ingin notifikasi muncul di semua halaman, 
// copas logika notifikasi (Bagian 4 dari Dashboard) ke sini.
// Untuk sekarang, kita pastikan variabelnya ada agar tidak error.
if (!isset($notifications)) {
    $notifications = [];
}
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
          <a class="pc-head-link dropdown-toggle arrow-none me-0" 
             data-bs-toggle="dropdown" 
             href="#" 
             role="button" 
             aria-haspopup="false" 
             aria-expanded="false">
            <i class="ti ti-bell"></i>
            <?php if (!empty($notifications)): ?>
                <span class="badge bg-danger pc-h-badge rounded-circle p-1"> </span>
            <?php endif; ?>
          </a>
          
          <div class="dropdown-menu dropdown-notification dropdown-menu-end pc-h-dropdown">
            <div class="dropdown-header d-flex align-items-center justify-content-between">
              <h5 class="m-0">Notifikasi Pasien</h5>
            </div>
            <div class="dropdown-divider"></div>
            
            <div class="dropdown-header px-0 text-wrap header-notification-scroll position-relative" style="max-height: calc(100vh - 215px)">
              <div class="list-group list-group-flush w-100">
                    <?php if (!empty($notifications)): ?>
                        <?php foreach ($notifications as $notif): ?>
                            <a href="<?php echo $notif['link']; ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex">
                                <div class="flex-shrink-0">
                                <div class="avtar avtar-s bg-light-<?php echo $notif['type']; ?>">
                                    <i class="<?php echo $notif['icon']; ?> f-18"></i>
                                </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1"><?php echo $notif['title']; ?></h6>
                                <p class="text-body mb-1"><?php echo $notif['message']; ?></p>
                                </div>
                            </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-3 text-center text-muted">Tidak ada notifikasi penting.</div>
                    <?php endif; ?>
                </div>
            </div>
          </div>
        </li>

        <li class="dropdown pc-h-item header-user-profile">
          <a class="pc-head-link dropdown-toggle arrow-none me-0" 
             data-bs-toggle="dropdown" 
             href="#" 
             role="button" 
             aria-haspopup="false" 
             aria-expanded="false">
            <img src="<?php echo $foto_profil; ?>" alt="user-image" class="user-avtar">
            <span><?php echo htmlspecialchars($nama_depan); ?></span>
          </a>
          <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
            <div class="dropdown-header">
              <div class="d-flex mb-1">
                <div class="flex-shrink-0"><img src="<?php echo $foto_profil; ?>" alt="user-image" class="user-avtar wid-35"></div>
                <div class="flex-grow-1 ms-3">
                  <h6 class="mb-1"><?php echo htmlspecialchars($nama_lengkap); ?></h6>
                  <span>Pasien</span>
                </div>
              </div>
            </div>
            <hr class="border-secondary border-opacity-50 my-0">
            <!-- <a href="ubah_password_pasien.php" class="dropdown-item">
                <i class="ti ti-lock me-2"></i> <span>Ubah Password</span>
            </a> -->
            <hr class="border-secondary border-opacity-50 my-0">
            <div class="p-3">
                <div class="d-grid">
                    <a href="logout_pasien.php" class="btn btn-primary">
                        <i class="ti ti-logout me-2"></i>Logout
                    </a>
                </div>
            </div>
          </div>
        </li>
      </ul>
    </div>
  </div>
</header>