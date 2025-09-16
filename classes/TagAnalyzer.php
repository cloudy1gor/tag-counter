<?php
/**
 * Analyzer for counting HTML elements on web pages
 */

require_once __DIR__ . '/Database.php';

class TagAnalyzer {
    private $pdo;
    private $cacheTtl = 300; // cache in seconds

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Entry point: handle user request
     */
    public function handle(string $url, string $tag): array {
        // step 1: validate data
        $checked = $this->checkInputs($url, $tag);
        if (!$checked['ok']) {
            return ['success' => false, 'error' => $checked['error']];
        }

        $url   = $checked['url'];
        $tag   = $checked['tag'];

        // parse domain/path
        $parsed = parse_url($url);
        $host   = $parsed['host'] ?? '';
        $path   = ($parsed['path'] ?? '/') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');

        // step 2: look for cached answer
        if ($cached = $this->lookupCache($url, $tag)) {
            return [
                'success'    => true,
                'cached'     => true,
                'result'     => $cached,
                'statistics' => $this->collectStats($host, $tag)
            ];
        }

        // step 3: fetch page
        $download = $this->downloadPage($url);
        if (!$download['ok']) {
            return ['success' => false, 'error' => $download['error']];
        }

        // step 4: count tags
        $count = $this->countTags($download['body'], $tag);

        // step 5: store into db
        try {
            $this->saveResult($host, $path, $url, $tag, $count, $download['time'], $download['size']);
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'DB error: ' . $e->getMessage()];
        }

