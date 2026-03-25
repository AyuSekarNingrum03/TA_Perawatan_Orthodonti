<?php
// 1. Mulai session
session_start();

// 2. Kosongkan semua variabel session yang ada
$_SESSION = [];

// 3. Hapus cookie session jika ada (opsional, tapi disarankan untuk keamanan)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Hancurkan session sepenuhnya
session_destroy();

// 5. Redirect/Kembalikan ke halaman login awal
// Ganti 'index.php' dengan 'login_pasien.php' jika nama file loginmu berbeda
header("Location: login_pasien.php");
exit;
?>