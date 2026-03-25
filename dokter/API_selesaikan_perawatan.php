<?php
session_start();
require '../koneksi.php';

// 1. Cek Keamanan: Pastikan user adalah Dokter
if (!isset($_SESSION['is_login_dokter'])) {
    die("Akses Ditolak. Anda tidak memiliki izin.");
}

// 2. Cek Method: Harus POST (dari tombol Modal)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 3. Ambil ID Pasien
    $id_pasien = mysqli_real_escape_string($conn, $_POST['id_pasien']);

    // Validasi ID tidak kosong
    if (empty($id_pasien)) {
        header("Location: daftar_pasien.php?status=error_id");
        exit;
    }

    // 4. Query Update Status
    // Mengubah status_perawatan menjadi 'Selesai'
    // (Opsional: Jika kamu punya kolom 'tgl_selesai' di master_pasien, bisa ditambahkan: , tgl_selesai = NOW())
    $sql = "UPDATE master_pasien 
            SET status_perawatan = 'Selesai' 
            WHERE id_pasien = '$id_pasien'";

    if (mysqli_query($conn, $sql)) {
        // BERHASIL:
        // Kembalikan ke halaman riwayat kontrol pasien tersebut
        // Supaya dokter bisa melihat langsung perubahannya (Tombol Selesai hilang, badge berubah hijau)
        header("Location: riwayat_kontrol.php?id_pasien=" . $id_pasien . "&alert=perawatan_selesai");
        exit;
    } else {
        // GAGAL: Tampilkan pesan error
        echo "Gagal mengubah status: " . mysqli_error($conn);
    }

} else {
    // Jika mencoba akses langsung lewat URL
    header("Location: dashboard_dokter.php");
    exit;
}
?>