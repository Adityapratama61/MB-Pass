<?php
// ================================================
// KONEKSI DATABASE
// MB-Pass - Sistem Informasi Pendakian
// ================================================

// Database credentials - SESUAIKAN DENGAN DATABASE KAMU
define('DB_HOST', 'localhost');
define('DB_USER', 'root');           // Username database
define('DB_PASS', '');               // Password database
define('DB_NAME', 'mb-pass');        // Nama database

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

// Set charset to UTF8
$conn->set_charset("utf8mb4");

// Function untuk format tanggal Indonesia
function formatTanggalIndo($tanggal) {
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $hari = array(
        'Sunday' => 'Minggu',
        'Monday' => 'Senin', 
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    );
    
    $hari_singkat = array(
        'Sunday' => 'Min',
        'Monday' => 'Sen', 
        'Tuesday' => 'Sel',
        'Wednesday' => 'Rab',
        'Thursday' => 'Kam',
        'Friday' => 'Jum',
        'Saturday' => 'Sab'
    );
    
    $timestamp = strtotime($tanggal);
    $hari_nama = date('l', $timestamp);
    $tanggal_angka = date('d', $timestamp);
    $bulan_angka = date('n', $timestamp);
    $tahun = date('Y', $timestamp);
    
    return [
        'hari_lengkap' => $hari[$hari_nama],
        'hari_singkat' => $hari_singkat[$hari_nama],
        'tanggal' => $tanggal_angka,
        'bulan' => $bulan[$bulan_angka],
        'tahun' => $tahun,
        'formatted' => $hari[$hari_nama] . ', ' . $tanggal_angka . ' ' . $bulan[$bulan_angka] . ' ' . $tahun
    ];
}

// Function untuk get atau create kuota
function getOrCreateKuota($conn, $jalur_id, $tanggal) {
    // Cek apakah kuota sudah ada
    $sql = "SELECT kj.*, 
            jp.nama_jalur, 
            jp.tingkat_kesulitan, 
            jp.harga,
            jp.jarak,
            jp.durasi,
            (kj.kuota_total - kj.kuota_terisi) as sisa_kuota,
            ROUND((kj.kuota_terisi / kj.kuota_total) * 100, 2) as persentase_terisi
            FROM kuota_jalur kj
            JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
            WHERE kj.jalur_id = ? AND kj.tanggal = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $jalur_id, $tanggal);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    // Jika belum ada, ambil default kuota dari jalur_pendaki
    $sql = "SELECT kuota_harian FROM jalur_pendaki WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $jalur_id);
    $stmt->execute();
    $jalur = $stmt->get_result()->fetch_assoc();
    
    if (!$jalur) {
        return null;
    }
    
    // Insert kuota baru
    $bulan = date('n', strtotime($tanggal));
    $tahun = date('Y', strtotime($tanggal));
    
    $sql = "INSERT INTO kuota_jalur (jalur_id, tanggal, bulan, tahun, kuota_total, kuota_terisi, status) 
            VALUES (?, ?, ?, ?, ?, 0, 'Tersedia')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isiii", $jalur_id, $tanggal, $bulan, $tahun, $jalur['kuota_harian']);
    $stmt->execute();
    
    // Return kuota yang baru dibuat
    return getOrCreateKuota($conn, $jalur_id, $tanggal);
}

// Function untuk calculate color indicator
function getColorIndicator($persentase_terisi) {
    if ($persentase_terisi >= 80) {
        return 'red';
    } elseif ($persentase_terisi >= 60) {
        return 'yellow';
    } elseif ($persentase_terisi >= 40) {
        return 'orange';
    } else {
        return 'green';
    }
}

// Function untuk get status text
function getStatusText($persentase_terisi) {
    if ($persentase_terisi >= 100) {
        return 'Penuh';
    } elseif ($persentase_terisi >= 80) {
        return 'Hampir Penuh';
    } else {
        return 'Tersedia';
    }
}
?>