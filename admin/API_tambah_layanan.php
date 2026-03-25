<?php
session_start();
require '../koneksi.php'; // Panggil koneksi

// 0. Cek login
if (!isset($_SESSION['is_login'])) {
    die("Anda tidak memiliki akses.");
}

// 1. Cek apakah request adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. Ambil semua data dari form
    $kategori_layanan = $_POST['kategori_layanan'];
    $nama_layanan = $_POST['nama_layanan'];
    $status_layanan = $_POST['status_layanan'];

    // [PERBAIKAN: Bersihkan input harga]
    $harga_input = $_POST['harga_layanan'];
    $harga_layanan_db = preg_replace("/[^0-9]/", "", $harga_input);

    // 3. Siapkan query INSERT
    $sql = "INSERT INTO master_layanan (kategori_layanan, nama_layanan, harga_layanan, status_layanan) 
            VALUES (?, ?, ?, ?)";
            
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        // 4. Bind parameter (ssis)
        mysqli_stmt_bind_param($stmt, "ssis", 
            $kategori_layanan, 
            $nama_layanan, 
            $harga_layanan_db, // Gunakan harga yang sudah bersih
            $status_layanan
        );

        // 5. Eksekusi query
        if (mysqli_stmt_execute($stmt)) {
            header("Location: master_layanan.php?status=tambah_sukses");
            exit;
        } else {
            header("Location: master_layanan.php?status=error_sql");
            exit;
        }
        mysqli_stmt_close($stmt);
        
    } else {
        header("Location: master_layanan.php?status=error_sql");
        exit;
    }

    mysqli_close($conn);

} else {
    header("Location: master_layanan.php");
    exit;
}
?>