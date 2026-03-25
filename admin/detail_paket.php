<?php
// (BAGIAN PHP 1: Cek Stempel/Session & Koneksi)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

// (BAGIAN PHP 2: Ambil ID Paket dari URL)
if (!isset($_GET['id_paket'])) {
    header("Location: master_paket_layanan.php?status=error_no_id");
    exit;
}
$id_paket = (int)$_GET['id_paket'];

// (BAGIAN PHP 3: Ambil Data Master Paket)
// Kita ambil harga final yang sudah tersimpan (Read Only)
$sql_paket = "SELECT nama_paket, jenis_behel, harga_lunas, harga_cicilan 
              FROM master_paket 
              WHERE id_paket = ?";
$stmt_paket = mysqli_prepare($conn, $sql_paket);
mysqli_stmt_bind_param($stmt_paket, "i", $id_paket);
mysqli_stmt_execute($stmt_paket);
$result_paket = mysqli_stmt_get_result($stmt_paket);
$paket = mysqli_fetch_assoc($result_paket);

if (!$paket) {
    header("Location: master_paket_layanan.php?status=error_not_found");
    exit;
}
mysqli_stmt_close($stmt_paket);

// (BAGIAN PHP 4: Ambil Detail Layanan Paket Ini)
$detail_paket = [];
$total_harga_satuan = 0; 

$sql_detail = "SELECT 
                    pd.kuantitas, 
                    ml.nama_layanan, 
                    ml.harga_layanan 
               FROM paket_detail pd
               JOIN master_layanan ml ON pd.id_layanan = ml.id_layanan
               WHERE pd.id_paket = ?
               ORDER BY ml.nama_layanan ASC";
               
$stmt_detail = mysqli_prepare($conn, $sql_detail);
mysqli_stmt_bind_param($stmt_detail, "i", $id_paket);
mysqli_stmt_execute($stmt_detail);
$result_detail = mysqli_stmt_get_result($stmt_detail);

while ($row = mysqli_fetch_assoc($result_detail)) {
    $total_per_layanan = $row['harga_layanan'] * $row['kuantitas'];
    $detail_paket[] = [
        'nama' => $row['nama_layanan'],
        'harga_satuan' => $row['harga_layanan'],
        'frekuensi' => $row['kuantitas'],
        'total_harga' => $total_per_layanan
    ];
    $total_harga_satuan += $total_per_layanan;
}
mysqli_stmt_close($stmt_detail);

// (BAGIAN PHP 5: Kosmetik Tampilan)
// Hitung persentase hanya untuk LABEL tampilan, bukan mengubah data.
$harga_lunas_db = $paket['harga_lunas'];
$harga_cicilan_db = $paket['harga_cicilan'];

// Cek Persentase Diskon (Biasanya 0%)
$label_diskon = 0;
if ($total_harga_satuan > 0) {
    // Rumus: (TotalAsli - HargaLunas) / TotalAsli * 100
    // Karena Harga Lunas = Total Asli, maka hasilnya 0
    $selisih = $total_harga_satuan - $harga_lunas_db;
    if($selisih > 0) {
        $label_diskon = ($selisih / $total_harga_satuan) * 100;
    }
}

// Cek Persentase Admin (Biasanya 10%)
$label_admin = 0;
if ($harga_lunas_db > 0) {
    // Rumus: (HargaCicilan - HargaLunas) / HargaLunas * 100
    $selisih_cicil = $harga_cicilan_db - $harga_lunas_db;
    if($selisih_cicil > 0) {
        $label_admin = ($selisih_cicil / $harga_lunas_db) * 100;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Detail Paket: <?php echo htmlspecialchars($paket['nama_paket']); ?> | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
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
              <div class="page-header-title">
                <h5 class="m-b-10">Detail Paket</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="master_paket_layanan.php">Master Paket Behel</a></li>
                <li class="breadcrumb-item" aria-current="page">Detail Paket</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-1"><?php echo htmlspecialchars($paket['nama_paket']); ?></h3>
                    <h5 class="text-muted mb-0">Jenis Behel : <?php echo htmlspecialchars($paket['jenis_behel']); ?></h5>
                </div>
                <div class="card-body">
                    
                    <h5 class="mb-3">Layanan yang Termasuk</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="table-light">
                                <tr>
                                    <th>Jenis Layanan</th>
                                    <th class="text-end" style="width: 15%;">Frekuensi</th>
                                    <th class="text-end" style="width: 20%;">Harga Satuan (Rp)</th>
                                    <th class="text-end" style="width: 20%;">Total Harga Satuan (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($detail_paket)) : ?>
                                    <tr>
                                        <td colspan="4" class="text-center">Paket ini belum memiliki rincian layanan.</td>
                                    </tr>
                                <?php else : ?>
                                    <?php foreach ($detail_paket as $item) : ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['nama']); ?></td>
                                        <td class="text-end"><?php echo $item['frekuensi']; ?>x</td>
                                        <td class="text-end"><?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                                        <td class="text-end fw-bold"><?php echo number_format($item['total_harga'], 0, ',', '.'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="row justify-content-end mt-4">
                        <div class="col-md-6">
                            <div class="card bg-light-secondary">
                                <div class="card-body">
                                    <h5 class="mb-3">Rincian Harga Paket</h5>
                                    
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="fw-bold">Jumlah Total Layanan</span>
                                        <span class="fw-bold">Rp <?php echo number_format($total_harga_satuan, 0, ',', '.'); ?></span>
                                    </div>
                                    
                                    <hr>
                                    
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Harga Lunas (Disc <?php echo round($label_diskon, 0); ?>%)</span>
                                        <span class="fs-6 fw-bold text-success">Rp <?php echo number_format($harga_lunas_db, 0, ',', '.'); ?></span>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between">
                                        <span>Harga Cicilan (+<?php echo round($label_admin, 0); ?>% Admin)</span>
                                        <span class="fs-6 fw-bold text-primary">Rp <?php echo number_format($harga_cicilan_db, 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 text-end">
                        <a href="master_paket_layanan.php" class="btn btn-secondary">Kembali</a>
                        <a href="atur_paket.php?id_paket=<?php echo $id_paket; ?>" class="btn btn-primary"><i class="ti ti-pencil me-1"></i> Edit Paket</a>
                    </div>
                </div>
            </div>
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