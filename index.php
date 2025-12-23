<?php
session_start();
require_once 'config/koneksi.php';

// Get today's date
$today = date('Y-m-d');

// Query untuk mendapatkan data jalur dengan kuota hari ini
$query = mysqli_query($conn, "
    SELECT 
        jp.id,
        jp.nama_jalur,
        jp.jarak,
        jp.tingkat_kesulitan,
        jp.kuota_harian,
        jp.status,
        COALESCE(kj.kuota_terisi, 0) as kuota_terisi,
        COALESCE(kj.kuota_total, jp.kuota_harian) as kuota_total
    FROM jalur_pendaki jp
    LEFT JOIN kuota_jalur kj ON jp.id = kj.jalur_id AND kj.tanggal = '$today'
    WHERE jp.status = 'Buka'
    ORDER BY jp.id ASC
");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MB-Pass - Sistem Manajemen Pendakian Gunung Merbabu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="./assets/css/index.css">
</head>
<body>
    <header>
        <div class="logo">
            <img src="assets/images/MB-Pass-logo.png" alt="MB-Pass logo">
        </div>
        <div class="header-button">
            <ul>
                <li><a href="index.php">Beranda</a></li>
                <li><a href="./pages/track.php">Jalur Pendakian</a></li>
                <li><a href="./pages/kuota.php">Kuota & Jadwal</a></li>
                <li><a href="./pages/faq.php">FAQ</a></li>
            </ul>
        </div>
        <div class="auth">
            <?php if (!isset($_SESSION['login']) || $_SESSION['login'] !== true): ?>
                <a href="./auth/login.php">Masuk</a>
                <a href="./auth/register.php">Daftar</a>
            <?php else: ?>
                <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? './admin/dashboard.php' : './user/profile.php'; ?>" title="Profile">
                    <span style="margin-left: 5px;"><?= $_SESSION['nama'] ?? 'User' ?></span>
                </a>
                <a href="#" id="logoutBtn" title="Logout">
                    <i class="fa fa-sign-out" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="hero-content">
                <h1>Daki Gunung Merbabu<br><span>Dengan Aman</span></h1>
                <p>
                    Sistem Informasi Manajemen Pendakian untuk memastikan keselamatan<br>
                    dan kelestarian Gunung Merbabu. Daftar sekarang, daki dengan tenang.
                </p>
                <div class="btn">
                    <?php if (!isset($_SESSION['login']) || $_SESSION['login'] !== true): ?>
                        <a href="./auth/register.php" class="btn-1">Daftar Sekarang</a>
                    <?php else: ?>
                        <a href="./pages/kuota.php" class="btn-1">Booking Sekarang</a>
                    <?php endif; ?>
                    <a href="./pages/kuota.php" class="btn-2">Cek Kuota</a>
                </div>
            </div>

            <div class="info-cart">
                <div class="info-item">
                    <h2 class="counter" data-target="3145">0</h2>
                    <p>Mdpl</p>
                </div>
                <div class="info-item">
                    <h2 class="counter" data-target="3">0</h2>
                    <p>Jalur Pendakian Resmi</p>
                </div>
                <div class="info-item">
                    <?php
                    // Hitung total kuota hari ini
                    $total_kuota = 0;
                    $temp_query = mysqli_query($conn, "SELECT kuota_harian FROM jalur_pendaki WHERE status = 'Buka'");
                    while ($temp = mysqli_fetch_assoc($temp_query)) {
                        $total_kuota += $temp['kuota_harian'];
                    }
                    ?>
                    <h2 class="counter" data-target="<?= $total_kuota ?>">0</h2>
                    <p>Kuota/Hari</p>
                </div>
            </div>
        </section>

        <!-- section-2 -->
        <section class="desc">
            <div class="desc-content">
                <h2>Mengapa Gunung Merbabu?</h2>
                <p>
                    Daftar pendakian kini lebih mudah melalui platform digital resmi
                    untuk pendaftaran dan perizinan pendakian Gunung Merbabu—praktis,
                    aman, dan terpercaya.
                </p>
            </div>

            <div class="desc-card">
                <div class="card">
                    <h3>Pendaftaran Online</h3>
                    <p>Daftar SIMAKSI dari mana saja tanpa perlu datang ke basecamp</p>
                </div>
                <div class="card">
                    <h3>Cek Kuota Real-time</h3>
                    <p>Pantau ketersediaan kuota jalur pendakian setiap harinya</p>
                </div>
                <div class="card">
                    <h3>SIMAKSI Digital</h3>
                    <p>Dapatkan izin pendakian digital dengan QR Code yang valid</p>
                </div>
                <div class="card">
                    <h3>Manajemen Tim</h3>
                    <p>Kelola data anggota tim pendakian dengan mudah</p>
                </div>
            </div>
        </section>

        <!-- section-3 -->
        <section class="status">
            <div class="status-content">
                <div class="status-header">
                    <div class="text-left">
                        <h2>Status Jalur Hari Ini</h2>
                        <p>Pantau ketersediaan kuota setiap jalur pendakian (<?= date('d F Y') ?>)</p>
                    </div>
                    <div class="status-btn">
                        <a href="./pages/kuota.php" class="btn-status">Lihat Semua Jadwal <i class="fa fa-arrow-right"></i></a>
                    </div>
                </div>

                <div class="path-cards-container">
                    <?php 
                    if (mysqli_num_rows($query) > 0):
                        while ($row = mysqli_fetch_assoc($query)): 
                            // Hitung kuota tersisa real-time
                            $kuota_terisi = $row['kuota_terisi'];
                            $kuota_total = $row['kuota_total'];
                            $kuota_tersisa = $kuota_total - $kuota_terisi;
                            
                            // Hitung persentase
                            $persentase = $kuota_total > 0 ? ($kuota_terisi / $kuota_total) * 100 : 0;
                            
                            // Tentukan status dan class badge
                            if ($persentase >= 100) {
                                $status_text = 'Penuh';
                                $badgeClass = 'full';
                                $cardClass = 'card-full';
                            } elseif ($persentase >= 80) {
                                $status_text = 'Hampir Penuh';
                                $badgeClass = 'almost-full';
                                $cardClass = '';
                            } else {
                                $status_text = 'Tersedia';
                                $badgeClass = 'open';
                                $cardClass = '';
                            }
                    ?>
                        <div class="path-card <?= $cardClass ?>">
                            <div class="path-header">
                                <div class="path-title-row">
                                    <h3>Jalur <?= ucfirst($row['nama_jalur']) ?></h3>
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= $status_text ?>
                                    </span>
                                </div>

                                <div class="path-meta">
                                    <span><i class="fa fa-map-marker"></i> <?= $row['jarak'] ?></span>
                                    <span class="dot">•</span>
                                    <span><?= $row['tingkat_kesulitan'] ?></span>
                                </div>
                            </div>

                            <div class="path-body">
                                <div class="quota-row">
                                    <span>Kuota tersisa</span>
                                    <span class="quota-number">
                                        <strong><?= $kuota_tersisa ?></strong> / <?= $kuota_total ?>
                                    </span>
                                </div>

                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?= min($persentase, 100) ?>%;"></div>
                                </div>

                                <?php if ($persentase < 100): ?>
                                    <?php if (!isset($_SESSION['login']) || $_SESSION['login'] !== true): ?>
                                        <a href="./auth/login.php" class="btn-register">Login untuk Daftar</a>
                                    <?php else: ?>
                                        <a href="./pages/booking.php?jalur=<?= $row['id'] ?>&tanggal=<?= $today ?>" class="btn-register">Daftar Sekarang</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn-register-full" disabled>Kuota Penuh</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <div style="text-align: center; padding: 40px; width: 100%;">
                            <i class="fa fa-info-circle" style="font-size: 48px; color: #999; margin-bottom: 15px;"></i>
                            <p style="color: #666;">Belum ada jalur pendakian yang tersedia saat ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="how-to">
            <div class="how-to-content">
                <h2>Cara Mendaftar SIMAKSI</h2>
                <p>Ikuti langkah mudah berikut untuk mendapatkan izin pendakian resmi</p>

                <div class="stepper-wrapper">
                    <div class="stepper-item">
                        <div class="step-counter">1</div>
                        <h3>Buat Akun</h3>
                        <p>Daftar dengan email dan lengkapi profil Anda</p>
                    </div>

                    <div class="stepper-item">
                        <div class="step-counter">2</div>
                        <h3>Pilih Jadwal</h3>
                        <p>Tentukan jalur dan tanggal pendakian</p>
                    </div>

                    <div class="stepper-item">
                        <div class="step-counter">3</div>
                        <h3>Isi Data Tim</h3>
                        <p>Lengkapi data seluruh anggota tim</p>
                    </div>

                    <div class="stepper-item">
                        <div class="step-counter">4</div>
                        <h3>Bayar & Dapat SIMAKSI</h3>
                        <p>Lakukan pembayaran dan terima izin digital</p>
                    </div>
                </div>

                <div class="how-to-footer">
                    <?php if (!isset($_SESSION['login']) || $_SESSION['login'] !== true): ?>
                        <a href="./auth/register.php" class="btn-start">Mulai Pendaftaran</a>
                    <?php else: ?>
                        <a href="./pages/kuota.php" class="btn-start">Booking Sekarang</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="footer-container">
            <div class="footer-column branding">
                <div class="footer-logo">
                    <div class="logo-box">
                        <img src="assets/images/MB-Pass-logo.png" alt="">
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
                    <li><a href="./pages/track.php">Jalur Pendakian</a></li>
                    <li><a href="./pages/kuota.php">Kuota & Jadwal</a></li>
                    <li><a href="./pages/faq.php">FAQ</a></li>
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
                <a href="./auth/logout.php" class="btn-logout">Ya, Keluar</a>
            </div>
        </div>
    </div>

    <script src="assets/js/index.js"></script>
</body>
</html>