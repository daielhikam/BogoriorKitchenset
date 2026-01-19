<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'test_db':
        testDatabaseConnection();
        break;
        
    case 'check_tables':
        checkDatabaseTables();
        break;
        
    case 'get_users':
        getAdminUsers();
        break;
        
    case 'phpinfo':
        getPHPInfo();
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
        break;
}

function testDatabaseConnection() {
    $host = $_POST['host'] ?? 'localhost';
    $database = $_POST['database'] ?? 'bogorior_db';
    $username = $_POST['username'] ?? 'root';
    $password = $_POST['password'] ?? '';
    
    try {
        $conn = new mysqli($host, $username, $password, $database);
        
        if ($conn->connect_error) {
            echo json_encode([
                'success' => false,
                'message' => 'Connection failed: ' . $conn->connect_error,
                'host' => $host,
                'database' => $database
            ]);
            return;
        }
        
        // Get server info
        $version = $conn->server_info;
        $host_info = $conn->host_info;
        
        // Test query
        $result = $conn->query("SELECT 1 as test");
        $test_query = $result ? 'OK' : 'Failed';
        
        $conn->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Database connection successful',
            'version' => $version,
            'host_info' => $host_info,
            'database' => $database,
            'test_query' => $test_query,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
}

function checkDatabaseTables() {
    $required_tables = [
        'admin_users',
        'pelanggan',
        'konsultasi',
        'project',
        'artikel',
        'testimoni',
        'team',
        'aktivitas_admin'
    ];
    
    try {
        $conn = new mysqli('localhost', 'root', '', 'bogorior_db');
        
        if ($conn->connect_error) {
            echo json_encode(['success' => false, 'message' => 'Database connection failed']);
            return;
        }
        
        $tables = [];
        foreach ($required_tables as $table_name) {
            $result = $conn->query("SHOW TABLES LIKE '$table_name'");
            $tables[] = [
                'name' => $table_name,
                'exists' => $result->num_rows > 0
            ];
        }
        
        // Get table counts
        foreach ($tables as &$table) {
            if ($table['exists']) {
                $count_result = $conn->query("SELECT COUNT(*) as count FROM " . $table['name']);
                if ($count_result) {
                    $row = $count_result->fetch_assoc();
                    $table['count'] = $row['count'];
                }
            }
        }
        
        $conn->close();
        
        echo json_encode([
            'success' => true,
            'tables' => $tables,
            'total_tables' => count($required_tables),
            'existing_tables' => count(array_filter($tables, fn($t) => $t['exists']))
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error checking tables: ' . $e->getMessage()
        ]);
    }
}

function getAdminUsers() {
    try {
        $conn = new mysqli('localhost', 'root', '', 'bogorior_db');
        
        if ($conn->connect_error) {
            echo json_encode(['success' => false, 'message' => 'Database connection failed']);
            return;
        }
        
        $result = $conn->query("SELECT id_admin, username, email, role, aktif, created_at FROM admin_users ORDER BY id_admin");
        
        $users = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
        }
        
        $conn->close();
        
        echo json_encode([
            'success' => true,
            'users' => $users,
            'count' => count($users)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting users: ' . $e->getMessage()
        ]);
    }
}

function getPHPInfo() {
    ob_start();
    phpinfo();
    $phpinfo = ob_get_clean();
    
    // Extract PHP version
    preg_match('/PHP Version ([\d\.]+)/', $phpinfo, $matches);
    $version = $matches[1] ?? 'Unknown';
    
    // Check extensions
    $extensions = [
        'mysqli' => extension_loaded('mysqli'),
        'pdo_mysql' => extension_loaded('pdo_mysql'),
        'json' => extension_loaded('json'),
        'curl' => extension_loaded('curl')
    ];
    
    echo json_encode([
        'success' => true,
        'php_version' => $version,
        'extensions' => $extensions,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'max_execution_time' => ini_get('max_execution_time'),
        'memory_limit' => ini_get('memory_limit'),
        'post_max_size' => ini_get('post_max_size'),
        'upload_max_filesize' => ini_get('upload_max_filesize')
    ]);
}
?>