<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

$id_pasien = $_SESSION['id_pasien'];
$tgl_sekarang = date('Y-m-d');

// 1. CARI ID JADWAL AKTIF PASIEN
// Kita perlu tahu tagihan mana yang harus ditandai
$q_jadwal = "SELECT id_jadwal_behel FROM penjadwalan_behel WHERE id_pasien = '$id_pasien' ORDER BY tanggal_pemasangan DESC LIMIT 1";
$r_jadwal = mysqli_query($conn, $q_jadwal);
$d_jadwal = mysqli_fetch_assoc($r_jadwal);

if ($d_jadwal) {
    $id_jadwal = $d_jadwal['id_jadwal_behel'];

    // 2. UPDATE DATABASE: Tandai tagihan yang telat sebagai 'Janji Bayar Tunai'
    // Hanya update yang statusnya Belum Lunas DAN sudah jatuh tempo
    $q_update = "UPDATE tagihan_behel 
                 SET janji_bayar_tunai = 1 
                 WHERE id_jadwal_behel = '$id_jadwal' 
                 AND status_tagihan = 'Belum Lunas' 
                 AND tgl_jatuh_tempo < '$tgl_sekarang'";
    
    mysqli_query($conn, $q_update);
}

// 3. SET SESSION (Bypass Lock Sementara)
// Agar pasien bisa akses menu lain setelah konfirmasi
$_SESSION['janji_bayar_tunai'] = true;

// 4. SET SESSION NOTIFIKASI
$_SESSION['alert_sukses_tunai'] = true;
unset($_SESSION['alert_pembayaran_telat']);

// 5. REDIRECT
// Sesuai request sebelumnya: Ke Halaman Tambah Jadwal
header("Location: tambah_jadwal_kontrol.php");
exit;
?>