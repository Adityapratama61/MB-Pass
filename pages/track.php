<?php
session_start();
require_once '../config/koneksi.php';

$query = mysqli_query($conn, "
    SELECT 
        id,
        nama_jalur,
        deskripsi,
        jarak,
        kuota_harian,
        harga,
        tingkat_kesulitan,
        status,
        gambar,
        durasi
    FROM jalur_pendaki
    WHERE status = 'Buka'
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jalur Pendakian - MB-Pass</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assets/css/pages_style/track.css">
</head>
<body>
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
                <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? '../admin/dashboard.php' : '../user/profile.php'; ?>" title="Profile">
                    <span style="margin-left: 5px;"><?= $_SESSION['nama'] ?? 'User' ?></span>
                </a>
                <a href="#" id="logoutBtn" title="Logout">
                    <i class="fa fa-sign-out" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <section class="track-sec">
        <div class="badge">
            <span><i class="fa fa-map-marker" aria-hidden="true"></i> 3 Jalur Resmi</span>
            <h1>Jalur Pendakian</h1>
            <p>Pilih jalur pendakian yang sesuai dengan kemampuan dan pengalaman Anda.<br>Setiap jalur memiliki karakteristik dan tingkat kesulitan yang berbeda.</p>
        </div>

        <?php while ($row = mysqli_fetch_assoc($query)) { ?>
        <div class="trails-list">
            <div class="trail-card">
                <div class="trail-image">
                    <?php if (!empty($row['gambar'])): ?>
                        <img src="../assets/images/jalur/<?= htmlspecialchars($row['gambar']) ?>" alt="<?= htmlspecialchars($row['nama_jalur']) ?>">
                    <?php else: ?>
                        <img src="../assets/images/default-mountain.jpg" alt="Default Mountain">
                    <?php endif; ?>
                </div>

                <div class="trail-content">
                    <div class="trail-header">
                        <h2 class="trail-title">Jalur <?= ucfirst($row['nama_jalur']) ?></h2>
                        <div class="trail-price">
                            <span class="price-label">Mulai dari</span>
                            <span class="price-amount">Rp <?= number_format($row['harga'],0,',','.') ?></span>
                        </div>
                    </div>

                    <div class="trail-tags">
                        <span class="tag tag-difficulty-medium">~ <?= $row['tingkat_kesulitan'] ?></span>
                        <span class="tag tag-checkpoint">Pos Pendakian</span>
                        <span class="tag tag-water">Sumber Air</span>
                        <span class="tag tag-camping">Area Camping</span>
                    </div>

                    <p class="trail-description">
                        <?= $row['deskripsi'] ?>
                    </p>

                    <div class="trail-stats">
                        <div class="stat-item">
                            <div class="stat-label">
                                <i class="fa fa-location-dot"></i> Jarak
                            </div>
                            <div class="stat-value"><?= $row['jarak'] ?></div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-label">
                                <i class="fa fa-clock"></i> Durasi
                            </div>
                            <div class="stat-value"><?= $row['durasi'] ?></div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-label">
                                <i class="fa fa-users"></i> Kuota
                            </div>
                            <div class="stat-value"><?= $row['kuota_harian'] ?> orang</div>
                        </div>
                    </div>

                    <div class="divider"></div>

                    <div class="highlight-section">
                        <h3 class="highlight-title">Highlight Jalur:</h3>
                        <div class="highlight-grid">
                            <div class="highlight-item">
                                <i class="fa fa-check-circle"></i>
                                <span>Jalur resmi & aman</span>
                            </div>
                            <div class="highlight-item">
                                <i class="fa fa-check-circle"></i>
                                <span>Pemandangan alam indah</span>
                            </div>
                            <div class="highlight-item">
                                <i class="fa fa-check-circle"></i>
                                <span>Pos peristirahatan tersedia</span>
                            </div>
                            <div class="highlight-item">
                                <i class="fa fa-check-circle"></i>
                                <span>Area camping resmi</span>
                            </div>
                        </div>
                    </div>

                    <div class="trail-actions">
                        <?php if (!isset($_SESSION['login']) || $_SESSION['login'] !== true): ?>
                            <a href="../auth/login.php" class="btn btn-primary">Login untuk Daftar</a>
                        <?php else: ?>
                            <?php 
                            // Set default tanggal = besok (hari ini + 1 day)
                            $tomorrow = date('Y-m-d', strtotime('+1 day'));
                            ?>
                            <a href="../process/regist_page.php?jalur=<?= $row['id'] ?>&tanggal=<?= $tomorrow ?>" class="btn btn-primary">
                                Daftar via Jalur Ini
                            </a>
                        <?php endif; ?>
                        <a href="kuota.php" class="btn btn-secondary">Cek Ketersediaan</a>
                    </div>
                </div>
            </div>
        </div>
        <?php } ?>

    </section>

    <section class="caution">
        <div class="caution-card">
            <div class="caution-icon">
                <div class="caution-icon-circle">
                    <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                </div>
            </div>
            <div class="caution-content">
                <h2 class="caution-title">Perhatian Keselamatan</h2>
                <ul class="caution-list">
                    <li class="caution-item">Pastikan kondisi fisik Anda prima sebelum mendaki</li>
                    <li class="caution-item">Bawa peralatan pendakian yang lengkap dan sesuai standar</li>
                    <li class="caution-item">Patuhi instruksi petugas dan jangan menyimpang dari jalur resmi</li>
                    <li class="caution-item">Jaga kebersihan dan kelestarian alam Gunung Merbabu</li>
                    <li class="caution-item">Laporkan keadaan darurat ke nomor: 119 / +62 812-9999-8888</li>
                </ul>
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

    <script src="../assets/js/pages_js/track.js"></script>
</body>
</html>