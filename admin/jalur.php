<?php
session_start();
require_once '../config/koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola Jalur Pendakian';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add' || $_POST['action'] == 'edit') {
            $nama_jalur = mysqli_real_escape_string($conn, $_POST['nama_jalur']);
            $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
            $jarak = mysqli_real_escape_string($conn, $_POST['jarak']);
            $durasi = mysqli_real_escape_string($conn, $_POST['durasi']);
            $kuota_harian = (int)$_POST['kuota_harian'];
            $harga = (int)$_POST['harga'];
            $tingkat_kesulitan = mysqli_real_escape_string($conn, $_POST['tingkat_kesulitan']);
            $status = mysqli_real_escape_string($conn, $_POST['status']);
            
            // Handle image upload
            $gambar = null;
            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                if (in_array($_FILES['gambar']['type'], $allowed_types) && $_FILES['gambar']['size'] <= $max_size) {
                    $upload_dir = '../assets/images/jalur/';
                    
                    // Create directory if not exists
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    // Generate unique filename
                    $file_ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                    $gambar = strtolower($nama_jalur) . '_' . time() . '.' . $file_ext;
                    $upload_path = $upload_dir . $gambar;
                    
                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                        // Delete old image if editing
                        if ($_POST['action'] == 'edit' && !empty($_POST['old_gambar'])) {
                            $old_image = $upload_dir . $_POST['old_gambar'];
                            if (file_exists($old_image)) {
                                unlink($old_image);
                            }
                        }
                    } else {
                        $_SESSION['error'] = "Gagal upload gambar!";
                        header('Location: jalur.php');
                        exit;
                    }
                } else {
                    $_SESSION['error'] = "Format gambar tidak valid atau ukuran terlalu besar (max 5MB)!";
                    header('Location: jalur.php');
                    exit;
                }
            } elseif ($_POST['action'] == 'edit' && !empty($_POST['old_gambar'])) {
                // Keep old image if no new upload
                $gambar = $_POST['old_gambar'];
            }
            
            if ($_POST['action'] == 'add') {
                $query = "INSERT INTO jalur_pendaki (nama_jalur, deskripsi, jarak, durasi, kuota_harian, harga, tingkat_kesulitan, status, gambar) 
                         VALUES ('$nama_jalur', '$deskripsi', '$jarak', '$durasi', $kuota_harian, $harga, '$tingkat_kesulitan', '$status', " . ($gambar ? "'$gambar'" : "NULL") . ")";
                $message = "Jalur berhasil ditambahkan!";
            } else {
                $id = (int)$_POST['id'];
                $query = "UPDATE jalur_pendaki SET 
                         nama_jalur='$nama_jalur', 
                         deskripsi='$deskripsi', 
                         jarak='$jarak',
                         durasi='$durasi',
                         kuota_harian=$kuota_harian, 
                         harga=$harga, 
                         tingkat_kesulitan='$tingkat_kesulitan', 
                         status='$status',
                         gambar=" . ($gambar ? "'$gambar'" : "NULL") . "
                         WHERE id=$id";
                $message = "Jalur berhasil diperbarui!";
            }
            
            if (mysqli_query($conn, $query)) {
                $_SESSION['success'] = $message;
            } else {
                $_SESSION['error'] = "Gagal menyimpan data: " . mysqli_error($conn);
            }
        } elseif ($_POST['action'] == 'delete') {
            $id = (int)$_POST['id'];
            
            // Get image filename before delete
            $get_image = mysqli_query($conn, "SELECT gambar FROM jalur_pendaki WHERE id=$id");
            $image_data = mysqli_fetch_assoc($get_image);
            
            if (mysqli_query($conn, "DELETE FROM jalur_pendaki WHERE id=$id")) {
                // Delete image file
                if (!empty($image_data['gambar'])) {
                    $image_path = '../assets/images/jalur/' . $image_data['gambar'];
                    if (file_exists($image_path)) {
                        unlink($image_path);
                    }
                }
                $_SESSION['success'] = "Jalur berhasil dihapus!";
            } else {
                $_SESSION['error'] = "Gagal menghapus data!";
            }
        }
        header('Location: jalur.php');
        exit;
    }
}

