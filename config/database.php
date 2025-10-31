<?php
/**
 * Database Connection Class
 */
class Database {
    // Database credentials - ตรงกับชื่อ database ในไฟล์ SQL
    private $host = 'localhost';
    private $db_name = 'nfc_event_system';  // ชื่อ database
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    private $conn = null;

    /**
     * Get database connection
     * 
     * @return PDO|null
     */
    public function getConnection() {
        // Return existing connection
        if ($this->conn !== null) {
            return $this->conn;
        }

        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset} COLLATE utf8mb4_unicode_ci"
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
            return $this->conn;
        } catch (PDOException $e) {
            error_log('Database Connection Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Close connection
     */
    public function closeConnection() {
        $this->conn = null;
    }

    /**
     * Test connection
     * 
     * @return bool
     */
    public function testConnection() {
        $conn = $this->getConnection();
        return $conn !== null;
    }
}
?>