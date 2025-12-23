<?php
session_start();
require_once '../config/koneksi.php';
$query = mysqli_query($conn, "SELECT * FROM faq ORDER BY kategori DESC, urutan ASC");

// Kelompokkan data berdasarkan kategori
$faq_data = [];
while ($row = mysqli_fetch_assoc($query)) {
    $faq_data[$row['kategori']][] = $row;
}

// Fungsi helper untuk menentukan ikon kategori
function getCategoryIcon($kategori) {
    if ($kategori == 'Pendaftaran') return 'fa-file-text-o';
    if ($kategori == 'Pembayaran') return 'fa-credit-card';
    return 'fa-question-circle';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - MB-Pass</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assets/css/pages_style/faq.css">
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
            <span><i class="fa fa-question-circle" aria-hidden="true"></i>Pusat Bantuan</span>
            <h1>Pertanyaan Umum (FAQ)</h1>
            <p>Temukan jawaban atas pertanyaan yang sering diajukan<br>tentang pendaftaran SIMAKSI dan pendakian Gunung Merbabu.</p>
        </div>
    </section>

    <section class="question" id="faq">
        <div class="faq-layout">
            
            <div class="faq-main-content">
                
                <?php if (empty($faq_data)) : ?>
                    <p style="text-align:center;">Belum ada data FAQ.</p>
                <?php else : ?>
                    
                    <?php foreach ($faq_data as $kategori => $items) : ?>
                        <div class="faq-group">
                            <div class="faq-header">
                                <div class="faq-icon">
                                    <i class="fa <?= getCategoryIcon($kategori) ?>"></i>
                                </div>
                                <h2><?= $kategori ?></h2>
                            </div>

                            <div class="faq-list">
                                <?php foreach ($items as $item) : ?>
                                    <div class="faq-item">
                                        <button class="faq-question">
                                            <span><?= $item['pertanyaan'] ?></span>
                                            <i class="fa fa-chevron-down"></i>
                                        </button>
                                        <div class="faq-answer">
                                            <p><?= $item['jawaban'] ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <div class="faq-sidebar">
                <div class="contact-card sticky-card">
                    <h3>Masih Ada Pertanyaan?</h3>
                    <p class="contact-subtitle">Hubungi tim kami untuk bantuan lebih lanjut</p>
                    
                    <div class="contact-options">
                        <a href="#" class="contact-item">
                            <div class="c-icon-box"><i class="fa fa-phone"></i></div>
                            <div class="c-info">
                                <span class="c-label">Telepon</span>
                                <span class="c-value">+62 812-3456-7890</span>
                            </div>
                        </a>
                        <a href="#" class="contact-item">
                            <div class="c-icon-box"><i class="fa fa-envelope-o"></i></div>
                            <div class="c-info">
                                <span class="c-label">Email</span>
                                <span class="c-value">info@simaksi-merbabu.id</span>
                            </div>
                        </a>
                        <a href="#" class="contact-item">
                            <div class="c-icon-box"><i class="fa fa-whatsapp"></i></div>
                            <div class="c-info">
                                <span class="c-label">WhatsApp</span>
                                <span class="c-value">Chat dengan Admin</span>
                            </div>
                        </a>
                    </div>

                    <div class="c-divider"></div>

                    <div class="operational-info">
                        <span class="op-label">Jam Operasional:</span>
                        <strong class="op-days">Senin - Minggu</strong>
                        <span class="op-time">06.00 - 22.00 WIB</span>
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

    <script src="../assets/js/pages_js/faq.js"></script>
</body>
</html>