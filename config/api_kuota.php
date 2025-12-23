<?php
// ================================================
// API ENDPOINT - Get Kuota Data
// MB-Pass - Sistem Informasi Pendakian
// ================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'koneksi.php';

// Get parameters
$action = $_GET['action'] ?? 'get_range';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$days = $_GET['days'] ?? 7;

$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    switch ($action) {
        case 'get_range':
            // Get kuota untuk range tanggal (7 hari ke depan)
            $start_date = $tanggal;
            $end_date = date('Y-m-d', strtotime($start_date . ' + ' . ($days - 1) . ' days'));
            
            // Call stored procedure atau query manual
            $sql = "SELECT 
                        kj.id,
                        kj.jalur_id,
                        kj.tanggal,
                        kj.kuota_total,
                        kj.kuota_terisi,
                        kj.status,
                        jp.nama_jalur,
                        jp.tingkat_kesulitan,
                        jp.harga,
                        jp.jarak,
                        jp.durasi,
                        (kj.kuota_total - kj.kuota_terisi) AS sisa_kuota,
                        ROUND((kj.kuota_terisi / kj.kuota_total) * 100, 2) AS persentase_terisi
                    FROM kuota_jalur kj
                    JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
                    WHERE kj.tanggal BETWEEN ? AND ?
                    AND jp.status = 'Buka'
                    ORDER BY kj.tanggal, jp.id";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $start_date, $end_date);
            $stmt->execute();
            $result = $stmt->get_result();
            
            // Jika data tidak lengkap, generate dulu
            if ($result->num_rows < ($days * 3)) { // 3 = jumlah jalur
                // Generate kuota untuk tanggal yang belum ada
                $current_date = $start_date;
                for ($i = 0; $i < $days; $i++) {
                    // Get all jalur
                    $jalur_query = "SELECT id FROM jalur_pendaki WHERE status = 'Buka'";
                    $jalur_result = $conn->query($jalur_query);
                    
                    while ($jalur = $jalur_result->fetch_assoc()) {
                        getOrCreateKuota($conn, $jalur['id'], $current_date);
                    }
                    
                    $current_date = date('Y-m-d', strtotime($current_date . ' + 1 day'));
                }
                
                // Re-fetch data
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            // Group data by date
            $grouped_data = [];
            while ($row = $result->fetch_assoc()) {
                $date_key = $row['tanggal'];
                
                if (!isset($grouped_data[$date_key])) {
                    $tanggal_indo = formatTanggalIndo($row['tanggal']);
                    $grouped_data[$date_key] = [
                        'tanggal' => $row['tanggal'],
                        'tanggal_indo' => $tanggal_indo,
                        'jalur' => [],
                        'total_kuota' => 0,
                        'total_terisi' => 0,
                        'total_sisa' => 0
                    ];
                }
                
                // Add color indicator
                $row['color_indicator'] = getColorIndicator($row['persentase_terisi']);
                $row['status_text'] = getStatusText($row['persentase_terisi']);
                
                $grouped_data[$date_key]['jalur'][] = $row;
                $grouped_data[$date_key]['total_kuota'] += $row['kuota_total'];
                $grouped_data[$date_key]['total_terisi'] += $row['kuota_terisi'];
                $grouped_data[$date_key]['total_sisa'] += $row['sisa_kuota'];
            }
            
            // Calculate average percentage for each date
            foreach ($grouped_data as $key => &$date_data) {
                $avg_persentase = ($date_data['total_terisi'] / $date_data['total_kuota']) * 100;
                $date_data['avg_persentase_terisi'] = round($avg_persentase, 2);
                $date_data['avg_color_indicator'] = getColorIndicator($avg_persentase);
            }
            
            $response['success'] = true;
            $response['data'] = array_values($grouped_data);
            break;
            
        case 'get_by_date':
            // Get kuota untuk tanggal spesifik (3 jalur)
            $sql = "SELECT 
                        kj.id,
                        kj.jalur_id,
                        kj.tanggal,
                        kj.kuota_total,
                        kj.kuota_terisi,
                        kj.status,
                        jp.nama_jalur,
                        jp.tingkat_kesulitan,
                        jp.harga,
                        jp.jarak,
                        jp.durasi,
                        (kj.kuota_total - kj.kuota_terisi) AS sisa_kuota,
                        ROUND((kj.kuota_terisi / kj.kuota_total) * 100, 2) AS persentase_terisi
                    FROM kuota_jalur kj
                    JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
                    WHERE kj.tanggal = ?
                    AND jp.status = 'Buka'
                    ORDER BY jp.id";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $tanggal);
            $stmt->execute();
            $result = $stmt->get_result();
            
            // Jika tidak ada data, generate dulu
            if ($result->num_rows == 0) {
                $jalur_query = "SELECT id FROM jalur_pendaki WHERE status = 'Buka'";
                $jalur_result = $conn->query($jalur_query);
                
                while ($jalur = $jalur_result->fetch_assoc()) {
                    getOrCreateKuota($conn, $jalur['id'], $tanggal);
                }
                
                // Re-fetch
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            $jalur_data = [];
            $total_kuota = 0;
            $total_terisi = 0;
            
            while ($row = $result->fetch_assoc()) {
                $row['color_indicator'] = getColorIndicator($row['persentase_terisi']);
                $row['status_text'] = getStatusText($row['persentase_terisi']);
                $jalur_data[] = $row;
                $total_kuota += $row['kuota_total'];
                $total_terisi += $row['kuota_terisi'];
            }
            
            $tanggal_indo = formatTanggalIndo($tanggal);
            
            $response['success'] = true;
            $response['data'] = [
                'tanggal' => $tanggal,
                'tanggal_indo' => $tanggal_indo,
                'jalur' => $jalur_data,
                'total_kuota' => $total_kuota,
                'total_terisi' => $total_terisi,
                'total_sisa' => $total_kuota - $total_terisi
            ];
            break;
            
        case 'get_calendar_month':
            // Get calendar data untuk satu bulan
            $tahun = $_GET['tahun'] ?? date('Y');
            $bulan = $_GET['bulan'] ?? date('n');
            
            $first_date = date('Y-m-01', strtotime("$tahun-$bulan-01"));
            $last_date = date('Y-m-t', strtotime("$tahun-$bulan-01"));
            
            $sql = "SELECT 
                        kj.tanggal,
                        SUM(kj.kuota_total) as total_kuota,
                        SUM(kj.kuota_terisi) as total_terisi,
                        ROUND(AVG((kj.kuota_terisi / kj.kuota_total) * 100), 2) as avg_persentase
                    FROM kuota_jalur kj
                    JOIN jalur_pendaki jp ON kj.jalur_id = jp.id
                    WHERE kj.tanggal BETWEEN ? AND ?
                    AND jp.status = 'Buka'
                    GROUP BY kj.tanggal
                    ORDER BY kj.tanggal";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $first_date, $last_date);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $calendar_data = [];
            while ($row = $result->fetch_assoc()) {
                $row['color_indicator'] = getColorIndicator($row['avg_persentase']);
                $row['status_text'] = getStatusText($row['avg_persentase']);
                $calendar_data[$row['tanggal']] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $calendar_data;
            break;
            
        default:
            $response['message'] = 'Invalid action';
            break;
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT);

$conn->close();
?>