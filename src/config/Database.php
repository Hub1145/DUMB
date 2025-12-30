<?php

// src/config/Database.php

class Database {
    // Database credentials should be stored in environment variables
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $conn;

    public function __construct() {
        $this->host = getenv('DB_HOST');
        $this->db_name = getenv('DB_NAME');
        $this->username = getenv('DB_USER');
        $this->password = getenv('DB_PASS');

        if (!$this->host || !$this->db_name || !$this->username || !$this->password) {
            // In a real application, you would log this as a critical error.
            // For now, we will die with an error message.
            die('Error: Database connection details are not configured. Please set the DB_HOST, DB_NAME, DB_USER, and DB_PASS environment variables.');
        }
    }

    /**
     * Establishes a database connection.
     *
     * @return PDO|null The PDO connection object or null on failure.
     */
    public function connect() {
        $this->conn = null;

        try {
            $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->db_name;
            $this->conn = new PDO($dsn, $this->username, $this->password);

            // Set the PDO error mode to exception
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Set the default fetch mode to associative array
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch(PDOException $e) {
            error_log('Connection Error: ' . $e->getMessage());
            return null; // Return null on failure
        }

        return $this->conn;
    }
}
