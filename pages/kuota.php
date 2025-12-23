<?php
session_start();
require_once '../config/koneksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuota & Jadwal - MB-Pass</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/pages_style/kuota.css">
</head>
<body>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
</div>

<header>
    <div class="logo">
        <img src="../assets/images/MB-Pass-logo.png" alt="MB-Pass logo">
    </div>

    <div class="header-button">
        <ul>
            <li><a href="../index.php">Beranda</a></li>
            <li><a href="track.php">Jalur Pendakian</a></li>
            <li><a href="kuota.php">Kuota & Jadwal</a></li>
            <li><a href="faq.php">FAQ</a></li>
        </ul>
    </div>

    <div class="auth">
        <?php if (!isset($_SESSION['login']) || $_SESSION['login'] !== true): ?>
            <a href="../auth/login.php">Masuk</a>
            <a href="../auth/register.php">Daftar</a>
        <?php else: ?>
            <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? '../admin/dashboard.php' : '../pages/profile.php'; ?>" title="Profile">
                <span style="margin-left: 5px;"><?= $_SESSION['nama'] ?? 'User' ?></span>
            </a>
            <a href="#" id="logoutBtn" title="Logout">
                <i class="fa fa-sign-out" aria-hidden="true"></i>
            </a>
        <?php endif; ?>
    </div>
</header>

<section class="badge-sec">
    <div class="badge">
        <span>
            <i class="fa fa-calendar"></i> Update Kuota Real-time
        </span>
        <h1>Kuota & Jadwal</h1>
        <p>
            Pantau ketersediaan kuota pendakian untuk setiap jalur.<br>
            Pilih tanggal untuk melihat ketersediaan slot.
        </p>
    </div>
</section>

<!-- Date Slider Section -->
<section class="date">
    <div class="date-title">
        <h3>7 Hari ke Depan</h3>
    </div>
    <div class="date-slider-container">
        <button class="previous">
            <i class="fa fa-chevron-left" aria-hidden="true"></i>
        </button>
        <div class="dates" id="datesContainer">
            <!-- Date boxes will be dynamically generated here -->
            <div class="date-box">
                <span>Loading...</span>
                <h2>--</h2>
                <div class="progress-container">
                    <div class="progress-bar" style="width: 0%;"></div>
                </div>
            </div>
        </div>
        <button class="next">
            <i class="fa fa-chevron-right" aria-hidden="true"></i>
        </button>
    </div>
</section>

<!-- Calendar and Quota Section -->
<section class="date">
    <div class="container">

        <!-- Calendar Section -->
        <div class="calendar-section">
            <h2>Pilih Tanggal</h2>

            <div class="calendar-header">
                <button onclick="previousMonth()">‹</button>
                <span id="currentMonth">Loading...</span>
                <button onclick="nextMonth()">›</button>
            </div>

            <div class="calendar-weekdays">
                <div>Su</div>
                <div>Mo</div>
                <div>Tu</div>
                <div>We</div>
                <div>Th</div>
                <div>Fr</div>
                <div>Sa</div>
            </div>

            <div class="calendar-days" id="calendarDays">
                <!-- Calendar days will be dynamically generated here -->
            </div>

            <div class="calendar-legend">
                <h3>Keterangan:</h3>

                <div class="legend-item">
                    <div class="legend-color available"></div>
                    <span>Tersedia (&gt; 40%)</span>
                </div>

                <div class="legend-item">
                    <div class="legend-color almost-full"></div>
                    <span>Hampir Penuh (≤ 40%)</span>
                </div>

                <div class="legend-item">
                    <div class="legend-color full"></div>
                    <span>Penuh</span>
                </div>
            </div>
        </div>

        <!-- Quota Section -->
        <div class="quota-section">
            <div class="quota-header">
                <h1 id="quotaHeaderTitle">Memuat data kuota...</h1>
            </div>

            <!-- Quota cards will be dynamically generated here -->
            <div id="quotaCardsContainer">
                <!-- Loading placeholder -->
                <div class="quota-card" style="border-left-color: #ccc;">
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <i class="fa fa-spinner fa-spin" style="font-size: 32px; margin-bottom: 15px;"></i>
                        <p>Memuat data kuota...</p>
                    </div>
                </div>
            </div>

            <!-- Total Summary -->
            <div class="total-summary" id="totalSummary">
                <div>
                    <h3>Total Ketersediaan</h3>
                    <p>Seluruh jalur untuk tanggal ini</p>
                </div>

                <div style="text-align: right;">
                    <div class="total-number">--</div>
                    <div class="total-label">dari -- slot</div>
                </div>
            </div>
        </div>
    </div>
</section>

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
                <li><a href="track.php">Jalur Pendakian</a></li>
                <li><a href="kuota.php">Kuota & Jadwal</a></li>
                <li><a href="faq.php">FAQ</a></li>
                <li><a href="#">Syarat & Ketentuan</a></li>
            </ul>
        </div>

        <div class="footer-column">
            <h4>Kontak</h4>
            <ul class="contact-info">
                <li><i class="fa fa-phone"></i> +62 812-3456-7890</li>
                <li><a href="mailto:info@simaksi-merbabu.id"><i class="fa fa-envelope"></i> info@simaksi-merbabu.id</a></li>
                <li><i class="fa fa-map-marker"></i> Basecamp Gunung Merbabu, Sawangan, Jawa Tengah</li>
            </ul>
        </div>

        <div class="footer-column">
            <h4>Ikuti Kami</h4>
            <div class="social-links">
                <a href="#"><i class="fa-brands fa-facebook"></i></a>
                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                <a href="#"><i class="fa-brands fa-twitter"></i></a>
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

<script src="../assets/js/pages_js/kuota.js"></script>
<script>
    // Inject login status to JavaScript
    window.userLoggedIn = <?= isset($_SESSION['login']) && $_SESSION['login'] === true ? 'true' : 'false' ?>;
</script>

</body>
</html>