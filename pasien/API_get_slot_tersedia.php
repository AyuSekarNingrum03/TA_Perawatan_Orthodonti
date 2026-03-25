<?php
// FILE: API_get_slot_tersedia.php
session_start();
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json');

// Cek Login (Bisa login pasien atau admin/dokter)
if (!isset($_SESSION['is_login_pasien']) && !isset($_SESSION['is_login'])) {
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

$tanggal = $_GET['tanggal'] ?? null;
// Parameter exclude_id opsional (berguna jika fitur ini dipakai untuk edit jadwal sendiri)
$exclude_id = $_GET['exclude_id'] ?? null; 

if (!$tanggal) {
    echo json_encode(['error' => 'Tanggal tidak lengkap']);
    exit;
}

$available_slots = [];

try {
    // 1. Tentukan Hari & Grup Minggu (Logika Shift)
    $timestamp = strtotime($tanggal);
    $hari_terpilih = date('l', $timestamp);
    $hari_enum_map = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    $hari_db = $hari_enum_map[$hari_terpilih];
    
    // Asumsi: Minggu Ganjil (1,3) & Genap (2,4)
    $week_of_year = (int)date('W', $timestamp);
    $grup_minggu = ($week_of_year % 2 == 0) ? '2&4' : '1&3';

    // 2. Ambil Slot SIBUK dari 3 Tabel Sekaligus
    $booked_slots = [];

    // Query A: Tabel RESERVASI UMUM
    $sql_res = "SELECT id_dokter, jam_reservasi as jam FROM reservasi 
                WHERE tanggal_reservasi = '$tanggal' 
                AND status_reservasi NOT IN ('Dibatalkan', 'Ditolak')";
    if ($exclude_id) {
        $sql_res .= " AND id_reservasi != '$exclude_id'";
    }

    // Query B: Tabel PEMASANGAN BEHEL
    // (Asumsi durasi 1 jam, memblokir jam mulainya)
    $sql_pasang = "SELECT id_dokter, jam_pemasangan as jam FROM penjadwalan_behel 
                   WHERE tanggal_pemasangan = '$tanggal' 
                   AND status_pemasangan IN ('Terjadwal', 'Menunggu')";

    // Query C: Tabel JADWAL KONTROL BEHEL (Yang sebelumnya kurang)
    $sql_kontrol = "SELECT id_dokter, jam_kontrol as jam FROM jadwal_kontrol_behel 
                    WHERE tanggal_kontrol = '$tanggal' 
                    AND status_kontrol = 'Terjadwal'";

    // Gabungkan ketiga query dengan UNION ALL agar efisien
    $sql_gabungan = "$sql_res UNION ALL $sql_pasang UNION ALL $sql_kontrol";

    $result_booked = mysqli_query($conn, $sql_gabungan);

    if (!$result_booked) {
        throw new Exception("Error Database: " . mysqli_error($conn));
    }

    while ($row = mysqli_fetch_assoc($result_booked)) {
        // Format jam ke H:i:s agar konsisten untuk perbandingan string array
        $jam_sibuk = date('H:i:s', strtotime($row['jam']));
        
        // Tandai slot ini sebagai sibuk
        // Struktur: $booked_slots[ID_DOKTER][JAM] = true
        $booked_slots[$row['id_dokter']][$jam_sibuk] = true;
    }

    // 3. Ambil Shift Dokter yang Aktif pada Hari & Minggu Tersebut
    $sql_shift = "SELECT d.id_dokter, d.nama_lengkap, js.jam_mulai, js.jam_selesai
                  FROM jadwal_dokter jd
                  JOIN jadwal_shift js ON jd.id_shift = js.id_shift
                  JOIN master_dokter d ON jd.id_dokter = d.id_dokter
                  WHERE jd.hari = ? 
                    AND js.grup_minggu = ?
                    AND d.status_dokter = 'Aktif'";
    
    $stmt_shift = mysqli_prepare($conn, $sql_shift);
    mysqli_stmt_bind_param($stmt_shift, "ss", $hari_db, $grup_minggu);
    mysqli_stmt_execute($stmt_shift);
    $result_all_shifts = mysqli_stmt_get_result($stmt_shift);

    // 4. Generate Slot Waktu & Filter dengan Data Sibuk
    while ($shift = mysqli_fetch_assoc($result_all_shifts)) {
        $id_dokter = $shift['id_dokter'];
        $nama_lengkap = $shift['nama_lengkap']; 
        
        $start = new DateTime($shift['jam_mulai']);
        $end = new DateTime($shift['jam_selesai']);

        // Loop per jam (Interval 1 Jam)
        while ($start < $end) {
            $current_slot_time_full = $start->format('H:i:s'); // Format untuk cek array (H:i:s)
            $current_slot_display = $start->format('H:i');     // Format untuk ditampilkan (H:i)
            
            // Cek apakah slot ini ada di daftar BOOKED
            if (!isset($booked_slots[$id_dokter][$current_slot_time_full])) {
                $available_slots[] = [
                    'id_dokter' => $id_dokter,
                    'nama_lengkap' => $nama_lengkap, 
                    'jam' => $current_slot_display
                ];
            }
            
            // Tambah 1 jam
            $start->add(new DateInterval('PT1H')); 
        }
    }
    
    mysqli_stmt_close($stmt_shift);
    
    echo json_encode($available_slots);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>