<?php
session_start();
require '../koneksi.php';

// Cek Login Pasien
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

if (isset($_GET['id']) && isset($_GET['type'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $type = mysqli_real_escape_string($conn, $_GET['type']);
    
    // Tentukan Tabel & Kolom
    $table = "";
    $pk = "";
    $status_col = "";

    if ($type == 'reservasi') {
        $table = "reservasi"; 
        $pk = "id_reservasi"; 
        $status_col = "status_reservasi";
    } elseif ($type == 'pemasangan') {
        $table = "penjadwalan_behel"; 
        $pk = "id_jadwal_behel"; 
        $status_col = "status_pemasangan";
    } elseif ($type == 'kontrol') {
        $table = "jadwal_kontrol_behel"; 
        $pk = "id_kontrol"; 
        $status_col = "status_kontrol";
    }

    if ($table != "") {
        // 1. UPDATE DATABASE: Ubah status jadi 'Dibatalkan' agar notifikasi hilang
        // Kita ubah jadi Dibatalkan (atau Terlewat) supaya tidak muncul lagi di query dashboard
        $query = "UPDATE $table SET $status_col = 'Dibatalkan' WHERE $pk = '$id'";
        
        if (mysqli_query($conn, $query)) {
            // 2. REDIRECT: Sukses update -> Lempar ke halaman Tambah Jadwal
            header("Location: tambah_jadwal_kontrol.php");
            exit;
        } else {
            // Jika error query, kembalikan ke dashboard
            header("Location: dashboard_pasien.php?status=error");
            exit;
        }
    } else {
        // Jika tabel tidak dikenali
        header("Location: dashboard_pasien.php");
        exit;
    }
} else {
    // Jika tidak ada parameter ID/Type
    header("Location: dashboard_pasien.php");
    exit;
}
?>