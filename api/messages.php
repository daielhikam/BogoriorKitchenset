<?php
// api/messages.php - API untuk Messages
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
        get_all_messages($conn);
        break;
        
    case 'mark_read':
        mark_message_read($conn);
        break;
        
    case 'mark_all_read':
        mark_all_messages_read($conn);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

function get_all_messages($conn) {
    try {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        
        // Get messages from pesan_kontak table
        $stmt = $conn->prepare("
            SELECT id_pesan, nama_pengirim, subjek, pesan, status_pesan, created_at
            FROM pesan_kontak
            ORDER BY created_at DESC
            LIMIT ?
        ");
        
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $messages[] = [
                'id_pesan' => $row['id_pesan'],
                'sender' => $row['nama_pengirim'],
                'subject' => $row['subjek'],
                'message' => $row['pesan'],
                'read' => $row['status_pesan'] !== 'baru',
                'created_at' => $row['created_at'],
                'time_ago' => time_ago($row['created_at'])
            ];
        }
        
        echo json_encode([
            'success' => true,
            'messages' => $messages
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching messages',
            'error' => $e->getMessage()
        ]);
    }
}

function mark_message_read($conn) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id <= 0) {
            throw new Exception('ID message tidak valid');
        }
        
        // Update pesan_kontak table
        $stmt = $conn->prepare("
            UPDATE pesan_kontak 
            SET status_pesan = 'dibaca', dibaca_pada = NOW() 
            WHERE id_pesan = ?
        ");
        
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => 'Message marked as read'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function mark_all_messages_read($conn) {
    try {
        // Update all unread messages
        $stmt = $conn->prepare("
            UPDATE pesan_kontak 
            SET status_pesan = 'dibaca', dibaca_pada = NOW() 
            WHERE status_pesan = 'baru'
        ");
        
        $stmt->execute();
        $updatedCount = $stmt->affected_rows;
        
        echo json_encode([
            'success' => true,
            'message' => "$updatedCount messages marked as read"
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

// Helper function to calculate time ago
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } else if ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } else if ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } else if ($diff < 604800) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M j, Y', $time);
    }
}

 $conn->close();
?>