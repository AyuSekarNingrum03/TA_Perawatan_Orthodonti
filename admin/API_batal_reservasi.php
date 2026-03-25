<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $id_reservasi = $_POST['id_reservasi'] ?? null;
    
    if (empty($id_reservasi)) {
        header("Location: reservasi_pasien.php?status=error_id_kosong");
        exit;
    }

    $status_baru = 'Dibatalkan';
    
    $sql = "UPDATE reservasi SET status_reservasi = ? WHERE id_reservasi = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $status_baru, $id_reservasi);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: reservasi_pasien.php?status=batal_sukses");
        exit;
    } else {
        mysqli_stmt_close($stmt);
        header("Location: edit_reservasi.php?id=" . $id_reservasi . "&status=error_batal");
        exit;
    }
} else {
    header("Location: reservasi_pasien.php");
    exit;
}
?>