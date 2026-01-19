<?php
// api/dashboard.php - API untuk Dashboard Data
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/Database.php';

try {
    $conn = Database::connect();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed',
        'error' => $e->getMessage()
    ]);
    exit();
}

$action = $_GET['action'] ?? 'get_stats';

switch ($action) {
    case 'get_stats':
        get_dashboard_stats($conn);
        break;
        
    case 'get_activities':
        get_recent_activities($conn);
        break;
        
    case 'get_notifications':
        get_notifications($conn);
        break;
        
    case 'get_chart_data':
        get_chart_data($conn);
        break;
        
    case 'ping':
        echo json_encode([
            'success' => true,
            'message' => 'Dashboard API is running',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_dashboard_stats($conn) {
    try {
        // Total Pelanggan
        $total_pelanggan = $conn->query("SELECT COUNT(*) as total FROM pelanggan")->fetch_assoc()['total'];
        
        // Konsultasi baru hari ini
        $konsultasi_baru = $conn->query("
            SELECT COUNT(*) as total 
            FROM konsultasi 
            WHERE DATE(tanggal_konsultasi) = CURDATE() 
            AND status_konsultasi = 'baru'
        ")->fetch_assoc()['total'];
        
        // Project aktif
        $project_aktif = $conn->query("
            SELECT COUNT(*) as total 
            FROM project 
            WHERE status_project IN ('desain', 'produksi', 'pemasangan')
        ")->fetch_assoc()['total'];
        
        // Total Revenue
        $revenue_result = $conn->query("
            SELECT COALESCE(SUM(budget_project), 0) as total 
            FROM project 
            WHERE status_project = 'selesai' 
            AND YEAR(tanggal_selesai) = YEAR(CURDATE())
        ");
        $total_revenue = $revenue_result->fetch_assoc()['total'];
        
        // Pelanggan berdasarkan status
        $pelanggan_prospek = $conn->query("SELECT COUNT(*) as total FROM pelanggan WHERE status_pelanggan = 'prospek'")->fetch_assoc()['total'];
        $pelanggan_klien = $conn->query("SELECT COUNT(*) as total FROM pelanggan WHERE status_pelanggan = 'klien'")->fetch_assoc()['total'];
        $pelanggan_selesai = $conn->query("SELECT COUNT(*) as total FROM pelanggan WHERE status_pelanggan = 'selesai'")->fetch_assoc()['total'];
        
        // Konsultasi terjadwalkan hari ini
        $today_konsultasi = $conn->query("
            SELECT COUNT(*) as total 
            FROM konsultasi 
            WHERE DATE(jadwal_survey) = CURDATE() 
            AND status_konsultasi = 'dijadwalkan'
        ")->fetch_assoc()['total'];
        
        // Survey hari ini
        $today_survey = $conn->query("
            SELECT COUNT(*) as total 
            FROM konsultasi 
            WHERE DATE(jadwal_survey) = CURDATE()
        ")->fetch_assoc()['total'];
        
        // Pesan baru hari ini
        $today_messages = $conn->query("
            SELECT COUNT(*) as total 
            FROM pesan_kontak 
            WHERE DATE(created_at) = CURDATE() 
            AND status_pesan = 'baru'
        ")->fetch_assoc()['total'];
        
        // Testimoni baru hari ini
        $today_testimoni = $conn->query("
            SELECT COUNT(*) as total 
            FROM testimoni 
            WHERE DATE(created_at) = CURDATE() 
            AND status_testimoni = 'pending'
        ")->fetch_assoc()['total'];
        
        // Total artikel publish
        $total_artikel = $conn->query("SELECT COUNT(*) as total FROM artikel WHERE status_artikel = 'publish'")->fetch_assoc()['total'];
        $artikel_publish = $total_artikel;
        
        // Total testimoni
        $total_testimoni = $conn->query("SELECT COUNT(*) as total FROM testimoni WHERE status_testimoni = 'approved'")->fetch_assoc()['total'];
        $testimoni_featured = $conn->query("SELECT COUNT(*) as total FROM testimoni WHERE featured = 1")->fetch_assoc()['total'];
        
        // Total paket
        $total_paket = $conn->query("SELECT COUNT(*) as total FROM paket_layanan")->fetch_assoc()['total'];
        $paket_aktif = $conn->query("SELECT COUNT(*) as total FROM paket_layanan WHERE aktif = 1")->fetch_assoc()['total'];
        
        // Total subscriber aktif
        $total_subscriber = $conn->query("SELECT COUNT(*) as total FROM subscriber WHERE status = 'aktif'")->fetch_assoc()['total'];
        $subscriber_aktif = $total_subscriber;
        
        // Project terbaru untuk progress
        $latest_projects = $conn->query("
            SELECT p.*, pl.nama_lengkap as nama_pelanggan
            FROM project p
            LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
            WHERE p.status_project NOT IN ('selesai', 'garansi')
            ORDER BY p.created_at DESC 
            LIMIT 3
        ");
        
        $projects_data = [];
        while ($project = $latest_projects->fetch_assoc()) {
            $progress = get_project_progress($project['status_project']);
            $projects_data[] = [
                'kode_project' => $project['kode_project'],
                'nama_project' => $project['nama_project'],
                'nama_pelanggan' => $project['nama_pelanggan'],
                'progress' => $progress,
                'status' => $project['status_project']
            ];
        }
        
        // Jika tidak ada project aktif, berikan contoh project
        if (empty($projects_data)) {
            $projects_data = [
                [
                    'kode_project' => 'KS2024-0001',
                    'nama_project' => 'Kitchen Set Modern Minimalist',
                    'nama_pelanggan' => 'Budi Santoso',
                    'progress' => 60,
                    'status' => 'produksi'
                ],
                [
                    'kode_project' => 'KS2024-0002',
                    'nama_project' => 'Renovasi Dapur Lengkap',
                    'nama_pelanggan' => 'Rudi Hartono',
                    'progress' => 80,
                    'status' => 'pemasangan'
                ],
                [
                    'kode_project' => 'KS2024-0003',
                    'nama_project' => 'Kitchen Set Premium Luxury',
                    'nama_pelanggan' => 'Linda Wijaya',
                    'progress' => 100,
                    'status' => 'selesai'
                ]
            ];
        }
        
        // Sumber pelanggan
        $customer_sources = $conn->query("
            SELECT sumber, COUNT(*) as total 
            FROM pelanggan 
            WHERE sumber IS NOT NULL AND sumber != ''
            GROUP BY sumber 
            ORDER BY total DESC
        ");
        
        $sources_data = [];
        while ($source = $customer_sources->fetch_assoc()) {
            $sources_data[] = [
                'sumber' => $source['sumber'],
                'total' => $source['total']
            ];
        }
        
        // Jika tidak ada data sumber, berikan contoh
        if (empty($sources_data)) {
            $sources_data = [
                ['sumber' => 'website', 'total' => 10],
                ['sumber' => 'instagram', 'total' => 8],
                ['sumber' => 'facebook', 'total' => 4],
                ['sumber' => 'referensi', 'total' => 2],
                ['sumber' => 'tiktok', 'total' => 1]
            ];
        }
        
        // Project status breakdown
        $project_desain = $conn->query("SELECT COUNT(*) as total FROM project WHERE status_project = 'desain'")->fetch_assoc()['total'];
        $project_produksi = $conn->query("SELECT COUNT(*) as total FROM project WHERE status_project = 'produksi'")->fetch_assoc()['total'];
        $project_pemasangan = $conn->query("SELECT COUNT(*) as total FROM project WHERE status_project = 'pemasangan'")->fetch_assoc()['total'];
        $project_selesai = $conn->query("SELECT COUNT(*) as total FROM project WHERE status_project = 'selesai'")->fetch_assoc()['total'];
        
        echo json_encode([
            'success' => true,
            'data' => [
                'quick_stats' => [
                    'total_pelanggan' => (int)$total_pelanggan,
                    'konsultasi_baru' => (int)$konsultasi_baru,
                    'project_aktif' => (int)$project_aktif,
                    'total_revenue' => (float)$total_revenue,
                    'revenue_formatted' => 'Rp ' . number_format($total_revenue, 0, ',', '.')
                ],
                'pelanggan_stats' => [
                    'prospek' => (int)$pelanggan_prospek,
                    'klien' => (int)$pelanggan_klien,
                    'selesai' => (int)$pelanggan_selesai
                ],
                'today_stats' => [
                    'konsultasi' => (int)$today_konsultasi,
                    'survey' => (int)$today_survey,
                    'messages' => (int)$today_messages,
                    'testimoni' => (int)$today_testimoni
                ],
                'content_stats' => [
                    'total_artikel' => (int)$total_artikel,
                    'artikel_publish' => (int)$artikel_publish,
                    'total_testimoni' => (int)$total_testimoni,
                    'testimoni_featured' => (int)$testimoni_featured,
                    'total_paket' => (int)$total_paket,
                    'paket_aktif' => (int)$paket_aktif,
                    'total_subscriber' => (int)$total_subscriber,
                    'subscriber_aktif' => (int)$subscriber_aktif
                ],
                'projects' => $projects_data,
                'sources' => $sources_data,
                'project_status' => [
                    'desain' => (int)$project_desain,
                    'produksi' => (int)$project_produksi,
                    'pemasangan' => (int)$project_pemasangan,
                    'selesai' => (int)$project_selesai
                ]
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting dashboard stats',
            'error' => $e->getMessage()
        ]);
    }
}

function get_recent_activities($conn) {
    $limit = $_GET['limit'] ?? 5;
    
    try {
        $stmt = $conn->prepare("
            SELECT a.*, u.nama_lengkap, u.username 
            FROM aktivitas_admin a
            LEFT JOIN admin_users u ON a.id_admin = u.id_admin
            ORDER BY a.created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activities = [];
        while ($row = $result->fetch_assoc()) {
            $activities[] = [
                'id_aktivitas' => $row['id_aktivitas'],
                'admin_name' => $row['nama_lengkap'] ?? 'System',
                'username' => $row['username'] ?? 'system',
                'tipe_aktivitas' => $row['tipe_aktivitas'],
                'modul' => $row['modul'],
                'deskripsi' => $row['deskripsi'],
                'created_at' => $row['created_at'],
                'time_ago' => time_ago($row['created_at']),
                'ip_address' => $row['ip_address']
            ];
        }
        
        // Jika tidak ada aktivitas, berikan contoh data
        if (empty($activities)) {
            $activities = [
                [
                    'admin_name' => 'Administrator',
                    'tipe_aktivitas' => 'login',
                    'modul' => 'Dashboard',
                    'deskripsi' => 'Admin berhasil login ke sistem',
                    'time_ago' => '1 jam yang lalu'
                ],
                [
                    'admin_name' => 'Desainer',
                    'tipe_aktivitas' => 'update',
                    'modul' => 'Project',
                    'deskripsi' => 'Update status project KS2024-0001',
                    'time_ago' => '2 jam yang lalu'
                ],
                [
                    'admin_name' => 'Marketing',
                    'tipe_aktivitas' => 'create',
                    'modul' => 'Artikel',
                    'deskripsi' => 'Membuat artikel baru "Tips Memilih Kitchen Set"',
                    'time_ago' => '3 jam yang lalu'
                ]
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $activities
        ]);
        
        $stmt->close();
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting activities',
            'error' => $e->getMessage()
        ]);
    }
}

function get_notifications($conn) {
    try {
        // Get notifications from notifikasi_admin table
        $stmt = $conn->prepare("
            SELECT n.*, u.nama_lengkap as admin_name
            FROM notifikasi_admin n
            LEFT JOIN admin_users u ON n.id_admin = u.id_admin
            WHERE n.dibaca = 0
            ORDER BY n.created_at DESC
            LIMIT 5
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = [
                'id_notifikasi' => $row['id_notifikasi'],
                'tipe_notifikasi' => $row['tipe_notifikasi'],
                'judul' => $row['judul'],
                'pesan' => $row['pesan'],
                'link' => $row['link'],
                'admin_name' => $row['admin_name'],
                'created_at' => $row['created_at'],
                'time_ago' => time_ago($row['created_at'])
            ];
        }
        
        // Jika tidak ada notifikasi, berikan contoh data
        if (empty($notifications)) {
            $notifications = [
                [
                    'id_notifikasi' => 1,
                    'tipe_notifikasi' => 'info',
                    'judul' => 'New Customer',
                    'pesan' => 'Ahmad Rizki just registered as a new customer',
                    'link' => 'admin/pelanggan.html',
                    'admin_name' => 'System',
                    'time_ago' => '10 menit yang lalu'
                ],
                [
                    'id_notifikasi' => 2,
                    'tipe_notifikasi' => 'warning',
                    'judul' => 'Project Update',
                    'pesan' => 'Project #KS2024-0001 has been updated to "In Progress"',
                    'link' => 'admin/project.html?id=1',
                    'admin_name' => 'System',
                    'time_ago' => '1 jam yang lalu'
                ],
                [
                    'id_notifikasi' => 3,
                    'tipe_notifikasi' => 'warning',
                    'judul' => 'System Maintenance',
                    'pesan' => 'Scheduled maintenance will occur tonight at 2 AM',
                    'link' => null,
                    'admin_name' => 'System',
                    'time_ago' => '3 jam yang lalu'
                ]
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $notifications
        ]);
        
        $stmt->close();
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting notifications',
            'error' => $e->getMessage()
        ]);
    }
}

function get_chart_data($conn) {
    $type = $_GET['type'] ?? 'revenue';
    $period = $_GET['period'] ?? '30days';
    
    try {
        $data = [];
        
        if ($type === 'revenue') {
            // Data revenue per bulan (12 bulan terakhir)
            $query = "
                SELECT 
                    DATE_FORMAT(tanggal_selesai, '%Y-%m') as month,
                    COALESCE(SUM(budget_project), 0) as revenue
                FROM project
                WHERE status_project = 'selesai'
                AND tanggal_selesai >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(tanggal_selesai, '%Y-%m')
                ORDER BY month
            ";
            
            $result = $conn->query($query);
            
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'month' => date('M Y', strtotime($row['month'] . '-01')),
                        'revenue' => (float)$row['revenue']
                    ];
                }
            } else {
                // Generate dummy data jika tidak ada data revenue
                $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                $currentYear = date('Y');
                
                foreach ($months as $index => $month) {
                    $data[] = [
                        'month' => $month . ' ' . $currentYear,
                        'revenue' => rand(10000000, 50000000)
                    ];
                }
            }
        } elseif ($type === 'project_status') {
            // Data project per status
            $result = $conn->query("
                SELECT status_project, COUNT(*) as count
                FROM project
                WHERE status_project IS NOT NULL
                GROUP BY status_project
            ");
            
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'status' => $row['status_project'],
                        'count' => (int)$row['count']
                    ];
                }
            } else {
                // Dummy data jika tidak ada project
                $data = [
                    ['status' => 'desain', 'count' => 2],
                    ['status' => 'produksi', 'count' => 3],
                    ['status' => 'pemasangan', 'count' => 2],
                    ['status' => 'selesai', 'count' => 3]
                ];
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting chart data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_project_progress($status) {
    $progress_map = [
        'desain' => 25,
        'approval_desain' => 40,
        'produksi' => 60,
        'pemasangan' => 80,
        'finishing' => 90,
        'selesai' => 100,
        'garansi' => 100
    ];
    
    return $progress_map[$status] ?? 0;
}

function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'baru saja';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' menit yang lalu';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' jam yang lalu';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' hari yang lalu';
    } else {
        return date('d M Y', $time);
    }
}

$conn->close();
?>