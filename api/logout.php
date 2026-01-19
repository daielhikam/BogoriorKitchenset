<?php
session_start();
require_once '../config/Database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$database = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_COOKIE['admin_token'])) {
            $token = $_COOKIE['admin_token'];
            
            // Get user info before deleting session
            $session = $database->validateSession($token);
            if ($session) {
                // Log activity
                $conn = $database->getConnection();
                $activity_desc = "User {$session['username']} logged out";
                $conn->query("INSERT INTO aktivitas_admin (admin_id, activity_type, activity_desc, ip_address) VALUES ({$session['admin_id']}, 'logout', '{$activity_desc}', '{$session['ip_address']}')");
            }
            
            // Delete session
            $database->deleteSession($token);
        }
        
        // Clear cookie
        setcookie('admin_token', '', time() - 3600, '/');
        
        echo json_encode([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Logout failed',
            'error' => $e->getMessage()
        ]);
    }
}
?>