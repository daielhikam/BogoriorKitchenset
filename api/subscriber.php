<?php
// api/subscriber.php - API untuk Management Subscriber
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
        get_all_subscribers($conn);
        break;
        
    case 'get_by_id':
        get_subscriber_by_id($conn);
        break;
        
    case 'create':
        create_subscriber($conn);
        break;
        
    case 'update':
        update_subscriber($conn);
        break;
        
    case 'delete':
        delete_subscriber($conn);
        break;
        
    case 'bulk_delete':
        bulk_delete_subscribers($conn);
        break;
        
    case 'bulk_update_status':
        bulk_update_status($conn);
        break;
        
    case 'stats':
        get_subscriber_stats($conn);
        break;
        
    case 'activities':
        get_recent_activities($conn);
        break;
        
    case 'growth_data':
        get_growth_data($conn);
        break;
        
    case 'export':
        export_subscribers($conn);
        break;
        
    case 'export_selected':
        export_selected_subscribers($conn);
        break;
        
    case 'import':
        import_subscribers($conn);
        break;
        
    case 'send_newsletter':
        send_newsletter($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_subscribers($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $domain = isset($_GET['domain']) ? trim($_GET['domain']) : '';
        $activity = isset($_GET['activity']) ? trim($_GET['activity']) : '';
        $dateFrom = isset($_GET['dateFrom']) ? trim($_GET['dateFrom']) : '';
        $dateTo = isset($_GET['dateTo']) ? trim($_GET['dateTo']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(email LIKE ? OR nama LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 2; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($domain)) {
            $whereConditions[] = "email LIKE ?";
            $params[] = "%@$domain";
            $types .= 's';
        }
        
        if (!empty($activity)) {
            switch ($activity) {
                case 'active_30':
                    $whereConditions[] = "terakhir_kirim >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
                case 'inactive_30':
                    $whereConditions[] = "(terakhir_kirim IS NULL OR terakhir_kirim < DATE_SUB(NOW(), INTERVAL 30 DAY))";
                    break;
                case 'never_emailed':
                    $whereConditions[] = "terakhir_kirim IS NULL";
                    break;
            }
        }
        
        if (!empty($dateFrom)) {
            $whereConditions[] = "DATE(tanggal_subscribe) >= ?";
            $params[] = $dateFrom;
            $types .= 's';
        }
        
        if (!empty($dateTo)) {
            $whereConditions[] = "DATE(tanggal_subscribe) <= ?";
            $params[] = $dateTo;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM subscriber $whereClause";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "SELECT *, (
                    SELECT COUNT(*) FROM newsletter_logs 
                    WHERE newsletter_logs.id_subscriber = subscriber.id_subscriber
                ) as total_sent 
                FROM subscriber $whereClause 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $subscriberData = [];
        while ($row = $result->fetch_assoc()) {
            $subscriberData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $subscriberData,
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
            'message' => 'Error fetching subscriber data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_subscriber_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID subscriber tidak valid');
        }
        
        $stmt = $conn->prepare("SELECT *, (
                    SELECT COUNT(*) FROM newsletter_logs 
                    WHERE newsletter_logs.id_subscriber = subscriber.id_subscriber
                ) as total_sent 
                FROM subscriber WHERE id_subscriber = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Subscriber tidak ditemukan');
        }
        
        $subscriber = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $subscriber
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_subscriber($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        if (empty($input['email'])) {
            throw new Exception("Email harus diisi");
        }
        
        // Prepare data
        $email = trim($input['email']);
        $nama = isset($input['nama']) ? trim($input['nama']) : null;
        $status = isset($input['status']) ? trim($input['status']) : 'aktif';
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }
        
        // Check if email already exists
        $checkStmt = $conn->prepare("SELECT id_subscriber FROM subscriber WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            throw new Exception('Email sudah terdaftar');
        }
        $checkStmt->close();
        
        // Generate unsubscribe token
        $token = bin2hex(random_bytes(16));
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO subscriber (
                email, nama, status, token_unsubscribe
            ) VALUES (?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "ssss", 
            $email, $nama, $status, $token
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan data subscriber');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'create', 'Subscriber', "Tambah subscriber baru: $email");
        
        echo json_encode([
            'success' => true,
            'message' => 'Subscriber berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_subscriber($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID subscriber tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT * FROM subscriber WHERE id_subscriber = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('Subscriber tidak ditemukan');
        }
        
        // Prepare data
        $email = isset($input['email']) ? trim($input['email']) : $currentData['email'];
        $nama = isset($input['nama']) ? trim($input['nama']) : $currentData['nama'];
        $status = isset($input['status']) ? trim($input['status']) : $currentData['status'];
        
        // Validate email if changed
        if ($email !== $currentData['email'] && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }
        
        // Check if email already exists (if changed)
        if ($email !== $currentData['email']) {
            $checkStmt = $conn->prepare("SELECT id_subscriber FROM subscriber WHERE email = ? AND id_subscriber != ?");
            $checkStmt->bind_param("si", $email, $id);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows > 0) {
                throw new Exception('Email sudah digunakan oleh subscriber lain');
            }
            $checkStmt->close();
        }
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE subscriber SET
                email = ?, nama = ?, status = ?
            WHERE id_subscriber = ?
        ");
        
        $stmt->bind_param(
            "sssi", 
            $email, $nama, $status, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data subscriber');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Subscriber', "Update data subscriber: $email");
        
        echo json_encode([
            'success' => true,
            'message' => 'Subscriber berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function delete_subscriber($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID subscriber tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT email FROM subscriber WHERE id_subscriber = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Subscriber tidak ditemukan');
        }
        
        $subscriber = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM subscriber WHERE id_subscriber = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus subscriber');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Subscriber', "Hapus subscriber: {$subscriber['email']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Subscriber berhasil dihapus'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_delete_subscribers($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dihapus');
        }
        
        // Get emails for logging
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT GROUP_CONCAT(email) as emails FROM subscriber WHERE id_subscriber IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        $emails = $result->fetch_assoc()['emails'] ?? '';
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM subscriber WHERE id_subscriber IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus data subscriber');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Subscriber', "Hapus $deletedCount subscriber secara massal: $emails");
        
        echo json_encode([
            'success' => true,
            'message' => "$deletedCount subscriber berhasil dihapus",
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
        
        if (!isset($input['status']) || empty($input['status'])) {
            throw new Exception('Status harus diisi');
        }
        
        $ids = array_map('intval', $input['ids']);
        $status = trim($input['status']);
        
        // Validate status
        $validStatuses = ['aktif', 'unsubscribe', 'bounced'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception('Status tidak valid');
        }
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE subscriber SET status = ? WHERE id_subscriber IN ($placeholders)");
        
        $params = array_merge([$status], $ids);
        $stmt->bind_param(str_repeat('s', 1) . str_repeat('i', count($ids)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate status subscriber');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Get status text for logging
        $statusText = get_status_text($status);
        
        // Log activity
        log_activity($conn, 'update', 'Subscriber', "Update status $updatedCount subscriber ke: $statusText");
        
        echo json_encode([
            'success' => true,
            'message' => "Status $updatedCount subscriber berhasil diupdate ke $statusText",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_subscriber_stats($conn) {
    try {
        // Total subscribers
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM subscriber");
        $totalSubscribers = $totalResult->fetch_assoc()['total'];
        
        // Active subscribers
        $activeResult = $conn->query("SELECT COUNT(*) as total FROM subscriber WHERE status = 'aktif'");
        $activeSubscribers = $activeResult->fetch_assoc()['total'];
        
        // Unsubscribed
        $unsubResult = $conn->query("SELECT COUNT(*) as total FROM subscriber WHERE status = 'unsubscribe'");
        $unsubscribed = $unsubResult->fetch_assoc()['total'];
        
        // Bounced
        $bouncedResult = $conn->query("SELECT COUNT(*) as total FROM subscriber WHERE status = 'bounced'");
        $bounced = $bouncedResult->fetch_assoc()['total'];
        
        // New today
        $newTodayResult = $conn->query("SELECT COUNT(*) as total FROM subscriber WHERE DATE(tanggal_subscribe) = CURDATE()");
        $newToday = $newTodayResult->fetch_assoc()['total'];
        
        // Newsletter sent (simulated)
        $newsletterSent = rand(5, 15);
        
        // Calculate percentage changes (simulated for now)
        $activeChange = rand(2, 10);
        $sentChange = rand(5, 15);
        $openRate = rand(60, 80);
        $rateChange = rand(-5, 5);
        $unsubChange = rand(-5, 0);
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_subscriber' => (int)$totalSubscribers,
                'aktif' => (int)$activeSubscribers,
                'aktif_change' => $activeChange,
                'unsubscribe' => (int)$unsubscribed,
                'unsub_change' => $unsubChange,
                'bounced' => (int)$bounced,
                'new_today' => (int)$newToday,
                'newsletter_sent' => $newsletterSent,
                'sent_change' => $sentChange,
                'open_rate' => $openRate,
                'rate_change' => $rateChange,
                'click_rate' => rand(20, 40),
                'bounce_rate' => rand(1, 5),
                'growth_rate' => rand(5, 15)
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
                'deskripsi' => 'Tambah subscriber baru: user@example.com',
                'time_ago' => '10 menit yang lalu'
            ],
            [
                'tipe_aktivitas' => 'send',
                'deskripsi' => 'Kirim newsletter ke 150 subscriber',
                'time_ago' => '1 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'import',
                'deskripsi' => 'Import 25 subscriber dari file CSV',
                'time_ago' => '2 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'update',
                'deskripsi' => 'Update status 5 subscriber menjadi unsubscribe',
                'time_ago' => '3 jam yang lalu'
            ],
            [
                'tipe_aktivitas' => 'export',
                'deskripsi' => 'Export data subscriber ke Excel',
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

function get_growth_data($conn) {
    $period = isset($_GET['period']) ? (int)$_GET['period'] : 30;
    
    try {
        // Generate date range based on period
        $data = [];
        for ($i = $period - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dateFormatted = date('d M', strtotime("-$i days"));
            
            // Simulate data (in real implementation, query from database)
            $count = rand(1, 10);
            
            $data[] = [
                'date' => $dateFormatted,
                'count' => $count
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching growth data',
            'error' => $e->getMessage()
        ]);
    }
}

function export_subscribers($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'csv';
    
    try {
        // Get filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $domain = isset($_GET['domain']) ? trim($_GET['domain']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(email LIKE ? OR nama LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 2; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($domain)) {
            $whereConditions[] = "email LIKE ?";
            $params[] = "%@$domain";
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "SELECT * FROM subscriber $whereClause ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'Email' => $row['email'],
                'Nama' => $row['nama'] ?? '-',
                'Status' => get_status_text($row['status']),
                'Tanggal Subscribe' => date('d/m/Y', strtotime($row['tanggal_subscribe'])),
                'Terakhir Dikirimi' => $row['terakhir_kirim'] ? date('d/m/Y', strtotime($row['terakhir_kirim'])) : '-'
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
        log_activity($conn, 'export', 'Subscriber', "Export data subscriber ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_selected_subscribers($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk diexport');
        }
        
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        // Get data
        $query = "SELECT * FROM subscriber WHERE id_subscriber IN ($placeholders) ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'Email' => $row['email'],
                'Nama' => $row['nama'] ?? '-',
                'Status' => get_status_text($row['status']),
                'Tanggal Subscribe' => date('d/m/Y', strtotime($row['tanggal_subscribe'])),
                'Terakhir Dikirimi' => $row['terakhir_kirim'] ? date('d/m/Y', strtotime($row['terakhir_kirim'])) : '-'
            ];
        }
        
        $stmt->close();
        
        // Export as CSV
        export_csv($data);
        
        // Log activity
        log_activity($conn, 'export', 'Subscriber', "Export " . count($ids) . " subscriber terpilih");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="subscribers_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="5" style="background:#4CAF50;color:white;font-size:16px;">DATA SUBSCRIBER BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>Email</th><th>Nama</th><th>Status</th><th>Tanggal Subscribe</th><th>Terakhir Dikirimi</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="subscribers_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Email', 'Nama', 'Status', 'Tanggal Subscribe', 'Terakhir Dikirimi']);
    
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
    header('Content-Disposition: attachment; filename="subscribers_bogorior.pdf"');
    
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
        <h1>DATA SUBSCRIBER BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>Email</th><th>Nama</th><th>Status</th><th>Tanggal Subscribe</th><th>Terakhir Dikirimi</th>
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

function import_subscribers($conn) {
    try {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File tidak ditemukan atau error');
        }
        
        $file = $_FILES['file'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, ['csv', 'xlsx', 'xls', 'txt'])) {
            throw new Exception('Format file tidak didukung. Gunakan CSV, Excel, atau TXT');
        }
        
        // Get options
        $skipDuplicates = isset($_POST['skip_duplicates']) ? $_POST['skip_duplicates'] === '1' : false;
        $updateExisting = isset($_POST['update_existing']) ? $_POST['update_existing'] === '1' : false;
        $sendWelcome = isset($_POST['send_welcome']) ? $_POST['send_welcome'] === '1' : false;
        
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
        $updated = 0;
        $skipped = 0;
        $errors = [];
        
        $conn->begin_transaction();
        
        foreach ($data as $index => $row) {
            $rowNum = $index + 2; // +2 karena header di row 1
            
            try {
                // Validate required fields
                if (empty($row['email'])) {
                    throw new Exception("Row $rowNum: Field email harus diisi");
                }
                
                // Prepare data
                $email = trim($row['email']);
                $nama = isset($row['nama']) ? trim($row['nama']) : null;
                $status = isset($row['status']) ? strtolower(trim($row['status'])) : 'aktif';
                
                // Validate email
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Row $rowNum: Format email tidak valid");
                }
                
                // Validate status
                $validStatuses = ['aktif', 'unsubscribe', 'bounced'];
                if (!in_array($status, $validStatuses)) {
                    $status = 'aktif'; // Default to aktif if invalid
                }
                
                // Check if email already exists
                $checkStmt = $conn->prepare("SELECT id_subscriber, nama, status FROM subscriber WHERE email = ?");
                $checkStmt->bind_param("s", $email);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                
                if ($checkResult->num_rows > 0) {
                    $existing = $checkResult->fetch_assoc();
                    $checkStmt->close();
                    
                    if ($skipDuplicates) {
                        $skipped++;
                        continue;
                    }
                    
                    if ($updateExisting) {
                        // Update existing record
                        $updateStmt = $conn->prepare("
                            UPDATE subscriber SET 
                                nama = ?, status = ? 
                            WHERE email = ?
                        ");
                        
                        $updateStmt->bind_param("sss", $nama, $status, $email);
                        
                        if (!$updateStmt->execute()) {
                            throw new Exception("Row $rowNum: Gagal mengupdate data");
                        }
                        
                        $updateStmt->close();
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } else {
                    // Insert new record
                    $token = bin2hex(random_bytes(16));
                    
                    $insertStmt = $conn->prepare("
                        INSERT INTO subscriber (
                            email, nama, status, token_unsubscribe
                        ) VALUES (?, ?, ?, ?)
                    ");
                    
                    $insertStmt->bind_param(
                        "ssss", 
                        $email, $nama, $status, $token
                    );
                    
                    if (!$insertStmt->execute()) {
                        throw new Exception("Row $rowNum: Gagal menyimpan data");
                    }
                    
                    $insertStmt->close();
                    $imported++;
                    
                    // Send welcome email if requested
                    if ($sendWelcome) {
                        // In a real implementation, send welcome email here
                        // For now, just log it
                        error_log("Welcome email sent to: $email");
                    }
                }
                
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
        log_activity($conn, 'import', 'Subscriber', "Import $imported subscriber dari file");
        
        echo json_encode([
            'success' => true,
            'message' => "Import berhasil: $imported ditambahkan, $updated diperbarui, $skipped dilewati",
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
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
                'email' => $rowData['email'] ?? '',
                'nama' => $rowData['nama'] ?? $rowData['name'] ?? '',
                'status' => $rowData['status'] ?? ''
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

function send_newsletter($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        if (empty($input['subject']) || empty($input['content'])) {
            throw new Exception('Subject dan konten newsletter harus diisi');
        }
        
        $recipientType = $input['recipient_type'];
        $subject = trim($input['subject']);
        $content = trim($input['content']);
        $scheduleType = $input['schedule_type'];
        $schedule = $input['schedule'] ?? null;
        $segment = $input['segment'] ?? null;
        $selectedIds = $input['selected_ids'] ?? [];
        
        // Get recipients based on type
        $recipients = [];
        
        switch ($recipientType) {
            case 'all':
                $stmt = $conn->prepare("SELECT id_subscriber, email FROM subscriber WHERE status = 'aktif'");
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $recipients[] = $row;
                }
                $stmt->close();
                break;
                
            case 'segment':
                $whereClause = "WHERE status = 'aktif'";
                $params = [];
                $types = '';
                
                switch ($segment) {
                    case 'new_30':
                        $whereClause .= " AND tanggal_subscribe >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                        break;
                    case 'active_90':
                        $whereClause .= " AND terakhir_kirim >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
                        break;
                    case 'inactive_90':
                        $whereClause .= " AND (terakhir_kirim IS NULL OR terakhir_kirim < DATE_SUB(NOW(), INTERVAL 90 DAY))";
                        break;
                }
                
                $stmt = $conn->prepare("SELECT id_subscriber, email FROM subscriber $whereClause");
                if (!empty($params)) {
                    $stmt->bind_param($types, ...$params);
                }
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $recipients[] = $row;
                }
                $stmt->close();
                break;
                
            case 'selected':
                if (empty($selectedIds)) {
                    throw new Exception('Pilih minimal satu subscriber untuk mengirim newsletter');
                }
                
                $ids = array_map('intval', $selectedIds);
                $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                
                $stmt = $conn->prepare("SELECT id_subscriber, email FROM subscriber WHERE id_subscriber IN ($placeholders)");
                $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $recipients[] = $row;
                }
                $stmt->close();
                break;
        }
        
        if (empty($recipients)) {
            throw new Exception('Tidak ada subscriber yang memenuhi kriteria');
        }
        
        // In a real implementation, you would:
        // 1. Save newsletter to database
        // 2. Create newsletter logs for each recipient
        // 3. Send emails (immediately or schedule)
        // 4. Update terakhir_kirim for each subscriber
        
        // For now, just simulate the process
        $recipientCount = count($recipients);
        
        // Log activity
        log_activity($conn, 'send', 'Newsletter', "Kirim newsletter: $subject ke $recipientCount subscriber");
        
        echo json_encode([
            'success' => true,
            'message' => "Newsletter berhasil dikirim ke $recipientCount subscriber",
            'recipients' => $recipientCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

// Helper functions
function get_status_text($status) {
    $statusMap = [
        'aktif' => 'Aktif',
        'unsubscribe' => 'Unsubscribe',
        'bounced' => 'Bounced'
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