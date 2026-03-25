<?php
session_start();
require '../koneksi.php'; // Panggil koneksi

// 0. Cek login
if (!isset($_SESSION['is_login'])) {
    die("Anda tidak memiliki akses.");
}

// 1. Cek apakah request adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. Ambil data dari form
    // Formatnya adalah: $jadwal[id_shift][Hari] = id_dokter
    // Contoh: $_POST['jadwal'][1]['Senin'] = 2 
    //         (Artinya: Shift 1, hari Senin, diisi Dokter 2)
    // Contoh: $_POST['jadwal'][1]['Selasa'] = "" 
    //         (Artinya: Shift 1, hari Selasa, dikosongkan)
    $jadwal = $_POST['jadwal'] ?? []; 
    
    // 3. Mulai Transaksi Database
    // Ini penting agar jika terjadi error, data lama Anda aman (tidak terhapus)
    mysqli_begin_transaction($conn);

    try {
        // 4. [LANGKAH 1] Hapus SEMUA jadwal lama dari tabel jadwal_dokter
        // Ini adalah cara paling aman untuk sinkronisasi total.
        $sql_delete = "DELETE FROM jadwal_dokter";
        if (!mysqli_query($conn, $sql_delete)) {
            // Jika gagal menghapus, lempar error
            throw new Exception("Gagal menghapus data jadwal lama.");
        }

        // 5. [LANGKAH 2] Siapkan statement INSERT yang akan kita gunakan berulang-ulang
        $sql_insert = "INSERT INTO jadwal_dokter (id_shift, hari, id_dokter) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql_insert);
        if (!$stmt) {
            throw new Exception("Gagal mempersiapkan statement SQL baru.");
        }

        // 6. [LANGKAH 3] Loop semua data yang dikirim dari form
        // $jadwal adalah array: [id_shift => [Hari => id_dokter]]
        foreach ($jadwal as $id_shift => $hari_data) {
            
            // $hari_data adalah array: [Hari => id_dokter]
            foreach ($hari_data as $hari => $id_dokter) {
                
                // HANYA SIMPAN JIKA DOKTER DIPILIH (value-nya tidak kosong)
                if (!empty($id_dokter)) {
                    
                    // Bind 3 parameter: id_shift (int), hari (string), id_dokter (int)
                    mysqli_stmt_bind_param($stmt, "isi", $id_shift, $hari, $id_dokter);
                    
                    // Eksekusi INSERT
                    if (!mysqli_stmt_execute($stmt)) {
                        // Jika 1 saja gagal, lempar error
                        throw new Exception("Gagal menyimpan data baru: Shift $id_shift, Hari $hari");
                    }
                }
            }
        }

        // 7. [LANGKAH 4] Jika semua loop berhasil tanpa error, commit
        mysqli_commit($conn);
        mysqli_stmt_close($stmt);

    } catch (Exception $e) {
        // 8. [LANGKAH 5] Jika ada error di try-catch, batalkan semua (rollback)
        mysqli_rollback($conn);
        mysqli_close($conn);
        
        // Opsional: Anda bisa kirim pesan error yang lebih spesifik
        // die("Terjadi error: " . $e->getMessage()); 
        
        // Redirect dengan notifikasi error
        header("Location: master_jadwal.php?status=error_update");
        exit;
    }

    // 9. Jika semua berhasil, tutup koneksi dan redirect
    mysqli_close($conn);
    
    // Redirect dengan notifikasi sukses
    header("Location: master_jadwal.php?status=sukses_update");
    exit;

} else {
    // Jika bukan method POST, tendang
    header("Location: master_jadwal.php");
    exit;
}
?>