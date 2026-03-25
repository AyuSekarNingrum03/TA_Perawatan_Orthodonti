<?php
// API_tambah_jadwal_behel.php
// FIXED: Password Default Pasien = 12345678

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
session_start();
require '../koneksi.php';

// 1. Cek Login
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: penjadwalan_pasang_behel.php");
    exit;
}

// 2. Mulai Transaksi Database
mysqli_begin_transaction($conn);

try {
    $id_reservasi = !empty($_POST['id_reservasi']) ? $_POST['id_reservasi'] : NULL;

    // ============================================================
    // LANGKAH 1: SIMPAN DATA PASIEN (master_pasien)
    // ============================================================
    
    // Ambil data POST
    $no_rm          = $_POST['no_rm'];
    $nik            = $_POST['nik'];
    $nama_lengkap   = $_POST['nama_lengkap'];
    $tanggal_lahir  = $_POST['tanggal_lahir'];
    $jenis_kelamin  = $_POST['jenis_kelamin'];
    $alamat         = $_POST['alamat'];
    $no_hp          = $_POST['no_hp'];
    $email          = !empty($_POST['email']) ? $_POST['email'] : NULL;
    
    // Data Wali & Medis (Optional)
    $nama_wali      = !empty($_POST['nama_wali']) ? $_POST['nama_wali'] : NULL;
    $hubungan_wali  = !empty($_POST['hubungan_wali']) ? $_POST['hubungan_wali'] : NULL;
    $no_hp_wali     = !empty($_POST['no_hp_wali']) ? $_POST['no_hp_wali'] : NULL;
    $alergi_obat    = $_POST['alergi_obat'] ?? 'Tidak Ada';
    $obat_dikonsumsi= $_POST['obat_dikonsumsi'] ?? 'Tidak Ada';

    // Gabung Checkbox Penyakit
    $penyakit_arr = $_POST['penyakit'] ?? [];
    if (!empty($_POST['penyakit_lainnya_text'])) $penyakit_arr[] = "Lainnya: " . $_POST['penyakit_lainnya_text'];
    $penyakit_sistemik = !empty($penyakit_arr) ? implode(", ", $penyakit_arr) : "Tidak Ada";

    // Gabung Checkbox Alergi
    $alergi_arr = $_POST['alergi_lain'] ?? [];
    if (!empty($_POST['alergi_lainnya_text'])) $alergi_arr[] = "Lainnya: " . $_POST['alergi_lainnya_text'];
    $alergi_lainnya = !empty($alergi_arr) ? implode(", ", $alergi_arr) : "Tidak Ada";

    // [FIXED] SET PASSWORD DEFAULT: 12345678
    // Menggunakan MD5 agar fix dan sesuai standar login umum
    $password_default = md5('12345678'); 

    // INSERT PASIEN (Kolom password_pasien ditambahkan di akhir)
    $sql_pasien = "INSERT INTO master_pasien 
                   (no_rm, nik, nama_lengkap, tanggal_lahir, jenis_kelamin, alamat, no_hp, email, 
                    nama_wali, hubungan_wali, no_hp_wali, 
                    alergi_obat, alergi_lainnya, penyakit_sistemik, obat_dikonsumsi, password_pasien) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt1 = mysqli_prepare($conn, $sql_pasien);
    // Total ada 16 parameter string ("s")
    mysqli_stmt_bind_param($stmt1, "ssssssssssssssss", 
        $no_rm, $nik, $nama_lengkap, $tanggal_lahir, $jenis_kelamin, $alamat, $no_hp, $email,
        $nama_wali, $hubungan_wali, $no_hp_wali,
        $alergi_obat, $alergi_lainnya, $penyakit_sistemik, $obat_dikonsumsi,
        $password_default // <-- Password masuk sini
    );
    mysqli_stmt_execute($stmt1);
    $id_pasien_baru = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt1);


    // ============================================================
    // LANGKAH 2: SIMPAN JADWAL (penjadwalan_behel)
    // ============================================================

    $id_dokter          = $_POST['id_dokter'];
    $id_paket           = $_POST['id_paket'];
    $tanggal_pemasangan = $_POST['tanggal_pemasangan'];
    $jam_pemasangan     = $_POST['jam_pemasangan'];
    $total_biaya        = $_POST['total_biaya']; 
    $jenis_bayar_ui     = $_POST['jenis_pembayaran_ui']; // Lunas atau Cicil

    // Tentukan Jumlah Termin
    if ($jenis_bayar_ui == 'Lunas') {
        $termin_cicilan = 1; // Lunas dianggap 1x bayar
    } else {
        $termin_cicilan = $_POST['jumlah_cicilan_total']; // 3, 6, atau 12
    }

    $status_pemasangan = 'Terjadwal';

    // INSERT JADWAL
    $sql_jadwal = "INSERT INTO penjadwalan_behel 
                   (id_reservasi, id_pasien, id_dokter, id_paket, tanggal_pemasangan, jam_pemasangan, 
                    status_pemasangan, total_biaya_disepakati, termin_cicilan, hari_jatuh_tempo) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 20)"; // Default jatuh tempo tgl 20

    $stmt2 = mysqli_prepare($conn, $sql_jadwal);
    mysqli_stmt_bind_param($stmt2, "iiiisssii", 
        $id_reservasi, $id_pasien_baru, $id_dokter, $id_paket, 
        $tanggal_pemasangan, $jam_pemasangan, $status_pemasangan, 
        $total_biaya, $termin_cicilan
    );
    mysqli_stmt_execute($stmt2);
    $id_jadwal_baru = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt2);


    // ============================================================
    // LANGKAH 3: GENERATE TAGIHAN OTOMATIS (tagihan_behel)
    // ============================================================
    
    // Hitung nominal per termin (pembulatan ke atas)
    $nominal_per_bulan = ceil($total_biaya / $termin_cicilan);

    $sql_tagihan = "INSERT INTO tagihan_behel (id_jadwal_behel, tenor_ke, tgl_jatuh_tempo, nominal_tagihan, status_tagihan) VALUES (?, ?, ?, ?, ?)";
    $stmt_tagihan = mysqli_prepare($conn, $sql_tagihan);

    $id_tagihan_pertama = null; 

    for ($i = 1; $i <= $termin_cicilan; $i++) {
        
        $tenor_ke = $i;
        $status_tagihan_db = 'Belum Lunas';
        
        // Logika Tanggal Jatuh Tempo
        if ($i == 1) {
            // Cicilan 1 (DP) = Jatuh tempo di HARI PEMASANGAN
            $tgl_jatuh_tempo = $tanggal_pemasangan;
        } else {
            // Cicilan 2 dst = Jatuh tempo tanggal 20 bulan berikutnya
            $tgl_temp = new DateTime($tanggal_pemasangan);
            $tgl_temp->modify("+" . ($i - 1) . " month");
            $tgl_temp->setDate($tgl_temp->format('Y'), $tgl_temp->format('m'), 20); // Set tgl 20
            $tgl_jatuh_tempo = $tgl_temp->format('Y-m-d');
        }

        // Eksekusi Insert Tagihan
        mysqli_stmt_bind_param($stmt_tagihan, "iisds", $id_jadwal_baru, $tenor_ke, $tgl_jatuh_tempo, $nominal_per_bulan, $status_tagihan_db);
        mysqli_stmt_execute($stmt_tagihan);
        
        // Simpan ID Tagihan Pertama
        if ($i == 1) {
            $id_tagihan_pertama = mysqli_insert_id($conn);
        }
    }
    mysqli_stmt_close($stmt_tagihan);


    // ============================================================
    // LANGKAH 4: OTOMATIS BAYAR CICILAN KE-1 (DP / LUNAS)
    // ============================================================
    
    // Pastikan ID Tagihan Pertama ada
    if ($id_tagihan_pertama) {
        $tgl_bayar_sekarang = date('Y-m-d H:i:s');
        $metode_bayar_awal = "Tunai (Loket)"; 
        
        // 1. Insert ke tabel pembayaran_cicilan
        $sql_bayar = "INSERT INTO pembayaran_cicilan (id_tagihan, tanggal_bayar, nominal_bayar, metode_pembayaran, status_verifikasi, keterangan) 
                      VALUES (?, ?, ?, ?, 'Diterima', 'Pembayaran Awal / DP')";
        $stmt_bayar = mysqli_prepare($conn, $sql_bayar);
        mysqli_stmt_bind_param($stmt_bayar, "isds", $id_tagihan_pertama, $tgl_bayar_sekarang, $nominal_per_bulan, $metode_bayar_awal);
        mysqli_stmt_execute($stmt_bayar);
        mysqli_stmt_close($stmt_bayar);

        // 2. Update status tagihan ke-1 jadi 'Lunas'
        $sql_update_tagihan = "UPDATE tagihan_behel SET status_tagihan = 'Lunas' WHERE id_tagihan = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update_tagihan);
        mysqli_stmt_bind_param($stmt_update, "i", $id_tagihan_pertama);
        mysqli_stmt_execute($stmt_update);
        mysqli_stmt_close($stmt_update);
    }


    // ============================================================
    // LANGKAH 5: UPDATE STATUS RESERVASI (Jika ada)
    // ============================================================
    if (!empty($id_reservasi)) {
        $sql_update_res = "UPDATE reservasi SET status_reservasi = 'Selesai' WHERE id_reservasi = ?";
        $stmt3 = mysqli_prepare($conn, $sql_update_res);
        mysqli_stmt_bind_param($stmt3, "i", $id_reservasi);
        mysqli_stmt_execute($stmt3);
        mysqli_stmt_close($stmt3);
    }

    // ============================================================
    // LANGKAH 6: COMMIT (Simpan Permanen)
    // ============================================================
    mysqli_commit($conn);
    
    // Redirect Sukses
    header("Location: penjadwalan_pasang_behel.php?status=sukses_input");
    exit;

} catch (Exception $e) {
    // Rollback jika error
    mysqli_rollback($conn);
    die("<h3>Terjadi Kesalahan!</h3><p>Data gagal disimpan: " . htmlspecialchars($e->getMessage()) . "</p><p><a href='javascript:history.back()'>Kembali</a></p>");
}
?>