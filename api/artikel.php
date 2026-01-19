<?php
// api/artikel.php - API untuk Management Artikel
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
        get_all_artikel($conn);
        break;
        
    case 'get_by_id':
        get_artikel_by_id($conn);
        break;
        
    case 'create':
        create_artikel($conn);
        break;
        
    case 'update':
        update_artikel($conn);
        break;
        
    case 'delete':
        delete_artikel($conn);
        break;
        
    case 'bulk_delete':
        bulk_delete_artikel($conn);
        break;
        
    case 'bulk_update_status':
        bulk_update_status($conn);
        break;
        
    case 'bulk_toggle_featured':
        bulk_toggle_featured($conn);
        break;
        
    case 'stats':
        get_artikel_stats($conn);
        break;
        
    case 'export':
        export_artikel($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_artikel($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        $view = isset($_GET['view']) ? $_GET['view'] : 'grid';
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
        $featured = isset($_GET['featured']) ? trim($_GET['featured']) : '';
        $dateFrom = isset($_GET['dateFrom']) ? trim($_GET['dateFrom']) : '';
        $dateTo = isset($_GET['dateTo']) ? trim($_GET['dateTo']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(judul_artikel LIKE ? OR konten LIKE ? OR excerpt LIKE ? OR penulis LIKE ? OR tags LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 5; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status_artikel = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($kategori)) {
            $whereConditions[] = "kategori = ?";
            $params[] = $kategori;
            $types .= 's';
        }
        
        if ($featured !== '') {
            $whereConditions[] = "featured = ?";
            $params[] = $featured;
            $types .= 'i';
        }
        
        if (!empty($dateFrom)) {
            $whereConditions[] = "DATE(tanggal_publish) >= ?";
            $params[] = $dateFrom;
            $types .= 's';
        }
        
        if (!empty($dateTo)) {
            $whereConditions[] = "DATE(tanggal_publish) <= ?";
            $params[] = $dateTo;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM artikel $whereClause";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "SELECT * FROM artikel $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $artikelData = [];
        while ($row = $result->fetch_assoc()) {
            $artikelData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $artikelData,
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
            'message' => 'Error fetching artikel data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_artikel_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID artikel tidak valid');
        }
        
        $stmt = $conn->prepare("SELECT * FROM artikel WHERE id_artikel = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Artikel tidak ditemukan');
        }
        
        $artikel = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $artikel
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_artikel($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['judul_artikel', 'slug', 'konten', 'kategori', 'penulis'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Check if slug already exists
        $stmt = $conn->prepare("SELECT id_artikel FROM artikel WHERE slug = ?");
        $stmt->bind_param("s", $input['slug']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            throw new Exception('Slug sudah digunakan, gunakan slug lain');
        }
        $stmt->close();
        
        // Prepare data
        $judul_artikel = trim($input['judul_artikel']);
        $slug = trim($input['slug']);
        $konten = $input['konten'];
        $excerpt = isset($input['excerpt']) ? trim($input['excerpt']) : null;
        $gambar_utama = isset($input['gambar_utama']) ? trim($input['gambar_utama']) : null;
        $kategori = trim($input['kategori']);
        $tags = isset($input['tags']) ? trim($input['tags']) : null;
        $penulis = trim($input['penulis']);
        $status_artikel = isset($input['status_artikel']) ? trim($input['status_artikel']) : 'draft';
        $featured = isset($input['featured']) ? (int)$input['featured'] : 0;
        $tanggal_publish = isset($input['tanggal_publish']) && !empty($input['tanggal_publish']) ? trim($input['tanggal_publish']) : null;
        $meta_title = isset($input['meta_title']) ? trim($input['meta_title']) : null;
        $meta_description = isset($input['meta_description']) ? trim($input['meta_description']) : null;
        
        // Set tanggal_publish to now if not provided and status is publish
        if ($tanggal_publish === null && ($status_artikel === 'publish' || $status_artikel === 'featured')) {
            $tanggal_publish = date('Y-m-d');
        }
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO artikel (
                judul_artikel, slug, konten, excerpt, gambar_utama, 
                kategori, tags, penulis, status_artikel, featured, 
                tanggal_publish, meta_title, meta_description
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "sssssssssisss", 
            $judul_artikel, $slug, $konten, $excerpt, $gambar_utama,
            $kategori, $tags, $penulis, $status_artikel, $featured,
            $tanggal_publish, $meta_title, $meta_description
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan artikel');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'create', 'Artikel', "Tambah artikel baru: $judul_artikel");
        
        echo json_encode([
            'success' => true,
            'message' => 'Artikel berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_artikel($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID artikel tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['judul_artikel', 'slug', 'konten', 'kategori', 'penulis'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Check if slug already exists (excluding current artikel)
        $stmt = $conn->prepare("SELECT id_artikel FROM artikel WHERE slug = ? AND id_artikel != ?");
        $stmt->bind_param("si", $input['slug'], $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            throw new Exception('Slug sudah digunakan, gunakan slug lain');
        }
        $stmt->close();
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT judul_artikel FROM artikel WHERE id_artikel = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('Artikel tidak ditemukan');
        }
        
        // Prepare data
        $judul_artikel = trim($input['judul_artikel']);
        $slug = trim($input['slug']);
        $konten = $input['konten'];
        $excerpt = isset($input['excerpt']) ? trim($input['excerpt']) : null;
        $gambar_utama = isset($input['gambar_utama']) ? trim($input['gambar_utama']) : null;
        $kategori = trim($input['kategori']);
        $tags = isset($input['tags']) ? trim($input['tags']) : null;
        $penulis = trim($input['penulis']);
        $status_artikel = isset($input['status_artikel']) ? trim($input['status_artikel']) : 'draft';
        $featured = isset($input['featured']) ? (int)$input['featured'] : 0;
        $tanggal_publish = isset($input['tanggal_publish']) && !empty($input['tanggal_publish']) ? trim($input['tanggal_publish']) : null;
        $meta_title = isset($input['meta_title']) ? trim($input['meta_title']) : null;
        $meta_description = isset($input['meta_description']) ? trim($input['meta_description']) : null;
        
        // Set tanggal_publish to now if not provided and status is publish
        if ($tanggal_publish === null && ($status_artikel === 'publish' || $status_artikel === 'featured')) {
            $tanggal_publish = date('Y-m-d');
        }
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE artikel SET
                judul_artikel = ?, slug = ?, konten = ?, excerpt = ?, gambar_utama = ?,
                kategori = ?, tags = ?, penulis = ?, status_artikel = ?, featured = ?,
                tanggal_publish = ?, meta_title = ?, meta_description = ?
            WHERE id_artikel = ?
        ");
        
        $stmt->bind_param(
            "sssssssssisssi", 
            $judul_artikel, $slug, $konten, $excerpt, $gambar_utama,
            $kategori, $tags, $penulis, $status_artikel, $featured,
            $tanggal_publish, $meta_title, $meta_description, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate artikel');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Artikel', "Update artikel: $judul_artikel");
        
        echo json_encode([
            'success' => true,
            'message' => 'Artikel berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function delete_artikel($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID artikel tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT judul_artikel FROM artikel WHERE id_artikel = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Artikel tidak ditemukan');
        }
        
        $artikel = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM artikel WHERE id_artikel = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus artikel');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Artikel', "Hapus artikel: {$artikel['judul_artikel']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Artikel berhasil dihapus'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_delete_artikel($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dihapus');
        }
        
        // Get names for logging
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT GROUP_CONCAT(judul_artikel) as names FROM artikel WHERE id_artikel IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        $names = $result->fetch_assoc()['names'] ?? '';
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM artikel WHERE id_artikel IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus artikel');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Artikel', "Hapus $deletedCount artikel secara massal: $names");
        
        echo json_encode([
            'success' => true,
            'message' => "$deletedCount artikel berhasil dihapus",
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
        
        if (!isset($input['status_artikel']) || empty($input['status_artikel'])) {
            throw new Exception('Status harus diisi');
        }
        
        $ids = array_map('intval', $input['ids']);
        $status = trim($input['status_artikel']);
        
        // Validate status
        $validStatuses = ['draft', 'publish', 'featured', 'arsip'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception('Status tidak valid');
        }
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE artikel SET status_artikel = ? WHERE id_artikel IN ($placeholders)");
        
        $params = array_merge([$status], $ids);
        $stmt->bind_param(str_repeat('s', 1) . str_repeat('i', count($ids)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate status artikel');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Get status text for logging
        $statusText = get_status_text($status);
        
        // Log activity
        log_activity($conn, 'update', 'Artikel', "Update status $updatedCount artikel ke: $statusText");
        
        echo json_encode([
            'success' => true,
            'message' => "Status $updatedCount artikel berhasil diupdate ke $statusText",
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
        
        // Update database (toggle featured)
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE artikel SET featured = CASE WHEN featured = 1 THEN 0 ELSE 1 END WHERE id_artikel IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengubah status featured');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Artikel', "Toggle featured $updatedCount artikel");
        
        echo json_encode([
            'success' => true,
            'message' => "Status featured $updatedCount artikel berhasil diubah",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_artikel_stats($conn) {
    try {
        // Total artikel
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM artikel");
        $totalArtikel = $totalResult->fetch_assoc()['total'];
        
        // By status
        $statusResult = $conn->query("
            SELECT 
                status_artikel,
                COUNT(*) as count
            FROM artikel
            GROUP BY status_artikel
        ");
        
        $statusData = [];
        $publish = 0;
        $draft = 0;
        $featured = 0;
        $arsip = 0;
        
        while ($row = $statusResult->fetch_assoc()) {
            $statusData[$row['status_artikel']] = $row['count'];
            
            switch ($row['status_artikel']) {
                case 'publish':
                    $publish = $row['count'];
                    break;
                case 'draft':
                    $draft = $row['count'];
                    break;
                case 'featured':
                    $featured = $row['count'];
                    break;
                case 'arsip':
                    $arsip = $row['count'];
                    break;
            }
        }
        
        // Featured articles
        $featuredResult = $conn->query("SELECT COUNT(*) as total FROM artikel WHERE featured = 1");
        $featuredCount = $featuredResult->fetch_assoc()['total'];
        
        // Total views
        $viewsResult = $conn->query("SELECT SUM(views) as total FROM artikel");
        $totalViews = $viewsResult->fetch_assoc()['total'] ?? 0;
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_artikel' => (int)$totalArtikel,
                'publish' => (int)$publish,
                'draft' => (int)$draft,
                'featured' => (int)$featuredCount,
                'arsip' => (int)$arsip,
                'total_views' => (int)$totalViews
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

function export_artikel($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(judul_artikel LIKE ? OR konten LIKE ? OR penulis LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 3; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status_artikel = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($kategori)) {
            $whereConditions[] = "kategori = ?";
            $params[] = $kategori;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "SELECT * FROM artikel $whereClause ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'ID' => $row['id_artikel'],
                'Judul Artikel' => $row['judul_artikel'],
                'Slug' => $row['slug'],
                'Kategori' => get_kategori_text($row['kategori']),
                'Penulis' => $row['penulis'],
                'Status' => get_status_text($row['status_artikel']),
                'Featured' => $row['featured'] ? 'Ya' : 'Tidak',
                'Views' => $row['views'] ?? 0,
                'Tanggal Publish' => $row['tanggal_publish'] ? date('d/m/Y', strtotime($row['tanggal_publish'])) : '-',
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
        log_activity($conn, 'export', 'Artikel', "Export data artikel ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="artikel_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="10" style="background:#4CAF50;color:white;font-size:16px;">DATA ARTIKEL BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>ID</th><th>Judul Artikel</th><th>Slug</th><th>Kategori</th><th>Penulis</th><th>Status</th><th>Featured</th><th>Views</th><th>Tanggal Publish</th><th>Tanggal Dibuat</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="artikel_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Judul Artikel', 'Slug', 'Kategori', 'Penulis', 'Status', 'Featured', 'Views', 'Tanggal Publish', 'Tanggal Dibuat']);
    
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
    header('Content-Disposition: attachment; filename="artikel_bogorior.pdf"');
    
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
        <h1>DATA ARTIKEL BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>ID</th><th>Judul Artikel</th><th>Slug</th><th>Kategori</th>
                <th>Penulis</th><th>Status</th><th>Featured</th><th>Views</th>
                <th>Tanggal Publish</th><th>Tanggal Dibuat</th>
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
function get_status_text($status) {
    $statusMap = [
        'draft' => 'Draft',
        'publish' => 'Published',
        'featured' => 'Featured',
        'arsip' => 'Arsip'
    ];
    return $statusMap[$status] ?? $status;
}

function get_kategori_text($kategori) {
    $kategoriMap = [
        'tips_panduan' => 'Tips & Panduan',
        'desain_inspirasi' => 'Desain & Inspirasi',
        'perawatan_maintenance' => 'Perawatan & Maintenance',
        'material_finishing' => 'Material & Finishing',
        'tren_terbaru' => 'Tren Terbaru',
        'case_study' => 'Case Study'
    ];
    return $kategoriMap[$kategori] ?? $kategori;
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