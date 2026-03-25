<?php
// FILE: API_get_jadwal_jam.php
session_start();
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json');

// 1. Cek Login
if (!isset($_SESSION['is_login'])) {
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

// 2. Ambil data dari JavaScript (Fetch)
$id_dokter = $_GET['id_dokter'] ?? null;
$tanggal = $_GET['tanggal'] ?? null;

if (empty($id_dokter) || empty($tanggal)) {
    echo json_encode(['error' => 'ID Dokter atau Tanggal tidak lengkap']);
    exit;
}

try {
    // 3. Tentukan Hari (Senin, Selasa...) dan Grup Minggu (1&3 atau 2&4)
    $timestamp = strtotime($tanggal);
    $hari_terpilih = date('l', $timestamp); // 'Monday', 'Tuesday', dll.
    
    // Konversi ke format ENUM database Anda
    $hari_enum_map = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    $hari_db = $hari_enum_map[$hari_terpilih];

    // Tentukan grup minggu (Ganjil/Genap berdasarkan nomor minggu dalam TAHUN)
    $week_of_year = (int)date('W', $timestamp);
    $grup_minggu = ($week_of_year % 2 == 0) ? '2&4' : '1&3';

    // 4. Query: Cari shift dokter di hari, grup, dan jam tersebut
    $sql_shift = "SELECT js.jam_mulai, js.jam_selesai
                  FROM jadwal_dokter jd
                  JOIN jadwal_shift js ON jd.id_shift = js.id_shift
                  WHERE jd.id_dokter = ?
                    AND jd.hari = ? 
                    AND js.grup_minggu = ?
                  LIMIT 1"; // Asumsi 1 dokter hanya 1 shift per hari

    $stmt_shift = mysqli_prepare($conn, $sql_shift);
    mysqli_stmt_bind_param($stmt_shift, "iss", $id_dokter, $hari_db, $grup_minggu);
    mysqli_stmt_execute($stmt_shift);
    $result_shift = mysqli_stmt_get_result($stmt_shift);
    $shift = mysqli_fetch_assoc($result_shift);
    mysqli_stmt_close($stmt_shift);

    if (!$shift) {
        // Dokter tidak ada jadwal di hari/minggu itu
        echo json_encode([]); // Kembalikan array kosong
        exit;
    }

    // 5. Query: Ambil jam yang SUDAH DIBOOKING oleh dokter ini di tanggal ini
    $booked_slots = [];
    $sql_booked = "SELECT jam_reservasi FROM reservasi 
                   WHERE id_dokter = ? 
                   AND tanggal_reservasi = ?
                   AND status_reservasi != 'Dibatalkan'";
                   
    $stmt_booked = mysqli_prepare($conn, $sql_booked);
    mysqli_stmt_bind_param($stmt_booked, "is", $id_dokter, $tanggal);
    mysqli_stmt_execute($stmt_booked);
    $result_booked = mysqli_stmt_get_result($stmt_booked);
    while ($row = mysqli_fetch_assoc($result_booked)) {
        $booked_slots[] = date('H:i:s', strtotime($row['jam_reservasi']));
    }
    mysqli_stmt_close($stmt_booked);

    // 6. Buat daftar slot jam (per 1 jam)
    $available_slots = [];
    $start = new DateTime($shift['jam_mulai']);
    $end = new DateTime($shift['jam_selesai']);
    
    // Loop dari jam mulai sampai SEBELUM jam selesai
    while ($start < $end) {
        $current_slot_time = $start->format('H:i:s');
        
        // Cek apakah slot ini TIDAK ADA di array $booked_slots
        if (!in_array($current_slot_time, $booked_slots)) {
            $available_slots[] = $start->format('H:i'); // Format H:i (e.g., "09:00")
        }
        
        // Tambah 1 jam
        $start->add(new DateInterval('PT1H'));
    }
    
    // 7. Kembalikan data sebagai JSON
    echo json_encode($available_slots);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>