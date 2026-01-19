<?php
// api/testimoni.php - API untuk Management Testimoni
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
        get_all_testimoni($conn);
        break;
        
    case 'get_by_id':
        get_testimoni_by_id($conn);
        break;
        
    case 'create':
        create_testimoni($conn);
        break;
        
    case 'update':
        update_testimoni($conn);
        break;
        
    case 'delete':
        delete_testimoni($conn);
        break;
        
    case 'bulk_delete':
        bulk_delete_testimoni($conn);
        break;
        
    case 'bulk_update_status':
        bulk_update_status($conn);
        break;
        
    case 'bulk_toggle_featured':
        bulk_toggle_featured($conn);
        break;
        
    case 'stats':
        get_testimoni_stats($conn);
        break;
        
    case 'activities':
        get_recent_activities($conn);
        break;
        
    case 'chart_data':
        get_chart_data($conn);
        break;
        
    case 'export':
        export_testimoni($conn);
        break;
        
    case 'export_report':
        export_report($conn);
        break;
        
    case 'import':
        import_testimoni($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_testimoni($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $rating = isset($_GET['rating']) ? trim($_GET['rating']) : '';
        $featured = isset($_GET['featured']) ? trim($_GET['featured']) : '';
        $dateFrom = isset($_GET['dateFrom']) ? trim($_GET['dateFrom']) : '';
        $dateTo = isset($_GET['dateTo']) ? trim($_GET['dateTo']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_client LIKE ? OR testimoni LIKE ? OR lokasi LIKE ? OR jenis_project LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 4; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status_testimoni = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($rating)) {
            $whereConditions[] = "rating = ?";
            $params[] = $rating;
            $types .= 'i';
        }
        
        if ($featured !== '') {
            $whereConditions[] = "featured = ?";
            $params[] = $featured;
            $types .= 'i';
        }
        
        if (!empty($dateFrom)) {
            $whereConditions[] = "DATE(tanggal_testimoni) >= ?";
            $params[] = $dateFrom;
            $types .= 's';
        }
        
        if (!empty($dateTo)) {
            $whereConditions[] = "DATE(tanggal_testimoni) <= ?";
            $params[] = $dateTo;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM testimoni $whereClause";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "SELECT * FROM testimoni $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $testimoniData = [];
        while ($row = $result->fetch_assoc()) {
            $testimoniData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $testimoniData,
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
            'message' => 'Error fetching testimoni data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_testimoni_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID testimoni tidak valid');
        }
        
        $stmt = $conn->prepare("SELECT * FROM testimoni WHERE id_testimoni = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Testimoni tidak ditemukan');
        }
        
        $testimoni = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $testimoni
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_testimoni($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_client', 'rating', 'testimoni', 'status_testimoni'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Prepare data
        $nama_client = trim($input['nama_client']);
        $rating = (int)$input['rating'];
        $testimoni = trim($input['testimoni']);
        $jenis_project = isset($input['jenis_project']) ? trim($input['jenis_project']) : null;
        $lokasi = isset($input['lokasi']) ? trim($input['lokasi']) : null;
        $id_project = isset($input['id_project']) ? (int)$input['id_project'] : null;
        $status_testimoni = trim($input['status_testimoni']);
        $featured = isset($input['featured']) ? (int)$input['featured'] : 0;
        $tanggal_testimoni = isset($input['tanggal_testimoni']) ? $input['tanggal_testimoni'] : date('Y-m-d');
        $foto_client = isset($input['foto_client']) ? trim($input['foto_client']) : null;
        
        // Validate rating
        if ($rating < 1 || $rating > 5) {
            throw new Exception('Rating harus antara 1-5');
        }
        
        // Validate status
        $validStatuses = ['pending', 'approved', 'featured', 'arsip'];
        if (!in_array($status_testimoni, $validStatuses)) {
            throw new Exception('Status tidak valid');
        }
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO testimoni (
                nama_client, rating, testimoni, jenis_project, lokasi,
                id_project, status_testimoni, featured, tanggal_testimoni,
                foto_client, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param(
            "sisssissss",
            $nama_client, $rating, $testimoni, $jenis_project, $lokasi,
            $id_project, $status_testimoni, $featured, $tanggal_testimoni,
            $foto_client
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan data testimoni');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'create', 'Testimoni', "Tambah testimoni baru: $nama_client");
        
        echo json_encode([
            'success' => true,
            'message' => 'Testimoni berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_testimoni($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID testimoni tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_client', 'rating', 'testimoni', 'status_testimoni'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT * FROM testimoni WHERE id_testimoni = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('Testimoni tidak ditemukan');
        }
        
        // Prepare data
        $nama_client = trim($input['nama_client']);
        $rating = (int)$input['rating'];
        $testimoni = trim($input['testimoni']);
        $jenis_project = isset($input['jenis_project']) ? trim($input['jenis_project']) : null;
        $lokasi = isset($input['lokasi']) ? trim($input['lokasi']) : null;
        $id_project = isset($input['id_project']) ? (int)$input['id_project'] : null;
        $status_testimoni = trim($input['status_testimoni']);
        $featured = isset($input['featured']) ? (int)$input['featured'] : 0;
        $tanggal_testimoni = isset($input['tanggal_testimoni']) ? $input['tanggal_testimoni'] : $currentData['tanggal_testimoni'];
        $foto_client = isset($input['foto_client']) ? trim($input['foto_client']) : $currentData['foto_client'];
        
        // Validate rating
        if ($rating < 1 || $rating > 5) {
            throw new Exception('Rating harus antara 1-5');
        }
        
        // Validate status
        $validStatuses = ['pending', 'approved', 'featured', 'arsip'];
        if (!in_array($status_testimoni, $validStatuses)) {
            throw new Exception('Status tidak valid');
        }
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE testimoni SET
                nama_client = ?, rating = ?, testimoni = ?, jenis_project = ?, lokasi = ?,
                id_project = ?, status_testimoni = ?, featured = ?, tanggal_testimoni = ?,
                foto_client = ?, updated_at = NOW()
            WHERE id_testimoni = ?
        ");
        
        $stmt->bind_param(
            "sisssissssi",
            $nama_client, $rating, $testimoni, $jenis_project, $lokasi,
            $id_project, $status_testimoni, $featured, $tanggal_testimoni,
            $foto_client, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data testimoni');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Testimoni', "Update data testimoni: $nama_client");
        
        echo json_encode([
            'success' => true,
            'message' => 'Testimoni berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function delete_testimoni($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID testimoni tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT nama_client FROM testimoni WHERE id_testimoni = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Testimoni tidak ditemukan');
        }
        
        $testimoni = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM testimoni WHERE id_testimoni = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus testimoni');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Testimoni', "Hapus testimoni: {$testimoni['nama_client']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Testimoni berhasil dihapus'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_delete_testimoni($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dihapus');
        }
        
        // Get names for logging
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT GROUP_CONCAT(nama_client) as names FROM testimoni WHERE id_testimoni IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        $names = $result->fetch_assoc()['names'] ?? '';
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM testimoni WHERE id_testimoni IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus data testimoni');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Testimoni', "Hapus $deletedCount testimoni secara massal: $names");
        
        echo json_encode([
            'success' => true,
            'message' => "$deletedCount testimoni berhasil dihapus",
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
        
        if (!isset($input['status_testimoni']) || empty($input['status_testimoni'])) {
            throw new Exception('Status harus diisi');
        }
        
        $ids = array_map('intval', $input['ids']);
        $status = trim($input['status_testimoni']);
        
        // Validate status
        $validStatuses = ['pending', 'approved', 'featured', 'arsip'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception('Status tidak valid');
        }
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE testimoni SET status_testimoni = ?, updated_at = NOW() WHERE id_testimoni IN ($placeholders)");
        
        $params = array_merge([$status], $ids);
        $stmt->bind_param(str_repeat('s', 1) . str_repeat('i', count($ids)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate status testimoni');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Get status text for logging
        $statusText = get_status_text($status);
        
        // Log activity
        log_activity($conn, 'update', 'Testimoni', "Update status $updatedCount testimoni ke: $statusText");
        
        echo json_encode([
            'success' => true,
            'message' => "Status $updatedCount testimoni berhasil diupdate ke $statusText",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_toggle_featured($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk diupdate');
        }
        
        $ids = array_map('intval', $input['ids']);
        
        // Toggle featured status
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE testimoni SET featured = IF(featured = 1, 0, 1), updated_at = NOW() WHERE id_testimoni IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengubah status featured');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Testimoni', "Toggle featured $updatedCount testimoni");
        
        echo json_encode([
            'success' => true,
            'message' => "Status featured $updatedCount testimoni berhasil diubah",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_testimoni_stats($conn) {
    try {
        // Total testimoni
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM testimoni");
        $totalTestimoni = $totalResult->fetch_assoc()['total'];
        
        // Pending testimoni
        $pendingResult = $conn->query("SELECT COUNT(*) as total FROM testimoni WHERE status_testimoni = 'pending'");
        $pendingTestimoni = $pendingResult->fetch_assoc()['total'];
        
        // Approved testimoni
        $approvedResult = $conn->query("SELECT COUNT(*) as total FROM testimoni WHERE status_testimoni = 'approved'");
        $approvedTestimoni = $approvedResult->fetch_assoc()['total'];
        
        // Featured testimoni
        $featuredResult = $conn->query("SELECT COUNT(*) as total FROM testimoni WHERE featured = 1");
        $featuredTestimoni = $featuredResult->fetch_assoc()['total'];
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_testimoni' => (int)$totalTestimoni,
                'pending_testimoni' => (int)$pendingTestimoni,
                'approved_testimoni' => (int)$approvedTestimoni,
                'featured_testimoni' => (int)$featuredTestimoni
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
                'deskripsi' => 'Tambah testimoni baru: Budi Santoso',
                'time_ago' => '10 menit yang lalu'
            ],
            [
                'tipe_aktivitas' => 'update',
                'deskripsi' => 'Update status Sari Dewi menjadi Featured',
                'time_ago' => '1 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'create',
                'deskripsi' => 'Tambah testimoni baru: Rudi Hartono',
                'time_ago' => '2 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'delete',
                'deskripsi' => 'Hapus testimoni yang tidak valid',
                'time_ago' => '3 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'export',
                'deskripsi' => 'Export data testimoni ke Excel',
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
        // Rating distribution
        $ratingResult = $conn->query("
            SELECT rating, COUNT(*) as count
            FROM testimoni
            WHERE rating IS NOT NULL
            GROUP BY rating
            ORDER BY rating
        ");
        
        $ratingData = [];
        while ($row = $ratingResult->fetch_assoc()) {
            $ratingData[] = $row;
        }
        
        // Status distribution
        $statusResult = $conn->query("
            SELECT status_testimoni as status, COUNT(*) as count
            FROM testimoni
            WHERE status_testimoni IS NOT NULL
            GROUP BY status_testimoni
        ");
        
        $statusData = [];
        while ($row = $statusResult->fetch_assoc()) {
            $statusData[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'rating_data' => $ratingData,
            'status_data' => $statusData
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching chart data',
            'error' => $e->getMessage()
        ]);
    }
}

function export_testimoni($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $rating = isset($_GET['rating']) ? trim($_GET['rating']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_client LIKE ? OR testimoni LIKE ? OR lokasi LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 3; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status_testimoni = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($rating)) {
            $whereConditions[] = "rating = ?";
            $params[] = $rating;
            $types .= 'i';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "SELECT * FROM testimoni $whereClause ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'Nama Client' => $row['nama_client'],
                'Rating' => $row['rating'],
                'Testimoni' => $row['testimoni'],
                'Jenis Project' => $row['jenis_project'] ?? '-',
                'Lokasi' => $row['lokasi'] ?? '-',
                'Status' => get_status_text($row['status_testimoni']),
                'Featured' => $row['featured'] ? 'Ya' : 'Tidak',
                'Tanggal' => date('d/m/Y', strtotime($row['tanggal_testimoni']))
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
        log_activity($conn, 'export', 'Testimoni', "Export data testimoni ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="testimoni_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="8" style="background:#4CAF50;color:white;font-size:16px;">DATA TESTIMONI BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>Nama Client</th><th>Rating</th><th>Testimoni</th><th>Jenis Project</th><th>Lokasi</th><th>Status</th><th>Featured</th><th>Tanggal</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="testimoni_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Nama Client', 'Rating', 'Testimoni', 'Jenis Project', 'Lokasi', 'Status', 'Featured', 'Tanggal']);
    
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
    header('Content-Disposition: attachment; filename="testimoni_bogorior.pdf"');
    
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
        <h1>DATA TESTIMONI BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>Nama Client</th><th>Rating</th><th>Testimoni</th><th>Jenis Project</th>
                <th>Lokasi</th><th>Status</th><th>Featured</th><th>Tanggal</th>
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
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM testimoni");
        $totalTestimoni = $totalResult->fetch_assoc()['total'];
        
        $ratingResult = $conn->query("
            SELECT rating, COUNT(*) as count
            FROM testimoni
            GROUP BY rating
            ORDER BY rating
        ");
        
        $ratingData = [];
        while ($row = $ratingResult->fetch_assoc()) {
            $ratingData[] = $row;
        }
        
        $statusResult = $conn->query("
            SELECT status_testimoni, COUNT(*) as count
            FROM testimoni
            GROUP BY status_testimoni
        ");
        
        $statusData = [];
        while ($row = $statusResult->fetch_assoc()) {
            $statusData[] = $row;
        }
        
        $monthlyResult = $conn->query("
            SELECT 
                DATE_FORMAT(tanggal_testimoni, '%Y-%m') as month,
                COUNT(*) as count
            FROM testimoni
            WHERE tanggal_testimoni >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(tanggal_testimoni, '%Y-%m')
            ORDER BY month DESC
        ");
        
        $monthlyData = [];
        while ($row = $monthlyResult->fetch_assoc()) {
            $monthlyData[] = $row;
        }
        
        // Generate HTML report
        $html = generate_report_html([
            'total_testimoni' => $totalTestimoni,
            'rating_data' => $ratingData,
            'status_data' => $statusData,
            'monthly_data' => $monthlyData
        ]);
        
        // Log activity
        log_activity($conn, 'export', 'Testimoni', 'Export laporan testimoni PDF');
        
        // Return as PDF
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="laporan_testimoni_bogorior.pdf"');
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
            <h1>LAPORAN DATA TESTIMONI</h1>
            <p>Bogorior KitchenSet</p>
            <p>Periode: ' . date('F Y') . '</p>
        </div>
        
        <div class="section">
            <h2>Ringkasan Statistik</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value">' . number_format($data['total_testimoni']) . '</div>
                    <div class="stat-label">Total Testimoni</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . ($data['rating_data'][4]['count'] ?? 0) . '</div>
                    <div class="stat-label">Rating 5 Bintang</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . ($data['status_data'][1]['count'] ?? 0) . '</div>
                    <div class="stat-label">Disetujui</div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <h2>Distribusi Rating</h2>
            <table>
                <tr>
                    <th>Rating</th>
                    <th>Jumlah</th>
                    <th>Persentase</th>
                </tr>';
    
    foreach ($data['rating_data'] as $rating) {
        $percentage = $data['total_testimoni'] > 0 
            ? round(($rating['count'] / $data['total_testimoni']) * 100, 1) 
            : 0;
        $html .= '<tr>
            <td>' . $rating['rating'] . ' Bintang</td>
            <td>' . $rating['count'] . '</td>
            <td>' . $percentage . '%</td>
        </tr>';
    }
    
    $html .= '</table></div>
        
        <div class="section">
            <h2>Status Testimoni</h2>
            <table>
                <tr>
                    <th>Status</th>
                    <th>Jumlah</th>
                    <th>Persentase</th>
                </tr>';
    
    foreach ($data['status_data'] as $status) {
        $percentage = $data['total_testimoni'] > 0 
            ? round(($status['count'] / $data['total_testimoni']) * 100, 1) 
            : 0;
        $html .= '<tr>
            <td>' . get_status_text($status['status_testimoni']) . '</td>
            <td>' . $status['count'] . '</td>
            <td>' . $percentage . '%</td>
        </tr>';
    }
    
    $html .= '</table></div>
        
        <div class="section">
            <h2>Trend Bulanan (6 Bulan Terakhir)</h2>
            <table>
                <tr>
                    <th>Bulan</th>
                    <th>Jumlah Testimoni Baru</th>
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

function import_testimoni($conn) {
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
                $required = ['Nama Client', 'Rating', 'Testimoni', 'Status'];
                foreach ($required as $field) {
                    if (empty($row[$field])) {
                        throw new Exception("Row $rowNum: Field $field harus diisi");
                    }
                }
                
                // Prepare data
                $nama_client = trim($row['Nama Client']);
                $rating = (int)$row['Rating'];
                $testimoni = trim($row['Testimoni']);
                $jenis_project = isset($row['Jenis Project']) ? trim($row['Jenis Project']) : null;
                $lokasi = isset($row['Lokasi']) ? trim($row['Lokasi']) : null;
                $status = strtolower(trim($row['Status']));
                $featured = isset($row['Featured']) ? (strtolower(trim($row['Featured'])) === 'ya' ? 1 : 0) : 0;
                $tanggal = isset($row['Tanggal']) ? date('Y-m-d', strtotime($row['Tanggal'])) : date('Y-m-d');
                
                // Validate rating
                if ($rating < 1 || $rating > 5) {
                    throw new Exception("Row $rowNum: Rating harus antara 1-5");
                }
                
                // Validate status
                $validStatuses = ['pending', 'approved', 'featured', 'arsip'];
                if (!in_array($status, $validStatuses)) {
                    throw new Exception("Row $rowNum: Status tidak valid. Gunakan: " . implode(', ', $validStatuses));
                }
                
                // Insert into database
                $stmt = $conn->prepare("
                    INSERT INTO testimoni (
                        nama_client, rating, testimoni, jenis_project, lokasi,
                        status_testimoni, featured, tanggal_testimoni, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->bind_param(
                    "sissssis",
                    $nama_client, $rating, $testimoni, $jenis_project, $lokasi,
                    $status, $featured, $tanggal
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
        log_activity($conn, 'import', 'Testimoni', "Import $imported data testimoni dari file");
        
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
                'Nama Client' => $rowData['nama client'] ?? $rowData['nama_client'] ?? '',
                'Rating' => $rowData['rating'] ?? '',
                'Testimoni' => $rowData['testimoni'] ?? '',
                'Jenis Project' => $rowData['jenis project'] ?? $rowData['jenis_project'] ?? '',
                'Lokasi' => $rowData['lokasi'] ?? '',
                'Status' => $rowData['status'] ?? $rowData['status_testimoni'] ?? '',
                'Featured' => $rowData['featured'] ?? '',
                'Tanggal' => $rowData['tanggal'] ?? $rowData['tanggal_testimoni'] ?? ''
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
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'featured' => 'Featured',
        'arsip' => 'Arsip'
    ];
    return $statusMap[$status] ?? $status;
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