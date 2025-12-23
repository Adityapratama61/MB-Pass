<?php
session_start();
require_once '../config/koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Laporan & Statistik';

// Get current year and month
$current_year = date('Y');
$current_month = date('m');

// Filter year/month
$filter_year = isset($_GET['year']) ? (int)$_GET['year'] : $current_year;
$filter_month = isset($_GET['month']) ? (int)$_GET['month'] : $current_month;

// Statistik Pengunjung Bulanan (6 bulan terakhir)
$monthly_stats = [];
$months_indo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

for ($i = 5; $i >= 0; $i--) {
    $date = date('Y-m', strtotime("-$i months"));
    $query = mysqli_query($conn, "
        SELECT SUM(kuota_terisi) as total 
        FROM kuota_jalur 
        WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$date'
    ");
    $result = mysqli_fetch_assoc($query);
    $month_num = (int)date('m', strtotime($date));
    
    $monthly_stats[] = [
        'month' => $months_indo[$month_num],
        'total' => $result['total'] ?? 0
    ];
}

// Distribusi per Jalur (tahun ini)
$jalur_distribution = [];
$query_jalur = mysqli_query($conn, "
    SELECT 
        jp.nama_jalur,
        SUM(kj.kuota_terisi) as total_pendaki,
        COUNT(DISTINCT kj.tanggal) as jumlah_hari
    FROM kuota_jalur kj
    JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
    WHERE YEAR(kj.tanggal) = $filter_year
    GROUP BY jp.id, jp.nama_jalur
    ORDER BY total_pendaki DESC
");

$total_all_jalur = 0;
while ($row = mysqli_fetch_assoc($query_jalur)) {
    $jalur_distribution[] = $row;
    $total_all_jalur += $row['total_pendaki'];
}

// Calculate percentages
foreach ($jalur_distribution as &$jalur) {
    $jalur['percentage'] = $total_all_jalur > 0 ? round(($jalur['total_pendaki'] / $total_all_jalur) * 100) : 0;
}

// Total Revenue
$query_revenue = mysqli_query($conn, "
    SELECT SUM(total_biaya) as total 
    FROM bookings 
    WHERE YEAR(created_at) = $filter_year 
    AND status_pembayaran = 'Sudah Bayar'
");
$total_revenue = mysqli_fetch_assoc($query_revenue)['total'] ?? 0;

// Total Pendaki Tahun Ini
$query_total = mysqli_query($conn, "
    SELECT SUM(kuota_terisi) as total 
    FROM kuota_jalur 
    WHERE YEAR(tanggal) = $filter_year
");
$total_pendaki_tahun = mysqli_fetch_assoc($query_total)['total'] ?? 0;

// Top 5 Bulan Tertinggi
$query_top_months = mysqli_query($conn, "
    SELECT 
        MONTH(tanggal) as bulan,
        SUM(kuota_terisi) as total
    FROM kuota_jalur
    WHERE YEAR(tanggal) = $filter_year
    GROUP BY MONTH(tanggal)
    ORDER BY total DESC
    LIMIT 5
");

$top_months = [];
while ($row = mysqli_fetch_assoc($query_top_months)) {
    $top_months[] = [
        'bulan' => $months_indo[$row['bulan']],
        'total' => $row['total']
    ];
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .report-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }
        
        .chart-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .chart-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #374151;
        }
        
        .chart-subtitle {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 5px;
        }
        
        .chart-container {
            position: relative;
            height: 350px;
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-overview-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
        }
        
        .stat-overview-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #15803d, #166534);
        }
        
        .stat-overview-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .stat-overview-value {
            font-size: 2rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 5px;
        }
        
        .stat-overview-label {
            font-size: 0.9rem;
            color: #6b7280;
        }
        
        .filter-bar {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .filter-bar select {
            padding: 10px 15px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
        }
        
        .btn-export {
            padding: 10px 20px;
            background: #15803d;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            margin-left: auto;
        }
        
        .top-list {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        
        .top-list-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #f3f4f6;
            transition: background 0.2s;
        }
        
        .top-list-item:hover {
            background: #f9fafb;
        }
        
        .top-list-item:last-child {
            border-bottom: none;
        }
        
        .top-list-rank {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
        }
        
        .top-list-rank.gold { background: #fef3c7; color: #92400e; }
        .top-list-rank.silver { background: #e5e7eb; color: #374151; }
        .top-list-rank.bronze { background: #fed7aa; color: #9a3412; }
        
        .legend-custom {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 20px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .legend-color {
            width: 16px;
            height: 16px;
            border-radius: 4px;
        }
        
        .legend-label {
            font-size: 0.9rem;
            color: #6b7280;
        }
        
        .legend-value {
            font-weight: 600;
            color: #374151;
        }
        
        @media (max-width: 1024px) {
            .report-grid {
                grid-template-columns: 1fr;
            }
            .stats-overview {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="dashboard-container">
            <div class="page-header" style="margin-bottom: 25px;">
                <h1 style="font-size: 28px; font-weight: 700; color: #1a1a1a; margin-bottom: 8px;">
                    <i class="fa fa-chart-bar"></i> <?= $page_title ?>
                </h1>
                <p style="color: #666; font-size: 15px;">Analisis data pendakian dan statistik</p>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <label style="font-weight: 600; color: #374151;">Filter Tahun:</label>
                <select id="filterYear" onchange="filterReport()">
                    <?php for ($y = $current_year; $y >= $current_year - 3; $y--): ?>
                        <option value="<?= $y ?>" <?= $filter_year == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <button class="btn-export" onclick="exportReport()">
                    <i class="fa fa-download"></i> Export PDF
                </button>
            </div>

            <!-- Stats Overview -->
            <div class="stats-overview">
                <div class="stat-overview-card">
                    <div class="stat-overview-icon" style="background: #dcfce7; color: #15803d;">
                        <i class="fa fa-users"></i>
                    </div>
                    <div class="stat-overview-value"><?= number_format($total_pendaki_tahun) ?></div>
                    <div class="stat-overview-label">Total Pendaki <?= $filter_year ?></div>
                </div>
                
                <div class="stat-overview-card">
                    <div class="stat-overview-icon" style="background: #dbeafe; color: #1e40af;">
                        <i class="fa fa-mountain"></i>
                    </div>
                    <div class="stat-overview-value"><?= count($jalur_distribution) ?></div>
                    <div class="stat-overview-label">Jalur Aktif</div>
                </div>
                
                <div class="stat-overview-card">
                    <div class="stat-overview-icon" style="background: #fef3c7; color: #92400e;">
                        <i class="fa fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-overview-value">Rp <?= number_format($total_revenue / 1000000, 1) ?>M</div>
                    <div class="stat-overview-label">Total Pendapatan <?= $filter_year ?></div>
                </div>
            </div>

            <!-- Charts Grid -->
            <div class="report-grid">
                <!-- Bar Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div class="chart-title">Statistik Pengunjung Bulanan</div>
                            <div class="chart-subtitle">6 Bulan Terakhir</div>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>

                <!-- Donut Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <div class="chart-title">Distribusi Jalur</div>
                            <div class="chart-subtitle">Tahun <?= $filter_year ?></div>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="jalurChart"></canvas>
                    </div>
                    <div class="legend-custom">
                        <?php 
                        $colors = ['#15803d', '#f59e0b', '#3b82f6', '#8b5cf6', '#ef4444'];
                        foreach ($jalur_distribution as $idx => $jalur): 
                        ?>
                            <div class="legend-item">
                                <div class="legend-color" style="background: <?= $colors[$idx % count($colors)] ?>;"></div>
                                <span class="legend-label"><?= ucfirst($jalur['nama_jalur']) ?></span>
                                <span class="legend-value"><?= $jalur['percentage'] ?>%</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Top Months -->
            <div class="top-list">
                <h2 style="margin-bottom: 20px; font-size: 1.25rem;">Top 5 Bulan Tertinggi (<?= $filter_year ?>)</h2>
                <?php foreach ($top_months as $idx => $month): ?>
                    <div class="top-list-item">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div class="top-list-rank <?= $idx == 0 ? 'gold' : ($idx == 1 ? 'silver' : ($idx == 2 ? 'bronze' : '')) ?>">
                                <?= $idx + 1 ?>
                            </div>
                            <div>
                                <div style="font-weight: 600; color: #374151;"><?= $month['bulan'] ?> <?= $filter_year ?></div>
                                <div style="font-size: 0.85rem; color: #6b7280;">Bulan dengan kunjungan tertinggi</div>
                            </div>
                        </div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: #15803d;">
                            <?= number_format($month['total']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        // Monthly Bar Chart with Animation
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($monthly_stats, 'month')) ?>,
                datasets: [{
                    label: 'Jumlah Pendaki',
                    data: <?= json_encode(array_column($monthly_stats, 'total')) ?>,
                    backgroundColor: '#15803d',
                    borderRadius: 8,
                    barThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: { size: 14, weight: 'bold' },
                        bodyFont: { size: 13 },
                        callbacks: {
                            label: function(context) {
                                return 'Pendaki: ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString('id-ID');
                            }
                        },
                        grid: {
                            color: '#f3f4f6'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                animation: {
                    duration: 2000,
                    easing: 'easeOutQuart',
                    onComplete: function() {
                        // Add bounce effect
                        this.options.animation.duration = 500;
                    }
                }
            }
        });

        // Donut Chart with Animation
        const jalurCtx = document.getElementById('jalurChart').getContext('2d');
        const jalurData = <?= json_encode(array_column($jalur_distribution, 'total_pendaki')) ?>;
        const jalurLabels = <?= json_encode(array_map(function($j) { return ucfirst($j['nama_jalur']); }, $jalur_distribution)) ?>;
        
        const jalurChart = new Chart(jalurCtx, {
            type: 'doughnut',
            data: {
                labels: jalurLabels,
                datasets: [{
                    data: jalurData,
                    backgroundColor: ['#15803d', '#f59e0b', '#3b82f6', '#8b5cf6', '#ef4444'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: { size: 14, weight: 'bold' },
                        bodyFont: { size: 13 },
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.parsed / total) * 100).toFixed(1);
                                return context.label + ': ' + context.parsed.toLocaleString('id-ID') + ' (' + percentage + '%)';
                            }
                        }
                    }
                },
                animation: {
                    animateRotate: true,
                    animateScale: true,
                    duration: 2000,
                    easing: 'easeOutQuart'
                }
            }
        });

        // Add center text to donut chart
        const centerTextPlugin = {
            id: 'centerText',
            afterDraw: function(chart) {
                if (chart.config.type === 'doughnut') {
                    const ctx = chart.ctx;
                    const width = chart.width;
                    const height = chart.height;
                    
                    ctx.restore();
                    const fontSize = (height / 120).toFixed(2);
                    ctx.font = fontSize + "em sans-serif";
                    ctx.textBaseline = "middle";
                    ctx.fillStyle = "#374151";
                    
                    const total = chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                    const text = total.toLocaleString('id-ID');
                    const textX = Math.round((width - ctx.measureText(text).width) / 2);
                    const textY = height / 2 - 10;
                    
                    ctx.font = "bold " + (fontSize * 1.5) + "em sans-serif";
                    ctx.fillText(text, textX, textY);
                    
                    ctx.font = fontSize + "em sans-serif";
                    ctx.fillStyle = "#6b7280";
                    const label = "Total Pendaki";
                    const labelX = Math.round((width - ctx.measureText(label).width) / 2);
                    ctx.fillText(label, labelX, textY + 30);
                    ctx.save();
                }
            }
        };
        
        Chart.register(centerTextPlugin);

        function filterReport() {
            const year = document.getElementById('filterYear').value;
            window.location.href = `laporan.php?year=${year}`;
        }

        function exportReport() {
            alert('Fitur export PDF akan segera tersedia!');
            // TODO: Implement PDF export using jsPDF or server-side library
        }
    </script>
</body>
</html>
