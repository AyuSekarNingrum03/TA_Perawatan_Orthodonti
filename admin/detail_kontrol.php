<?php
// (BAGIAN PHP 1: Cek Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

// (BAGIAN PHP 2: Ambil ID Kontrol dari URL)
$id_kontrol = $_GET['id_kontrol'] ?? null;
if (!$id_kontrol) {
    header("Location: jadwal_kontrol_behel.php");
    exit;
}

// QUERY 1: AMBIL DATA PASIEN & PAKET
$sql = "SELECT 
            jk.id_jadwal_behel,
            p.nama_lengkap AS nama_pasien,
            p.no_rm,
            p.no_hp,
            p.jenis_kelamin,
            d.nama_lengkap AS nama_dokter_asal,
            pkt.nama_paket,
            pb.tanggal_pemasangan AS tgl_pasang_awal
        FROM jadwal_kontrol_behel jk
        JOIN master_pasien p ON jk.id_pasien = p.id_pasien
        JOIN penjadwalan_behel pb ON jk.id_jadwal_behel = pb.id_jadwal_behel
        JOIN master_dokter d ON pb.id_dokter = d.id_dokter
        JOIN master_paket pkt ON pb.id_paket = pkt.id_paket
        WHERE jk.id_kontrol = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_kontrol);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data_pasien = mysqli_fetch_assoc($result);

if (!$data_pasien) { echo "Data tidak ditemukan."; exit; }

// QUERY 2: AMBIL SEMUA RIWAYAT KONTROL PASIEN INI
$id_jadwal_behel = $data_pasien['id_jadwal_behel'];

$sql_history = "SELECT jk.*, d.nama_lengkap AS nama_dokter_kontrol
                FROM jadwal_kontrol_behel jk
                JOIN master_dokter d ON jk.id_dokter = d.id_dokter
                WHERE jk.id_jadwal_behel = ?
                ORDER BY jk.kontrol_ke ASC"; 

$stmt2 = mysqli_prepare($conn, $sql_history);
mysqli_stmt_bind_param($stmt2, "i", $id_jadwal_behel);
mysqli_stmt_execute($stmt2);
$result_history = mysqli_stmt_get_result($stmt2);

// QUERY 3: CEK TANGGAL LEPAS
$sql_cek_lepas = "SELECT tanggal_kontrol FROM jadwal_kontrol_behel 
                  WHERE id_jadwal_behel = ? AND jenis_kontrol = 'Pelepasan' LIMIT 1";
