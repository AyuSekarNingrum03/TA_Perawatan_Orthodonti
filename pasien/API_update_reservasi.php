<?php
session_start();
require '../koneksi.php';

// 1. Cek Login
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

// 2. Cek Method & Parameter
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "<script>alert('Akses ilegal.'); window.location='dashboard_pasien.php';</script>";
    exit;
}

// 3. Ambil & Validasi Input
$id_reservasi = mysqli_real_escape_string($conn, $_POST['id_reservasi']);
$tanggal = mysqli_real_escape_string($conn, $_POST['tanggal_reservasi']);
$jam = mysqli_real_escape_string($conn, $_POST['jam_reservasi']);
$id_dokter = mysqli_real_escape_string($conn, $_POST['id_dokter']);
$agenda = mysqli_real_escape_string($conn, $_POST['agenda']);

// Validasi Data Kosong
if (empty($id_reservasi) || empty($tanggal) || empty($jam) || empty($id_dokter) || empty($agenda)) {
    echo "<script>alert('Semua field wajib diisi!'); window.history.back();</script>";
    exit;
}

// 4. Update Database
// Kita set status kembali ke 'Menunggu' jika ada perubahan jadwal, agar admin notice.
// Atau bisa tetap 'Terkonfirmasi' tergantung kebijakan klinik. Di sini kita ubah ke 'Menunggu'.
$query = "UPDATE reservasi SET 
            tanggal_reservasi = '$tanggal',
            jam_reservasi = '$jam',
            id_dokter = '$id_dokter',
            agenda = '$agenda',
            status_reservasi = 'Terkonfirmasi',
            catatan_dokter = NULL -- Reset catatan dokter karena jadwal baru
          WHERE id_reservasi = '$id_reservasi'";

if (mysqli_query($conn, $query)) {
    echo "<script>
            alert('Jadwal berhasil di-reschedule! Silakan tunggu konfirmasi admin.');
            window.location = 'dashboard_pasien.php';
          </script>";
} else {
    echo "<script>
            alert('Gagal mengupdate jadwal: " . mysqli_error($conn) . "');
            window.history.back();
          </script>";
}
?>