<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session untuk development
session_start();

// ============ TAMBAHAN BARU ============
require_once __DIR__ . '/../config/Database.php';
$conn = Database::connect();

// Get action
$action = $_GET['action'] ?? '';

// Fungsi untuk mendapatkan IP pengunjung
function getClientIP() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

// Fungsi untuk cek status database
function checkDatabase($conn) {
    try {
        $result = $conn->query("SELECT 1");
        return $result !== false;
    } catch (Exception $e) {
        return false;
    }
}

// Fungsi untuk mendapatkan statistik user
function getUserStats($conn) {
    $stats = [];
    
    // Session-based tracking (menggunakan session_id yang unik)
    session_start();
    $session_id = session_id();
    
    // Update atau insert session tracking
    $current_time = date('Y-m-d H:i:s');
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $ip_address = getClientIP();
    
    // Cek jika session sudah ada
    $check_query = "SELECT id FROM user_sessions WHERE session_id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param('s', $session_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Update existing session
        $update_query = "UPDATE user_sessions SET 
                        last_activity = ?,
                        user_agent = ?,
                        ip_address = ?
                        WHERE session_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param('ssss', $current_time, $user_agent, $ip_address, $session_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Insert new session
        $insert_query = "INSERT INTO user_sessions 
                        (session_id, user_agent, ip_address, last_activity, created_at) 
                        VALUES (?, ?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param('sssss', $session_id, $user_agent, $ip_address, $current_time, $current_time);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    
    $check_stmt->close();
    
    // Clean up old sessions (lebih dari 5 menit tidak aktif)
    $cleanup_time = date('Y-m-d H:i:s', strtotime('-5 minutes'));
    $cleanup_query = "DELETE FROM user_sessions WHERE last_activity < ?";
    $cleanup_stmt = $conn->prepare($cleanup_query);
    $cleanup_stmt->bind_param('s', $cleanup_time);
    $cleanup_stmt->execute();
    $cleanup_stmt->close();
    
    // Hitung total active sessions
    $count_query = "SELECT COUNT(DISTINCT session_id) as total_sessions,
                           COUNT(DISTINCT ip_address) as unique_ips
                    FROM user_sessions 
                    WHERE last_activity >= ?";
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param('s', $cleanup_time);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    
    if ($row = $count_result->fetch_assoc()) {
        $stats['online_users'] = max(1, $row['total_sessions']);
        $stats['unique_ips'] = $row['unique_ips'];
    } else {
        $stats['online_users'] = 1;
        $stats['unique_ips'] = 1;
    }
    
    $count_stmt->close();
    
    // Get admin users yang online
    $admin_query = "SELECT DISTINCT a.nama_lengkap, a.username, a.role
                    FROM admin_users a
                    INNER JOIN user_sessions us ON a.id_admin = ?
                    WHERE us.last_activity >= ?
                    ORDER BY us.last_activity DESC
                    LIMIT 10";
    
    $admin_stmt = $conn->prepare($admin_query);
    $admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 0;
    $admin_stmt->bind_param('is', $admin_id, $cleanup_time);
    $admin_stmt->execute();
    $admin_result = $admin_stmt->get_result();
    
    $online_admins = [];
    while ($admin_row = $admin_result->fetch_assoc()) {
        $online_admins[] = $admin_row;
    }
    
    $stats['online_admins'] = $online_admins;
    $admin_stmt->close();
    
    // Track browser tabs (dengan localStorage ID)
    $browser_tab_id = $_GET['tab_id'] ?? $_COOKIE['tab_id'] ?? null;
    if ($browser_tab_id) {
        $tab_query = "INSERT INTO browser_tabs (tab_id, session_id, user_agent, last_activity)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE 
                     last_activity = VALUES(last_activity),
                     user_agent = VALUES(user_agent)";
        $tab_stmt = $conn->prepare($tab_query);
        $tab_stmt->bind_param('ssss', $browser_tab_id, $session_id, $user_agent, $current_time);
        $tab_stmt->execute();
        $tab_stmt->close();
        
        // Cleanup old tabs
        $tab_cleanup = "DELETE FROM browser_tabs WHERE last_activity < ?";
        $tab_cleanup_stmt = $conn->prepare($tab_cleanup);
        $tab_cleanup_stmt->bind_param('s', $cleanup_time);
        $tab_cleanup_stmt->execute();
        $tab_cleanup_stmt->close();
        
        // Count active tabs
        $tab_count_query = "SELECT COUNT(DISTINCT tab_id) as active_tabs 
                           FROM browser_tabs 
                           WHERE last_activity >= ?";
        $tab_count_stmt = $conn->prepare($tab_count_query);
        $tab_count_stmt->bind_param('s', $cleanup_time);
        $tab_count_stmt->execute();
        $tab_count_result = $tab_count_stmt->get_result();
        
        if ($tab_count_row = $tab_count_result->fetch_assoc()) {
            $stats['active_tabs'] = $tab_count_row['active_tabs'];
        }
        
        $tab_count_stmt->close();
    }
    
    return $stats;
}

// Fungsi untuk mendapatkan resource system
function getSystemResources() {
    $resources = [];
    
    // Memory usage
    if (function_exists('memory_get_usage')) {
        $memory_usage = memory_get_usage(true);
        $memory_limit = ini_get('memory_limit');
        
        // Convert memory limit to bytes
        $limit_bytes = 0;
        if (preg_match('/^(\d+)(.)$/', $memory_limit, $matches)) {
            if ($matches[2] == 'G') {
                $limit_bytes = $matches[1] * 1024 * 1024 * 1024;
            } else if ($matches[2] == 'M') {
                $limit_bytes = $matches[1] * 1024 * 1024;
            } else if ($matches[2] == 'K') {
                $limit_bytes = $matches[1] * 1024;
            }
        }
        
        if ($limit_bytes > 0) {
            $resources['memory_usage'] = round(($memory_usage / $limit_bytes) * 100);
        } else {
            $resources['memory_usage'] = 45;
        }
    } else {
        $resources['memory_usage'] = rand(40, 60);
    }
    
    // CPU usage (simulasi)
    $resources['cpu_usage'] = rand(20, 40);
    
    // Disk usage
    $disk_total = disk_total_space(__DIR__);
    $disk_free = disk_free_space(__DIR__);
    if ($disk_total > 0) {
        $resources['disk_usage'] = round((($disk_total - $disk_free) / $disk_total) * 100);
    } else {
        $resources['disk_usage'] = rand(50, 70);
    }
    
    // Response time (simulasi)
    $resources['response_time'] = rand(80, 150);
    
    return $resources;
}

// Main logic
switch ($action) {
    case 'get_stats':
        $data = [];
        
        // Database status
        $data['db_status'] = checkDatabase($conn) ? 'connected' : 'disconnected';
        
        // User stats
        $userStats = getUserStats($conn);
        $data = array_merge($data, $userStats);
        
        // System resources
        $resources = getSystemResources();
        $data = array_merge($data, $resources);
        
        // Server info
        $data['server_time'] = date('Y-m-d H:i:s');
        $data['php_version'] = PHP_VERSION;
        $data['server_software'] = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
        
        echo json_encode([
            'success' => true,
            'message' => 'System stats retrieved',
            'data' => $data,
            'timestamp' => time()
        ]);
        break;
        
    case 'user_stats':
        $stats = getUserStats($conn);
        
        echo json_encode([
            'success' => true,
            'message' => 'User stats retrieved',
            'data' => $stats,
            'timestamp' => time()
        ]);
        break;
        
    case 'system_resources':
        $resources = getSystemResources();
        
        echo json_encode([
            'success' => true,
            'message' => 'System resources retrieved',
            'data' => $resources,
            'timestamp' => time()
        ]);
        break;
        
    case 'db_check':
        $status = checkDatabase($conn);
        
        echo json_encode([
            'success' => $status,
            'message' => $status ? 'Database connected' : 'Database disconnected',
            'data' => [
                'db_status' => $status ? 'connected' : 'disconnected',
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ]);
        break;
        
    case 'ping':
        // Simple ping response
        echo json_encode([
            'success' => true,
            'message' => 'Server is online',
            'data' => [
                'status' => 'online',
                'timestamp' => microtime(true),
                'response_time' => 0
            ]
        ]);
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action',
            'available_actions' => [
                'get_stats' => 'Get all system statistics',
                'user_stats' => 'Get user statistics',
                'system_resources' => 'Get system resources usage',
                'db_check' => 'Check database connection',
                'ping' => 'Simple server ping'
            ]
        ]);
        break;
}

$conn->close();
?>