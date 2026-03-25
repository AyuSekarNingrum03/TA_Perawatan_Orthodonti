<?php
// 1. Selalu mulai dengan session di paling atas
session_start();

// 2. Panggil file koneksi database
// Kita pakai '../' untuk "naik satu folder"
require '../koneksi.php'; 

// 3. Ambil data yang dikirim dari form (method POST)
$username_input = $_POST['username'];
$password_input = $_POST['password'];

// 4. Buat query untuk cari user di database
// (Nama tabel dari gambar kamu adalah 'master_admin')
$sql = "SELECT * FROM master_admin WHERE username = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    // 5. Bind data (masukkan $username_input ke tanda '?')
    mysqli_stmt_bind_param($stmt, "s", $username_input);
    
    // 6. Eksekusi query
    mysqli_stmt_execute($stmt);
    
    // 7. Ambil hasil query
    $result = mysqli_stmt_get_result($stmt);

    // 8. Cek apakah usernya ada (jumlah baris == 1)
    if (mysqli_num_rows($result) === 1) {
        // User ADA, ambil datanya
        $user_data = mysqli_fetch_assoc($result);

        // 9. Bandingkan password
        // (Ini cara TIDAK AMAN, tapi sesuai database kamu saat ini)
        if ($password_input === $user_data['password']) {
            
            // === LOGIN BERHASIL ===
            
            // 10. Simpan data penting ke session ("stempel tangan")
            $_SESSION['is_login'] = true;
            $_SESSION['id_user'] = $user_data['id_user'];
            $_SESSION['username'] = $user_data['username'];
            $_SESSION['role_user'] = $user_data['role_user'];

            // 11. Lempar user ke halaman dashboard
            header("Location: dashboard_admin.php");
            exit(); // Hentikan script setelah redirect

        } else {
            // === JIKA PASSWORD SALAH ===
            // Lempar kembali ke login, kirim 'sinyal' error=wrongpass
            header("Location: login_admin.php?error=wrongpass");
            exit();
        }

    } else {
        // === JIKA USERNAME TIDAK DITEMUKAN ===
        // Lempar kembali ke login, kirim 'sinyal' error=notfound
        header("Location: login_admin.php?error=notfound");
        exit();
    }
    
    mysqli_stmt_close($stmt);
} else {
    // Jika query-nya sendiri gagal (misal salah ketik nama tabel)
    die("Query gagal: ". mysqli_error($conn));
}

mysqli_close($conn);
?>