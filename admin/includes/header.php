<header class="admin-header">
    <div class="header-left">
        <button class="sidebar-toggle-mobile" id="sidebarToggleMobile">
            <i class="fa fa-bars"></i>
        </button>
        <h1 class="page-title"><?= $page_title ?? 'Dashboard' ?></h1>
    </div>

    <div class="header-right">
        <!-- Search Bar -->
        <div class="search-box">
            <i class="fa fa-search"></i>
            <input type="text" placeholder="Cari...">
        </div>

        <!-- Notifications -->
        <div class="header-item notifications">
            <button class="notification-btn" id="notificationBtn">
                <i class="fa fa-bell"></i>
                <!-- Badge akan ditampilkan jika ada notifikasi -->
            </button>

            <div class="notification-dropdown" id="notificationDropdown">
                <div class="notification-header">
                    <h4>Notifikasi</h4>
                </div>
                <div class="notification-list">
                    <div class="notification-empty">
                        <i class="fa fa-bell-slash"></i>
                        <p>Tidak ada notifikasi</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="header-item">
            <button class="quick-action-btn" title="Tambah Pendaftaran">
                <i class="fa fa-plus"></i>
            </button>
        </div>

        <!-- User Profile Dropdown -->
        <div class="header-item user-menu">
            <button class="user-btn" id="userMenuBtn">
                <div class="user-avatar">
                    <i class="fa fa-user-circle"></i>
                </div>
                <span class="user-name"><?= $_SESSION['nama'] ?? 'Admin' ?></span>
                <i class="fa fa-chevron-down"></i>
            </button>

            <div class="user-dropdown" id="userDropdown">
                <div class="dropdown-header">
                    <div class="user-info">
                        <h5><?= $_SESSION['nama'] ?? 'Administrator' ?></h5>
                        <p><?= $_SESSION['email'] ?? 'admin@mbpass.id' ?></p>
                    </div>
                </div>
                <div class="dropdown-divider"></div>
                <ul class="dropdown-menu">
                    <li>
                        <a href="profile.php">
                            <i class="fa fa-user"></i> Profil Saya
                        </a>
                    </li>
                    <li>
                        <a href="settings.php">
                            <i class="fa fa-cog"></i> Pengaturan
                        </a>
                    </li>
                    <li>
                        <a href="../index.php" target="_blank">
                            <i class="fa fa-external-link"></i> Lihat Website
                        </a>
                    </li>
                </ul>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-logout" id="logoutBtnHeader">
                    <i class="fa fa-sign-out"></i> Keluar
                </a>
            </div>
        </div>
    </div>
</header>

<?php
// Helper function for time ago
function time_ago($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit yang lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam yang lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari yang lalu';
    
    return date('d M Y', $time);
}
?>
