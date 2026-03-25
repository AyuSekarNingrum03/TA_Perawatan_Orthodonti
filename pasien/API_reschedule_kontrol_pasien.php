<?php
session_start();
require '../koneksi.php';

// 1. Cek Login
if (!isset($_SESSION['id_pasien'])) {
    header("Location: index.php");
    exit;
}

$id_pasien = $_SESSION['id_pasien'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 2. Ambil Data
    $id_kontrol      = $_POST['id_kontrol'] ?? null;
    $tanggal_baru    = $_POST['tanggal_baru'] ?? null;
    $id_dokter_baru  = $_POST['id_dokter_baru'] ?? null;
    $jam_baru        = $_POST['jam_baru'] ?? null;
    $keluhan_baru    = $_POST['keluhan_baru'] ?? '';

    if (empty($id_kontrol) || empty($tanggal_baru) || empty($id_dokter_baru) || empty($jam_baru)) {
        header("Location: reschedule_kontrol_pasien.php?id=$id_kontrol&status=gagal&pesan=Data tidak lengkap");
        exit;
    }

    // 3. Update Database
    // Pastikan update hanya jadwal milik pasien ini (Security Check via AND id_pasien)
    $sql = "UPDATE jadwal_kontrol_behel 
            SET id_dokter = ?, 
                tanggal_kontrol = ?, 
                jam_kontrol = ?, 
                keluhan = ?,
                status_kontrol = 'Terjadwal' -- Reset status kalau tadinya mungkin batal
            WHERE id_kontrol = ? AND id_pasien = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isssii", 
        $id_dokter_baru, 
        $tanggal_baru, 
        $jam_baru, 
        $keluhan_baru, 
        $id_kontrol, 
        $id_pasien
    );

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: jadwal_kontrol.php?status=sukses_reschedule");
        exit;
    } else {
        mysqli_stmt_close($stmt);
        header("Location: reschedule_kontrol_pasien.php?id=$id_kontrol&status=error_sql");
        exit;
    }

} else {
    header("Location: jadwal_kontrol.php");
    exit;
}
?>