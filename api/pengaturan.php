<?php
// api/pengaturan.php - API untuk Management Pengaturan Situs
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
 $action = $_GET['action'] ?? 'get_settings';

switch ($action) {
    case 'get_settings':
        get_settings($conn);
        break;
        
    case 'update_settings':
        update_settings($conn);
        break;
        
    case 'backup':
        backup_database($conn);
        break;
        
    case 'reset_settings':
        reset_settings($conn);
        break;
        
    case 'get_system_info':
        get_system_info($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_settings($conn) {
    try {
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        
        $whereClause = '';
        if (!empty($category)) {
            $whereClause = "WHERE kategori = ?";
        }
        
        $query = "SELECT * FROM pengaturan_situs $whereClause ORDER BY kategori, urutan";
        $stmt = $conn->prepare($query);
        
        if (!empty($category)) {
            $stmt->bind_param("s", $category);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $settings = [];
        while ($row = $result->fetch_assoc()) {
            $settings[$row['kunci']] = $row['nilai'];
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $settings
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching settings',
            'error' => $e->getMessage()
        ]);
    }
}

function update_settings($conn) {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (empty($input)) {
            throw new Exception('Tidak ada data untuk diupdate');
        }
        
        $conn->begin_transaction();
        
        foreach ($input as $key => $value) {
            // Sanitize input
            $key = trim($key);
            $value = is_string($value) ? trim($value) : $value;
            
            // Check if setting exists
            $checkStmt = $conn->prepare("SELECT id_pengaturan FROM pengaturan_situs WHERE kunci = ?");
            $checkStmt->bind_param("s", $key);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                // Update existing setting
                $updateStmt = $conn->prepare("UPDATE pengaturan_situs SET nilai = ?, updated_at = NOW() WHERE kunci = ?");
                $updateStmt->bind_param("ss", $value, $key);
                $updateStmt->execute();
                $updateStmt->close();
            } else {
                // Insert new setting
                $insertStmt = $conn->prepare("INSERT INTO pengaturan_situs (kunci, nilai, updated_at) VALUES (?, ?, NOW())");
                $insertStmt->bind_param("ss", $key, $value);
                $insertStmt->execute();
                $insertStmt->close();
            }
            
            $checkStmt->close();
        }
        
        $conn->commit();
        
        // Log activity
        log_activity($conn, 'update', 'Pengaturan', 'Update pengaturan situs');
        
        echo json_encode([
            'success' => true,
            'message' => 'Pengaturan berhasil diupdate'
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

function backup_database($conn) {
    try {
        // In a real implementation, this would create an actual database backup
        // For now, we'll simulate the process
        
        $backupFile = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        
        // Simulate backup progress
        $progress = 0;
        $tables = ['pelanggan', 'konsultasi', 'project', 'artikel', 'testimoni', 'paket_layanan', 'team', 'pengaturan_situs'];
        $totalTables = count($tables);
        
        // Start backup process
        echo json_encode([
            'success' => true,
            'message' => 'Backup dimulai',
            'status' => 'processing',
            'progress' => 0,
            'file' => $backupFile
        ]);
        
        // Simulate processing each table
        foreach ($tables as $index => $table) {
            // Simulate delay for processing
            sleep(1);
            
            $progress = round((($index + 1) / $totalTables) * 100);
            
            // In a real implementation, you would send progress updates via WebSocket or Server-Sent Events
            // For now, we'll just log the progress
            error_log("Backup progress: $progress% - Processing table: $table");
        }
        
        // Update last backup time in settings
        $updateStmt = $conn->prepare("UPDATE pengaturan_situs SET nilai = NOW() WHERE kunci = 'last_backup'");
        $updateStmt->execute();
        $updateStmt->close();
        
        // Log activity
        log_activity($conn, 'backup', 'Pengaturan', "Backup database: $backupFile");
        
        echo json_encode([
            'success' => true,
            'message' => 'Backup selesai',
            'status' => 'completed',
            'progress' => 100,
            'file' => $backupFile,
            'download_url' => "/api/download_backup.php?file=$backupFile"
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function reset_settings($conn) {
    try {
        // Get default settings
        $defaultSettings = [
            'general' => [
                'nama_perusahaan' => 'Bogorior KitchenSet',
                'slogan' => 'Spesialis Kitchen Set Custom & Premium',
                'telepon' => '628977288602',
                'whatsapp' => '628977288602',
                'email' => 'hello@bogorior.com',
                'alamat' => 'Jl. Contoh No. 123, Bogor, Jawa Barat',
                'jam_operasional' => 'Senin - Sabtu: 08:00 - 17:00',
                'tahun_berdiri' => '2014'
            ],
            'social' => [
                'instagram' => 'https://instagram.com/bogorior',
                'facebook' => 'https://facebook.com/bogorior',
                'tiktok' => 'https://tiktok.com/@bogorior',
                'youtube' => 'https://youtube.com/bogorior'
            ],
            'seo' => [
                'meta_description' => 'Bogorior KitchenSet - Spesialis kitchen set custom dan premium dengan pengalaman 10+ tahun di industri mebel.',
                'meta_keywords' => 'kitchen set, kitchen set bogor, kitchen set custom, kitchen set premium, renovasi dapur'
            ],
            'kontak' => [
                'map_embed' => '<iframe src="https://maps.google.com/maps?q=bogor&t=&z=13&ie=UTF8&iwloc=&output=embed" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'koordinat_map' => '-6.597147,106.806039'
            ],
            'statistik' => [
                'total_project' => '500+',
                'tahun_pengalaman' => '10+',
                'kepuasan_client' => '98%',
                'garansi' => '5 Tahun'
            ],
            'fitur' => [
                'garansi_tahun' => '5',
                'proses_pengerjaan' => '3',
                'free_survey' => '1',
                'cicilan_bulan' => '36'
            ]
        ];
        
        $conn->begin_transaction();
        
        foreach ($defaultSettings as $category => $settings) {
            foreach ($settings as $key => $value) {
                // Update setting
                $updateStmt = $conn->prepare("UPDATE pengaturan_situs SET nilai = ?, updated_at = NOW() WHERE kunci = ?");
                $updateStmt->bind_param("ss", $value, $key);
                $updateStmt->execute();
                $updateStmt->close();
            }
        }
        
        $conn->commit();
        
        // Log activity
        log_activity($conn, 'reset', 'Pengaturan', 'Reset pengaturan ke nilai default');
        
        echo json_encode([
            'success' => true,
            'message' => 'Pengaturan berhasil direset ke nilai default'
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

function get_system_info($conn) {
    try {
        // Get database info
        $dbVersion = $conn->query("SELECT VERSION() as version")->fetch_assoc()['version'];
        
        // Get table count
        $tableCount = $conn->query("SELECT COUNT(*) as count FROM information_schema.tables WHERE table_schema = DATABASE()")->fetch_assoc()['count'];
        
        // Get last backup time
        $backupResult = $conn->query("SELECT nilai FROM pengaturan_situs WHERE kunci = 'last_backup'")->fetch_assoc();
        $lastBackup = $backupResult ? $backupResult['nilai'] : 'Belum pernah';
        
        // Get last updated time
        $updatedResult = $conn->query("SELECT MAX(updated_at) as last_updated FROM pengaturan_situs")->fetch_assoc();
        $lastUpdated = $updatedResult ? $updatedResult['last_updated'] : date('Y-m-d');
        
        echo json_encode([
            'success' => true,
            'data' => [
                'db_version' => $dbVersion,
                'total_tables' => $tableCount,
                'last_backup' => $lastBackup,
                'last_updated' => $lastUpdated
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching system info',
            'error' => $e->getMessage()
        ]);
    }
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