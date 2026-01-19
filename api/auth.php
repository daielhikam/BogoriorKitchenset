?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight request<
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session untuk development
session_start();

// Load database configuration
require_once __DIR__ . '/../config/Database.php';

try {
    $conn = Database::connect();
} catch (Exception $e) {
    Database::sendErrorResponse("Database connection failed", $e->getMessage());
}

// ========================
// FUNGSI HELPER
// ========================

/**
 * Fungsi untuk mendapatkan IP address pengguna
 */
function get_client_ip() {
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

/**
 * Fungsi untuk log aktivitas
 */
function log_activity($conn, $id_admin, $tipe, $modul, $deskripsi) {
    $ip_address = get_client_ip();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    try {
        $stmt = $conn->prepare("INSERT INTO aktivitas_admin (id_admin, tipe_aktivitas, modul, deskripsi, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $id_admin, $tipe, $modul, $deskripsi, $ip_address, $user_agent);
        $stmt->execute();
        $stmt->close();
        return true;
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk generate token JWT
 */
function generate_token($user_id, $username) {
    $payload = [
        'user_id' => $user_id,
        'username' => $username,
        'iat' => time(),
        'exp' => time() + (24 * 60 * 60) // 24 jam
    ];
    
    $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload_encoded = base64_encode(json_encode($payload));
    $signature = hash_hmac('sha256', "$header.$payload_encoded", 'bogorior_secret_key');
    
    return "$header.$payload_encoded.$signature";
}

/**
 * Fungsi untuk verifikasi token
 */
function verify_token($token) {
    try {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;
        
        list($header, $payload, $signature) = $parts;
        
        $expected_signature = hash_hmac('sha256', "$header.$payload", 'bogorior_secret_key');
        
        if ($signature !== $expected_signature) return false;
        
        $payload_data = json_decode(base64_decode($payload), true);
        
        if (!$payload_data || !isset($payload_data['exp']) || $payload_data['exp'] < time()) {
            return false;
        }
        
        return $payload_data;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Fungsi untuk generate registration key
 */
function generate_registration_key($role) {
    $prefix = 'BOGORIOR-';
    $middle = '';
    
    switch ($role) {
        case 'super_admin':
            $middle = 'ADMIN';
            break;
        case 'desainer':
            $middle = 'DESIGNER';
            break;
        case 'marketing':
            $middle = 'MARKETING';
            break;
        case 'cs':
            $middle = 'CS';
            break;
        case 'admin':
            $middle = 'ADMIN';
            break;
        default:
            $middle = 'ADMIN';
    }
    
    $random = strtoupper(bin2hex(random_bytes(4)));
    $year = date('Y');
    
    return $prefix . $middle . '-KEY-' . $year . '-' . $random;
}

/**
 * Fungsi untuk mendapatkan data JSON input
 */
function get_json_input() {
    $input = file_get_contents('php://input');
    if (empty($input)) {
        return $_POST;
    }
    
    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return $_POST;
    }
    
    return $data;
}

/**
 * Fungsi untuk validasi input
 */
function validate_input($data, $required_fields = []) {
    $errors = [];
    
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            $errors[] = "Field '$field' harus diisi";
        }
    }
    
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid";
    }
    
    if (!empty($data['username']) && !preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
        $errors[] = "Username hanya boleh huruf, angka, dan underscore";
    }
    
    return $errors;
}

// ========================
// HANDLE REQUEST
// ========================

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Get action dari GET atau POST
$action = $_GET['action'] ?? '';

// Untuk POST, cek juga dari input JSON
if ($method === 'POST' && empty($action)) {
    $input = get_json_input();
    $action = $input['action'] ?? '';
}

// Route berdasarkan action
switch ($action) {
    case 'login':
        handle_login($conn);
        break;
        
    case 'register':
        handle_register($conn);
        break;
        
    case 'check_username':
        check_username($conn);
        break;
        
    case 'check_email':
        check_email($conn);
        break;
        
    case 'logout':
        handle_logout($conn);
        break;
        
    case 'verify_token':
        verify_user_token($conn);
        break;
        
    case 'log_activity':
        handle_log_activity($conn);
        break;
        
    case 'ping':
        // Simple ping untuk cek koneksi
        echo json_encode([
            'success' => true,
            'message' => 'API is running',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        break;
        
    default:
        // Jika tidak ada action, return info API
        if (empty($action)) {
            echo json_encode([
                'success' => true,
                'message' => 'Bogorior Admin API',
                'version' => '2.0',
                'endpoints' => [
                    'POST /api/auth.php?action=login' => 'Login admin',
                    'POST /api/auth.php?action=register' => 'Register admin baru',
                    'GET /api/auth.php?action=check_username' => 'Cek username tersedia',
                    'GET /api/auth.php?action=check_email' => 'Cek email tersedia',
                    'POST /api/auth.php?action=logout' => 'Logout',
                    'POST /api/auth.php?action=verify_token' => 'Verifikasi token',
                    'POST /api/auth.php?action=log_activity' => 'Log aktivitas'
                ],
                'timestamp' => date('Y-m-d H:i:s')
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Action tidak ditemukan: ' . $action
            ]);
        }
        break;
}

// ========================
// FUNGSI HANDLER
// ========================

/**
 * Handle login
 */
function handle_login($conn) {
    // Get input data
    $input = get_json_input();
    
    $username = $input['username'] ?? $_POST['username'] ?? '';
    $password = $input['password'] ?? $_POST['password'] ?? '';
    $remember = $input['remember'] ?? $_POST['remember'] ?? 0;
    
    // Validasi input
    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Username dan password harus diisi'
        ]);
        return;
    }
    
    try {
        // Cari user di database
        $stmt = $conn->prepare("SELECT id_admin, username, password, nama_lengkap, email, role, foto_profil, aktif, registration_key, last_login FROM admin_users WHERE username = ? OR email = ?");
        if (!$stmt) {
            throw new Exception("Prepare statement failed: " . $conn->error);
        }
        
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Username/email atau password salah'
            ]);
            $stmt->close();
            return;
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Verifikasi password
        if (!password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Username/email atau password salah'
            ]);
            return;
        }
        
        // Cek apakah user aktif
        if ($user['aktif'] != 1) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Akun tidak aktif. Hubungi administrator.'
            ]);
            return;
        }
        
        // Generate token
        $token = generate_token($user['id_admin'], $user['username']);
        
        // Update last login
        $update_stmt = $conn->prepare("UPDATE admin_users SET last_login = NOW(), last_ip = ? WHERE id_admin = ?");
        $ip_address = get_client_ip();
        $update_stmt->bind_param("si", $ip_address, $user['id_admin']);
        $update_stmt->execute();
        $update_stmt->close();
        
        // Set session untuk development
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $user['id_admin'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_role'] = $user['role'];
        $_SESSION['admin_token'] = $token;
        
        // Set cookies untuk remember me
        if ($remember) {
            setcookie('admin_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true); // 30 hari
            setcookie('admin_id', $user['id_admin'], time() + (30 * 24 * 60 * 60), '/', '', false, true);
        }
        
        // Log aktivitas login
        log_activity($conn, $user['id_admin'], 'login', 'auth', 'User login ke sistem');
        
        // Format last login time
        $last_login = $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Pertama kali login';
        
        // Return success response
        echo json_encode([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => [
                'token' => $token,
                'id_admin' => $user['id_admin'],
                'username' => $user['username'],
                'nama_lengkap' => $user['nama_lengkap'],
                'email' => $user['email'],
                'role' => $user['role'],
                'foto_profil' => $user['foto_profil'] ?: null,
                'registration_key' => $user['registration_key'],
                'last_login' => $last_login
            ],
            'session_id' => session_id()
        ], JSON_UNESCAPED_UNICODE);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat login',
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * Handle register
 */
function handle_register($conn) {
    // Get input data
    $input = get_json_input();
    
    $username = $input['username'] ?? $_POST['username'] ?? '';
    $password = $input['password'] ?? $_POST['password'] ?? '';
    $full_name = $input['full_name'] ?? $_POST['full_name'] ?? '';
    $email = $input['email'] ?? $_POST['email'] ?? '';
    $role = $input['role'] ?? $_POST['role'] ?? 'admin';
    $registration_key = $input['registration_key'] ?? $_POST['registration_key'] ?? '';
    $whatsapp = $input['whatsapp'] ?? $_POST['whatsapp'] ?? '';
    $address = $input['address'] ?? $_POST['address'] ?? '';
    $bio = $input['bio'] ?? $_POST['bio'] ?? '';
    
    // Validasi input
    $errors = validate_input([
        'username' => $username,
        'password' => $password,
        'full_name' => $full_name,
        'email' => $email,
        'registration_key' => $registration_key
    ], ['username', 'password', 'full_name', 'email', 'registration_key']);
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Validasi gagal',
            'errors' => $errors
        ]);
        return;
    }
    
    // Validasi tambahan
    if (strlen($username) < 3) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Username minimal 3 karakter']);
        return;
    }
    
    if (strlen($password) < 8) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Password minimal 8 karakter']);
        return;
    }
    
    try {
        // Validasi registration key
        $key_stmt = $conn->prepare("SELECT role, registration_key FROM admin_users WHERE registration_key = ? AND aktif = 1");
        $key_stmt->bind_param("s", $registration_key);
        $key_stmt->execute();
        $key_result = $key_stmt->get_result();
        
        if ($key_result->num_rows === 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Registration key tidak valid']);
            $key_stmt->close();
            return;
        }
        
        $key_data = $key_result->fetch_assoc();
        $key_role = $key_data['role'];
        $key_stmt->close();
        
        // Validasi role berdasarkan key (hanya super_admin yang bisa buat semua role)
        $allowed_roles = ['super_admin', 'admin', 'desainer', 'marketing', 'cs'];
        if ($key_role !== 'super_admin' && $role !== $key_role) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Anda hanya dapat membuat akun dengan role ' . $key_role]);
            return;
        }
        
        if (!in_array($role, $allowed_roles)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Role tidak valid']);
            return;
        }
        
        // Cek apakah username sudah digunakan
        $check_username = $conn->prepare("SELECT id_admin FROM admin_users WHERE username = ?");
        $check_username->bind_param("s", $username);
        $check_username->execute();
        
        if ($check_username->get_result()->num_rows > 0) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Username sudah digunakan']);
            $check_username->close();
            return;
        }
        $check_username->close();
        
        // Cek apakah email sudah digunakan
        $check_email = $conn->prepare("SELECT id_admin FROM admin_users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        
        if ($check_email->get_result()->num_rows > 0) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar']);
            $check_email->close();
            return;
        }
        $check_email->close();
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Generate registration key baru untuk admin yang dibuat (jika super_admin)
        $new_registration_key = null;
        if ($key_role === 'super_admin') {
            $new_registration_key = generate_registration_key($role);
        }
        
        // Insert user baru
        $insert_stmt = $conn->prepare("INSERT INTO admin_users (username, password, nama_lengkap, email, role, whatsapp, alamat, bio, registration_key, aktif) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $insert_stmt->bind_param("sssssssss", $username, $hashed_password, $full_name, $email, $role, $whatsapp, $address, $bio, $new_registration_key);
        
        if ($insert_stmt->execute()) {
            $new_user_id = $conn->insert_id;
            
            // Log aktivitas registrasi
            log_activity($conn, $new_user_id, 'create', 'user', 'Registrasi admin baru: ' . $username);
            
            // Generate token untuk user baru
            $token = generate_token($new_user_id, $username);
            
            echo json_encode([
                'success' => true,
                'message' => 'Registrasi berhasil! Akun admin baru telah dibuat.',
                'data' => [
                    'id_admin' => $new_user_id,
                    'username' => $username,
                    'nama_lengkap' => $full_name,
                    'email' => $email,
                    'role' => $role,
                    'whatsapp' => $whatsapp,
                    'registration_key' => $new_registration_key,
                    'token' => $token
                ]
            ], JSON_UNESCAPED_UNICODE);
        } else {
            throw new Exception("Gagal membuat akun: " . $conn->error);
        }
        
        $insert_stmt->close();
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Gagal membuat akun',
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * Check username availability
 */
function check_username($conn) {
    $username = $_GET['username'] ?? '';
    
    if (empty($username)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Username tidak boleh kosong']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("SELECT id_admin FROM admin_users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['available' => false]);
        } else {
            echo json_encode(['available' => true]);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal mengecek username']);
    }
}

/**
 * Check email availability
 */
function check_email($conn) {
    $email = $_GET['email'] ?? '';
    
    if (empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email tidak boleh kosong']);
        return;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['available' => false, 'message' => 'Format email tidak valid']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("SELECT id_admin FROM admin_users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['available' => false]);
        } else {
            echo json_encode(['available' => true]);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal mengecek email']);
    }
}

/**
 * Handle logout
 */
function handle_logout($conn) {
    $input = get_json_input();
    $token = $input['token'] ?? $_POST['token'] ?? '';
    $id_admin = $input['id_admin'] ?? $_POST['id_admin'] ?? '';
    
    // Hapus session
    session_destroy();
    
    // Hapus cookies
    setcookie('admin_token', '', time() - 3600, '/');
    setcookie('admin_id', '', time() - 3600, '/');
    
    if (!empty($token) && !empty($id_admin)) {
        $user_data = verify_token($token);
        if ($user_data) {
            log_activity($conn, $user_data['user_id'], 'logout', 'auth', 'User logout dari sistem');
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Logout berhasil',
        'session_cleared' => true
    ]);
}

/**
 * Verify user token
 */
function verify_user_token($conn) {
    $input = get_json_input();
    $token = $input['token'] ?? $_POST['token'] ?? '';
    
    if (empty($token)) {
        http_response_code(400);
        echo json_encode(['valid' => false, 'message' => 'Token tidak ditemukan']);
        return;
    }
    
    try {
        $user_data = verify_token($token);
        
        if (!$user_data) {
            // Cek cookie juga
            if (isset($_COOKIE['admin_token']) && $_COOKIE['admin_token'] === $token) {
                $user_id = $_COOKIE['admin_id'] ?? '';
                if ($user_id) {
                    // Re-verify from database
                    $stmt = $conn->prepare("SELECT id_admin, username FROM admin_users WHERE id_admin = ?");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $user = $result->fetch_assoc();
                        $user_data = [
                            'user_id' => $user['id_admin'],
                            'username' => $user['username'],
                            'iat' => time(),
                            'exp' => time() + (24 * 60 * 60)
                        ];
                    }
                    $stmt->close();
                }
            }
            
            if (!$user_data) {
                echo json_encode(['valid' => false, 'message' => 'Token tidak valid atau telah kadaluarsa']);
                return;
            }
        }
        
        // Cek apakah user masih ada di database dan aktif
        $stmt = $conn->prepare("SELECT id_admin, username, nama_lengkap, email, role, foto_profil, whatsapp, alamat, bio, last_login, last_ip, aktif FROM admin_users WHERE id_admin = ?");
        $stmt->bind_param("i", $user_data['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['valid' => false, 'message' => 'User tidak ditemukan']);
            $stmt->close();
            return;
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if ($user['aktif'] != 1) {
            echo json_encode(['valid' => false, 'message' => 'Akun tidak aktif']);
            return;
        }
        
        // Format last login time
        $last_login = $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Pertama kali login';
        
        echo json_encode([
            'valid' => true,
            'user' => [
                'id_admin' => $user['id_admin'],
                'username' => $user['username'],
                'nama_lengkap' => $user['nama_lengkap'],
                'email' => $user['email'],
                'role' => $user['role'],
                'foto_profil' => $user['foto_profil'],
                'whatsapp' => $user['whatsapp'],
                'alamat' => $user['alamat'],
                'bio' => $user['bio'],
                'last_login' => $last_login,
                'last_ip' => $user['last_ip']
            ],
            'token_data' => $user_data
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['valid' => false, 'message' => 'Error verifying token']);
    }
}

/**
 * Handle log activity
 */
function handle_log_activity($conn) {
    $input = get_json_input();
    
    $tipe = $input['tipe_aktivitas'] ?? $_POST['tipe_aktivitas'] ?? '';
    $modul = $input['modul'] ?? $_POST['modul'] ?? '';
    $deskripsi = $input['deskripsi'] ?? $_POST['deskripsi'] ?? '';
    $id_admin = $input['id_admin'] ?? $_POST['id_admin'] ?? null;
    
    if (empty($tipe) || empty($modul)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Data aktivitas tidak lengkap']);
        return;
    }
    
    try {
        $result = log_activity($conn, $id_admin, $tipe, $modul, $deskripsi);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Aktivitas berhasil dicatat']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mencatat aktivitas']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error logging activity']);
    }
}

// Close database connection
$conn->close();
?>