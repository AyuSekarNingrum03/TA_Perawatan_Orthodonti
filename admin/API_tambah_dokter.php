<?php
session_start();
require '../koneksi.php';

// 0. Cek apakah user sudah login
if (!isset($_SESSION['is_login'])) {
    die("Anda tidak memiliki akses.");
}

// 1. Cek apakah request adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // === 2. PROSES UPLOAD FOTO (JIKA ADA) ===
    $foto_profil_path = NULL; // Default NULL jika tidak ada foto
    
    // Cek apakah ada file yang diupload dan tidak ada error
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
        
        $upload_dir = '../uploads/foto_dokter/'; // Path dari file API ini
        $file_name = time() . '_' . basename($_FILES['foto_profil']['name']);
        $target_path = $upload_dir . $file_name;
        $db_path = 'uploads/foto_dokter/' . $file_name; // Path yang akan disimpan di DB
        
        // [VALIDASI KEAMANAN]
        $file_type = strtolower(pathinfo($target_path, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png'];
        $max_size = 2 * 1024 * 1024; // 2MB

        // Cek tipe file
        if (!in_array($file_type, $allowed_types)) {
            header("Location: tambah_dokter.php?status=error_filetype");
            exit;
        }

        // Cek ukuran file
        if ($_FILES['foto_profil']['size'] > $max_size) {
            header("Location: tambah_dokter.php?status=error_filesize");
            exit;
        }
        // [AKHIR VALIDASI]

        // Pindahkan file dari temp ke folder permanen
        if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_path)) {
            // Jika berhasil, simpan path-nya
            $foto_profil_path = $db_path;
        } else {
            // Jika gagal upload, lempar error
            header("Location: tambah_dokter.php?status=error_upload");
            exit;
        }
    }

    // === 3. AMBIL SEMUA DATA DARI FORM (POST) ===
    $nama_lengkap = $_POST['nama_lengkap'];
    $nik = $_POST['nik'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $no_telp = $_POST['no_telp'];
    $email = $_POST['email'];
    $alamat = $_POST['alamat'];
    $spesialisasi = $_POST['spesialisasi'];
    $no_str = $_POST['no_str'];
    $tgl_kadaluwarsa_str = $_POST['tgl_kadaluwarsa_str'];
    $no_sip = $_POST['no_sip'];
    $tgl_kadaluwarsa_sip = $_POST['tgl_kadaluwarsa_sip'];
    $status_dokter = $_POST['status_dokter'];

    // === [BARU] 3.5 SET PASSWORD DEFAULT ===
    // Password default "12345678" di-hash agar aman
    $password_default = "12345678";
    $password_hash = password_hash($password_default, PASSWORD_DEFAULT);


    // === 4. SIAPKAN QUERY INSERT (Prepared Statement) ===
    // [UPDATE] Menambahkan kolom 'password' ke dalam query
    $sql = "INSERT INTO master_dokter 
                (nama_lengkap, nik, tanggal_lahir, jenis_kelamin, no_telp, email, alamat, 
                 spesialisasi, no_str, tgl_kadaluwarsa_str, no_sip, tgl_kadaluwarsa_sip, 
                 status_dokter, foto_profil_path, password) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        // === 5. BIND PARAMETER ===
        // [UPDATE] Menambahkan satu 's' lagi di string type (total 15 's')
        // [UPDATE] Menambahkan variabel $password_hash di urutan terakhir
        mysqli_stmt_bind_param(
            $stmt, 
            "sssssssssssssss", 
            $nama_lengkap, $nik, $tanggal_lahir, $jenis_kelamin, $no_telp, $email, $alamat,
            $spesialisasi, $no_str, $tgl_kadaluwarsa_str, $no_sip, $tgl_kadaluwarsa_sip,
            $status_dokter, $foto_profil_path, $password_hash
        );

        // === 6. EKSEKUSI QUERY ===
        if (mysqli_stmt_execute($stmt)) {
            // Jika BERHASIL
            header("Location: tambah_dokter.php?status=sukses");
            exit;
        } else {
            // Jika GAGAL eksekusi
            header("Location: tambah_dokter.php?status=error_sql");
            exit;
        }
        
        mysqli_stmt_close($stmt);
        
    } else {
        // Jika GAGAL prepare statement
        header("Location: tambah_dokter.php?status=error_sql");
        exit;
    }

    mysqli_close($conn);

} else {
    // Jika bukan method POST, tendang
    header("Location: master_dokter.php");
    exit;
}
?>