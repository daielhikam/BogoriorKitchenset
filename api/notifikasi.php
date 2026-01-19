<?php
// api/notifications.php - API untuk Notifications
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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
        get_all_notifications($conn);
        break;
        
    case 'mark_read':
        mark_notification_read($conn);
        break;
        
    case 'mark_all_read':
        mark_all_notifications_read($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_notifications($conn) {
    try {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        
        // In a real implementation, get from notifikasi_admin table
        // For now, return simulated data
        $notifications = [
            [
                'id_notifikasi' => 1,
                'tipe_notifikasi' => 'info',
                'judul' => 'New Customer',
                'pesan' => 'Ahmad Rizki just registered as a new customer',
                'link' => 'admin/pelanggan.html',
                'dibaca' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-10 minutes')),
                'time_ago' => '10 minutes ago'
            ],
            [
                'id_notifikasi' => 2,
                'tipe_notifikasi' => 'warning',
                'judul' => 'Project Update',
                'pesan' => 'Project #KS2024-0001 has been updated to "In Progress"',
                'link' => 'admin/project.html?id=1',
                'dibaca' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 hour')),
                'time_ago' => '1 hour ago'
            ],
            [
                'id_notifikasi' => 3,
                'tipe_notifikasi' => 'warning',
                'judul' => 'System Maintenance',
                'pesan' => 'Scheduled maintenance will occur tonight at 2 AM',
                'link' => null,
                'dibaca' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours')),
                'time_ago' => '3 hours ago'
            ]
        ];
        
        echo json_encode([
            'success' => true,
            'notifications' => array_slice($notifications, 0, $limit)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching notifications',
            'error' => $e->getMessage()
        ]);
    }
}

function mark_notification_read($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID notification tidak valid');
        }
        
        // In a real implementation, update notifikasi_admin table
        // For now, just return success
        
        echo json_encode([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function mark_all_notifications_read($conn) {
    try {
        // In a real implementation, update all unread notifications for current user
        // For now, just return success
        
        echo json_encode([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

 $conn->close();
?>