<?php
/**
 * Centralized error management and input validation
 */

class ErrorManager {

    /**
     * Log error to file and return user-friendly message
     */
    public static function report(string $message, array $extra = []): string {
        $time = date('Y-m-d H:i:s');
        $logEntry = "[{$time}] Error: {$message}";

        if (!empty($extra)) {
            $logEntry .= " | Context: " . json_encode($extra, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $logFile = __DIR__ . '/../logs/error.log';
        $dir = dirname($logFile);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        error_log($logEntry . PHP_EOL, 3, $logFile);

        // Friendly messages
        $msg = strtolower($message);
        if (str_contains($msg, 'database') || str_contains($msg, 'connection')) {
            return 'Database connection issue. Please try again later.';
        }
        if (str_contains($msg, 'timeout')) {
            return 'The request has timed out. The site may be slow right now.';
        }
        if (str_contains($msg, 'dns') || str_contains($msg, 'resolve')) {
            return 'Could not resolve the website address. Please check the URL.';
        }

        return 'Unexpected error occurred. Please retry later.';
    }

    /**
     * Validate and sanitize URL
     */
    public static function checkUrl(string $url): array {
        if (trim($url) === '') {
            return ['valid' => false, 'error' => 'URL is required'];
        }

        $url = trim($url);

        // Add protocol if missing
        if (!preg_match('#^https?://#i', $url)) {
            $url = 'http://' . $url;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['valid' => false, 'error' => 'Invalid URL format'];
        }

        $parsed = parse_url($url);
        if (empty($parsed['host'])) {
            return ['valid' => false, 'error' => 'Invalid host in URL'];
        }
        if (!in_array($parsed['scheme'], ['http', 'https'], true)) {
            return ['valid' => false, 'error' => 'Only HTTP/HTTPS are supported'];
        }

        // Disallow localhost & private ranges
        $host = $parsed['host'];
        $private = (
            in_array($host, ['localhost', '127.0.0.1', '::1'], true) ||
            preg_match('/^192\.168\./', $host) ||
            preg_match('/^10\./', $host) ||
            preg_match('/^172\.(1[6-9]|2[0-9]|3[01])\./', $host)
        );
        if ($private) {
            return ['valid' => false, 'error' => 'Private or local URLs are not permitted'];
        }

        return ['valid' => true, 'url' => $url];
    }

    /**
     * Validate HTML element/tag name
     */
    public static function checkElement(string $tag): array {
        if (trim($tag) === '') {
            return ['valid' => false, 'error' => 'Element name is required'];
        }

        $tag = strtolower(trim($tag));

        if (!preg_match('/^[a-z][a-z0-9]*$/', $tag)) {
            return [
                'valid' => false,
                'error' => 'Invalid element name. Must start with a letter and contain only letters/numbers.'
            ];
        }

        if (strlen($tag) > 20) {
            return ['valid' => false, 'error' => 'Element name too long (max 20 chars)'];
        }

        return ['valid' => true, 'element' => $tag];
    }
}
