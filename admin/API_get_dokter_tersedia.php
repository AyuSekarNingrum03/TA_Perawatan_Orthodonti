<?php
// FILE: API_get_dokter_tersedia.php
session_start();
require '../koneksi.php';
header('Content-Type: application/json'); // Set header agar dibaca sebagai JSON

// 1. Cek Login
if (!isset($_SESSION['is_login'])) {
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

// 2. Ambil data dari JavaScript (Fetch)
$tanggal = $_GET['tanggal'] ?? null;
$jam = $_GET['jam'] ?? null;

if (!$tanggal || !$jam) {
    echo json_encode(['error' => 'Tanggal atau jam tidak lengkap']);
    exit;
}

// 3. Tentukan HARI dan GRUP MINGGU dari tanggal yang dipilih
// Ini adalah logika terpenting
$timestamp = strtotime($tanggal);
$hari_terpilih = date('l', $timestamp); // 'l' (L kecil) = 'Monday', 'Tuesday', ...

// Terjemahkan ke format Enum database Anda
$hari_enum_map = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
    'Saturday' => 'Sabtu'
];
$hari_db = $hari_enum_map[$hari_terpilih];

// Tentukan grup minggu (Ganjil/Genap berdasarkan nomor minggu dalam TAHUN)
// Ini cara paling stabil untuk jadwal 1&3 vs 2&4
$week_of_year = (int)date('W', $timestamp);
$grup_minggu = ($week_of_year % 2 == 0) ? '2&4' : '1&3';

$dokter_tersedia = [];

try {
    // 4. Query: Cari dokter yang PRAKTEK di hari, grup, dan jam tersebut
    $sql = "SELECT d.id_dokter, d.nama_lengkap
            FROM jadwal_dokter jd
            JOIN jadwal_shift js ON jd.id_shift = js.id_shift
            JOIN master_dokter d ON jd.id_dokter = d.id_dokter
            WHERE 
                jd.hari = ? 
                AND js.grup_minggu = ? 
                AND ? BETWEEN js.jam_mulai AND js.jam_selesai
                AND d.status_dokter = 'Aktif'
            
            -- [PENTING] Kecualikan dokter yang sudah di-book di jam itu
            AND d.id_dokter NOT IN (
                SELECT id_dokter 
                FROM reservasi 
                WHERE tanggal_reservasi = ? 
                AND jam_reservasi = ?
                AND status_reservasi != 'Dibatalkan' 
            )
            ORDER BY d.nama_lengkap ASC";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssss", 
        $hari_db, 
        $grup_minggu, 
        $jam,
        $tanggal, // Untuk subquery reservasi
        $jam      // Untuk subquery reservasi
    );
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $dokter_tersedia[] = $row;
    }
    
    mysqli_stmt_close($stmt);
    
    // 5. Kembalikan data sebagai JSON
    echo json_encode($dokter_tersedia);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>