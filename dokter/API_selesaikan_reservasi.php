<?php
session_start();
require '../koneksi.php';

// 1. Cek Login
if (!isset($_SESSION['is_login_dokter'])) {
    die("Akses Ditolak.");
}

// 2. Cek Method POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_reservasi = mysqli_real_escape_string($conn, $_POST['id_reservasi']);
    $catatan      = mysqli_real_escape_string($conn, $_POST['catatan_dokter']);

    // 3. Update Database
    // Simpan catatan DAN ubah status jadi 'Selesai'
    $sql = "UPDATE reservasi 
            SET catatan_dokter = '$catatan', 
                status_reservasi = 'Selesai' 
            WHERE id_reservasi = '$id_reservasi'";

    if (mysqli_query($conn, $sql)) {
        header("Location: jadwal_saya.php?status=sukses_selesai");
    } else {
        echo "Error: " . mysqli_error($conn);
    }

} else {
    header("Location: jadwal_saya.php");
}
?>