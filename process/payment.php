<?php
session_start();
require_once '../config/koneksi.php';

// 1. Cek Login
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

// 2. Ambil Kode Booking
$kode_booking = isset($_GET['kode']) ? mysqli_real_escape_string($conn, $_GET['kode']) : null;
if (!$kode_booking) {
    $_SESSION['error'] = "Kode booking tidak ditemukan.";
    header("Location: ../pages/kuota.php");
    exit();
}

// 3. Ambil Data Booking & Jalur
$query = mysqli_query($conn, "
    SELECT b.*, jp.nama_jalur, u.nama_lengkap 
    FROM bookings b 
    JOIN jalur_pendaki jp ON b.jalur_id = jp.id
    JOIN users u ON b.user_id = u.id_user 
    WHERE b.kode_booking = '$kode_booking'
");

$booking = mysqli_fetch_assoc($query);

if (!$booking) {
    $_SESSION['error'] = "Data booking tidak valid.";
    header("Location: ../pages/kuota.php");
    exit();
}

// 4. PROSES PEMBAYARAN & UPLOAD BUKTI
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi_bayar'])) {
    $metode_pembayaran = mysqli_real_escape_string($conn, $_POST['metode_pembayaran']);
    
    // Handle file upload bukti pembayaran
    $upload_dir = '../uploads/payments/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $bukti_pembayaran = null;
    
    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] == 0) {
        $file_ext = pathinfo($_FILES['bukti_bayar']['name'], PATHINFO_EXTENSION);
        $bukti_name = 'BUKTI_' . $kode_booking . '_' . time() . '.' . $file_ext;
        $bukti_path = $upload_dir . $bukti_name;
        
        // Validate file size (max 2MB)
        if ($_FILES['bukti_bayar']['size'] > 2 * 1024 * 1024) {
            $_SESSION['error'] = "Ukuran file terlalu besar. Maksimal 2MB.";
        } else {
            if (move_uploaded_file($_FILES['bukti_bayar']['tmp_name'], $bukti_path)) {
                $bukti_pembayaran = $bukti_name;
            }
        }
    }
    
    // Update booking dengan metode pembayaran dan bukti
    if ($bukti_pembayaran) {
        $update = mysqli_query($conn, "
            UPDATE bookings 
            SET metode_pembayaran = '$metode_pembayaran',
                bukti_pembayaran = '$bukti_pembayaran',
                status_pembayaran = 'Verifikasi',
                status = 'Menunggu Pembayaran'
            WHERE kode_booking = '$kode_booking'
        ");
        
        if ($update) {
            $_SESSION['success'] = "Bukti pembayaran berhasil diupload! Menunggu verifikasi admin.";
            header("Location: booking_success.php?kode=$kode_booking");
            exit();
        } else {
            $_SESSION['error'] = "Gagal memproses pembayaran: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['error'] = "Harap upload bukti pembayaran!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - MB-Pass</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assets/css/user_style/regist_page.css">
    <style>
        .payment-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .payment-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }
        .payment-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid #e5e7eb;
        }
        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 15px;
        }
        .card-header h3 {
            font-size: 1.25rem;
            font-weight: 600;
        }
        .card-header i {
            font-size: 1.4rem;
            color: #15803d;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
        }
        .detail-row span:first-child {
            color: #6b7280;
            font-size: 0.9rem;
        }
        .detail-row span:last-child {
            font-weight: 600;
            color: #374151;
        }
        .detail-row.total {
            border-top: 2px solid #e5e7eb;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 1.1rem;
        }
        .detail-row.total span:last-child {
            color: #15803d;
            font-size: 1.3rem;
        }
        .payment-method-select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
            margin-bottom: 20px;
        }
        .payment-info {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
            margin: 20px 0;
            display: none;
        }
        .payment-info.active {
            display: block;
        }
        .payment-info h4 {
            color: #1e40af;
            margin-bottom: 10px;
        }
        .va-number {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin: 15px 0;
        }
        .va-number b {
            font-size: 24px;
            letter-spacing: 2px;
            color: #15803d;
        }
        .upload-area {
            border: 2px dashed #e5e7eb;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            margin: 20px 0;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-area:hover {
            border-color: #15803d;
            background: #f0fdf4;
        }
        .upload-area.has-file {
            border-color: #15803d;
            background: #dcfce7;
        }
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: #15803d;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-submit:hover {
            background: #166534;
        }
        .btn-submit:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }
        @media (max-width: 768px) {
            .payment-grid {
                grid-template-columns: 1fr;
            }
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
    <div class="payment-container">
        <div class="badge-sec">
            <span class="pill">
                <i class="fa fa-credit-card"></i> Pembayaran
            </span>
            <h1>Selesaikan Pembayaran</h1>
            <p>Pilih metode pembayaran dan upload bukti transfer Anda.</p>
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

        <div class="payment-grid">
            <!-- Order Details -->
            <div class="payment-card">
                <div class="card-header">
                    <i class="fa fa-file-text"></i>
                    <h3>Ringkasan Pesanan</h3>
                </div>
                
                <div class="detail-row">
                    <span>Kode Booking</span>
                    <span style="color: #15803d; font-family: monospace;"><?= $booking['kode_booking'] ?></span>
                </div>
                <div class="detail-row">
                    <span>Nama Pemesan</span>
                    <span><?= htmlspecialchars($booking['nama_ketua']) ?></span>
                </div>
                <div class="detail-row">
                    <span>Jalur</span>
                    <span>Jalur <?= ucfirst($booking['nama_jalur']) ?></span>
                </div>
                <div class="detail-row">
                    <span>Tanggal Pendakian</span>
                    <span><?= date('d M Y', strtotime($booking['tanggal_pendakian'])) ?></span>
                </div>
                <div class="detail-row">
                    <span>Jumlah Pendaki</span>
                    <span><?= $booking['jumlah_pendaki'] ?> Orang</span>
                </div>
                <div class="detail-row total">
                    <span>Total Pembayaran</span>
                    <span>Rp <?= number_format($booking['total_biaya'], 0, ',', '.') ?></span>
                </div>
            </div>

            <!-- Payment Method -->
            <div class="payment-card">
                <div class="card-header">
                    <i class="fa fa-credit-card"></i>
                    <h3>Metode Pembayaran</h3>
                </div>

                <form method="POST" enctype="multipart/form-data" id="paymentForm">
                    <input type="hidden" name="konfirmasi_bayar" value="1">
                    
                    <label style="font-size: 0.9rem; font-weight: 600; color: #374151; margin-bottom: 8px; display: block;">
                        Pilih Metode <span style="color:red">*</span>
                    </label>
                    <select name="metode_pembayaran" id="paymentType" class="payment-method-select" required>
                        <option value="" disabled selected>-- Pilih Metode Pembayaran --</option>
                        <option value="Transfer Bank">Transfer Bank / Virtual Account</option>
                        <option value="E-Wallet">E-Wallet (OVO/Gopay/Dana)</option>
                        <option value="QRIS">QRIS (Scan QR)</option>
                    </select>

                    <!-- Payment Info Display -->
                    <div id="bankInfo" class="payment-info">
                        <h4><i class="fa fa-bank"></i> Transfer Bank</h4>
                        <div class="va-number">
                            <small style="color: #666;">Nomor Rekening</small><br>
                            <b id="vaNumber">-</b><br>
                            <small style="color: #666;">a.n. MB-Pass SIMAKSI</small>
                        </div>
                        <p style="font-size: 0.85rem; color: #666;">
                            <i class="fa fa-info-circle"></i> Transfer ke nomor rekening di atas, lalu upload bukti transfer.
                        </p>
                    </div>

                    <div id="walletInfo" class="payment-info">
                        <h4><i class="fa fa-mobile"></i> E-Wallet</h4>
                        <div class="va-number">
                            <small style="color: #666;">Nomor E-Wallet</small><br>
                            <b id="walletNumber">-</b><br>
                            <small style="color: #666;">a.n. MB-Pass SIMAKSI</small>
                        </div>
                        <p style="font-size: 0.85rem; color: #666;">
                            <i class="fa fa-info-circle"></i> Transfer ke nomor e-wallet di atas, lalu upload bukti transfer.
                        </p>
                    </div>

                    <div id="qrisInfo" class="payment-info">
                        <h4><i class="fa fa-qrcode"></i> QRIS Payment</h4>
                        <div style="text-align: center; padding: 20px;">
                            <img id="qrisImage" src="" alt="QR Code" style="max-width: 200px; border: 1px solid #e5e7eb; border-radius: 8px;">
                        </div>
                        <p style="font-size: 0.85rem; color: #666;">
                            <i class="fa fa-info-circle"></i> Scan QR code di atas untuk membayar, lalu upload bukti pembayaran.
                        </p>
                    </div>

                    <!-- Upload Bukti Bayar -->
                    <div style="margin-top: 30px;">
                        <label style="font-size: 0.9rem; font-weight: 600; color: #374151; margin-bottom: 8px; display: block;">
                            Upload Bukti Pembayaran <span style="color:red">*</span>
                        </label>
                        <div class="upload-area" id="uploadArea" onclick="document.getElementById('buktiFile').click()">
                            <i class="fa fa-cloud-upload" style="font-size: 40px; color: #9ca3af; margin-bottom: 10px;"></i>
                            <p style="color: #6b7280; margin: 10px 0;">
                                <strong>Klik untuk upload</strong> atau drag & drop
                            </p>
                            <small style="color: #9ca3af;">Format: JPG, PNG, PDF (Max 2MB)</small>
                            <input type="file" name="bukti_bayar" id="buktiFile" accept="image/*,application/pdf" required style="display: none;">
                        </div>
                        <div id="fileInfo" style="display: none; padding: 10px; background: #dcfce7; border-radius: 8px; margin-top: 10px;">
                            <i class="fa fa-check-circle" style="color: #15803d;"></i>
                            <span id="fileName" style="margin-left: 5px; color: #15803d;"></span>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submitBtn" disabled>
                        <i class="fa fa-paper-plane"></i> Konfirmasi Pembayaran
                    </button>
                </form>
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
                </p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 SIMAKSI Gunung Merbabu.</p>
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
        const paymentType = document.getElementById('paymentType');
        const bankInfo = document.getElementById('bankInfo');
        const walletInfo = document.getElementById('walletInfo');
        const qrisInfo = document.getElementById('qrisInfo');
        const uploadArea = document.getElementById('uploadArea');
        const buktiFile = document.getElementById('buktiFile');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const submitBtn = document.getElementById('submitBtn');

        // Payment method change
        paymentType.addEventListener('change', function() {
            // Hide all
            bankInfo.classList.remove('active');
            walletInfo.classList.remove('active');
            qrisInfo.classList.remove('active');

            // Show selected
            if (this.value === 'Transfer Bank') {
                bankInfo.classList.add('active');
                // Generate VA
                const va = '88' + Math.floor(1000000000 + Math.random() * 9000000000);
                document.getElementById('vaNumber').textContent = va;
            } else if (this.value === 'E-Wallet') {
                walletInfo.classList.add('active');
                // Generate wallet number
                const wallet = '08' + Math.floor(100000000 + Math.random() * 900000000);
                document.getElementById('walletNumber').textContent = wallet;
            } else if (this.value === 'QRIS') {
                qrisInfo.classList.add('active');
                // Generate QR
                const qrText = 'MBPASS_' + Date.now();
                document.getElementById('qrisImage').src = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${qrText}`;
            }

            checkFormValidity();
        });

        // File upload
        buktiFile.addEventListener('change', function() {
            if (this.files.length > 0) {
                const file = this.files[0];
                
                // Check file size
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file terlalu besar! Maksimal 2MB');
                    this.value = '';
                    return;
                }

                uploadArea.classList.add('has-file');
                fileInfo.style.display = 'block';
                fileName.textContent = file.name;
                checkFormValidity();
            }
        });

        // Check form validity
        function checkFormValidity() {
            if (paymentType.value && buktiFile.files.length > 0) {
                submitBtn.disabled = false;
            } else {
                submitBtn.disabled = true;
            }
        }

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