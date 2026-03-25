<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['is_login_dokter'])) {
    header("Location: login_dokter.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kontrol = mysqli_real_escape_string($conn, $_POST['id_kontrol']);
    $tindakan = mysqli_real_escape_string($conn, $_POST['tindakan']);
    $resep_obat = mysqli_real_escape_string($conn, $_POST['resep_obat']); // Menangkap input resep

    // Update Data
    $query = "UPDATE jadwal_kontrol_behel 
              SET tindakan = '$tindakan', 
                  resep_obat = '$resep_obat', 
                  status_kontrol = 'Selesai' 
              WHERE id_kontrol = '$id_kontrol'";

    if (mysqli_query($conn, $query)) {
        
        // --- LOGIC OPSIONAL: AUTO-GENERATE JADWAL BERIKUTNYA ---
        // (Jika diperlukan, tambahkan logika insert jadwal baru di sini)

        // Redirect dengan pesan sukses (dan opsi cetak resep nanti)
        header("Location: jadwal_saya.php?status=success&msg=Pemeriksaan Selesai");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>