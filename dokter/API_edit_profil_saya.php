<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['is_login_dokter']) || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: login_dokter.php");
    exit;
}

$id_dokter = $_POST['id_dokter'];
$no_telp   = mysqli_real_escape_string($conn, $_POST['no_telp']);
$email     = mysqli_real_escape_string($conn, $_POST['email']);
$alamat    = mysqli_real_escape_string($conn, $_POST['alamat']);
$foto_lama = $_POST['foto_lama'];

// Default path foto (tetap pakai yang lama dulu)
$path_foto = $foto_lama;

// Cek jika ada upload foto baru
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
    $nama_file     = $_FILES['foto_profil']['name'];
    $tmp_file      = $_FILES['foto_profil']['tmp_name'];
    $ukuran_file   = $_FILES['foto_profil']['size'];
    $ekstensi_file = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    
    $ekstensi_valid = ['jpg', 'jpeg', 'png'];
    
    if (in_array($ekstensi_file, $ekstensi_valid)) {
        if ($ukuran_file <= 2000000) { // Max 2MB
            // Buat nama file unik
            $nama_baru = "dr_" . $id_dokter . "_" . time() . "." . $ekstensi_file;
            $tujuan_upload = "../assets/images/uploads/dokter/" . $nama_baru;
            
            // Simpan path relatif untuk database (tanpa ../ di depan agar konsisten saat dipanggil dari folder lain jika perlu)
            // Tapi karena struktur folder di view pakai ../, kita simpan path relatif dari root project
            $path_db = "assets/images/uploads/dokter/" . $nama_baru;

            // Pindahkan file
            if (move_uploaded_file($tmp_file, $tujuan_upload)) {
                $path_foto = $path_db;
                
                // Hapus foto lama jika ada dan bukan default
                if (!empty($foto_lama) && file_exists("../" . $foto_lama) && $foto_lama != "assets/images/user/avatar-1.jpg") {
                    unlink("../" . $foto_lama);
                }
            }
        } else {
            echo "<script>alert('Ukuran foto terlalu besar (Max 2MB)!'); window.history.back();</script>";
            exit;
        }
    } else {
        echo "<script>alert('Format foto tidak valid! Gunakan JPG/PNG.'); window.history.back();</script>";
        exit;
    }
}

// Update Database
$query = "UPDATE master_dokter SET 
            no_telp = '$no_telp',
            email = '$email',
            alamat = '$alamat',
            foto_profil_path = '$path_foto'
          WHERE id_dokter = '$id_dokter'";

if (mysqli_query($conn, $query)) {
    header("Location: profil_saya.php");
} else {
    echo "<script>alert('Gagal update data: " . mysqli_error($conn) . "'); window.history.back();</script>";
}
?>