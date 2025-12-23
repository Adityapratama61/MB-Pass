<?php
session_start();
require_once '../config/koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola Pengguna';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add' || $_POST['action'] == 'edit') {
            $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
            $email = mysqli_real_escape_string($conn, $_POST['email']);
            $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
            $role = mysqli_real_escape_string($conn, $_POST['role']);
            
            if ($_POST['action'] == 'add') {
                $password = mysqli_real_escape_string($conn, $_POST['password']);
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Check if email exists
                $check = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
                if (mysqli_num_rows($check) > 0) {
                    $_SESSION['error'] = "Email sudah terdaftar!";
                } else {
                    $query = "INSERT INTO users (nama_lengkap, email, no_hp, password_hash, role) 
                             VALUES ('$nama_lengkap', '$email', '$no_hp', '$password_hash', '$role')";
                    if (mysqli_query($conn, $query)) {
                        $_SESSION['success'] = "Pengguna berhasil ditambahkan!";
                    } else {
                        $_SESSION['error'] = "Gagal menambahkan pengguna: " . mysqli_error($conn);
                    }
                }
            } else {
                $id = (int)$_POST['id'];
                $query = "UPDATE users SET 
                         nama_lengkap='$nama_lengkap', 
                         email='$email', 
                         no_hp='$no_hp',
                         role='$role'";
                
                // Update password if provided
                if (!empty($_POST['password'])) {
                    $password = mysqli_real_escape_string($conn, $_POST['password']);
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $query .= ", password_hash='$password_hash'";
                }
                
                $query .= " WHERE id_user=$id";
                
                if (mysqli_query($conn, $query)) {
                    $_SESSION['success'] = "Pengguna berhasil diperbarui!";
                } else {
                    $_SESSION['error'] = "Gagal memperbarui pengguna: " . mysqli_error($conn);
                }
            }
        } elseif ($_POST['action'] == 'delete') {
            $id = (int)$_POST['id'];
            if (mysqli_query($conn, "DELETE FROM users WHERE id_user=$id")) {
                $_SESSION['success'] = "Pengguna berhasil dihapus!";
            } else {
                $_SESSION['error'] = "Gagal menghapus pengguna!";
            }
        }
        header('Location: users.php');
        exit;
    }
}

// Get all users
$users_list = mysqli_query($conn, "SELECT * FROM users ORDER BY created_at DESC");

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
        .user-actions {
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
        .form-group select {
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
        .role-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .role-badge.admin {
            background: #fef3c7;
            color: #b45309;
        }
        .role-badge.user {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #346335;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .search-box {
            margin-bottom: 20px;
        }
        .search-box input {
            width: 100%;
            max-width: 400px;
            padding: 10px 15px;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            font-size: 14px;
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
                        <i class="fa fa-users"></i>
                        Daftar Pengguna
                    </h3>
                    <button class="btn btn-primary" onclick="openModal('add')">
                        <i class="fa fa-plus"></i> Tambah Pengguna
                    </button>
                </div>
                <div class="card-body">
                    <div class="search-box">
                        <input type="text" id="searchInput" placeholder="Cari nama, email, atau no HP..." onkeyup="searchTable()">
                    </div>
                    
                    <div class="table-responsive">
                        <table class="data-table" id="usersTable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Pengguna</th>
                                    <th>Email</th>
                                    <th>No HP</th>
                                    <th>Role</th>
                                    <th>Terdaftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($user = mysqli_fetch_assoc($users_list)): 
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar">
                                                <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                                            </div>
                                            <strong><?= $user['nama_lengkap'] ?></strong>
                                        </div>
                                    </td>
                                    <td><?= $user['email'] ?></td>
                                    <td><?= $user['no_hp'] ?? '-' ?></td>
                                    <td>
                                        <span class="role-badge <?= $user['role'] ?>">
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <div class="user-actions">
                                            <button class="btn btn-warning" onclick='editUser(<?= json_encode($user) ?>)'>
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <?php if ($user['id_user'] != ($_SESSION['user_id'] ?? $_SESSION['id_user'] ?? 0)): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $user['id_user'] ?>">
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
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
    <div class="modal" id="userModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Tambah Pengguna Baru</h3>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="userForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="userId">

                <div class="form-group">
                    <label>Nama Lengkap <span style="color:red">*</span></label>
                    <input type="text" name="nama_lengkap" id="nama_lengkap" required>
                </div>

                <div class="form-group">
                    <label>Email <span style="color:red">*</span></label>
                    <input type="email" name="email" id="email" required>
                </div>

                <div class="form-group">
                    <label>No HP</label>
                    <input type="text" name="no_hp" id="no_hp" placeholder="08xxxxxxxxxx">
                </div>

                <div class="form-group">
                    <label>Password <span style="color:red" id="requiredStar">*</span></label>
                    <input type="password" name="password" id="password">
                    <small id="passwordHelp" style="color: #666; font-size: 12px;"></small>
                </div>

                <div class="form-group">
                    <label>Role <span style="color:red">*</span></label>
                    <select name="role" id="role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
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
            document.getElementById('userModal').classList.add('show');
            document.getElementById('formAction').value = action;
            document.getElementById('modalTitle').textContent = 'Tambah Pengguna Baru';
            document.getElementById('userForm').reset();
            document.getElementById('password').required = true;
            document.getElementById('requiredStar').style.display = 'inline';
            document.getElementById('passwordHelp').textContent = '';
        }

        function closeModal() {
            document.getElementById('userModal').classList.remove('show');
        }

        function editUser(data) {
            openModal('edit');
            document.getElementById('modalTitle').textContent = 'Edit Pengguna';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('userId').value = data.id_user;
            document.getElementById('nama_lengkap').value = data.nama_lengkap;
            document.getElementById('email').value = data.email;
            document.getElementById('no_hp').value = data.no_hp || '';
            document.getElementById('role').value = data.role;
            document.getElementById('password').required = false;
            document.getElementById('requiredStar').style.display = 'none';
            document.getElementById('passwordHelp').textContent = 'Kosongkan jika tidak ingin mengubah password';
        }

        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('usersTable');
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const td = tr[i].getElementsByTagName('td');
                let found = false;
                
                for (let j = 1; j < td.length - 1; j++) {
                    if (td[j]) {
                        const txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toLowerCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                }
                
                tr[i].style.display = found ? '' : 'none';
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