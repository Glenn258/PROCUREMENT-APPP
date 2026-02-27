<?php
/**
 * MySQL Database Class using PDO
 * Menggantikan SimpleDB (JSON-based) dengan MySQL
 */

require_once __DIR__ . '/config.php';

class Database {
    private $pdo;
    private static $instance = null;
    
    /**
     * Constructor - Private untuk Singleton pattern
     */
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection
     */
    public function getConnection() {
        return $this->pdo;
    }
    
    /**
     * SELECT query dengan conditions
     * 
     * @param string $table Table name
     * @param array $conditions WHERE conditions (key => value)
     * @param string $orderBy ORDER BY clause (optional)
     * @param int $limit LIMIT (optional)
     * @return array Result rows
     */
    public function select($table, $conditions = [], $orderBy = '', $limit = null) {
        try {
            $sql = "SELECT * FROM `{$table}`";
            
            // Build WHERE clause
            if (!empty($conditions)) {
                $where = [];
                foreach ($conditions as $key => $value) {
                    $where[] = "`{$key}` = :{$key}";
                }
                $sql .= " WHERE " . implode(' AND ', $where);
            }
            
            // Add ORDER BY
            if (!empty($orderBy)) {
                $sql .= " ORDER BY {$orderBy}";
            }
            
            // Add LIMIT
            if ($limit !== null) {
                $sql .= " LIMIT " . (int)$limit;
            }
            
            $stmt = $this->pdo->prepare($sql);
            
            // Bind parameters
            if (!empty($conditions)) {
                foreach ($conditions as $key => $value) {
                    $stmt->bindValue(":{$key}", $value);
                }
            }
            
            $stmt->execute();
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            error_log("Select error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * SELECT single row by ID
     * 
     * @param string $table Table name
     * @param mixed $id Primary key value
     * @return array|null Single row or null
     */
    public function selectById($table, $id) {
        try {
            $sql = "SELECT * FROM `{$table}` WHERE `id` = :id LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id);
            $stmt->execute();
            
            $result = $stmt->fetch();
            return $result ?: null;
            
        } catch (PDOException $e) {
            error_log("Select by ID error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * INSERT data
     * 
     * @param string $table Table name
     * @param array $data Data to insert (key => value)
     * @return string|bool Last insert ID or false on failure
     */
    public function insert($table, $data) {
        try {
            // Remove created_at if exists (will be set by database)
            if (isset($data['created_at'])) {
                unset($data['created_at']);
            }
            
            $columns = array_keys($data);
            $placeholders = array_map(function($col) { return ":{$col}"; }, $columns);
            
            $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) 
                    VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $this->pdo->prepare($sql);
            
            // Bind parameters
            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            
            $stmt->execute();
            
            // Return last insert ID or the provided ID
            if (isset($data['id'])) {
                return $data['id'];
            }
            return $this->pdo->lastInsertId();
            
        } catch (PDOException $e) {
            error_log("Insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * UPDATE data
     * 
     * @param string $table Table name
     * @param mixed $id Primary key value
     * @param array $data Data to update (key => value)
     * @return bool Success status
     */
    public function update($table, $id, $data) {
        try {
            // Remove updated_at if exists (will be set by database)
            if (isset($data['updated_at'])) {
                unset($data['updated_at']);
            }
            
            $set = [];
            foreach ($data as $key => $value) {
                $set[] = "`{$key}` = :{$key}";
            }
            
            $sql = "UPDATE `{$table}` SET " . implode(', ', $set) . " WHERE `id` = :id";
            
            $stmt = $this->pdo->prepare($sql);
            
            // Bind parameters
            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            $stmt->bindValue(':id', $id);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * DELETE data
     * 
     * @param string $table Table name
     * @param mixed $id Primary key value
     * @return bool Success status
     */
    public function delete($table, $id) {
        try {
            $sql = "DELETE FROM `{$table}` WHERE `id` = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Delete error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Execute custom query
     * 
     * @param string $sql SQL query
     * @param array $params Parameters to bind
     * @return array Result rows
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            
            // Bind parameters
            foreach ($params as $key => $value) {
                // If key is numeric (indexed array), use 1-based position for PDO
                // Otherwise use the key as named parameter
                if (is_int($key)) {
                    $stmt->bindValue($key + 1, $value);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            error_log("Query error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Execute custom query (non-SELECT)
     * 
     * @param string $sql SQL query
     * @param array $params Parameters to bind
     * @return bool Success status
     */
    public function execute($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            
            // Bind parameters
            foreach ($params as $key => $value) {
                // If key is numeric (indexed array), use 1-based position for PDO
                // Otherwise use the key as named parameter
                if (is_int($key)) {
                    $stmt->bindValue($key + 1, $value);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Execute error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->pdo->rollBack();
    }
    
    /**
     * Get last insert ID
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Count rows
     * 
     * @param string $table Table name
     * @param array $conditions WHERE conditions
     * @return int Row count
     */
    public function count($table, $conditions = []) {
        try {
            $sql = "SELECT COUNT(*) as total FROM `{$table}`";
            
            // Build WHERE clause
            if (!empty($conditions)) {
                $where = [];
                foreach ($conditions as $key => $value) {
                    $where[] = "`{$key}` = :{$key}";
                }
                $sql .= " WHERE " . implode(' AND ', $where);
            }
            
            $stmt = $this->pdo->prepare($sql);
            
            // Bind parameters
            if (!empty($conditions)) {
                foreach ($conditions as $key => $value) {
                    $stmt->bindValue(":{$key}", $value);
                }
            }
            
            $stmt->execute();
            $result = $stmt->fetch();
            
            return (int)$result['total'];
            
        } catch (PDOException $e) {
            error_log("Count error: " . $e->getMessage());
            return 0;
        }
    }
}

// Initialize database instance
$db = Database::getInstance();
?>
