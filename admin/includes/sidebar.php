<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo-admin">
            <img src="../assets/images/MB-Pass-logo.png" alt="MB-Pass Logo">
        </div>
        <h3>Admin Panel</h3>
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fa fa-bars"></i>
        </button>
    </div>

    <div class="admin-profile">
        <div class="profile-avatar">
            <i class="fa fa-user-circle"></i>
        </div>
        <div class="profile-info">
            <h4><?= $_SESSION['nama'] ?? 'Administrator' ?></h4>
            <span class="role-badge">Admin</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">
                    <i class="fa fa-dashboard"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="nav-section">
                <span>Manajemen Pendakian</span>
            </li>

            <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'jalur.php' ? 'active' : '' ?>">
                <a href="jalur.php">
                    <i class="fa fa-map-marker"></i>
                    <span>Jalur Pendakian</span>
                </a>
            </li>

            <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'booking.php' ? 'active' : '' ?>">
                <a href="booking.php">
                    <i class="fa fa-file-text"></i>
                    <span>Booking</span>
                </a>
            </li>

            <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'kuota.php' ? 'active' : '' ?>">
                <a href="kuota.php">
                    <i class="fa fa-calendar"></i>
                    <span>Kuota & Jadwal</span>
                </a>
            </li>

            <li class="nav-section">
                <span>Data Master</span>
            </li>

            <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
                <a href="users.php">
                    <i class="fa fa-users"></i>
                    <span>Pengguna</span>
                </a>
            </li>

            <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'faq.php' ? 'active' : '' ?>">
                <a href="faq.php">
                    <i class="fa fa-question-circle"></i>
                    <span>FAQ</span>
                </a>
            </li>

            <li class="nav-section">
                <span>Laporan</span>
            </li>

            <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : '' ?>">
                <a href="laporan.php">
                    <i class="fa fa-bar-chart"></i>
                    <span>Laporan Statistik</span>
                </a>
            </li>

            <li class="nav-section">
                <span>Logout</span>
            </li>

            <!-- <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>">
                <a href="settings.php">
                    <i class="fa fa-cog"></i>
                    <span>Pengaturan</span>
                </a>
            </li> -->

            <li class="nav-item">
                <a href="#" id="logoutBtnSidebar">
                    <i class="fa fa-sign-out"></i>
                    <span>Keluar</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <p>&copy; 2025 MB-Pass</p>
        <p class="version">v1.0.0</p>
    </div>
</div>
