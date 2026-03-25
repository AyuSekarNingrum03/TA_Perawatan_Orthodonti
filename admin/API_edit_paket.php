<?php
session_start();
require '../koneksi.php';

// 1. Cek Login dan Otorisasi
if (!isset($_SESSION['is_login']) || $_SESSION['role_user'] != 'Admin') {
    header("Location: login_admin.php");
    exit;
}

// 2. Cek apakah ini metode POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil data 'kepala' paket
    $id_paket = $_POST['id_paket'] ?? null;
    $final_harga_lunas = $_POST['final_harga_lunas'] ?? 0;
    $final_harga_cicilan = $_POST['final_harga_cicilan'] ?? 0;
    
    // Ambil data 'detail' paket (array)
    $layanan_ids = $_POST['layanan_id'] ?? [];
    $layanan_frekuensis = $_POST['layanan_frekuensi'] ?? [];

    // 3. Validasi Sederhana
    if (empty($id_paket)) {
        header("Location: master_paket_layanan.php?status=error_no_id");
        exit;
    }

    // Mulai Transaksi Database
    mysqli_begin_transaction($conn);

    try {
        // 4. [LANGKAH 1] Update 'master_paket' (Harga finalnya)
        $sql_master = "UPDATE master_paket 
                       SET harga_lunas = ?, harga_cicilan = ? 
                       WHERE id_paket = ?";
        
        $stmt_master = mysqli_prepare($conn, $sql_master);
        mysqli_stmt_bind_param($stmt_master, "iii", 
            $final_harga_lunas, 
            $final_harga_cicilan,
            $id_paket
        );
        
        if (!mysqli_stmt_execute($stmt_master)) {
            throw new Exception("Gagal update master paket: " . mysqli_stmt_error($stmt_master));
        }
        mysqli_stmt_close($stmt_master);


        // 5. [LANGKAH 2] Hapus SEMUA resep lama dari 'paket_detail'
        $sql_delete = "DELETE FROM paket_detail WHERE id_paket = ?";
        $stmt_delete = mysqli_prepare($conn, $sql_delete);
        mysqli_stmt_bind_param($stmt_delete, "i", $id_paket);
        
        if (!mysqli_stmt_execute($stmt_delete)) {
            throw new Exception("Gagal menghapus detail lama: " . mysqli_stmt_error($stmt_delete));
        }
        mysqli_stmt_close($stmt_delete);


        // 6. [LANGKAH 3] Masukkan resep baru ke 'paket_detail'
        // Hanya jalankan jika ada layanan yang dikirim
        if (!empty($layanan_ids)) {
            $sql_detail = "INSERT INTO paket_detail 
                           (id_paket, id_layanan, kuantitas) 
                           VALUES (?, ?, ?)";
            
            $stmt_detail = mysqli_prepare($conn, $sql_detail);
            
            for ($i = 0; $i < count($layanan_ids); $i++) {
                $id_layanan = $layanan_ids[$i];
                $kuantitas = $layanan_frekuensis[$i];

                mysqli_stmt_bind_param($stmt_detail, "iii", 
                    $id_paket, 
                    $id_layanan, 
                    $kuantitas
                );

                if (!mysqli_stmt_execute($stmt_detail)) {
                    throw new Exception("Gagal menyimpan detail baru: " . mysqli_stmt_error($stmt_detail));
                }
            }
            mysqli_stmt_close($stmt_detail);
        }
        // Jika $layanan_ids kosong, maka paketnya akan jadi kosong (sudah terhapus di langkah 5)
        // dan harganya 0 (sudah ter-update di langkah 4)


        // 7. Jika semua berhasil, commit transaksi
        mysqli_commit($conn);
        
        // Redirect ke halaman master dengan notifikasi sukses
        header("Location: master_paket_layanan.php?status=atur_sukses");
        exit;

    } catch (Exception $e) {
        // 8. Jika ada error, batalkan semua (rollback)
        mysqli_rollback($conn);
        
        // Redirect kembali ke halaman ATUR dengan notifikasi error
        header("Location: atur_paket.php?id_paket=" . $id_paket . "&status=error_sql");
        exit;
    }

} else {
    header("Location: master_paket_layanan.php");
    exit;
}
?>