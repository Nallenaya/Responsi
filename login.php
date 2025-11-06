<?php
session_start();

// 1. Cek jika sudah login, lempar ke index.php
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header("Location: index.php");
    exit;
}

require 'koneksi.php';

// Login function
$error_message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // ambil input form
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Validasi input tidak boleh kosong
    if (empty($username) || empty($password)) {
        $error_message = "Username dan password harus diisi!";
    } else {
        // Amankan input username sebelum query
        $username_escaped = mysqli_real_escape_string($koneksi, $username);

        // Cari user berdasarkan username
        $query = "SELECT * FROM users WHERE username = '$username_escaped'";
        $result = mysqli_query($koneksi, $query);

        // Enkripsi password input menggunakan MD5
        $hashed_password_input = md5($password);

        // Cek apakah username ditemukan (HANYA 1 USER)
        if (mysqli_num_rows($result) === 1) {
            
            // --- PERBAIKAN 1: Ambil data HANYA SEKALI ---
            $user = mysqli_fetch_assoc($result);

            // Cek password
            // Bandingkan hash dari input dengan hash di database
            // --- PERBAIKAN 2: Ganti $users menjadi $user ---
            if ($hashed_password_input === $user['password']) {
                
                // Password benar! Buat Session
                // --- PERBAIKAN 3: Tambahkan $_SESSION['login'] ---
                $_SESSION['login'] = true; 
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];

                // Arahkan ke halaman index
                header("Location: index.php");
                exit;
            } else {
                // Jika password salah
                $error_message = "Password salah!";
            }
        } else {
            // Jika username tidak ditemukan
            $error_message = "Username tidak ditemukan!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Toko Sembako Pak Bintang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .login-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        overflow: hidden;
        max-width: 400px;
        width: 100%;
    }

    .login-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        text-align: center;
    }

    .login-body {
        padding: 40px;
    }

    .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }

    .btn-login {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        padding: 12px;
        font-weight: 600;
        transition: transform 0.2s;
    }

    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }

    .store-icon {
        font-size: 3rem;
        margin-bottom: 10px;
    }
    </style>
</head>

<body>
    <div class="login-card">
        <div class="login-header">
            <i class="bi bi-shop store-icon"></i>
            <h3 class="mb-0">Toko Sembako</h3>
            <p class="mb-0">Pak Bintang</p>
        </div>
        <div class="login-body">
            <h5 class="text-center mb-4">Silakan Login</h5>

            <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="bi bi-person"></i> Username
                    </label>
                    <input type="text" class="form-control" name="username" required autofocus>
                </div>

                <div class="mb-4">
                    <label class="form-label">
                        <i class="bi bi-lock"></i> Password
                    </label>
                    <input type="password" class="form-control" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-login w-100">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk
                </button>
            </form>

            <div class="mt-4 text-center text-muted">
                <small>
                    <i class="bi bi-info-circle"></i>
                    Default: <strong>pakbintang</strong> / <strong>bintang123</strong>
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>