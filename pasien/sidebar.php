<?php
// --- BAGIAN 1: LOGIKA PENGECEKAN STATUS PEMBAYARAN ---

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Cek Login
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

// Hubungkan Database
if (file_exists('../koneksi.php')) {
    require '../koneksi.php';
} else {
    // Fallback path (sesuaikan jika struktur folder berbeda)
    require 'koneksi.php'; 
}

if (!isset($conn)) {
    die("Error Database: Variabel \$conn tidak ditemukan.");
}

// Ambil ID Pasien
$id_pasien_login = $_SESSION['id_pasien'] ?? 0;
$is_locked = false;

// --- [MODIFIKASI PENTING DI SINI] ---
// Logika Lock:
// Kunci HANYA JIKA: (Ada Tunggakan) DAN (Belum Ada Janji Bayar Tunai)

// Cek dulu apakah pasien sudah janji bayar tunai (Bypass Ticket)
$sudah_janji_tunai = isset($_SESSION['janji_bayar_tunai']) && $_SESSION['janji_bayar_tunai'] === true;

if ($id_pasien_login != 0 && !$sudah_janji_tunai) {
    
    $tanggal_hari_ini = date('Y-m-d');

    // LOGIKA QUERY TETAP SAMA (Benar)
    $query_cek_tunggakan = "SELECT t.* FROM tagihan_behel t
                            JOIN penjadwalan_behel p ON t.id_jadwal_behel = p.id_jadwal_behel
                            WHERE p.id_pasien = '$id_pasien_login' 
                            AND t.status_tagihan = 'Belum Lunas' 
                            AND t.tgl_jatuh_tempo < '$tanggal_hari_ini'";

    $result = mysqli_query($conn, $query_cek_tunggakan);

    if (!$result) {
        die("Error Query SQL: " . mysqli_error($conn));
    }

    // Jika ketemu data, berarti ada tunggakan -> KUNCI
    if (mysqli_num_rows($result) > 0) {
        $is_locked = true;
        
        // [OPSIONAL] Set session alert agar muncul popup merah di dashboard jika belum ada session janji
        if (!isset($_SESSION['alert_pembayaran_telat_shown'])) {
             $_SESSION['alert_pembayaran_telat'] = true;
             $_SESSION['alert_pembayaran_telat_shown'] = true; // Supaya tidak looping
        }
    }
} else {
    // Jika sudah janji tunai, pastikan tidak terkunci
    $is_locked = false;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
    .menu-locked {
        opacity: 0.6;
        pointer-events: none;
        background-color: #f8f9fa;
        cursor: not-allowed;
    }
    .lock-icon {
        color: #e74c3c;
        float: right;
        margin-top: 2px;
        font-weight: bold;
    }
</style>

<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="dashboard_pasien.php" class="b-brand text-primary">
                <img src="../assets/images/logo-dark.svg" class="img-fluid logo-lg" alt="logo">
            </a>
        </div>
        
        <div class="navbar-content">
            <ul class="pc-navbar">
                
                <li class="pc-item <?php echo ($current_page == 'dashboard_pasien.php') ? 'active' : ''; ?>">
                    <a href="dashboard_pasien.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                        <span class="pc-mtext">Dashboard</span>
                    </a>
                </li>

                <li class="pc-item <?php echo ($current_page == 'reservasi_saya.php') ? 'active' : ''; ?> <?php echo $is_locked ? 'menu-locked' : ''; ?>">
                    <a href="reservasi_saya.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-calendar-plus"></i></span>
                        <span class="pc-mtext">Reservasi</span>
                        
                        <?php if($is_locked): ?>
                            <i class="ti ti-lock lock-icon"></i>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="pc-item <?php echo ($current_page == 'jadwal_kontrol.php') ? 'active' : ''; ?> <?php echo $is_locked ? 'menu-locked' : ''; ?>">
                    <a href="jadwal_kontrol.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-calendar-time"></i></span>
                        <span class="pc-mtext">Jadwal Kontrol</span>

                        <?php if($is_locked): ?>
                            <i class="ti ti-lock lock-icon"></i>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="pc-item <?php echo ($current_page == 'pembayaran_saya.php') ? 'active' : ''; ?>">
                    <a href="pembayaran_saya.php" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-wallet"></i></span>
                        <span class="pc-mtext">Pembayaran</span>
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>