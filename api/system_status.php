<?php
require_once '../config/Database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$database = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $conn = $database->getConnection();
        
        // Check database connection
        $dbStatus = $conn->ping() ? 'online' : 'offline';
        
        // Get database info
        $tablesResult = $conn->query("SHOW TABLES");
        $tableCount = $tablesResult ? $tablesResult->num_rows : 0;
        
        // Get active connections
        $activeResult = $conn->query("SHOW PROCESSLIST");
        $activeConnections = $activeResult ? $activeResult->num_rows : 0;
        
        // Get database size
        $sizeResult = $conn->query("
            SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb
            FROM information_schema.TABLES 
            WHERE table_schema = DATABASE()
        ");
        $dbSize = $sizeResult ? $sizeResult->fetch_assoc()['size_mb'] . ' MB' : 'Unknown';
        
        echo json_encode([
            'success' => true,
            'server' => [
                'status' => 'online',
                'name' => gethostname(),
                'php_version' => phpversion(),
                'uptime' => '99.9%'
            ],
            'database' => [
                'status' => $dbStatus,
                'tables' => $tableCount,
                'active_connections' => $activeConnections,
                'size' => $dbSize
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'server' => [
                'status' => 'error',
                'error' => $e->getMessage()
            ],
            'database' => [
                'status' => 'error'
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
}
?>