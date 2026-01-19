<?php
// api/aktivitas.php - API untuk Management Aktivitas Admin
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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

// Get action parameter
 $action = $_GET['action'] ?? 'get_all';

switch ($action) {
    case 'get_all':
        get_all_activities($conn);
        break;
        
    case 'get_by_id':
        get_activity_by_id($conn);
        break;
        
    case 'get_admin_users':
        get_admin_users($conn);
        break;
        
    case 'stats':
        get_activity_stats($conn);
        break;
        
    case 'chart_data':
        get_chart_data($conn);
        break;
        
    case 'recent':
        get_recent_activities($conn);
        break;
        
    case 'export':
        export_activities($conn);
        break;
        
    case 'clear_old':
        clear_old_activities($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_activities($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $admin = isset($_GET['admin']) ? trim($_GET['admin']) : '';
        $type = isset($_GET['type']) ? trim($_GET['type']) : '';
        $module = isset($_GET['module']) ? trim($_GET['module']) : '';
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $dateFrom = isset($_GET['dateFrom']) ? trim($_GET['dateFrom']) : '';
        $dateTo = isset($_GET['dateTo']) ? trim($_GET['dateTo']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($admin)) {
            $whereConditions[] = "aa.id_admin = ?";
            $params[] = $admin;
            $types .= 'i';
        }
        
        if (!empty($type)) {
            $whereConditions[] = "aa.tipe_aktivitas = ?";
            $params[] = $type;
            $types .= 's';
        }
        
        if (!empty($module)) {
            $whereConditions[] = "aa.modul = ?";
            $params[] = $module;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $whereConditions[] = "(aa.deskripsi LIKE ? OR aa.ip_address LIKE ? OR aa.user_agent LIKE ? OR au.nama_lengkap LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 4; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($dateFrom)) {
            $whereConditions[] = "DATE(aa.created_at) >= ?";
            $params[] = $dateFrom;
            $types .= 's';
        }
        
        if (!empty($dateTo)) {
            $whereConditions[] = "DATE(aa.created_at) <= ?";
            $params[] = $dateTo;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "
            SELECT COUNT(*) as total 
            FROM aktivitas_admin aa
            LEFT JOIN admin_users au ON aa.id_admin = au.id_admin
            $whereClause
        ";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "
            SELECT 
                aa.*,
                au.nama_lengkap
            FROM aktivitas_admin aa
            LEFT JOIN admin_users au ON aa.id_admin = au.id_admin
            $whereClause
            ORDER BY aa.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activityData = [];
        while ($row = $result->fetch_assoc()) {
            $activityData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $activityData,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_records' => $totalCount,
                'items_per_page' => $limit,
                'start_item' => $startItem,
                'end_item' => $endItem
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching activity data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_activity_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID aktivitas tidak valid');
        }
        
        $stmt = $conn->prepare("
            SELECT 
                aa.*,
                au.nama_lengkap
            FROM aktivitas_admin aa
            LEFT JOIN admin_users au ON aa.id_admin = au.id_admin
            WHERE aa.id_aktivitas = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Aktivitas tidak ditemukan');
        }
        
        $activity = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $activity
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_admin_users($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT id_admin, nama_lengkap
            FROM admin_users
            WHERE aktif = 1
            ORDER BY nama_lengkap
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $adminUsers = [];
        while ($row = $result->fetch_assoc()) {
            $adminUsers[] = $row;
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $adminUsers
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching admin users',
            'error' => $e->getMessage()
        ]);
    }
}

function get_activity_stats($conn) {
    try {
        $period = isset($_GET['period']) ? (int)$_GET['period'] : 30;
        
        // Calculate date range
        $endDate = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-$period days"));
        
        // Total activities
        $totalResult = $conn->prepare("
            SELECT COUNT(*) as total 
            FROM aktivitas_admin 
            WHERE created_at BETWEEN ? AND ?
        ");
        $totalResult->bind_param("ss", $startDate, $endDate);
        $totalResult->execute();
        $totalActivities = $totalResult->get_result()->fetch_assoc()['total'];
        
        // Login activities
        $loginResult = $conn->prepare("
            SELECT COUNT(*) as total 
            FROM aktivitas_admin 
            WHERE tipe_aktivitas = 'login' AND created_at BETWEEN ? AND ?
        ");
        $loginResult->bind_param("ss", $startDate, $endDate);
        $loginResult->execute();
        $loginActivities = $loginResult->get_result()->fetch_assoc()['total'];
        
        // Login today
        $today = date('Y-m-d');
        $loginTodayResult = $conn->prepare("
            SELECT COUNT(*) as total 
            FROM aktivitas_admin 
            WHERE tipe_aktivitas = 'login' AND DATE(created_at) = ?
        ");
        $loginTodayResult->bind_param("s", $today);
        $loginTodayResult->execute();
        $loginToday = $loginTodayResult->get_result()->fetch_assoc()['total'];
        
        // Update activities
        $updateResult = $conn->prepare("
            SELECT COUNT(*) as total 
            FROM aktivitas_admin 
            WHERE tipe_aktivitas = 'update' AND created_at BETWEEN ? AND ?
        ");
        $updateResult->bind_param("ss", $startDate, $endDate);
        $updateResult->execute();
        $updateActivities = $updateResult->get_result()->fetch_assoc()['total'];
        
        // Delete activities
        $deleteResult = $conn->prepare("
            SELECT COUNT(*) as total 
            FROM aktivitas_admin 
            WHERE tipe_aktivitas = 'delete' AND created_at BETWEEN ? AND ?
        ");
        $deleteResult->bind_param("ss", $startDate, $endDate);
        $deleteResult->execute();
        $deleteActivities = $deleteResult->get_result()->fetch_assoc()['total'];
        
        // Most active admin
        $adminResult = $conn->prepare("
            SELECT 
                au.nama_lengkap,
                COUNT(*) as count
            FROM aktivitas_admin aa
            LEFT JOIN admin_users au ON aa.id_admin = au.id_admin
            WHERE aa.created_at BETWEEN ? AND ?
            GROUP BY aa.id_admin
            ORDER BY count DESC
            LIMIT 1
        ");
        $adminResult->bind_param("ss", $startDate, $endDate);
        $adminResult->execute();
        $mostActiveAdmin = $adminResult->get_result()->fetch_assoc();
        
        // Most active module
        $moduleResult = $conn->prepare("
            SELECT 
                modul,
                COUNT(*) as count
            FROM aktivitas_admin
            WHERE created_at BETWEEN ? AND ?
            GROUP BY modul
            ORDER BY count DESC
            LIMIT 1
        ");
        $moduleResult->bind_param("ss", $startDate, $endDate);
        $moduleResult->execute();
        $mostActiveModule = $moduleResult->get_result()->fetch_assoc();
        
        // Busiest hour
        $hourResult = $conn->prepare("
            SELECT 
                HOUR(created_at) as hour,
                COUNT(*) as count
            FROM aktivitas_admin
            WHERE created_at BETWEEN ? AND ?
            GROUP BY HOUR(created_at)
            ORDER BY count DESC
            LIMIT 1
        ");
        $hourResult->bind_param("ss", $startDate, $endDate);
        $hourResult->execute();
        $busiestHour = $hourResult->get_result()->fetch_assoc();
        
        // Average activities per day
        $avgActivities = $period > 0 ? round($totalActivities / $period, 1) : 0;
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_aktivitas' => (int)$totalActivities,
                'login_aktivitas' => (int)$loginActivities,
                'login_hari_ini' => (int)$loginToday,
                'update_aktivitas' => (int)$updateActivities,
                'delete_aktivitas' => (int)$deleteActivities
            ],
            'summary' => [
                'most_active_admin' => $mostActiveAdmin ? $mostActiveAdmin['nama_lengkap'] : '-',
                'most_active_module' => $mostActiveModule ? get_module_text($mostActiveModule['modul']) : '-',
                'busiest_hour' => $busiestHour ? $busiestHour['hour'] . ':00' : '-',
                'avg_activities' => $avgActivities
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching activity stats',
            'error' => $e->getMessage()
        ]);
    }
}

function get_chart_data($conn) {
    try {
        $period = isset($_GET['period']) ? (int)$_GET['period'] : 30;
        
        // Calculate date range
        $endDate = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-$period days"));
        
        // Get daily activity counts by type
        $stmt = $conn->prepare("
            SELECT 
                DATE(created_at) as date,
                SUM(CASE WHEN tipe_aktivitas = 'login' THEN 1 ELSE 0 END) as login_count,
                SUM(CASE WHEN tipe_aktivitas = 'create' THEN 1 ELSE 0 END) as create_count,
                SUM(CASE WHEN tipe_aktivitas = 'update' THEN 1 ELSE 0 END) as update_count,
                SUM(CASE WHEN tipe_aktivitas = 'delete' THEN 1 ELSE 0 END) as delete_count
            FROM aktivitas_admin
            WHERE created_at BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $labels = [];
        $loginData = [];
        $createData = [];
        $updateData = [];
        $deleteData = [];
        
        while ($row = $result->fetch_assoc()) {
            $date = new DateTime($row['date']);
            $labels[] = $date->format('d M');
            $loginData[] = (int)$row['login_count'];
            $createData[] = (int)$row['create_count'];
            $updateData[] = (int)$row['update_count'];
            $deleteData[] = (int)$row['delete_count'];
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'labels' => $labels,
            'login_data' => $loginData,
            'create_data' => $createData,
            'update_data' => $updateData,
            'delete_data' => $deleteData
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching chart data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_recent_activities($conn) {
    try {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
        
        $stmt = $conn->prepare("
            SELECT 
                aa.*,
                au.nama_lengkap
            FROM aktivitas_admin aa
            LEFT JOIN admin_users au ON aa.id_admin = au.id_admin
            ORDER BY aa.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activities = [];
        while ($row = $result->fetch_assoc()) {
            $activities[] = $row;
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $activities
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching recent activities',
            'error' => $e->getMessage()
        ]);
    }
}

function export_activities($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $admin = isset($_GET['admin']) ? trim($_GET['admin']) : '';
        $type = isset($_GET['type']) ? trim($_GET['type']) : '';
        $module = isset($_GET['module']) ? trim($_GET['module']) : '';
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $dateFrom = isset($_GET['dateFrom']) ? trim($_GET['dateFrom']) : '';
        $dateTo = isset($_GET['dateTo']) ? trim($_GET['dateTo']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($admin)) {
            $whereConditions[] = "aa.id_admin = ?";
            $params[] = $admin;
            $types .= 'i';
        }
        
        if (!empty($type)) {
            $whereConditions[] = "aa.tipe_aktivitas = ?";
            $params[] = $type;
            $types .= 's';
        }
        
        if (!empty($module)) {
            $whereConditions[] = "aa.modul = ?";
            $params[] = $module;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $whereConditions[] = "(aa.deskripsi LIKE ? OR aa.ip_address LIKE ? OR aa.user_agent LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 3; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($dateFrom)) {
            $whereConditions[] = "DATE(aa.created_at) >= ?";
            $params[] = $dateFrom;
            $types .= 's';
        }
        
        if (!empty($dateTo)) {
            $whereConditions[] = "DATE(aa.created_at) <= ?";
            $params[] = $dateTo;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "
            SELECT 
                aa.id_aktivitas,
                aa.tipe_aktivitas,
                aa.modul,
                aa.deskripsi,
                aa.ip_address,
                aa.created_at,
                au.nama_lengkap
            FROM aktivitas_admin aa
            LEFT JOIN admin_users au ON aa.id_admin = au.id_admin
            $whereClause
            ORDER BY aa.created_at DESC
        ";
        
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'ID' => $row['id_aktivitas'],
                'Tanggal' => date('d/m/Y H:i:s', strtotime($row['created_at'])),
                'Admin' => $row['nama_lengkap'] ?? '-',
                'Tipe' => get_activity_type_text($row['tipe_aktivitas']),
                'Modul' => get_module_text($row['modul']),
                'Deskripsi' => $row['deskripsi'],
                'IP Address' => $row['ip_address'] ?? '-'
            ];
        }
        
        $stmt->close();
        
        // Generate export based on format
        switch ($format) {
            case 'csv':
                export_csv($data);
                break;
            case 'pdf':
                export_pdf($data);
                break;
            case 'excel':
            default:
                export_excel($data);
                break;
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function clear_old_activities($conn) {
    try {
        // Delete activities older than 6 months
        $sixMonthsAgo = date('Y-m-d', strtotime("-6 months"));
        
        $stmt = $conn->prepare("
            DELETE FROM aktivitas_admin 
            WHERE created_at < ?
        ");
        $stmt->bind_param("s", $sixMonthsAgo);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus log lama');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Log lama berhasil dihapus',
            'deleted' => $deletedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

// Export functions
function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="aktivitas_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="7" style="background:#4CAF50;color:white;font-size:16px;">LOG AKTIVITAS BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>ID</th><th>Tanggal</th><th>Admin</th><th>Tipe</th><th>Modul</th><th>Deskripsi</th><th>IP Address</th></tr>';
    
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
    exit();
}

function export_csv($data) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="aktivitas_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Tanggal', 'Admin', 'Tipe', 'Modul', 'Deskripsi', 'IP Address']);
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

function export_pdf($data) {
    // For simplicity, return as HTML that can be printed as PDF
    // In production, use a library like TCPDF or MPDF
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="aktivitas_bogorior.pdf"');
    
    $html = '
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            h1 { color: #333; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #4CAF50; color: white; padding: 10px; text-align: left; }
            td { padding: 8px; border: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f2f2f2; }
        </style>
    </head>
    <body>
        <h1>LOG AKTIVITAS BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>ID</th><th>Tanggal</th><th>Admin</th><th>Tipe</th>
                <th>Modul</th><th>Deskripsi</th><th>IP Address</th>
            </tr>';
    
    foreach ($data as $row) {
        $html .= '<tr>';
        foreach ($row as $cell) {
            $html .= '<td>' . htmlspecialchars($cell) . '</td>';
        }
        $html .= '</tr>';
    }
    
    $html .= '</table></body></html>';
    
    echo $html;
    exit();
}

// Helper functions
function get_activity_type_text($type) {
    $typeMap = [
        'login' => 'Login',
        'logout' => 'Logout',
        'create' => 'Create',
        'update' => 'Update',
        'delete' => 'Delete',
        'export' => 'Export',
        'import' => 'Import',
        'backup' => 'Backup'
    ];
    return $typeMap[$type] ?? $type;
}

function get_module_text($module) {
    $moduleMap = [
        'pelanggan' => 'Pelanggan',
        'konsultasi' => 'Konsultasi',
        'project' => 'Project',
        'artikel' => 'Artikel',
        'testimoni' => 'Testimoni',
        'paket' => 'Paket Layanan',
        'team' => 'Team',
        'area' => 'Area Layanan',
        'faq' => 'FAQ',
        'halaman' => 'Halaman',
        'pengaturan' => 'Pengaturan',
        'profile' => 'Profile',
        'admin' => 'Admin Users'
    ];
    return $moduleMap[$module] ?? $module;
}

 $conn->close();
?>