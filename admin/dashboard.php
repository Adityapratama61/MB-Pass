<?php
session_start();
require_once '../config/koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Dashboard';

// Get statistics
$stats = [];

// Total Jalur Pendakian
$query = mysqli_query($conn, "SELECT COUNT(*) as total FROM jalur_pendaki");
$stats['total_jalur'] = mysqli_fetch_assoc($query)['total'];

// Total Users
$query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stats['total_users'] = mysqli_fetch_assoc($query)['total'];

// Total Kuota Hari Ini
$today = date('Y-m-d');
$query = mysqli_query($conn, "SELECT SUM(kuota_total) as total FROM kuota_jalur WHERE tanggal = '$today'");
$stats['kuota_hari_ini'] = mysqli_fetch_assoc($query)['total'] ?? 0;

// Total Terisi Hari Ini
$query = mysqli_query($conn, "SELECT SUM(kuota_terisi) as total FROM kuota_jalur WHERE tanggal = '$today'");
$stats['terisi_hari_ini'] = mysqli_fetch_assoc($query)['total'] ?? 0;

// Kuota Tersedia Hari Ini
$stats['tersedia_hari_ini'] = $stats['kuota_hari_ini'] - $stats['terisi_hari_ini'];

// Total Booking 7 Hari Terakhir
$week_ago = date('Y-m-d', strtotime('-7 days'));
$query = mysqli_query($conn, "SELECT SUM(kuota_terisi) as total FROM kuota_jalur WHERE tanggal BETWEEN '$week_ago' AND '$today'");
$stats['booking_minggu_ini'] = mysqli_fetch_assoc($query)['total'] ?? 0;

