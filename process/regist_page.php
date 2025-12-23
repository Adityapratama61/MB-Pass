<?php
session_start();
require_once '../config/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    $_SESSION['error'] = "Silakan login terlebih dahulu untuk melakukan pendaftaran.";
    header("Location: ../auth/login.php");
    exit();
}

// Get data from URL parameters (dari kuota.php)
$selected_date = isset($_GET['tanggal']) ? mysqli_real_escape_string($conn, $_GET['tanggal']) : null;
$selected_jalur = isset($_GET['jalur']) ? (int)$_GET['jalur'] : null;

// Jika tidak ada parameter, redirect ke kuota
if (!$selected_date || !$selected_jalur) {
    $_SESSION['error'] = "Parameter tidak lengkap. Silakan pilih jalur dan tanggal terlebih dahulu.";
    header("Location: ../pages/kuota.php");
    exit();
}

// Validasi tanggal
$today = date('Y-m-d');
if ($selected_date < $today) {
    $_SESSION['error'] = "Tidak dapat mendaftar untuk tanggal yang sudah lewat.";
    header("Location: ../pages/kuota.php");
    exit();
}

// Get jalur info
$query_jalur = mysqli_query($conn, "
    SELECT * FROM jalur_pendaki 
    WHERE id = $selected_jalur AND status = 'Buka'
");

if (!$query_jalur || mysqli_num_rows($query_jalur) == 0) {
    $_SESSION['error'] = "Jalur tidak ditemukan atau sedang ditutup.";
    header("Location: ../pages/kuota.php");
    exit();
}

$jalur = mysqli_fetch_assoc($query_jalur);

// Check/Create kuota availability
$query_kuota = mysqli_query($conn, "
    SELECT kj.*, 
           (kj.kuota_total - kj.kuota_terisi) as sisa_kuota
    FROM kuota_jalur kj
    WHERE kj.jalur_id = $selected_jalur 
    AND kj.tanggal = '$selected_date'
");

$kuota_data = mysqli_fetch_assoc($query_kuota);

// Jika kuota belum ada, create otomatis
if (!$kuota_data) {
    $bulan = date('n', strtotime($selected_date));
    $tahun = date('Y', strtotime($selected_date));
    
    mysqli_query($conn, "
        INSERT INTO kuota_jalur (jalur_id, tanggal, bulan, tahun, kuota_total, kuota_terisi, status)
        VALUES ($selected_jalur, '$selected_date', $bulan, $tahun, {$jalur['kuota_harian']}, 0, 'Tersedia')
    ");
    
    // Get the created kuota
    $query_kuota = mysqli_query($conn, "
        SELECT kj.*, (kj.kuota_total - kj.kuota_terisi) as sisa_kuota
        FROM kuota_jalur kj
        WHERE kj.jalur_id = $selected_jalur AND kj.tanggal = '$selected_date'
    ");
    $kuota_data = mysqli_fetch_assoc($query_kuota);
}

// Check if quota is full
if ($kuota_data['sisa_kuota'] <= 0) {
    $_SESSION['error'] = "Maaf, kuota untuk tanggal ini sudah penuh.";
    header("Location: ../pages/kuota.php");
    exit();
}

// Get user data
$user_id = $_SESSION['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;

$query_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = '$user_id'");
$user = mysqli_fetch_assoc($query_user);

// Jika user tidak ditemukan, set default values (jangan redirect!)
if (!$user) {
    $user = [
        'nama_lengkap' => $_SESSION['nama'] ?? '',
        'nama' => $_SESSION['nama'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'no_hp' => ''
    ];
}

// Ensure user data exists with defaults
$user = [
    'nama_lengkap' => $user['nama_lengkap'] ?? $user['nama'] ?? '',
    'email' => $user['email'] ?? '',
    'no_hp' => $user['no_hp'] ?? ''
];


// Format tanggal Indonesia (function already exists in koneksi.php)
$tanggal_indo_data = formatTanggalIndo($selected_date);
$tanggal_indo = $tanggal_indo_data['formatted']; // Get formatted string from array

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_registration'])) {
    
    // Validasi input
    $nama_ketua = mysqli_real_escape_string($conn, $_POST['nama_ketua']);
    $nik_ketua = mysqli_real_escape_string($conn, $_POST['nik_ketua']);
    $no_hp_ketua = mysqli_real_escape_string($conn, $_POST['no_hp_ketua']);
    $email_ketua = mysqli_real_escape_string($conn, $_POST['email_ketua']);
    $jumlah_pendaki = (int)$_POST['jumlah_pendaki'];
    $tanggal_turun = !empty($_POST['tanggal_turun']) ? mysqli_real_escape_string($conn, $_POST['tanggal_turun']) : null;
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan'] ?? '');
    $total_biaya = $jumlah_pendaki * $jalur['harga'];
    
    // Validasi jumlah pendaki vs kuota tersedia
    if ($jumlah_pendaki > $kuota_data['sisa_kuota']) {
        $_SESSION['error'] = "Jumlah pendaki melebihi kuota tersedia ({$kuota_data['sisa_kuota']} slot)!";
    } else {
        // Generate kode booking unik
        $kode_booking = 'BK-' . strtoupper($jalur['nama_jalur']) . '-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
        
        // Handle file uploads
        $upload_dir = '../uploads/bookings/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $foto_ktp = null;
        $surat_sehat = null;
        
        // Upload foto KTP
        if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] == 0) {
            $file_ext = pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION);
            $foto_ktp_name = 'KTP_' . $kode_booking . '.' . $file_ext;
            $foto_ktp_path = $upload_dir . $foto_ktp_name;
            
            if (move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $foto_ktp_path)) {
                $foto_ktp = $foto_ktp_name;
            }
        }
        
        // Upload surat sehat
        if (isset($_FILES['surat_sehat']) && $_FILES['surat_sehat']['error'] == 0) {
            $file_ext = pathinfo($_FILES['surat_sehat']['name'], PATHINFO_EXTENSION);
            $surat_sehat_name = 'SEHAT_' . $kode_booking . '.' . $file_ext;
            $surat_sehat_path = $upload_dir . $surat_sehat_name;
            
            if (move_uploaded_file($_FILES['surat_sehat']['tmp_name'], $surat_sehat_path)) {
                $surat_sehat = $surat_sehat_name;
            }
        }
        
        // Insert booking ke database
        $query_insert = "INSERT INTO bookings (
            kode_booking, user_id, jalur_id, tanggal_pendakian, tanggal_turun,
            jumlah_pendaki, nama_ketua, no_hp_ketua, email_ketua,
            total_biaya, status_pembayaran, status, catatan,
            foto_ktp, surat_sehat, created_at
        ) VALUES (
            '$kode_booking', $user_id, $selected_jalur, '$selected_date', " . ($tanggal_turun ? "'$tanggal_turun'" : "NULL") . ",
            $jumlah_pendaki, '$nama_ketua', '$no_hp_ketua', '$email_ketua',
            $total_biaya, 'Belum Bayar', 'Pending', '$catatan',
            " . ($foto_ktp ? "'$foto_ktp'" : "NULL") . ", " . ($surat_sehat ? "'$surat_sehat'" : "NULL") . ",
            NOW()
        )";
        
        if (mysqli_query($conn, $query_insert)) {
            $booking_id = mysqli_insert_id($conn);
            
            // Update kuota terisi
            mysqli_query($conn, "
                UPDATE kuota_jalur 
                SET kuota_terisi = kuota_terisi + $jumlah_pendaki,
                    status = CASE 
                        WHEN (kuota_terisi + $jumlah_pendaki) >= kuota_total THEN 'Penuh'
                        WHEN (kuota_terisi + $jumlah_pendaki) >= kuota_total * 0.8 THEN 'Hampir Penuh'
                        ELSE 'Tersedia'
                    END
                WHERE jalur_id = $selected_jalur 
                AND tanggal = '$selected_date'
            ");
            
            $_SESSION['success'] = "Pendaftaran berhasil! Silakan lanjutkan pembayaran.";
            $_SESSION['booking_id'] = $booking_id;
            $_SESSION['kode_booking'] = $kode_booking;
            
            // Redirect to PAYMENT page first (not booking_success)
            header("Location: payment.php?kode=$kode_booking");
            exit();
        } else {
            $_SESSION['error'] = "Gagal menyimpan data pendaftaran: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Pendakian - MB-Pass</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assets/css/user_style/regist_page.css">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">
            <img src="../assets/images/MB-Pass-logo.png" alt="MB-Pass logo">
        </div>

        <div class="header-button">
            <ul>
                <li><a href="../index.php">Beranda</a></li>
                <li><a href="../pages/track.php">Jalur Pendakian</a></li>
                <li><a href="../pages/kuota.php">Kuota & Jadwal</a></li>
                <li><a href="../pages/faq.php">FAQ</a></li>
            </ul>
        </div>

        <div class="auth">
            <a href="../pages/profile.php" title="Profile">
                <i class="fa fa-user" aria-hidden="true"></i>
                <span style="margin-left: 5px;"><?= htmlspecialchars($_SESSION['nama'] ?? 'User') ?></span>
            </a>
            <a href="#" id="logoutBtn" title="Logout">
                <i class="fa fa-sign-out" aria-hidden="true"></i>
            </a>
        </div>
    </header>

    <!-- Main Content -->
    <div class="main-wrapper">
        <!-- Badge Section -->
        <div class="badge-sec">
            <span class="pill">
                <i class="fa fa-check-circle"></i> Jalur Tersedia
            </span>
            <h1>Formulir Pendaftaran Pendakian</h1>
            <p>Lengkapi data berikut untuk melanjutkan pendaftaran Anda.</p>
        </div>

        <!-- Alert Messages -->
        <?php if (isset($_SESSION['error'])): ?>
            <div style="padding: 15px; background: #fee2e2; color: #b91c1c; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #ef4444;">
                <i class="fa fa-exclamation-circle"></i> <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div style="padding: 15px; background: #dcfce7; color: #15803d; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #16a34a;">
                <i class="fa fa-check-circle"></i> <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Info Pendakian Card -->
        <div class="card-box">
            <div class="req-header-title">
                <i class="fa fa-info-circle"></i>
                <h3>Informasi Pendakian Anda</h3>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="padding: 15px; background: #f9fafb; border-radius: 8px; border-left: 4px solid #15803d;">
                    <p style="color: #6b7280; font-size: 0.85rem; margin-bottom: 5px;">Jalur Pendakian</p>
                    <p style="font-weight: 600; font-size: 1.1rem; color: #15803d;">
                        Jalur <?= ucfirst($jalur['nama_jalur']) ?>
                    </p>
                    <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 5px;">
                        <i class="fa fa-signal"></i> <?= $jalur['tingkat_kesulitan'] ?>
                    </p>
                </div>

                <div style="padding: 15px; background: #f9fafb; border-radius: 8px; border-left: 4px solid #3b82f6;">
                    <p style="color: #6b7280; font-size: 0.85rem; margin-bottom: 5px;">Tanggal Pendakian</p>
                    <p style="font-weight: 600; font-size: 1.1rem; color: #1e40af;">
                        <?= date('d M Y', strtotime($selected_date)) ?>
                    </p>
                    <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 5px;">
                        <i class="fa fa-calendar"></i> <?= $tanggal_indo ?>
                    </p>
                </div>

                <div style="padding: 15px; background: #f9fafb; border-radius: 8px; border-left: 4px solid #f59e0b;">
                    <p style="color: #6b7280; font-size: 0.85rem; margin-bottom: 5px;">Kuota Tersedia</p>
                    <p style="font-weight: 600; font-size: 1.1rem; color: #d97706;">
                        <?= $kuota_data['sisa_kuota'] ?> slot
                    </p>
                    <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 5px;">
                        <i class="fa fa-users"></i> dari <?= $kuota_data['kuota_total'] ?> kuota
                    </p>
                </div>

                <div style="padding: 15px; background: #f9fafb; border-radius: 8px; border-left: 4px solid #8b5cf6;">
                    <p style="color: #6b7280; font-size: 0.85rem; margin-bottom: 5px;">Biaya per Orang</p>
                    <p style="font-weight: 600; font-size: 1.1rem; color: #7c3aed;">
                        Rp <?= number_format($jalur['harga'], 0, ',', '.') ?>
                    </p>
                    <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 5px;">
                        <i class="fa fa-money"></i> Termasuk SIMAKSI
                    </p>
                </div>
            </div>
        </div>

        <!-- Syarat & Ketentuan -->
        <div class="card-box">
            <div class="req-header-title">
                <i class="fa fa-list-alt"></i>
                <h3>Syarat & Ketentuan Pendakian</h3>
            </div>

            <div class="accordion-item">
                <div class="req-question">
                    <span>📋 Persyaratan Dokumen</span>
                    <span class="arrow"><i class="fa fa-chevron-down"></i></span>
                </div>
                <div class="req-answer">
                    <div class="answer-content">
                        <ol>
                            <li>KTP/Identitas diri yang masih berlaku</li>
                            <li>Surat keterangan sehat dari dokter (maksimal 14 hari)</li>
                            <li>Persetujuan orang tua/wali (untuk usia di bawah 18 tahun)</li>
                            <li>Bukti pembayaran yang valid</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <div class="req-question">
                    <span>🎒 Peralatan Wajib</span>
                    <span class="arrow"><i class="fa fa-chevron-down"></i></span>
                </div>
                <div class="req-answer">
                    <div class="answer-content">
                        <ol>
                            <li>Ransel/carrier dengan kapasitas minimal 40L</li>
                            <li>Sleeping bag tahan suhu -5°C</li>
                            <li>Tenda untuk pendakian (jika bermalam)</li>
                            <li>Jaket tebal dan pakaian hangat</li>
                            <li>Headlamp atau senter</li>
                            <li>Sepatu tracking yang nyaman</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <div class="req-question">
                    <span>⚠️ Larangan & Peringatan</span>
                    <span class="arrow"><i class="fa fa-chevron-down"></i></span>
                </div>
                <div class="req-answer">
                    <div class="answer-content">
                        <ol>
                            <li>Dilarang membawa alkohol atau obat-obatan terlarang</li>
                            <li>Dilarang merusak flora dan fauna</li>
                            <li>Wajib membawa turun semua sampah</li>
                            <li>Tidak boleh membuat api di luar area yang ditentukan</li>
                            <li>Mengikuti instruksi petugas dan pemandu</li>
                        </ol>
                    </div>
                </div>
            </div>

            <label class="remember-me">
                <input type="checkbox" id="agreeCheckbox">
                <div class="checkbox-custom"></div>
                <span class="checkbox-label">
                    Saya telah membaca dan menyetujui seluruh syarat & ketentuan pendakian
                </span>
            </label>
        </div>

        <!-- Form Registrasi -->
        <form method="POST" id="registrationForm" enctype="multipart/form-data">
            <input type="hidden" name="submit_registration" value="1">
            <input type="hidden" name="jalur_id" value="<?= $selected_jalur ?>">
            <input type="hidden" name="tanggal_pendakian" value="<?= $selected_date ?>">
            <input type="hidden" name="user_id" value="<?= $user_id ?>">

            <div class="card-box disabled-overlay" id="formCard">
                <div class="req-header-title">
                    <i class="fa fa-user"></i>
                    <h3>Data Ketua Kelompok</h3>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Lengkap <span style="color:red">*</span></label>
                        <input type="text" name="nama_ketua" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" placeholder="Masukkan nama lengkap" required readonly style="background: #f3f4f6; cursor: not-allowed;">
                        <small style="color: #666; font-size: 0.85rem;">Data dari akun Anda</small>
                    </div>
                    
                    <div class="form-group">
                        <label>NIK / No. Identitas <span style="color:red">*</span></label>
                        <input type="text" name="nik_ketua" placeholder="16 digit NIK" maxlength="16" pattern="[0-9]{16}" required>
                        <small style="color: #666; font-size: 0.85rem;">Harus 16 digit angka</small>
                    </div>

                    <div class="form-group">
                        <label>Nomor WhatsApp <span style="color:red">*</span></label>
                        <input type="tel" name="no_hp_ketua" value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>" placeholder="Contoh: 08123456789" pattern="[0-9]{10,13}" required>
                        <small style="color: #666; font-size: 0.85rem;">10-13 digit angka</small>
                    </div>

                    <div class="form-group">
                        <label>Email <span style="color:red">*</span></label>
                        <input type="email" name="email_ketua" value="<?= htmlspecialchars($user['email']) ?>" placeholder="email@contoh.com" required readonly style="background: #f3f4f6; cursor: not-allowed;">
                        <small style="color: #666; font-size: 0.85rem;">Data dari akun Anda</small>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Anggota (termasuk ketua) <span style="color:red">*</span></label>
                        <input type="number" name="jumlah_pendaki" id="jumlahPendaki" min="1" max="<?= min($kuota_data['sisa_kuota'], 10) ?>" value="1" required>
                        <small style="color: #666; font-size: 0.85rem;">
                            Minimal 1 orang, maksimal <?= min($kuota_data['sisa_kuota'], 10) ?> orang
                        </small>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Turun (Opsional)</label>
                        <input type="date" name="tanggal_turun" min="<?= $selected_date ?>" value="<?= date('Y-m-d', strtotime($selected_date . ' +1 day')) ?>">
                    </div>

                    <div class="form-group">
                        <label>Upload Foto KTP Ketua <span style="color:red">*</span></label>
                        <input type="file" name="foto_ktp" accept="image/*" required>
                        <small style="color: #666; font-size: 0.85rem;">Format: JPG, PNG (Max 2MB)</small>
                    </div>

                    <div class="form-group">
                        <label>Upload Surat Kesehatan <span style="color:red">*</span></label>
                        <input type="file" name="surat_sehat" accept="image/*,application/pdf" required>
                        <small style="color: #666; font-size: 0.85rem;">Format: PDF, JPG, PNG (Max 2MB)</small>
                    </div>

                    <div class="form-group full-width">
                        <label>Catatan Tambahan</label>
                        <textarea name="catatan" rows="3" placeholder="Informasi tambahan yang perlu kami ketahui (opsional)"></textarea>
                    </div>
                </div>

                <!-- Total Biaya Display -->
                <div style="margin-top: 30px; padding: 20px; background: #f9fafb; border-radius: 12px; border: 2px solid #e5e7eb;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <p style="color: #6b7280; font-size: 0.9rem; margin-bottom: 5px;">Total Biaya Pendakian</p>
                            <p style="color: #374151; font-size: 1.5rem; font-weight: 700;">
                                <span id="totalBiaya">Rp <?= number_format($jalur['harga'], 0, ',', '.') ?></span>
                            </p>
                        </div>
                        <div style="text-align: right;">
                            <p style="color: #6b7280; font-size: 0.85rem;">
                                <span id="jumlahOrang">1</span> orang × Rp <?= number_format($jalur['harga'], 0, ',', '.') ?>
                            </p>
                            <p style="color: #9ca3af; font-size: 0.75rem; margin-top: 5px;">
                                <i class="fa fa-info-circle"></i> Sudah termasuk SIMAKSI
                            </p>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit" id="submitBtn">
                        <i class="fa fa-arrow-right"></i> Lanjut ke Pembayaran
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Footer -->
    <footer>
        <div class="footer-container">
            <div class="footer-column branding">
                <div class="footer-logo">
                    <div class="logo-box">
                        <img src="../assets/images/MB-Pass-logo.png" alt="">
                    </div>
                    <div class="logo-text">
                        <h3>SIMAKSI</h3>
                        <p>Gunung Merbabu</p>
                    </div>
                </div>
                <p class="footer-desc">
                    Sistem Informasi Manajemen Pendakian Gunung Merbabu. 
                    Daki dengan aman, pulang dengan selamat.
                </p>
            </div>

            <div class="footer-column">
                <h4>Tautan Cepat</h4>
                <ul>
                    <li><a href="../pages/track.php">Jalur Pendakian</a></li>
                    <li><a href="../pages/kuota.php">Kuota & Jadwal</a></li>
                    <li><a href="../pages/faq.php">FAQ</a></li>
                    <li><a href="#">Syarat & Ketentuan</a></li>
                </ul>
            </div>

            <div class="footer-column">
                <h4>Kontak</h4>
                <ul class="contact-info">
                    <li><i class="fa fa-phone"></i> +62 812-3456-7890</li>
                    <li><i class="fa fa-envelope"></i> info@simaksi-merbabu.id</li>
                    <li><i class="fa fa-map-marker"></i> Basecamp Gunung Merbabu, Sawangan, Jawa Tengah</li>
                </ul>
            </div>

            <div class="footer-column">
                <h4>Ikuti Kami</h4>
                <div class="social-links">
                    <a href="#"><i class="fa fa-facebook"></i></a>
                    <a href="#"><i class="fa fa-instagram"></i></a>
                    <a href="#"><i class="fa fa-twitter"></i></a>
                </div>
                <div class="emergency">
                    <p>Darurat 24 Jam:</p>
                    <span class="phone-highlight">119 / +62 812-9999-8888</span>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2025 SIMAKSI Gunung Merbabu. Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    <!-- Logout Modal -->
    <div class="logout-modal" id="logoutModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div class="logout-box" style="background: white; padding: 30px; border-radius: 16px; text-align: center; width: 320px;">
            <i class="fa fa-sign-out" style="font-size: 40px; color: #346335; margin-bottom: 15px;"></i>
            <h3>Keluar dari akun?</h3>
            <p>Anda akan logout dari sistem.</p>
            <div style="display: flex; gap: 10px; justify-content: center; margin-top: 25px;">
                <button class="btn-cancel" id="cancelLogout" style="background: #e0e0e0; border: none; padding: 10px 18px; border-radius: 8px; cursor: pointer;">Batal</button>
                <a href="../auth/logout.php" style="background: #346335; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none;">Ya, Keluar</a>
            </div>
        </div>
    </div>

    <script src="../assets/js/user/regist_page.js"></script>
    <script>
        // Calculate total biaya based on jumlah pendaki
        const jumlahPendakiInput = document.getElementById('jumlahPendaki');
        const totalBiayaSpan = document.getElementById('totalBiaya');
        const jumlahOrangSpan = document.getElementById('jumlahOrang');
        const hargaPerOrang = <?= $jalur['harga'] ?>;

        jumlahPendakiInput.addEventListener('input', function() {
            const jumlah = parseInt(this.value) || 1;
            const total = jumlah * hargaPerOrang;
            
            totalBiayaSpan.textContent = 'Rp ' + total.toLocaleString('id-ID');
            jumlahOrangSpan.textContent = jumlah;
        });

        // Logout modal
        const logoutBtn = document.getElementById('logoutBtn');
        const modal = document.getElementById('logoutModal');
        const cancelBtn = document.getElementById('cancelLogout');

        if (logoutBtn) {
            logoutBtn.addEventListener('click', e => {
                e.preventDefault();
                modal.style.display = 'flex';
            });
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', () => {
                modal.style.display = 'none';
            });
        }
    </script>
</body>
</html>