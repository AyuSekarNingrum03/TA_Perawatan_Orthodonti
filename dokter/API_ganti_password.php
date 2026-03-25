<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['is_login_dokter']) || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: login_dokter.php");
    exit;
}

$id_dokter = $_SESSION['id_dokter'];
$pass_lama = $_POST['password_lama'];
$pass_baru = $_POST['password_baru'];
$konfirmasi = $_POST['konfirmasi_password'];

// 1. Cek Kesamaan Password Baru
if ($pass_baru !== $konfirmasi) {
    echo "<script>alert('Konfirmasi password baru tidak cocok!'); window.history.back();</script>";
    exit;
}

// 2. Ambil Password Lama dari DB
$q_cek = "SELECT password FROM master_dokter WHERE id_dokter = '$id_dokter'";
$r_cek = mysqli_query($conn, $q_cek);
$d_cek = mysqli_fetch_assoc($r_cek);

// 3. Verifikasi Password Lama (Plain text atau Hash?)
// *NOTE: Sesuaikan dengan sistem login Anda. Jika pakai md5/sha1/password_verify*
// Asumsi sistem Anda menyimpan password secara plain (berdasarkan sesi login sebelumnya)
// Jika di database passwordnya plain text:
if ($pass_lama == $d_cek['password']) {
    
    // Update password
    $q_update = "UPDATE master_dokter SET password = '$pass_baru' WHERE id_dokter = '$id_dokter'";
    if (mysqli_query($conn, $q_update)) {
        echo "<script>alert('Password berhasil diubah! Silakan login ulang.'); window.location='logout.php';</script>";
    } else {
        echo "<script>alert('Gagal update password!'); window.history.back();</script>";
    }

} else {
    echo "<script>alert('Password lama salah!'); window.history.back();</script>";
}
?>