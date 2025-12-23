<?php
session_start();
require_once '../config/koneksi.php';

/* =======================
   JIKA SUDAH LOGIN
======================= */
if (!empty($_SESSION['login'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../index.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "
        SELECT * FROM users 
        WHERE email='$email'
        LIMIT 1
    ");

    $user = mysqli_fetch_assoc($query);

    if ($user && password_verify($password, $user['password_hash'])) {

        $_SESSION['login'] = true;
        $_SESSION['id']    = $user['id_user'];
        $_SESSION['nama']  = $user['nama_lengkap'];
        $_SESSION['role']  = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: ../admin/dashboard.php");
        } else {
            header("Location: ../index.php");
        }
        exit;

    } else {
        $error = "Email atau password salah";
    }
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIMAKSI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/auth_style/login.css">
</head>
<body>
    <div class="login-container">
        <!-- Left Side - Image Background -->
        <div class="left-side">
            <div class="logo">
                <img src="../assets/images/MB-Pass-logo.png" alt="logo">
            </div>
            <div class="welcome-text">
                <h1>Selamat Datang Kembali</h1>
                <p>Masuk ke akun Anda untuk melanjutkan pendaftaran<br>pendakian atau melihat status SIMAKSI Anda.</p>
            </div>
        </div>

        <!-- Right Side - Login Form -->
        <div class="right-side">
        <div class="form-container">
            <a href="../index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali ke Beranda</span>
            </a>

            <div class="form-content">
                <h2>Masuk</h2>
                <p class="subtitle">Masukkan email dan kata sandi Anda</p>

                <form method="POST">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>

                    <div class="form-group">
                        <label>Kata Sandi</label>
                        <input type="password" name="password" required>
                    </div>

                    <?php if ($error): ?>
                        <p style="color:red;margin-bottom:10px;">
                            <?= $error ?>
                        </p>
                    <?php endif; ?>

                    <button type="submit" class="btn-login">Masuk</button>

                    <div class="register-link">
                        <span>Belum punya akun?</span>
                        <a href="../auth/register.php">Daftar sekarang</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>

    <script src="/assets/js/auth_js/login.js"></script>
</body>
</html>