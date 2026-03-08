<?php
class Database {
    private $host = "localhost";
    private $db_name = "realtime_quiz";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
                )
            );
            
            // Test connection
            $this->conn->query("SELECT 1");
            
        } catch(PDOException $exception) {
            // Don't expose database errors to users in production
            error_log("Database Connection Error: " . $exception->getMessage());
            
            // Return a user-friendly message
            if ($exception->getCode() == 1049) {
                throw new Exception("Database not found. Please run the setup script.");
            } else {
                throw new Exception("Could not connect to database. Please check configuration.");
            }
        }
        
        return $this->conn;
    }
}
?>