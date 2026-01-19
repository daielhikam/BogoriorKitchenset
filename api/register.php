<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();
require_once __DIR__ . '/../../config/Database.php';

$conn = Database::connect();

// Get action
$action = $_GET['action'] ?? 'register';

switch ($action) {
    case 'register':
        handle_register($conn);
        break;
        
    case 'validate_username':
        validate_username($conn);
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action'
        ]);
        break;
}

/**
 * Handle registration
 */
function handle_register($conn) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    // Validate all required fields
    $required = ['fullName', 'email', 'whatsapp', 'registrationKey', 'username', 'password', 'confirmPassword', 'role'];
    
    foreach ($required as $field) {
        if (empty($input[$field])) {
            echo json_encode([
                'success' => false,
                'message' => "Field {$field} harus diisi"
            ]);
            return;
        }
    }
    
    // Extract data
    $fullName = $conn->real_escape_string($input['fullName']);
    $email = $conn->real_escape_string($input['email']);
    $whatsapp = $conn->real_escape_string($input['whatsapp']);
    $address = $conn->real_escape_string($input['address'] ?? '');
    $bio = $conn->real_escape_string($input['bio'] ?? '');
    $registrationKey = $conn->real_escape_string($input['registrationKey']);
    $username = $conn->real_escape_string($input['username']);
    $password = $input['password'];
    $confirmPassword = $input['confirmPassword'];
    $role = $conn->real_escape_string($input['role']);
    
    // Validate passwords match
    if ($password !== $confirmPassword) {
        echo json_encode([
            'success' => false,
            'message' => 'Password tidak sama'
        ]);
        return;
    }
    
    // Validate password strength
    if (strlen($password) < 8) {
        echo json_encode([
            'success' => false,
            'message' => 'Password minimal 8 karakter'
        ]);
        return;
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false,
            'message' => 'Format email tidak valid'
        ]);
        return;
    }
    
    // Validate WhatsApp number
    if (!preg_match('/^628[0-9]{8,12}$/', $whatsapp)) {
        echo json_encode([
            'success' => false,
            'message' => 'Format WhatsApp tidak valid. Gunakan: 628xxxxxxxxxx'
        ]);
        return;
    }
    
    try {
        // Check if username already exists
        $checkUser = $conn->prepare("SELECT COUNT(*) as count FROM admin_users WHERE username = ? OR email = ?");
        $checkUser->bind_param("ss", $username, $email);
        $checkUser->execute();
        $result = $checkUser->get_result();
        $data = $result->fetch_assoc();
        
        if ($data['count'] > 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Username atau email sudah digunakan'
            ]);
            return;
        }
        
        // Validate registration key format
        if (!preg_match('/^BOGORIOR-(ADMIN|DESAINER|MARKETING|CS|SUPER_ADMIN)-\d{4}-[A-Z0-9]{8}$/', $registrationKey)) {
            echo json_encode([
                'success' => false,
                'message' => 'Format registration key tidak valid'
            ]);
            return;
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Generate avatar URL
        $avatarUrl = "https://ui-avatars.com/api/?name=" . urlencode($fullName) . "&background=059669&color=fff";
        
        // Insert new admin user (status pending approval)
        $stmt = $conn->prepare("INSERT INTO admin_users (
            username, 
            password, 
            nama_lengkap, 
            email, 
            no_whatsapp, 
            alamat, 
            bio, 
            role, 
            avatar_url, 
            status_akun,
            registration_key,
            created_at,
            updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW(), NOW())");
        
        $stmt->bind_param(
            "ssssssssss", 
            $username, 
            $hashedPassword, 
            $fullName, 
            $email, 
            $whatsapp, 
            $address, 
            $bio, 
            $role, 
            $avatarUrl,
            $registrationKey
        );
        
        if ($stmt->execute()) {
            $adminId = $stmt->insert_id;
            
            // Log registration activity
            log_activity($conn, 'register', 'auth', "New admin registration: {$username} ({$fullName})", $adminId);
            
            // Send notification to super admin (in production)
            // You can add email notification here
            
            echo json_encode([
                'success' => true,
                'message' => 'Pendaftaran berhasil! Akun Anda akan diaktifkan setelah disetujui oleh super admin.',
                'user_id' => $adminId,
                'username' => $username,
                'status' => 'pending'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Registration Error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
        ]);
    }
}

/**
 * Validate username availability
 */
function validate_username($conn) {
    $username = $_GET['username'] ?? '';
    
    if (empty($username)) {
        echo json_encode([
            'success' => false,
            'message' => 'Username tidak boleh kosong'
        ]);
        return;
    }
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admin_users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        
        $available = $data['count'] == 0;
        
        echo json_encode([
            'success' => true,
            'available' => $available,
            'message' => $available ? 'Username tersedia' : 'Username sudah digunakan'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error checking username'
        ]);
    }
}

/**
 * Log activity
 */
function log_activity($conn, $type, $module, $description, $adminId = null) {
    try {
        $stmt = $conn->prepare("INSERT INTO aktivitas_admin (id_admin, tipe_aktivitas, modul, deskripsi, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("isss", $adminId, $type, $module, $description);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        error_log("Activity Log Error: " . $e->getMessage());
    }
}

$conn->close();
?>