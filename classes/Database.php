<?php
/**
 * Class Database
 *
 * Class to manage a single PDO database connection.
 * Ensures consistent connection settings and prevents multiple instances.
 */
class Database {
    /**
     * @var Database|null Holds the single instance of this class
     */
    private static $instance = null;

    /**
     * @var PDO The PDO connection object
     */
    private $connection;

    /**
     * @var string Database host
     */
    private $host = 'localhost';

    /**
     * @var string Database name
     */
    private $database = 'tag_counter';

    /**
     * @var string Database username
     */
    private $username = 'root';

    /**
     * @var string Database password
     */
    private $password = '';

    /**
     * @var string Database charset
     */
    private $charset = 'utf8mb4';

    /**
     * Private constructor to prevent multiple instances
     */
    private function __construct() {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $this->host,
            $this->database,
            $this->charset
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            // Throw a new exception with code casted as integer
            throw new PDOException($e->getMessage(), (int)$e->getCode());
        }
    }

    /**
     * Get the singleton instance of Database
     *
     * @return Database
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get the PDO connection object
     *
     * @return PDO
     */
    public function getConnection(): PDO {
        return $this->connection;
    }

    /**
     * Prevent cloning of this singleton
     */
    private function __clone() {}

    /**
     * Prevent unserialization of this singleton
     */
    public function __wakeup() {}
}
