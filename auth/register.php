<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../index.php');
    }
    exit;
}

require_once '../config/koneksi.php';

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize input
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName = trim($_POST['lastName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $terms = isset($_POST['terms']) ? true : false;
    
    // Validation
    $errors = [];
    
    if (empty($firstName) || strlen($firstName) < 2) {
        $errors[] = 'Nama depan minimal 2 karakter';
    }
    
    if (empty($lastName) || strlen($lastName) < 2) {
        $errors[] = 'Nama belakang minimal 2 karakter';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid';
    }
    
    if (empty($phone) || !preg_match('/^(\+62|62|0)[0-9]{9,12}$/', str_replace(' ', '', $phone))) {
        $errors[] = 'Nomor HP tidak valid';
    }
    
    if (empty($password) || strlen($password) < 8) {
        $errors[] = 'Kata sandi minimal 8 karakter';
    }
    
    if (!$terms) {
        $errors[] = 'Anda harus menyetujui syarat dan ketentuan';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $checkEmail = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '" . mysqli_real_escape_string($conn, $email) . "'");
        
        if (mysqli_num_rows($checkEmail) > 0) {
            $errors[] = 'Email sudah terdaftar';
        }
    }
    
    // If no errors, register user
    if (empty($errors)) {
        $fullName = $firstName . ' ' . $lastName;
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (role, nama_lengkap, email, no_hp, password_hash) 
                VALUES ('user', ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssss', $fullName, $email, $phone, $passwordHash);
        
        if (mysqli_stmt_execute($stmt)) {
            // Get the new user ID
            $newUserId = mysqli_insert_id($conn);
            
            // Auto login - Create session for the new user
            $_SESSION['login'] = true;
            $_SESSION['id_user'] = $newUserId;
            $_SESSION['nama'] = $fullName;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = 'user';
            
            // Set welcome flag
            $_SESSION['new_registration'] = true;
            
            // Redirect to homepage with success message
            header('Location: ../index.php?welcome=true');
            exit;
        } else {
            $errors[] = 'Terjadi kesalahan. Silakan coba lagi.';
        }
        
        mysqli_stmt_close($stmt);
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Akun - SIMAKSI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/auth_style/register.css">
</head>
<body>
    <div class="register-container">
        <!-- Left Side - Image Background -->
        <div class="left-side">
            <div class="logo">
                <i class="fas fa-mountain"></i>
                <span>SIMAKSI</span>
            </div>
            <div class="welcome-text">
                <h1>Bergabung dengan SIMAKSI</h1>
                <p>Daftar sekarang dan nikmati kemudahan perizinan pendakian<br>Gunung Merbabu secara digital.</p>
                
                <div class="features-list">
                    <div class="feature-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Pendaftaran SIMAKSI online 24/7</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-check-circle"></i>
                        <span>SIMAKSI digital dengan QR Code</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Notifikasi status pendaftaran</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Riwayat pendakian tersimpan</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Register Form -->
        <div class="right-side">
            <div class="form-container">
                <a href="../index.php" class="back-link">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke Beranda</span>
                </a>

                <div class="form-content">
                    <h2>Buat Akun</h2>
                    <p class="subtitle">Lengkapi data berikut untuk mendaftar</p>

                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <div><?= $error ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <div><?= $success ?></div>
                        </div>
                    <?php endif; ?>

                    <form id="registerForm" method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="firstName">Nama Depan</label>
                                <input 
                                    type="text" 
                                    id="firstName" 
                                    name="firstName" 
                                    placeholder="John"
                                    value="<?= htmlspecialchars($_POST['firstName'] ?? '') ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="lastName">Nama Belakang</label>
                                <input 
                                    type="text" 
                                    id="lastName" 
                                    name="lastName" 
                                    placeholder="Doe"
                                    value="<?= htmlspecialchars($_POST['lastName'] ?? '') ?>"
                                    required
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                placeholder="nama@email.com"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="phone">Nomor HP</label>
                            <input 
                                type="tel" 
                                id="phone" 
                                name="phone" 
                                placeholder="08123456789"
                                value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="password">Kata Sandi</label>
                            <div class="password-wrapper">
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    placeholder="Min. 8 karakter"
                                    required
                                >
                                <button type="button" class="toggle-password" id="togglePassword">
                                    <i class="far fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="passwordStrength">
                                <div class="strength-meter">
                                    <div class="strength-meter-fill" id="strengthMeterFill"></div>
                                </div>
                                <div class="strength-text" id="strengthText"></div>
                            </div>
                        </div>

                        <div class="terms-checkbox">
                            <label class="checkbox-container">
                                <input type="checkbox" id="terms" name="terms" required>
                                <span class="checkbox-custom"></span>
                                <span class="checkbox-text">
                                    Saya menyetujui <a href="#" class="link-green">syarat dan ketentuan</a> serta <a href="#" class="link-green">kebijakan privasi</a>
                                </span>
                            </label>
                        </div>

                        <button type="submit" class="btn-register" id="btnRegister">Daftar</button>

                        <div class="login-link">
                            <span>Sudah punya akun?</span>
                            <a href="login.php">Masuk</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/auth_js/regis.js"></script>
</body>
</html>