        // step 6: statistics
        return [
            'success'    => true,
            'cached'     => false,
            'result'     => [
                'url'       => $url,
                'tag'       => $tag,
                'count'     => $count,
                'fetchTime' => $download['time'],
                'timestamp' => date('Y-m-d H:i')
            ],
            'statistics' => $this->collectStats($host, $tag)
        ];
    }

    /**
     * Validate input values
     */
    private function checkInputs(string $url, string $tag): array {
        if (!$url) {
            return ['ok' => false, 'error' => 'URL missing'];
        }
        if (!preg_match('#^https?://#i', $url)) {
            $url = 'http://' . $url;
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => 'Invalid URL'];
        }

        if (!$tag) {
            return ['ok' => false, 'error' => 'Tag missing'];
        }
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', $tag)) {
            return ['ok' => false, 'error' => 'Invalid tag name'];
        }

        return ['ok' => true, 'url' => $url, 'tag' => strtolower($tag)];
    }

    /**
     * Check recent cache
     */
    private function lookupCache(string $url, string $tag): ?array {
        $sql = "SELECT r.element_count, r.fetch_time_ms, r.created_at
                FROM requests r
                JOIN urls u ON r.url_id = u.id
                JOIN elements e ON r.element_id = e.id
                WHERE u.full_url = ? AND e.name = ?
                  AND r.error_message IS NULL
                  AND r.created_at > (NOW() - INTERVAL ? SECOND)
                ORDER BY r.created_at DESC LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$url, $tag, $this->cacheTtl]);
        $row = $stmt->fetch();

        if ($row) {
            return [
                'url'       => $url,
                'tag'       => $tag,
                'count'     => (int)$row['element_count'],
                'fetchTime' => (int)$row['fetch_time_ms'],
                'timestamp' => date('Y-m-d H:i', strtotime($row['created_at']))
            ];
        }
        return null;
    }

    /**
     * Download HTML page using cURL
     */
    private function downloadPage(string $url): array {
        $t0 = microtime(true);
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_ENCODING       => 'gzip, deflate',
            CURLOPT_HTTPHEADER     => [
                'User-Agent: Mozilla/5.0 (compatible; AnalyzerBot/1.0)',
                'Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.8'
            ]
        ]);

        $html = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        $errno = curl_errno($ch);
        $ms   = round((microtime(true) - $t0) * 1000);
        curl_close($ch);

        if ($errno || !$html) {
            return ['ok' => false, 'error' => $err ?: "HTTP error $http"];
        }

        if ($http >= 400) {
            return ['ok' => false, 'error' => "HTTP $http"];
        }

        if (strlen($html) < 100) {
            return ['ok' => false, 'error' => 'Suspiciously small response'];
        }

        if (stripos($html, '<html') === false && stripos($html, '<!doctype') === false) {
            return ['ok' => false, 'error' => 'Not HTML'];
        }

        return [
            'ok'   => true,
            'body' => $html,
            'time' => $ms,
            'size' => strlen($html)
        ];
    }

    /**
     * Count HTML tags inside a string
     */
    private function countTags(string $html, string $tag): int {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);

        $loaded = @$dom->loadHTML('<?xml encoding="utf-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors(false);

        if ($loaded) {
            return $dom->getElementsByTagName($tag)->length;
        }

        // fallback regex
        preg_match_all('/<' . preg_quote($tag, '/') . '\b[^>]*>/i', $html, $m);
        return count($m[0]);
    }

    /**
     * Save result into database
     */
    private function saveResult(string $domain, string $path, string $url, string $tag,
                               int $count, int $time, int $size): void {
        $this->pdo->beginTransaction();

        $domainId  = $this->getOrCreateDomain($domain);
        $urlId     = $this->getOrCreateUrl($domainId, $path, $url);
        $elementId = $this->getOrCreateTag($tag);

        $sql = "INSERT INTO requests (domain_id, url_id, element_id, element_count, fetch_time_ms, response_size)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$domainId, $urlId, $elementId, $count, $time, $size]);

        $this->pdo->commit();
    }

    private function getOrCreateDomain(string $domain): int {
        $stmt = $this->pdo->prepare("SELECT id FROM domains WHERE name = ?");
        $stmt->execute([$domain]);
        $row = $stmt->fetch();
        if ($row) return (int)$row['id'];

        $stmt = $this->pdo->prepare("INSERT INTO domains (name) VALUES (?)");
        $stmt->execute([$domain]);
        return (int)$this->pdo->lastInsertId();
    }

    private function getOrCreateUrl(int $domainId, string $path, string $url): int {
        $stmt = $this->pdo->prepare("SELECT id FROM urls WHERE domain_id=? AND full_url=?");
        $stmt->execute([$domainId, $url]);
        $row = $stmt->fetch();
        if ($row) return (int)$row['id'];

        $hash = hash('sha256', $url);
        $stmt = $this->pdo->prepare("INSERT INTO urls (domain_id, path, full_url, url_hash) VALUES (?, ?, ?, ?)");
        $stmt->execute([$domainId, $path, $url, $hash]);
        return (int)$this->pdo->lastInsertId();
    }

    private function getOrCreateTag(string $tag): int {
        $stmt = $this->pdo->prepare("SELECT id FROM elements WHERE name=?");
        $stmt->execute([$tag]);
        $row = $stmt->fetch();
        if ($row) return (int)$row['id'];

        $stmt = $this->pdo->prepare("INSERT INTO elements (name) VALUES (?)");
        $stmt->execute([$tag]);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Collect domain/tag statistics
     */
    private function collectStats(string $domain, string $tag): array {
        $out = [];

        // unique urls count
        $stmt = $this->pdo->prepare("SELECT COUNT(DISTINCT u.id) AS cnt 
                                     FROM urls u 
                                     JOIN domains d ON u.domain_id=d.id 
                                     WHERE d.name=?");
        $stmt->execute([$domain]);
        $out['urls_on_domain'] = (int)$stmt->fetch()['cnt'];

        // avg fetch time
        $stmt = $this->pdo->prepare("SELECT AVG(r.fetch_time_ms) AS t
                                     FROM requests r
                                     JOIN domains d ON r.domain_id=d.id
                                     WHERE d.name=? 
                                       AND r.created_at > (NOW() - INTERVAL 1 DAY)");
        $stmt->execute([$domain]);
        $out['avg_time_domain'] = round($stmt->fetch()['t'] ?? 0);

        // element total for domain
        $stmt = $this->pdo->prepare("SELECT SUM(r.element_count) AS s
                                     FROM requests r
                                     JOIN domains d ON r.domain_id=d.id
                                     JOIN elements e ON r.element_id=e.id
                                     WHERE d.name=? AND e.name=?");
        $stmt->execute([$domain, $tag]);
        $out['tag_total_domain'] = (int)($stmt->fetch()['s'] ?? 0);

        // element total globally
        $stmt = $this->pdo->prepare("SELECT SUM(r.element_count) AS s
                                     FROM requests r
                                     JOIN elements e ON r.element_id=e.id
                                     WHERE e.name=?");
        $stmt->execute([$tag]);
        $out['tag_total_global'] = (int)($stmt->fetch()['s'] ?? 0);

        return $out;
    }
}
