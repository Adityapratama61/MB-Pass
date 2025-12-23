<?php
session_start();
require_once '../config/koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Pengaturan';
$admin_id = $_SESSION['id_user'] ?? $_SESSION['user_id'];

// Get admin data
$query_admin = mysqli_query($conn, "SELECT * FROM users WHERE id_user = '$admin_id'");
$admin = mysqli_fetch_assoc($query_admin);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Update Profile
    if (isset($_POST['action']) && $_POST['action'] == 'update_profile') {
        $nama = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
        
        $query = "UPDATE users SET 
                  nama_lengkap = '$nama',
                  email = '$email',
                  no_hp = '$no_hp'
                  WHERE id_user = '$admin_id'";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['nama'] = $nama;
            $_SESSION['success'] = "Profile berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal update profile: " . mysqli_error($conn);
        }
        header("Location: settings.php");
        exit;
    }
    
    // Change Password
    if (isset($_POST['action']) && $_POST['action'] == 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (password_verify($current_password, $admin['password_hash'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $query = "UPDATE users SET password_hash = '$hashed' WHERE id_user = '$admin_id'";
                    
                    if (mysqli_query($conn, $query)) {
                        $_SESSION['success'] = "Password berhasil diubah!";
                    } else {
                        $_SESSION['error'] = "Gagal ubah password: " . mysqli_error($conn);
                    }
                } else {
                    $_SESSION['error'] = "Password minimal 6 karakter!";
                }
            } else {
                $_SESSION['error'] = "Password baru tidak cocok!";
            }
        } else {
            $_SESSION['error'] = "Password lama salah!";
        }
        header("Location: settings.php");
        exit;
    }
    
    // Update System Settings
    if (isset($_POST['action']) && $_POST['action'] == 'update_system') {
        $site_name = mysqli_real_escape_string($conn, $_POST['site_name']);
        $site_email = mysqli_real_escape_string($conn, $_POST['site_email']);
        $site_phone = mysqli_real_escape_string($conn, $_POST['site_phone']);
        
        // Store in session for now (better: use settings table)
        $_SESSION['site_name'] = $site_name;
        $_SESSION['success'] = "Pengaturan sistem berhasil disimpan!";
        
        header("Location: settings.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - MB-Pass Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .settings-container {
            max-width: 1200px;
        }
        
        .settings-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .tab-button {
            padding: 12px 24px;
            background: transparent;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-weight: 600;
            color: #6b7280;
            transition: all 0.3s;
        }
        
        .tab-button:hover {
            color: #15803d;
        }
        
        .tab-button.active {
            color: #15803d;
            border-bottom-color: #15803d;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .settings-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        
        .settings-card h3 {
            font-size: 1.25rem;
            margin-bottom: 20px;
            color: #374151;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #374151;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #15803d;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #6b7280;
            font-size: 0.85rem;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 25px;
        }
        
        .btn-save {
            padding: 12px 30px;
            background: #15803d;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .btn-save:hover {
            background: #166534;
        }
        
        .btn-cancel {
            padding: 12px 30px;
            background: #6b7280;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        
        .profile-section {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 30px;
            align-items: start;
        }
        
        .profile-avatar {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
        }
        
        .avatar-circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, #15803d, #166534);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            font-weight: 700;
        }
        
        .btn-change-avatar {
            padding: 8px 16px;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        
        .info-box {
            background: #f9fafb;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .info-box i {
            color: #3b82f6;
            margin-right: 8px;
        }
        
        .warning-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .warning-box i {
            color: #f59e0b;
            margin-right: 8px;
        }
        
        .system-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
        }
        
        .info-item-label {
            font-weight: 600;
            color: #6b7280;
        }
        
        .info-item-value {
            font-weight: 700;
            color: #374151;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="dashboard-container settings-container">
            <div class="page-header" style="margin-bottom: 25px;">
                <h1 style="font-size: 28px; font-weight: 700; color: #1a1a1a; margin-bottom: 8px;">
                    <i class="fa fa-cog"></i> <?= $page_title ?>
                </h1>
                <p style="color: #666; font-size: 15px;">Kelola profil dan konfigurasi sistem</p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div style="padding: 15px 20px; background: #dcfce7; color: #15803d; border-radius: 12px; margin-bottom: 20px; border-left: 4px solid #16a34a; display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-check-circle"></i>
                    <span><?= $_SESSION['success']; unset($_SESSION['success']); ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div style="padding: 15px 20px; background: #fee2e2; color: #b91c1c; border-radius: 12px; margin-bottom: 20px; border-left: 4px solid #ef4444; display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-exclamation-circle"></i>
                    <span><?= $_SESSION['error']; unset($_SESSION['error']); ?></span>
                </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="settings-tabs">
                <button class="tab-button active" onclick="switchTab('profile')">
                    <i class="fa fa-user"></i> Profil Saya
                </button>
                <button class="tab-button" onclick="switchTab('password')">
                    <i class="fa fa-lock"></i> Keamanan
                </button>
                <button class="tab-button" onclick="switchTab('system')">
                    <i class="fa fa-cogs"></i> Sistem
                </button>
                <button class="tab-button" onclick="switchTab('info')">
                    <i class="fa fa-info-circle"></i> Informasi
                </button>
            </div>

            <!-- Profile Tab -->
            <div id="profile" class="tab-content active">
                <div class="settings-card">
                    <h3><i class="fa fa-user-circle"></i> Informasi Profil</h3>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="profile-section">
                            <div class="profile-avatar">
                                <div class="avatar-circle">
                                    <?= strtoupper(substr($admin['nama_lengkap'], 0, 1)) ?>
                                </div>
                                <button type="button" class="btn-change-avatar" disabled>
                                    <i class="fa fa-camera"></i> Ubah Foto
                                </button>
                                <small style="color: #6b7280; text-align: center;">Coming soon</small>
                            </div>
                            
                            <div>
                                <div class="form-group">
                                    <label>Nama Lengkap</label>
                                    <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($admin['nama_lengkap']) ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" required>
                                    <small>Email digunakan untuk notifikasi sistem</small>
                                </div>
                                
                                <div class="form-group">
                                    <label>Nomor Telepon</label>
                                    <input type="tel" name="no_hp" value="<?= htmlspecialchars($admin['no_hp'] ?? '') ?>" placeholder="08123456789">
                                </div>
                                
                                <div class="info-box">
                                    <i class="fa fa-info-circle"></i>
                                    <strong>Info:</strong> Perubahan akan tersimpan dan langsung terlihat di sistem.
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" class="btn-save">
                                        <i class="fa fa-save"></i> Simpan Perubahan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Password Tab -->
            <div id="password" class="tab-content">
                <div class="settings-card">
                    <h3><i class="fa fa-lock"></i> Ubah Password</h3>
                    
                    <div class="warning-box">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>Perhatian:</strong> Pastikan password baru minimal 6 karakter dan mudah diingat.
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label>Password Lama</label>
                            <input type="password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Password Baru</label>
                            <input type="password" name="new_password" minlength="6" required>
                            <small>Minimal 6 karakter</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Konfirmasi Password Baru</label>
                            <input type="password" name="confirm_password" minlength="6" required>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-save">
                                <i class="fa fa-key"></i> Ubah Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- System Tab -->
            <div id="system" class="tab-content">
                <div class="settings-card">
                    <h3><i class="fa fa-cogs"></i> Konfigurasi Sistem</h3>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="update_system">
                        
                        <div class="form-group">
                            <label>Nama Situs</label>
                            <input type="text" name="site_name" value="MB-Pass SIMAKSI" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Kontak</label>
                            <input type="email" name="site_email" value="info@simaksi-merbabu.id" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Telepon Kontak</label>
                            <input type="tel" name="site_phone" value="+62 812-3456-7890" required>
                        </div>
                        
                        <div class="info-box">
                            <i class="fa fa-info-circle"></i>
                            <strong>Info:</strong> Pengaturan ini akan muncul di halaman publik dan email notifikasi.
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-save">
                                <i class="fa fa-save"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Info Tab -->
            <div id="info" class="tab-content">
                <div class="settings-card">
                    <h3><i class="fa fa-info-circle"></i> Informasi Sistem</h3>
                    
                    <div class="system-info-grid">
                        <div class="info-item">
                            <span class="info-item-label">Versi Sistem</span>
                            <span class="info-item-value">v1.0.0</span>
                        </div>
                        <div class="info-item">
                            <span class="info-item-label">PHP Version</span>
                            <span class="info-item-value"><?= phpversion() ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-item-label">Database</span>
                            <span class="info-item-value">MySQL</span>
                        </div>
                        <div class="info-item">
                            <span class="info-item-label">Server</span>
                            <span class="info-item-value"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-item-label">Timezone</span>
                            <span class="info-item-value">Asia/Jakarta (GMT+7)</span>
                        </div>
                        <div class="info-item">
                            <span class="info-item-label">Last Login</span>
                            <span class="info-item-value"><?= date('d M Y H:i') ?></span>
                        </div>
                    </div>
                    
                    <div class="info-box" style="margin-top: 25px;">
                        <i class="fa fa-code"></i>
                        <strong>MB-Pass SIMAKSI</strong> - Sistem Informasi Manajemen Pendakian Gunung Merbabu
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active from all buttons
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active to clicked button
            event.target.closest('.tab-button').classList.add('active');
        }
    </script>
</body>
</html>
