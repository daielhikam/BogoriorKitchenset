<?php
// api/project.php - API untuk Management Project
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
        get_all_projects($conn);
        break;
        
    case 'get_by_id':
        get_project_by_id($conn);
        break;
        
    case 'create':
        create_project($conn);
        break;
        
    case 'update':
        update_project($conn);
        break;
        
    case 'delete':
        delete_project($conn);
        break;
        
    case 'bulk_delete':
        bulk_delete_projects($conn);
        break;
        
    case 'bulk_update_status':
        bulk_update_status($conn);
        break;
        
    case 'stats':
        get_project_stats($conn);
        break;
        
    case 'recent':
        get_recent_projects($conn);
        break;
        
    case 'chart_data':
        get_chart_data($conn);
        break;
        
    case 'progress_summary':
        get_progress_summary($conn);
        break;
        
    case 'get_materials':
        get_project_materials($conn);
        break;
        
    case 'get_gallery':
        get_project_gallery($conn);
        break;
        
    case 'export':
        export_projects($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_projects($conn) {
    try {
        // Pagination parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $type = isset($_GET['type']) ? trim($_GET['type']) : '';
        $dateFrom = isset($_GET['dateFrom']) ? trim($_GET['dateFrom']) : '';
        $dateTo = isset($_GET['dateTo']) ? trim($_GET['dateTo']) : '';
        $customer = isset($_GET['customer']) ? (int)$_GET['customer'] : 0;
        $budgetMin = isset($_GET['budgetMin']) ? (float)$_GET['budgetMin'] : 0;
        $budgetMax = isset($_GET['budgetMax']) ? (float)$_GET['budgetMax'] : 0;
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(p.kode_project LIKE ? OR p.nama_project LIKE ? OR pl.nama_lengkap LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 3; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "p.status_project = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($type)) {
            $whereConditions[] = "p.jenis_project = ?";
            $params[] = $type;
            $types .= 's';
        }
        
        if (!empty($dateFrom)) {
            $whereConditions[] = "DATE(p.tanggal_mulai) >= ?";
            $params[] = $dateFrom;
            $types .= 's';
        }
        
        if (!empty($dateTo)) {
            $whereConditions[] = "DATE(p.tanggal_mulai) <= ?";
            $params[] = $dateTo;
            $types .= 's';
        }
        
        if ($customer > 0) {
            $whereConditions[] = "p.id_pelanggan = ?";
            $params[] = $customer;
            $types .= 'i';
        }
        
        if ($budgetMin > 0) {
            $whereConditions[] = "p.budget_project >= ?";
            $params[] = $budgetMin;
            $types .= 'd';
        }
        
        if ($budgetMax > 0) {
            $whereConditions[] = "p.budget_project <= ?";
            $params[] = $budgetMax;
            $types .= 'd';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get total count
        $countQuery = "
            SELECT COUNT(*) as total 
            FROM project p 
            LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan 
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
            SELECT p.*, pl.nama_lengkap, pl.no_whatsapp 
            FROM project p 
            LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan 
            $whereClause 
            ORDER BY p.created_at DESC 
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
        
        $projectData = [];
        while ($row = $result->fetch_assoc()) {
            $projectData[] = $row;
        }
        
        $stmt->close();
        
        // Calculate pagination info
        $totalPages = ceil($totalCount / $limit);
        $startItem = $offset + 1;
        $endItem = min($offset + $limit, $totalCount);
        
        echo json_encode([
            'success' => true,
            'data' => $projectData,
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
            'message' => 'Error fetching project data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_project_by_id($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID project tidak valid');
        }
        
        $stmt = $conn->prepare("
            SELECT p.*, pl.nama_lengkap, pl.no_whatsapp, pl.email 
            FROM project p 
            LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan 
            WHERE p.id_project = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Project tidak ditemukan');
        }
        
        $project = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $project
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function create_project($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_project', 'jenis_project', 'id_pelanggan', 'kategori_desain', 'status_project', 'luas_area', 'lokasi_project', 'budget_project'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Prepare data
        $nama_project = trim($input['nama_project']);
        $jenis_project = trim($input['jenis_project']);
        $id_pelanggan = (int)$input['id_pelanggan'];
        $id_konsultasi = !empty($input['id_konsultasi']) ? (int)$input['id_konsultasi'] : null;
        $kategori_desain = trim($input['kategori_desain']);
        $status_project = trim($input['status_project']);
        $luas_area = (float)$input['luas_area'];
        $lokasi_project = trim($input['lokasi_project']);
        $alamat_lengkap = isset($input['alamat_lengkap']) ? trim($input['alamat_lengkap']) : null;
        $deskripsi_project = isset($input['deskripsi_project']) ? trim($input['deskripsi_project']) : null;
        $budget_project = (float)$input['budget_project'];
        $biaya_actual = isset($input['biaya_actual']) ? (float)$input['biaya_actual'] : null;
        $durasi_pengerjaan = isset($input['durasi_pengerjaan']) ? trim($input['durasi_pengerjaan']) : null;
        $tanggal_mulai = isset($input['tanggal_mulai']) ? $input['tanggal_mulai'] : null;
        $tanggal_selesai = isset($input['tanggal_selesai']) ? $input['tanggal_selesai'] : null;
        $tanggal_garansi = isset($input['tanggal_garansi']) ? $input['tanggal_garansi'] : null;
        
        // Validate customer exists
        $stmt = $conn->prepare("SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->bind_param("i", $id_pelanggan);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            throw new Exception('Pelanggan tidak ditemukan');
        }
        $stmt->close();
        
        // Validate consultation exists if provided
        if ($id_konsultasi) {
            $stmt = $conn->prepare("SELECT id_konsultasi FROM konsultasi WHERE id_konsultasi = ?");
            $stmt->bind_param("i", $id_konsultasi);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                throw new Exception('Konsultasi tidak ditemukan');
            }
            $stmt->close();
        }
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO project (
                id_pelanggan, id_konsultasi, nama_project, jenis_project, 
                kategori_desain, luas_area, lokasi_project, alamat_lengkap,
                budget_project, biaya_actual, durasi_pengerjaan, deskripsi_project,
                status_project, tanggal_mulai, tanggal_selesai, tanggal_garansi
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "iisssdssddssssss", 
            $id_pelanggan, $id_konsultasi, $nama_project, $jenis_project,
            $kategori_desain, $luas_area, $lokasi_project, $alamat_lengkap,
            $budget_project, $biaya_actual, $durasi_pengerjaan, $deskripsi_project,
            $status_project, $tanggal_mulai, $tanggal_selesai, $tanggal_garansi
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan data project');
        }
        
        $newId = $stmt->insert_id;
        $stmt->close();
        
        // Save materials if provided
        if (isset($input['materials']) && is_array($input['materials'])) {
            foreach ($input['materials'] as $material) {
                if (!isset($material['nama_material']) || !isset($material['jenis_material'])) {
                    continue;
                }
                
                $stmt = $conn->prepare("
                    INSERT INTO material_project (
                        id_project, nama_material, jenis_material, merk,
                        jumlah, satuan, spesifikasi
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $merk = isset($material['merk']) ? trim($material['merk']) : null;
                $jumlah = isset($material['jumlah']) ? (int)$material['jumlah'] : 1;
                $satuan = isset($material['satuan']) ? trim($material['satuan']) : null;
                $spesifikasi = isset($material['spesifikasi']) ? trim($material['spesifikasi']) : null;
                
                $stmt->bind_param(
                    "issssis",
                    $newId, trim($material['nama_material']), trim($material['jenis_material']),
                    $merk, $jumlah, $satuan, $spesifikasi
                );
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // Save gallery if provided
        if (isset($input['gallery']) && is_array($input['gallery'])) {
            foreach ($input['gallery'] as $item) {
                if (!isset($item['nama_file']) || !isset($item['url_foto']) || !isset($item['jenis_foto'])) {
                    continue;
                }
                
                $stmt = $conn->prepare("
                    INSERT INTO gallery_project (
                        id_project, jenis_foto, nama_file, url_foto,
                        deskripsi_foto, thumbnail, urutan
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $deskripsi_foto = isset($item['deskripsi_foto']) ? trim($item['deskripsi_foto']) : null;
                $thumbnail = isset($item['thumbnail']) ? (int)$item['thumbnail'] : 0;
                $urutan = isset($item['urutan']) ? (int)$item['urutan'] : 0;
                
                $stmt->bind_param(
                    "issssiii",
                    $newId, trim($item['jenis_foto']), trim($item['nama_file']),
                    trim($item['url_foto']), $deskripsi_foto, $thumbnail, $urutan
                );
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // Log activity
        log_activity($conn, 'create', 'Project', "Tambah project baru: $nama_project");
        
        echo json_encode([
            'success' => true,
            'message' => 'Project berhasil ditambahkan',
            'id' => $newId
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_project($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID project tidak valid');
        }
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['nama_project', 'jenis_project', 'id_pelanggan', 'kategori_desain', 'status_project', 'luas_area', 'lokasi_project', 'budget_project'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Get current data for logging
        $stmt = $conn->prepare("SELECT * FROM project WHERE id_project = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $currentData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$currentData) {
            throw new Exception('Project tidak ditemukan');
        }
        
        // Prepare data
        $nama_project = trim($input['nama_project']);
        $jenis_project = trim($input['jenis_project']);
        $id_pelanggan = (int)$input['id_pelanggan'];
        $id_konsultasi = !empty($input['id_konsultasi']) ? (int)$input['id_konsultasi'] : null;
        $kategori_desain = trim($input['kategori_desain']);
        $status_project = trim($input['status_project']);
        $luas_area = (float)$input['luas_area'];
        $lokasi_project = trim($input['lokasi_project']);
        $alamat_lengkap = isset($input['alamat_lengkap']) ? trim($input['alamat_lengkap']) : null;
        $deskripsi_project = isset($input['deskripsi_project']) ? trim($input['deskripsi_project']) : null;
        $budget_project = (float)$input['budget_project'];
        $biaya_actual = isset($input['biaya_actual']) ? (float)$input['biaya_actual'] : null;
        $durasi_pengerjaan = isset($input['durasi_pengerjaan']) ? trim($input['durasi_pengerjaan']) : null;
        $tanggal_mulai = isset($input['tanggal_mulai']) ? $input['tanggal_mulai'] : null;
        $tanggal_selesai = isset($input['tanggal_selesai']) ? $input['tanggal_selesai'] : null;
        $tanggal_garansi = isset($input['tanggal_garansi']) ? $input['tanggal_garansi'] : null;
        
        // Validate customer exists
        $stmt = $conn->prepare("SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->bind_param("i", $id_pelanggan);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            throw new Exception('Pelanggan tidak ditemukan');
        }
        $stmt->close();
        
        // Validate consultation exists if provided
        if ($id_konsultasi) {
            $stmt = $conn->prepare("SELECT id_konsultasi FROM konsultasi WHERE id_konsultasi = ?");
            $stmt->bind_param("i", $id_konsultasi);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                throw new Exception('Konsultasi tidak ditemukan');
            }
            $stmt->close();
        }
        
        // Update database
        $stmt = $conn->prepare("
            UPDATE project SET
                id_pelanggan = ?, id_konsultasi = ?, nama_project = ?, jenis_project = ?,
                kategori_desain = ?, luas_area = ?, lokasi_project = ?, alamat_lengkap = ?,
                budget_project = ?, biaya_actual = ?, durasi_pengerjaan = ?, deskripsi_project = ?,
                status_project = ?, tanggal_mulai = ?, tanggal_selesai = ?, tanggal_garansi = ?
            WHERE id_project = ?
        ");
        
        $stmt->bind_param(
            "iisssdssddssssssi",
            $id_pelanggan, $id_konsultasi, $nama_project, $jenis_project,
            $kategori_desain, $luas_area, $lokasi_project, $alamat_lengkap,
            $budget_project, $biaya_actual, $durasi_pengerjaan, $deskripsi_project,
            $status_project, $tanggal_mulai, $tanggal_selesai, $tanggal_garansi, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data project');
        }
        
        $stmt->close();
        
        // Handle materials if provided
        if (isset($input['materials']) && is_array($input['materials'])) {
            // Delete existing materials
            $stmt = $conn->prepare("DELETE FROM material_project WHERE id_project = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            
            // Add new materials
            foreach ($input['materials'] as $material) {
                if (!isset($material['nama_material']) || !isset($material['jenis_material'])) {
                    continue;
                }
                
                $stmt = $conn->prepare("
                    INSERT INTO material_project (
                        id_project, nama_material, jenis_material, merk,
                        jumlah, satuan, spesifikasi
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $merk = isset($material['merk']) ? trim($material['merk']) : null;
                $jumlah = isset($material['jumlah']) ? (int)$material['jumlah'] : 1;
                $satuan = isset($material['satuan']) ? trim($material['satuan']) : null;
                $spesifikasi = isset($material['spesifikasi']) ? trim($material['spesifikasi']) : null;
                
                $stmt->bind_param(
                    "issssis",
                    $id, trim($material['nama_material']), trim($material['jenis_material']),
                    $merk, $jumlah, $satuan, $spesifikasi
                );
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // Handle gallery if provided
        if (isset($input['gallery']) && is_array($input['gallery'])) {
            // Delete existing gallery
            $stmt = $conn->prepare("DELETE FROM gallery_project WHERE id_project = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            
            // Add new gallery items
            foreach ($input['gallery'] as $item) {
                if (!isset($item['nama_file']) || !isset($item['url_foto']) || !isset($item['jenis_foto'])) {
                    continue;
                }
                
                $stmt = $conn->prepare("
                    INSERT INTO gallery_project (
                        id_project, jenis_foto, nama_file, url_foto,
                        deskripsi_foto, thumbnail, urutan
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $deskripsi_foto = isset($item['deskripsi_foto']) ? trim($item['deskripsi_foto']) : null;
                $thumbnail = isset($item['thumbnail']) ? (int)$item['thumbnail'] : 0;
                $urutan = isset($item['urutan']) ? (int)$item['urutan'] : 0;
                
                $stmt->bind_param(
                    "issssiii",
                    $id, trim($item['jenis_foto']), trim($item['nama_file']),
                    trim($item['url_foto']), $deskripsi_foto, $thumbnail, $urutan
                );
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // Log activity
        log_activity($conn, 'update', 'Project', "Update data project: $nama_project");
        
        echo json_encode([
            'success' => true,
            'message' => 'Project berhasil diupdate'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function delete_project($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID project tidak valid');
        }
        
        // Get data for logging before deleting
        $stmt = $conn->prepare("SELECT nama_project FROM project WHERE id_project = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Project tidak ditemukan');
        }
        
        $project = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from database (cascade will handle related records)
        $stmt = $conn->prepare("DELETE FROM project WHERE id_project = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus project');
        }
        
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Project', "Hapus project: {$project['nama_project']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Project berhasil dihapus'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function bulk_delete_projects($conn) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ids']) || !is_array($input['ids']) || empty($input['ids'])) {
            throw new Exception('Tidak ada data yang dipilih untuk dihapus');
        }
        
        // Get names for logging
        $ids = array_map('intval', $input['ids']);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT GROUP_CONCAT(nama_project) as names FROM project WHERE id_project IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        $names = $result->fetch_assoc()['names'] ?? '';
        $stmt->close();
        
        // Delete from database (cascade will handle related records)
        $stmt = $conn->prepare("DELETE FROM project WHERE id_project IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal menghapus data project');
        }
        
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Log activity
        log_activity($conn, 'delete', 'Project', "Hapus $deletedCount project secara massal: $names");
        
        echo json_encode([
            'success' => true,
            'message' => "$deletedCount project berhasil dihapus",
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
        
        if (!isset($input['status_project']) || empty($input['status_project'])) {
            throw new Exception('Status harus diisi');
        }
        
        $ids = array_map('intval', $input['ids']);
        $status = trim($input['status_project']);
        
        // Validate status
        $validStatuses = ['desain', 'approval_desain', 'produksi', 'pemasangan', 'finishing', 'selesai', 'garansi'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception('Status tidak valid');
        }
        
        // Update database
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("UPDATE project SET status_project = ? WHERE id_project IN ($placeholders)");
        
        $params = array_merge([$status], $ids);
        $stmt->bind_param(str_repeat('s', 1) . str_repeat('i', count($ids)), ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate status project');
        }
        
        $updatedCount = $stmt->affected_rows;
        $stmt->close();
        
        // Get status text for logging
        $statusText = get_status_text($status);
        
        // Log activity
        log_activity($conn, 'update', 'Project', "Update status $updatedCount project ke: $statusText");
        
        echo json_encode([
            'success' => true,
            'message' => "Status $updatedCount project berhasil diupdate ke $statusText",
            'updated' => $updatedCount
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_project_stats($conn) {
    try {
        // Total projects
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM project");
        $totalProjects = $totalResult->fetch_assoc()['total'];
        
        // Completed projects
        $completedResult = $conn->query("SELECT COUNT(*) as total FROM project WHERE status_project = 'selesai'");
        $completedProjects = $completedResult->fetch_assoc()['total'];
        
        // Active projects
        $activeResult = $conn->query("SELECT COUNT(*) as total FROM project WHERE status_project IN ('desain', 'produksi', 'pemasangan', 'finishing')");
        $activeProjects = $activeResult->fetch_assoc()['total'];
        
        // Pending projects
        $pendingResult = $conn->query("SELECT COUNT(*) as total FROM project WHERE status_project = 'approval_desain'");
        $pendingProjects = $pendingResult->fetch_assoc()['total'];
        
        // Total budget
        $budgetResult = $conn->query("SELECT SUM(budget_project) as total FROM project");
        $totalBudget = $budgetResult->fetch_assoc()['total'] ?: 0;
        
        // Total actual cost
        $actualResult = $conn->query("SELECT SUM(biaya_actual) as total FROM project WHERE biaya_actual IS NOT NULL");
        $totalActual = $actualResult->fetch_assoc()['total'] ?: 0;
        
        // Calculate percentage changes (simulated for now)
        $completedChange = rand(5, 20);
        $activeChange = rand(2, 15);
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_projects' => (int)$totalProjects,
                'completed_projects' => (int)$completedProjects,
                'completed_change' => $completedChange,
                'active_projects' => (int)$activeProjects,
                'active_change' => $activeChange,
                'pending_projects' => (int)$pendingProjects,
                'total_budget' => (float)$totalBudget,
                'total_actual' => (float)$totalActual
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

function get_recent_projects($conn) {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
    
    try {
        $stmt = $conn->prepare("
            SELECT p.*, pl.nama_lengkap 
            FROM project p 
            LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan 
            ORDER BY p.created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $projects = [];
        while ($row = $result->fetch_assoc()) {
            $projects[] = $row;
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'projects' => $projects
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching recent projects',
            'error' => $e->getMessage()
        ]);
    }
}

function get_chart_data($conn) {
    try {
        // Project status distribution
        $statusResult = $conn->query("
            SELECT status_project as status, COUNT(*) as count
            FROM project
            WHERE status_project IS NOT NULL
            GROUP BY status_project
        ");
        
        $statusData = [];
        while ($row = $statusResult->fetch_assoc()) {
            $statusData[] = $row;
        }
        
        // Revenue vs Budget data (monthly for last 6 months)
        $revenueResult = $conn->query("
            SELECT 
                DATE_FORMAT(tanggal_mulai, '%Y-%m') as month,
                SUM(budget_project) as budget,
                SUM(COALESCE(biaya_actual, 0)) as actual
            FROM project
            WHERE tanggal_mulai >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(tanggal_mulai, '%Y-%m')
            ORDER BY month DESC
        ");
        
        $revenueData = [];
        while ($row = $revenueResult->fetch_assoc()) {
            $revenueData[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'status_data' => $statusData,
            'revenue_data' => array_reverse($revenueData) // Reverse to show oldest to newest
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching chart data',
            'error' => $e->getMessage()
        ]);
    }
}

function get_progress_summary($conn) {
    $period = isset($_GET['period']) ? $_GET['period'] : 'all';
    
    try {
        // Build date filter based on period
        $dateFilter = '';
        if ($period === 'month') {
            $dateFilter = "AND MONTH(tanggal_mulai) = MONTH(CURDATE()) AND YEAR(tanggal_mulai) = YEAR(CURDATE())";
        } elseif ($period === 'year') {
            $dateFilter = "AND YEAR(tanggal_mulai) = YEAR(CURDATE())";
        }
        
        // Get project counts by status
        $query = "
            SELECT 
                status_project,
                COUNT(*) as count,
                (COUNT(*) * 100.0 / (SELECT COUNT(*) FROM project WHERE 1=1 $dateFilter)) as percentage
            FROM project 
            WHERE 1=1 $dateFilter
            GROUP BY status_project
        ";
        
        $result = $conn->query($query);
        
        $progress = [];
        while ($row = $result->fetch_assoc()) {
            $progress[$row['status_project']] = round($row['percentage']);
        }
        
        // Ensure all statuses have values (default to 0)
        $allStatuses = ['desain', 'approval_desain', 'produksi', 'pemasangan', 'finishing', 'selesai', 'garansi'];
        foreach ($allStatuses as $status) {
            if (!isset($progress[$status])) {
                $progress[$status] = 0;
            }
        }
        
        echo json_encode([
            'success' => true,
            'progress' => $progress
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching progress summary',
            'error' => $e->getMessage()
        ]);
    }
}

function get_project_materials($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID project tidak valid');
        }
        
        $stmt = $conn->prepare("
            SELECT * FROM material_project 
            WHERE id_project = ? 
            ORDER BY created_at ASC
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $materials = [];
        while ($row = $result->fetch_assoc()) {
            $materials[] = $row;
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'materials' => $materials
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_project_gallery($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID project tidak valid');
        }
        
        $stmt = $conn->prepare("
            SELECT * FROM gallery_project 
            WHERE id_project = ? 
            ORDER BY urutan ASC, created_at ASC
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $gallery = [];
        while ($row = $result->fetch_assoc()) {
            $gallery[] = $row;
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'gallery' => $gallery
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_projects($conn) {
    $format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
    
    try {
        // Get filter parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
        $type = isset($_GET['type']) ? trim($_GET['type']) : '';
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $whereConditions[] = "(p.nama_project LIKE ? OR p.kode_project LIKE ? OR pl.nama_lengkap LIKE ?)";
            $searchParam = "%$search%";
            for ($i = 0; $i < 3; $i++) {
                $params[] = $searchParam;
                $types .= 's';
            }
        }
        
        if (!empty($status)) {
            $whereConditions[] = "p.status_project = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($type)) {
            $whereConditions[] = "p.jenis_project = ?";
            $params[] = $type;
            $types .= 's';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        // Get data
        $query = "
            SELECT p.*, pl.nama_lengkap, pl.no_whatsapp 
            FROM project p 
            LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan 
            $whereClause 
            ORDER BY p.created_at DESC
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
                'Kode Project' => $row['kode_project'],
                'Nama Project' => $row['nama_project'],
                'Pelanggan' => $row['nama_lengkap'] ?? '-',
                'WhatsApp' => $row['no_whatsapp'] ?? '-',
                'Jenis Project' => get_type_text($row['jenis_project']),
                'Kategori Desain' => get_kategori_text($row['kategori_desain']),
                'Status' => get_status_text($row['status_project']),
                'Luas Area' => $row['luas_area'] . ' m²',
                'Lokasi' => $row['lokasi_project'],
                'Alamat' => $row['alamat_lengkap'] ?? '-',
                'Budget' => $row['budget_project'],
                'Biaya Aktual' => $row['biaya_actual'] ?? 0,
                'Durasi' => $row['durasi_pengerjaan'] ?? '-',
                'Tanggal Mulai' => date('d/m/Y', strtotime($row['tanggal_mulai'])),
                'Tanggal Selesai' => $row['tanggal_selesai'] ? date('d/m/Y', strtotime($row['tanggal_selesai'])) : '-',
                'Tanggal Garansi' => $row['tanggal_garansi'] ? date('d/m/Y', strtotime($row['tanggal_garansi'])) : '-',
                'Deskripsi' => $row['deskripsi_project'] ?? '-'
            ];
        }
        
        $stmt->close();
        
        // Generate export based on format
        switch ($format) {
            case 'json':
                export_json($data);
                break;
            case 'csv':
                export_csv($data);
                break;
            case 'excel':
            default:
                export_excel($data);
                break;
        }
        
        // Log activity
        log_activity($conn, 'export', 'Project', "Export data project ke $format");
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function export_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="project_bogorior.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="16" style="background:#4CAF50;color:white;font-size:16px;">DATA PROJECT BOGORIOR KITCHENSET</th></tr>';
    echo '<tr style="background:#f2f2f2;"><th>Kode Project</th><th>Nama Project</th><th>Pelanggan</th><th>WhatsApp</th><th>Jenis</th><th>Kategori</th><th>Status</th><th>Luas Area</th><th>Lokasi</th><th>Alamat</th><th>Budget</th><th>Biaya Aktual</th><th>Durasi</th><th>Tanggal Mulai</th><th>Tanggal Selesai</th><th>Tanggal Garansi</th><th>Deskripsi</th></tr>';
    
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
    header('Content-Disposition: attachment; filename="project_bogorior.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Kode Project', 'Nama Project', 'Pelanggan', 'WhatsApp', 'Jenis', 'Kategori', 'Status', 'Luas Area', 'Lokasi', 'Alamat', 'Budget', 'Biaya Aktual', 'Durasi', 'Tanggal Mulai', 'Tanggal Selesai', 'Tanggal Garansi', 'Deskripsi']);
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

function export_json($data) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="project_bogorior.json"');
    
    echo json_encode([
        'success' => true,
        'data' => $data,
        'export_date' => date('Y-m-d H:i:s'),
        'total_records' => count($data)
    ], JSON_PRETTY_PRINT);
    exit();
}

// Helper functions
function get_status_text($status) {
    $statusMap = [
        'desain' => 'Desain',
        'approval_desain' => 'Approval Desain',
        'produksi' => 'Produksi',
        'pemasangan' => 'Pemasangan',
        'finishing' => 'Finishing',
        'selesai' => 'Selesai',
        'garansi' => 'Garansi'
    ];
    return $statusMap[$status] ?? $status;
}

function get_type_text($type) {
    $typeMap = [
        'custom' => 'Custom',
        'premium' => 'Premium',
        'renovasi' => 'Renovasi',
        'interior' => 'Interior',
        'konsultasi_desain' => 'Konsultasi Desain'
    ];
    return $typeMap[$type] ?? $type;
}

function get_kategori_text($kategori) {
    $kategoriMap = [
        'minimalist' => 'Minimalist',
        'modern' => 'Modern',
        'classic' => 'Classic',
        'luxury' => 'Luxury',
        'contemporary' => 'Contemporary',
        'industrial' => 'Industrial'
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