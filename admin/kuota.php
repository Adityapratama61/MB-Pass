<?php
session_start();
require_once '../config/koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola Kuota & Jadwal';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'update_kuota') {
            $id = (int)$_POST['id'];
            $kuota_terisi = (int)$_POST['kuota_terisi'];
            $kuota_total = (int)$_POST['kuota_total'];
            
            // Update status based on quota
            $percentage = ($kuota_terisi / $kuota_total) * 100;
            if ($percentage >= 100) {
                $status = 'Penuh';
            } elseif ($percentage >= 80) {
                $status = 'Hampir Penuh';
            } else {
                $status = 'Tersedia';
            }
            
            $query = "UPDATE kuota_jalur SET 
                     kuota_terisi = $kuota_terisi,
                     kuota_total = $kuota_total,
                     status = '$status'
                     WHERE id = $id";
            
            if (mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Kuota berhasil diperbarui!";
            } else {
                $_SESSION['error'] = "Gagal memperbarui kuota: " . mysqli_error($conn);
            }
        } elseif ($_POST['action'] == 'generate_kuota') {
            $jalur_id = (int)$_POST['jalur_id'];
            $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
            
            // Call stored procedure
            $query = "CALL get_or_create_kuota($jalur_id, '$tanggal')";
            if (mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Kuota berhasil dibuat!";
            } else {
                $_SESSION['error'] = "Gagal membuat kuota: " . mysqli_error($conn);
            }
        }
        header('Location: kuota.php');
        exit;
    }
}

// Get filter parameters
$filter_jalur = isset($_GET['jalur']) ? (int)$_GET['jalur'] : 0;
$filter_bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');

// Build query
$where = "WHERE MONTH(kj.tanggal) = $filter_bulan AND YEAR(kj.tanggal) = $filter_tahun";
if ($filter_jalur > 0) {
    $where .= " AND kj.jalur_id = $filter_jalur";
}

