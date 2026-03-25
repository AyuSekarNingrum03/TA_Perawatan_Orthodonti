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
    
    // Ambil Data Diri & Kontak (10 data)
    $no_rm = $_POST['no_rm'] ?? null;
    $nik = $_POST['nik'] ?? null;
    $nama_lengkap = $_POST['nama_lengkap'] ?? null;
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? null;
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? null;
    $alamat = $_POST['alamat'] ?? null;
    $no_hp = $_POST['no_hp'] ?? null;
    $email = !empty($_POST['email']) ? $_POST['email'] : null; // Boleh null
    $nama_wali = !empty($_POST['nama_wali']) ? $_POST['nama_wali'] : null; // Boleh null
    $hubungan_wali = !empty($_POST['hubungan_wali']) ? $_POST['hubungan_wali'] : null; // Boleh null
    $no_hp_wali = !empty($_POST['no_hp_wali']) ? $_POST['no_hp_wali'] : null; // Boleh null

    // Ambil Riwayat Medis (4 data)
    $alergi_obat = $_POST['alergi_obat'] ?? 'Tidak Ada';
    $obat_dikonsumsi = $_POST['obat_dikonsumsi'] ?? 'Tidak Ada';

    // --- PROSES DATA HYBRID (CHECKBOX & TEXT) ---

    // 1. Proses Penyakit Sistemik
    $penyakit_list = $_POST['penyakit'] ?? []; // Ambil array checkbox
    $penyakit_lainnya = $_POST['penyakit_lainnya'] ?? ''; // Ambil text "Lainnya"
    if (!empty($penyakit_lainnya)) {
        $penyakit_list[] = $penyakit_lainnya; // Gabungkan text ke array
    }
    // Gabungkan array jadi string, pisahkan dengan koma
    $penyakit_sistemik_final = (empty($penyakit_list)) ? 'Tidak Ada' : implode(', ', $penyakit_list);

    // 2. Proses Alergi Lainnya
    $alergi_lain_list = $_POST['alergi_lain'] ?? []; // Ambil array checkbox
    $alergi_lainnya_text = $_POST['alergi_lainnya_text'] ?? ''; // Ambil text "Lainnya"
    if (!empty($alergi_lainnya_text)) {
        $alergi_lain_list[] = $alergi_lainnya_text; // Gabungkan text ke array
    }
    // Gabungkan array jadi string
    $alergi_lainnya_final = (empty($alergi_lain_list)) ? 'Tidak Ada' : implode(', ', $alergi_lain_list);

    // --- AKHIR PROSES DATA HYBRID ---


    // 3. Validasi Sederhana (Sisi Server)
    if (empty($no_rm) || empty($nik) || empty($nama_lengkap) || empty($tanggal_lahir) || empty($jenis_kelamin) || empty($alamat) || empty($no_hp)) {
        header("Location: tambah_pasien.php?status=error_form_kosong");
        exit;
    }

    // 4. Siapkan SQL (Gunakan Prepared Statement)
    // Nama kolom di DB harus sesuai dengan SQL Final kita (15 kolom + 1 id)
    $sql = "INSERT INTO master_pasien (
                no_rm, nik, nama_lengkap, tanggal_lahir, jenis_kelamin, 
                alamat, no_hp, email, nama_wali, hubungan_wali ,no_hp_wali, 
                alergi_obat, alergi_lainnya, penyakit_sistemik, obat_dikonsumsi, 
                tgl_pendaftaran
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt === false) {
        // Gagal prepare statement
        header("Location: tambah_pasien.php?status=error_sql_prepare");
        exit;
    }

    // Bind 14 parameter
    mysqli_stmt_bind_param($stmt, "ssssssssssssss",
        $no_rm, $nik, $nama_lengkap, $tanggal_lahir, $jenis_kelamin,
        $alamat, $no_hp, $email, $nama_wali, $hubungan_wali, $no_hp_wali,
        $alergi_obat, $alergi_lainnya_final, $penyakit_sistemik_final, $obat_dikonsumsi
    );

    // 5. Eksekusi
    try {
        if (mysqli_stmt_execute($stmt)) {
            // Berhasil
            mysqli_stmt_close($stmt);
            header("Location: master_pasien.php?status=tambah_sukses");
            exit;
        } else {
            // Gagal eksekusi
            $error_code = mysqli_errno($conn);
            if ($error_code == 1062) { // Error Duplikat (NIK atau No. RM)
                header("Location: tambah_pasien.php?status=error_duplikat");
                exit;
            } else {
                throw new Exception(mysqli_stmt_error($stmt));
            }
        }
    } catch (Exception $e) {
        // Error SQL lainnya
        mysqli_stmt_close($stmt);
        // Catat error (opsional)
        // error_log($e->getMessage()); 
        header("Location: tambah_pasien.php?status=error_sql");
        exit;
    }

} else {
    // Jika bukan metode POST
    header("Location: tambah_pasien.php");
    exit;
}
?>