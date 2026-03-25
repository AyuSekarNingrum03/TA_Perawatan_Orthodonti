<?php
session_start();
require '../koneksi.php';

// 1. Cek Login dan Otorisasi
if (!isset($_SESSION['is_login']) || $_SESSION['role_user'] != 'Admin') {
    // Jika tidak login atau bukan admin, kembalikan
    header("Location: login_admin.php");
    exit;
}

// 2. Cek apakah ini metode POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil data 'kepala' paket
    $nama_paket = $_POST['nama_paket'] ?? null;
    $jenis_behel = $_POST['jenis_behel'] ?? null;
    $final_harga_lunas = $_POST['final_harga_lunas'] ?? 0;
    $final_harga_cicilan = $_POST['final_harga_cicilan'] ?? 0;
    
    // Ambil data 'detail' paket (ini adalah array)
    $layanan_ids = $_POST['layanan_id'] ?? [];
    $layanan_frekuensis = $_POST['layanan_frekuensi'] ?? [];

    // 3. Validasi Sederhana
    if (empty($nama_paket) || empty($jenis_behel)) {
        // Error: Data dasar tidak lengkap
        header("Location: tambah_paket_baru.php?status=error_form");
        exit;
    }

    if (empty($layanan_ids) || count($layanan_ids) != count($layanan_frekuensis)) {
        // Error: Tidak ada layanan dipilih atau data layanan tidak sinkron
        header("Location: tambah_paket_baru.php?status=error_layanan");
        exit;
    }

    // Mulai Transaksi Database
    // Ini penting agar jika salah satu gagal, semua bisa dibatalkan
    mysqli_begin_transaction($conn);

    try {
        // 4. Simpan ke 'master_paket'
        $sql_master = "INSERT INTO master_paket 
                       (nama_paket, jenis_behel, harga_lunas, harga_cicilan, status_paket) 
                       VALUES (?, ?, ?, ?, 'Aktif')";
        
        $stmt_master = mysqli_prepare($conn, $sql_master);
        mysqli_stmt_bind_param($stmt_master, "ssii", 
            $nama_paket, 
            $jenis_behel, 
            $final_harga_lunas, 
            $final_harga_cicilan
        );
        
        if (!mysqli_stmt_execute($stmt_master)) {
            throw new Exception("Gagal menyimpan master paket: " . mysqli_stmt_error($stmt_master));
        }

        // 5. Ambil ID Paket Baru yang baru saja dibuat
        $id_paket_baru = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt_master);

        // 6. Simpan semua 'paket_detail' (resepnya)
        $sql_detail = "INSERT INTO paket_detail 
                       (id_paket, id_layanan, kuantitas) 
                       VALUES (?, ?, ?)";
        
        $stmt_detail = mysqli_prepare($conn, $sql_detail);
        
        // Loop sebanyak layanan yang dipilih
        for ($i = 0; $i < count($layanan_ids); $i++) {
            $id_layanan = $layanan_ids[$i];
            $kuantitas = $layanan_frekuensis[$i];

            mysqli_stmt_bind_param($stmt_detail, "iii", 
                $id_paket_baru, 
                $id_layanan, 
                $kuantitas
            );

            if (!mysqli_stmt_execute($stmt_detail)) {
                // Jika satu saja gagal, lempar error
                throw new Exception("Gagal menyimpan detail paket: " . mysqli_stmt_error($stmt_detail));
            }
        }
        
        mysqli_stmt_close($stmt_detail);

        // 7. Jika semua berhasil, commit transaksi
        mysqli_commit($conn);
        
        // Redirect ke halaman master dengan notifikasi sukses
        header("Location: master_paket_layanan.php?status=tambah_sukses");
        exit;

    } catch (Exception $e) {
        // 8. Jika ada error, batalkan semua (rollback)
        mysqli_rollback($conn);
        
        // Catat error (opsional, untuk debugging)
        // error_log($e->getMessage()); 
        
        // Redirect ke halaman form dengan notifikasi error
        header("Location: tambah_paket_baru.php?status=error_sql");
        exit;
    }

} else {
    // Jika bukan metode POST, tendang kembali
    header("Location: tambah_paket_baru.php");
    exit;
}
?>