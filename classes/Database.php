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
        $this->detectEnvironment();
        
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
     * Detect environment and adjust database settings accordingly
     */
    private function detectEnvironment() {
        // Check if we're running in Docker environment
        if (getenv('DOCKER_ENV') || file_exists('/.dockerenv') || gethostname() === 'mysql') {
            $this->host = 'mysql';
            $this->username = 'tag_user';
            $this->password = 'tag_password';
            $this->database = 'tag_counter';
            $this->charset = 'utf8mb4';
            return;
        }

        // Check for environment variables (Docker Compose)
        if (getenv('DB_HOST')) {
            $this->host = getenv('DB_HOST');
        }
        if (getenv('DB_USER')) {
            $this->username = getenv('DB_USER');
        }
        if (getenv('DB_PASS')) {
            $this->password = getenv('DB_PASS');
        }
        if (getenv('DB_NAME')) {
            $this->database = getenv('DB_NAME');
        }

        // Additional Docker detection methods
        if ($this->isDockerEnvironment()) {
            $this->host = 'mysql';
            $this->username = 'tag_user';
            $this->password = 'tag_password';
        }
    }

    /**
     * Check if running in Docker environment
     */
    private function isDockerEnvironment(): bool {
        // Multiple methods to detect Docker
        return file_exists('/.dockerenv') ||
               gethostname() === 'mysql' ||
               getenv('DOCKER_CONTAINER') ||
               file_exists('/proc/1/cgroup') && strpos(file_get_contents('/proc/1/cgroup'), 'docker') !== false;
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

    /**
     * Debug method to get current configuration
     */
    public static function getConfig(): array {
        $instance = self::getInstance();
        return [
            'host' => $instance->host,
            'database' => $instance->database,
            'username' => $instance->username,
            'password' => $instance->password,
            'charset' => $instance->charset,
            'environment' => $instance->isDockerEnvironment() ? 'docker' : 'local'
        ];
    }
}