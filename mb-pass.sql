-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 23, 2025 at 11:33 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mb-pass`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `get_or_create_kuota` (IN `p_jalur_id` INT, IN `p_tanggal` DATE)   BEGIN
    DECLARE v_exists INT DEFAULT 0;
    DECLARE v_default_kuota INT DEFAULT 0;
    
    -- Cek apakah kuota sudah ada
    SELECT COUNT(*) INTO v_exists
    FROM kuota_jalur
    WHERE jalur_id = p_jalur_id AND tanggal = p_tanggal;
    
    -- Jika belum ada, buat kuota baru
    IF v_exists = 0 THEN
        -- Ambil default kuota
        SELECT kuota_harian INTO v_default_kuota
        FROM jalur_pendaki
        WHERE id = p_jalur_id;
        
        -- Insert kuota baru
        IF v_default_kuota > 0 THEN
            INSERT INTO kuota_jalur (
                jalur_id, tanggal, bulan, tahun,
                kuota_total, kuota_terisi, status
            ) VALUES (
                p_jalur_id, p_tanggal,
                MONTH(p_tanggal), YEAR(p_tanggal),
                v_default_kuota, 0, 'Tersedia'
            );
        END IF;
    END IF;
    
    -- Return data kuota
    SELECT 
        kj.*,
        jp.nama_jalur,
        jp.tingkat_kesulitan,
        jp.harga,
        jp.jarak,
        jp.durasi,
        (kj.kuota_total - kj.kuota_terisi) AS sisa_kuota,
        ROUND((kj.kuota_terisi / kj.kuota_total) * 100, 2) AS persentase_terisi
    FROM kuota_jalur kj
    JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
    WHERE kj.jalur_id = p_jalur_id AND kj.tanggal = p_tanggal;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int NOT NULL,
  `kode_booking` varchar(50) NOT NULL,
  `user_id` int NOT NULL,
  `jalur_id` int NOT NULL,
  `tanggal_pendakian` date NOT NULL,
  `tanggal_turun` date DEFAULT NULL,
  `jumlah_pendaki` int NOT NULL DEFAULT '1',
  `nama_ketua` varchar(100) NOT NULL,
  `no_hp_ketua` varchar(20) NOT NULL,
  `email_ketua` varchar(100) DEFAULT NULL,
  `data_anggota` text COMMENT 'JSON array berisi data anggota tim',
  `total_biaya` decimal(10,2) NOT NULL DEFAULT '0.00',
  `metode_pembayaran` enum('Transfer Bank','E-Wallet','Cash') DEFAULT NULL,
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `status_pembayaran` enum('Belum Bayar','Sudah Bayar','Verifikasi') DEFAULT 'Belum Bayar',
  `status` enum('Pending','Menunggu Pembayaran','Disetujui','Ditolak','Selesai','Dibatalkan') DEFAULT 'Pending',
  `catatan` text COMMENT 'Catatan dari admin atau sistem',
  `alasan_ditolak` text COMMENT 'Alasan jika ditolak',
  `surat_sehat` varchar(255) DEFAULT NULL COMMENT 'Path file surat sehat',
  `foto_ktp` varchar(255) DEFAULT NULL COMMENT 'Path file foto KTP ketua',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` int DEFAULT NULL COMMENT 'ID admin yang approve'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `kode_booking`, `user_id`, `jalur_id`, `tanggal_pendakian`, `tanggal_turun`, `jumlah_pendaki`, `nama_ketua`, `no_hp_ketua`, `email_ketua`, `data_anggota`, `total_biaya`, `metode_pembayaran`, `bukti_pembayaran`, `status_pembayaran`, `status`, `catatan`, `alasan_ditolak`, `surat_sehat`, `foto_ktp`, `created_at`, `updated_at`, `approved_at`, `approved_by`) VALUES
