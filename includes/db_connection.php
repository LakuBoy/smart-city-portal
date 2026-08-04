<?php
// includes/db_connection.php
require_once 'config.php';

// Check if class already exists to prevent redeclaration
if (!class_exists('Database')) {
    class Database {
        private $conn;
        private static $instance = null;
        
        // Private constructor to prevent direct creation
        private function __construct() {
            $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($this->conn->connect_error) {
                die("Connection failed: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8mb4");
            
            // Enable error reporting for mysqli
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        }
        
        // Get the singleton instance
        public static function getInstance() {
            if (self::$instance === null) {
                self::$instance = new Database();
            }
            return self::$instance;
        }
        
        public function getConnection() {
            return $this->conn;
        }
        
        // Execute query
        public function query($sql) {
            try {
                $result = $this->conn->query($sql);
                return $result;
            } catch (mysqli_sql_exception $e) {
                error_log("Query error: " . $e->getMessage() . " - SQL: " . $sql);
                throw $e;
            }
        }
        
        // Prepared statement
        public function preparedQuery($sql, $params = []) {
            error_log("SQL Query: ". $sql);
            
            try {
                $stmt = $this->conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $this->conn->error);
                }
                
                if (!empty($params)) {
                    $types = '';
                    foreach ($params as $param) {
                        if (is_int($param)) {
                            $types .= 'i';
                        } elseif (is_float($param)) {
                            $types .= 'd';
                        } elseif (is_string($param)) {
                            $types .= 's';
                        } else {
                            $types .= 'b';
                        }
                    }
                    
                    $stmt->bind_param($types, ...$params);
                }
                
                $stmt->execute();
                return $stmt;
            } catch (Exception $e) {
                error_log("Prepared query error: " . $e->getMessage() . " - SQL: " . $sql);
                throw $e;
            }
        }
        
        // Get result from statement
        public function getResult($stmt) {
            try {
                $result = $stmt->get_result();
                if ($result === false) {
                    throw new Exception("Get result failed: " . $stmt->error);
                }
                return $result;
            } catch (Exception $e) {
                error_log("Get result error: " . $e->getMessage());
                throw $e;
            }
        }
        
        // Free result set
        public function freeResult($result) {
            if ($result instanceof mysqli_result) {
                $result->free();
            }
        }
        
        // Close statement
        public function closeStatement($stmt) {
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
        }
        
        // Begin transaction
        public function beginTransaction() {
            $this->conn->begin_transaction();
        }
        
        // Commit transaction
        public function commit() {
            $this->conn->commit();
        }
        
        // Rollback transaction
        public function rollback() {
            $this->conn->rollback();
        }
        
        // Close connection
        public function close() {
            $this->conn->close();
        }
        
        // Escape string
        public function escape($string) {
            return $this->conn->real_escape_string($string);
        }
    }
}

// Create global database instance (singleton)
$db = Database::getInstance();
$conn = $db->getConnection();
?>