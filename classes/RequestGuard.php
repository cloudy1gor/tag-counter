<?php
/**
 * Class RequestGuard
 *
 * Provides robust security checks for URLs and HTML element names.
 * Prevents access to local/private networks, blocks unsafe file types,
 * and mitigates XSS and SQL injection risks in element names.
 */
class RequestGuard
{
    /**
     * @var array Hostnames or IPs that are forbidden for security reasons
     */
    private static $forbiddenHosts = ['localhost', '127.0.0.1', '::1', '0.0.0.0'];

    /**
     * @var array File extensions considered unsafe
     */
    private static $forbiddenExtensions = ['.exe', '.bat', '.cmd', '.com', '.scr', '.pif', '.vbs', '.js', '.jar'];

    /**
     * Validate that a URL is safe to access
     *
     * @param string $url
     * @return array ['valid' => bool, 'error' => string|null]
     */
    public static function secureUrlCheck(string $url): array
    {
        $parsed = @parse_url($url);

        if (!$parsed || empty($parsed['host'])) {
            return ['valid' => false, 'error' => 'URL structure is invalid.'];
        }

        $host = strtolower($parsed['host']);

        // Block forbidden hosts
        if (in_array($host, self::$forbiddenHosts, true)) {
            return ['valid' => false, 'error' => 'Access to local addresses is restricted.'];
        }

        // Block private IP ranges
        if (self::isPrivateAddress($host)) {
            return ['valid' => false, 'error' => 'Private network access is not allowed.'];
        }

        // Block unsafe file types in the path
        $path = $parsed['path'] ?? '';
        foreach (self::$forbiddenExtensions as $ext) {
            if (stripos($path, $ext) !== false) {
                return ['valid' => false, 'error' => 'This file type is blocked for security.'];
            }
        }

        // Block data URLs and javascript schemes
        if (preg_match('/^(data|javascript):/i', $url)) {
            return ['valid' => false, 'error' => 'Suspicious URL scheme detected.'];
        }

        return ['valid' => true, 'error' => null];
    }

    /**
     * Check if a host or IP resolves to a private IP range
     *
     * @param string $host
     * @return bool
     */
    private static function isPrivateAddress(string $host): bool
    {
        if (!filter_var($host, FILTER_VALIDATE_IP)) {
            $resolved = gethostbyname($host);
            if ($resolved === $host) {
                return false; // Could not resolve, assume public
            }
            $host = $resolved;
        }

        return !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    /**
     * Clean and escape user input to prevent XSS
     *
     * @param string $input
     * @return string
     */
    public static function cleanseInput(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Validate an HTML element name to ensure it does not contain
     * potentially dangerous content or SQL keywords.
     *
     * @param string $element
     * @return array ['valid' => bool, 'error' => string|null]
     */
    public static function secureElementCheck(string $element): array
    {
        $elementLower = strtolower($element);

        // Block common XSS vectors
        $dangerousTags = ['script', 'iframe', 'object', 'embed'];
        foreach ($dangerousTags as $tag) {
            if (strpos($elementLower, $tag) !== false) {
                return ['valid' => false, 'error' => 'Element name contains unsafe content.'];
            }
        }

        // Block SQL injection keywords
        $sqlPatterns = ['union', 'select', 'insert', 'update', 'delete', 'drop', '--', ';'];
        foreach ($sqlPatterns as $pattern) {
            if (strpos($elementLower, $pattern) !== false) {
                return ['valid' => false, 'error' => 'Element name contains prohibited characters.'];
            }
        }

        // Everything looks safe
        return ['valid' => true, 'error' => null];
    }
}
?>
