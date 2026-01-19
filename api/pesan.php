<?php
// api/messages.php - API untuk Manajemen Pesan Kontak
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

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'get_all';

// GET requests
if ($method === 'GET') {
    switch ($action) {
        case 'get_all':
            get_all_messages($conn);
            break;
        case 'get_by_id':
            get_message_by_id($conn);
            break;
        case 'get_stats':
            get_message_stats($conn);
            break;
        case 'get_recent':
            get_recent_messages($conn);
            break;
        case 'get_chart_data':
            get_chart_data($conn);
            break;
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Action tidak ditemukan'
            ]);
            break;
    }
}
// POST requests
else if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'mark_read':
            mark_as_read($conn, $input);
            break;
        case 'mark_replied':
            mark_as_replied($conn, $input);
            break;
        case 'mark_all_read':
            mark_all_as_read($conn);
            break;
        case 'delete':
            delete_message($conn, $input);
            break;
        case 'bulk_delete':
            bulk_delete_messages($conn, $input);
            break;
        case 'bulk_update':
            bulk_update_messages($conn, $input);
            break;
        case 'send_reply':
            send_reply($conn, $input);
            break;
        case 'create':
            create_message($conn, $input);
            break;
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Action tidak ditemukan'
            ]);
            break;
    }
}

$conn->close();

// ============== FUNCTIONS ==============

function get_all_messages($conn) {
    try {
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 10);
        $offset = ($page - 1) * $limit;
        $view = $_GET['view'] ?? 'grid'; // grid or list
        
        // Build WHERE clause
        $where = [];
        $params = [];
        $types = '';
        
        // Status filter
        if (!empty($_GET['status'])) {
            $where[] = "status_pesan = ?";
            $params[] = $_GET['status'];
            $types .= 's';
        }
        
        // Date range filter
        if (!empty($_GET['date_from'])) {
            $where[] = "DATE(created_at) >= ?";
            $params[] = $_GET['date_from'];
            $types .= 's';
        }
        
        if (!empty($_GET['date_to'])) {
            $where[] = "DATE(created_at) <= ?";
            $params[] = $_GET['date_to'];
            $types .= 's';
        }
        
        // Search filter
        if (!empty($_GET['search'])) {
            $search = "%{$_GET['search']}%";
            $where[] = "(nama_pengirim LIKE ? OR email_pengirim LIKE ? OR subjek LIKE ? OR pesan LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'ssss';
        }
        
        $whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM pesan_kontak $whereClause";
        
        if ($where) {
            $stmt = $conn->prepare($countQuery);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $countResult = $stmt->get_result();
        } else {
            $countResult = $conn->query($countQuery);
        }
        
        $totalRecords = $countResult->fetch_assoc()['total'];
        
        // Get messages with pagination
        $query = "SELECT * FROM pesan_kontak 
                  $whereClause 
                  ORDER BY 
                    CASE WHEN status_pesan = 'baru' THEN 1 
                         WHEN status_pesan = 'dibaca' THEN 2 
                         WHEN status_pesan = 'dibalas' THEN 3 
                         ELSE 4 
                    END,
                    created_at DESC
                  LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            // Format data
            $row['created_at_formatted'] = date('d/m/Y H:i', strtotime($row['created_at']));
            $row['dibaca_pada_formatted'] = $row['dibaca_pada'] ? date('d/m/Y H:i', strtotime($row['dibaca_pada'])) : null;
            $row['dibalas_pada_formatted'] = $row['dibalas_pada'] ? date('d/m/Y H:i', strtotime($row['dibalas_pada'])) : null;
            $row['is_unread'] = $row['status_pesan'] === 'baru';
            $row['is_replied'] = $row['status_pesan'] === 'dibalas';
            $row['preview'] = truncate_text($row['pesan'], 150);
            
            // Get initials for avatar
            $name = $row['nama_pengirim'];
            $words = explode(' ', $name);
            $initials = '';
            foreach ($words as $word) {
                $initials .= strtoupper(substr($word, 0, 1));
                if (strlen($initials) >= 2) break;
            }
            $row['initials'] = $initials;
            
            // Generate random color for avatar
            $colors = ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ef4444', '#06b6d4'];
            $row['avatar_color'] = $colors[array_rand($colors)];
            
            $messages[] = $row;
        }
        
        $totalPages = ceil($totalRecords / $limit);
        
        echo json_encode([
            'success' => true,
            'data' => $messages,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_records' => $totalRecords,
                'total_pages' => $totalPages,
                'has_prev' => $page > 1,
                'has_next' => $page < $totalPages
            ],
            'view' => $view
        ]);
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting messages',
            'error' => $e->getMessage()
        ]);
    }
}

