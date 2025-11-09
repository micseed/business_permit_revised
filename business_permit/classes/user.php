<?php

class User {
    private $conn;
    private $table_name = "users";
    private $profile_table = "applicant_profiles"; 

    // Constructor gets the database connection
    public function __construct() {
        try {
            // Need to require Database class if it's not autoloaded
            $database_path = __DIR__ . "/database.php";
            if (!file_exists($database_path)) {
                throw new Exception("Database class not found at: " . $database_path);
            }
            require_once $database_path;
            
            $database = Database::getInstance();
            $this->conn = $database->connect();
        } catch (Exception $e) {
            error_log("User class initialization error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Finds a user (admin or applicant) by username.
     * Joins with applicant_profiles to get applicant name/email, if applicable.
     * @param string $username
     * @return array|bool User data or false if not found
     */
    public function findByUsername($username) {
        // Query joins users with applicant_profiles (AP) only for applicants
        $query = "
            SELECT 
                u.user_id, u.username, u.password, u.user_type, 
                ap.first_name, ap.last_name, ap.middle_name, ap.extension_name, ap.email_address
            FROM 
                " . $this->table_name . " u
            LEFT JOIN 
                " . $this->profile_table . " ap 
                ON u.user_id = ap.user_id AND u.user_type = 'applicant'
            WHERE 
                u.username = :username
            LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: false;
    }
    
    /**
     * Checks if a username or email already exists.
     * @param string $username
     * @param string $email
     * @return bool True if duplicate exists, false otherwise
     */
    public function isDuplicate($username, $email) {
        $query = "
            SELECT u.user_id 
            FROM " . $this->table_name . " u
            LEFT JOIN " . $this->profile_table . " ap ON u.user_id = ap.user_id
            WHERE u.username = :username OR ap.email_address = :email
            LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Creates a new 'applicant' user and their profile.
     * @param array $data User and profile data
     * @return bool True on success, false on failure
     */
    public function createApplicant(array $data) {
        $this->conn->beginTransaction();
        
        try {
            // 1. Insert into 'users' table
            $user_query = "
                INSERT INTO " . $this->table_name . " (username, password, user_type) 
                VALUES (:username, :password, 'applicant')";
            
            $user_stmt = $this->conn->prepare($user_query);
            
            $user_stmt->bindParam(':username', $data['username']);
            $user_stmt->bindParam(':password', $data['password']); // WARNING: Unhashed as requested

            $user_stmt->execute();
            $user_id = $this->conn->lastInsertId();

            if (!$user_id) {
                 $this->conn->rollBack();
                 return false;
            }

            // 2. Insert into 'applicant_profiles' table
            $profile_query = "
                INSERT INTO " . $this->profile_table . " 
                (user_id, first_name, last_name, middle_name, extension_name, email_address)
                VALUES (:user_id, :first_name, :last_name, :middle_name, :extension_name, :email_address)";
            
            $profile_stmt = $this->conn->prepare($profile_query);
            
            $profile_stmt->bindParam(':user_id', $user_id);
            $profile_stmt->bindParam(':first_name', $data['first_name']);
            $profile_stmt->bindParam(':last_name', $data['last_name']);
            $profile_stmt->bindParam(':middle_name', $data['middle_name']);
            $profile_stmt->bindParam(':extension_name', $data['extension_name']);
            $profile_stmt->bindParam(':email_address', $data['email']);

            $profile_stmt->execute();

            // Commit both inserts
            $this->conn->commit();
            return true;

        } catch (PDOException $e) {
            $this->conn->rollBack();
            // In a real application, you would log the error: $e->getMessage()
            return false;
        }
    }
}
?>