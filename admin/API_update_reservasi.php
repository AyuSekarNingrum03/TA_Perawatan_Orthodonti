<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 1. Ambil semua data dari form
    $id_reservasi = $_POST['id_reservasi'] ?? null;
    $nama_pasien = $_POST['nama_pasien'] ?? null;
    $no_hp_pasien = $_POST['no_hp_pasien'] ?? null; // [BARU] Ambil No HP
    $id_dokter = $_POST['id_dokter'] ?? null;
    $tanggal_reservasi = $_POST['tanggal_reservasi'] ?? null;
    $jam_reservasi = $_POST['jam_reservasi'] ?? null;
    $agenda = $_POST['agenda'] ?? null;
    
    // 2. Validasi (Tambahkan cek empty no_hp_pasien)
    if (empty($id_reservasi) || empty($nama_pasien) || empty($no_hp_pasien) || empty($id_dokter) || empty($tanggal_reservasi) || empty($jam_reservasi) || empty($agenda)) {
        header("Location: edit_reservasi.php?id=" . $id_reservasi . "&status=error_form_kosong");
        exit;
    }

    // Saat di-reschedule, status kembali jadi 'Terkonfirmasi'
    $status_reservasi = 'Terkonfirmasi'; 
    
    // 3. Query UPDATE (Tambahkan kolom no_hp_pasien)
    $sql = "UPDATE reservasi SET 
                nama_pasien = ?, 
                no_hp_pasien = ?, 
                id_dokter = ?, 
                tanggal_reservasi = ?, 
                jam_reservasi = ?, 
                agenda = ?, 
                status_reservasi = ? 
            WHERE id_reservasi = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    
    // 4. Binding Parameter
    // Urutan: nama(s), no_hp(s), id_dokter(i), tgl(s), jam(s), agenda(s), status(s), id_res(i)
    // Tipe data menjadi: "ssissssi"
    mysqli_stmt_bind_param($stmt, "ssissssi", 
        $nama_pasien, 
        $no_hp_pasien, // [BARU] Bind No HP
        $id_dokter, 
        $tanggal_reservasi, 
        $jam_reservasi, 
        $agenda, 
        $status_reservasi,
        $id_reservasi
    );

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: reservasi_pasien.php?status=update_sukses");
        exit;
    } else {
        mysqli_stmt_close($stmt);
        // Debugging optional: tambahkan msg error sql
        header("Location: edit_reservasi.php?id=" . $id_reservasi . "&status=error_sql");
        exit;
    }
} else {
    // Jika diakses langsung, tendang ke halaman daftar
    header("Location: reservasi_pasien.php");
    exit;
}
?>