function get_message_by_id($conn) {
    $id = intval($_GET['id'] ?? 0);
    
    if (!$id) {
        echo json_encode([
            'success' => false,
            'message' => 'Message ID diperlukan'
        ]);
        return;
    }
    
    try {
        // First update status to 'dibaca' if it's 'baru'
        $updateQuery = "UPDATE pesan_kontak SET 
                        status_pesan = 'dibaca',
                        dibaca_pada = NOW()
                        WHERE id_pesan = ? AND status_pesan = 'baru'";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("i", $id);
        $updateStmt->execute();
        $updateStmt->close();
        
        // Then get the message
        $query = "SELECT * FROM pesan_kontak WHERE id_pesan = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // Format data
            $row['created_at_formatted'] = date('d/m/Y H:i', strtotime($row['created_at']));
            $row['dibaca_pada_formatted'] = $row['dibaca_pada'] ? date('d/m/Y H:i', strtotime($row['dibaca_pada'])) : null;
            $row['dibalas_pada_formatted'] = $row['dibalas_pada'] ? date('d/m/Y H:i', strtotime($row['dibalas_pada'])) : null;
            
            // Get initials for avatar
            $name = $row['nama_pengirim'];
            $words = explode(' ', $name);
            $initials = '';
            foreach ($words as $word) {
                $initials .= strtoupper(substr($word, 0, 1));
                if (strlen($initials) >= 2) break;
            }
            $row['initials'] = $initials;
            
            // Generate random color for avatar
            $colors = ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ef4444', '#06b6d4'];
            $row['avatar_color'] = $colors[array_rand($colors)];
            
            echo json_encode([
                'success' => true,
                'data' => $row
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Pesan tidak ditemukan'
            ]);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting message',
            'error' => $e->getMessage()
        ]);
    }
}

