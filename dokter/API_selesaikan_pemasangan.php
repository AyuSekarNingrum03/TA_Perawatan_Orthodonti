<?php
session_start();
require '../koneksi.php';

// 1. Cek Login
if (!isset($_SESSION['is_login_dokter'])) {
    header("Location: login_dokter.php");
    exit;
}

// 2. Cek apakah ada data POST dari Modal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    
    $id_penjadwalan = $_POST['id']; // ID Penjadwalan Behel
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan_tindakan']);

    // UPDATE DATA KE TABEL PENJADWALAN_BEHEL
    // Menyimpan catatan_tindakan dan mengubah status jadi 'Selesai'
    $query = "UPDATE penjadwalan_behel 
              SET status_pemasangan = 'Selesai',
                  catatan_tindakan = '$catatan' 
              WHERE id_jadwal_behel = '$id_penjadwalan'";

    // Eksekusi Query
    if (mysqli_query($conn, $query)) {
        // Berhasil - Langsung Redirect tanpa Alert
        header("Location: jadwal_saya.php");
        exit;
    } else {
        // Gagal
        echo "Gagal menyimpan data: " . mysqli_error($conn);
    }

} else {
    // Akses tidak sah
    header("Location: jadwal_saya.php");
    exit;
}
?>