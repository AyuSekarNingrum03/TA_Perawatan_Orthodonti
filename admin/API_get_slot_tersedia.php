<?php
// FILE: API_get_slot_tersedia.php
session_start();
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json');

if (!isset($_SESSION['is_login'])) {
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

$tanggal = $_GET['tanggal'] ?? null;
// PARAMETER BARU: Supaya saat edit, jadwal sendiri tidak dianggap bentrok
$exclude_id = $_GET['exclude_id'] ?? null; 

if (!$tanggal) {
    echo json_encode(['error' => 'Tanggal tidak lengkap']);
    exit;
}

$available_slots = [];

try {
    // 1. Tentukan Hari & Grup Minggu (TETAP SAMA)
    $timestamp = strtotime($tanggal);
    $hari_terpilih = date('l', $timestamp);
    $hari_enum_map = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    $hari_db = $hari_enum_map[$hari_terpilih];
    
    $week_of_year = (int)date('W', $timestamp);
    $grup_minggu = ($week_of_year % 2 == 0) ? '2&4' : '1&3';

    // 2. Ambil Slot SIBUK dari 3 Tabel (REVISI UTAMA)
    $booked_slots = [];

    // Query A: Dari Tabel RESERVASI UMUM
    // Ambil jam reservasi yang aktif (tidak batal, tidak ditolak)
    $sql_res = "SELECT id_dokter, jam_reservasi as jam FROM reservasi 
                WHERE tanggal_reservasi = '$tanggal' 
                AND status_reservasi NOT IN ('Dibatalkan', 'Ditolak')";
    
    if ($exclude_id) {
        // Jika sedang edit reservasi, jangan anggap reservasi ini sebagai 'sibuk'
        $sql_res .= " AND id_reservasi != '$exclude_id'";
    }

    // Query B: Dari Tabel PEMASANGAN BEHEL
    // Pemasangan behel biasanya butuh waktu lama, tapi disini kita blok jam mulainya dulu
    // (Idealnya memblokir durasi, tapi untuk simplifikasi kita blok jam start)
    $sql_pasang = "SELECT id_dokter, jam_pemasangan as jam FROM penjadwalan_behel 
                   WHERE tanggal_pemasangan = '$tanggal' 
                   AND status_pemasangan IN ('Terjadwal', 'Menunggu')";

    // Query C: Dari Tabel JADWAL KONTROL BEHEL
    $sql_kontrol = "SELECT id_dokter, jam_kontrol as jam FROM jadwal_kontrol_behel 
                    WHERE tanggal_kontrol = '$tanggal' 
                    AND status_kontrol = 'Terjadwal'";

    // Gabungkan ketiga query (UNION ALL biar cepat)
    $sql_gabungan = "$sql_res UNION ALL $sql_pasang UNION ALL $sql_kontrol";

    $result_booked = mysqli_query($conn, $sql_gabungan);

    while ($row = mysqli_fetch_assoc($result_booked)) {
        // Format jam ke H:i:s agar konsisten
        $jam_sibuk = date('H:i:s', strtotime($row['jam']));
        $booked_slots[$row['id_dokter']][$jam_sibuk] = true;
    }

    // 3. Ambil Shift Dokter (TETAP SAMA)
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

    // 4. Generate Slot & Filter (TETAP SAMA)
    while ($shift = mysqli_fetch_assoc($result_all_shifts)) {
        $id_dokter = $shift['id_dokter'];
        $nama_lengkap = $shift['nama_lengkap']; 
        
        $start = new DateTime($shift['jam_mulai']);
        $end = new DateTime($shift['jam_selesai']);

        while ($start < $end) {
            $current_slot_time = $start->format('H:i:s');
            
            // Cek apakah slot ini ada di daftar BOOKED (dari 3 tabel tadi)
            if (!isset($booked_slots[$id_dokter][$current_slot_time])) {
                $available_slots[] = [
                    'id_dokter' => $id_dokter,
                    'nama_lengkap' => $nama_lengkap, 
                    'jam' => $start->format('H:i') 
                ];
            }
            $start->add(new DateInterval('PT1H')); 
        }
    }
    mysqli_stmt_close($stmt_shift);
    
    echo json_encode($available_slots);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>