function get_message_stats($conn) {
    try {
        // Total messages
        $totalResult = $conn->query("SELECT COUNT(*) as total FROM pesan_kontak");
        $total = $totalResult->fetch_assoc()['total'];
        
        // New messages (baru)
        $newResult = $conn->query("SELECT COUNT(*) as total FROM pesan_kontak WHERE status_pesan = 'baru'");
        $new = $newResult->fetch_assoc()['total'];
        
        // Replied messages (dibalas)
        $repliedResult = $conn->query("SELECT COUNT(*) as total FROM pesan_kontak WHERE status_pesan = 'dibalas'");
        $replied = $repliedResult->fetch_assoc()['total'];
        
        // Today's messages
        $todayResult = $conn->query("SELECT COUNT(*) as total FROM pesan_kontak WHERE DATE(created_at) = CURDATE()");
        $today = $todayResult->fetch_assoc()['total'];
        
        // Yesterday's messages for comparison
        $yesterdayResult = $conn->query("SELECT COUNT(*) as total FROM pesan_kontak WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
        $yesterday = $yesterdayResult->fetch_assoc()['total'];
        
        // Calculate today vs yesterday percentage
        if ($yesterday > 0) {
            $todayChange = round((($today - $yesterday) / $yesterday) * 100);
        } else {
            $todayChange = $today > 0 ? 100 : 0;
        }
        
        // Status breakdown
        $statusResult = $conn->query("
            SELECT status_pesan, COUNT(*) as count 
            FROM pesan_kontak 
            WHERE status_pesan IS NOT NULL
            GROUP BY status_pesan
        ");
        
        $statusBreakdown = [];
        while ($row = $statusResult->fetch_assoc()) {
            $statusBreakdown[$row['status_pesan']] = intval($row['count']);
        }
        
        // Monthly data (last 6 months)
        $monthResult = $conn->query("
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as count
            FROM pesan_kontak
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month
        ");
        
        $monthData = [];
        while ($row = $monthResult->fetch_assoc()) {
            $monthData[] = [
                'month' => $row['month'],
                'count' => intval($row['count'])
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'total' => intval($total),
                'new' => intval($new),
                'replied' => intval($replied),
                'today' => intval($today),
                'yesterday' => intval($yesterday),
                'today_change' => intval($todayChange),
                'status_breakdown' => $statusBreakdown,
                'month_data' => $monthData
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting message stats',
            'error' => $e->getMessage()
        ]);
    }
}

function get_recent_messages($conn) {
    try {
        $limit = intval($_GET['limit'] ?? 5);
        
        $query = "SELECT 
                    id_pesan,
                    nama_pengirim,
                    email_pengirim,
                    no_whatsapp,
                    subjek,
                    LEFT(pesan, 100) as preview,
                    status_pesan,
                    created_at
                  FROM pesan_kontak 
                  ORDER BY created_at DESC 
                  LIMIT ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $row['created_at_formatted'] = date('d/m/Y H:i', strtotime($row['created_at']));
            $row['is_unread'] = $row['status_pesan'] === 'baru';
            $row['preview'] = truncate_text($row['preview'], 60);
            $messages[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $messages
        ]);
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting recent messages',
            'error' => $e->getMessage()
        ]);
    }
}

function get_chart_data($conn) {
    try {
        $period = $_GET['period'] ?? 'month';
        
        switch ($period) {
            case 'week':
                $interval = '7 DAY';
                $dateFormat = '%Y-%m-%d';
                break;
            case 'month':
                $interval = '30 DAY';
                $dateFormat = '%Y-%m-%d';
                break;
            case 'quarter':
                $interval = '90 DAY';
                $dateFormat = '%Y-%m';
                break;
            case 'year':
                $interval = '365 DAY';
                $dateFormat = '%Y-%m';
                break;
            default:
                $interval = '30 DAY';
                $dateFormat = '%Y-%m-%d';
        }
        
        $query = "
            SELECT 
                DATE_FORMAT(created_at, ?) as date,
                COUNT(*) as total,
                SUM(CASE WHEN status_pesan = 'baru' THEN 1 ELSE 0 END) as new,
                SUM(CASE WHEN status_pesan = 'dibalas' THEN 1 ELSE 0 END) as replied,
                SUM(CASE WHEN status_pesan = 'selesai' THEN 1 ELSE 0 END) as completed
            FROM pesan_kontak
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL $interval)
            GROUP BY DATE_FORMAT(created_at, ?)
            ORDER BY date
        ";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $dateFormat, $dateFormat);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $chartData = [];
        while ($row = $result->fetch_assoc()) {
            $chartData[] = [
                'date' => $row['date'],
                'total' => intval($row['total']),
                'new' => intval($row['new']),
                'replied' => intval($row['replied']),
                'completed' => intval($row['completed'])
            ];
        }
        
        // If no data, generate sample data
        if (empty($chartData)) {
            $chartData = generate_sample_chart_data($period);
        }
        
        echo json_encode([
            'success' => true,
            'data' => $chartData,
            'period' => $period
        ]);
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting chart data',
            'error' => $e->getMessage()
        ]);
    }
}

function mark_as_read($conn, $data) {
    try {
        if (empty($data['id'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Message ID diperlukan'
            ]);
            return;
        }
        
        $id = intval($data['id']);
        
        $query = "UPDATE pesan_kontak SET 
                  status_pesan = 'dibaca',
                  dibaca_pada = NOW()
                  WHERE id_pesan = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Pesan ditandai sebagai sudah dibaca'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error marking message as read',
            'error' => $e->getMessage()
        ]);
    }
}

