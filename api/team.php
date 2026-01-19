<?php
// api/team.php - API untuk Management Team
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
        get_all_team($conn);
        break;
        
    case 'get_by_id':
        get_team_by_id($conn);
        break;
        
    case 'create':
        create_team($conn);
        break;
        
    case 'update':
        update_team($conn);
        break;
        
    case 'delete':
        delete_team($conn);
        break;
        
    case 'bulk_delete':
        bulk_delete_team($conn);
        break;
        
    case 'bulk_update_status':
        bulk_update_status($conn);
        break;
        
    case 'stats':
        get_team_stats($conn);
        break;
        
    case 'export':
        export_team($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_team($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $posisi = isset($_GET['posisi']) ? trim($_GET['posisi']) : '';
        $aktif = isset($_GET['aktif']) ? trim($_GET['aktif']) : '';
        $pengalaman = isset($_GET['pengalaman']) ? trim($_GET['pengalaman']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_lengkap LIKE ? OR posisi LIKE ? OR email LIKE ? OR no_whatsapp LIKE ? OR bio LIKE ? OR keahlian LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 6; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($posisi)) {
            $whereConditions[] = "posisi = ?";
            $params[] = $posisi;
            $types .= 's';
        }
        
        if ($aktif !== '') {
            $whereConditions[] = "aktif = ?";
            $params[] = $aktif;
            $types .= 'i';
        }
        
        if (!empty($pengalaman)) {
            $whereConditions[] = "pengalaman LIKE ?";
            $params[] = "%$pengalaman%";
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM team $whereClause";
        $stmt = $conn->prepare($countQuery);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $totalCount = $result->fetch_assoc()['total'];
        $stmt->close();
        
        // Get data with pagination
        $query = "SELECT * FROM team $whereClause ORDER BY urutan ASC, nama_lengkap ASC LIMIT ? OFFSET ?";
        
        // Add limit and offset to params
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $teamData = [];
        while ($row = $result->fetch_assoc()) {
            $teamData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $teamData,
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
            'message' => 'Error fetching team data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_team_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID team tidak valid');
        }
        
        $stmt = $conn->prepare("SELECT * FROM team WHERE id_team = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Team tidak ditemukan');
        }
        
        $team = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $team
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_team($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_lengkap', 'posisi'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Prepare data
        $nama_lengkap = trim($input['nama_lengkap']);
        $posisi = trim($input['posisi']);
        $pengalaman = isset($input['pengalaman']) ? trim($input['pengalaman']) : null;
        $bio = isset($input['bio']) ? trim($input['bio']) : null;
        $keahlian = isset($input['keahlian']) ? trim($input['keahlian']) : null;
        $email = isset($input['email']) ? trim($input['email']) : null;
        $no_whatsapp = isset($input['no_whatsapp']) ? trim($input['no_whatsapp']) : null;
        $urutan = isset($input['urutan']) ? (int)$input['urutan'] : 0;
        $aktif = isset($input['aktif']) ? (int)$input['aktif'] : 1;
        $foto = isset($input['foto']) ? trim($input['foto']) : null;
        
        // Validate email if provided
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO team (
                nama_lengkap, posisi, pengalaman, bio, keahlian,
                email, no_whatsapp, urutan, aktif, foto
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "sssssssiis", 
            $nama_lengkap, $posisi, $pengalaman, $bio, $keahlian,
            $email, $no_whatsapp, $urutan, $aktif, $foto
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan data team');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'create', 'Team', "Tambah team baru: $nama_lengkap");
        
        echo json_encode([
            'success' => true,
            'message' => 'Team berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_team($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID team tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_lengkap', 'posisi'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT * FROM team WHERE id_team = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('Team tidak ditemukan');
        }
        
        // Prepare data
        $nama_lengkap = trim($input['nama_lengkap']);
        $posisi = trim($input['posisi']);
        $pengalaman = isset($input['pengalaman']) ? trim($input['pengalaman']) : null;
        $bio = isset($input['bio']) ? trim($input['bio']) : null;
        $keahlian = isset($input['keahlian']) ? trim($input['keahlian']) : null;
        $email = isset($input['email']) ? trim($input['email']) : null;
        $no_whatsapp = isset($input['no_whatsapp']) ? trim($input['no_whatsapp']) : null;
        $urutan = isset($input['urutan']) ? (int)$input['urutan'] : 0;
        $aktif = isset($input['aktif']) ? (int)$input['aktif'] : 1;
        $foto = isset($input['foto']) ? trim($input['foto']) : null;
        
        // Validate email if provided
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE team SET
                nama_lengkap = ?, posisi = ?, pengalaman = ?, bio = ?, keahlian = ?,
                email = ?, no_whatsapp = ?, urutan = ?, aktif = ?, foto = ?
            WHERE id_team = ?
        ");
        
        $stmt->bind_param(
            "sssssssiisi", 
            $nama_lengkap, $posisi, $pengalaman, $bio, $keahlian,
            $email, $no_whatsapp, $urutan, $aktif, $foto, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data team');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'update', 'Team', "Update data team: $nama_lengkap");
        
        echo json_encode([
            'success' => true,
            'message' => 'Team berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function delete_team($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID team tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT nama_lengkap FROM team WHERE id_team = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Team tidak ditemukan');
        }
        
        $team = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM team WHERE id_team = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus team');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Team', "Hapus team: {$team['nama_lengkap']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Team berhasil dihapus'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_delete_team($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dihapus');
        }
        
        // Get names for logging
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT GROUP_CONCAT(nama_lengkap) as names FROM team WHERE id_team IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        $names = $result->fetch_assoc()['names'] ?? '';
        $stmt->close();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM team WHERE id_team IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus data team');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Team', "Hapus $deletedCount team secara massal: $names");
        
        echo json_encode([
            'success' => true,
            'message' => "$deletedCount team berhasil dihapus",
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
        $aktif = (int)$input['aktif'];
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE team SET aktif = ? WHERE id_team IN ($placeholders)");
        
        $params = array_merge([$aktif], $ids);
        $stmt->bind_param(str_repeat('i', 1) . str_repeat('i', count($ids)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate status team');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Get status text for logging
        $statusText = $aktif ? 'Aktif' : 'Tidak Aktif';
        
        // Log activity
        log_activity($conn, 'update', 'Team', "Update status $updatedCount team ke: $statusText");
        
        echo json_encode([
            'success' => true,
            'message' => "Status $updatedCount team berhasil diupdate ke $statusText",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_team_stats($conn) {
    try {
        // Total team
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM team");
        $totalTeam = $totalResult->fetch_assoc()['total'];
        
        // Active team
        $activeResult = $conn->query("SELECT COUNT(*) as total FROM team WHERE aktif = 1");
        $activeTeam = $activeResult->fetch_assoc()['total'];
        
        // Designer team
        $designerResult = $conn->query("SELECT COUNT(*) as total FROM team WHERE posisi LIKE '%Designer%' AND aktif = 1");
        $designerTeam = $designerResult->fetch_assoc()['total'];
        
        // PM team
        $pmResult = $conn->query("SELECT COUNT(*) as total FROM team WHERE posisi LIKE '%Manager%' AND aktif = 1");
        $pmTeam = $pmResult->fetch_assoc()['total'];
        
        // Craftsman team
        $craftsmanResult = $conn->query("SELECT COUNT(*) as total FROM team WHERE posisi LIKE '%Craftsman%' AND aktif = 1");
        $craftsmanTeam = $craftsmanResult->fetch_assoc()['total'];
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_team' => (int)$totalTeam,
                'active_team' => (int)$activeTeam,
                'designer_team' => (int)$designerTeam,
                'pm_team' => (int)$pmTeam,
                'craftsman_team' => (int)$craftsmanTeam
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

function export_team($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $posisi = isset($_GET['posisi']) ? trim($_GET['posisi']) : '';
        $aktif = isset($_GET['aktif']) ? trim($_GET['aktif']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(nama_lengkap LIKE ? OR posisi LIKE ? OR email LIKE ? OR no_whatsapp LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 4; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($posisi)) {
            $whereConditions[] = "posisi = ?";
            $params[] = $posisi;
            $types .= 's';
        }
        
        if ($aktif !== '') {
            $whereConditions[] = "aktif = ?";
            $params[] = $aktif;
            $types .= 'i';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "SELECT * FROM team $whereClause ORDER BY urutan ASC, nama_lengkap ASC";
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'ID' => $row['id_team'],
                'Nama Lengkap' => $row['nama_lengkap'],
                'Posisi' => $row['posisi'],
                'Pengalaman' => $row['pengalaman'] ?? '-',
                'Email' => $row['email'] ?? '-',
                'WhatsApp' => $row['no_whatsapp'] ?? '-',
                'Bio' => $row['bio'] ?? '-',
                'Keahlian' => $row['keahlian'] ?? '-',
                'Status' => $row['aktif'] ? 'Aktif' : 'Tidak Aktif',
                'Urutan' => $row['urutan'] ?? '-',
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
        log_activity($conn, 'export', 'Team', "Export data team ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="team_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="11" style="background:#4CAF50;color:white;font-size:16px;">DATA TEAM BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>ID</th><th>Nama Lengkap</th><th>Posisi</th><th>Pengalaman</th><th>Email</th><th>WhatsApp</th><th>Bio</th><th>Keahlian</th><th>Status</th><th>Urutan</th><th>Tanggal Dibuat</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="team_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Nama Lengkap', 'Posisi', 'Pengalaman', 'Email', 'WhatsApp', 'Bio', 'Keahlian', 'Status', 'Urutan', 'Tanggal Dibuat']);
    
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
    header('Content-Disposition: attachment; filename="team_bogorior.pdf"');
    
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
        <h1>DATA TEAM BOGORIOR KITCHENSET</h1>
        <p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>
        <table>
            <tr>
                <th>ID</th><th>Nama Lengkap</th><th>Posisi</th><th>Pengalaman</th>
                <th>Email</th><th>WhatsApp</th><th>Bio</th><th>Keahlian</th>
                <th>Status</th><th>Urutan</th><th>Tanggal Dibuat</th>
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

// Helper function to log activity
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