<?php
// api/faq.php - API untuk Management FAQ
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
        get_all_faq($conn);
        break;
        
    case 'get_by_id':
        get_faq_by_id($conn);
        break;
        
    case 'get_by_category':
        get_faq_by_category($conn);
        break;
        
    case 'create':
        create_faq($conn);
        break;
        
    case 'update':
        update_faq($conn);
        break;
        
    case 'update_order':
        update_faq_order($conn);
        break;
        
    case 'delete':
        delete_faq($conn);
        break;
        
    case 'bulk_delete':
        bulk_delete_faq($conn);
        break;
        
    case 'bulk_update_status':
        bulk_update_status($conn);
        break;
        
    case 'stats':
        get_faq_stats($conn);
        break;
        
    case 'export':
        export_faq($conn);
        break;
        
    case 'import':
        import_faq($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_faq($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(pertanyaan LIKE ? OR jawaban LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'ss';
        }
        
        if (!empty($kategori)) {
            $whereConditions[] = "kategori = ?";
            $params[] = $kategori;
            $types .= 's';
        }
        
        if ($status !== '') {
            $whereConditions[] = "aktif = ?";
            $params[] = $status;
            $types .= 'i';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM faq $whereClause";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "SELECT * FROM faq $whereClause ORDER BY urutan ASC, created_at DESC LIMIT ? OFFSET ?";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $faqData = [];
        while ($row = $result->fetch_assoc()) {
            $faqData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $faqData,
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
            'message' => 'Error fetching FAQ data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_faq_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID FAQ tidak valid');
        }
        
        $stmt = $conn->prepare("SELECT * FROM faq WHERE id_faq = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('FAQ tidak ditemukan');
        }
        
        $faq = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $faq
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_faq_by_category($conn) {
    try {
        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
        
        if (empty($kategori)) {
            throw new Exception('Kategori harus diisi');
        }
        
        $stmt = $conn->prepare("SELECT * FROM faq WHERE kategori = ? AND aktif = 1 ORDER BY urutan ASC");
        $stmt->bind_param("s", $kategori);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $faqData = [];
        while ($row = $result->fetch_assoc()) {
            $faqData[] = $row;
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $faqData
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_faq($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['pertanyaan', 'jawaban', 'kategori'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Prepare data
        $pertanyaan = trim($input['pertanyaan']);
        $jawaban = trim($input['jawaban']);
        $kategori = trim($input['kategori']);
        $urutan = isset($input['urutan']) ? (int)$input['urutan'] : 0;
        $aktif = isset($input['aktif']) ? (int)$input['aktif'] : 1;
        
        // Validate kategori
        $validKategori = ['layanan', 'pembayaran', 'garansi', 'pemasangan', 'material', 'umum'];
        if (!in_array($kategori, $validKategori)) {
            throw new Exception('Kategori tidak valid');
        }
        
        // If urutan is 0, get the next available order
        if ($urutan === 0) {
            $stmt = $conn->prepare("SELECT MAX(urutan) as max_order FROM faq WHERE kategori = ?");
            $stmt->bind_param("s", $kategori);
            $stmt->execute();
            $result = $stmt->get_result();
            $maxOrder = $result->fetch_assoc()['max_order'] ?: 0;
            $urutan = $maxOrder + 1;
            $stmt->close();
        }
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO faq (
                pertanyaan, jawaban, kategori, urutan, aktif
            ) VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "sssii", 
            $pertanyaan, $jawaban, $kategori, $urutan, $aktif
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan data FAQ');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'create', 'FAQ', "Tambah FAQ baru: $pertanyaan");
        
        echo json_encode([
            'success' => true,
            'message' => 'FAQ berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_faq($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID FAQ tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['pertanyaan', 'jawaban', 'kategori'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT * FROM faq WHERE id_faq = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('FAQ tidak ditemukan');
        }
        
        // Prepare data
        $pertanyaan = trim($input['pertanyaan']);
        $jawaban = trim($input['jawaban']);
        $kategori = trim($input['kategori']);
        $urutan = isset($input['urutan']) ? (int)$input['urutan'] : $currentData['urutan'];
        $aktif = isset($input['aktif']) ? (int)$input['aktif'] : $currentData['aktif'];
        
        // Validate kategori
        $validKategori = ['layanan', 'pembayaran', 'garansi', 'pemasangan', 'material', 'umum'];
        if (!in_array($kategori, $validKategori)) {
            throw new Exception('Kategori tidak valid');
        }
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE faq SET
                pertanyaan = ?, jawaban = ?, kategori = ?, urutan = ?, aktif = ?
            WHERE id_faq = ?
        ");
        
        $stmt->bind_param(
            "sssiii", 
            $pertanyaan, $jawaban, $kategori, $urutan, $aktif, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data FAQ');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'FAQ', "Update data FAQ: $pertanyaan");
        
        echo json_encode([
            'success' => true,
            'message' => 'FAQ berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_faq_order($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['orders']) || !is_array($input['orders'])) {
            throw new Exception('Data urutan tidak valid');
        }
        
        $conn->begin_transaction();
        
        foreach ($input['orders'] as $order) {
            if (!isset($order['id']) || !isset($order['urutan'])) {
                continue;
            }
            
            $id = (int)$order['id'];
            $urutan = (int)$order['urutan'];
            
            $stmt = $conn->prepare("UPDATE faq SET urutan = ? WHERE id_faq = ?");
            $stmt->bind_param("ii", $urutan, $id);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->commit();
        
        // Log activity
        log_activity($conn, 'update', 'FAQ', 'Update urutan FAQ');
        
        echo json_encode([
            'success' => true,
            'message' => 'Urutan FAQ berhasil diupdate'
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

function delete_faq($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID FAQ tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT pertanyaan FROM faq WHERE id_faq = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('FAQ tidak ditemukan');
        }
        
        $faq = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM faq WHERE id_faq = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus FAQ');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'FAQ', "Hapus FAQ: {$faq['pertanyaan']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'FAQ berhasil dihapus'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_delete_faq($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dihapus');
        }
        
        // Get questions for logging
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT GROUP_CONCAT(pertanyaan) as questions FROM faq WHERE id_faq IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        $questions = $result->fetch_assoc()['questions'] ?? '';
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM faq WHERE id_faq IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus data FAQ');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'FAQ', "Hapus $deletedCount FAQ secara massal: $questions");
        
        echo json_encode([
            'success' => true,
            'message' => "$deletedCount FAQ berhasil dihapus",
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
        
        if (!isset($input['aktif'])) {
            throw new Exception('Status harus diisi');
        }
        
        $ids = array_map('intval', $input['ids']);
        $status = (int)$input['aktif'];
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE faq SET aktif = ? WHERE id_faq IN ($placeholders)");
        
        $params = array_merge([$status], $ids);
        $stmt->bind_param(str_repeat('i', count($params)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate status FAQ');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Get status text for logging
        $statusText = $status ? 'Aktif' : 'Non-Aktif';
        
        // Log activity
        log_activity($conn, 'update', 'FAQ', "Update status $updatedCount FAQ ke: $statusText");
        
        echo json_encode([
            'success' => true,
            'message' => "Status $updatedCount FAQ berhasil diupdate ke $statusText",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_faq_stats($conn) {
    try {
        // Total FAQ
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM faq");
        $totalFaq = $totalResult->fetch_assoc()['total'];
        
        // Active FAQ
        $activeResult = $conn->query("SELECT COUNT(*) as total FROM faq WHERE aktif = 1");
        $activeFaq = $activeResult->fetch_assoc()['total'];
        
        // FAQ by category
        $categoryResult = $conn->query("
            SELECT kategori, COUNT(*) as count
            FROM faq
            GROUP BY kategori
            ORDER BY count DESC
        ");
        
        $categoryData = [];
        while ($row = $categoryResult->fetch_assoc()) {
            $categoryData[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_faq' => (int)$totalFaq,
                'active_faq' => (int)$activeFaq,
                'inactive_faq' => (int)($totalFaq - $activeFaq),
                'category_data' => $categoryData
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

function export_faq($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($kategori)) {
            $whereConditions[] = "kategori = ?";
            $params[] = $kategori;
            $types .= 's';
        }
        
        if ($status !== '') {
            $whereConditions[] = "aktif = ?";
            $params[] = $status;
            $types .= 'i';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "SELECT * FROM faq $whereClause ORDER BY kategori, urutan";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'ID' => $row['id_faq'],
                'Pertanyaan' => $row['pertanyaan'],
                'Jawaban' => strip_tags($row['jawaban']),
                'Kategori' => get_kategori_text($row['kategori']),
                'Urutan' => $row['urutan'],
                'Status' => $row['aktif'] ? 'Aktif' : 'Non-Aktif',
                'Tanggal Dibuat' => date('d/m/Y H:i', strtotime($row['created_at'])),
                'Tanggal Diupdate' => date('d/m/Y H:i', strtotime($row['updated_at']))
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
        log_activity($conn, 'export', 'FAQ', "Export data FAQ ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="faq_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="7" style="background:#4CAF50;color:white;font-size:16px;">DATA FAQ BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>ID</th><th>Pertanyaan</th><th>Jawaban</th><th>Kategori</th><th>Urutan</th><th>Status</th><th>Tanggal Dibuat</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="faq_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Pertanyaan', 'Jawaban', 'Kategori', 'Urutan', 'Status', 'Tanggal Dibuat']);
    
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
    header('Content-Disposition: attachment; filename="faq_bogorior.pdf"');
    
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
            .faq-answer { max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        </style>
    </head>
    <body>
        <h1>DATA FAQ BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>ID</th><th>Pertanyaan</th><th>Jawaban</th><th>Kategori</th>
                <th>Urutan</th><th>Status</th><th>Tanggal Dibuat</th>
            </tr>';
    
    foreach ($data as $row) {
        $html .= '<tr>';
        foreach ($row as $key => $cell) {
            if ($key === 'Jawaban') {
                $html .= '<td class="faq-answer">' . htmlspecialchars($cell) . '</td>';
            } else {
                $html .= '<td>' . htmlspecialchars($cell) . '</td>';
            }
        }
        $html .= '</tr>';
    }
    
    $html .= '</table></body></html>';
    
    echo $html;
    exit();
}

function import_faq($conn) {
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
                $required = ['Pertanyaan', 'Jawaban', 'Kategori'];
                foreach ($required as $field) {
                    if (empty($row[$field])) {
                        throw new Exception("Row $rowNum: Field $field harus diisi");
                    }
                }
                
                // Prepare data
                $pertanyaan = trim($row['Pertanyaan']);
                $jawaban = trim($row['Jawaban']);
                $kategori = strtolower(trim($row['Kategori']));
                $urutan = isset($row['Urutan']) ? (int)$row['Urutan'] : 0;
                $aktif = isset($row['Status']) && strtolower(trim($row['Status'])) === 'aktif' ? 1 : 0;
                
                // Validate kategori
                $validKategori = ['layanan', 'pembayaran', 'garansi', 'pemasangan', 'material', 'umum'];
                if (!in_array($kategori, $validKategori)) {
                    throw new Exception("Row $rowNum: Kategori tidak valid. Gunakan: " . implode(', ', $validKategori));
                }
                
                // If urutan is 0, get the next available order
                if ($urutan === 0) {
                    $stmt = $conn->prepare("SELECT MAX(urutan) as max_order FROM faq WHERE kategori = ?");
                    $stmt->bind_param("s", $kategori);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $maxOrder = $result->fetch_assoc()['max_order'] ?: 0;
                    $urutan = $maxOrder + 1;
                    $stmt->close();
                }
                
                // Insert into database
                $stmt = $conn->prepare("
                    INSERT INTO faq (
                        pertanyaan, jawaban, kategori, urutan, aktif
                    ) VALUES (?, ?, ?, ?, ?)
                ");
                
                $stmt->bind_param(
                    "sssii", 
                    $pertanyaan, $jawaban, $kategori, $urutan, $aktif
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
        log_activity($conn, 'import', 'FAQ', "Import $imported data FAQ dari file");
        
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
                'Pertanyaan' => $rowData['pertanyaan'] ?? '',
                'Jawaban' => $rowData['jawaban'] ?? '',
                'Kategori' => $rowData['kategori'] ?? '',
                'Urutan' => $rowData['urutan'] ?? '0',
                'Status' => $rowData['status'] ?? 'Aktif'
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
function get_kategori_text($kategori) {
    $kategoriMap = [
        'layanan' => 'Layanan',
        'pembayaran' => 'Pembayaran',
        'garansi' => 'Garansi',
        'pemasangan' => 'Pemasangan',
        'material' => 'Material',
        'umum' => 'Umum'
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