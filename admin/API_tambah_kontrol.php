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
    header("Location: jadwal_kontrol_behel.php");
    exit;
}

try {
    // 2. Ambil Data dari Form
    $id_jadwal_behel = $_POST['id_jadwal_behel']; // Ini kunci utamanya
    $tanggal_kontrol = $_POST['tanggal_kontrol'];
    $id_dokter       = $_POST['id_dokter'];
    $jam_kontrol     = $_POST['jam_kontrol'];
    $keluhan         = !empty($_POST['keluhan']) ? $_POST['keluhan'] : NULL;

    // ============================================================
    // LANGKAH 1: CARI ID_PASIEN
    // Kita butuh id_pasien untuk disimpan di tabel kontrol, 
    // tapi form hanya mengirim id_jadwal_behel. Kita cari dulu.
    // ============================================================
    
    $sql_cari_pasien = "SELECT id_pasien FROM penjadwalan_behel WHERE id_jadwal_behel = ?";
    $stmt1 = mysqli_prepare($conn, $sql_cari_pasien);
    mysqli_stmt_bind_param($stmt1, "i", $id_jadwal_behel);
    mysqli_stmt_execute($stmt1);
    $result_pasien = mysqli_stmt_get_result($stmt1);
    $data_pasien = mysqli_fetch_assoc($result_pasien);
    mysqli_stmt_close($stmt1);

    if (!$data_pasien) {
        throw new Exception("Data pemasangan behel tidak ditemukan.");
    }
    $id_pasien = $data_pasien['id_pasien'];


    // ============================================================
    // LANGKAH 2: HITUNG "KONTROL KE-BERAPA" (AUTO INCREMENT)
    // Cek sudah berapa kali pasien ini kontrol untuk paket behel ini
    // ============================================================
    
    $sql_hitung = "SELECT COUNT(*) as total FROM jadwal_kontrol_behel WHERE id_jadwal_behel = ?";
    $stmt2 = mysqli_prepare($conn, $sql_hitung);
    mysqli_stmt_bind_param($stmt2, "i", $id_jadwal_behel);
    mysqli_stmt_execute($stmt2);
    $result_hitung = mysqli_stmt_get_result($stmt2);
    $row_hitung = mysqli_fetch_assoc($result_hitung);
    mysqli_stmt_close($stmt2);

    // Urutan sekarang = Jumlah data lama + 1
    $kontrol_ke = $row_hitung['total'] + 1;


    // ============================================================
    // LANGKAH 3: INSERT DATA KONTROL
    // ============================================================
    
    $status_kontrol = 'Terjadwal';

    $sql_insert = "INSERT INTO jadwal_kontrol_behel 
                   (id_pasien, id_jadwal_behel, id_dokter, tanggal_kontrol, jam_kontrol, keluhan, kontrol_ke, status_kontrol) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt3 = mysqli_prepare($conn, $sql_insert);
    
    // Mapping: id_pasien(i), id_jadwal(i), id_dokter(i), tgl(s), jam(s), keluhan(s), ke(i), status(s)
    mysqli_stmt_bind_param($stmt3, "iiisssis", 
        $id_pasien,
        $id_jadwal_behel,
        $id_dokter,
        $tanggal_kontrol,
        $jam_kontrol,
        $keluhan,
        $kontrol_ke,
        $status_kontrol
    );

    if (mysqli_stmt_execute($stmt3)) {
        mysqli_stmt_close($stmt3);
        // Redirect Sukses
        header("Location: jadwal_kontrol_behel.php?status=sukses_input");
        exit;
    } else {
        throw new Exception("Gagal menyimpan data kontrol.");
    }

} catch (Exception $e) {
    // Redirect Error
    $pesan = urlencode($e->getMessage());
    header("Location: tambah_jadwal_kontrol.php?status=gagal&pesan=$pesan");
    exit;
}
?>