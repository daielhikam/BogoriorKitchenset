<?php
// api/paket.php - API untuk Management Paket Layanan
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
        get_all_paket($conn);
        break;
        
    case 'get_all_for_reorder':
        get_all_paket_for_reorder($conn);
        break;
        
    case 'get_by_id':
        get_paket_by_id($conn);
        break;
        
    case 'create':
        create_paket($conn);
        break;
        
    case 'update':
        update_paket($conn);
        break;
        
    case 'delete':
        delete_paket($conn);
        break;
        
    case 'bulk_update_status':
        bulk_update_status($conn);
        break;
        
    case 'bulk_activate':
        bulk_activate($conn);
        break;
        
    case 'bulk_deactivate':
        bulk_deactivate($conn);
        break;
        
    case 'bulk_toggle_popular':
        bulk_toggle_popular($conn);
        break;
        
    case 'reorder':
        reorder_paket($conn);
        break;
        
    case 'update_prices':
        update_prices($conn);
        break;
        
    case 'activate_all':
        activate_all($conn);
        break;
        
    case 'deactivate_all':
        deactivate_all($conn);
        break;
        
    case 'stats':
        get_paket_stats($conn);
        break;
        
    case 'export':
        export_paket($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_paket($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $jenis = isset($_GET['jenis']) ? trim($_GET['jenis']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $popular = isset($_GET['popular']) ? trim($_GET['popular']) : '';
        $priceFrom = isset($_GET['priceFrom']) ? trim($_GET['priceFrom']) : '';
        $priceTo = isset($_GET['priceTo']) ? trim($_GET['priceTo']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_paket LIKE ? OR slug_paket LIKE ? OR deskripsi_singkat LIKE ? OR deskripsi_lengkap LIKE ? OR fitur LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 5; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($jenis)) {
            $whereConditions[] = "jenis_layanan = ?";
            $params[] = $jenis;
            $types .= 's';
        }
        
        if ($status !== '') {
            $whereConditions[] = "aktif = ?";
            $params[] = $status;
            $types .= 'i';
        }
        
        if ($popular !== '') {
            $whereConditions[] = "popular = ?";
            $params[] = $popular;
            $types .= 'i';
        }
        
        if (!empty($priceFrom)) {
            $whereConditions[] = "harga_mulai >= ?";
            $params[] = $priceFrom;
            $types .= 'i';
        }
        
        if (!empty($priceTo)) {
            $whereConditions[] = "harga_mulai <= ?";
            $params[] = $priceTo;
            $types .= 'i';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM paket_layanan $whereClause";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "SELECT * FROM paket_layanan $whereClause ORDER BY urutan ASC, created_at DESC LIMIT ? OFFSET ?";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $paketData = [];
        while ($row = $result->fetch_assoc()) {
            $paketData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $paketData,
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
            'message' => 'Error fetching paket data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_all_paket_for_reorder($conn) {
    try {
        $query = "SELECT * FROM paket_layanan ORDER BY urutan ASC, created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $paketData = [];
        while ($row = $result->fetch_assoc()) {
            $paketData[] = $row;
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $paketData
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching paket data for reorder',
            'error' => $e->getMessage()
        ]);
    }
}

function get_paket_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID paket tidak valid');
        }
        
        $stmt = $conn->prepare("SELECT * FROM paket_layanan WHERE id_paket = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Paket tidak ditemukan');
        }
        
        $paket = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $paket
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_paket($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_paket', 'slug_paket', 'jenis_layanan', 'harga_mulai', 'deskripsi_singkat'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Prepare data
        $nama_paket = trim($input['nama_paket']);
        $slug_paket = trim($input['slug_paket']);
        $jenis_layanan = trim($input['jenis_layanan']);
        $harga_mulai = (int)$input['harga_mulai'];
        $deskripsi_singkat = trim($input['deskripsi_singkat']);
        $deskripsi_lengkap = isset($input['deskripsi_lengkap']) ? trim($input['deskripsi_lengkap']) : null;
        $fitur = isset($input['fitur']) ? trim($input['fitur']) : null;
        $spesifikasi = isset($input['spesifikasi']) ? trim($input['spesifikasi']) : null;
        $gambar_paket = isset($input['gambar_paket']) ? trim($input['gambar_paket']) : null;
        $aktif = isset($input['aktif']) ? (int)$input['aktif'] : 1;
        $popular = isset($input['popular']) ? (int)$input['popular'] : 0;
        $urutan = isset($input['urutan']) ? (int)$input['urutan'] : 0;
        
        // Validate jenis layanan
        $validJenis = ['custom', 'premium', 'renovasi', 'interior'];
        if (!in_array($jenis_layanan, $validJenis)) {
            throw new Exception('Jenis layanan tidak valid');
        }
        
        // Validate slug uniqueness
        $stmt = $conn->prepare("SELECT id_paket FROM paket_layanan WHERE slug_paket = ?");
        $stmt->bind_param("s", $slug_paket);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception('Slug sudah digunakan, silakan gunakan slug lain');
        }
        $stmt->close();
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO paket_layanan (
                nama_paket, slug_paket, jenis_layanan, harga_mulai, 
                deskripsi_singkat, deskripsi_lengkap, fitur, spesifikasi,
                gambar_paket, aktif, popular, urutan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "sssisssssiii", 
            $nama_paket, $slug_paket, $jenis_layanan, $harga_mulai,
            $deskripsi_singkat, $deskripsi_lengkap, $fitur, $spesifikasi,
            $gambar_paket, $aktif, $popular, $urutan
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan data paket');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'create', 'Paket', "Tambah paket baru: $nama_paket");
        
        echo json_encode([
            'success' => true,
            'message' => 'Paket berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_paket($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID paket tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_paket', 'slug_paket', 'jenis_layanan', 'harga_mulai', 'deskripsi_singkat'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT * FROM paket_layanan WHERE id_paket = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('Paket tidak ditemukan');
        }
        
        // Prepare data
        $nama_paket = trim($input['nama_paket']);
        $slug_paket = trim($input['slug_paket']);
        $jenis_layanan = trim($input['jenis_layanan']);
        $harga_mulai = (int)$input['harga_mulai'];
        $deskripsi_singkat = trim($input['deskripsi_singkat']);
        $deskripsi_lengkap = isset($input['deskripsi_lengkap']) ? trim($input['deskripsi_lengkap']) : null;
        $fitur = isset($input['fitur']) ? trim($input['fitur']) : null;
        $spesifikasi = isset($input['spesifikasi']) ? trim($input['spesifikasi']) : null;
        $gambar_paket = isset($input['gambar_paket']) ? trim($input['gambar_paket']) : null;
        $aktif = isset($input['aktif']) ? (int)$input['aktif'] : 1;
        $popular = isset($input['popular']) ? (int)$input['popular'] : 0;
        $urutan = isset($input['urutan']) ? (int)$input['urutan'] : 0;
        
        // Validate jenis layanan
        $validJenis = ['custom', 'premium', 'renovasi', 'interior'];
        if (!in_array($jenis_layanan, $validJenis)) {
            throw new Exception('Jenis layanan tidak valid');
        }
        
        // Validate slug uniqueness (excluding current record)
        $stmt = $conn->prepare("SELECT id_paket FROM paket_layanan WHERE slug_paket = ? AND id_paket != ?");
        $stmt->bind_param("si", $slug_paket, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception('Slug sudah digunakan, silakan gunakan slug lain');
        }
        $stmt->close();
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE paket_layanan SET
                nama_paket = ?, slug_paket = ?, jenis_layanan = ?, harga_mulai = ?,
                deskripsi_singkat = ?, deskripsi_lengkap = ?, fitur = ?, spesifikasi = ?,
                gambar_paket = ?, aktif = ?, popular = ?, urutan = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id_paket = ?
        ");
        
        $stmt->bind_param(
            "sssisssssiiii", 
            $nama_paket, $slug_paket, $jenis_layanan, $harga_mulai,
            $deskripsi_singkat, $deskripsi_lengkap, $fitur, $spesifikasi,
            $gambar_paket, $aktif, $popular, $urutan, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data paket');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Paket', "Update data paket: $nama_paket");
        
        echo json_encode([
            'success' => true,
            'message' => 'Paket berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function delete_paket($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID paket tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT nama_paket FROM paket_layanan WHERE id_paket = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Paket tidak ditemukan');
        }
        
        $paket = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM paket_layanan WHERE id_paket = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus paket');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Paket', "Hapus paket: {$paket['nama_paket']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Paket berhasil dihapus'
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
        
        if (!isset($input['aktif'])) {
            throw new Exception('Status harus diisi');
        }
        
        $ids = array_map('intval', $input['ids']);
        $aktif = (int)$input['aktif'];
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE paket_layanan SET aktif = ?, updated_at = CURRENT_TIMESTAMP WHERE id_paket IN ($placeholders)");
        
        $params = array_merge([$aktif], $ids);
        $stmt->bind_param(str_repeat('i', count($params)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate status paket');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Get status text for logging
        $statusText = $aktif ? 'Aktif' : 'Non-Aktif';
        
        // Log activity
        log_activity($conn, 'update', 'Paket', "Update status $updatedCount paket ke: $statusText");
        
        echo json_encode([
            'success' => true,
            'message' => "Status $updatedCount paket berhasil diupdate ke $statusText",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_activate($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk diaktifkan');
        }
        
        $ids = array_map('intval', $input['ids']);
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE paket_layanan SET aktif = 1, updated_at = CURRENT_TIMESTAMP WHERE id_paket IN ($placeholders)");
        
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengaktifkan paket');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Paket', "Aktifkan $updatedCount paket secara massal");
        
        echo json_encode([
            'success' => true,
            'message' => "$updatedCount paket berhasil diaktifkan",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_deactivate($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dinonaktifkan');
        }
        
        $ids = array_map('intval', $input['ids']);
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE paket_layanan SET aktif = 0, updated_at = CURRENT_TIMESTAMP WHERE id_paket IN ($placeholders)");
        
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menonaktifkan paket');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Paket', "Nonaktifkan $updatedCount paket secara massal");
        
        echo json_encode([
            'success' => true,
            'message' => "$updatedCount paket berhasil dinonaktifkan",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_toggle_popular($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk diupdate');
        }
        
        $ids = array_map('intval', $input['ids']);
        
        // Get current popular status for each paket
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("SELECT id_paket, popular FROM paket_layanan WHERE id_paket IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $updateData = [];
        while ($row = $result->fetch_assoc()) {
            $updateData[] = [
                'id_paket' => $row['id_paket'],
                'popular' => $row['popular'] ? 0 : 1
            ];
        }
        $stmt->close();
        
        // Update each paket
        $updatedCount = 0;
        foreach ($updateData as $data) {
            $stmt = $conn->prepare("UPDATE paket_layanan SET popular = ?, updated_at = CURRENT_TIMESTAMP WHERE id_paket = ?");
            $stmt->bind_param("ii", $data['popular'], $data['id_paket']);
            if ($stmt->execute()) {
                $updatedCount++;
            }
            $stmt->close();
        }
        
        // Log activity
        log_activity($conn, 'update', 'Paket', "Toggle popular $updatedCount paket secara massal");
        
        echo json_encode([
            'success' => true,
            'message' => "Status popular $updatedCount paket berhasil diubah",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function reorder_paket($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['items']) || !is_array($input['items']) || empty($input['items'])) {
            throw new Exception('Tidak ada data untuk disimpan');
        }
        
        $conn->begin_transaction();
        
        foreach ($input['items'] as $item) {
            $id_paket = (int)$item['id_paket'];
            $urutan = (int)$item['urutan'];
            
            $stmt = $conn->prepare("UPDATE paket_layanan SET urutan = ?, updated_at = CURRENT_TIMESTAMP WHERE id_paket = ?");
            $stmt->bind_param("ii", $urutan, $id_paket);
            
            if (!$stmt->execute()) {
                throw new Exception('Gagal menyimpan urutan');
            }
            
            $stmt->close();
        }
        
        $conn->commit();
        
        // Log activity
        log_activity($conn, 'update', 'Paket', 'Update urutan tampil paket');
        
        echo json_encode([
            'success' => true,
            'message' => 'Urutan paket berhasil diperbarui'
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

function update_prices($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['update_type']) || !isset($input['update_value']) || !isset($input['update_direction'])) {
            throw new Exception('Parameter update tidak lengkap');
        }
        
        $updateType = $input['update_type'];
        $updateValue = (float)$input['update_value'];
        $updateDirection = $input['update_direction'];
        $filter = isset($input['filter']) ? $input['filter'] : 'all';
        
        if ($updateValue <= 0) {
            throw new Exception('Nilai update harus lebih dari 0');
        }
        
        // Build WHERE clause
        $whereClause = '';
        $params = [];
        $types = '';
        
        if ($filter !== 'all') {
            $whereClause = 'WHERE jenis_layanan = ?';
            $params[] = $filter;
            $types = 's';
        }
        
        // Get current prices
        $query = "SELECT id_paket, harga_mulai FROM paket_layanan $whereClause";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $updateData = [];
        while ($row = $result->fetch_assoc()) {
            $currentPrice = (float)$row['harga_mulai'];
            $newPrice = $currentPrice;
            
            if ($updateType === 'percentage') {
                if ($updateDirection === 'increase') {
                    $newPrice = $currentPrice * (1 + ($updateValue / 100));
                } else {
                    $newPrice = $currentPrice * (1 - ($updateValue / 100));
                }
            } else {
                if ($updateDirection === 'increase') {
                    $newPrice = $currentPrice + $updateValue;
                } else {
                    $newPrice = max(0, $currentPrice - $updateValue);
                }
            }
            
            $updateData[] = [
                'id_paket' => $row['id_paket'],
                'harga_mulai' => round($newPrice)
            ];
        }
        
        $stmt->close();
        
        // Update prices
        $conn->begin_transaction();
        $updatedCount = 0;
        
        foreach ($updateData as $data) {
            $stmt = $conn->prepare("UPDATE paket_layanan SET harga_mulai = ?, updated_at = CURRENT_TIMESTAMP WHERE id_paket = ?");
            $stmt->bind_param("di", $data['harga_mulai'], $data['id_paket']);
            
            if ($stmt->execute()) {
                $updatedCount++;
            }
            
            $stmt->close();
        }
        
        $conn->commit();
        
        // Log activity
        log_activity($conn, 'update', 'Paket', "Update harga $updatedCount paket");
        
        echo json_encode([
            'success' => true,
            'message' => "Harga $updatedCount paket berhasil diperbarui",
            'updated' => $updatedCount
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

function activate_all($conn) {
    try {
        $stmt = $conn->prepare("UPDATE paket_layanan SET aktif = 1, updated_at = CURRENT_TIMESTAMP");
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengaktifkan semua paket');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Paket', 'Aktifkan semua paket');
        
        echo json_encode([
            'success' => true,
            'message' => 'Semua paket berhasil diaktifkan',
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function deactivate_all($conn) {
    try {
        $stmt = $conn->prepare("UPDATE paket_layanan SET aktif = 0, updated_at = CURRENT_TIMESTAMP");
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menonaktifkan semua paket');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Paket', 'Nonaktifkan semua paket');
        
        echo json_encode([
            'success' => true,
            'message' => 'Semua paket berhasil dinonaktifkan',
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_paket_stats($conn) {
    try {
        // Total paket
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM paket_layanan");
        $totalPaket = $totalResult->fetch_assoc()['total'];
        
        // Active paket
        $activeResult = $conn->query("SELECT COUNT(*) as total FROM paket_layanan WHERE aktif = 1");
        $activePaket = $activeResult->fetch_assoc()['total'];
        
        // Popular paket
        $popularResult = $conn->query("SELECT COUNT(*) as total FROM paket_layanan WHERE popular = 1");
        $popularPaket = $popularResult->fetch_assoc()['total'];
        
        // Average price
        $avgResult = $conn->query("SELECT AVG(harga_mulai) as avg FROM paket_layanan");
        $avgPrice = $avgResult->fetch_assoc()['avg'] ?: 0;
        
        // Distribution by type
        $jenisResult = $conn->query("
            SELECT jenis_layanan, COUNT(*) as count
            FROM paket_layanan
            GROUP BY jenis_layanan
        ");
        
        $jenisData = [
            'custom' => 0,
            'premium' => 0,
            'renovasi' => 0,
            'interior' => 0
        ];
        
        while ($row = $jenisResult->fetch_assoc()) {
            $jenisData[$row['jenis_layanan']] = (int)$row['count'];
        }
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_paket' => (int)$totalPaket,
                'paket_aktif' => (int)$activePaket,
                'paket_popular' => (int)$popularPaket,
                'harga_rata_rata' => (int)$avgPrice,
                'jenis' => $jenisData
            ],
            'chart_data' => $jenisData
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching stats',
            'error' => $e->getMessage()
        ]);
    }
}

function export_paket($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $jenis = isset($_GET['jenis']) ? trim($_GET['jenis']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $popular = isset($_GET['popular']) ? trim($_GET['popular']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_paket LIKE ? OR slug_paket LIKE ? OR deskripsi_singkat LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 3; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($jenis)) {
            $whereConditions[] = "jenis_layanan = ?";
            $params[] = $jenis;
            $types .= 's';
        }
        
        if ($status !== '') {
            $whereConditions[] = "aktif = ?";
            $params[] = $status;
            $types .= 'i';
        }
        
        if ($popular !== '') {
            $whereConditions[] = "popular = ?";
            $params[] = $popular;
            $types .= 'i';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "SELECT * FROM paket_layanan $whereClause ORDER BY urutan ASC, created_at DESC";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'ID' => $row['id_paket'],
                'Nama Paket' => $row['nama_paket'],
                'Slug' => $row['slug_paket'],
                'Jenis Layanan' => get_jenis_text($row['jenis_layanan']),
                'Harga Mulai' => $row['harga_mulai'],
                'Deskripsi Singkat' => $row['deskripsi_singkat'],
                'Status' => $row['aktif'] ? 'Aktif' : 'Non-Aktif',
                'Popular' => $row['popular'] ? 'Popular' : 'Tidak',
                'Urutan' => $row['urutan'],
                'Tanggal Dibuat' => date('d/m/Y', strtotime($row['created_at']))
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
        log_activity($conn, 'export', 'Paket', "Export data paket ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="paket_layanan_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="10" style="background:#4CAF50;color:white;font-size:16px;">DATA PAKET LAYANAN BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>ID</th><th>Nama Paket</th><th>Slug</th><th>Jenis Layanan</th><th>Harga Mulai</th><th>Deskripsi Singkat</th><th>Status</th><th>Popular</th><th>Urutan</th><th>Tanggal Dibuat</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="paket_layanan_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Nama Paket', 'Slug', 'Jenis Layanan', 'Harga Mulai', 'Deskripsi Singkat', 'Status', 'Popular', 'Urutan', 'Tanggal Dibuat']);
    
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
    header('Content-Disposition: attachment; filename="paket_layanan_bogorior.pdf"');
    
    $html = '
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #333; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #4CAF50; color: white; padding: 10px; text-align: left; }
            td { padding: 8px; border: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f2f2f2; }
        </style>
    </head>
    <body>
        <h1>DATA PAKET LAYANAN BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>ID</th><th>Nama Paket</th><th>Slug</th><th>Jenis Layanan</th>
                <th>Harga Mulai</th><th>Deskripsi Singkat</th><th>Status</th>
                <th>Popular</th><th>Urutan</th><th>Tanggal Dibuat</th>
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
function get_jenis_text($jenis) {
    $jenisMap = [
        'custom' => 'Custom',
        'premium' => 'Premium',
        'renovasi' => 'Renovasi',
        'interior' => 'Interior'
    ];
    return $jenisMap[$jenis] ?? $jenis;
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