<?php
// api/konsultasi.php - API untuk Management Konsultasi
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
        get_all_konsultasi($conn);
        break;
        
    case 'get_by_id':
        get_konsultasi_by_id($conn);
        break;
        
    case 'create':
        create_konsultasi($conn);
        break;
        
    case 'update':
        update_konsultasi($conn);
        break;
        
    case 'delete':
        delete_konsultasi($conn);
        break;
        
    case 'bulk_delete':
        bulk_delete_konsultasi($conn);
        break;
        
    case 'bulk_mark_read':
        bulk_mark_read($conn);
        break;
        
    case 'bulk_response':
        bulk_response($conn);
        break;
        
    case 'send_response':
        send_response($conn);
        break;
        
    case 'mark_read':
        mark_as_read($conn);
        break;
        
    case 'stats':
        get_konsultasi_stats($conn);
        break;
        
    case 'activities':
        get_recent_activities($conn);
        break;
        
    case 'chart_data':
        get_chart_data($conn);
        break;
        
    case 'export':
        export_konsultasi($conn);
        break;
        
    case 'export_report':
        export_report($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_konsultasi($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        $dateFrom = isset($_GET['dateFrom']) ? trim($_GET['dateFrom']) : '';
        $dateTo = isset($_GET['dateTo']) ? trim($_GET['dateTo']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_konsultan LIKE ? OR no_whatsapp LIKE ? OR email LIKE ? OR alamat_lokasi LIKE ? OR pesan_kebutuhan LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 5; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status_konsultasi = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($category)) {
            $whereConditions[] = "jenis_layanan = ?";
            $params[] = $category;
            $types .= 's';
        }
        
        if (!empty($dateFrom)) {
            $whereConditions[] = "DATE(tanggal_konsultasi) >= ?";
            $params[] = $dateFrom;
            $types .= 's';
        }
        
        if (!empty($dateTo)) {
            $whereConditions[] = "DATE(tanggal_konsultasi) <= ?";
            $params[] = $dateTo;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM konsultasi $whereClause";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "SELECT * FROM konsultasi $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $konsultasiData = [];
        while ($row = $result->fetch_assoc()) {
            $konsultasiData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $konsultasiData,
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
            'message' => 'Error fetching konsultasi data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_konsultasi_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID konsultasi tidak valid');
        }
        
        $stmt = $conn->prepare("SELECT * FROM konsultasi WHERE id_konsultasi = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Konsultasi tidak ditemukan');
        }
        
        $konsultasi = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $konsultasi
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_konsultasi($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_konsultan', 'no_whatsapp', 'jenis_layanan', 'budget'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Prepare data
        $nama_konsultan = trim($input['nama_konsultan']);
        $no_whatsapp = trim($input['no_whatsapp']);
        $email = isset($input['email']) ? trim($input['email']) : null;
        $jenis_layanan = trim($input['jenis_layanan']);
        $budget = trim($input['budget']);
        $ukuran_dapur = isset($input['ukuran_dapur']) ? trim($input['ukuran_dapur']) : null;
        $alamat_lokasi = isset($input['alamat_lokasi']) ? trim($input['alamat_lokasi']) : null;
        $pesan_kebutuhan = isset($input['pesan_kebutuhan']) ? trim($input['pesan_kebutuhan']) : null;
        $status_konsultasi = isset($input['status_konsultasi']) ? trim($input['status_konsultasi']) : 'baru';
        $catatan_admin = isset($input['catatan_admin']) ? trim($input['catatan_admin']) : null;
        
        // Validate WhatsApp number
        $clean_whatsapp = preg_replace('/[^0-9]/', '', $no_whatsapp);
        if (strlen($clean_whatsapp) < 10 || strlen($clean_whatsapp) > 15) {
            throw new Exception('Nomor WhatsApp tidak valid');
        }
        
        // Validate email if provided
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }
        
        // Validate jenis_layanan
        $validServices = ['custom', 'premium', 'renovasi', 'interior', 'konsultasi_desain'];
        if (!in_array($jenis_layanan, $validServices)) {
            throw new Exception('Jenis layanan tidak valid');
        }
        
        // Validate budget
        $validBudgets = ['5-10', '10-20', '20-35', '35-50', '50+'];
        if (!in_array($budget, $validBudgets)) {
            throw new Exception('Budget tidak valid');
        }
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO konsultasi (
                nama_konsultan, no_whatsapp, email, jenis_layanan, budget,
                ukuran_dapur, alamat_lokasi, pesan_kebutuhan,
                status_konsultasi, catatan_admin
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "ssssssssss", 
            $nama_konsultan, $clean_whatsapp, $email, $jenis_layanan, $budget,
            $ukuran_dapur, $alamat_lokasi, $pesan_kebutuhan,
            $status_konsultasi, $catatan_admin
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan data konsultasi');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'create', 'Konsultasi', "Tambah konsultasi baru: $nama_konsultan");
        
        echo json_encode([
            'success' => true,
            'message' => 'Konsultasi berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_konsultasi($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID konsultasi tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_konsultan', 'no_whatsapp', 'jenis_layanan', 'budget'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT * FROM konsultasi WHERE id_konsultasi = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('Konsultasi tidak ditemukan');
        }
        
        // Prepare data
        $nama_konsultan = trim($input['nama_konsultan']);
        $no_whatsapp = trim($input['no_whatsapp']);
        $email = isset($input['email']) ? trim($input['email']) : null;
        $jenis_layanan = trim($input['jenis_layanan']);
        $budget = trim($input['budget']);
        $ukuran_dapur = isset($input['ukuran_dapur']) ? trim($input['ukuran_dapur']) : null;
        $alamat_lokasi = isset($input['alamat_lokasi']) ? trim($input['alamat_lokasi']) : null;
        $pesan_kebutuhan = isset($input['pesan_kebutuhan']) ? trim($input['pesan_kebutuhan']) : null;
        $status_konsultasi = isset($input['status_konsultasi']) ? trim($input['status_konsultasi']) : $currentData['status_konsultasi'];
        $catatan_admin = isset($input['catatan_admin']) ? trim($input['catatan_admin']) : null;
        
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
            UPDATE konsultasi SET
                nama_konsultan = ?, no_whatsapp = ?, email = ?, jenis_layanan = ?, budget = ?,
                ukuran_dapur = ?, alamat_lokasi = ?, pesan_kebutuhan = ?,
                status_konsultasi = ?, catatan_admin = ?, updated_at = NOW()
            WHERE id_konsultasi = ?
        ");
        
        $stmt->bind_param(
            "ssssssssssi", 
            $nama_konsultan, $clean_whatsapp, $email, $jenis_layanan, $budget,
            $ukuran_dapur, $alamat_lokasi, $pesan_kebutuhan,
            $status_konsultasi, $catatan_admin, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data konsultasi');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Konsultasi', "Update data konsultasi: $nama_konsultan");
        
        echo json_encode([
            'success' => true,
            'message' => 'Konsultasi berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function delete_konsultasi($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID konsultasi tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT nama_konsultan FROM konsultasi WHERE id_konsultasi = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Konsultasi tidak ditemukan');
        }
        
        $konsultasi = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM konsultasi WHERE id_konsultasi = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus konsultasi');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Konsultasi', "Hapus konsultasi: {$konsultasi['nama_konsultan']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Konsultasi berhasil dihapus'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_delete_konsultasi($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dihapus');
        }
        
        // Get names for logging
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT GROUP_CONCAT(nama_konsultan) as names FROM konsultasi WHERE id_konsultasi IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        $names = $result->fetch_assoc()['names'] ?? '';
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM konsultasi WHERE id_konsultasi IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus data konsultasi');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Konsultasi', "Hapus $deletedCount konsultasi secara massal: $names");
        
        echo json_encode([
            'success' => true,
            'message' => "$deletedCount konsultasi berhasil dihapus",
            'deleted' => $deletedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_mark_read($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk ditandai');
        }
        
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        // Update database
        $stmt = $conn->prepare("UPDATE konsultasi SET status_konsultasi = 'dibaca' WHERE id_konsultasi IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menandai sebagai dibaca');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Konsultasi', "Tandai $updatedCount konsultasi sebagai dibaca");
        
        echo json_encode([
            'success' => true,
            'message' => "$updatedCount konsultasi berhasil ditandai sebagai dibaca",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_response($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada konsultasi yang dipilih');
        }
        
        if (!isset($input['pesan_balasan']) || empty($input['pesan_balasan'])) {
            throw new Exception('Pesan balasan tidak boleh kosong');
        }
        
        $ids = array_map('intval', $input['ids']);
        $pesan_balasan = trim($input['pesan_balasan']);
        
        // In a real implementation, you would send the response via WhatsApp API or email
        // For now, we'll just update the status and add a note
        
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE konsultasi SET 
                status_konsultasi = 'dibalas',
                catatan_admin = CONCAT(IFNULL(catatan_admin, ''), '\n\nBalasan: ', ?),
                updated_at = NOW()
            WHERE id_konsultasi IN ($placeholders)
        ");
        
        $params = array_merge([$pesan_balasan], $ids);
        $stmt->bind_param(str_repeat('s', 1) . str_repeat('i', count($ids)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengirim balasan');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Konsultasi', "Kirim balasan massal ke $updatedCount konsultasi");
        
        echo json_encode([
            'success' => true,
            'message' => "Balasan berhasil dikirim ke $updatedCount konsultasi",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function send_response($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID konsultasi tidak valid');
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['pesan_balasan']) || empty($input['pesan_balasan'])) {
            throw new Exception('Pesan balasan tidak boleh kosong');
        }
        
        $pesan_balasan = trim($input['pesan_balasan']);
        
        // In a real implementation, you would send the response via WhatsApp API or email
        // For now, we'll just update the status and add a note
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE konsultasi SET 
                status_konsultasi = 'dibalas',
                catatan_admin = CONCAT(IFNULL(catatan_admin, ''), '\n\nBalasan: ', ?),
                updated_at = NOW()
            WHERE id_konsultasi = ?
        ");
        
        $stmt->bind_param("si", $pesan_balasan, $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengirim balasan');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Konsultasi', "Kirim balasan untuk konsultasi ID: $id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Balasan berhasil dikirim'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function mark_as_read($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID konsultasi tidak valid');
        }
        
        // Update database
        $stmt = $conn->prepare("UPDATE konsultasi SET status_konsultasi = 'dibaca' WHERE id_konsultasi = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menandai sebagai dibaca');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Konsultasi', "Tandai konsultasi ID: $id sebagai dibaca");
        
        echo json_encode([
            'success' => true,
            'message' => 'Konsultasi berhasil ditandai sebagai dibaca'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_konsultasi_stats($conn) {
    try {
        // Total konsultasi
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM konsultasi");
        $totalKonsultasi = $totalResult->fetch_assoc()['total'];
        
        // Pending consultations
        $pendingResult = $conn->query("
            SELECT COUNT(*) as total 
            FROM konsultasi 
            WHERE status_konsultasi = 'baru'
        ");
        $pendingKonsultasi = $pendingResult->fetch_assoc()['total'];
        
        // Resolved consultations
        $resolvedResult = $conn->query("
            SELECT COUNT(*) as total 
            FROM konsultasi 
            WHERE status_konsultasi = 'selesai'
        ");
        $resolvedKonsultasi = $resolvedResult->fetch_assoc()['total'];
        
        // Today's consultations
        $todayResult = $conn->query("
            SELECT COUNT(*) as total 
            FROM konsultasi 
            WHERE DATE(tanggal_konsultasi) = CURDATE()
        ");
        $todayKonsultasi = $todayResult->fetch_assoc()['total'];
        
        // Calculate percentage changes (simulated for now)
        $konsultasiChange = rand(5, 20);
        $pendingChange = rand(2, 15);
        $resolvedChange = rand(3, 10);
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_konsultasi' => (int)$totalKonsultasi,
                'konsultasi_change' => $konsultasiChange,
                'pending_konsultasi' => (int)$pendingKonsultasi,
                'pending_change' => $pendingChange,
                'resolved_konsultasi' => (int)$resolvedKonsultasi,
                'resolved_change' => $resolvedChange,
                'today_konsultasi' => (int)$todayKonsultasi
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
                'deskripsi' => 'Tambah konsultasi baru dari Ahmad Rizki',
                'time_ago' => '10 menit yang lalu'
            ],
            [
                'tipe_aktivitas' => 'update',
                'deskripsi' => 'Update status konsultasi Budi Santoso menjadi Diproses',
                'time_ago' => '1 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'create',
                'deskripsi' => 'Tambah konsultasi baru dari Sari Dewi',
                'time_ago' => '2 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'update',
                'deskripsi' => 'Kirim balasan untuk konsultasi Rudi Hartono',
                'time_ago' => '3 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'export',
                'deskripsi' => 'Export data konsultasi ke Excel',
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
        // Consultation trend data (last 30 days)
        $trendResult = $conn->query("
            SELECT 
                DATE(tanggal_konsultasi) as date,
                COUNT(*) as count
            FROM konsultasi
            WHERE tanggal_konsultasi >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY DATE(tanggal_konsultasi)
            ORDER BY date
        ");
        
        $trendData = [];
        while ($row = $trendResult->fetch_assoc()) {
            $trendData[] = $row;
        }
        
        // Service category distribution
        $categoryResult = $conn->query("
            SELECT jenis_layanan, COUNT(*) as count
            FROM konsultasi
            WHERE jenis_layanan IS NOT NULL
            GROUP BY jenis_layanan
            ORDER BY count DESC
        ");
        
        $categoryData = [];
        while ($row = $categoryResult->fetch_assoc()) {
            $categoryData[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'trend_data' => $trendData,
            'category_data' => $categoryData
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching chart data',
            'error' => $e->getMessage()
        ]);
    }
}

function export_konsultasi($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_konsultan LIKE ? OR no_whatsapp LIKE ? OR email LIKE ? OR alamat_lokasi LIKE ? OR pesan_kebutuhan LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 5; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status_konsultasi = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($category)) {
            $whereConditions[] = "jenis_layanan = ?";
            $params[] = $category;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "SELECT * FROM konsultasi $whereClause ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'ID' => $row['id_konsultasi'],
                'Nama Konsultan' => $row['nama_konsultan'],
                'WhatsApp' => $row['no_whatsapp'],
                'Email' => $row['email'] ?? '-',
                'Jenis Layanan' => get_service_text($row['jenis_layanan']),
                'Budget' => get_budget_text($row['budget']),
                'Ukuran Dapur' => $row['ukuran_dapur'] ?? '-',
                'Alamat Lokasi' => $row['alamat_lokasi'] ?? '-',
                'Pesan Kebutuhan' => $row['pesan_kebutuhan'] ?? '-',
                'Tanggal Konsultasi' => date('d/m/Y', strtotime($row['tanggal_konsultasi'])),
                'Status' => get_status_text($row['status_konsultasi']),
                'Catatan Admin' => $row['catatan_admin'] ?? '-'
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
        log_activity($conn, 'export', 'Konsultasi', "Export data konsultasi ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="konsultasi_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="12" style="background:#4CAF50;color:white;font-size:16px;">DATA KONSULTASI BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>ID</th><th>Nama Konsultan</th><th>WhatsApp</th><th>Email</th><th>Jenis Layanan</th><th>Budget</th><th>Ukuran Dapur</th><th>Alamat Lokasi</th><th>Pesan Kebutuhan</th><th>Tanggal Konsultasi</th><th>Status</th><th>Catatan Admin</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="konsultasi_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Nama Konsultan', 'WhatsApp', 'Email', 'Jenis Layanan', 'Budget', 'Ukuran Dapur', 'Alamat Lokasi', 'Pesan Kebutuhan', 'Tanggal Konsultasi', 'Status', 'Catatan Admin']);
    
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
    header('Content-Disposition: attachment; filename="konsultasi_bogorior.pdf"');
    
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
        <h1>DATA KONSULTASI BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>ID</th><th>Nama Konsultan</th><th>WhatsApp</th><th>Email</th><th>Jenis Layanan</th>
                <th>Budget</th><th>Ukuran Dapur</th><th>Alamat Lokasi</th><th>Pesan Kebutuhan</th>
                <th>Tanggal Konsultasi</th><th>Status</th><th>Catatan Admin</th>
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
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM konsultasi");
        $totalKonsultasi = $totalResult->fetch_assoc()['total'];
        
        $statusResult = $conn->query("
            SELECT status_konsultasi, COUNT(*) as count
            FROM konsultasi
            GROUP BY status_konsultasi
            ORDER BY FIELD(status_konsultasi, 'baru', 'diproses', 'dijadwalkan', 'selesai', 'dibatalkan')
        ");
        
        $statusData = [];
        while ($row = $statusResult->fetch_assoc()) {
            $statusData[] = $row;
        }
        
        $serviceResult = $conn->query("
            SELECT jenis_layanan, COUNT(*) as count
            FROM konsultasi
            WHERE jenis_layanan IS NOT NULL
            GROUP BY jenis_layanan
            ORDER BY count DESC
        ");
        
        $serviceData = [];
        while ($row = $serviceResult->fetch_assoc()) {
            $serviceData[] = $row;
        }
        
        $monthlyResult = $conn->query("
            SELECT 
                DATE_FORMAT(tanggal_konsultasi, '%Y-%m') as month,
                COUNT(*) as count
            FROM konsultasi
            WHERE tanggal_konsultasi >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(tanggal_konsultasi, '%Y-%m')
            ORDER BY month DESC
        ");
        
        $monthlyData = [];
        while ($row = $monthlyResult->fetch_assoc()) {
            $monthlyData[] = $row;
        }
        
        // Generate HTML report
        $html = generate_report_html([
            'total_konsultasi' => $totalKonsultasi,
            'status_data' => $statusData,
            'service_data' => $serviceData,
            'monthly_data' => $monthlyData
        ]);
        
        // Log activity
        log_activity($conn, 'export', 'Konsultasi', 'Export laporan konsultasi PDF');
        
        // Return as PDF
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="laporan_konsultasi_bogorior.pdf"');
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
            <h1>LAPORAN DATA KONSULTASI</h1>
            <p>Bogorior KitchenSet</p>
            <p>Periode: ' . date('F Y') . '</p>
        </div>
        
        <div class="section">
            <h2>Ringkasan Statistik</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value">' . number_format($data['total_konsultasi']) . '</div>
                    <div class="stat-label">Total Konsultasi</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . ($data['status_data'][0]['count'] ?? 0) . '</div>
                    <div class="stat-label">Menunggu Balasan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . ($data['status_data'][3]['count'] ?? 0) . '</div>
                    <div class="stat-label">Selesai</div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <h2>Distribusi Status Konsultasi</h2>
            <table>
                <tr>
                    <th>Status</th>
                    <th>Jumlah</th>
                    <th>Persentase</th>
                </tr>';
    
    foreach ($data['status_data'] as $status) {
        $percentage = $data['total_konsultasi'] > 0 
            ? round(($status['count'] / $data['total_konsultasi']) * 100, 1) 
            : 0;
        $html .= '<tr>
            <td>' . get_status_text($status['status_konsultasi']) . '</td>
            <td>' . $status['count'] . '</td>
            <td>' . $percentage . '%</td>
        </tr>';
    }
    
    $html .= '</table></div>
        
        <div class="section">
            <h2>Distribusi Jenis Layanan</h2>
            <table>
                <tr>
                    <th>Jenis Layanan</th>
                    <th>Jumlah</th>
                    <th>Persentase</th>
                </tr>';
    
    foreach ($data['service_data'] as $service) {
        $percentage = $data['total_konsultasi'] > 0 
            ? round(($service['count'] / $data['total_konsultasi']) * 100, 1) 
            : 0;
        $html .= '<tr>
            <td>' . get_service_text($service['jenis_layanan']) . '</td>
            <td>' . $service['count'] . '</td>
            <td>' . $percentage . '%</td>
        </tr>';
    }
    
    $html .= '</table></div>
        
        <div class="section">
            <h2>Trend Bulanan (6 Bulan Terakhir)</h2>
            <table>
                <tr>
                    <th>Bulan</th>
                    <th>Jumlah Konsultasi Baru</th>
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

// Helper functions
function get_status_text($status) {
    $statusMap = [
        'baru' => 'Baru',
        'diproses' => 'Diproses',
        'dijadwalkan' => 'Dijadwalkan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];
    return $statusMap[$status] ?? $status;
}

function get_service_text($service) {
    $serviceMap = [
        'custom' => 'Kitchen Set Custom',
        'premium' => 'Kitchen Set Premium',
        'renovasi' => 'Renovasi Dapur',
        'interior' => 'Interior Design',
        'konsultasi_desain' => 'Konsultasi Desain'
    ];
    return $serviceMap[$service] ?? $service;
}

function get_budget_text($budget) {
    $budgetMap = [
        '5-10' => 'Rp 5-10 Juta',
        '10-20' => 'Rp 10-20 Juta',
        '20-35' => 'Rp 20-35 Juta',
        '35-50' => 'Rp 35-50 Juta',
        '50+' => 'Rp 50+ Juta'
    ];
    return $budgetMap[$budget] ?? $budget;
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