(1, 'MRB-2025-0001', 2, 1, '2025-12-25', '2025-12-26', 4, 'Pendaki Sejati', '089876543210', 'user@gmail.com', NULL, 100000.00, NULL, NULL, 'Sudah Bayar', 'Disetujui', NULL, NULL, NULL, NULL, '2025-12-20 03:00:00', '2025-12-21 07:20:51', NULL, NULL),
(2, 'MRB-2025-0002', 2, 2, '2026-01-15', '2026-01-16', 3, 'Pendaki Sejati', '089876543210', 'user@gmail.com', NULL, 75000.00, NULL, NULL, 'Sudah Bayar', 'Selesai', NULL, NULL, NULL, NULL, '2025-11-10 01:30:00', '2025-12-21 07:20:51', NULL, NULL),
(3, 'MRB-2025-0003', 2, 3, '2025-10-20', '2025-10-21', 5, 'Pendaki Sejati', '089876543210', 'user@gmail.com', NULL, 125000.00, NULL, NULL, 'Sudah Bayar', 'Selesai', NULL, NULL, NULL, NULL, '2025-09-15 07:20:00', '2025-12-21 07:20:51', NULL, NULL),
(4, 'BK-SELO-20251222-191', 2, 1, '2025-12-22', '2025-12-22', 1, 'Pendaki Sejati', '089876543210', 'user@gmail.com', NULL, 25000.00, NULL, NULL, 'Belum Bayar', 'Pending', '', NULL, 'SEHAT_BK-SELO-20251222-191.webp', 'KTP_BK-SELO-20251222-191.png', '2025-12-21 17:37:24', '2025-12-21 17:37:24', NULL, NULL),
(5, 'BK-SWANTING-20251222-040', 2, 2, '2025-12-22', '2025-12-23', 1, 'Pendaki Sejati', '089876543210', 'user@gmail.com', NULL, 25000.00, NULL, NULL, 'Belum Bayar', 'Pending', '', NULL, 'SEHAT_BK-SWANTING-20251222-040.webp', 'KTP_BK-SWANTING-20251222-040.png', '2025-12-21 17:45:05', '2025-12-21 17:45:05', NULL, NULL),
(6, 'BK-SELO-20251222-133', 3, 1, '2025-12-22', '2025-12-23', 1, 'User Cantik', '089876543210', 'user1@gmail.com', NULL, 25000.00, NULL, NULL, 'Belum Bayar', 'Pending', '', NULL, 'SEHAT_BK-SELO-20251222-133.webp', 'KTP_BK-SELO-20251222-133.png', '2025-12-22 08:30:49', '2025-12-22 08:30:49', NULL, NULL),
(7, 'BK-SWANTING-20251222-990', 3, 2, '2025-12-22', '2025-12-23', 1, 'User Cantik', '089876543210', 'user1@gmail.com', NULL, 25000.00, 'Transfer Bank', 'BUKTI_BK-SWANTING-20251222-990_1766393641.png', 'Sudah Bayar', 'Disetujui', '', NULL, 'SEHAT_BK-SWANTING-20251222-990.webp', 'KTP_BK-SWANTING-20251222-990.png', '2025-12-22 08:51:07', '2025-12-22 14:08:35', NULL, NULL);

--
-- Triggers `bookings`
--
DELIMITER $$
CREATE TRIGGER `generate_kode_booking` BEFORE INSERT ON `bookings` FOR EACH ROW BEGIN
    DECLARE next_number INT;
    DECLARE new_code VARCHAR(50);
    DECLARE tahun VARCHAR(4);
    
    -- Ambil tahun
    SET tahun = YEAR(CURDATE());
    
    -- Hitung nomor urut berikutnya untuk tahun ini
    SELECT COALESCE(MAX(CAST(SUBSTRING(kode_booking, -4) AS UNSIGNED)), 0) + 1 
    INTO next_number
    FROM bookings
    WHERE kode_booking LIKE CONCAT('MRB-', tahun, '-%');
    
    -- Generate kode booking: MRB-2025-0001
    SET new_code = CONCAT('MRB-', tahun, '-', LPAD(next_number, 4, '0'));
    
    -- Set kode booking jika belum diisi
    IF NEW.kode_booking IS NULL OR NEW.kode_booking = '' THEN
        SET NEW.kode_booking = new_code;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `faq`
--

