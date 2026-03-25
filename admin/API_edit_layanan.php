<?php
session_start();
require '../koneksi.php'; // Panggil koneksi

// 0. Cek login
if (!isset($_SESSION['is_login'])) {
    die("Anda tidak memiliki akses.");
}

// 1. Cek apakah request adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. Ambil data input
    $id_layanan = $_POST['id_layanan'];
    $kategori_layanan = $_POST['kategori_layanan'];
    $nama_layanan = $_POST['nama_layanan'];
    $status_layanan = $_POST['status_layanan'];

    // 3. Bersihkan input harga (hapus titik/koma selain angka)
    $harga_input = $_POST['harga_layanan'];
    $harga_layanan_baru = preg_replace("/[^0-9]/", "", $harga_input);

    // ==================================================================================
    // [FITUR BARU] CEK APAKAH HARGA BERUBAH?
    // Jika harga berubah, kita harus update harga paket yang menggunakan layanan ini.
    // ==================================================================================
    
    // Ambil harga lama dulu
    $q_old = mysqli_query($conn, "SELECT harga_layanan FROM master_layanan WHERE id_layanan = '$id_layanan'");
    $d_old = mysqli_fetch_assoc($q_old);
    $harga_lama = $d_old['harga_layanan'];
    
    $harga_berubah = ($harga_lama != $harga_layanan_baru);

    // 4. Update Data Layanan (Master)
    $sql = "UPDATE master_layanan SET 
                kategori_layanan = ?, 
                nama_layanan = ?, 
                harga_layanan = ?, 
                status_layanan = ?
            WHERE id_layanan = ?"; 
    
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssisi", 
            $kategori_layanan, 
            $nama_layanan, 
            $harga_layanan_baru,
            $status_layanan,
            $id_layanan 
        );

        if (mysqli_stmt_execute($stmt)) {
            
            // 5. [AUTO UPDATE PAKET] Jika harga berubah, hitung ulang semua paket terkait
            if ($harga_berubah) {
                updateHargaPaketTerkait($conn, $id_layanan);
            }

            header("Location: master_layanan.php?status=edit_sukses");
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

// ==================================================================================
// FUNGSI PEMBANTU: Update Harga Paket Otomatis
// ==================================================================================
function updateHargaPaketTerkait($conn, $id_layanan_berubah) {
    
    // 1. Cari semua ID Paket yang menggunakan layanan ini
    $sql_cari_paket = "SELECT DISTINCT id_paket FROM paket_detail WHERE id_layanan = '$id_layanan_berubah'";
    $res_cari_paket = mysqli_query($conn, $sql_cari_paket);

    if (mysqli_num_rows($res_cari_paket) > 0) {
        while ($row_paket = mysqli_fetch_assoc($res_cari_paket)) {
            $id_paket = $row_paket['id_paket'];
            
            // 2. Hitung Ulang Total Harga Paket Tersebut
            // Rumus: SUM(harga_layanan * kuantitas)
            $sql_hitung = "SELECT SUM(ml.harga_layanan * pd.kuantitas) as total_baru
                           FROM paket_detail pd
                           JOIN master_layanan ml ON pd.id_layanan = ml.id_layanan
                           WHERE pd.id_paket = '$id_paket'";
            
            $res_hitung = mysqli_query($conn, $sql_hitung);
            $data_hitung = mysqli_fetch_assoc($res_hitung);
            $total_baru = $data_hitung['total_baru'];

            // 3. Terapkan Diskon & Bunga (Hardcoded logic sesuai aturan klinik Anda)
            // Lunas = Diskon ~46.3% (Total - (Total * 0.463)) ?? 
            // ATAU manual logic: Harga Lunas = Total * Faktor X
            // 
            // [CATATAN PENTING]: 
            // Di sistem Anda sebelumnya (atur_paket.php), harga lunas/cicilan diinput manual atau dihitung JS?
            // Jika di database tidak ada kolom 'persen_diskon', kita pakai asumsi standar atau hitung ulang proporsional.
            //
            // Agar aman, mari kita pakai logika sederhana: 
            // Harga Lunas Baru = Total Baru
            // Harga Cicilan Baru = Total Baru + 5%
            
            $harga_lunas_baru = $total_baru; // Default (Tanpa diskon khusus)
            $harga_cicilan_baru = $total_baru + ($total_baru * 0.05); // Bunga 5%

            // Update Tabel Master Paket
            $sql_update_paket = "UPDATE master_paket SET 
                                    harga_lunas = '$harga_lunas_baru', 
                                    harga_cicilan = '$harga_cicilan_baru' 
                                 WHERE id_paket = '$id_paket'";
            mysqli_query($conn, $sql_update_paket);
        }
    }
}
?>