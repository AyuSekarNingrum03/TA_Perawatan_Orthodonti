<?php
session_start();
require '../koneksi.php'; // Panggil koneksi

// 0. Cek login
if (!isset($_SESSION['is_login'])) {
    die("Anda tidak memiliki akses.");
}

// 1. Cek apakah request adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_paket = $_POST['id_paket'];
    // [id_layanan_1 => qty_1, id_layanan_2 => qty_2, ...]
    $layanan_data = $_POST['layanan'];

    // --- LOGIKA UTAMA: HAPUS LAMA, MASUKKAN BARU ---
    mysqli_begin_transaction($conn);
    try {
        // 4. HAPUS semua resep lama untuk paket ini
        $sql_delete = "DELETE FROM paket_detail WHERE id_paket = ?";
        $stmt_delete = mysqli_prepare($conn, $sql_delete);
        mysqli_stmt_bind_param($stmt_delete, "i", $id_paket);
        mysqli_stmt_execute($stmt_delete);
        mysqli_stmt_close($stmt_delete);

        // 5. Buat "Kamus Harga" (untuk menghitung)
        $kamus_harga = [];
        $sql_layanan = "SELECT id_layanan, harga_layanan FROM master_layanan";
        $result_layanan = mysqli_query($conn, $sql_layanan);
        while ($row_layanan = mysqli_fetch_assoc($result_layanan)) {
            $kamus_harga[$row_layanan['id_layanan']] = $row_layanan['harga_layanan'];
        }
        
        $harga_normal_total = 0;

        // 6. MASUKKAN resep baru
        if (!empty($layanan_data)) {
            
            $sql_insert = "INSERT INTO paket_detail (id_paket, id_layanan, kuantitas) VALUES (?, ?, ?)";
            $stmt_insert = mysqli_prepare($conn, $sql_insert);
            
            foreach ($layanan_data as $id_layanan => $kuantitas) {
                
                // HANYA SIMPAN JIKA KUANTITAS LEBIH DARI 0
                if ($kuantitas > 0) {
                    mysqli_stmt_bind_param($stmt_insert, "iii", $id_paket, $id_layanan, $kuantitas);
                    mysqli_stmt_execute($stmt_insert);
                    
                    // Hitung total harga normal
                    if (isset($kamus_harga[$id_layanan])) {
                        $harga_normal_total += $kamus_harga[$id_layanan] * $kuantitas;
                    }
                }
            }
            mysqli_stmt_close($stmt_insert);
        }
        
        // 7. [BARU] HITUNG HARGA FINAL DAN UPDATE MASTER PAKET
        $harga_lunas = $harga_normal_total * 0.85; // Diskon 15%
        $harga_cicilan = $harga_lunas * 1.05; // Tambah 5%
        
        $sql_update_harga = "UPDATE master_paket SET harga_lunas = ?, harga_cicilan = ? WHERE id_paket = ?";
        $stmt_update_harga = mysqli_prepare($conn, $sql_update_harga);
        // 'd' untuk double/decimal, 'i' untuk integer
        mysqli_stmt_bind_param($stmt_update_harga, "ddi", $harga_lunas, $harga_cicilan, $id_paket);
        mysqli_stmt_execute($stmt_update_harga);
        mysqli_stmt_close($stmt_update_harga);
        

        // 8. Jika semua berhasil, commit
        mysqli_commit($conn);
        mysqli_close($conn);
        
        header("Location: master_paket_layanan.php?status=atur_sukses");
        exit;

    } catch (mysqli_sql_exception $exception) {
        // Jika ada yang gagal, batalkan semua
        mysqli_rollback($conn);
        mysqli_close($conn);
        header("Location: master_paket_layanan.php?status=error_sql");
        exit;
    }

} else {
    // Jika bukan method POST, tendang
    header("Location: master_paket_layanan.php");
    exit;
}
?>