CREATE TABLE `faq` (
  `id` int NOT NULL,
  `kategori` enum('Pendaftaran','Pembayaran','Lainnya') NOT NULL,
  `pertanyaan` text NOT NULL,
  `jawaban` text NOT NULL,
  `urutan` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `faq`
--

INSERT INTO `faq` (`id`, `kategori`, `pertanyaan`, `jawaban`, `urutan`) VALUES
(1, 'Pendaftaran', 'Bagaimana cara mendaftar SIMAKSI?', 'Pendaftaran dilakukan secara online melalui website ini. Pilih menu \"Daftar\", isi data ketua kelompok, dan lengkapi data anggota.', 1),
(2, 'Pendaftaran', 'Dokumen apa saja yang diperlukan?', 'KTP asli ketua, surat keterangan sehat dokter (maks H-3), dan bukti transfer.', 2),
(3, 'Pendaftaran', 'Berapa lama proses verifikasi?', 'Verifikasi data dilakukan maksimal 1x24 jam pada hari kerja.', 3),
(4, 'Pendaftaran', 'Apakah bisa mendaftar rombongan?', 'Bisa, satu akun ketua bisa mendaftarkan hingga 10 anggota sekaligus.', 4),
(5, 'Pembayaran', 'Metode pembayaran apa yang tersedia?', 'Kami menerima transfer Bank (BCA, Mandiri, BRI) dan E-Wallet (OVO, GoPay, Dana).', 1),
(6, 'Pembayaran', 'Berapa biaya SIMAKSI per orang?', 'Biaya tiket masuk mulai dari Rp 15.000 per orang/hari, ditambah asuransi Rp 5.000.', 2),
(7, 'Pembayaran', 'Apakah pembayaran bisa direfund?', 'Tiket tidak dapat diuangkan kembali, namun dapat dijadwalkan ulang (reschedule) 1 kali.', 3);

-- --------------------------------------------------------

--
-- Table structure for table `jalur_pendaki`
--

CREATE TABLE `jalur_pendaki` (
  `id` int NOT NULL,
  `nama_jalur` varchar(100) NOT NULL,
  `deskripsi` text,
  `jarak` varchar(20) DEFAULT NULL,
  `kuota_harian` int DEFAULT '50',
  `harga` int DEFAULT '25000',
  `tingkat_kesulitan` enum('Mudah','Menengah','Sulit') DEFAULT 'Menengah',
  `status` enum('Buka','Tutup','Maintenance') DEFAULT 'Buka',
  `gambar` varchar(255) DEFAULT NULL,
  `durasi` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jalur_pendaki`
--

INSERT INTO `jalur_pendaki` (`id`, `nama_jalur`, `deskripsi`, `jarak`, `kuota_harian`, `harga`, `tingkat_kesulitan`, `status`, `gambar`, `durasi`) VALUES
(1, 'selo', 'Jalur paling populer dengan pemandangan hutan tropis yang indah. Cocok untuk pendaki dengan pengalaman menengah.', '6 km', 50, 25000, 'Mudah', 'Buka', 'selo_1766302915.jpg', '6-7 jam'),
(2, 'Swanting', 'Jalur hutan dan savana', '8 km', 40, 25000, 'Menengah', 'Buka', 'swanting_1766303094.jpg', '6-7 jam'),
(3, 'Thekelan', 'Jalur panjang dan menantang', '10 km', 30, 25000, 'Sulit', 'Buka', 'thekelan_1766303104.jpg', '6-7 jam');

-- --------------------------------------------------------

--
-- Table structure for table `kuota_jalur`
--

CREATE TABLE `kuota_jalur` (
  `id` int NOT NULL,
  `jalur_id` int NOT NULL,
  `tanggal` date NOT NULL,
  `bulan` int DEFAULT NULL,
  `tahun` int DEFAULT NULL,
  `kuota_total` int NOT NULL,
  `kuota_terisi` int DEFAULT '0',
  `status` enum('Tersedia','Hampir Penuh','Penuh') DEFAULT 'Tersedia',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kuota_jalur`
--

INSERT INTO `kuota_jalur` (`id`, `jalur_id`, `tanggal`, `bulan`, `tahun`, `kuota_total`, `kuota_terisi`, `status`, `created_at`) VALUES
(1, 1, '2025-12-20', 12, 2025, 50, 1, 'Tersedia', '2025-12-20 15:13:43'),
(2, 1, '2025-12-21', 12, 2025, 50, 29, 'Tersedia', '2025-12-20 15:13:43'),
(3, 1, '2025-12-22', 12, 2025, 50, 5, 'Tersedia', '2025-12-20 15:13:43'),
(4, 1, '2025-12-23', 12, 2025, 50, 34, 'Tersedia', '2025-12-20 15:13:43'),
(5, 1, '2025-12-24', 12, 2025, 50, 21, 'Tersedia', '2025-12-20 15:13:43'),
(6, 1, '2025-12-25', 12, 2025, 50, 3, 'Tersedia', '2025-12-20 15:13:43'),
(7, 1, '2025-12-26', 12, 2025, 50, 25, 'Tersedia', '2025-12-20 15:13:43'),
(8, 1, '2025-12-27', 12, 2025, 50, 8, 'Tersedia', '2025-12-20 15:13:43'),
(9, 1, '2025-12-28', 12, 2025, 50, 4, 'Tersedia', '2025-12-20 15:13:43'),
(10, 1, '2025-12-29', 12, 2025, 50, 28, 'Tersedia', '2025-12-20 15:13:43'),
(11, 1, '2025-12-30', 12, 2025, 50, 24, 'Tersedia', '2025-12-20 15:13:43'),
(12, 1, '2025-12-31', 12, 2025, 50, 4, 'Tersedia', '2025-12-20 15:13:43'),
(13, 1, '2026-01-01', 1, 2026, 50, 16, 'Tersedia', '2025-12-20 15:13:43'),
(14, 1, '2026-01-02', 1, 2026, 50, 34, 'Tersedia', '2025-12-20 15:13:43'),
(15, 1, '2026-01-03', 1, 2026, 50, 19, 'Tersedia', '2025-12-20 15:13:43'),
(16, 1, '2026-01-04', 1, 2026, 50, 28, 'Tersedia', '2025-12-20 15:13:43'),
(17, 1, '2026-01-05', 1, 2026, 50, 15, 'Tersedia', '2025-12-20 15:13:43'),
(18, 1, '2026-01-06', 1, 2026, 50, 25, 'Tersedia', '2025-12-20 15:13:43'),
(19, 1, '2026-01-07', 1, 2026, 50, 10, 'Tersedia', '2025-12-20 15:13:43'),
(20, 1, '2026-01-08', 1, 2026, 50, 12, 'Tersedia', '2025-12-20 15:13:43'),
(21, 1, '2026-01-09', 1, 2026, 50, 31, 'Tersedia', '2025-12-20 15:13:43'),
(22, 1, '2026-01-10', 1, 2026, 50, 13, 'Tersedia', '2025-12-20 15:13:43'),
(23, 1, '2026-01-11', 1, 2026, 50, 8, 'Tersedia', '2025-12-20 15:13:43'),
(24, 1, '2026-01-12', 1, 2026, 50, 0, 'Tersedia', '2025-12-20 15:13:43'),
(25, 1, '2026-01-13', 1, 2026, 50, 13, 'Tersedia', '2025-12-20 15:13:43'),
(26, 1, '2026-01-14', 1, 2026, 50, 28, 'Tersedia', '2025-12-20 15:13:43'),
(27, 1, '2026-01-15', 1, 2026, 50, 33, 'Tersedia', '2025-12-20 15:13:43'),
(28, 1, '2026-01-16', 1, 2026, 50, 13, 'Tersedia', '2025-12-20 15:13:43'),
(29, 1, '2026-01-17', 1, 2026, 50, 1, 'Tersedia', '2025-12-20 15:13:43'),
(30, 1, '2026-01-18', 1, 2026, 50, 34, 'Tersedia', '2025-12-20 15:13:43'),
(32, 2, '2025-12-20', 12, 2025, 40, 25, 'Tersedia', '2025-12-20 15:13:43'),
(33, 2, '2025-12-21', 12, 2025, 40, 13, 'Tersedia', '2025-12-20 15:13:43'),
(34, 2, '2025-12-22', 12, 2025, 40, 22, 'Tersedia', '2025-12-20 15:13:43'),
(35, 2, '2025-12-23', 12, 2025, 40, 5, 'Tersedia', '2025-12-20 15:13:43'),
(36, 2, '2025-12-24', 12, 2025, 40, 24, 'Tersedia', '2025-12-20 15:13:43'),
(37, 2, '2025-12-25', 12, 2025, 40, 19, 'Tersedia', '2025-12-20 15:13:43'),
(38, 2, '2025-12-26', 12, 2025, 40, 25, 'Tersedia', '2025-12-20 15:13:43'),
(39, 2, '2025-12-27', 12, 2025, 40, 13, 'Tersedia', '2025-12-20 15:13:43'),
(40, 2, '2025-12-28', 12, 2025, 40, 18, 'Tersedia', '2025-12-20 15:13:43'),
(41, 2, '2025-12-29', 12, 2025, 40, 22, 'Tersedia', '2025-12-20 15:13:43'),
(42, 2, '2025-12-30', 12, 2025, 40, 3, 'Tersedia', '2025-12-20 15:13:43'),
(43, 2, '2025-12-31', 12, 2025, 40, 4, 'Tersedia', '2025-12-20 15:13:43'),
(44, 2, '2026-01-01', 1, 2026, 40, 10, 'Tersedia', '2025-12-20 15:13:43'),
(45, 2, '2026-01-02', 1, 2026, 40, 14, 'Tersedia', '2025-12-20 15:13:43'),
(46, 2, '2026-01-03', 1, 2026, 40, 10, 'Tersedia', '2025-12-20 15:13:43'),
(47, 2, '2026-01-04', 1, 2026, 40, 10, 'Tersedia', '2025-12-20 15:13:43'),
(48, 2, '2026-01-05', 1, 2026, 40, 21, 'Tersedia', '2025-12-20 15:13:43'),
(49, 2, '2026-01-06', 1, 2026, 40, 18, 'Tersedia', '2025-12-20 15:13:43'),
(50, 2, '2026-01-07', 1, 2026, 40, 0, 'Tersedia', '2025-12-20 15:13:43'),
(51, 2, '2026-01-08', 1, 2026, 40, 1, 'Tersedia', '2025-12-20 15:13:43'),
(52, 2, '2026-01-09', 1, 2026, 40, 8, 'Tersedia', '2025-12-20 15:13:43'),
(53, 2, '2026-01-10', 1, 2026, 40, 8, 'Tersedia', '2025-12-20 15:13:43'),
(54, 2, '2026-01-11', 1, 2026, 40, 15, 'Tersedia', '2025-12-20 15:13:43'),
(55, 2, '2026-01-12', 1, 2026, 40, 27, 'Tersedia', '2025-12-20 15:13:43'),
(56, 2, '2026-01-13', 1, 2026, 40, 3, 'Tersedia', '2025-12-20 15:13:43'),
(57, 2, '2026-01-14', 1, 2026, 40, 20, 'Tersedia', '2025-12-20 15:13:43'),
(58, 2, '2026-01-15', 1, 2026, 40, 9, 'Tersedia', '2025-12-20 15:13:43'),
(59, 2, '2026-01-16', 1, 2026, 40, 14, 'Tersedia', '2025-12-20 15:13:43'),
(60, 2, '2026-01-17', 1, 2026, 40, 15, 'Tersedia', '2025-12-20 15:13:43'),
(61, 2, '2026-01-18', 1, 2026, 40, 5, 'Tersedia', '2025-12-20 15:13:43'),
(63, 3, '2025-12-20', 12, 2025, 30, 6, 'Tersedia', '2025-12-20 15:13:43'),
(64, 3, '2025-12-21', 12, 2025, 30, 19, 'Tersedia', '2025-12-20 15:13:43'),
(65, 3, '2025-12-22', 12, 2025, 30, 14, 'Tersedia', '2025-12-20 15:13:43'),
(66, 3, '2025-12-23', 12, 2025, 30, 12, 'Tersedia', '2025-12-20 15:13:43'),
(67, 3, '2025-12-24', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 15:13:43'),
(68, 3, '2025-12-25', 12, 2025, 30, 4, 'Tersedia', '2025-12-20 15:13:43'),
(69, 3, '2025-12-26', 12, 2025, 30, 1, 'Tersedia', '2025-12-20 15:13:43'),
(70, 3, '2025-12-27', 12, 2025, 30, 15, 'Tersedia', '2025-12-20 15:13:43'),
(71, 3, '2025-12-28', 12, 2025, 30, 10, 'Tersedia', '2025-12-20 15:13:43'),
(72, 3, '2025-12-29', 12, 2025, 30, 6, 'Tersedia', '2025-12-20 15:13:43'),
(73, 3, '2025-12-30', 12, 2025, 30, 1, 'Tersedia', '2025-12-20 15:13:43'),
(74, 3, '2025-12-31', 12, 2025, 30, 8, 'Tersedia', '2025-12-20 15:13:43'),
(75, 3, '2026-01-01', 1, 2026, 30, 18, 'Tersedia', '2025-12-20 15:13:43'),
(76, 3, '2026-01-02', 1, 2026, 30, 3, 'Tersedia', '2025-12-20 15:13:43'),
(77, 3, '2026-01-03', 1, 2026, 30, 5, 'Tersedia', '2025-12-20 15:13:43'),
(78, 3, '2026-01-04', 1, 2026, 30, 15, 'Tersedia', '2025-12-20 15:13:43'),
(79, 3, '2026-01-05', 1, 2026, 30, 19, 'Tersedia', '2025-12-20 15:13:43'),
(80, 3, '2026-01-06', 1, 2026, 30, 8, 'Tersedia', '2025-12-20 15:13:43'),
(81, 3, '2026-01-07', 1, 2026, 30, 3, 'Tersedia', '2025-12-20 15:13:43'),
(82, 3, '2026-01-08', 1, 2026, 30, 14, 'Tersedia', '2025-12-20 15:13:43'),
(83, 3, '2026-01-09', 1, 2026, 30, 19, 'Tersedia', '2025-12-20 15:13:43'),
(84, 3, '2026-01-10', 1, 2026, 30, 13, 'Tersedia', '2025-12-20 15:13:43'),
(85, 3, '2026-01-11', 1, 2026, 30, 8, 'Tersedia', '2025-12-20 15:13:43'),
(86, 3, '2026-01-12', 1, 2026, 30, 0, 'Tersedia', '2025-12-20 15:13:43'),
(87, 3, '2026-01-13', 1, 2026, 30, 19, 'Tersedia', '2025-12-20 15:13:43'),
(88, 3, '2026-01-14', 1, 2026, 30, 14, 'Tersedia', '2025-12-20 15:13:43'),
(89, 3, '2026-01-15', 1, 2026, 30, 11, 'Tersedia', '2025-12-20 15:13:43'),
(90, 3, '2026-01-16', 1, 2026, 30, 14, 'Tersedia', '2025-12-20 15:13:43'),
(91, 3, '2026-01-17', 1, 2026, 30, 15, 'Tersedia', '2025-12-20 15:13:43'),
(92, 3, '2026-01-18', 1, 2026, 30, 12, 'Tersedia', '2025-12-20 15:13:43'),
(94, 1, '2025-12-03', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 15:54:26'),
(95, 2, '2025-12-03', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 15:54:26'),
(96, 3, '2025-12-03', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 15:54:26'),
(97, 1, '2025-12-04', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 15:54:26'),
(98, 2, '2025-12-04', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 15:54:26'),
(99, 3, '2025-12-04', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 15:54:26'),
(100, 1, '2025-12-05', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 15:54:26'),
(101, 2, '2025-12-05', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 15:54:26'),
(102, 3, '2025-12-05', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 15:54:26'),
(103, 1, '2025-12-06', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 15:54:26'),
(104, 2, '2025-12-06', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 15:54:26'),
(105, 3, '2025-12-06', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 15:54:26'),
(106, 1, '2025-12-07', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 15:54:26'),
(107, 2, '2025-12-07', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 15:54:26'),
(108, 3, '2025-12-07', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 15:54:26'),
(109, 1, '2025-12-08', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 15:54:26'),
(110, 2, '2025-12-08', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 15:54:26'),
(111, 3, '2025-12-08', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 15:54:26'),
(112, 1, '2025-12-09', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 15:54:26'),
(113, 2, '2025-12-09', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 15:54:26'),
(114, 3, '2025-12-09', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 15:54:26'),
(115, 1, '2025-12-12', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 17:38:42'),
(116, 2, '2025-12-12', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 17:38:42'),
(117, 3, '2025-12-12', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 17:38:42'),
(118, 1, '2025-12-13', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 17:38:42'),
(119, 2, '2025-12-13', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 17:38:42'),
(120, 3, '2025-12-13', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 17:38:42'),
(121, 1, '2025-12-14', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 17:38:42'),
(122, 2, '2025-12-14', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 17:38:42'),
(123, 3, '2025-12-14', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 17:38:42'),
(124, 1, '2025-12-15', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 17:38:42'),
(125, 2, '2025-12-15', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 17:38:42'),
(126, 3, '2025-12-15', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 17:38:42'),
(127, 1, '2025-12-16', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 17:38:42'),
(128, 2, '2025-12-16', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 17:38:42'),
(129, 3, '2025-12-16', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 17:38:42'),
(130, 1, '2025-12-17', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 17:38:42'),
(131, 2, '2025-12-17', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 17:38:42'),
(132, 3, '2025-12-17', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 17:38:42'),
(133, 1, '2025-12-18', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 17:38:42'),
(134, 2, '2025-12-18', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 17:38:42'),
(135, 3, '2025-12-18', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 17:38:42'),
(136, 1, '2025-12-10', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 18:16:25'),
(137, 2, '2025-12-10', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 18:16:25'),
(138, 3, '2025-12-10', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 18:16:25'),
(139, 1, '2025-12-19', 12, 2025, 50, 0, 'Tersedia', '2025-12-20 18:35:07'),
(140, 2, '2025-12-19', 12, 2025, 40, 0, 'Tersedia', '2025-12-20 18:35:07'),
(141, 3, '2025-12-19', 12, 2025, 30, 0, 'Tersedia', '2025-12-20 18:35:07'),
(142, 1, '2025-12-11', 12, 2025, 50, 0, 'Tersedia', '2025-12-21 05:21:54'),
(143, 2, '2025-12-11', 12, 2025, 40, 0, 'Tersedia', '2025-12-21 05:21:54'),
(144, 3, '2025-12-11', 12, 2025, 30, 0, 'Tersedia', '2025-12-21 05:21:54'),
(145, 1, '2026-01-23', 1, 2026, 50, 0, 'Tersedia', '2025-12-21 10:52:46'),
(146, 2, '2026-01-23', 1, 2026, 40, 0, 'Tersedia', '2025-12-21 10:52:46'),
(147, 3, '2026-01-23', 1, 2026, 30, 0, 'Tersedia', '2025-12-21 10:52:46'),
(148, 1, '2026-01-24', 1, 2026, 50, 0, 'Tersedia', '2025-12-21 10:52:46'),
(149, 2, '2026-01-24', 1, 2026, 40, 0, 'Tersedia', '2025-12-21 10:52:47'),
(150, 3, '2026-01-24', 1, 2026, 30, 0, 'Tersedia', '2025-12-21 10:52:47'),
(151, 1, '2026-01-25', 1, 2026, 50, 0, 'Tersedia', '2025-12-21 10:52:47'),
(152, 2, '2026-01-25', 1, 2026, 40, 0, 'Tersedia', '2025-12-21 10:52:47'),
(153, 3, '2026-01-25', 1, 2026, 30, 0, 'Tersedia', '2025-12-21 10:52:47'),
(154, 1, '2026-01-26', 1, 2026, 50, 0, 'Tersedia', '2025-12-21 10:52:47'),
(155, 2, '2026-01-26', 1, 2026, 40, 0, 'Tersedia', '2025-12-21 10:52:47'),
(156, 3, '2026-01-26', 1, 2026, 30, 0, 'Tersedia', '2025-12-21 10:52:47'),
(157, 1, '2026-01-27', 1, 2026, 50, 0, 'Tersedia', '2025-12-21 10:52:47'),
(158, 2, '2026-01-27', 1, 2026, 40, 0, 'Tersedia', '2025-12-21 10:52:47'),
(159, 3, '2026-01-27', 1, 2026, 30, 0, 'Tersedia', '2025-12-21 10:52:47'),
(160, 1, '2026-01-28', 1, 2026, 50, 0, 'Tersedia', '2025-12-21 10:52:47'),
(161, 2, '2026-01-28', 1, 2026, 40, 0, 'Tersedia', '2025-12-21 10:52:47'),
(162, 3, '2026-01-28', 1, 2026, 30, 0, 'Tersedia', '2025-12-21 10:52:47'),
(163, 1, '2026-01-29', 1, 2026, 50, 0, 'Tersedia', '2025-12-21 10:52:47'),
(164, 2, '2026-01-29', 1, 2026, 40, 0, 'Tersedia', '2025-12-21 10:52:47'),
(165, 3, '2026-01-29', 1, 2026, 30, 0, 'Tersedia', '2025-12-21 10:52:47');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `message` text NOT NULL,
  `icon` varchar(50) DEFAULT 'info-circle',
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `icon`, `is_read`, `created_at`) VALUES
(1, NULL, 'Pendaftaran baru dari John Doe menunggu approval', 'file-text', 0, '2025-12-21 06:25:53'),
(2, NULL, 'Kuota jalur Wekas hampir penuh', 'exclamation-triangle', 0, '2025-12-21 06:25:53'),
(3, NULL, '3 pendaftaran berhasil disetujui hari ini', 'check-circle', 1, '2025-12-21 06:25:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `role`, `nama_lengkap`, `email`, `no_hp`, `password_hash`, `created_at`) VALUES
(1, 'admin', 'Admin Ganteng', 'admin@simaksi.id', '081234567890', '$2y$10$P4fhdogONC8pUuX6x4c7Z.kXXLrUeDbOHeshmJbs8FzDpBuMy1dOW', '2025-12-20 08:01:07'),
(2, 'user', 'Pendaki Sejati', 'user@gmail.com', '089876543210', '$2y$10$Dt6/jIdEM6my/D2RQfp.pe27hcRkVsq1MDd0gb07ONNW.mZOznDS6', '2025-12-20 08:01:07'),
(3, 'user', 'User Cantik', 'user1@gmail.com', '089876543210', '$2y$10$gDUitnZk1HboJjsfu1EVmeGP7EagJgVs9S8jlX2b9KnfjbcQ16h5K', '2025-12-21 06:55:12'),
(4, 'user', 'Ss Eee', 'eee@gmail.com', '08124445789', '$2y$10$8zx3OqCYDIN.j.bkl2pswuVCGbgkI/ypq/273k55QoKAqAnSEOM8e', '2025-12-22 14:28:25');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_kuota_summary`
-- (See below for the actual view)
--
CREATE TABLE `v_kuota_summary` (
`color_indicator` varchar(6)
,`durasi` varchar(20)
,`harga` int
,`jalur_id` int
,`jarak` varchar(20)
,`kuota_terisi` int
,`kuota_total` int
,`nama_jalur` varchar(100)
,`persentase_terisi` decimal(16,2)
,`sisa_kuota` bigint
,`status` enum('Tersedia','Hampir Penuh','Penuh')
,`tanggal` date
,`tingkat_kesulitan` enum('Mudah','Menengah','Sulit')
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_user_bookings`
-- (See below for the actual view)
--
CREATE TABLE `v_user_bookings` (
`created_at` timestamp
,`gambar` varchar(255)
,`id` int
,`jalur_id` int
,`jumlah_pendaki` int
,`kode_booking` varchar(50)
,`nama_jalur` varchar(100)
,`status` enum('Pending','Menunggu Pembayaran','Disetujui','Ditolak','Selesai','Dibatalkan')
,`status_badge_class` varchar(9)
,`status_pembayaran` enum('Belum Bayar','Sudah Bayar','Verifikasi')
,`tanggal_pendakian` date
,`tanggal_turun` date
,`tingkat_kesulitan` enum('Mudah','Menengah','Sulit')
,`total_biaya` decimal(10,2)
,`user_id` int
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_booking` (`kode_booking`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `jalur_id` (`jalur_id`),
  ADD KEY `tanggal_pendakian` (`tanggal_pendakian`),
  ADD KEY `status` (`status`),
  ADD KEY `idx_status_tanggal` (`status`,`tanggal_pendakian`),
  ADD KEY `idx_user_status` (`user_id`,`status`);

--
-- Indexes for table `faq`
--
ALTER TABLE `faq`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `jalur_pendaki`
--
ALTER TABLE `jalur_pendaki`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kuota_jalur`
--
ALTER TABLE `kuota_jalur`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `jalur_id` (`jalur_id`,`tanggal`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `faq`
--
ALTER TABLE `faq`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `jalur_pendaki`
--
ALTER TABLE `jalur_pendaki`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `kuota_jalur`
--
ALTER TABLE `kuota_jalur`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=166;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

-- --------------------------------------------------------

--
-- Structure for view `v_kuota_summary`
--
DROP TABLE IF EXISTS `v_kuota_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_kuota_summary`  AS SELECT `kj`.`tanggal` AS `tanggal`, `kj`.`jalur_id` AS `jalur_id`, `jp`.`nama_jalur` AS `nama_jalur`, `jp`.`tingkat_kesulitan` AS `tingkat_kesulitan`, `kj`.`kuota_total` AS `kuota_total`, `kj`.`kuota_terisi` AS `kuota_terisi`, (`kj`.`kuota_total` - `kj`.`kuota_terisi`) AS `sisa_kuota`, round(((`kj`.`kuota_terisi` / `kj`.`kuota_total`) * 100),2) AS `persentase_terisi`, `kj`.`status` AS `status`, `jp`.`harga` AS `harga`, `jp`.`jarak` AS `jarak`, `jp`.`durasi` AS `durasi`, (case when (((`kj`.`kuota_terisi` / `kj`.`kuota_total`) * 100) >= 80) then 'red' when (((`kj`.`kuota_terisi` / `kj`.`kuota_total`) * 100) >= 60) then 'yellow' when (((`kj`.`kuota_terisi` / `kj`.`kuota_total`) * 100) >= 40) then 'orange' else 'green' end) AS `color_indicator` FROM (`kuota_jalur` `kj` join `jalur_pendaki` `jp` on((`kj`.`jalur_id` = `jp`.`id`))) WHERE (`jp`.`status` = 'Buka') ORDER BY `kj`.`tanggal` ASC, `jp`.`id` ASC ;

-- --------------------------------------------------------

--
-- Structure for view `v_user_bookings`
--
DROP TABLE IF EXISTS `v_user_bookings`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_user_bookings`  AS SELECT `b`.`id` AS `id`, `b`.`kode_booking` AS `kode_booking`, `b`.`user_id` AS `user_id`, `b`.`jalur_id` AS `jalur_id`, `jp`.`nama_jalur` AS `nama_jalur`, `jp`.`tingkat_kesulitan` AS `tingkat_kesulitan`, `jp`.`gambar` AS `gambar`, `b`.`tanggal_pendakian` AS `tanggal_pendakian`, `b`.`tanggal_turun` AS `tanggal_turun`, `b`.`jumlah_pendaki` AS `jumlah_pendaki`, `b`.`total_biaya` AS `total_biaya`, `b`.`status_pembayaran` AS `status_pembayaran`, `b`.`status` AS `status`, `b`.`created_at` AS `created_at`, (case when (`b`.`status` = 'Selesai') then 'success' when (`b`.`status` = 'Disetujui') then 'primary' when (`b`.`status` = 'Menunggu Pembayaran') then 'warning' when (`b`.`status` = 'Pending') then 'info' when (`b`.`status` = 'Ditolak') then 'danger' when (`b`.`status` = 'Dibatalkan') then 'secondary' else 'default' end) AS `status_badge_class` FROM (`bookings` `b` join `jalur_pendaki` `jp` on((`b`.`jalur_id` = `jp`.`id`))) ORDER BY `b`.`created_at` DESC ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_jalur` FOREIGN KEY (`jalur_id`) REFERENCES `jalur_pendaki` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `kuota_jalur`
--
ALTER TABLE `kuota_jalur`
  ADD CONSTRAINT `fk_kuota_jalur` FOREIGN KEY (`jalur_id`) REFERENCES `jalur_pendaki` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