// Recent Bookings (10 terakhir dari kuota_jalur yang terisi)
$recent_bookings = mysqli_query($conn, "
    SELECT 
        kj.tanggal,
        jp.nama_jalur,
        kj.kuota_terisi,
        kj.kuota_total,
        kj.status,
        kj.created_at
    FROM kuota_jalur kj
    JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
    WHERE kj.kuota_terisi > 0
    ORDER BY kj.tanggal DESC, kj.created_at DESC
    LIMIT 10
");

// Jalur Statistics
$jalur_stats = mysqli_query($conn, "
    SELECT 
        jp.id,
        jp.nama_jalur,
        jp.kuota_harian,
        jp.status,
        COALESCE(SUM(kj.kuota_terisi), 0) as total_terisi_bulan_ini
    FROM jalur_pendaki jp
    LEFT JOIN kuota_jalur kj ON jp.id = kj.jalur_id 
        AND MONTH(kj.tanggal) = MONTH(CURDATE())
        AND YEAR(kj.tanggal) = YEAR(CURDATE())
    GROUP BY jp.id
    ORDER BY jp.id ASC
");

// Top 3 Jalur Populer Bulan Ini
$top_jalur = mysqli_query($conn, "
    SELECT 
        jp.nama_jalur,
        COALESCE(SUM(kj.kuota_terisi), 0) as total_pendaftar
    FROM jalur_pendaki jp
    LEFT JOIN kuota_jalur kj ON jp.id = kj.jalur_id 
        AND MONTH(kj.tanggal) = MONTH(CURDATE())
        AND YEAR(kj.tanggal) = YEAR(CURDATE())
    GROUP BY jp.id
    ORDER BY total_pendaftar DESC
    LIMIT 3
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Admin MB-Pass</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .top-jalur-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .top-jalur-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 8px;
        }
        .rank-badge {
            font-size: 32px;
            width: 50px;
            text-align: center;
        }
        .jalur-info h4 {
            font-size: 16px;
            margin-bottom: 4px;
        }
        .jalur-info p {
            color: #666;
            font-size: 14px;
        }
        .system-info {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
            font-size: 14px;
        }
        .info-label i {
            color: #346335;
            width: 20px;
        }
        .info-value {
            font-weight: 600;
            color: #1a1a1a;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <?php include 'includes/header.php'; ?>

        <!-- Dashboard Content -->
        <div class="dashboard-container">
            <!-- Welcome Section -->
            <div class="welcome-card">
                <div class="welcome-content">
                    <h2>Selamat Datang, <?= $_SESSION['nama'] ?? 'Admin' ?>! 👋</h2>
                    <p>Berikut adalah ringkasan aktivitas sistem MB-Pass hari ini.</p>
                </div>
                <div class="welcome-date">
                    <i class="fa fa-calendar"></i>
                    <?= date('l, d F Y') ?>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">
                        <i class="fa fa-calendar-check-o"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['kuota_hari_ini']) ?></h3>
                        <p>Total Kuota Hari Ini</p>
                    </div>
                    <div class="stat-badge">
                        <i class="fa fa-info-circle"></i>
                    </div>
                </div>

                <div class="stat-card stat-warning">
                    <div class="stat-icon">
                        <i class="fa fa-users"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['terisi_hari_ini']) ?></h3>
                        <p>Terisi Hari Ini</p>
                    </div>
                    <a href="kuota.php" class="stat-link">Lihat Detail →</a>
                </div>

                <div class="stat-card stat-success">
                    <div class="stat-icon">
                        <i class="fa fa-check-circle"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['tersedia_hari_ini']) ?></h3>
                        <p>Tersedia Hari Ini</p>
                    </div>
                    <div class="stat-badge success">
                        <?php 
                        $persentase = $stats['kuota_hari_ini'] > 0 ? round(($stats['tersedia_hari_ini'] / $stats['kuota_hari_ini']) * 100) : 0;
                        ?>
                        <?= $persentase ?>%
                    </div>
                </div>

                <div class="stat-card stat-info">
                    <div class="stat-icon">
                        <i class="fa fa-line-chart"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['booking_minggu_ini']) ?></h3>
                        <p>Booking Minggu Ini</p>
                    </div>
                    <div class="stat-badge">
                        <i class="fa fa-arrow-up"></i>
                    </div>
                </div>
            </div>

            <!-- Main Grid -->
            <div class="content-grid">
                <!-- Recent Bookings -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fa fa-list"></i>
                            Booking Terbaru
                        </h3>
                        <a href="kuota.php" class="card-link">Lihat Semua →</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jalur</th>
                                        <th>Terisi</th>
                                        <th>Status</th>
                                        <th>Dibuat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($recent_bookings) > 0): ?>
                                        <?php while ($booking = mysqli_fetch_assoc($recent_bookings)): ?>
                                        <tr>
                                            <td><?= date('d M Y', strtotime($booking['tanggal'])) ?></td>
                                            <td><span class="badge-jalur"><?= ucfirst($booking['nama_jalur']) ?></span></td>
                                            <td>
                                                <strong><?= $booking['kuota_terisi'] ?></strong> / <?= $booking['kuota_total'] ?>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'Tersedia' => 'success',
                                                    'Hampir Penuh' => 'warning',
                                                    'Penuh' => 'danger'
                                                ];
                                                ?>
                                                <span class="status-badge status-<?= $statusClass[$booking['status']] ?>">
                                                    <?= $booking['status'] ?>
                                                </span>
                                            </td>
                                            <td class="text-muted"><?= date('d M, H:i', strtotime($booking['created_at'])) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 40px; color: #999;">
                                                <i class="fa fa-inbox" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                                Belum ada booking
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Jalur Statistics -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fa fa-map-marker"></i>
                            Statistik Jalur (Bulan Ini)
                        </h3>
                        <a href="jalur.php" class="card-link">Kelola →</a>
                    </div>
                    <div class="card-body">
                        <div class="jalur-stats">
                            <?php while ($jalur = mysqli_fetch_assoc($jalur_stats)): 
                                // Hitung rata-rata per hari
                                $days_in_month = date('d');
                                $avg_per_day = $days_in_month > 0 ? $jalur['total_terisi_bulan_ini'] / $days_in_month : 0;
                                $percentage = ($avg_per_day / $jalur['kuota_harian']) * 100;
                            ?>
                            <div class="jalur-item">
                                <div class="jalur-header">
                                    <h4>Jalur <?= ucfirst($jalur['nama_jalur']) ?></h4>
                                    <span class="jalur-status <?= $jalur['status'] == 'Buka' ? 'open' : 'closed' ?>">
                                        <?= $jalur['status'] ?>
                                    </span>
                                </div>
                                <div class="jalur-quota">
                                    <span>Total bulan ini: <strong><?= $jalur['total_terisi_bulan_ini'] ?></strong> pendaki</span>
                                    <span class="quota-percent">Rata-rata: <?= number_format($avg_per_day, 1) ?>/hari</span>
                                </div>
                                <div class="progress-bar-container">
                                    <div class="progress-bar-fill" style="width: <?= min($percentage, 100) ?>%"></div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Jalur & Info -->
            <div class="content-grid">
                <!-- Top 3 Jalur Populer -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fa fa-trophy"></i>
                            Jalur Terpopuler Bulan Ini
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="top-jalur-list">
                            <?php 
                            $rank = 1;
                            $medals = ['🥇', '🥈', '🥉'];
                            while ($top = mysqli_fetch_assoc($top_jalur)): 
                            ?>
                            <div class="top-jalur-item">
                                <div class="rank-badge"><?= $medals[$rank - 1] ?></div>
                                <div class="jalur-info">
                                    <h4>Jalur <?= ucfirst($top['nama_jalur']) ?></h4>
                                    <p><?= number_format($top['total_pendaftar']) ?> pendaftar</p>
                                </div>
                            </div>
                            <?php 
                            $rank++;
                            endwhile; 
                            ?>
                        </div>
                    </div>
                </div>

                <!-- System Info -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fa fa-info-circle"></i>
                            Informasi Sistem
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="system-info">
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="fa fa-map-marker"></i> Total Jalur
                                </span>
                                <span class="info-value"><?= $stats['total_jalur'] ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="fa fa-users"></i> Total Pengguna
                                </span>
                                <span class="info-value"><?= $stats['total_users'] ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="fa fa-database"></i> Database
                                </span>
                                <span class="info-value">MySQL</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="fa fa-server"></i> Server
                                </span>
                                <span class="info-value">Active</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3>Aksi Cepat</h3>
                <div class="actions-grid">
                    <a href="kuota.php" class="action-btn">
                        <i class="fa fa-calendar"></i>
                        <span>Kelola Kuota</span>
                    </a>
                    <a href="jalur.php" class="action-btn">
                        <i class="fa fa-map-marker"></i>
                        <span>Kelola Jalur</span>
                    </a>
                    <a href="users.php" class="action-btn">
                        <i class="fa fa-users"></i>
                        <span>Kelola Pengguna</span>
                    </a>
                    <a href="faq.php" class="action-btn">
                        <i class="fa fa-question-circle"></i>
                        <span>Kelola FAQ</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/admin.js"></script>
</body>
</html>