// Get all jalur
$jalur_list = mysqli_query($conn, "SELECT * FROM jalur_pendaki ORDER BY id ASC");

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
        .jalur-actions {
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 8px 15px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        .btn-success {
            background: #16a34a;
            color: white;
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
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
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
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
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
        .image-preview {
            margin-top: 10px;
            max-width: 200px;
            border-radius: 8px;
            overflow: hidden;
        }
        .image-preview img {
            width: 100%;
            height: auto;
            display: block;
        }
        .current-image {
            margin-top: 10px;
            padding: 10px;
            background: #f9fafb;
            border-radius: 8px;
        }
        .current-image img {
            max-width: 150px;
            border-radius: 6px;
        }
        .jalur-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        .no-image {
            width: 60px;
            height: 60px;
            background: #f3f4f6;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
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

            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fa fa-map-marker"></i>
                        Daftar Jalur Pendakian
                    </h3>
                    <button class="btn btn-primary" onclick="openModal('add')">
                        <i class="fa fa-plus"></i> Tambah Jalur
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Gambar</th>
                                    <th>Nama Jalur</th>
                                    <th>Jarak</th>
                                    <th>Durasi</th>
                                    <th>Kesulitan</th>
                                    <th>Kuota</th>
                                    <th>Harga</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($jalur = mysqli_fetch_assoc($jalur_list)): 
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <?php if (!empty($jalur['gambar'])): ?>
                                            <img src="../assets/images/jalur/<?= htmlspecialchars($jalur['gambar']) ?>" 
                                                 alt="<?= htmlspecialchars($jalur['nama_jalur']) ?>" 
                                                 class="jalur-image">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="fa fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= ucfirst($jalur['nama_jalur']) ?></strong></td>
                                    <td><?= $jalur['jarak'] ?></td>
                                    <td><?= $jalur['durasi'] ?></td>
                                    <td><span class="badge-jalur"><?= $jalur['tingkat_kesulitan'] ?></span></td>
                                    <td><?= $jalur['kuota_harian'] ?> orang</td>
                                    <td>Rp <?= number_format($jalur['harga'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="jalur-status <?= $jalur['status'] == 'Buka' ? 'open' : 'closed' ?>">
                                            <?= $jalur['status'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="jalur-actions">
                                            <button class="btn btn-warning" onclick='editJalur(<?= json_encode($jalur) ?>)'>
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus jalur ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $jalur['id'] ?>">
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Form -->
    <div class="modal" id="jalurModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Tambah Jalur Baru</h3>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="jalurForm" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="jalurId">
                <input type="hidden" name="old_gambar" id="oldGambar">

                <div class="form-group">
                    <label>Nama Jalur <span style="color:red">*</span></label>
                    <input type="text" name="nama_jalur" id="nama_jalur" required>
                </div>

                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" id="deskripsi"></textarea>
                </div>

                <div class="form-group">
                    <label>Gambar Jalur</label>
                    <input type="file" name="gambar" id="gambar" accept="image/*" onchange="previewImage(event)">
                    <small style="color: #666; font-size: 12px;">Format: JPG, PNG, WEBP (Max 5MB)</small>
                    
                    <div id="currentImageContainer" style="display:none;" class="current-image">
                        <p style="margin: 0 0 8px; font-size: 13px; font-weight: 500;">Gambar Saat Ini:</p>
                        <img id="currentImage" src="" alt="Current">
                    </div>
                    
                    <div id="imagePreview" class="image-preview" style="display:none;">
                        <img id="preview" src="" alt="Preview">
                    </div>
                </div>

                <div class="form-group">
                    <label>Jarak <span style="color:red">*</span></label>
                    <input type="text" name="jarak" id="jarak" placeholder="Contoh: 7 km" required>
                </div>

                <div class="form-group">
                    <label>Durasi <span style="color:red">*</span></label>
                    <input type="text" name="durasi" id="durasi" placeholder="Contoh: 6-8 jam" required>
                </div>

                <div class="form-group">
                    <label>Kuota Harian <span style="color:red">*</span></label>
                    <input type="number" name="kuota_harian" id="kuota_harian" required>
                </div>

                <div class="form-group">
                    <label>Harga (Rp) <span style="color:red">*</span></label>
                    <input type="number" name="harga" id="harga" required>
                </div>

                <div class="form-group">
                    <label>Tingkat Kesulitan <span style="color:red">*</span></label>
                    <select name="tingkat_kesulitan" id="tingkat_kesulitan" required>
                        <option value="">Pilih Tingkat</option>
                        <option value="Mudah">Mudah</option>
                        <option value="Menengah">Menengah</option>
                        <option value="Sulit">Sulit</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status <span style="color:red">*</span></label>
                    <select name="status" id="status" required>
                        <option value="Buka">Buka</option>
                        <option value="Tutup">Tutup</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/admin.js"></script>
    <script>
        function openModal(action) {
            document.getElementById('jalurModal').classList.add('show');
            document.getElementById('formAction').value = action;
            document.getElementById('modalTitle').textContent = 'Tambah Jalur Baru';
            document.getElementById('jalurForm').reset();
            document.getElementById('imagePreview').style.display = 'none';
            document.getElementById('currentImageContainer').style.display = 'none';
            document.getElementById('oldGambar').value = '';
        }

        function closeModal() {
            document.getElementById('jalurModal').classList.remove('show');
        }

        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview').src = e.target.result;
                    document.getElementById('imagePreview').style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }

        function editJalur(data) {
            openModal('edit');
            document.getElementById('modalTitle').textContent = 'Edit Jalur';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('jalurId').value = data.id;
            document.getElementById('nama_jalur').value = data.nama_jalur;
            document.getElementById('deskripsi').value = data.deskripsi;
            document.getElementById('jarak').value = data.jarak;
            document.getElementById('durasi').value = data.durasi;
            document.getElementById('kuota_harian').value = data.kuota_harian;
            document.getElementById('harga').value = data.harga;
            document.getElementById('tingkat_kesulitan').value = data.tingkat_kesulitan;
            document.getElementById('status').value = data.status;
            
            // Show current image if exists
            if (data.gambar) {
                document.getElementById('oldGambar').value = data.gambar;
                document.getElementById('currentImage').src = '../assets/images/jalur/' + data.gambar;
                document.getElementById('currentImageContainer').style.display = 'block';
            }
        }

        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>