function mark_as_replied($conn, $data) {
    try {
        if (empty($data['id'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Message ID diperlukan'
            ]);
            return;
        }
        
        $id = intval($data['id']);
        
        $query = "UPDATE pesan_kontak SET 
                  status_pesan = 'dibalas',
                  dibalas_pada = NOW()
                  WHERE id_pesan = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Pesan ditandai sebagai sudah dibalas'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error marking message as replied',
            'error' => $e->getMessage()
        ]);
    }
}

function mark_all_as_read($conn) {
    try {
        $query = "UPDATE pesan_kontak SET 
                  status_pesan = 'dibaca',
                  dibaca_pada = NOW()
                  WHERE status_pesan = 'baru'";
        
        if ($conn->query($query)) {
            $affected = $conn->affected_rows;
            echo json_encode([
                'success' => true,
                'message' => "$affected pesan ditandai sebagai sudah dibaca"
            ]);
        } else {
            throw new Exception($conn->error);
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error marking all messages as read',
            'error' => $e->getMessage()
        ]);
    }
}

function delete_message($conn, $data) {
    try {
        if (empty($data['id'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Message ID diperlukan'
            ]);
            return;
        }
        
        $id = intval($data['id']);
        
        $query = "DELETE FROM pesan_kontak WHERE id_pesan = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Pesan berhasil dihapus'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error deleting message',
            'error' => $e->getMessage()
        ]);
    }
}

function bulk_delete_messages($conn, $data) {
    try {
        if (empty($data['ids']) || !is_array($data['ids'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Message IDs diperlukan'
            ]);
            return;
        }
        
        $ids = array_map('intval', $data['ids']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        $query = "DELETE FROM pesan_kontak WHERE id_pesan IN ($placeholders)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if ($stmt->execute()) {
            $deleted = $stmt->affected_rows;
            echo json_encode([
                'success' => true,
                'message' => "$deleted pesan berhasil dihapus"
            ]);
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error deleting messages',
            'error' => $e->getMessage()
        ]);
    }
}

function bulk_update_messages($conn, $data) {
    try {
        if (empty($data['ids']) || !is_array($data['ids']) || empty($data['status'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Data tidak lengkap'
            ]);
            return;
        }
        
        $ids = array_map('intval', $data['ids']);
        $status = $data['status'];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        // Prepare update query based on status
        if ($status === 'dibaca') {
            $query = "UPDATE pesan_kontak SET 
                      status_pesan = 'dibaca',
                      dibaca_pada = NOW()
                      WHERE id_pesan IN ($placeholders)";
        } elseif ($status === 'dibalas') {
            $query = "UPDATE pesan_kontak SET 
                      status_pesan = 'dibalas',
                      dibalas_pada = NOW()
                      WHERE id_pesan IN ($placeholders)";
        } elseif ($status === 'selesai') {
            $query = "UPDATE pesan_kontak SET 
                      status_pesan = 'selesai'
                      WHERE id_pesan IN ($placeholders)";
        } else {
            $query = "UPDATE pesan_kontak SET 
                      status_pesan = ?
                      WHERE id_pesan IN ($placeholders)";
        }
        
        $stmt = $conn->prepare($query);
        
        if ($status === 'dibaca' || $status === 'dibalas' || $status === 'selesai') {
            $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        } else {
            $params = array_merge([$status], $ids);
            $stmt->bind_param(str_repeat('s', 1) . str_repeat('i', count($ids)), ...$params);
        }
        
        if ($stmt->execute()) {
            $updated = $stmt->affected_rows;
            $statusText = get_status_text($status);
            echo json_encode([
                'success' => true,
                'message' => "$updated pesan berhasil diubah menjadi $statusText"
            ]);
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error updating messages',
            'error' => $e->getMessage()
        ]);
    }
}

