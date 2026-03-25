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
$sql_paket = "SELECT nama_paket, jenis_behel FROM master_paket WHERE id_paket = ?";
$stmt_paket = mysqli_prepare($conn, $sql_paket);
mysqli_stmt_bind_param($stmt_paket, "i", $id_paket);
mysqli_stmt_execute($stmt_paket);
$result_paket = mysqli_stmt_get_result($stmt_paket);
$paket = mysqli_fetch_assoc($result_paket);

if (!$paket) {
    // Paket tidak ditemukan
    header("Location: master_paket_layanan.php?status=error_not_found");
    exit;
}
mysqli_stmt_close($stmt_paket);

// (BAGIAN PHP 4: Ambil SEMUA Layanan untuk Modal)
// Kita buat kamus (array asosiatif) agar gampang dicari
$kamus_layanan = [];
$sql_all_layanan = "SELECT id_layanan, nama_layanan, harga_layanan, kategori_layanan 
                    FROM master_layanan 
                    WHERE status_layanan = 'Aktif' 
                    ORDER BY kategori_layanan, nama_layanan";
$result_all_layanan = mysqli_query($conn, $sql_all_layanan);
while ($row = mysqli_fetch_assoc($result_all_layanan)) {
    $kamus_layanan[$row['id_layanan']] = $row;
}

