<?php
// ============================================================
// CETAK RESEP STYLE FINAL (Times New Roman + Rapi)
// ============================================================

// 1. BERSIHKAN BUFFER & ERROR
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

session_start();

// 2. PATH DEFINITION
$root = dirname(__DIR__); 
$path_fpdf = $root . '/fpdf/fpdf.php';
$path_font = $root . '/fpdf/font/';

require $root . '/koneksi.php';

if (!isset($_SESSION['is_login']) || !isset($_GET['id_kontrol'])) {
    die("Akses Ditolak.");
}
$id_kontrol = $_GET['id_kontrol'];

// 3. SETUP FPDF
define('FPDF_FONTPATH', $path_font);
require($path_fpdf);

// 4. AMBIL DATA
$sql = "SELECT 
            jk.tanggal_kontrol, jk.resep_obat,
            p.nama_lengkap AS nama_pasien, p.tanggal_lahir, p.alamat, p.no_rm,
            d.nama_lengkap AS nama_dokter, d.no_sip
        FROM jadwal_kontrol_behel jk
        JOIN master_pasien p ON jk.id_pasien = p.id_pasien
        JOIN master_dokter d ON jk.id_dokter = d.id_dokter
        WHERE jk.id_kontrol = '$id_kontrol'";

$query = mysqli_query($conn, $sql);
$data  = mysqli_fetch_assoc($query);

if (!$data) die("Data tidak ditemukan.");

// Hitung Umur
$bday = new DateTime($data['tanggal_lahir']);
$today = new DateTime();
$umur = $today->diff($bday)->y;

// CLEAN BUFFER
if (ob_get_length()) ob_end_clean();

// HELPER
function txt($str) { return iconv('UTF-8', 'windows-1252//TRANSLIT', $str ?? ''); }

// ============================================================
// GENERATE PDF
// ============================================================
$pdf = new FPDF('P','mm','A5'); // A5 (148 x 210 mm)
$pdf->AddPage();
$pdf->SetMargins(15, 10, 15); 
$pdf->SetAutoPageBreak(false);

// --- 1. BINGKAI LUAR (KOTAK UTAMA) ---
$pdf->SetLineWidth(0.8); // Garis bingkai tebal
$pdf->Rect(10, 10, 128, 190); 

// --- 2. HEADER KLINIK ---
// Geser cursor agak turun dikit
$pdf->SetY(14);
$pdf->SetFont('Times','B',14); // FONT TIMES (Sesuai Request)
$pdf->Cell(0, 6, 'KLINIK GIGI MANTIS', 0, 1, 'C');

$pdf->SetFont('Times','',10);
$pdf->Cell(0, 5, 'JL. CONTOH SEHAT NO. 123 MEDAN', 0, 1, 'C');

// Garis Pemisah 2 (Subheader - Info Dokter)
$Y_Garis2 = $pdf->GetY() + 2; 
$pdf->Line(10, $Y_Garis2, 138, $Y_Garis2);

// --- 4. INFO TANGGAL & DOKTER ---
$pdf->SetY($Y_Garis2 + 4);
$pdf->SetX(15); // Margin kiri text

$pdf->SetFont('Times','',11);
$pdf->Cell(15, 6, 'Tgl', 0, 0); 
$pdf->Cell(5, 6, ':', 0, 0);
$pdf->Cell(0, 6, date('d / m / Y', strtotime($data['tanggal_kontrol'])), 0, 1);

$pdf->SetX(15);
$pdf->Cell(15, 6, 'Dr', 0, 0); 
$pdf->Cell(5, 6, ':', 0, 0);
$pdf->SetFont('Times','B',11);
$pdf->Cell(0, 6, txt($data['nama_dokter']), 0, 1);

// Garis Pemisah 3 (Info Dokter - Isi Resep)
$pdf->Ln(4);
$Y_Garis3 = $pdf->GetY();
$pdf->SetLineWidth(0.6); // Agak tebal pembatas resep
$pdf->Line(10, $Y_Garis3, 138, $Y_Garis3);

// --- 5. ISI RESEP ---
// Simbol R/ Besar
$pdf->SetFont('Times','BI',36); // Italic Bold Besar
$pdf->Text(14, $Y_Garis3 + 14, 'R/');

// Konten Obat
$pdf->SetY($Y_Garis3 + 6); 
$pdf->SetX(30); // Jorok ke kanan (indentasi) agar tidak nabrak R/

// Gunakan Courier untuk teks obat agar rapi seperti ketikan mesin
$pdf->SetFont('Courier','',11); 

$isi_resep = $data['resep_obat'];
if (empty(trim($isi_resep))) $isi_resep = "-";
$isi_resep_bersih = str_replace(['R/', 'r/'], '', $isi_resep); // Hapus R/ jika dokter nulis dobel

$pdf->MultiCell(100, 6, txt(trim($isi_resep_bersih)), 0, 'L');

// --- 6. FOOTER (DATA PASIEN) ---
// Kita set posisi fix di bawah (150mm dari atas atau -50mm dari bawah)
$Y_Footer = 155; 

// Garis Pemisah 4 (Isi Resep - Footer)
$pdf->SetLineWidth(0.6);
$pdf->Line(10, $Y_Footer, 138, $Y_Footer);

$pdf->SetY($Y_Footer + 4);
$pdf->SetFont('Times','',11);

// Setup Lebar Kolom
$colLabel = 20;
$colTitik = 5;

// Baris Pro (Nama)
$pdf->SetX(15);
$pdf->Cell($colLabel, 6, 'Pro', 0, 0);
$pdf->Cell($colTitik, 6, ':', 0, 0);
$pdf->SetFont('Times','B',11);
$pdf->Cell(0, 6, txt($data['nama_pasien']), 0, 1);

// Baris Umur
$pdf->SetX(15);
$pdf->SetFont('Times','',11);
$pdf->Cell($colLabel, 6, 'Umur', 0, 0);
$pdf->Cell($colTitik, 6, ':', 0, 0);
$pdf->Cell(0, 6, $umur . ' Tahun', 0, 1);

// Baris Alamat
$pdf->SetX(15);
$labelX = $pdf->GetX(); $labelY = $pdf->GetY();
$pdf->Cell($colLabel, 6, 'Alamat', 0, 0);
$pdf->Cell($colTitik, 6, ':', 0, 0);
$pdf->MultiCell(95, 6, txt($data['alamat']), 0, 'L');

// Baris No RM (Di bawah alamat)
$pdf->SetY($pdf->GetY()); // Auto turun dari multicell
$pdf->SetX(15);
$pdf->Cell($colLabel, 6, 'No. RM', 0, 0);
$pdf->Cell($colTitik, 6, ':', 0, 0);
$pdf->SetFont('Times','B',11);
$pdf->Cell(0, 6, txt($data['no_rm']), 0, 1);

// OUTPUT
$nama_file = "Resep_" . clean_filename($data['no_rm']) . ".pdf";
$pdf->Output('D', $nama_file); 

// Helper filename aman
function clean_filename($string) {
   return preg_replace('/[^A-Za-z0-9\-]/', '', $string);
}
?>