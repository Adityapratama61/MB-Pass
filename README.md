# 🏔️ MB-Pass - Sistem Manajemen Pendakian Gunung Merbabu

[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-blue)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-orange)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Production-success)](https://github.com)

> **MB-Pass (SIMAKSI)** - Sistem Informasi Manajemen Pendakian Gunung Merbabu yang memudahkan pendaki dalam melakukan pendaftaran, pengelolaan kuota, dan pembayaran secara online.

---

## 📋 **Daftar Isi**

- [Tentang Project](#-tentang-project)
- [Fitur Utama](#-fitur-utama)
- [Demo](#-demo)
- [Teknologi](#️-teknologi-yang-digunakan)
- [Prerequisites](#-prerequisites)
- [Instalasi](#-instalasi)
- [Konfigurasi](#️-konfigurasi)
- [Struktur Project](#-struktur-project)
- [User Guide](#-user-guide)
- [Admin Panel](#️-admin-panel)
- [API Documentation](#-api-documentation)
- [Database Schema](#-database-schema)
- [Testing](#-testing)
- [Deployment](#-deployment)
- [Contributing](#-contributing)
- [License](#-license)
- [Contact](#-contact)

---

## 🎯 **Tentang Project**

MB-Pass adalah sistem manajemen pendakian digital untuk Gunung Merbabu yang menyediakan platform terintegrasi untuk:

- 🎫 **Pendaftaran Online** - Booking jalur pendakian dengan mudah
- 📅 **Manajemen Kuota** - Real-time quota tracking untuk 3 jalur resmi
- 💳 **Pembayaran Digital** - Upload bukti pembayaran dan verifikasi otomatis
- 📊 **Dashboard Admin** - Monitoring dan reporting lengkap
- 🗺️ **Informasi Jalur** - Detail 3 jalur pendakian resmi (Selo, Swanting, Thekelan)

### **Problem Statement**

Sebelum MB-Pass, pendaki harus:
- ❌ Datang langsung ke basecamp untuk daftar
- ❌ Tidak tahu kuota tersedia atau penuh
- ❌ Proses manual dan memakan waktu
- ❌ Sulit tracking booking dan pembayaran

### **Solution**

MB-Pass mendigitalisasi seluruh proses:
- ✅ Pendaftaran online 24/7
- ✅ Cek kuota real-time
- ✅ Upload bukti bayar langsung
- ✅ Admin dashboard untuk manajemen
- ✅ Laporan dan statistik otomatis

---

## ✨ **Fitur Utama**

### **🎫 User Features**

| Feature | Description |
|---------|-------------|
| **User Registration** | Register akun dengan email & password |
| **Jalur Pendakian** | Browse 3 jalur resmi dengan detail lengkap |
| **Kuota Real-time** | Lihat ketersediaan kuota per tanggal & jalur |
| **Booking Online** | Daftar pendakian dengan form lengkap |
| **Upload Dokumen** | Upload KTP & Surat Sehat |
| **Payment Flow** | Upload bukti pembayaran dengan validasi |
| **Booking History** | Lihat semua booking dan statusnya |
| **FAQ** | Frequently Asked Questions |

### **🛠️ Admin Features**

| Feature | Description |
|---------|-------------|
| **Dashboard** | Overview statistik pendakian |
| **Manajemen Booking** | Approve/reject booking dengan filter |
| **Manajemen Jalur** | CRUD jalur pendakian |
| **Manajemen Kuota** | Set kuota per jalur & tanggal |
| **Manajemen User** | View & manage users |
| **Laporan** | Charts & statistik (Bar & Donut chart) |
| **Settings** | Konfigurasi sistem & profile |
| **FAQ Management** | CRUD FAQ |

### **📊 Reporting & Analytics**

- **Bar Chart** - Statistik pengunjung bulanan (6 bulan)
- **Donut Chart** - Distribusi jalur dengan persentase
- **Top Rankings** - Top 5 bulan tertinggi
- **Export** - Export data ke PDF (upcoming)

---

## 🎬 **Demo**

### **Screenshots**

#### **Homepage**
<img width="1346" height="638" alt="{DB66C110-91E5-4A6E-9922-78A26EBBA559}" src="https://github.com/user-attachments/assets/741a507a-bf73-49a4-aa9f-2c65e9f03e43" />


#### **Jalur Pendakian**
<img width="1348" height="634" alt="image" src="https://github.com/user-attachments/assets/35a262d1-1111-4d45-bb19-1dc465e0e1e0" />


#### **Kuota & Calendar**
<img width="1351" height="633" alt="image" src="https://github.com/user-attachments/assets/ee403837-4a01-4183-8ae8-10692e2a6fb1" />
<img width="1347" height="635" alt="image" src="https://github.com/user-attachments/assets/fdb41bc4-91a1-4787-91bb-bdfb8a6b41f4" />


#### **FAQ**
<img width="1345" height="634" alt="image" src="https://github.com/user-attachments/assets/149a1bd9-8d34-4857-b135-c0d1b372aacf" />


#### **Admin Dashboard**
<img width="1346" height="636" alt="image" src="https://github.com/user-attachments/assets/906750af-a008-4c75-aa36-abee5f1fc0b6" />


---

## 🛠️ **Teknologi yang Digunakan**

### **Backend**

- **PHP 8.0+** - Server-side scripting
- **MySQL 8.0+** - Relational database
- **Apache** - Web server

### **Frontend**

- **HTML5** - Semantic markup
- **CSS3** - Modern styling with Flexbox & Grid
- **JavaScript (ES6+)** - Interactive features
- **Font Awesome 6.4** - Icons

### **Libraries & Frameworks**

- **Chart.js 4.4.0** - Data visualization (Bar & Donut charts)
- **Google Fonts (Inter)** - Typography

### **Development Tools**

- **Laragon** - Local development environment
- **Git** - Version control
- **VS Code** - Code editor

---

## 📦 **Prerequisites**

Sebelum instalasi, pastikan sistem Anda memiliki:

```
✅ PHP >= 8.0
✅ MySQL >= 8.0
✅ Apache Web Server
✅ Git
✅ Composer (optional)
```

**Recommended:**
- Laragon (Windows)
- XAMPP / MAMP (Cross-platform)
- Docker (Advanced)

---

## 🚀 **Instalasi**

### **1. Clone Repository**

```bash
# Clone project
git clone https://github.com/yourusername/MB-PASS.git

# Masuk ke direktori project
cd MB-PASS
```

### **2. Setup Database**

```bash
# Import database
mysql -u root -p < mb-pass.sql

# Atau via phpMyAdmin:
# 1. Buat database: mb-pass
# 2. Import file: mb-pass.sql (di root folder project)
```

### **3. Konfigurasi Database**

Edit file `config/koneksi.php`:

```php
<?php
$host = 'localhost';
$username = 'root';
$password = '';  // Sesuaikan dengan password MySQL Anda
$database = 'mb-pass';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
```

### **4. Setup Folders**

```bash
# Buat folder uploads (jika belum ada)
mkdir -p uploads/bookings
mkdir -p uploads/payments

# Set permissions (Linux/Mac)
chmod -R 777 uploads/
```

### **5. Jalankan Server**

**Menggunakan Laragon:**
```
1. Copy folder MB-PASS ke: C:/laragon/www/
2. Start Laragon
3. Akses: http://localhost/MB-PASS
```

**Menggunakan XAMPP:**
```
1. Copy folder MB-PASS ke: C:/xampp/htdocs/
2. Start Apache & MySQL
3. Akses: http://localhost/MB-PASS
```

**Menggunakan PHP Built-in Server:**
```bash
cd MB-PASS
php -S localhost:8000
# Akses: http://localhost:8000
```

### **6. Login**

**Admin Test Account:**
```
Email: admin@simaksi.id
Password: admin123
```

**User Test Account:**
```
Email: user@gmail.com
Password: password
```

---

## ⚙️ **Konfigurasi**

### **Database Configuration**

File: `config/koneksi.php`

```php
// Database connection
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'mb-pass';
```

### **Upload Directories**

```
uploads/
├── bookings/      # KTP & Surat Sehat
└── payments/      # Bukti Pembayaran
```

### **Session Settings**

File: `config/koneksi.php`

```php
// Session timeout: 24 hours
ini_set('session.gc_maxlifetime', 86400);
```

### **Date & Time**

```php
// Timezone: Asia/Jakarta (GMT+7)
date_default_timezone_set('Asia/Jakarta');
```

---

## 📁 **Struktur Project**

```
MB-PASS/
├── admin/                      # Panel Admin
│   ├── assets/                 # Asset admin (CSS, JS)
│   ├── includes/               # Header, sidebar admin
│   │   ├── header.php
│   │   └── sidebar.php
│   ├── pages/                  # Halaman admin (jika ada sub-folder)
│   ├── booking.php             # Manajemen booking
│   ├── dashboard.php           # Dashboard admin
│   ├── faq.php                 # Manajemen FAQ
│   ├── jalur.php               # Manajemen jalur
│   ├── kuota.php               # Manajemen kuota
│   ├── laporan.php             # Laporan & charts
│   ├── settings.php            # Pengaturan sistem
│   └── users.php               # Manajemen users
│
├── asset_project/              # Asset frontend user
│   └── assets/
│       ├── css/
│       │   ├── auth_style/     # Styling login/register
│       │   ├── pages_style/    # Styling halaman public
│       │   ├── payment_style/  # Styling payment
│       │   └── user_style/     # Styling user profile
│       ├── images/             # Gambar & logo
│       │   ├── MB-Pass-logo.png
│       │   └── jalur/          # Foto jalur pendakian
│       └── js/                 # JavaScript files
│           ├── admin_js/       # Admin scripts
│           └── pages_js/       # Public page scripts
│
├── auth/                       # Autentikasi
│   ├── login.php               # Login page
│   ├── logout.php              # Logout handler
│   └── register.php            # Register page
│
├── components/                 # Komponen UI reusable
│   └── (reusable components)
│
├── config/                     # Konfigurasi
│   ├── api_kuota.php           # API kuota (untuk AJAX)
│   └── koneksi.php             # Database connection
│
├── pages/                      # Halaman public user
│   ├── faq.php                 # FAQ page
│   ├── kuota.php               # Kuota & jadwal
│   └── track.php               # Jalur pendakian
│
├── process/                    # Proses backend
│   ├── booking_success.php     # Success page after booking
│   ├── payment.php             # Payment upload page
│   └── regist_page.php         # Registration form
│
├── uploads/                    # File upload user
│   ├── bookings/               # KTP & Surat Sehat
│   └── payments/               # Bukti Pembayaran
│
├── user/                       # Area user dashboard
│   ├── profile.php             # User profile & booking history
│   └── index.php               # User dashboard (jika ada)
│
├── mb-pass.sql                 # File database
├── index.php                   # Homepage
├── README.md                   # Documentation
├── LICENSE                     # MIT License
├── .gitignore                  # Git ignore rules
└── CONTRIBUTING.md             # Contribution guidelines
```

---

## 📖 **User Guide**

### **1. Registrasi**

```
1. Klik "Daftar" di header
2. Isi form:
   - Nama lengkap
   - Email
   - Password
   - No HP
3. Submit → Akun created
4. Login dengan email & password
```

### **2. Booking Pendakian**

**Via Track Page:**
```
1. Go to: Jalur Pendakian
2. Browse jalur (Selo, Swanting, Thekelan)
3. Klik "Daftar via Jalur Ini"
4. Form auto-filled:
   ✅ Jalur: Pre-selected
   ✅ Tanggal: Besok (editable)
   ✅ Nama & Email: Auto-filled
5. Fill:
   - NIK (16 digits)
   - No HP
   - Jumlah pendaki
   - Upload KTP
   - Upload Surat Sehat
6. Submit
```

**Via Kuota Page:**
```
1. Go to: Kuota & Jadwal
2. Pilih tanggal di kalender
3. Klik "Daftar" pada kartu jalur
4. Form auto-filled dengan jalur & tanggal
5. Isi data lengkap
6. Submit
```

### **3. Upload Bukti Bayar**

```
1. After booking → Redirect to Payment Page
2. Pilih metode pembayaran:
   - Transfer Bank → VA number generated
   - E-Wallet → Wallet number generated
   - QRIS → QR code displayed
3. Transfer ke nomor yang ditampilkan
4. Upload screenshot bukti transfer (JPG/PNG, max 2MB)
5. Submit → Status: "Menunggu Verifikasi"
```

### **4. Cek Status Booking**

```
1. Login
2. Go to: Profile / Lihat Tiket Saya
3. Lihat semua booking:
   - Status: Pending / Disetujui / Ditolak
   - Status Pembayaran: Belum Bayar / Verifikasi / Sudah Bayar
```

---

## 🖥️ **Admin Panel**

### **Login Admin**

```
URL: http://localhost/mb-pass/admin/dashboard.php
Email: admin@simaksi.id
Password: admin123
```

### **Menu Admin**

| Menu | Fungsi |
|------|--------|
| **Dashboard** | Overview statistik |
| **Booking** | Approve/reject booking |
| **Jalur Pendakian** | CRUD jalur |
| **Kuota Jalur** | Manage kuota per tanggal |
| **Pengguna** | View & manage users |
| **FAQ** | CRUD FAQ |
| **Laporan** | Charts & analytics |
| **Pengaturan** | System settings |

### **Approve Booking**

```
1. Go to: Booking
2. Filter by status: Pending / Menunggu Pembayaran
3. Klik "Detail" untuk lihat dokumen
4. Verify:
   ✅ KTP valid
   ✅ Surat Sehat valid
   ✅ Bukti bayar valid
5. Klik "Setujui" atau "Tolak"
6. Status updated
```

### **Manage Kuota**

```
1. Go to: Kuota Jalur
2. Pilih tanggal
3. Set kuota per jalur (default: dari jalur setting)
4. Kuota akan auto-update saat ada booking
```

### **View Reports**

```
1. Go to: Laporan
2. Filter by year
3. View charts:
   - Bar Chart: Pengunjung 6 bulan terakhir (animated)
   - Donut Chart: Distribusi jalur (animated)
   - Top 5: Bulan tertinggi
4. Export PDF (upcoming)
```

---

## 📊 **Database Schema**

### **Tables**

#### **1. users**
```sql
id_user         INT PRIMARY KEY AUTO_INCREMENT
nama_lengkap    VARCHAR(100)
email           VARCHAR(100) UNIQUE
password_hash   VARCHAR(255)
no_hp           VARCHAR(20)
role            ENUM('user', 'admin') DEFAULT 'user'
created_at      TIMESTAMP
```

#### **2. jalur_pendaki**
```sql
id              INT PRIMARY KEY AUTO_INCREMENT
nama_jalur      VARCHAR(50)
deskripsi       TEXT
jarak           VARCHAR(20)
durasi          VARCHAR(50)
kuota_harian    INT
harga           DECIMAL(10,2)
tingkat_kesulitan VARCHAR(20)
status          ENUM('Buka', 'Tutup') DEFAULT 'Buka'
gambar          VARCHAR(255)
created_at      TIMESTAMP
```

#### **3. kuota_jalur**
```sql
id              INT PRIMARY KEY AUTO_INCREMENT
jalur_id        INT FOREIGN KEY
tanggal         DATE
bulan           INT
tahun           INT
kuota_total     INT
kuota_terisi    INT DEFAULT 0
status          ENUM('Tersedia', 'Penuh')
created_at      TIMESTAMP
```

#### **4. bookings**
```sql
id              INT PRIMARY KEY AUTO_INCREMENT
kode_booking    VARCHAR(50) UNIQUE
user_id         INT FOREIGN KEY
jalur_id        INT FOREIGN KEY
tanggal_pendakian DATE
tanggal_turun   DATE
nama_ketua      VARCHAR(100)
email_ketua     VARCHAR(100)
no_hp_ketua     VARCHAR(20)
nik_ketua       VARCHAR(20)
jumlah_pendaki  INT
total_biaya     DECIMAL(10,2)
foto_ktp        VARCHAR(255)
surat_sehat     VARCHAR(255)
bukti_pembayaran VARCHAR(255)
metode_pembayaran VARCHAR(50)
status          ENUM('Pending', 'Menunggu Pembayaran', 'Disetujui', 'Ditolak', 'Selesai')
status_pembayaran ENUM('Belum Bayar', 'Verifikasi', 'Sudah Bayar')
catatan         TEXT
created_at      TIMESTAMP
```

#### **5. faq**
```sql
id              INT PRIMARY KEY AUTO_INCREMENT
pertanyaan      TEXT
jawaban         TEXT
urutan          INT
status          ENUM('Aktif', 'Nonaktif')
created_at      TIMESTAMP
```

### **Relationships**

```
users (1) -----> (N) bookings
jalur_pendaki (1) -----> (N) kuota_jalur
jalur_pendaki (1) -----> (N) bookings
```

### **ER Diagram**

```
┌─────────────┐      ┌──────────────────┐      ┌─────────────────┐
│   users     │      │  jalur_pendaki   │      │  kuota_jalur    │
├─────────────┤      ├──────────────────┤      ├─────────────────┤
│ id_user (PK)│      │ id (PK)          │◄─────┤ jalur_id (FK)   │
│ nama_lengkap│      │ nama_jalur       │      │ tanggal         │
│ email       │      │ deskripsi        │      │ kuota_total     │
│ password    │      │ kuota_harian     │      │ kuota_terisi    │
│ role        │      │ harga            │      └─────────────────┘
└──────┬──────┘      └────────┬─────────┘
       │                      │
       │                      │
       │     ┌────────────────▼──────┐
       │     │     bookings          │
       └────►│ id (PK)               │
             │ kode_booking (UNIQUE) │
             │ user_id (FK)          │
             │ jalur_id (FK)         │
             │ tanggal_pendakian     │
             │ status                │
             │ status_pembayaran     │
             └───────────────────────┘
```

---

## 🧪 **Testing**

### **Manual Testing**

**Test User Flow:**
```bash
✅ Register → Login → Browse Jalur → Book → Payment → Success
✅ View Booking History
✅ Check Quota Availability
✅ FAQ Access
```

**Test Admin Flow:**
```bash
✅ Login Admin
✅ View Dashboard Stats
✅ Approve/Reject Booking
✅ Manage Jalur
✅ Manage Kuota
✅ View Reports (Charts)
✅ System Settings
```

### **Database Testing**

```sql
-- Check users
SELECT * FROM users;

-- Check bookings
SELECT b.*, j.nama_jalur, u.nama_lengkap 
FROM bookings b 
JOIN jalur_pendaki j ON b.jalur_id = j.id
JOIN users u ON b.user_id = u.id_user;

-- Check quota
SELECT kj.*, jp.nama_jalur 
FROM kuota_jalur kj
JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
WHERE kj.tanggal >= CURDATE()
ORDER BY kj.tanggal;
```

---

## 🚢 **Deployment**

### **Production Checklist**

```
✅ Change database credentials
✅ Enable error logging (not display)
✅ Set secure session settings
✅ Enable HTTPS
✅ Backup database regularly
✅ Set proper file permissions
✅ Configure .htaccess for security
```

### **Environment Setup**

**Development:**
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

**Production:**
```php
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/error.log');
```

### **Security Settings**

**.htaccess:**
```apache
# Prevent directory listing
Options -Indexes

# Protect config files
<FilesMatch "^(koneksi\.php)$">
    Order allow,deny
    Deny from all
</FilesMatch>

# Force HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

---

## 🤝 **Contributing**

Kontribusi sangat diterima! Ikuti langkah berikut:

### **1. Fork Repository**

```bash
# Klik tombol "Fork" di GitHub
```

### **2. Clone Fork**

```bash
git clone https://github.com/YOUR_USERNAME/mb-pass.git
cd mb-pass
```

### **3. Create Branch**

```bash
git checkout -b feature/amazing-feature
```

### **4. Commit Changes**

```bash
git add .
git commit -m "Add: Amazing feature"
```

### **5. Push to GitHub**

```bash
git push origin feature/amazing-feature
```

### **6. Create Pull Request**

```
1. Go to your fork on GitHub
2. Click "New Pull Request"
3. Describe your changes
4. Submit!
```

### **Commit Message Convention**

```
Add: New feature
Fix: Bug fix
Update: Update existing feature
Remove: Remove feature
Docs: Documentation update
Style: Code style changes
Refactor: Code refactoring
Test: Add/update tests
```

---

## 📄 **License**

This project is licensed under the **MIT License** - see the [LICENSE](LICENSE) file for details.

```
MIT License

Copyright (c) 2025 MB-Pass

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.
```

---

## 📞 **Contact**

**Project Maintainer:**

- **Name:** Your Name
- **Email:** your.email@example.com
- **GitHub:** [@yourusername](https://github.com/yourusername)
- **LinkedIn:** [Your LinkedIn](https://linkedin.com/in/yourprofile)

**Project Links:**

- **Repository:** [https://github.com/yourusername/mb-pass](https://github.com/yourusername/mb-pass)
- **Issues:** [https://github.com/yourusername/mb-pass/issues](https://github.com/yourusername/mb-pass/issues)
- **Documentation:** [https://github.com/yourusername/mb-pass/wiki](https://github.com/yourusername/mb-pass/wiki)

---

## 🙏 **Acknowledgments**

- **Gunung Merbabu** - For the beautiful mountain
- **Chart.js** - For amazing chart library
- **Font Awesome** - For beautiful icons
- **Google Fonts** - For Inter font family
- **PHP Community** - For continuous support

---

## 📚 **Additional Resources**

- [PHP Documentation](https://www.php.net/docs.php)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [Chart.js Documentation](https://www.chartjs.org/docs/latest/)
- [Git Tutorial](https://git-scm.com/doc)

---

## 🎯 **Roadmap**

### **Version 2.0 (Upcoming)**

- [ ] Email notifications
- [ ] PDF ticket generation
- [ ] QR code verification
- [ ] Payment gateway integration
- [ ] Real-time chat support
- [ ] Mobile app (Flutter)
- [ ] Weather integration
- [ ] Trail difficulty calculator
- [ ] Booking cancellation
- [ ] Refund system

### **Version 1.1 (Current)**

- [x] User registration & login
- [x] Booking system
- [x] Payment upload
- [x] Admin dashboard
- [x] Reports with charts
- [x] Quota management
- [x] FAQ system

---

<div align="center">

**⭐ Star this repo if you find it helpful!**

Made with ❤️ by [Your Name]

[⬆ Back to Top](#️-mb-pass---sistem-manajemen-pendakian-gunung-merbabu)

</div>
