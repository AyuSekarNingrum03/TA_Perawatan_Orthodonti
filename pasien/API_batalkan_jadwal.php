<?php
session_start();
require '../koneksi.php';

// 1. Cek Login & Validasi Akses
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

$id_pasien_session = $_SESSION['id_pasien'];

// 2. Pastikan Parameter ID dan Tipe Tersedia
if (isset($_GET['id']) && isset($_GET['tipe'])) {
    
    // Ambil & Bersihkan Input (Security)
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $tipe = mysqli_real_escape_string($conn, $_GET['tipe']);
    
    $query = "";

    // 3. Logika Pembatalan Berdasarkan Tipe
    if ($tipe == 'behel') {
        // Update tabel penjadwalan_behel
        // Kita tambahkan pengecekan 'AND id_pasien' agar user tidak bisa membatalkan jadwal orang lain
        $query = "UPDATE penjadwalan_behel 
                  SET status_pemasangan = 'Dibatalkan' 
                  WHERE id_jadwal_behel = '$id' AND id_pasien = '$id_pasien_session'";
    
    } elseif ($tipe == 'kontrol') {
        // Update tabel jadwal_kontrol_behel
        $query = "UPDATE jadwal_kontrol_behel 
                  SET status_kontrol = 'Dibatalkan' 
                  WHERE id_kontrol = '$id' AND id_pasien = '$id_pasien_session'";
    
    } elseif ($tipe == 'reservasi') {
        // Update tabel reservasi
        // Catatan: Tabel reservasi biasanya tidak punya id_pasien (hanya nama/hp), 
        // jadi kita update berdasarkan id_reservasi saja yang didapat dari dashboard.
        $query = "UPDATE reservasi 
                  SET status_reservasi = 'Dibatalkan' 
                  WHERE id_reservasi = '$id'";
    }

    // 4. Eksekusi Query
    if (!empty($query)) {
        $run = mysqli_query($conn, $query);

        if ($run) {
            // Jika query update berhasil (meskipun tidak ada baris yang berubah, query tetap dianggap sukses)
            // Kita cek apakah ada baris yang terpengaruh (affected rows) untuk memastikan data benar-benar ada
            if (mysqli_affected_rows($conn) > 0) {
                echo "<script>
                        alert('Jadwal berhasil dibatalkan.');
                        window.location='dashboard_pasien.php';
                      </script>";
            } else {
                // Kasus: ID tidak ditemukan atau User mencoba membatalkan punya orang lain
                echo "<script>
                        alert('Gagal membatalkan. Data tidak ditemukan atau Anda tidak memiliki akses.');
                        window.location='dashboard_pasien.php';
                      </script>";
            }
        } else {
            echo "<script>
                    alert('Terjadi kesalahan sistem: " . mysqli_error($conn) . "');
                    window.location='dashboard_pasien.php';
                  </script>";
        }
    } else {
        header("Location: dashboard_pasien.php");
    }

} else {
    // Jika akses langsung ke file ini tanpa parameter
    header("Location: dashboard_pasien.php");
}
?>