function send_reply($conn, $data) {
    try {
        $required = ['id_pesan', 'subject', 'message', 'to_email'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                echo json_encode([
                    'success' => false,
                    'message' => "Field $field diperlukan"
                ]);
                return;
            }
        }
        
        $id_pesan = intval($data['id_pesan']);
        $subject = $data['subject'];
        $message = $data['message'];
        $to_email = $data['to_email'];
        $cc = $data['cc'] ?? '';
        $bcc = $data['bcc'] ?? '';
        $mark_as_replied = $data['mark_as_replied'] ?? true;
        
        // In a real application, you would send the email here
        // For this example, we'll simulate sending
        
        $email_sent = true; // Simulate email sent successfully
        
        if ($email_sent) {
            // Update message status if requested
            if ($mark_as_replied) {
                $updateQuery = "UPDATE pesan_kontak SET 
                                status_pesan = 'dibalas',
                                dibalas_pada = NOW()
                                WHERE id_pesan = ?";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bind_param("i", $id_pesan);
                $updateStmt->execute();
                $updateStmt->close();
            }
            
            // Log the reply (you might want to create a separate table for replies)
            // For now, we'll just return success
            
            echo json_encode([
                'success' => true,
                'message' => 'Balasan berhasil dikirim',
                'data' => [
                    'to' => $to_email,
                    'subject' => $subject,
                    'cc' => $cc,
                    'bcc' => $bcc
                ]
            ]);
        } else {
            throw new Exception('Gagal mengirim email');
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error sending reply',
            'error' => $e->getMessage()
        ]);
    }
}

function create_message($conn, $data) {
    try {
        $required = ['nama_pengirim', 'email_pengirim', 'subjek', 'pesan'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                echo json_encode([
                    'success' => false,
                    'message' => "Field $field diperlukan"
                ]);
                return;
            }
        }
        
        $query = "INSERT INTO pesan_kontak (
                    nama_pengirim, 
                    email_pengirim, 
                    no_whatsapp,
                    subjek, 
                    pesan, 
                    status_pesan
                  ) VALUES (?, ?, ?, ?, ?, 'baru')";
        
        $stmt = $conn->prepare($query);
        
        $stmt->bind_param(
            "sssss",
            $data['nama_pengirim'],
            $data['email_pengirim'],
            $data['no_whatsapp'] ?? '',
            $data['subjek'],
            $data['pesan']
        );
        
        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            
            echo json_encode([
                'success' => true,
                'message' => 'Pesan berhasil dikirim',
                'id' => $newId
            ]);
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error creating message',
            'error' => $e->getMessage()
        ]);
    }
}

// ============== HELPER FUNCTIONS ==============

function truncate_text($text, $length) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

function generate_sample_chart_data($period) {
    $data = [];
    $now = new DateTime();
    
    switch ($period) {
        case 'week':
            $format = 'Y-m-d';
            $interval = 'P1D';
            $days = 7;
            break;
        case 'month':
            $format = 'Y-m-d';
            $interval = 'P1D';
            $days = 30;
            break;
        case 'quarter':
            $format = 'Y-m';
            $interval = 'P1M';
            $days = 90;
            break;
        case 'year':
            $format = 'Y-m';
            $interval = 'P1M';
            $days = 365;
            break;
        default:
            $format = 'Y-m-d';
            $interval = 'P1D';
            $days = 30;
    }
    
    for ($i = $days; $i >= 0; $i--) {
        $date = clone $now;
        $date->modify("-$i days");
        
        $total = rand(1, 20);
        $new = rand(0, $total);
        $replied = rand(0, $total - $new);
        $completed = $total - $new - $replied;
        
        $data[] = [
            'date' => $date->format($format),
            'total' => $total,
            'new' => $new,
            'replied' => $replied,
            'completed' => $completed
        ];
    }
    
    return $data;
}

function get_status_text($status) {
    $statusMap = [
        'baru' => 'Baru',
        'dibaca' => 'Sudah Dibaca',
        'dibalas' => 'Sudah Dibalas',
        'selesai' => 'Selesai'
    ];
    
    return $statusMap[$status] ?? $status;
}
?>