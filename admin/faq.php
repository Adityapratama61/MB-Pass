<?php
session_start();
require_once '../config/koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola FAQ';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add' || $_POST['action'] == 'edit') {
            $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
            $pertanyaan = mysqli_real_escape_string($conn, $_POST['pertanyaan']);
            $jawaban = mysqli_real_escape_string($conn, $_POST['jawaban']);
            $urutan = (int)$_POST['urutan'];
            
            if ($_POST['action'] == 'add') {
                $query = "INSERT INTO faq (kategori, pertanyaan, jawaban, urutan) 
                         VALUES ('$kategori', '$pertanyaan', '$jawaban', $urutan)";
                $message = "FAQ berhasil ditambahkan!";
            } else {
                $id = (int)$_POST['id'];
                $query = "UPDATE faq SET 
                         kategori='$kategori', 
                         pertanyaan='$pertanyaan', 
                         jawaban='$jawaban',
                         urutan=$urutan
                         WHERE id=$id";
                $message = "FAQ berhasil diperbarui!";
            }
            
            if (mysqli_query($conn, $query)) {
                $_SESSION['success'] = $message;
            } else {
                $_SESSION['error'] = "Gagal menyimpan data: " . mysqli_error($conn);
            }
        } elseif ($_POST['action'] == 'delete') {
            $id = (int)$_POST['id'];
            if (mysqli_query($conn, "DELETE FROM faq WHERE id=$id")) {
                $_SESSION['success'] = "FAQ berhasil dihapus!";
            } else {
                $_SESSION['error'] = "Gagal menghapus data!";
            }
        }
        header('Location: faq.php');
        exit;
    }
}

// Get filter
$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$where = $filter_kategori ? "WHERE kategori = '$filter_kategori'" : '';

// Get all FAQ
$faq_list = mysqli_query($conn, "SELECT * FROM faq $where ORDER BY kategori ASC, urutan ASC");

// Get categories
$categories = mysqli_query($conn, "SELECT DISTINCT kategori FROM faq ORDER BY kategori ASC");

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
        }
        .filter-group {
            flex: 1;
            max-width: 300px;
        }
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
        }
        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            font-size: 14px;
        }
        .faq-actions {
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
            max-width: 700px;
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
            min-height: 120px;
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
        .kategori-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #f0f0f0;
            color: #333;
        }
        .faq-text {
            max-width: 400px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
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
                    <label>Filter Kategori</label>
                    <select id="filterKategori" onchange="applyFilter()">
                        <option value="">Semua Kategori</option>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                        <option value="<?= $cat['kategori'] ?>" <?= $filter_kategori == $cat['kategori'] ? 'selected' : '' ?>>
                            <?= $cat['kategori'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fa fa-question-circle"></i>
                        Daftar FAQ
                    </h3>
                    <button class="btn btn-primary" onclick="openModal('add')">
                        <i class="fa fa-plus"></i> Tambah FAQ
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="12%">Kategori</th>
                                    <th width="30%">Pertanyaan</th>
                                    <th width="35%">Jawaban</th>
                                    <th width="8%">Urutan</th>
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                if (mysqli_num_rows($faq_list) > 0):
                                    while ($faq = mysqli_fetch_assoc($faq_list)): 
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <span class="kategori-badge"><?= $faq['kategori'] ?></span>
                                    </td>
                                    <td>
                                        <div class="faq-text" title="<?= htmlspecialchars($faq['pertanyaan']) ?>">
                                            <?= $faq['pertanyaan'] ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="faq-text" title="<?= htmlspecialchars($faq['jawaban']) ?>">
                                            <?= $faq['jawaban'] ?>
                                        </div>
                                    </td>
                                    <td><?= $faq['urutan'] ?></td>
                                    <td>
                                        <div class="faq-actions">
                                            <button class="btn btn-warning" onclick='editFaq(<?= json_encode($faq) ?>)'>
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus FAQ ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $faq['id'] ?>">
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: #999;">
                                        <i class="fa fa-inbox" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                        Belum ada data FAQ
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

    <!-- Modal Form -->
    <div class="modal" id="faqModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Tambah FAQ Baru</h3>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="faqForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="faqId">

                <div class="form-group">
                    <label>Kategori <span style="color:red">*</span></label>
                    <select name="kategori" id="kategori" required>
                        <option value="">Pilih Kategori</option>
                        <option value="Pendaftaran">Pendaftaran</option>
                        <option value="Pembayaran">Pembayaran</option>
                        <option value="Jalur Pendakian">Jalur Pendakian</option>
                        <option value="Peralatan">Peralatan</option>
                        <option value="Keamanan">Keamanan</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Pertanyaan <span style="color:red">*</span></label>
                    <textarea name="pertanyaan" id="pertanyaan" required placeholder="Masukkan pertanyaan yang sering ditanyakan..."></textarea>
                </div>

                <div class="form-group">
                    <label>Jawaban <span style="color:red">*</span></label>
                    <textarea name="jawaban" id="jawaban" required placeholder="Masukkan jawaban lengkap..."></textarea>
                </div>

                <div class="form-group">
                    <label>Urutan <span style="color:red">*</span></label>
                    <input type="number" name="urutan" id="urutan" value="1" min="1" required>
                    <small style="color: #666; font-size: 12px;">Urutan tampilan (semakin kecil semakin atas)</small>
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
        function applyFilter() {
            const kategori = document.getElementById('filterKategori').value;
            window.location.href = kategori ? `faq.php?kategori=${kategori}` : 'faq.php';
        }

        function openModal(action) {
            document.getElementById('faqModal').classList.add('show');
            document.getElementById('formAction').value = action;
            document.getElementById('modalTitle').textContent = 'Tambah FAQ Baru';
            document.getElementById('faqForm').reset();
        }

        function closeModal() {
            document.getElementById('faqModal').classList.remove('show');
        }

        function editFaq(data) {
            openModal('edit');
            document.getElementById('modalTitle').textContent = 'Edit FAQ';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('faqId').value = data.id;
            document.getElementById('kategori').value = data.kategori;
            document.getElementById('pertanyaan').value = data.pertanyaan;
            document.getElementById('jawaban').value = data.jawaban;
            document.getElementById('urutan').value = data.urutan;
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