$stmt3 = mysqli_prepare($conn, $sql_cek_lepas);
mysqli_stmt_bind_param($stmt3, "i", $id_jadwal_behel);
mysqli_stmt_execute($stmt3);
$res_lepas = mysqli_stmt_get_result($stmt3);
$data_lepas = mysqli_fetch_assoc($res_lepas);
$tgl_lepas_display = $data_lepas ? $data_lepas['tanggal_kontrol'] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Riwayat Kontrol Pasien | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css">
  <link rel="stylesheet" href="../assets/fonts/feather.css">
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css">
  <link rel="stylesheet" href="../assets/fonts/material.css">
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link">
  <link rel="stylesheet" href="../assets/css/style-preset.css">
  
  <style>
    /* --- KOLOM KIRI (INFO PASIEN) --- */
    .card-patient-info {
        background: #fff; 
        border-radius: 16px; 
        overflow: hidden; 
        border: 1px solid #e9ecef;
        position: sticky; 
        top: 90px;
    }
    .patient-header-bg { background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); padding: 30px 20px; text-align: center; }
    .patient-avatar-lg { width: 80px; height: 80px; background: #fff; color: #0d6efd; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 700; box-shadow: 0 4px 10px rgba(0,0,0,0.1); margin-bottom: 10px; }
    .info-list-item { padding: 12px 20px; border-bottom: 1px solid #f1f3f5; display: flex; justify-content: space-between; align-items: center; }
    .info-list-item:last-child { border-bottom: none; }
    .info-label { color: #6c757d; font-size: 0.9rem; }
    .info-value { font-weight: 600; color: #333; }

    /* --- KOLOM KANAN (TIMELINE) --- */
    .timeline-card { background: #fff; border: 1px solid #e9ecef; border-radius: 12px; margin-bottom: 15px; overflow: hidden; transition: all 0.2s; }
    .timeline-card:hover { border-color: #b3d7ff; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
    
    .timeline-header { padding: 15px 20px; cursor: pointer; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
    
    .timeline-body { border-top: 1px dashed #dee2e6; padding: 20px; background-color: #fcfcfc; }

    .status-selesai { border-left: 5px solid #198754; }
    .status-terjadwal { border-left: 5px solid #0d6efd; background-color: #f8fbff; }
    .status-batal { border-left: 5px solid #6c757d; background-color: #f8f9fa; opacity: 0.7; }

    .label-medis { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; color: #888; font-weight: 700; margin-bottom: 5px; display: block; }
    .text-medis { font-size: 0.95rem; color: #333; line-height: 1.5; margin-bottom: 15px; }

    /* --- STYLE TOMBOL & BADGE --- */
    .btn-reschedule-soft {
        background-color: #fff7e6;
        color: #d97706;
        border: 1px solid transparent;
        border-radius: 50px;
        padding: 6px 16px;
        font-size: 0.8rem;
        font-weight: 700;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
    }
    .btn-reschedule-soft:hover {
        background-color: #ffedd5;
        color: #b45309;
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(217, 119, 6, 0.1);
    }
    .badge-status-lg {
        font-size: 0.85rem !important;
        padding: 8px 16px !important;
        border-radius: 30px;
        display: inline-flex; align-items: center; letter-spacing: 0.5px;
    }
  </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>
  
<?php include 'sidebar_admin.php'; ?>
<?php include 'header_admin.php'; ?>
  
  <div class="pc-container">
    <div class="pc-content">
      
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Detail Jadwal Pasien</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="jadwal_kontrol_behel.php">Jadwal Kontrol</a></li>
                <li class="breadcrumb-item" aria-current="page">Detail Jadwal Kontrol Pasien</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        
        <div class="col-lg-4 mb-4">
            <div class="card-patient-info">
                <div class="patient-header-bg">
                    <div class="patient-avatar-lg">
                        <?php echo strtoupper(substr($data_pasien['nama_pasien'], 0, 1)); ?>
                    </div>
                    <h5 class="mb-1"><?php echo htmlspecialchars($data_pasien['nama_pasien']); ?></h5>
                    <span class="badge bg-white text-primary border border-primary-subtle">
                        <?php echo htmlspecialchars($data_pasien['no_rm']); ?>
                    </span>
                </div>
                
                <div class="py-2">
                    <div class="info-list-item">
                        <span class="info-label"><i class="ti ti-package me-2"></i>Paket Behel</span>
                        <span class="info-value text-end"><?php echo htmlspecialchars($data_pasien['nama_paket']); ?></span>
                    </div>
                    <div class="info-list-item">
                        <span class="info-label"><i class="ti ti-calendar-stats me-2"></i>Pasang Awal</span>
                        <span class="info-value"><?php echo date('d M Y', strtotime($data_pasien['tgl_pasang_awal'])); ?></span>
                    </div>
                    <?php if($tgl_lepas_display): ?>
                    <div class="info-list-item bg-light-success">
                        <span class="info-label text-success"><i class="ti ti-check-circle me-2"></i>Tgl Lepas</span>
                        <span class="info-value text-success"><?php echo date('d M Y', strtotime($tgl_lepas_display)); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-list-item">
                        <span class="info-label"><i class="ti ti-stethoscope me-2"></i>Drg. Awal</span>
                        <span class="info-value"><?php echo htmlspecialchars($data_pasien['nama_dokter_asal']); ?></span>
                    </div>
                    <div class="info-list-item">
                        <span class="info-label"><i class="ti ti-phone me-2"></i>No. HP</span>
                        <span class="info-value"><?php echo htmlspecialchars($data_pasien['no_hp']); ?></span>
                    </div>
                </div>
                
                </div>
        </div>

        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Jadwal & Catatan Medis</h5>
                <a href="tambah_jadwal_kontrol.php?id_paket_behel=<?php echo $id_jadwal_behel; ?>" class="btn btn-primary btn-sm">
                    <i class="ti ti-plus me-1"></i> Tambah Jadwal
                </a>
            </div>

            <?php if (mysqli_num_rows($result_history) > 0): ?>
                <?php while($hist = mysqli_fetch_assoc($result_history)): ?>
                    <?php 
                        $tgl = date('d F Y', strtotime($hist['tanggal_kontrol']));
                        $jam = date('H:i', strtotime($hist['jam_kontrol']));
                        
                        // [MODIFIKASI] Logic Button Reschedule & CETAK RESEP
                        $status_class = "";
                        $badge_html = "";
                        $btn_action_html = ""; // Variabel untuk tombol aksi (Reschedule / Cetak)

                        if ($hist['status_kontrol'] == 'Selesai') {
                            $status_class = "status-selesai";
                            $badge_html = '<span class="badge bg-light-success text-success badge-status-lg"><i class="ti ti-check me-2"></i>Selesai</span>';
                            
                            // [TOMBOL BARU] Cetak Resep untuk Admin
                           $link_cetak = "cetak_resep.php?id_kontrol=" . $hist['id_kontrol'];

                            // Kita ubah jadi BUTTON biasa (bukan <a>) dan pakai onclick window.open
                            $btn_action_html = '
                                <button type="button" 
                                class="btn btn-sm btn-primary ms-2 d-flex align-items-center gap-1" 
                                style="position: relative; z-index: 999; border-radius: 50px; padding: 5px 15px;"
                                onmousedown="event.stopPropagation();" 
                                onclick="event.stopPropagation(); window.open(\''.$link_cetak.'\', \'_blank\'); return false;">
                                <i class="ti ti-printer"></i> Cetak Resep
                                </button>';
                        
                        } elseif ($hist['status_kontrol'] == 'Terjadwal') {
                            $status_class = "status-terjadwal";
                            $badge_html = '<span class="badge bg-primary badge-status-lg"><i class="ti ti-calendar me-2"></i>Terjadwal</span>';
                            
                            $link_tujuan = "reschedule_kontrol_behel.php?id=" . $hist['id_kontrol'];
                            
                            $btn_action_html = '
                                <button type="button" 
                                   class="btn-reschedule-soft ms-2"
                                   style="position: relative; z-index: 50;"
                                   onclick="event.stopPropagation(); window.location.href=\''.$link_tujuan.'\';">
                                   <i class="ti ti-pencil"></i> Reschedule
                                </button>';

                        } else {
                            $status_class = "status-batal";
                            $badge_html = '<span class="badge bg-light-secondary text-secondary badge-status-lg"><i class="ti ti-x me-2"></i>Batal</span>';
                        }
                    ?>

                    <div class="timeline-card <?php echo $status_class; ?>">
                        
                        <div class="timeline-header" data-bs-toggle="collapse" data-bs-target="#detail-<?php echo $hist['id_kontrol']; ?>">
                            
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-light rounded p-2 text-center" style="min-width: 60px;">
                                    <div class="fw-bold text-dark" style="line-height:1;">#<?php echo $hist['kontrol_ke']; ?></div>
                                </div>
                                <div>
                                    <h6 class="mb-1 fw-bold text-dark"><?php echo $tgl; ?> • <?php echo $jam; ?></h6>
                                    <div class="small text-muted">
                                        <i class="ti ti-user me-1"></i><?php echo htmlspecialchars($hist['nama_dokter_kontrol']); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <?php echo $badge_html; ?>
                                <?php echo $btn_action_html; ?> 
                                <span class="ms-2 text-muted"><i class="ti ti-chevron-down"></i></span>
                            </div>
                        </div>

                        <div id="detail-<?php echo $hist['id_kontrol']; ?>" class="collapse timeline-body">
                            
                            <?php if ($hist['status_kontrol'] == 'Terjadwal'): ?>
                                <div class="text-center text-muted py-3">
                                    <i class="ti ti-clock fs-2 mb-2 d-block"></i>
                                    Menunggu kunjungan pasien. Belum ada catatan medis.
                                </div>
                            <?php elseif ($hist['status_kontrol'] == 'Tidak Datang'): ?>
                                <div class="text-center text-muted py-3">Pasien Tidak Hadir.</div>
                            <?php elseif ($hist['status_kontrol'] == 'Batal'): ?>
                                <div class="text-center text-muted py-3">Kunjungan ini dibatalkan.</div>
                            <?php else: ?>
                                <div class="row">
                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <span class="label-medis text-warning"><i class="ti ti-message-circle-2 me-1"></i>Keluhan Pasien</span>
                                        <p class="text-medis bg-white p-3 rounded border">
                                            <?php echo !empty($hist['keluhan']) ? nl2br(htmlspecialchars($hist['keluhan'])) : '<i class="text-muted">Tidak ada catatan keluhan.</i>'; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <span class="label-medis text-primary"><i class="ti ti-tool me-1"></i>Diagnosa</span>
                                        <p class="text-medis bg-white p-3 rounded border">
                                            <?php echo !empty($hist['tindakan']) ? nl2br(htmlspecialchars($hist['tindakan'])) : '<i class="text-muted">Belum ada tindakan dicatat.</i>'; ?>
                                        </p>
                                    </div>
                                    
                                    <?php if (!empty($hist['resep_obat'])): ?>
                                    <div class="col-12 mt-3">
                                        <span class="label-medis text-success"><i class="ti ti-pill me-1"></i>Resep Obat</span>
                                        <div class="bg-light-success p-3 rounded border border-success border-opacity-25 text-dark" style="font-family: monospace;">
                                            <?php echo nl2br(htmlspecialchars($hist['resep_obat'])); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if (!empty($hist['tanggal_kembali'])): ?>
                                        <div class="col-12 mt-3">
                                            <div class="alert alert-light-primary mb-0 d-flex align-items-center">
                                                <i class="ti ti-calendar-plus fs-4 me-2"></i>
                                                <div>
                                                    <span class="small text-muted d-block">Rekomendasi Kontrol Berikutnya:</span>
                                                    <strong><?php echo date('d F Y', strtotime($hist['tanggal_kembali'])); ?></strong>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                        </div>

                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center py-5 bg-white rounded border border-dashed">
                    <i class="ti ti-calendar-off fs-1 text-muted opacity-25 mb-3"></i>
                    <h6 class="text-muted">Belum ada riwayat kontrol untuk pasien ini.</h6>
                </div>
            <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  
  <script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/simplebar.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/fonts/custom-font.js"></script>
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>
</body>
</html>