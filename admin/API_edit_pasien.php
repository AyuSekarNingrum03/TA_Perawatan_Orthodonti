<?php
session_start();
require '../koneksi.php';

// 1. Cek Login
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

// 2. Cek apakah ini metode POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil Data Diri & Kontak (10 data + 1 ID)
    $id_pasien = $_POST['id_pasien'] ?? null; // ID Pasien
    $nama_lengkap = $_POST['nama_lengkap'] ?? null;
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? null;
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? null;
    $alamat = $_POST['alamat'] ?? null;
    $no_hp = $_POST['no_hp'] ?? null;
    $email = !empty($_POST['email']) ? $_POST['email'] : null;
    $nama_wali = !empty($_POST['nama_wali']) ? $_POST['nama_wali'] : null;
    $hubungan_wali = !empty($_POST['hubungan_wali']) ? $_POST['hubungan_wali'] : null;
    $no_hp_wali = !empty($_POST['no_hp_wali']) ? $_POST['no_hp_wali'] : null;
    
    // (NIK dan no_rm tidak diambil karena readonly)

    // Ambil Riwayat Medis (4 data)
    $alergi_obat = $_POST['alergi_obat'] ?? 'Tidak Ada';
    $obat_dikonsumsi = $_POST['obat_dikonsumsi'] ?? 'Tidak Ada';

    // --- PROSES DATA HYBRID (CHECKBOX & TEXT) ---
    // Logika ini sama persis dengan API_tambah_pasien.php

    // 1. Proses Penyakit Sistemik
    $penyakit_list = $_POST['penyakit'] ?? []; 
    $penyakit_lainnya = $_POST['penyakit_lainnya'] ?? ''; 
    if (!empty($penyakit_lainnya)) {
        $penyakit_list[] = $penyakit_lainnya; 
    }
    $penyakit_sistemik_final = (empty($penyakit_list)) ? 'Tidak Ada' : implode(', ', $penyakit_list);

    // 2. Proses Alergi Lainnya
    $alergi_lain_list = $_POST['alergi_lain'] ?? []; 
    $alergi_lainnya_text = $_POST['alergi_lainnya_text'] ?? ''; 
    if (!empty($alergi_lainnya_text)) {
        $alergi_lain_list[] = $alergi_lainnya_text;
    }
    $alergi_lainnya_final = (empty($alergi_lain_list)) ? 'Tidak Ada' : implode(', ', $alergi_lain_list);

    // --- AKHIR PROSES DATA HYBRID ---


    // 3. Validasi Sederhana
    if (empty($id_pasien) || empty($nama_lengkap) || empty($tanggal_lahir) || empty($jenis_kelamin) || empty($alamat) || empty($no_hp)) {
        header("Location: edit_pasien.php?id_pasien=" . $id_pasien . "&status=error_form_kosong");
        exit;
    }

    // 4. Siapkan SQL UPDATE
    $sql = "UPDATE master_pasien SET 
                nama_lengkap = ?, 
                tanggal_lahir = ?, 
                jenis_kelamin = ?, 
                alamat = ?, 
                no_hp = ?, 
                email = ?, 
                nama_wali = ?, 
                hubungan_wali = ?,
                no_hp_wali = ?, 
                alergi_obat = ?, 
                alergi_lainnya = ?, 
                penyakit_sistemik = ?, 
                obat_dikonsumsi = ?
            WHERE id_pasien = ?"; // 12 kolom di SET, 1 di WHERE
    
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt === false) {
        header("Location: edit_pasien.php?id_pasien=" . $id_pasien . "&status=error_sql_prepare");
        exit;
    }

    // Bind 13 parameter (12 string, 1 int)
    mysqli_stmt_bind_param($stmt, "sssssssssssssi",
        $nama_lengkap, $tanggal_lahir, $jenis_kelamin,
        $alamat, $no_hp, $email, $nama_wali, $hubungan_wali, $no_hp_wali,
        $alergi_obat, $alergi_lainnya_final, $penyakit_sistemik_final, $obat_dikonsumsi,
        $id_pasien // ID di akhir untuk WHERE
    );

    // 5. Eksekusi
    if (mysqli_stmt_execute($stmt)) {
        // Berhasil
        mysqli_stmt_close($stmt);
        header("Location: master_pasien.php?status=edit_sukses");
        exit;
    } else {
        // Gagal
        mysqli_stmt_close($stmt);
        header("Location: edit_pasien.php?id_pasien=" . $id_pasien . "&status=error_sql");
        exit;
    }

} else {
    // Jika bukan metode POST
    header("Location: master_pasien.php");
    exit;
}
?>