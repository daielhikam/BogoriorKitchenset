<?php
// config/Database.php - VERSI GABUNGAN LENGKAP
class Database {
    private $host = "localhost";
    private $db_name = "bogorior_kitchenset";
    private $username = "root";
    private $password = "";
    private $conn;
    
    // Singleton instance
    private static $instance = null;
    
    // Private constructor untuk singleton pattern
    private function __construct() {}
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    /**
     * Get database connection
     */
    public function getConnection() {
        if ($this->conn === null) {
            try {
                $this->conn = new mysqli($this->host, $this->username, $this->password, $this->db_name);
                
                // Check connection
                if ($this->conn->connect_error) {
                    throw new Exception("Connection failed: " . $this->conn->connect_error);
                }
                
                // Set charset to UTF-8
                $this->conn->set_charset("utf8mb4");
                
            } catch (Exception $e) {
                // Log error
                error_log("Database Error: " . $e->getMessage());
                throw $e;
            }
        }
        
        return $this->conn;
    }
    
    /**
     * Static method untuk langsung mendapatkan koneksi
     * Cara pakai: $conn = Database::connect();
     */
    public static function connect() {
        return self::getInstance()->getConnection();
    }
    
    /**
     * Escape string untuk keamanan
     */
    public function escape($value) {
        $conn = $this->getConnection();
        return $conn->real_escape_string($value);
    }
    
    /**
     * Execute query
     */
    public function query($sql) {
        $conn = $this->getConnection();
        return $conn->query($sql);
    }
    
    /**
     * Prepare statement
     */
    public function prepare($sql) {
        $conn = $this->getConnection();
        return $conn->prepare($sql);
    }
    
    /**
     * Get last insert ID
     */
    public function getLastInsertId() {
        $conn = $this->getConnection();
        return $conn->insert_id;
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        $conn = $this->getConnection();
        return $conn->begin_transaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        $conn = $this->getConnection();
        return $conn->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        $conn = $this->getConnection();
        return $conn->rollback();
    }
    
    /**
     * Check if connected
     */
    public function isConnected() {
        return $this->conn !== null && $this->conn->ping();
    }
    
    /**
     * Close connection
     */
    public function close() {
        if ($this->conn !== null) {
            $this->conn->close();
            $this->conn = null;
        }
    }
    
    /**
     * Static error response
     */
    public static function sendErrorResponse($message = "Database connection failed", $error = null) {
        http_response_code(500);
        echo json_encode([
            'success' => false, 
            'message' => $message,
            'error' => $error,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }
}
?>