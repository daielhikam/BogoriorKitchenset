<?php
// api/pelanggan.php - API untuk Management Pelanggan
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
        get_all_pelanggan($conn);
        break;
        
    case 'get_by_id':
        get_pelanggan_by_id($conn);
        break;
        
    case 'create':
        create_pelanggan($conn);
        break;
        
    case 'update':
        update_pelanggan($conn);
        break;
        
    case 'delete':
        delete_pelanggan($conn);
        break;
        
    case 'bulk_delete':
        bulk_delete_pelanggan($conn);
        break;
        
    case 'bulk_update_status':
        bulk_update_status($conn);
        break;
        
    case 'stats':
        get_pelanggan_stats($conn);
        break;
        
    case 'activities':
        get_recent_activities($conn);
        break;
        
    case 'chart_data':
        get_chart_data($conn);
        break;
        
    case 'export':
        export_pelanggan($conn);
        break;
        
    case 'export_report':
        export_report($conn);
        break;
        
    case 'import':
        import_pelanggan($conn);
        break;

        case 'get_all_simple':
    get_all_pelanggan_simple($conn);
    break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_pelanggan($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $sumber = isset($_GET['sumber']) ? trim($_GET['sumber']) : '';
        $dateFrom = isset($_GET['dateFrom']) ? trim($_GET['dateFrom']) : '';
        $dateTo = isset($_GET['dateTo']) ? trim($_GET['dateTo']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_lengkap LIKE ? OR no_whatsapp LIKE ? OR email LIKE ? OR alamat LIKE ? OR catatan LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 5; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status_pelanggan = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($sumber)) {
            $whereConditions[] = "sumber = ?";
            $params[] = $sumber;
            $types .= 's';
        }
        
        if (!empty($dateFrom)) {
            $whereConditions[] = "DATE(tanggal_daftar) >= ?";
            $params[] = $dateFrom;
            $types .= 's';
        }
        
        if (!empty($dateTo)) {
            $whereConditions[] = "DATE(tanggal_daftar) <= ?";
            $params[] = $dateTo;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM pelanggan $whereClause";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "SELECT * FROM pelanggan $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $pelangganData = [];
        while ($row = $result->fetch_assoc()) {
            $pelangganData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $pelangganData,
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
            'message' => 'Error fetching pelanggan data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_all_pelanggan_simple($conn) {
    try {
        $query = "SELECT id_pelanggan, nama_lengkap, no_whatsapp FROM pelanggan ORDER BY nama_lengkap ASC";
        $result = $conn->query($query);
        
        $pelangganData = [];
        while ($row = $result->fetch_assoc()) {
            $pelangganData[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $pelangganData
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching pelanggan data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_pelanggan_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID pelanggan tidak valid');
        }
        
        $stmt = $conn->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Pelanggan tidak ditemukan');
        }
        
        $pelanggan = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $pelanggan
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_pelanggan($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_lengkap', 'no_whatsapp', 'status_pelanggan', 'sumber'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Prepare data
        $nama_lengkap = trim($input['nama_lengkap']);
        $no_whatsapp = trim($input['no_whatsapp']);
        $email = isset($input['email']) ? trim($input['email']) : null;
        $alamat = isset($input['alamat']) ? trim($input['alamat']) : null;
        $status_pelanggan = trim($input['status_pelanggan']);
        $sumber = trim($input['sumber']);
        $catatan = isset($input['catatan']) ? trim($input['catatan']) : null;
        
        // Validate WhatsApp number
        $clean_whatsapp = preg_replace('/[^0-9]/', '', $no_whatsapp);
        if (strlen($clean_whatsapp) < 10 || strlen($clean_whatsapp) > 15) {
            throw new Exception('Nomor WhatsApp tidak valid');
        }
        
        // Validate email if provided
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO pelanggan (
                nama_lengkap, no_whatsapp, email, alamat, 
                status_pelanggan, sumber, catatan
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "sssssss", 
            $nama_lengkap, $clean_whatsapp, $email, $alamat,
            $status_pelanggan, $sumber, $catatan
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan data pelanggan');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'create', 'Pelanggan', "Tambah pelanggan baru: $nama_lengkap");
        
        echo json_encode([
            'success' => true,
            'message' => 'Pelanggan berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_pelanggan($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID pelanggan tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_lengkap', 'no_whatsapp', 'status_pelanggan', 'sumber'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('Pelanggan tidak ditemukan');
        }
        
        // Prepare data
        $nama_lengkap = trim($input['nama_lengkap']);
        $no_whatsapp = trim($input['no_whatsapp']);
        $email = isset($input['email']) ? trim($input['email']) : null;
        $alamat = isset($input['alamat']) ? trim($input['alamat']) : null;
        $status_pelanggan = trim($input['status_pelanggan']);
        $sumber = trim($input['sumber']);
        $catatan = isset($input['catatan']) ? trim($input['catatan']) : null;
        
        // Validate WhatsApp number
        $clean_whatsapp = preg_replace('/[^0-9]/', '', $no_whatsapp);
        if (strlen($clean_whatsapp) < 10 || strlen($clean_whatsapp) > 15) {
            throw new Exception('Nomor WhatsApp tidak valid');
        }
        
        // Validate email if provided
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE pelanggan SET
                nama_lengkap = ?, no_whatsapp = ?, email = ?, alamat = ?,
                status_pelanggan = ?, sumber = ?, catatan = ?
            WHERE id_pelanggan = ?
        ");
        
        $stmt->bind_param(
            "sssssssi", 
            $nama_lengkap, $clean_whatsapp, $email, $alamat,
            $status_pelanggan, $sumber, $catatan, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data pelanggan');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Pelanggan', "Update data pelanggan: $nama_lengkap");
        
        echo json_encode([
            'success' => true,
            'message' => 'Pelanggan berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function delete_pelanggan($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID pelanggan tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT nama_lengkap FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Pelanggan tidak ditemukan');
        }
        
        $pelanggan = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus pelanggan');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Pelanggan', "Hapus pelanggan: {$pelanggan['nama_lengkap']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Pelanggan berhasil dihapus'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_delete_pelanggan($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dihapus');
        }
        
        // Get names for logging
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT GROUP_CONCAT(nama_lengkap) as names FROM pelanggan WHERE id_pelanggan IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        $names = $result->fetch_assoc()['names'] ?? '';
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM pelanggan WHERE id_pelanggan IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus data pelanggan');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Pelanggan', "Hapus $deletedCount pelanggan secara massal: $names");
        
        echo json_encode([
            'success' => true,
            'message' => "$deletedCount pelanggan berhasil dihapus",
            'deleted' => $deletedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_update_status($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk diupdate');
        }
        
        if (!isset($input['status_pelanggan']) || empty($input['status_pelanggan'])) {
            throw new Exception('Status harus diisi');
        }
        
        $ids = array_map('intval', $input['ids']);
        $status = trim($input['status_pelanggan']);
        
        // Validate status
        $validStatuses = ['prospek', 'klien', 'selesai'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception('Status tidak valid');
        }
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE pelanggan SET status_pelanggan = ? WHERE id_pelanggan IN ($placeholders)");
        
        $params = array_merge([$status], $ids);
        $stmt->bind_param(str_repeat('s', 1) . str_repeat('i', count($ids)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate status pelanggan');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Get status text for logging
        $statusText = get_status_text($status);
        
        // Log activity
        log_activity($conn, 'update', 'Pelanggan', "Update status $updatedCount pelanggan ke: $statusText");
        
        echo json_encode([
            'success' => true,
            'message' => "Status $updatedCount pelanggan berhasil diupdate ke $statusText",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_pelanggan_stats($conn) {
    try {
        // Total pelanggan
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM pelanggan");
        $totalPelanggan = $totalResult->fetch_assoc()['total'];
        
        // New prospects this month
        $prospekResult = $conn->query("
            SELECT COUNT(*) as total 
            FROM pelanggan 
            WHERE status_pelanggan = 'prospek' 
            AND MONTH(tanggal_daftar) = MONTH(CURDATE()) 
            AND YEAR(tanggal_daftar) = YEAR(CURDATE())
        ");
        $newProspects = $prospekResult->fetch_assoc()['total'];
        
        // Active clients
        $klienResult = $conn->query("SELECT COUNT(*) as total FROM pelanggan WHERE status_pelanggan = 'klien'");
        $activeClients = $klienResult->fetch_assoc()['total'];
        
        // Growth rate (month over month)
        $growthResult = $conn->query("
            SELECT 
                COUNT(CASE WHEN MONTH(tanggal_daftar) = MONTH(CURDATE()) THEN 1 END) as current_month,
                COUNT(CASE WHEN MONTH(tanggal_daftar) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) THEN 1 END) as last_month
            FROM pelanggan
            WHERE YEAR(tanggal_daftar) = YEAR(CURDATE())
        ");
        $growthData = $growthResult->fetch_assoc();
        
        $currentMonth = $growthData['current_month'] ?: 0;
        $lastMonth = $growthData['last_month'] ?: 0;
        
        $growthRate = 0;
        if ($lastMonth > 0) {
            $growthRate = round((($currentMonth - $lastMonth) / $lastMonth) * 100, 1);
        } elseif ($currentMonth > 0) {
            $growthRate = 100;
        }
        
        // Calculate percentage changes (simulated for now)
        $prospekChange = rand(5, 20);
        $klienChange = rand(2, 15);
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_pelanggan' => (int)$totalPelanggan,
                'prospek_baru' => (int)$newProspects,
                'prospek_change' => $prospekChange,
                'klien_aktif' => (int)$activeClients,
                'klien_change' => $klienChange,
                'growth_rate' => $growthRate
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching stats',
            'error' => $e->getMessage()
        ]);
    }
}

function get_recent_activities($conn) {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
    
    try {
        // In real implementation, get from aktivitas_admin table
        // For now, return simulated data
        $activities = [
            [
                'tipe_aktivitas' => 'create',
                'deskripsi' => 'Tambah pelanggan baru: Ahmad Rizki',
                'time_ago' => '10 menit yang lalu'
            ],
            [
                'tipe_aktivitas' => 'update',
                'deskripsi' => 'Update status Budi Santoso menjadi Klien',
                'time_ago' => '1 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'create',
                'deskripsi' => 'Tambah pelanggan baru: Sari Dewi',
                'time_ago' => '2 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'delete',
                'deskripsi' => 'Hapus data pelanggan yang tidak valid',
                'time_ago' => '3 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'export',
                'deskripsi' => 'Export data pelanggan ke Excel',
                'time_ago' => '1 hari yang lalu'
            ]
        ];
        
        echo json_encode([
            'success' => true,
            'activities' => array_slice($activities, 0, $limit)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching activities',
            'error' => $e->getMessage()
        ]);
    }
}

function get_chart_data($conn) {
    try {
        // Customer status distribution
        $statusResult = $conn->query("
            SELECT status_pelanggan as status, COUNT(*) as count
            FROM pelanggan
            WHERE status_pelanggan IS NOT NULL
            GROUP BY status_pelanggan
        ");
        
        $customerData = [];
        while ($row = $statusResult->fetch_assoc()) {
            $customerData[] = $row;
        }
        
        // Customer sources distribution
        $sourceResult = $conn->query("
            SELECT sumber, COUNT(*) as count
            FROM pelanggan
            WHERE sumber IS NOT NULL
            GROUP BY sumber
            ORDER BY count DESC
        ");
        
        $sourceData = [];
        while ($row = $sourceResult->fetch_assoc()) {
            $sourceData[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'customer_data' => $customerData,
            'source_data' => $sourceData
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching chart data',
            'error' => $e->getMessage()
        ]);
    }
}

function export_pelanggan($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $sumber = isset($_GET['sumber']) ? trim($_GET['sumber']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_lengkap LIKE ? OR no_whatsapp LIKE ? OR email LIKE ? OR alamat LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 4; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status_pelanggan = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($sumber)) {
            $whereConditions[] = "sumber = ?";
            $params[] = $sumber;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "SELECT * FROM pelanggan $whereClause ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'Nama Lengkap' => $row['nama_lengkap'],
                'WhatsApp' => $row['no_whatsapp'],
                'Email' => $row['email'] ?? '-',
                'Alamat' => $row['alamat'] ?? '-',
                'Status' => get_status_text($row['status_pelanggan']),
                'Sumber' => get_source_text($row['sumber']),
                'Catatan' => $row['catatan'] ?? '-',
                'Tanggal Daftar' => date('d/m/Y', strtotime($row['tanggal_daftar']))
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
        
        // Log activity
        log_activity($conn, 'export', 'Pelanggan', "Export data pelanggan ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="pelanggan_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="8" style="background:#4CAF50;color:white;font-size:16px;">DATA PELANGGAN BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>Nama Lengkap</th><th>WhatsApp</th><th>Email</th><th>Alamat</th><th>Status</th><th>Sumber</th><th>Catatan</th><th>Tanggal Daftar</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="pelanggan_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Nama Lengkap', 'WhatsApp', 'Email', 'Alamat', 'Status', 'Sumber', 'Catatan', 'Tanggal Daftar']);
    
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
    header('Content-Disposition: attachment; filename="pelanggan_bogorior.pdf"');
    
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
        <h1>DATA PELANGGAN BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>Nama Lengkap</th><th>WhatsApp</th><th>Email</th><th>Alamat</th>
                <th>Status</th><th>Sumber</th><th>Catatan</th><th>Tanggal Daftar</th>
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

function export_report($conn) {
    try {
        // Get comprehensive report data
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM pelanggan");
        $totalPelanggan = $totalResult->fetch_assoc()['total'];
        
        $statusResult = $conn->query("
            SELECT status_pelanggan, COUNT(*) as count
            FROM pelanggan
            GROUP BY status_pelanggan
            ORDER BY FIELD(status_pelanggan, 'prospek', 'klien', 'selesai')
        ");
        
        $statusData = [];
        while ($row = $statusResult->fetch_assoc()) {
            $statusData[] = $row;
        }
        
        $sourceResult = $conn->query("
            SELECT sumber, COUNT(*) as count
            FROM pelanggan
            WHERE sumber IS NOT NULL
            GROUP BY sumber
            ORDER BY count DESC
        ");
        
        $sourceData = [];
        while ($row = $sourceResult->fetch_assoc()) {
            $sourceData[] = $row;
        }
        
        $monthlyResult = $conn->query("
            SELECT 
                DATE_FORMAT(tanggal_daftar, '%Y-%m') as month,
                COUNT(*) as count
            FROM pelanggan
            WHERE tanggal_daftar >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(tanggal_daftar, '%Y-%m')
            ORDER BY month DESC
        ");
        
        $monthlyData = [];
        while ($row = $monthlyResult->fetch_assoc()) {
            $monthlyData[] = $row;
        }
        
        // Generate HTML report
        $html = generate_report_html([
            'total_pelanggan' => $totalPelanggan,
            'status_data' => $statusData,
            'source_data' => $sourceData,
            'monthly_data' => $monthlyData
        ]);
        
        // Log activity
        log_activity($conn, 'export', 'Pelanggan', 'Export laporan pelanggan PDF');
        
        // Return as PDF
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="laporan_pelanggan_bogorior.pdf"');
        echo $html;
        exit();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function generate_report_html($data) {
    $html = '
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .header h1 { color: #333; margin-bottom: 5px; }
            .header p { color: #666; margin: 5px 0; }
            .section { margin: 20px 0; }
            .section h2 { color: #4CAF50; border-bottom: 2px solid #4CAF50; padding-bottom: 5px; }
            .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin: 20px 0; }
            .stat-card { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; text-align: center; }
            .stat-value { font-size: 2em; font-weight: bold; color: #4CAF50; }
            .stat-label { color: #666; margin-top: 5px; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th { background-color: #4CAF50; color: white; padding: 12px; text-align: left; }
            td { padding: 10px; border: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f2f2f2; }
            .footer { margin-top: 40px; text-align: center; color: #666; font-size: 0.9em; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>LAPORAN DATA PELANGGAN</h1>
            <p>Bogorior KitchenSet</p>
            <p>Periode: ' . date('F Y') . '</p>
        </div>
        
        <div class="section">
            <h2>Ringkasan Statistik</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value">' . number_format($data['total_pelanggan']) . '</div>
                    <div class="stat-label">Total Pelanggan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . ($data['status_data'][0]['count'] ?? 0) . '</div>
                    <div class="stat-label">Prospek</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . ($data['status_data'][1]['count'] ?? 0) . '</div>
                    <div class="stat-label">Klien Aktif</div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <h2>Distribusi Status Pelanggan</h2>
            <table>
                <tr>
                    <th>Status</th>
                    <th>Jumlah</th>
                    <th>Persentase</th>
                </tr>';
    
    foreach ($data['status_data'] as $status) {
        $percentage = $data['total_pelanggan'] > 0 
            ? round(($status['count'] / $data['total_pelanggan']) * 100, 1) 
            : 0;
        $html .= '<tr>
            <td>' . get_status_text($status['status_pelanggan']) . '</td>
            <td>' . $status['count'] . '</td>
            <td>' . $percentage . '%</td>
        </tr>';
    }
    
    $html .= '</table></div>
        
        <div class="section">
            <h2>Sumber Pelanggan</h2>
            <table>
                <tr>
                    <th>Sumber</th>
                    <th>Jumlah</th>
                    <th>Persentase</th>
                </tr>';
    
    foreach ($data['source_data'] as $source) {
        $percentage = $data['total_pelanggan'] > 0 
            ? round(($source['count'] / $data['total_pelanggan']) * 100, 1) 
            : 0;
        $html .= '<tr>
            <td>' . get_source_text($source['sumber']) . '</td>
            <td>' . $source['count'] . '</td>
            <td>' . $percentage . '%</td>
        </tr>';
    }
    
    $html .= '</table></div>
        
        <div class="section">
            <h2>Trend Bulanan (6 Bulan Terakhir)</h2>
            <table>
                <tr>
                    <th>Bulan</th>
                    <th>Jumlah Pelanggan Baru</th>
                </tr>';
    
    foreach ($data['monthly_data'] as $monthly) {
        $monthName = date('F Y', strtotime($monthly['month'] . '-01'));
        $html .= '<tr>
            <td>' . $monthName . '</td>
            <td>' . $monthly['count'] . '</td>
        </tr>';
    }
    
    $html .= '</table></div>
        
        <div class="footer">
            <p>Dicetak pada: ' . date('d/m/Y H:i:s') . '</p>
            <p>&copy; ' . date('Y') . ' Bogorior KitchenSet. Semua hak dilindungi undang-undang.</p>
        </div>
    </body>
    </html>';
    
    return $html;
}

function import_pelanggan($conn) {
    try {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File tidak ditemukan atau error');
        }
        
        $file = $_FILES['file'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, ['csv', 'xlsx', 'xls'])) {
            throw new Exception('Format file tidak didukung. Gunakan CSV atau Excel');
        }
        
        // Read file based on extension
        if ($extension === 'csv') {
            $data = read_csv_file($file['tmp_name']);
        } else {
            $data = read_excel_file($file['tmp_name']);
        }
        
        if (empty($data)) {
            throw new Exception('File kosong atau format tidak sesuai');
        }
        
        // Validate and import data
        $imported = 0;
        $errors = [];
        
        $conn->begin_transaction();
        
        foreach ($data as $index => $row) {
            $rowNum = $index + 2; // +2 karena header di row 1
            
            try {
                // Validate required fields
                $required = ['Nama Lengkap', 'WhatsApp', 'Status', 'Sumber'];
                foreach ($required as $field) {
                    if (empty($row[$field])) {
                        throw new Exception("Row $rowNum: Field $field harus diisi");
                    }
                }
                
                // Prepare data
                $nama_lengkap = trim($row['Nama Lengkap']);
                $no_whatsapp = trim($row['WhatsApp']);
                $email = isset($row['Email']) ? trim($row['Email']) : null;
                $alamat = isset($row['Alamat']) ? trim($row['Alamat']) : null;
                $status = strtolower(trim($row['Status']));
                $sumber = strtolower(trim($row['Sumber']));
                $catatan = isset($row['Catatan']) ? trim($row['Catatan']) : null;
                
                // Validate WhatsApp
                $clean_whatsapp = preg_replace('/[^0-9]/', '', $no_whatsapp);
                if (strlen($clean_whatsapp) < 10 || strlen($clean_whatsapp) > 15) {
                    throw new Exception("Row $rowNum: Nomor WhatsApp tidak valid");
                }
                
                // Validate status
                $validStatuses = ['prospek', 'klien', 'selesai'];
                if (!in_array($status, $validStatuses)) {
                    throw new Exception("Row $rowNum: Status tidak valid. Gunakan: " . implode(', ', $validStatuses));
                }
                
                // Validate source
                $validSources = ['website', 'instagram', 'facebook', 'tiktok', 'referensi', 'lainnya'];
                if (!in_array($sumber, $validSources)) {
                    throw new Exception("Row $rowNum: Sumber tidak valid. Gunakan: " . implode(', ', $validSources));
                }
                
                // Validate email if provided
                if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Row $rowNum: Format email tidak valid");
                }
                
                // Insert into database
                $stmt = $conn->prepare("
                    INSERT INTO pelanggan (
                        nama_lengkap, no_whatsapp, email, alamat, 
                        status_pelanggan, sumber, catatan
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->bind_param(
                    "sssssss", 
                    $nama_lengkap, $clean_whatsapp, $email, $alamat,
                    $status, $sumber, $catatan
                );
                
                if (!$stmt->execute()) {
                    throw new Exception("Row $rowNum: Gagal menyimpan data");
                }
                
                $stmt->close();
                $imported++;
                
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }
        }
        
        if (!empty($errors)) {
            $conn->rollback();
            throw new Exception("Import sebagian gagal:\n" . implode("\n", array_slice($errors, 0, 10)));
        }
        
        $conn->commit();
        
        // Log activity
        log_activity($conn, 'import', 'Pelanggan', "Import $imported data pelanggan dari file");
        
        echo json_encode([
            'success' => true,
            'message' => "$imported data berhasil diimport",
            'imported' => $imported,
            'total_rows' => count($data)
        ]);
        
    } catch (Exception $e) {
        if (isset($conn) && $conn->in_transaction) {
            $conn->rollback();
        }
        
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function read_csv_file($filepath) {
    $data = [];
    
    if (($handle = fopen($filepath, 'r')) !== false) {
        $headers = fgetcsv($handle);
        
        if ($headers === false) {
            throw new Exception('File CSV tidak valid');
        }
        
        // Normalize header names
        $headers = array_map('trim', $headers);
        $headers = array_map('strtolower', $headers);
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($headers)) {
                continue; // Skip malformed rows
            }
            
            $rowData = [];
            foreach ($headers as $index => $header) {
                $rowData[$header] = $row[$index] ?? '';
            }
            
            // Map to expected column names
            $mappedData = [
                'Nama Lengkap' => $rowData['nama lengkap'] ?? $rowData['nama_lengkap'] ?? '',
                'WhatsApp' => $rowData['whatsapp'] ?? $rowData['no_whatsapp'] ?? '',
                'Email' => $rowData['email'] ?? '',
                'Alamat' => $rowData['alamat'] ?? '',
                'Status' => $rowData['status'] ?? $rowData['status_pelanggan'] ?? '',
                'Sumber' => $rowData['sumber'] ?? '',
                'Catatan' => $rowData['catatan'] ?? ''
            ];
            
            $data[] = $mappedData;
        }
        
        fclose($handle);
    }
    
    return $data;
}

function read_excel_file($filepath) {
    // For simplicity, using CSV approach
    // In production, use PHPExcel or PhpSpreadsheet library
    return read_csv_file($filepath);
}

// Helper functions
function get_status_text($status) {
    $statusMap = [
        'prospek' => 'Prospek',
        'klien' => 'Klien',
        'selesai' => 'Selesai'
    ];
    return $statusMap[$status] ?? $status;
}

function get_source_text($source) {
    $sourceMap = [
        'website' => 'Website',
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'tiktok' => 'TikTok',
        'referensi' => 'Referensi',
        'lainnya' => 'Lainnya'
    ];
    return $sourceMap[$source] ?? $source;
}

function log_activity($conn, $type, $module, $description) {
    try {
        // Get admin ID from session (in real implementation)
        $adminId = 1; // Default to admin ID 1
        
        $stmt = $conn->prepare("
            INSERT INTO aktivitas_admin (
                id_admin, tipe_aktivitas, modul, deskripsi, ip_address, user_agent
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt->bind_param("isssss", $adminId, $type, $module, $description, $ip, $userAgent);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        // Silently fail logging
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

$conn->close();
?>