// (BAGIAN PHP 5: Ambil Detail Layanan YANG SUDAH ADA di paket ini)
$detail_paket_existing = [];
$sql_detail = "SELECT id_layanan, kuantitas FROM paket_detail WHERE id_paket = ?";
$stmt_detail = mysqli_prepare($conn, $sql_detail);
mysqli_stmt_bind_param($stmt_detail, "i", $id_paket);
mysqli_stmt_execute($stmt_detail);
$result_detail = mysqli_stmt_get_result($stmt_detail);
while ($row_detail = mysqli_fetch_assoc($result_detail)) {
    // Cek apakah layanan ini masih ada di kamus (masih aktif)
    if (isset($kamus_layanan[$row_detail['id_layanan']])) {
        $detail_paket_existing[] = [
            'id_layanan' => $row_detail['id_layanan'],
            'kuantitas' => $row_detail['kuantitas'],
            'nama_layanan' => $kamus_layanan[$row_detail['id_layanan']]['nama_layanan'],
            'harga_layanan' => $kamus_layanan[$row_detail['id_layanan']]['harga_layanan']
        ];
    }
}
mysqli_stmt_close($stmt_detail);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Atur Isi Paket: <?php echo htmlspecialchars($paket['nama_paket']); ?> | Klinik Gigi</title>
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
  
  <style>
    /* Styling Container Modal agar lebih rapi */
    .service-list-container {
        max-height: 450px;
        overflow-y: auto;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        background-color: #f8f9fa;
        padding: 0;
    }

    /* Styling Header Kategori */
    .category-header {
        background-color: #e3f2fd;
        color: #0d6efd;
        font-weight: 600;
        padding: 10px 20px;
        margin: 0;
        font-size: 0.9rem;
        border-bottom: 1px solid #dee2e6;
        border-top: 1px solid #dee2e6;
        position: sticky; /* Header nempel saat scroll */
        top: 0;
        z-index: 10;
    }
    .category-header:first-child { border-top: none; }

    /* Styling Item Layanan */
    .service-item-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        cursor: pointer;
        padding: 12px 20px;
        margin: 0;
        border-bottom: 1px solid #f1f1f1;
        transition: background-color 0.2s;
        background-color: #fff;
    }

    .service-item-label:hover {
        background-color: #f1f8ff; /* Warna hover biru muda */
    }

    .service-item-wrapper:last-child .service-item-label {
        border-bottom: none;
    }

    .service-name-text {
        font-weight: 500;
        color: #333;
    }

    .service-price-badge {
        font-size: 0.85rem;
        background-color: #f8f9fa;
        color: #198754; /* Warna hijau uang */
        padding: 4px 10px;
        border-radius: 20px;
        border: 1px solid #e9ecef;
        font-weight: 600;
    }

    /* Checkbox Styling */
    .form-check-input.custom-checkbox {
        width: 1.2em;
        height: 1.2em;
        margin-right: 15px;
        cursor: pointer;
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
              <div class="page-header-title">
                <h5 class="m-b-10">Atur Isi Paket</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item"><a href="master_paket_layanan.php">Master Paket Behel</a></li>
                <li class="breadcrumb-item" aria-current="page">Atur Isi Paket</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <?php
      if (isset($_GET['status']) && $_GET['status'] == 'error_sql') {
          echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                  Terjadi kesalahan saat menyimpan. Silakan coba lagi.
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>';
      }
      ?>

      <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-1">
                        <span class="fw-bold"><?php echo htmlspecialchars($paket['nama_paket']); ?></span>
                    </h3>
                    <h5 class="mb-0">
                        <span class="text-muted"></span> 
                        <?php echo htmlspecialchars($paket['jenis_behel']); ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form action="API_edit_paket.php" method="POST" id="form-paket-update">
                        
                        <input type="hidden" name="id_paket" value="<?php echo $id_paket; ?>">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Layanan yang Termasuk</h5>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPilihLayanan">
                                <i class="ti ti-plus me-1"></i> Tambah Layanan
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered" id="tabel-layanan-pilihan">
                                <thead class="table-light">
                                    <tr>
                                        <th>Layanan</th>
                                        <th style="width: 20%;">Harga Satuan (Rp)</th>
                                        <th style="width: 15%;">Frekuensi</th>
                                        <th style="width: 20%;">Total Harga (Rp)</th>
                                        <th style="width: 5%;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="body-tabel-layanan">
                                    <?php
                                    // (BAGIAN PHP 6: Isi tabel dengan data yang sudah ada)
                                    if (empty($detail_paket_existing)) {
                                        echo '<tr id="baris-kosong"><td colspan="5" class="text-center text-muted">Belum ada layanan yang dipilih.</td></tr>';
                                    } else {
                                        foreach ($detail_paket_existing as $item) {
                                            $harga_satuan = $item['harga_layanan'];
                                            $kuantitas = $item['kuantitas'];
                                    ?>
                                    <tr id="baris-layanan-<?php echo $item['id_layanan']; ?>">
                                        <td>
                                            <?php echo htmlspecialchars($item['nama_layanan']); ?>
                                            <input type="hidden" name="layanan_id[]" value="<?php echo $item['id_layanan']; ?>">
                                        </td>
                                        <td class="text-end">
                                            <?php echo number_format($harga_satuan, 0, ',', '.'); ?>
                                        </td>
                                        <td>
                                            <input type="number" 
                                                   class="form-control input-frekuensi" 
                                                   name="layanan_frekuensi[]" 
                                                   value="<?php echo $kuantitas; ?>" 
                                                   min="1"
                                                   data-harga-satuan="<?php echo $harga_satuan; ?>">
                                        </td>
                                        <td class="text-end fw-bold" data-baris-total="true">
                                            Counting...
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-sm btn-hapus-layanan" data-id-baris="<?php echo $item['id_layanan']; ?>">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php
                                        } 
                                    } 
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="row justify-content-end mt-4">
                            <div class="col-md-6">
                                <div class="card bg-light-secondary">
                                    <div class="card-body">
                                        <h5 class="mb-3">Total Perhitungan</h5>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="fw-bold">Jumlah Total</span>
                                            <span id="display-jumlah-total" class="fw-bold">Rp 0</span>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-success fw-bold">Harga Lunas</span>
                                            <span id="display-harga-lunas" class="text-success fw-bold">Rp 0</span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span class="text-primary fw-bold">Harga Cicilan (+10% Admin)</span>
                                            <span id="display-harga-cicilan" class="text-primary fw-bold">Rp 0</span>
                                        </div>
                                        <input type="hidden" name="final_harga_lunas" id="hidden-harga-lunas" value="0">
                                        <input type="hidden" name="final_harga_cicilan" id="hidden-harga-cicilan" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <a href="master_paket_layanan.php" class="btn btn-danger">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
      </div>
    </div>
  </div>
  
  <div class="modal fade" id="modalPilihLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg">
        
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title text-white"><i class="ti ti-list-check me-2"></i> Pilih Layanan</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        
        <div class="modal-body p-0">
          <div class="p-3 bg-white border-bottom sticky-top" style="z-index: 20;">
              <div class="input-group">
                  <span class="input-group-text bg-light border-end-0"><i class="ti ti-search text-muted"></i></span>
                  <input type="text" class="form-control border-start-0 ps-0" id="input-cari-layanan" placeholder="Cari nama layanan..." autocomplete="off">
              </div>
          </div>
          
          <div class="service-list-container border-0 rounded-0" id="container-daftar-layanan">
            <?php
            // (BAGIAN PHP 7: Isi Modal dengan style baru)
            $current_kategori = "";
            foreach ($kamus_layanan as $layanan) :
                if ($layanan['kategori_layanan'] != $current_kategori) {
                    $current_kategori = $layanan['kategori_layanan'];
                    echo '<div class="category-header">' . htmlspecialchars($current_kategori) . '</div>';
                }
            ?>
                <div class="service-item-wrapper">
                    <label class="service-item-label" for="chk_<?php echo $layanan['id_layanan']; ?>">
                        <div class="d-flex align-items-center">
                            <input class="form-check-input custom-checkbox check-layanan" 
                                   type="checkbox" 
                                   id="chk_<?php echo $layanan['id_layanan']; ?>"
                                   value="<?php echo $layanan['id_layanan']; ?>"
                                   data-id-layanan="<?php echo $layanan['id_layanan']; ?>"
                                   data-nama-layanan="<?php echo htmlspecialchars($layanan['nama_layanan']); ?>"
                                   data-harga-layanan="<?php echo $layanan['harga_layanan']; ?>">
                            <span class="service-name-text ms-2"><?php echo htmlspecialchars($layanan['nama_layanan']); ?></span>
                        </div>
                        <span class="service-price-badge">
                            Rp <?php echo number_format($layanan['harga_layanan'], 0, ',', '.'); ?>
                        </span>
                    </label>
                </div>
            <?php endforeach; ?>
          </div>

        </div>
        
        <div class="modal-footer bg-light">
          <div class="d-flex justify-content-between w-100 align-items-center">
              <span class="text-muted small ms-2"><i class="ti ti-info-circle"></i> Pilih satu atau lebih layanan</span>
              <div>
                  <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Batal</button>
                  <button type="button" class="btn btn-primary px-4" id="btn-tambahkan-layanan">
                      <i class="ti ti-plus me-1"></i> Tambahkan
                  </button>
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
  
  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const btnTambahkanLayanan = document.getElementById('btn-tambahkan-layanan');
        const modalPilihLayanan = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPilihLayanan'));
        const containerTabel = document.getElementById('body-tabel-layanan');
        const barisKosong = document.getElementById('baris-kosong');
        const inputCariLayanan = document.getElementById('input-cari-layanan');

        const formatter = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        });

        // 1. Fungsi: Tambahkan layanan dari Modal ke Tabel
        btnTambahkanLayanan.addEventListener('click', function() {
            const layananDipilih = document.querySelectorAll('#container-daftar-layanan .check-layanan:checked');
            
            // Cek apakah ada baris kosong, hapus jika ada data baru masuk
            const cekBarisKosong = document.getElementById('baris-kosong');
            if (layananDipilih.length > 0 && cekBarisKosong) {
                cekBarisKosong.remove();
            }

            layananDipilih.forEach(checkbox => {
                const idLayanan = checkbox.dataset.idLayanan;
                const namaLayanan = checkbox.dataset.namaLayanan;
                const hargaLayanan = parseFloat(checkbox.dataset.hargaLayanan);

                // Cek duplikasi
                if (!document.getElementById(`baris-layanan-${idLayanan}`)) {
                    const hargaFormatted = Number(hargaLayanan).toLocaleString('id-ID');
                    const newRow = `
                        <tr id="baris-layanan-${idLayanan}">
                            <td>
                                ${namaLayanan}
                                <input type="hidden" name="layanan_id[]" value="${idLayanan}">
                            </td>
                            <td class="text-end">${hargaFormatted}</td>
                            <td>
                                <input type="number" 
                                       class="form-control input-frekuensi" 
                                       name="layanan_frekuensi[]" 
                                       value="1" 
                                       min="1" 
                                       data-harga-satuan="${hargaLayanan}">
                            </td>
                            <td class="text-end fw-bold" data-baris-total="true">Counting...</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-danger btn-sm btn-hapus-layanan" data-id-baris="${idLayanan}">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                    containerTabel.insertAdjacentHTML('beforeend', newRow);
                }
                checkbox.checked = false;
            });
            
            modalPilihLayanan.hide();
            recalculateAll(); 
        });

        // 2. Fungsi: Hitung Ulang Semua Total
        function recalculateAll() {
            let grandTotal = 0;
            const semuaBarisLayanan = containerTabel.querySelectorAll('tr[id^="baris-layanan-"]');

            semuaBarisLayanan.forEach(row => {
                const inputFrekuensi = row.querySelector('.input-frekuensi');
                const displayTotalBaris = row.querySelector('[data-baris-total="true"]');
                
                const hargaSatuan = parseFloat(inputFrekuensi.dataset.hargaSatuan);
                const frekuensi = parseInt(inputFrekuensi.value) || 0;
                
                const totalBaris = hargaSatuan * frekuensi;
                grandTotal += totalBaris;
                displayTotalBaris.textContent = Number(totalBaris).toLocaleString('id-ID');
            });

            // --- [BAGIAN PERHITUNGAN LOGIKA SAMA DENGAN ADD PACKET] ---
            // Harga Lunas = Total (Tidak ada diskon)
            const hargaLunas = grandTotal; 
            
            // Harga Cicilan = Lunas + 10%
            const hargaCicilan = hargaLunas * 1.10; 
            // -----------------------------------------------------------

            document.getElementById('display-jumlah-total').textContent = formatter.format(grandTotal);
            document.getElementById('display-harga-lunas').textContent = formatter.format(hargaLunas);
            document.getElementById('display-harga-cicilan').textContent = formatter.format(hargaCicilan);

            document.getElementById('hidden-harga-lunas').value = Math.round(hargaLunas);
            document.getElementById('hidden-harga-cicilan').value = Math.round(hargaCicilan);

            // Munculkan baris kosong jika semua dihapus
            if (semuaBarisLayanan.length === 0 && !document.getElementById('baris-kosong')) {
                containerTabel.innerHTML = `<tr id="baris-kosong"><td colspan="5" class="text-center text-muted">Belum ada layanan yang dipilih.</td></tr>`;
            }
        }

        // 3. Event Listener: Input dan Klik di Tabel
        containerTabel.addEventListener('input', function(e) {
            if (e.target.classList.contains('input-frekuensi')) {
                recalculateAll();
            }
        });
        containerTabel.addEventListener('click', function(e) {
            const btnHapus = e.target.closest('.btn-hapus-layanan');
            if (btnHapus) {
                const idBaris = btnHapus.dataset.idBaris;
                document.getElementById(`baris-layanan-${idBaris}`).remove();
                recalculateAll();
            }
        });

        // 4. Fungsi: Pencarian di Modal
        inputCariLayanan.addEventListener('keyup', function() {
            const filter = inputCariLayanan.value.toLowerCase();
            const items = document.querySelectorAll('#container-daftar-layanan .service-item-wrapper');
            const headers = document.querySelectorAll('#container-daftar-layanan .category-header');
            
            items.forEach(item => {
                const namaLayanan = item.querySelector('.service-name-text').textContent.toLowerCase();
                if (namaLayanan.includes(filter)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });

            // Hide headers if searching
            if(filter !== "") {
                headers.forEach(header => header.style.display = 'none'); 
            } else {
                headers.forEach(header => header.style.display = 'block');
            }
        });

        // PENTING: Panggil fungsi hitung saat halaman pertama kali dimuat
        // agar data dari database langsung terhitung.
        recalculateAll();
    });
  </script>
</body>
</html>