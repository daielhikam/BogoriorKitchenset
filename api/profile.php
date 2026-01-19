<?php
// api/profile.php - API untuk Management Profile Admin
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();

// Cek sesi admin
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['admin_logged_in'])) {
    // Jika tidak ada sesi, coba validasi dari token atau return error
    // Untuk contoh ini, kita asumsikan user sudah login via components.js/validasi token
    // Di production, lakukan validasi JWT atau Session check yang ketat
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

// Ambil admin ID dari sesi atau parameter (sesuaikan dengan sistem auth Anda)
// Default kita ambil dari sesi, tapi untuk testing bisa via GET parameter
 $admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_GET['admin_id']) ? (int)$_GET['admin_id'] : 1);

// Jika admin_id masih 0 dan tidak ada sesi, return error (kecuali mode testing)
if ($admin_id === 0 && !isset($_GET['testing'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized: No valid admin session'
    ]);
    exit();
}

 $action = $_GET['action'] ?? 'get_profile';

switch ($action) {
    case 'get_profile':
        get_profile($conn, $admin_id);
        break;
        
    case 'update_profile':
        update_profile($conn, $admin_id);
        break;
        
    case 'change_password':
        change_password($conn, $admin_id);
        break;
        
    case 'upload_avatar':
        upload_avatar($conn, $admin_id);
        break;
        
    case 'get_activities':
        get_activities($conn, $admin_id);
        break;
        
    case 'get_stats':
        get_stats($conn, $admin_id);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak ditemukan'
        ]);
        break;
}

// --- FUNCTION DEFINITIONS ---

