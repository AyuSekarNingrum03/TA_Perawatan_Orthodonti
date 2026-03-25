<?php
session_start();
require '../koneksi.php';

// Cek Login Dokter
if (!isset($_SESSION['is_login_dokter'])) {
    header("Location: login_dokter.php");
    exit;
}

if (isset($_GET['id']) && isset($_GET['type'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $type = mysqli_real_escape_string($conn, $_GET['type']);
    
    $table = "";
    $primary_key = "";
    $status_col = "";

    // Tentukan Tabel Berdasarkan Tipe Jadwal
    if ($type == 'reservasi') {
        $table = "reservasi";
        $primary_key = "id_reservasi";
        $status_col = "status_reservasi";
    } elseif ($type == 'pemasangan') {
        $table = "penjadwalan_behel";
        $primary_key = "id_jadwal_behel"; 
        $status_col = "status_pemasangan";
    } elseif ($type == 'kontrol') {
        $table = "jadwal_kontrol_behel";
        $primary_key = "id_kontrol";
        $status_col = "status_kontrol";
    } else {
        echo "<script>alert('Tipe jadwal tidak valid!'); window.history.back();</script>";
        exit;
    }

    // [PENTING] KITA PAKAI UPDATE, BUKAN DELETE!
    // Data tidak hilang, hanya status berubah jadi 'Tidak Datang'
    $query = "UPDATE $table SET $status_col = 'Tidak Datang' WHERE $primary_key = '$id'";
    
    if (mysqli_query($conn, $query)) {
        // Sukses, kembali ke jadwal
        header("Location: jadwal_saya.php?status=update_success");
    } else {
        echo "<script>alert('Gagal update status: " . mysqli_error($conn) . "'); window.history.back();</script>";
    }
} else {
    header("Location: jadwal_saya.php");
}
?>