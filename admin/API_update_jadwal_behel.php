<?php
// Aktifkan laporan error untuk debugging
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

session_start();
require '../koneksi.php';

// 1. Cek Akses
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: penjadwalan_pasang_behel.php");
    exit;
}

try {
    // 2. Ambil Data dari Form
    $id_jadwal_behel    = $_POST['id_jadwal_behel'];
    
    $id_dokter          = $_POST['id_dokter'];
    $id_paket           = $_POST['id_paket'];
    $tanggal_pemasangan = $_POST['tanggal_pemasangan'];
    $jam_pemasangan     = $_POST['jam_pemasangan'];
    
    // Data Keuangan
    $jenis_pembayaran   = $_POST['jenis_pembayaran']; // 'Lunas' atau 'Cicil'
    
    // Nama variabel dari form adalah 'total_biaya', tapi di DB 'total_biaya_disepakati'
    $total_biaya_disepakati = $_POST['total_biaya']; 

    // Logika Termin & Status Pembayaran
    if ($jenis_pembayaran == 'Cicil') {
        // Dari form 'jumlah_cicilan_total', masuk ke DB 'termin_cicilan'
        $termin_cicilan    = $_POST['jumlah_cicilan_total']; 
        $status_pembayaran = 'Belum Lunas';
    } else {
        $termin_cicilan    = NULL;
        $status_pembayaran = 'Lunas';
    }

    // Status pemasangan dikembalikan ke 'Terjadwal' jika sebelumnya Batal/Selesai
    // (Opsional, tergantung kebijakan klinik. Biasanya reschedule berarti reset jadi Terjadwal)
    $status_pemasangan = 'Terjadwal'; 

    // 3. Query UPDATE
    $sql = "UPDATE penjadwalan_behel SET 
                id_dokter = ?, 
                id_paket = ?, 
                tanggal_pemasangan = ?, 
                jam_pemasangan = ?, 
                status_pemasangan = ?,
                total_biaya_disepakati = ?, 
                jenis_pembayaran = ?, 
                termin_cicilan = ?, 
                status_pembayaran = ?
            WHERE id_jadwal_behel = ?";

    $stmt = mysqli_prepare($conn, $sql);

    // Mapping tipe data:
    // id_dokter(i), id_paket(i), tgl(s), jam(s), stat_pasang(s)
    // total(s/d), jenis(s), termin(i), stat_bayar(s), WHERE id(i)
    mysqli_stmt_bind_param($stmt, "iisssssisi", 
        $id_dokter, 
        $id_paket, 
        $tanggal_pemasangan, 
        $jam_pemasangan, 
        $status_pemasangan,
        $total_biaya_disepakati, 
        $jenis_pembayaran, 
        $termin_cicilan, 
        $status_pembayaran,
        $id_jadwal_behel
    );

    // 4. Eksekusi
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        
        // Redirect Sukses ke Halaman Daftar (Tabel)
        header("Location: penjadwalan_pasang_behel.php?status=sukses_update");
        exit;
    } else {
        throw new Exception("Gagal mengupdate data.");
    }

} catch (Exception $e) {
    // Redirect Error
    $error_msg = urlencode($e->getMessage());
    header("Location: reschedule_behel.php?id=$id_jadwal_behel&status=gagal&pesan=$error_msg");
    exit;
}
?>