<?php
// API_simpan_pembayaran.php
// VERSI PERBAIKAN: Cek Pelunasan Global

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
session_start();
require '../koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pembayaran_dan_cicilan.php");
    exit;
}

// 1. Tangkap Data
$id_tagihan     = $_POST['id_tagihan']; 
$tanggal        = $_POST['tanggal_bayar'];
$nominal        = str_replace('.', '', $_POST['nominal_bayar']); // Hapus format ribuan
$denda          = !empty($_POST['denda']) ? str_replace('.', '', $_POST['denda']) : 0;
$metode         = $_POST['metode_pembayaran'];
$status_verif   = $_POST['status_verifikasi'] ?? 'Pending';
$keterangan     = !empty($_POST['keterangan']) ? htmlspecialchars($_POST['keterangan']) : 'Pembayaran via Admin';

// 2. Upload Bukti
$nama_file_bukti = null;
if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_OK) {
    $ext = pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION);
    $nama_file_bukti = "bukti_" . time() . "_" . uniqid() . "." . $ext;
    if (!is_dir("../uploads/bukti_pembayaran")) mkdir("../uploads/bukti_pembayaran", 0777, true);
    move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], "../uploads/bukti_pembayaran/" . $nama_file_bukti);
}

mysqli_begin_transaction($conn);

try {
    // 3. Insert Pembayaran
    $sql_insert = "INSERT INTO pembayaran_cicilan 
                   (id_tagihan, tanggal_bayar, nominal_bayar, denda, metode_pembayaran, bukti_pembayaran, status_verifikasi, keterangan, tgl_input) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = mysqli_prepare($conn, $sql_insert);
    mysqli_stmt_bind_param($stmt, "isdissss", $id_tagihan, $tanggal, $nominal, $denda, $metode, $nama_file_bukti, $status_verif, $keterangan);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // ==================================================================================
    // LOGIKA CERDAS: CEK PELUNASAN GLOBAL (PER JADWAL, BUKAN PER ITEM TAGIHAN)
    // ==================================================================================

    // A. Ambil ID Jadwal Induk dari id_tagihan yang baru dibayar
    $q_induk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_jadwal_behel FROM tagihan_behel WHERE id_tagihan = '$id_tagihan'"));
    $id_jadwal_behel = $q_induk['id_jadwal_behel'];

    // B. Hitung TOTAL Biaya yang harus dibayar (Kontrak Awal)
    $q_total_biaya = mysqli_fetch_assoc(mysqli_query($conn, "SELECT total_biaya_disepakati FROM penjadwalan_behel WHERE id_jadwal_behel = '$id_jadwal_behel'"));
    $total_kontrak = $q_total_biaya['total_biaya_disepakati'];

    // C. Hitung TOTAL Uang yang SUDAH Masuk untuk Jadwal ini (Gabungan semua tagihan)
    //    Kita join pembayaran -> tagihan -> jadwal
    $q_total_bayar = "SELECT SUM(pc.nominal_bayar) as total_masuk 
                      FROM pembayaran_cicilan pc
                      JOIN tagihan_behel tb ON pc.id_tagihan = tb.id_tagihan
                      WHERE tb.id_jadwal_behel = '$id_jadwal_behel' 
                      AND pc.status_verifikasi = 'Diterima'";
    $row_bayar = mysqli_fetch_assoc(mysqli_query($conn, $q_total_bayar));
    $total_uang_masuk = $row_bayar['total_masuk'] ?? 0;

    // D. KEPUTUSAN: Apakah Uang Masuk >= Total Kontrak?
    if ($total_uang_masuk >= $total_kontrak) {
        
        // KASUS 1: LUNAS SEMUA (Seperti kasus Jessica)
        // Update SEMUA tagihan milik jadwal ini jadi 'Lunas', tidak peduli tagihan ke berapa
        $sql_lunas_all = "UPDATE tagihan_behel SET status_tagihan = 'Lunas' WHERE id_jadwal_behel = ?";
        $stmt_all = mysqli_prepare($conn, $sql_lunas_all);
        mysqli_stmt_bind_param($stmt_all, "i", $id_jadwal_behel);
        mysqli_stmt_execute($stmt_all);

        // Update status master jadwal juga (opsional, untuk kerapian)
        // (Pastikan kolom status_pembayaran masih ada di tabel penjadwalan_behel jika ingin update ini)
        // mysqli_query($conn, "UPDATE penjadwalan_behel SET status_pembayaran = 'Lunas' WHERE id_jadwal_behel = '$id_jadwal_behel'");

    } else {
        
        // KASUS 2: BELUM LUNAS TOTAL (Cek per item seperti biasa)
        // Cek apakah tagihan SPESIFIK ini sudah lunas?
        $q_cek_item = "SELECT nominal_tagihan FROM tagihan_behel WHERE id_tagihan = '$id_tagihan'";
        $d_cek_item = mysqli_fetch_assoc(mysqli_query($conn, $q_cek_item));
        $target_item = $d_cek_item['nominal_tagihan'];

        // Hitung uang masuk KHUSUS tagihan ini
        $q_sum_item = "SELECT SUM(nominal_bayar) as item_masuk FROM pembayaran_cicilan WHERE id_tagihan = '$id_tagihan' AND status_verifikasi = 'Diterima'";
        $d_sum_item = mysqli_fetch_assoc(mysqli_query($conn, $q_sum_item));
        
        if (($d_sum_item['item_masuk'] ?? 0) >= $target_item) {
            mysqli_query($conn, "UPDATE tagihan_behel SET status_tagihan = 'Lunas' WHERE id_tagihan = '$id_tagihan'");
        }
    }

    mysqli_commit($conn);
    header("Location: rincian_pembayaran_pasien.php?id=$id_jadwal_behel&status=sukses");
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo "<script>alert('Gagal: " . $e->getMessage() . "'); window.history.back();</script>";
}
?>