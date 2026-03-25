<?php
// FILE: API_tambah_kontrol_pasien.php
session_start();
require '../koneksi.php';

// 1. CEK KEAMANAN: Pastikan Pasien Login
if (!isset($_SESSION['id_pasien'])) {
    header("Location: index.php");
    exit;
}

$id_pasien = $_SESSION['id_pasien'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 2. AMBIL DATA DARI FORM
    $tanggal_kontrol = $_POST['tanggal_reservasi'] ?? null;
    $id_dokter       = $_POST['id_dokter'] ?? null;
    $jam_kontrol     = $_POST['jam_reservasi'] ?? null;
    $keluhan         = $_POST['keluhan_tambahan'] ?? '';
    
    // Validasi input wajib
    if (empty($tanggal_kontrol) || empty($id_dokter) || empty($jam_kontrol)) {
        header("Location: tambah_jadwal_kontrol.php?status=gagal&pesan=Data tidak lengkap");
        exit;
    }

    // 3. CARI ID_JADWAL_BEHEL (ID Induk)
    $query_behel = "SELECT id_jadwal_behel FROM penjadwalan_behel 
                    WHERE id_pasien = ? 
                    ORDER BY id_jadwal_behel DESC LIMIT 1";
    
    $stmt_behel = mysqli_prepare($conn, $query_behel);
    mysqli_stmt_bind_param($stmt_behel, "i", $id_pasien);
    mysqli_stmt_execute($stmt_behel);
    $res_behel = mysqli_stmt_get_result($stmt_behel);
    $data_behel = mysqli_fetch_assoc($res_behel);

    if (!$data_behel) {
        header("Location: jadwal_kontrol.php?status=gagal&pesan=Data pemasangan behel tidak ditemukan");
        exit;
    }

    $id_jadwal_behel = $data_behel['id_jadwal_behel'];

    // 4. HITUNG KONTROL KE-BERAPA (Auto Number)
    $query_urutan = "SELECT MAX(kontrol_ke) as terakhir FROM jadwal_kontrol_behel 
                     WHERE id_jadwal_behel = ?";
    
    $stmt_urut = mysqli_prepare($conn, $query_urutan);
    mysqli_stmt_bind_param($stmt_urut, "i", $id_jadwal_behel);
    mysqli_stmt_execute($stmt_urut);
    $res_urut = mysqli_stmt_get_result($stmt_urut);
    $data_urut = mysqli_fetch_assoc($res_urut);

    $kontrol_ke = ($data_urut['terakhir']) ? $data_urut['terakhir'] + 1 : 1;

    // 5. INSERT KE DATABASE (PERBAIKAN DISINI)
    // Kita tambahkan kolom 'id_pasien' karena database mewajibkannya (Foreign Key)
    $status = 'Terjadwal';
    $jenis  = 'Rutin'; 

    $sql_insert = "INSERT INTO jadwal_kontrol_behel 
                   (id_pasien, id_jadwal_behel, id_dokter, tanggal_kontrol, jam_kontrol, kontrol_ke, keluhan, status_kontrol, jenis_kontrol) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt_ins = mysqli_prepare($conn, $sql_insert);
    
    // Binding: 
    // i (id_pasien), i (id_jadwal_behel), i (id_dokter), s (tgl), s (jam), i (ke), s (keluhan), s (status), s (jenis)
    // Total: "iiissssss" (9 parameter)
    mysqli_stmt_bind_param($stmt_ins, "iiissssss", 
        $id_pasien,         // <--- TAMBAHAN: ID Pasien
        $id_jadwal_behel, 
        $id_dokter, 
        $tanggal_kontrol, 
        $jam_kontrol, 
        $kontrol_ke, 
        $keluhan, 
        $status, 
        $jenis
    );

    if (mysqli_stmt_execute($stmt_ins)) {
        mysqli_stmt_close($stmt_ins);
        header("Location: jadwal_kontrol.php?status=sukses");
        exit;
    } else {
        // Tampilkan error SQL untuk debugging jika masih gagal
        $error = mysqli_stmt_error($stmt_ins);
        mysqli_stmt_close($stmt_ins);
        // Hapus baris di bawah ini nanti kalau sudah fix, ganti redirect header
        die("Error SQL: " . $error); 
    }

} else {
    header("Location: jadwal_kontrol.php");
    exit;
}
?>