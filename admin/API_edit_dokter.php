<?php
session_start();
require '../koneksi.php'; // Panggil koneksi

// 0. Cek login
if (!isset($_SESSION['is_login'])) {
    die("Anda tidak memiliki akses.");
}

// 1. Cek apakah request adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. Ambil semua data dari form (termasuk ID)
    $id_dokter = $_POST['id_dokter'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $nik = $_POST['nik'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $no_telp = $_POST['no_telp'];
    $email = $_POST['email'];
    $alamat = $_POST['alamat'];
    $spesialisasi = $_POST['spesialisasi'];
    $no_str = $_POST['no_str'];
    $tgl_kadaluwarsa_str = $_POST['tgl_kadaluwarsa_str'];
    $no_sip = $_POST['no_sip'];
    $tgl_kadaluwarsa_sip = $_POST['tgl_kadaluwarsa_sip'];
    $status_dokter = $_POST['status_dokter'];

    // 3. Siapkan query UPDATE untuk data TEKS
    $sql_update_text = "UPDATE master_dokter SET 
                            nama_lengkap = ?, nik = ?, tanggal_lahir = ?, jenis_kelamin = ?, 
                            no_telp = ?, email = ?, alamat = ?, spesialisasi = ?, 
                            no_str = ?, tgl_kadaluwarsa_str = ?, no_sip = ?, 
                            tgl_kadaluwarsa_sip = ?, status_dokter = ?
                        WHERE id_dokter = ?";
    
    $stmt_text = mysqli_prepare($conn, $sql_update_text);
    mysqli_stmt_bind_param(
        $stmt_text, 
        "sssssssssssssi", // 13 string, 1 integer (id_dokter)
        $nama_lengkap, $nik, $tanggal_lahir, $jenis_kelamin, $no_telp, $email, $alamat,
        $spesialisasi, $no_str, $tgl_kadaluwarsa_str, $no_sip, $tgl_kadaluwarsa_sip,
        $status_dokter, $id_dokter
    );

    // 4. Eksekusi query data TEKS
    if (!mysqli_stmt_execute($stmt_text)) {
        // Jika gagal update data teks, lempar balik ke form edit dengan error
        header("Location: edit_dokter.php?id=$id_dokter&status=error_sql");
        exit;
    }
    mysqli_stmt_close($stmt_text);

    // 5. Proses UPLOAD FOTO (HANYA JIKA ADA FILE BARU)
    // Cek apakah ada file diupload DAN tidak ada error
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
        
        // --- Validasi File ---
        $upload_dir = '../uploads/foto_dokter/';
        $file_name = time() . '_' . basename($_FILES['foto_profil']['name']);
        $target_path = $upload_dir . $file_name;
        $db_path = 'uploads/foto_dokter/' . $file_name;
        
        $file_type = strtolower(pathinfo($target_path, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png'];
        $max_size = 2 * 1024 * 1024; // 2MB

        if (!in_array($file_type, $allowed_types)) {
            header("Location: edit_dokter.php?id=$id_dokter&status=error_filetype");
            exit;
        }
        if ($_FILES['foto_profil']['size'] > $max_size) {
            header("Location: edit_dokter.php?id=$id_dokter&status=error_filesize");
            exit;
        }
        // --- Akhir Validasi ---

        // A. Hapus foto lama (jika ada)
        // Ambil path foto lama dari DB
        $sql_select_foto = "SELECT foto_profil_path FROM master_dokter WHERE id_dokter = ?";
        $stmt_select = mysqli_prepare($conn, $sql_select_foto);
        mysqli_stmt_bind_param($stmt_select, "i", $id_dokter);
        mysqli_stmt_execute($stmt_select);
        $result_foto = mysqli_stmt_get_result($stmt_select);
        $data = mysqli_fetch_assoc($result_foto);
        
        if ($data && !empty($data['foto_profil_path'])) {
            $path_foto_hapus = '../' . $data['foto_profil_path'];
            if (file_exists($path_foto_hapus)) {
                unlink($path_foto_hapus); // Hapus file fisik lama
            }
        }
        mysqli_stmt_close($stmt_select);

        // B. Upload foto baru
        if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_path)) {
            // C. Update path foto baru di database
            $sql_update_foto = "UPDATE master_dokter SET foto_profil_path = ? WHERE id_dokter = ?";
            $stmt_foto = mysqli_prepare($conn, $sql_update_foto);
            mysqli_stmt_bind_param($stmt_foto, "si", $db_path, $id_dokter);
            mysqli_stmt_execute($stmt_foto);
            mysqli_stmt_close($stmt_foto);
        } else {
            // Gagal upload file baru
            header("Location: edit_dokter.php?id=$id_dokter&status=error_upload");
            exit;
        }
    }

    // 6. Jika semua berhasil, redirect kembali ke master_dokter dengan pesan sukses
    // (Kamu minta notif dihapus, tapi untuk edit kita perlu notif sukses)
    // Kita tambahkan notif 'edit_sukses' ke master_dokter.php
    
    // Hapus notif 'status_sukses' dari file master_dokter.php
    // Buka file master_dokter.php, cari baris ini dan HAPUS:
    // } else if($status == 'status_sukses') {
    //   $message = "Status dokter berhasil diperbarui.";
    // } else if($status == 'status_gagal') {
    //   $message = "Gagal memperbarui status dokter.";
    //   $alert_type = "danger";
    // }
    
    // Kita ganti jadi seperti ini:
    header("Location: master_dokter.php?status=edit_sukses");
    exit;

} else {
    // Jika bukan method POST, tendang
    header("Location: master_dokter.php");
    exit;
}
?>