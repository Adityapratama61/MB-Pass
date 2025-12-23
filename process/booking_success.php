<?php
session_start();
require_once '../config/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

// Get kode booking from URL
$kode_booking = isset($_GET['kode']) ? mysqli_real_escape_string($conn, $_GET['kode']) : null;

if (!$kode_booking) {
    header("Location: ../pages/kuota.php");
    exit();
}

// Get booking data
$query = mysqli_query($conn, "
    SELECT b.*, 
           jp.nama_jalur, jp.tingkat_kesulitan, jp.harga, jp.jarak, jp.durasi,
           u.nama_lengkap as user_nama, u.email as user_email
    FROM bookings b
    JOIN jalur_pendaki jp ON b.jalur_id = jp.id
    JOIN users u ON b.user_id = u.id_user
    WHERE b.kode_booking = '$kode_booking'
");

if (!$query || mysqli_num_rows($query) == 0) {
    $_SESSION['error'] = "Booking tidak ditemukan.";
    header("Location: ../pages/kuota.php");
    exit();
}

$booking = mysqli_fetch_assoc($query);

// Format tanggal Indonesia (function already exists in koneksi.php)
$tanggal_indo_data = formatTanggalIndo($booking['tanggal_pendakian']);
$tanggal_indo = $tanggal_indo_data['formatted']; // Get formatted string from array
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Berhasil - MB-Pass</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assets/css/user_style/regist_page.css">
    <style>
        .success-icon {
            width: 80px;
            height: 80px;
            background: #dcfce7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .success-icon i {
            font-size: 40px;
            color: #16a34a;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        .info-item {
            padding: 12px;
            background: #f9fafb;
            border-radius: 8px;
            border-left: 3px solid #15803d;
        }
        .info-label {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 5px;
        }
        .info-value {
            font-weight: 600;
            color: #374151;
        }
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            flex: 1;
            padding: 14px 24px;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #15803d;
            color: white;
        }
        .btn-primary:hover {
            background: #166534;
        }
        .btn-secondary {
            background: white;
            color: #374151;
            border: 2px solid #e5e7eb;
        }
        .btn-secondary:hover {
            border-color: #15803d;
            color: #15803d;
        }
    </style>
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
                <i class="fa fa-user"></i>
                <span style="margin-left: 5px;"><?= htmlspecialchars($_SESSION['nama'] ?? 'User') ?></span>
            </a>
            <a href="#" id="logoutBtn" title="Logout">
                <i class="fa fa-sign-out"></i>
            </a>
        </div>
    </header>

    <!-- Main Content -->
    <div class="main-wrapper">
        <div class="card-box" style="text-align: center; max-width: 700px; margin: 40px auto;">
            <div class="success-icon">
                <i class="fa fa-check"></i>
            </div>
            
            <h1 style="color: #15803d; margin-bottom: 10px;">Pendaftaran Berhasil!</h1>
            <p style="color: #6b7280; margin-bottom: 30px;">
                Booking Anda telah berhasil dicatat dalam sistem kami.
            </p>

            <div style="background: #f0fdf4; padding: 20px; border-radius: 12px; border: 2px solid #bbf7d0; margin: 30px 0;">
                <p style="color: #6b7280; font-size: 0.9rem; margin-bottom: 5px;">Kode Booking Anda</p>
                <h2 style="color: #15803d; font-size: 2rem; margin: 0; letter-spacing: 2px;">
                    <?= $booking['kode_booking'] ?>
                </h2>
                <p style="color: #16a34a; font-size: 0.85rem; margin-top: 10px;">
                    <i class="fa fa-info-circle"></i> Simpan kode ini untuk proses pembayaran
                </p>
            </div>

            <div style="text-align: left; margin: 30px 0;">
                <h3 style="margin-bottom: 15px; color: #374151;">Detail Pendakian</h3>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Jalur Pendakian</div>
                        <div class="info-value">Jalur <?= ucfirst($booking['nama_jalur']) ?></div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Tingkat Kesulitan</div>
                        <div class="info-value"><?= $booking['tingkat_kesulitan'] ?></div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Tanggal Naik</div>
                        <div class="info-value"><?= date('d M Y', strtotime($booking['tanggal_pendakian'])) ?></div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Tanggal Turun</div>
                        <div class="info-value">
                            <?= $booking['tanggal_turun'] ? date('d M Y', strtotime($booking['tanggal_turun'])) : 'Belum ditentukan' ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Jumlah Pendaki</div>
                        <div class="info-value"><?= $booking['jumlah_pendaki'] ?> orang</div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Total Biaya</div>
                        <div class="info-value" style="color: #15803d;">
                            Rp <?= number_format($booking['total_biaya'], 0, ',', '.') ?>
                        </div>
                    </div>
                </div>
            </div>

            <div style="background: #fef3c7; padding: 15px; border-radius: 8px; border-left: 4px solid #f59e0b; text-align: left; margin: 30px 0;">
                <h4 style="color: #d97706; margin: 0 0 10px 0;">
                    <i class="fa fa-exclamation-triangle"></i> Langkah Selanjutnya
                </h4>
                <ol style="margin: 0; padding-left: 20px; color: #92400e;">
                    <li>Lakukan pembayaran sebelum batas waktu (24 jam)</li>
                    <li>Upload bukti pembayaran melalui halaman profile</li>
                    <li>Tunggu konfirmasi dari admin (maksimal 1x24 jam)</li>
                    <li>Setelah disetujui, Anda akan menerima email konfirmasi</li>
                </ol>
            </div>

            <div class="btn-group">
                <a href="../pages/kuota.php" class="btn btn-secondary">
                    <i class="fa fa-arrow-left"></i> Kembali ke Kuota
                </a>
                <a href="../user/profile.php" class="btn btn-primary">
                    <i class="fa fa-ticket"></i> Lihat Tiket Saya
                </a>
            </div>
        </div>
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

    <script>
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

        // Print booking (optional)
        function printBooking() {
            window.print();
        }
    </script>
</body>
</html>