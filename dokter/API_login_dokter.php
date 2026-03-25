<?php
session_start();
require '../koneksi.php'; // Pastikan path ini benar sesuai struktur foldermu

// 1. Cek apakah form dikirim via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // 2. Cari data dokter berdasarkan Email
    $sql = "SELECT * FROM master_dokter WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        // 3. Cek apakah Email ditemukan
        if (mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);
            
            // 4. Cek Password (Hash Verification)
            if (password_verify($password, $row['password'])) {
                
                // --- SUKSES LOGIN ---
                
                // Buat Session Khusus Dokter
                $_SESSION['is_login_dokter'] = true; 
                $_SESSION['id_dokter'] = $row['id_dokter'];
                $_SESSION['nama_dokter'] = $row['nama_lengkap'];
                $_SESSION['role'] = 'dokter';

                // Arahkan ke Dashboard Dokter
                header("Location: dashboard_dokter.php");
                exit;

            } else {
                // Password Salah
                header("Location: login_dokter.php?error=wrongpass");
                exit;
            }
        } else {
            // Email Tidak Ditemukan
            header("Location: login_dokter.php?error=notfound");
            exit;
        }
        mysqli_stmt_close($stmt);
    } else {
        die("Query Error: " . mysqli_error($conn));
    }
    
    mysqli_close($conn);

} else {
    // Jika buka file API langsung tanpa form
    header("Location: login_dokter.php");
    exit;
}
?>