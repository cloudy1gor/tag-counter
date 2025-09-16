<?php
/**
 * Main API endpoint for HTML Tags Analyzer project.
 * Handles POST requests for counting HTML tagss on a given URL.
 */

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// JSON & CORS headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Load required classes
require_once __DIR__ . '/../classes/TagAnalyzer.php';
require_once __DIR__ . '/../classes/ErrorManager.php';
require_once __DIR__ . '/../classes/RequestRateController.php';
require_once __DIR__ . '/../classes/RequestGuard.php';

// Helper: send JSON and exit
function respond(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

// Helper: parse JSON input
function getPayload(): array {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

try {
    // Request limit controll
    $ip = RequestRateController::getClientIP();
    $limiter = new RequestRateController();
    $limitStatus = $limiter->isAllowed($ip);
    if (!$limitStatus['allowed']) {
        respond(429, ['success' => false, 'error' => $limitStatus['error']]);
    }

    // Get payload
    $payload = getPayload();
    if (!$payload) {
        respond(400, ['success' => false, 'error' => 'Invalid JSON input']);
    }

    $url   = RequestGuard::cleanseInput($payload['url'] ?? '');
    $tag   = RequestGuard::cleanseInput($payload['element'] ?? '');
    $force = !empty($payload['nocache']);

    // Validate tag
    $tagCheck = ErrorManager::checkElement($tag);
    if (!$tagCheck['valid']) {
        respond(400, ['success' => false, 'error' => $tagCheck['error']]);
    }
    $tagSecure = RequestGuard::secureElementCheck($tagCheck['element']);
    if (!$tagSecure['valid']) {
        respond(400, ['success' => false, 'error' => $tagSecure['error']]);
    }

    // Validate URL
    $urlCheck = ErrorManager::checkUrl($url);
    if (!$urlCheck['valid']) {
        respond(400, ['success' => false, 'error' => $urlCheck['error']]);
    }
    $urlSecure = RequestGuard::secureUrlCheck($urlCheck['url']);
    if (!$urlSecure['valid']) {
        respond(400, ['success' => false, 'error' => $urlSecure['error']]);
    }

    // Use analyzer
    $analyzer = new TagAnalyzer();

    if ($force) {
        // $analyzer->clearCache($urlCheck['url'], $tagCheck['element']);
    }

    $result = $analyzer->handle($urlCheck['url'], $tagCheck['element']);

    if ($result['success']) {
        respond(200, $result);
    } else {
        respond(400, $result);
    }

} catch (Throwable $err) {
    $errMsg = ($err instanceof PDOException)
        ? ErrorManager::report('Database error: ' . $err->getMessage(), ['ip' => $ip ?? 'unknown', 'payload' => $payload ?? null])
        : ErrorManager::report('General error: ' . $err->getMessage(), ['ip' => $ip ?? 'unknown', 'payload' => $payload ?? null]);

    respond(500, ['success' => false, 'error' => $errMsg]);
}
