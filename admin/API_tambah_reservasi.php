<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // [PERBAIKAN] Mengambil data post termasuk 'no_hp_pasien'
    $nama_pasien = $_POST['nama_pasien'] ?? null;
    $no_hp_pasien = $_POST['no_hp_pasien'] ?? null;
    $id_dokter = $_POST['id_dokter'] ?? null;
    $tanggal_reservasi = $_POST['tanggal_reservasi'] ?? null;
    $jam_reservasi = $_POST['jam_reservasi'] ?? null;
    $agenda = $_POST['agenda'] ?? null;
    
    // [PERBAIKAN] Validasi kelengkapan data
    if (empty($nama_pasien) || empty($no_hp_pasien) || empty($id_dokter) || empty($tanggal_reservasi) || empty($jam_reservasi) || empty($agenda)) {
        header("Location: tambah_reservasi.php?status=error_form_kosong");
        exit;
    }

    $status_reservasi = 'Terkonfirmasi';
    
    // [PERBAIKAN] Query INSERT ditambahkan kolom 'no_hp_pasien'
    $sql = "INSERT INTO reservasi 
                (nama_pasien, no_hp_pasien, id_dokter, tanggal_reservasi, jam_reservasi, agenda, status_reservasi, tgl_dibuat) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = mysqli_prepare($conn, $sql);
    
    // [PERBAIKAN] Binding parameter
    // s = string, i = integer
    // Urutan: nama_pasien(s), no_hp_pasien(s), id_dokter(i), tanggal(s), jam(s), agenda(s), status(s)
    // Tipe string menjadi: "ssissss"
    mysqli_stmt_bind_param($stmt, "ssissss", 
        $nama_pasien, $no_hp_pasien, $id_dokter, $tanggal_reservasi, $jam_reservasi, $agenda, $status_reservasi
    );

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: reservasi_pasien.php?status=tambah_sukses");
        exit;
    } else {
        mysqli_stmt_close($stmt);
        header("Location: tambah_reservasi.php?status=error_sql");
        exit;
    }
} else {
    header("Location: reservasi_pasien.php");
    exit;
}
?>