function get_profile($conn, $admin_id) {
    try {
        // Ambil data admin berdasarkan ID
        $stmt = $conn->prepare("
            SELECT id_admin, username, nama_lengkap, email, whatsapp, role, 
                   foto_profil, alamat, bio, last_login, last_ip, created_at, aktif
            FROM admin_users 
            WHERE id_admin = ?
        ");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Admin tidak ditemukan');
        }
        
        $admin = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $admin
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function update_profile($conn, $admin_id) {
    try {
        // Ambil input JSON
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            // Coba jika data dikirim sebagai POST form-data
            $input = $_POST;
        }

        // Validate required fields
        $required = ['nama_lengkap', 'email', 'whatsapp'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field harus diisi");
            }
        }
        
        // Validate Email
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }
        
        // Cek duplikasi email (kecuali email milik sendiri)
        $stmt = $conn->prepare("SELECT id_admin FROM admin_users WHERE email = ? AND id_admin != ?");
        $stmt->bind_param("si", $input['email'], $admin_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception('Email sudah digunakan oleh admin lain');
        }
        $stmt->close();
        
        // Validate WhatsApp (Basic regex)
        $clean_whatsapp = preg_replace('/[^0-9]/', '', $input['whatsapp']);
        if (strlen($clean_whatsapp) < 10 || strlen($clean_whatsapp) > 15) {
            throw new Exception('Nomor WhatsApp tidak valid (min 10 digit)');
        }
        
        // Prepare data
        $nama_lengkap = trim($input['nama_lengkap']);
        $email = trim($input['email']);
        $whatsapp = $clean_whatsapp;
        $alamat = isset($input['alamat']) ? trim($input['alamat']) : null;
        $bio = isset($input['bio']) ? trim($input['bio']) : null;
        
        // Update Database
        $stmt = $conn->prepare("
            UPDATE admin_users SET
                nama_lengkap = ?, email = ?, whatsapp = ?, alamat = ?, bio = ?, updated_at = NOW()
            WHERE id_admin = ?
        ");
        
        $stmt->bind_param("sssssi", $nama_lengkap, $email, $whatsapp, $alamat, $bio, $admin_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate data profil: ' . $stmt->error);
        }
        
        $stmt->close();
        
        // Log Activity
        log_activity($conn, $admin_id, 'update', 'Profile', 'Update data profil sendiri');
        
        echo json_encode([
            'success' => true,
            'message' => 'Profil berhasil diperbarui'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function change_password($conn, $admin_id) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) $input = $_POST;

        $current_password = $input['current_password'] ?? '';
        $new_password = $input['new_password'] ?? '';
        $confirm_password = $input['confirm_password'] ?? '';
        
        // Validasi Input
        if (empty($current_password) || empty($new_password)) {
            throw new Exception('Password saat ini dan baru harus diisi');
        }
        
        if ($new_password !== $confirm_password) {
            throw new Exception('Password baru dan konfirmasi tidak cocok');
        }
        
        // Validasi Kekuatan Password (Minimal 8 karakter, 1 huruf besar, 1 angka)
        if (strlen($new_password) < 8 || !preg_match('/[A-Z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
            throw new Exception('Password harus minimal 8 karakter, mengandung huruf besar dan angka');
        }
        
        // Ambil password lama dari database
        $stmt = $conn->prepare("SELECT password FROM admin_users WHERE id_admin = ?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Admin tidak ditemukan');
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Verifikasi Password Lama
        if (!password_verify($current_password, $user['password'])) {
            throw new Exception('Password saat ini salah');
        }
        
        // Hash Password Baru
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update Password
        $stmt = $conn->prepare("UPDATE admin_users SET password = ?, updated_at = NOW() WHERE id_admin = ?");
        $stmt->bind_param("si", $new_password_hash, $admin_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal mengupdate password');
        }
        $stmt->close();
        
        // Log Activity
        log_activity($conn, $admin_id, 'security', 'Profile', 'Mengubah password akun');
        
        echo json_encode([
            'success' => true,
            'message' => 'Password berhasil diubah'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function upload_avatar($conn, $admin_id) {
    try {
        if (!isset($_FILES['avatar'])) {
            throw new Exception('Tidak ada file yang diupload');
        }
        
        $file = $_FILES['avatar'];
        
        // Validasi Error Upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Gagal upload file. Error code: ' . $file['error']);
        }
        
        // Validasi Ukuran (Max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception('Ukuran file maksimal 2MB');
        }
        
        // Validasi Tipe File
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, $allowed_types)) {
            throw new Exception('Format file harus JPG, PNG, atau GIF');
        }
        
        // Generate Nama File Unik
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = 'admin_' . $admin_id . '_' . time() . '.' . $extension;
        
        // Tentukan Direktori Upload (Buat folder jika belum ada)
        $upload_dir = __DIR__ . '/../uploads/avatars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $upload_path = $upload_dir . $new_filename;
        
        // Pindahkan File
        if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
            throw new Exception('Gagal menyimpan file ke server');
        }
        
        // Hapus file lama jika ada (Opsional, agar server tidak penuh)
        $stmt = $conn->prepare("SELECT foto_profil FROM admin_users WHERE id_admin = ?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $old_avatar = $result['foto_profil'];
        $stmt->close();
        
        if ($old_avatar && file_exists(__DIR__ . '/../' . $old_avatar)) {
            // Hanya hapus jika file adalah upload sebelumnya (bukan url external ui-avatars)
            if (strpos($old_avatar, 'uploads/') !== false) {
                unlink(__DIR__ . '/../' . $old_avatar);
            }
        }
        
        // Path untuk disimpan di Database (Relatif dari root)
        $db_path = 'uploads/avatars/' . $new_filename;
        
        // Update Database
        $stmt = $conn->prepare("UPDATE admin_users SET foto_profil = ?, updated_at = NOW() WHERE id_admin = ?");
        $stmt->bind_param("si", $db_path, $admin_id);
        
        if (!$stmt->execute()) {
            // Rollback file jika database gagal
            unlink($upload_path);
            throw new Exception('Gagal update database');
        }
        $stmt->close();
        
        // Log Activity
        log_activity($conn, $admin_id, 'update', 'Profile', 'Mengupload foto profil baru');
        
        echo json_encode([
            'success' => true,
            'message' => 'Foto profil berhasil diupload',
            'path' => $db_path
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_activities($conn, $admin_id) {
    try {
        // Ambil 5 aktivitas terakhir dari tabel aktivitas_admin
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
        
        $stmt = $conn->prepare("
            SELECT tipe_aktivitas, modul, deskripsi, created_at 
            FROM aktivitas_admin 
            WHERE id_admin = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("ii", $admin_id, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activities = [];
        while ($row = $result->fetch_assoc()) {
            // Format icon berdasarkan tipe
            $iconMap = [
                'login' => 'fas fa-sign-in-alt',
                'update' => 'fas fa-edit',
                'delete' => 'fas fa-trash',
                'security' => 'fas fa-key',
                'create' => 'fas fa-plus'
            ];
            
            $colorMap = [
                'login' => 'text-success',
                'update' => 'text-info',
                'delete' => 'text-danger',
                'security' => 'text-warning',
                'create' => 'text-primary'
            ];

            $activities[] = [
                'type' => $row['tipe_aktivitas'],
                'desc' => $row['deskripsi'],
                'module' => $row['modul'],
                'time' => time_ago_string($row['created_at']),
                'icon' => $iconMap[$row['tipe_aktivitas']] ?? 'fas fa-history',
                'color' => $colorMap[$row['tipe_aktivitas']] ?? 'text-gray-500'
            ];
        }
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'data' => $activities
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get_stats($conn, $admin_id) {
    try {
        // Hitung aktivitas bulan ini
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM aktivitas_admin 
            WHERE id_admin = ? 
            AND MONTH(created_at) = MONTH(CURDATE()) 
            AND YEAR(created_at) = YEAR(CURDATE())
        ");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $monthly_activity = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // Total Admin
        $total_admins_result = $conn->query("SELECT COUNT(*) as count FROM admin_users WHERE aktif = 1");
        $total_admins = $total_admins_result->fetch_assoc()['count'];
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'monthly_activity' => (int)$monthly_activity,
                'total_admins' => (int)$total_admins
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

// Helper: Log Activity
function log_activity($conn, $admin_id, $type, $module, $description) {
    try {
        $stmt = $conn->prepare("
            INSERT INTO aktivitas_admin (id_admin, tipe_aktivitas, modul, deskripsi, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $stmt->bind_param("issss", $admin_id, $type, $module, $description, $ip, $ua);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        // Silent fail agar tidak mengganggu proses utama
        error_log("Log activity failed: " . $e->getMessage());
    }
}

// Helper: Format Waktu "Time Ago"
function time_ago_string($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return "Baru saja";
    } elseif ($diff < 3600) {
        return floor($diff / 60) . " menit yang lalu";
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . " jam yang lalu";
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . " hari yang lalu";
    } elseif ($diff < 2629743) {
        return floor($diff / 604800) . " minggu yang lalu";
    } else {
        return date('d M Y', $time);
    }
}

 $conn->close();
?>