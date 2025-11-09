<?php
// database.php
// Corrected to include the closing brace for the class definition.

class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "permit";
    private static $instance = null;
    protected $conn;

    public function connect() {
        if ($this->conn !== null) {
            return $this->conn;
        }

        try {
            // First try to connect without database to check if it exists
            $temp = new PDO("mysql:host=$this->host", $this->username, $this->password);
            $temp->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Check if database exists
            $dbExists = $temp->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$this->dbname'")->fetch();
            
            if (!$dbExists) {
                throw new PDOException("Database '$this->dbname' does not exist.");
            }

            // Now connect with the database
            $this->conn = new PDO("mysql:host=$this->host;dbname=$this->dbname", $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            return $this->conn;
        } catch (PDOException $e) {
            // Log the error
            error_log("Database connection error: " . $e->getMessage());
            throw new PDOException("Connection failed: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}