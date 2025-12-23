<?php
session_start();
require_once '../config/koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Manajemen Booking';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'update_status') {
        $booking_id = (int)$_POST['booking_id'];
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $status_pembayaran = mysqli_real_escape_string($conn, $_POST['status_pembayaran']);
        
        $query = "UPDATE bookings SET 
                  status = '$status',
                  status_pembayaran = '$status_pembayaran'
                  WHERE id = $booking_id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Status booking berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal update status: " . mysqli_error($conn);
        }
        header("Location: booking.php");
        exit;
    }
}

// Filters
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$filter_jalur = isset($_GET['jalur']) ? (int)$_GET['jalur'] : '';
$filter_tanggal = isset($_GET['tanggal']) ? mysqli_real_escape_string($conn, $_GET['tanggal']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Build query
$where = [];
if ($filter_status) $where[] = "b.status = '$filter_status'";
if ($filter_jalur) $where[] = "b.jalur_id = $filter_jalur";
if ($filter_tanggal) $where[] = "b.tanggal_pendakian = '$filter_tanggal'";
if ($search) $where[] = "(b.kode_booking LIKE '%$search%' OR b.nama_ketua LIKE '%$search%' OR u.email LIKE '%$search%')";

$where_clause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Get bookings
$query_bookings = "
    SELECT 
        b.*,
        jp.nama_jalur,
        jp.tingkat_kesulitan,
        u.email as user_email,
        u.nama_lengkap as user_nama
    FROM bookings b
    LEFT JOIN jalur_pendaki jp ON b.jalur_id = jp.id
    LEFT JOIN users u ON b.user_id = u.id_user
    $where_clause
    ORDER BY b.created_at DESC
";

$result_bookings = mysqli_query($conn, $query_bookings);

// Get jalur for filter
$jalur_list = mysqli_query($conn, "SELECT id, nama_jalur FROM jalur_pendaki ORDER BY nama_jalur");

// Statistics
$total_bookings = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM bookings"));
$pending = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM bookings WHERE status = 'Pending'"));
$disetujui = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM bookings WHERE status = 'Disetujui'"));
$ditolak = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM bookings WHERE status = 'Ditolak'"));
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
    <style>
        .filters-section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: #374151;
        }
        .filter-group select,
        .filter-group input {
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        .btn-filter {
            padding: 8px 20px;
            background: #15803d;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-reset {
            padding: 8px 20px;
            background: #6b7280;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        .stats-mini {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-mini-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
        }
        .stat-mini-value {
            font-size: 2rem;
            font-weight: 700;
            color: #15803d;
        }
        .stat-mini-label {
            font-size: 0.9rem;
            color: #6b7280;
            margin-top: 5px;
        }
        .booking-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: transform 0.2s;
        }
        .booking-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        .booking-code {
            font-size: 1.1rem;
            font-weight: 700;
            color: #15803d;
        }
        .booking-body {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 15px;
        }
        .booking-info {
            display: flex;
            flex-direction: column;
        }
        .booking-info-label {
            font-size: 0.8rem;
            color: #6b7280;
            margin-bottom: 3px;
        }
        .booking-info-value {
            font-size: 0.95rem;
            font-weight: 600;
            color: #374151;
        }
        .booking-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        .btn-detail {
            padding: 8px 16px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .btn-approve {
            padding: 8px 16px;
            background: #16a34a;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .btn-reject {
            padding: 8px 16px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-disetujui { background: #dcfce7; color: #166534; }
        .status-ditolak { background: #fee2e2; color: #991b1b; }
        .status-selesai { background: #dbeafe; color: #1e40af; }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: white;
            border-radius: 16px;
            padding: 30px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }
        .modal-close {
            font-size: 1.5rem;
            cursor: pointer;
            color: #6b7280;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        .detail-label {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 5px;
        }
        .detail-value {
            font-size: 1rem;
            font-weight: 600;
            color: #374151;
        }
        .bukti-image {
            max-width: 100%;
            border-radius: 8px;
            margin-top: 10px;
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
                    <i class="fa fa-calendar-check"></i> <?= $page_title ?>
                </h1>
                <p style="color: #666; font-size: 15px;">Kelola semua booking pendakian</p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div style="padding: 15px 20px; background: #dcfce7; color: #15803d; border-radius: 12px; margin-bottom: 20px; border-left: 4px solid #16a34a; display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-check-circle"></i>
                    <span><?= $_SESSION['success']; unset($_SESSION['success']); ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div style="padding: 15px 20px; background: #fee2e2; color: #b91c1c; border-radius: 12px; margin-bottom: 20px; border-left: 4px solid #ef4444; display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-exclamation-circle"></i>
                    <span><?= $_SESSION['error']; unset($_SESSION['error']); ?></span>
                </div>
            <?php endif; ?>

            <!-- Mini Statistics -->
            <div class="stats-mini">
                <div class="stat-mini-card">
                    <div class="stat-mini-value"><?= $total_bookings ?></div>
                    <div class="stat-mini-label">Total Booking</div>
                </div>
                <div class="stat-mini-card">
                    <div class="stat-mini-value" style="color: #f59e0b;"><?= $pending ?></div>
                    <div class="stat-mini-label">Pending</div>
                </div>
                <div class="stat-mini-card">
                    <div class="stat-mini-value" style="color: #16a34a;"><?= $disetujui ?></div>
                    <div class="stat-mini-label">Disetujui</div>
                </div>
                <div class="stat-mini-card">
                    <div class="stat-mini-value" style="color: #dc2626;"><?= $ditolak ?></div>
                    <div class="stat-mini-label">Ditolak</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label>Cari</label>
                            <input type="text" name="search" placeholder="Kode booking, nama, email..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="filter-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="">Semua Status</option>
                                <option value="Pending" <?= $filter_status == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="Menunggu Pembayaran" <?= $filter_status == 'Menunggu Pembayaran' ? 'selected' : '' ?>>Menunggu Pembayaran</option>
                                <option value="Disetujui" <?= $filter_status == 'Disetujui' ? 'selected' : '' ?>>Disetujui</option>
                                <option value="Ditolak" <?= $filter_status == 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                <option value="Selesai" <?= $filter_status == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Jalur</label>
                            <select name="jalur">
                                <option value="">Semua Jalur</option>
                                <?php while($jalur = mysqli_fetch_assoc($jalur_list)): ?>
                                    <option value="<?= $jalur['id'] ?>" <?= $filter_jalur == $jalur['id'] ? 'selected' : '' ?>>
                                        <?= ucfirst($jalur['nama_jalur']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Tanggal</label>
                            <input type="date" name="tanggal" value="<?= $filter_tanggal ?>">
                        </div>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn-filter">
                            <i class="fa fa-filter"></i> Filter
                        </button>
                        <a href="booking.php" class="btn-reset">
                            <i class="fa fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Booking List -->
            <div class="booking-list">
                <?php if (mysqli_num_rows($result_bookings) == 0): ?>
                    <div class="booking-card">
                        <p style="text-align: center; color: #6b7280; padding: 40px;">
                            <i class="fa fa-inbox" style="font-size: 3rem; margin-bottom: 15px;"></i><br>
                            Tidak ada booking ditemukan
                        </p>
                    </div>
                <?php else: ?>
                    <?php while($booking = mysqli_fetch_assoc($result_bookings)): ?>
                        <div class="booking-card">
                            <div class="booking-header">
                                <div>
                                    <div class="booking-code"><?= $booking['kode_booking'] ?></div>
                                    <small style="color: #6b7280;">
                                        <i class="fa fa-clock"></i> <?= date('d M Y H:i', strtotime($booking['created_at'])) ?>
                                    </small>
                                </div>
                                <div>
                                    <span class="status-badge status-<?= strtolower(str_replace(' ', '', $booking['status'])) ?>">
                                        <?= $booking['status'] ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="booking-body">
                                <div class="booking-info">
                                    <span class="booking-info-label">Nama Ketua</span>
                                    <span class="booking-info-value"><?= htmlspecialchars($booking['nama_ketua']) ?></span>
                                </div>
                                <div class="booking-info">
                                    <span class="booking-info-label">Jalur</span>
                                    <span class="booking-info-value">Jalur <?= ucfirst($booking['nama_jalur']) ?></span>
                                </div>
                                <div class="booking-info">
                                    <span class="booking-info-label">Tanggal Pendakian</span>
                                    <span class="booking-info-value"><?= date('d M Y', strtotime($booking['tanggal_pendakian'])) ?></span>
                                </div>
                                <div class="booking-info">
                                    <span class="booking-info-label">Jumlah Pendaki</span>
                                    <span class="booking-info-value"><?= $booking['jumlah_pendaki'] ?> orang</span>
                                </div>
                                <div class="booking-info">
                                    <span class="booking-info-label">Total Biaya</span>
                                    <span class="booking-info-value">Rp <?= number_format($booking['total_biaya'], 0, ',', '.') ?></span>
                                </div>
                                <div class="booking-info">
                                    <span class="booking-info-label">Status Pembayaran</span>
                                    <span class="booking-info-value"><?= $booking['status_pembayaran'] ?></span>
                                </div>
                            </div>

                            <div class="booking-actions">
                                <button class="btn-detail" onclick="showDetail(<?= htmlspecialchars(json_encode($booking)) ?>)">
                                    <i class="fa fa-eye"></i> Detail
                                </button>
                                <?php if ($booking['status'] == 'Pending' || $booking['status'] == 'Menunggu Pembayaran'): ?>
                                    <button class="btn-approve" onclick="updateStatus(<?= $booking['id'] ?>, 'Disetujui', 'Sudah Bayar')">
                                        <i class="fa fa-check"></i> Setujui
                                    </button>
                                    <button class="btn-reject" onclick="updateStatus(<?= $booking['id'] ?>, 'Ditolak', 'Belum Bayar')">
                                        <i class="fa fa-times"></i> Tolak
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal" id="detailModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detail Booking</h2>
                <span class="modal-close" onclick="closeModal()">&times;</span>
            </div>
            <div id="modalBody"></div>
        </div>
    </div>

    <!-- Form for status update -->
    <form id="statusForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="booking_id" id="statusBookingId">
        <input type="hidden" name="status" id="statusValue">
        <input type="hidden" name="status_pembayaran" id="statusPembayaranValue">
    </form>

    <script>
        function showDetail(booking) {
            const modal = document.getElementById('detailModal');
            const modalBody = document.getElementById('modalBody');
            
            modalBody.innerHTML = `
                <div class="detail-grid">
                    <div class="detail-item">
                        <span class="detail-label">Kode Booking</span>
                        <span class="detail-value">${booking.kode_booking}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Status</span>
                        <span class="detail-value">${booking.status}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Nama Ketua</span>
                        <span class="detail-value">${booking.nama_ketua}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email</span>
                        <span class="detail-value">${booking.email_ketua}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">No HP</span>
                        <span class="detail-value">${booking.no_hp_ketua}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">NIK</span>
                        <span class="detail-value">${booking.nik_ketua || '-'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Jalur</span>
                        <span class="detail-value">Jalur ${booking.nama_jalur}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Tingkat Kesulitan</span>
                        <span class="detail-value">${booking.tingkat_kesulitan}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Tanggal Naik</span>
                        <span class="detail-value">${new Date(booking.tanggal_pendakian).toLocaleDateString('id-ID')}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Tanggal Turun</span>
                        <span class="detail-value">${booking.tanggal_turun ? new Date(booking.tanggal_turun).toLocaleDateString('id-ID') : '-'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Jumlah Pendaki</span>
                        <span class="detail-value">${booking.jumlah_pendaki} orang</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Total Biaya</span>
                        <span class="detail-value">Rp ${parseInt(booking.total_biaya).toLocaleString('id-ID')}</span>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <span class="detail-label">Catatan</span>
                        <span class="detail-value">${booking.catatan || '-'}</span>
                    </div>
                </div>
                
                ${booking.foto_ktp ? `
                    <div style="margin-top: 20px;">
                        <span class="detail-label">Foto KTP</span>
                        <img src="../uploads/bookings/${booking.foto_ktp}" class="bukti-image" alt="KTP">
                    </div>
                ` : ''}
                
                ${booking.surat_sehat ? `
                    <div style="margin-top: 20px;">
                        <span class="detail-label">Surat Kesehatan</span>
                        <img src="../uploads/bookings/${booking.surat_sehat}" class="bukti-image" alt="Surat Sehat">
                    </div>
                ` : ''}
                
                ${booking.bukti_pembayaran ? `
                    <div style="margin-top: 20px;">
                        <span class="detail-label">Bukti Pembayaran</span>
                        <img src="../uploads/payments/${booking.bukti_pembayaran}" class="bukti-image" alt="Bukti Bayar">
                    </div>
                ` : ''}
            `;
            
            modal.classList.add('active');
        }

        function closeModal() {
            document.getElementById('detailModal').classList.remove('active');
        }

        function updateStatus(bookingId, status, statusPembayaran) {
            if (confirm(`Yakin ingin mengubah status menjadi "${status}"?`)) {
                document.getElementById('statusBookingId').value = bookingId;
                document.getElementById('statusValue').value = status;
                document.getElementById('statusPembayaranValue').value = statusPembayaran;
                document.getElementById('statusForm').submit();
            }
        }

        // Close modal when clicking outside
        document.getElementById('detailModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>
