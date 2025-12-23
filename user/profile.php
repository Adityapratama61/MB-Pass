<?php
session_start();
require_once '../config/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

// Cek jika admin, redirect ke dashboard
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: ../admin/dashboard.php");
    exit();
}

// Ambil user_id dari session (cek berbagai kemungkinan nama variable)
$user_id = null;
if (isset($_SESSION['id_user'])) {
    $user_id = $_SESSION['id_user'];
} elseif (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['id'])) {
    $user_id = $_SESSION['id'];
}

// Jika user_id tidak ditemukan, logout
if (!$user_id) {
    header("Location: ../auth/logout.php");
    exit();
}

// Ambil data user dari database
$query_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = '$user_id'");
$user = mysqli_fetch_assoc($query_user);

if (!$user) {
    // User tidak ditemukan di database
    header("Location: ../auth/logout.php");
    exit();
}

// Cek apakah tabel bookings ada
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'bookings'");
$table_exists = mysqli_num_rows($check_table) > 0;

// Default values
$total_pendakian = 0;
$upcoming = 0;
$active_ticket = null;
$history = [];

// Ambil data booking hanya jika tabel ada
if ($table_exists) {
    // Ambil total pendakian (completed bookings)
    $query_total = mysqli_query($conn, "
        SELECT COUNT(*) as total_pendakian 
        FROM bookings 
        WHERE user_id = '$user_id' AND status = 'Selesai'
    ");
    if ($query_total) {
        $result = mysqli_fetch_assoc($query_total);
        $total_pendakian = $result['total_pendakian'] ?? 0;
    }

    // Ambil pendakian yang akan datang
    $query_upcoming = mysqli_query($conn, "
        SELECT COUNT(*) as upcoming 
        FROM bookings 
        WHERE user_id = '$user_id' 
        AND status IN ('Disetujui', 'Menunggu Pembayaran') 
        AND tanggal_pendakian >= CURDATE()
    ");
    if ($query_upcoming) {
        $result = mysqli_fetch_assoc($query_upcoming);
        $upcoming = $result['upcoming'] ?? 0;
    }

    // Ambil tiket aktif (1 tiket terbaru yang disetujui)
    $query_ticket = mysqli_query($conn, "
        SELECT b.*, jp.nama_jalur, jp.harga
        FROM bookings b
        JOIN jalur_pendaki jp ON b.jalur_id = jp.id
        WHERE b.user_id = '$user_id' 
        AND b.status IN ('Disetujui', 'Menunggu Pembayaran')
        AND b.tanggal_pendakian >= CURDATE()
        ORDER BY b.created_at DESC
        LIMIT 1
    ");
    if ($query_ticket && mysqli_num_rows($query_ticket) > 0) {
        $active_ticket = mysqli_fetch_assoc($query_ticket);
    }

    // Ambil riwayat pendakian terakhir (3 terakhir)
    $query_history = mysqli_query($conn, "
        SELECT b.*, jp.nama_jalur, jp.gambar
        FROM bookings b
        JOIN jalur_pendaki jp ON b.jalur_id = jp.id
        WHERE b.user_id = '$user_id' AND b.status = 'Selesai'
        ORDER BY b.tanggal_pendakian DESC
        LIMIT 3
    ");
    if ($query_history) {
        while ($row = mysqli_fetch_assoc($query_history)) {
            $history[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - SIMAKSI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assets/css/user_style/profile.css">
</head>
<body>
    <header>
        <div class="logo">
            <img src="../assets/images/MB-Pass-logo.png" alt="SIMAKSI logo">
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
            <a href="#"><i class="fa fa-user" aria-hidden="true"></i></a>
            <a href="#" id="logoutBtn" title="Logout">
                    <i class="fa fa-sign-out" aria-hidden="true"></i>
                </a>
        </div>
    </header>
    
    <div class="main-wrapper">
        <section class="badge-sec">
            <!-- Badge -->
            <div class="badge-content">
                <h1>Profil Pengguna</h1>
                <p>Kelola data diri, dokumen pendakian, dan lihat riwayat pendakian Anda.</p>
            </div>
            
            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-photo">
                    <img src="../assets/images/profile.png" alt="Foto Profil">
                </div>

                <div class="profile-content">
                    <div class="profile-header">
                        <h2><?= htmlspecialchars($user['nama_lengkap']) ?></h2>
                        <button class="edit-btn" onclick="alert('Fitur edit profile akan segera hadir!')">
                            <i class="fa fa-pencil"></i> Edit Profil
                        </button>
                    </div>

                    <div class="profile-info">
                        <div class="info-item">
                            <span>Email</span>
                            <p><?= htmlspecialchars($user['email']) ?></p>
                        </div>

                        <div class="info-item">
                            <span>No. WhatsApp</span>
                            <p><?= htmlspecialchars($user['no_hp'] ?? '-') ?></p>
                        </div>

                        <div class="info-item full">
                            <span>Terdaftar Sejak</span>
                            <p><?= formatTanggalIndo($user['created_at'])['formatted'] ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hero Card -->
            <div class="hero">
                <div class="history">
                    <img src="../assets/images/hero-hiking.png" alt="Total Pendakian">
                    <span>Total Pendakian</span>
                    <p><?= $total_pendakian ?></p>
                </div>
                <div class="soon">
                    <img src="../assets/images/soon-icon.png" alt="Yang Akan Datang">
                    <span>Yang Akan Datang</span>
                    <p><?= $upcoming ?></p>
                </div>
            </div>
        </section>
        
        <!-- Tiket -->
        <?php if ($active_ticket): ?>
        <section class="ticket-section light">
            <div class="ticket-header">
                <div class="ticket-title">
                    <i class="fa fa-ticket"></i>
                    <h3>Tiket SIMAKSI Saya</h3>
                </div>
                <span class="ticket-badge"><?= $upcoming ?> Jadwal Aktif</span>
            </div>

            <div class="ticket-card">
                <!-- LEFT -->
                <div class="ticket-left">
                    <div class="ticket-qr">
                        <img src="../assets/images/qr-code.png" alt="QR Code">
                    </div>
                </div>

                <!-- CENTER -->
                <div class="ticket-center">
                    <span class="payment-status">
                        <i class="fa fa-check-circle"></i> 
                        <?= $active_ticket['status'] == 'Disetujui' ? 'Pembayaran Diterima' : 'Menunggu Pembayaran' ?>
                    </span>

                    <h2><?= htmlspecialchars($active_ticket['nama_jalur']) ?></h2>

                    <p class="booking-code">
                        Kode Booking: <strong><?= htmlspecialchars($active_ticket['kode_booking']) ?></strong>
                    </p>

                    <div class="ticket-info">
                        <span>
                            <i class="fa fa-calendar"></i> 
                            <?= formatTanggalIndo($active_ticket['tanggal_pendakian'])['formatted'] ?>
                        </span>
                        <span>
                            <i class="fa fa-users"></i> 
                            <?= $active_ticket['jumlah_pendaki'] ?> Orang
                        </span>
                    </div>
                </div>

                <!-- RIGHT -->
                <div class="ticket-right">
                    <button class="btn-outline" onclick="showQRCode('<?= htmlspecialchars($active_ticket['kode_booking']) ?>')">
                        <i class="fa fa-qrcode"></i> QR Code
                    </button>
                    <button class="btn-primary" onclick="alert('Fitur download PDF akan segera hadir!')">
                        <i class="fa fa-download"></i> Unduh PDF
                    </button>
                </div>
            </div>
        </section>
        <?php else: ?>
        <section class="ticket-section light">
            <div class="ticket-header">
                <div class="ticket-title">
                    <i class="fa fa-ticket"></i>
                    <h3>Tiket SIMAKSI Saya</h3>
                </div>
                <span class="ticket-badge">0 Jadwal Aktif</span>
            </div>
            <div style="padding: 40px; text-align: center; color: #999;">
                <i class="fa fa-ticket" style="font-size: 48px; opacity: 0.3;"></i>
                <p style="margin-top: 20px;">Belum ada tiket aktif. Yuk booking sekarang!</p>
                <button class="btn-primary" onclick="window.location.href='../pages/kuota.php'" style="margin-top: 20px; padding: 10px 20px; cursor: pointer;">
                    <i class="fa fa-calendar"></i> Booking Sekarang
                </button>
            </div>
        </section>
        <?php endif; ?>

        <!-- History Hike -->
        <section class="history-section light">
            <div class="history-header">
                <h3><i class="fa fa-history"></i> Riwayat Pendakian Terakhir</h3>
                <a href="#" onclick="alert('Fitur riwayat lengkap akan segera hadir!'); return false;" class="link-all">Lihat Semua</a>
            </div>

            <?php if (count($history) > 0): ?>
                <?php foreach ($history as $item): ?>
                <div class="history-card">
                    <img src="<?= $item['gambar'] ? '../assets/images/' . htmlspecialchars($item['gambar']) : '../assets/images/default-mountain.jpg' ?>" 
                         alt="<?= htmlspecialchars($item['nama_jalur']) ?>">
                    <div class="history-info">
                        <h4><?= htmlspecialchars($item['nama_jalur']) ?></h4>
                        <p>
                            <?= formatTanggalIndo($item['tanggal_pendakian'])['formatted'] ?> · 
                            <?= $item['jumlah_pendaki'] ?> Orang
                        </p>
                    </div>
                    <span class="history-status">Selesai</span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="padding: 40px; text-align: center; color: #999;">
                    <i class="fa fa-history" style="font-size: 48px; opacity: 0.3;"></i>
                    <p style="margin-top: 20px;">Belum ada riwayat pendakian</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Help Section -->
        <section class="help-section">
            <div class="help-content">
                <div>
                    <h2>Butuh Bantuan?</h2>
                    <p>
                        Tim kami siap membantu 24/7 jika Anda mengalami kendala
                        dengan pemesanan atau akun Anda.
                    </p>
                </div>

                <div class="help-action">
                    <button class="btn-faq" onclick="window.location.href='../pages/faq.php'">
                        Baca FAQ
                    </button>
                    <button class="btn-contact" onclick="contactSupport()">
                        Hubungi Kami
                    </button>
                </div>
            </div>
        </section>
    </div>
    
    <footer>
        <div class="footer-container">
            <div class="footer-column branding">
                <div class="footer-logo">
                    <div class="logo-box">
                        <img src="../assets/images/MB-Pass-logo.png" alt="SIMAKSI">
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
    <div class="logout-modal" id="logoutModal">
        <div class="logout-box">
            <i class="fa fa-sign-out logout-icon"></i>
            <h3>Keluar dari akun?</h3>
            <p>Anda akan logout dari sistem.</p>

            <div class="logout-actions">
                <button class="btn-cancel" id="cancelLogout">Batal</button>
                <a href="../auth/logout.php" class="btn-logout">Ya, Keluar</a>
            </div>
        </div>
    </div>
    <script src="../assets/js/user/profile.js"></script>
</body>
</html>