$kuota_list = mysqli_query($conn, "
    SELECT 
        kj.*,
        jp.nama_jalur,
        jp.tingkat_kesulitan,
        jp.harga
    FROM kuota_jalur kj
    JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
    $where
    ORDER BY kj.tanggal ASC, jp.id ASC
");

// Get jalur list for filter
$jalur_options = mysqli_query($conn, "SELECT * FROM jalur_pendaki ORDER BY nama_jalur ASC");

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
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
        }
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            font-size: 14px;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .btn-primary {
            background: #346335;
            color: white;
        }
        .btn-primary:hover {
            background: #235e3b;
        }
        .btn-warning {
            background: #f59e0b;
            color: white;
        }
        .btn-success {
            background: #16a34a;
            color: white;
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .modal.show {
            display: flex;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .modal-header h3 {
            font-size: 20px;
            font-weight: 600;
        }
        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 25px;
        }
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success {
            background: #dcfce7;
            color: #15803d;
        }
        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
        }
        .quota-progress {
            width: 100%;
            height: 8px;
            background: #e5e5e5;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 5px;
        }
        .quota-progress-fill {
            height: 100%;
            transition: width 0.3s;
        }
        .quota-progress-fill.low {
            background: #16a34a;
        }
        .quota-progress-fill.medium {
            background: #f59e0b;
        }
        .quota-progress-fill.high {
            background: #ef4444;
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

        <!-- Content -->
        <div class="dashboard-container">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fa fa-check-circle"></i>
                    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fa fa-exclamation-circle"></i>
                    <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-group">
                    <label>Jalur</label>
                    <select id="filterJalur">
                        <option value="0">Semua Jalur</option>
                        <?php 
                        mysqli_data_seek($jalur_options, 0);
                        while ($jalur = mysqli_fetch_assoc($jalur_options)): 
                        ?>
                        <option value="<?= $jalur['id'] ?>" <?= $filter_jalur == $jalur['id'] ? 'selected' : '' ?>>
                            Jalur <?= ucfirst($jalur['nama_jalur']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Bulan</label>
                    <select id="filterBulan">
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?= $i ?>" <?= $filter_bulan == $i ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $i, 1)) ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Tahun</label>
                    <select id="filterTahun">
                        <?php for ($y = 2025; $y <= 2027; $y++): ?>
                        <option value="<?= $y ?>" <?= $filter_tahun == $y ? 'selected' : '' ?>>
                            <?= $y ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <button class="btn btn-primary" onclick="applyFilter()">
                    <i class="fa fa-filter"></i> Filter
                </button>

                <button class="btn btn-success" onclick="openGenerateModal()">
                    <i class="fa fa-plus"></i> Generate Kuota
                </button>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fa fa-calendar"></i>
                        Data Kuota & Jadwal
                    </h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jalur</th>
                                    <th>Kuota Total</th>
                                    <th>Terisi</th>
                                    <th>Sisa</th>
                                    <th>Progress</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($kuota_list) > 0): ?>
                                    <?php while ($kuota = mysqli_fetch_assoc($kuota_list)): 
                                        $sisa = $kuota['kuota_total'] - $kuota['kuota_terisi'];
                                        $percentage = ($kuota['kuota_terisi'] / $kuota['kuota_total']) * 100;
                                        $progressClass = $percentage >= 80 ? 'high' : ($percentage >= 50 ? 'medium' : 'low');
                                    ?>
                                    <tr>
                                        <td><?= date('d M Y', strtotime($kuota['tanggal'])) ?></td>
                                        <td><span class="badge-jalur"><?= ucfirst($kuota['nama_jalur']) ?></span></td>
                                        <td><strong><?= $kuota['kuota_total'] ?></strong></td>
                                        <td><?= $kuota['kuota_terisi'] ?></td>
                                        <td><?= $sisa ?></td>
                                        <td>
                                            <div style="min-width: 100px;">
                                                <small><?= number_format($percentage, 1) ?>%</small>
                                                <div class="quota-progress">
                                                    <div class="quota-progress-fill <?= $progressClass ?>" 
                                                         style="width: <?= $percentage ?>%"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $statusClass = [
                                                'Tersedia' => 'success',
                                                'Hampir Penuh' => 'warning',
                                                'Penuh' => 'danger'
                                            ];
                                            ?>
                                            <span class="status-badge status-<?= $statusClass[$kuota['status']] ?>">
                                                <?= $kuota['status'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-warning btn-sm" onclick='editKuota(<?= json_encode($kuota) ?>)'>
                                                <i class="fa fa-edit"></i> Edit
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 40px; color: #999;">
                                            <i class="fa fa-inbox" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                            Tidak ada data kuota. Gunakan tombol "Generate Kuota" untuk membuat data baru.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kuota -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Kuota</h3>
                <button class="close-modal" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_kuota">
                <input type="hidden" name="id" id="editId">

                <div class="form-group">
                    <label>Tanggal</label>
                    <input type="text" id="editTanggal" readonly>
                </div>

                <div class="form-group">
                    <label>Jalur</label>
                    <input type="text" id="editJalur" readonly>
                </div>

                <div class="form-group">
                    <label>Kuota Total</label>
                    <input type="number" name="kuota_total" id="editKuotaTotal" required>
                </div>

                <div class="form-group">
                    <label>Kuota Terisi</label>
                    <input type="number" name="kuota_terisi" id="editKuotaTerisi" required>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn" onclick="closeModal('editModal')">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Generate Kuota -->
    <div class="modal" id="generateModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Generate Kuota Baru</h3>
                <button class="close-modal" onclick="closeModal('generateModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="generate_kuota">

                <div class="form-group">
                    <label>Jalur <span style="color:red">*</span></label>
                    <select name="jalur_id" required>
                        <option value="">Pilih Jalur</option>
                        <?php 
                        mysqli_data_seek($jalur_options, 0);
                        while ($jalur = mysqli_fetch_assoc($jalur_options)): 
                        ?>
                        <option value="<?= $jalur['id'] ?>">
                            Jalur <?= ucfirst($jalur['nama_jalur']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Tanggal <span style="color:red">*</span></label>
                    <input type="date" name="tanggal" required min="<?= date('Y-m-d') ?>">
                </div>

                <div class="form-actions">
                    <button type="button" class="btn" onclick="closeModal('generateModal')">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-plus"></i> Generate
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/admin.js"></script>
    <script>
        function applyFilter() {
            const jalur = document.getElementById('filterJalur').value;
            const bulan = document.getElementById('filterBulan').value;
            const tahun = document.getElementById('filterTahun').value;
            window.location.href = `kuota.php?jalur=${jalur}&bulan=${bulan}&tahun=${tahun}`;
        }

        function editKuota(data) {
            document.getElementById('editModal').classList.add('show');
            document.getElementById('editId').value = data.id;
            document.getElementById('editTanggal').value = new Date(data.tanggal).toLocaleDateString('id-ID');
            document.getElementById('editJalur').value = 'Jalur ' + data.nama_jalur.charAt(0).toUpperCase() + data.nama_jalur.slice(1);
            document.getElementById('editKuotaTotal').value = data.kuota_total;
            document.getElementById('editKuotaTerisi').value = data.kuota_terisi;
        }

        function openGenerateModal() {
            document.getElementById('generateModal').classList.add('show');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }

        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal('editModal');
                closeModal('generateModal');
            }
        });
    </script>
</body>
</html>
