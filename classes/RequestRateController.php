<?php
/**
 * Class RequestRateController
 *
 * Manages request rate limiting for visitors.
 * Tracks requests per IP and enforces limits per minute and per hour.
 * Automatically cleans old records to keep the database optimized.
 */
class RequestRateController {
    /**
     * @var PDO Database connection
     */
    private $db;

    /**
     * @var int Max requests allowed per hour
     */
    private $max_requests_per_hour = 100;

    /**
     * @var int Max requests allowed per minute
     */
    private $max_requests_per_minute = 10;

    /**
     * Constructor initializes database connection and ensures table exists
     */
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureRateLimitTable();
    }

    /**
     * Ensure the rate_limits table exists
     */
    private function ensureRateLimitTable(): void {
        $sql = "
            CREATE TABLE IF NOT EXISTS rate_limits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(45) NOT NULL,
                request_count INT DEFAULT 1,
                window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ip_window (ip_address, window_start)
            )
        ";
        $this->db->exec($sql);
    }

    /**
     * Check if a given IP can make a request
     *
     * @param string $ip_address
     * @return array ['allowed' => bool, 'error' => string|null]
     */
    public function isAllowed(string $ip_address): array {
        $this->cleanupOldRecords();

        if (!$this->withinHourlyLimit($ip_address)) {
            return [
                'allowed' => false,
                'error' => 'Hourly rate limit exceeded. Try again later.'
            ];
        }

        if (!$this->withinMinuteLimit($ip_address)) {
            return [
                'allowed' => false,
                'error' => 'Too many requests per minute. Slow down.'
            ];
        }

        $this->logRequest($ip_address);

        return ['allowed' => true];
    }

    /**
     * Check hourly limit for an IP
     */
    private function withinHourlyLimit(string $ip_address): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS request_count
            FROM rate_limits
            WHERE ip_address = ?
              AND window_start > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute([$ip_address]);
        $count = (int)$stmt->fetchColumn();

        return $count < $this->max_requests_per_hour;
    }

    /**
     * Check minute limit for an IP
     */
    private function withinMinuteLimit(string $ip_address): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS request_count
            FROM rate_limits
            WHERE ip_address = ?
              AND window_start > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        ");
        $stmt->execute([$ip_address]);
        $count = (int)$stmt->fetchColumn();

        return $count < $this->max_requests_per_minute;
    }

    /**
     * Log the request in the database
     */
    private function logRequest(string $ip_address): void {
        $stmt = $this->db->prepare("INSERT INTO rate_limits (ip_address) VALUES (?)");
        $stmt->execute([$ip_address]);
    }

    /**
     * Remove old records older than 2 hours
     */
    private function cleanupOldRecords(): void {
        $this->db->exec("DELETE FROM rate_limits WHERE window_start < DATE_SUB(NOW(), INTERVAL 2 HOUR)");
    }

    /**
     * Determine the visitor's IP address
     *
     * @return string
     */
    public static function getClientIP(): string {
        $keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];

        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
