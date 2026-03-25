<?php
// --- LOGIKA NOTIFIKASI & MENU AKTIF ---

// 1. Pastikan Koneksi Database Ada
if (!isset($conn)) {
    if (file_exists('../koneksi.php')) {
        include_once '../koneksi.php';
    } elseif (file_exists('koneksi.php')) {
        include_once 'koneksi.php';
    }
}

// 2. Hitung Notifikasi GABUNGAN (Pending Transfer + Janji Tunai)
$jum_pending = 0;
$jum_janji = 0;
$total_notif_sidebar = 0;

if (isset($conn)) {
    // A. Hitung Pending Transfer (Online)
    $q_notif = mysqli_query($conn, "SELECT COUNT(*) as total FROM pembayaran_cicilan WHERE status_verifikasi = 'Pending'");
    if ($q_notif) {
        $d_notif = mysqli_fetch_assoc($q_notif);
        $jum_pending = $d_notif['total'];
    }

    // B. Hitung Janji Bayar Tunai (Offline)
    $q_janji = mysqli_query($conn, "SELECT COUNT(*) as total FROM tagihan_behel WHERE janji_bayar_tunai = 1 AND status_tagihan = 'Belum Lunas'");
    if ($q_janji) {
        $d_janji = mysqli_fetch_assoc($q_janji);
        $jum_janji = $d_janji['total'];
    }

    // C. Total Gabungan
    $total_notif_sidebar = $jum_pending + $jum_janji;
}

// 3. Deteksi Halaman Aktif (Untuk Menu Biru)
$page_sekarang = basename($_SERVER['PHP_SELF']); 
?>

<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="dashboard_admin.php" class="b-brand text-primary">
                <img src="../assets/images/logo-dark.svg" class="img-fluid logo-lg" alt="logo">
            </a>
        </div>
        
        <div class="navbar-content">
            <ul class="pc-navbar">
                
                <li class="pc-item <?php echo ($page_sekarang == 'dashboard_admin.php') ? 'active' : ''; ?>">
                    <a href="dashboard_admin.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                        <span class="pc-mtext">Dashboard</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>Master Data</label></li>

                <li class="pc-item <?php echo (in_array($page_sekarang, ['master_dokter.php', 'tambah_dokter.php', 'edit_dokter.php', 'detail_dokter.php'])) ? 'active' : ''; ?>">
                    <a href="master_dokter.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-users"></i></span>
                        <span class="pc-mtext">Master Data Dokter</span>
                    </a>
                </li>

                <li class="pc-item <?php echo (in_array($page_sekarang, ['master_jadwal.php', 'edit_jadwal.php'])) ? 'active' : ''; ?>">
                    <a href="master_jadwal.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-calendar-time"></i></span>
                        <span class="pc-mtext">Jadwal Praktik Dokter</span>
                    </a>
                </li>

                <li class="pc-item <?php echo ($page_sekarang == 'master_layanan.php') ? 'active' : ''; ?>">
                    <a href="master_layanan.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-list"></i></span>
                        <span class="pc-mtext">Master Jenis Layanan</span>
                    </a>
                </li>

                <li class="pc-item <?php echo (in_array($page_sekarang, ['master_paket_layanan.php','tambah_paket_baru.php', 'detail_paket.php', 'edit_paket.php'])) ? 'active' : ''; ?>">
                    <a href="master_paket_layanan.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-clipboard-list"></i></span>
                        <span class="pc-mtext">Master Paket Layanan</span>
                    </a>
                </li>

                <li class="pc-item <?php echo (in_array($page_sekarang, ['master_pasien.php', 'tambah_pasien.php', 'detail_pasien.php', 'edit_pasien.php'] )) ? 'active' : ''; ?>">
                    <a href="master_pasien.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-user"></i></span>
                        <span class="pc-mtext">Master Pasien</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>Transaksi</label></li>

                <li class="pc-item <?php echo (in_array($page_sekarang, ['reservasi_pasien.php', 'tambah_reservasi.php', 'edit_reservasi.php'])) ? 'active' : ''; ?>">
                    <a href="reservasi_pasien.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-calendar-plus"></i></span>
                        <span class="pc-mtext">Reservasi Pasien</span>
                    </a>
                </li>

                <li class="pc-item <?php echo (in_array($page_sekarang, ['penjadwalan_pasang_behel.php', 'tambah_penjadwalan_pemasangan_behel.php', 'reschedule_behel.php'])) ? 'active' : ''; ?>">
                    <a href="penjadwalan_pasang_behel.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-calendar-time"></i></span>
                        <span class="pc-mtext">Jadwal Pasang Behel</span>
                    </a>
                </li>

                <li class="pc-item <?php echo (in_array($page_sekarang, ['jadwal_kontrol_behel.php', 'tambah_jadwal_kontrol.php', 'detail_kontrol.php'])) ? 'active' : ''; ?>">
                    <a href="jadwal_kontrol_behel.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-calendar-event"></i></span>
                        <span class="pc-mtext">Jadwal Kontrol Behel</span>
                    </a>
                </li>

                <li class="pc-item <?php echo (in_array($page_sekarang, [ 'pembayaran_dan_cicilan.php', 'rincian_pembayaran_pasien.php'])) ? 'active' : ''; ?>">
                    <a href="pembayaran_dan_cicilan.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-currency-dollar"></i></span>
                        <span class="pc-mtext">Pembayaran Cicilan</span>
                        
                        <?php if($total_notif_sidebar > 0): ?>
                            <span class="badge bg-danger rounded-pill ms-2"><?php echo $total_notif_sidebar; ?></span>
                        <?php endif; ?>
                        
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>