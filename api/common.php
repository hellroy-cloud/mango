<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

const STORE = __DIR__ . '/../data/store.json';
const CONFIG_PATH = __DIR__ . '/../config.php';

function config(): array
{
    if (!is_file(CONFIG_PATH)) {
        http_response_code(500);
        echo json_encode(['error' => 'Создайте config.php из config.example.php'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    /** @var array $cfg */
    $cfg = require CONFIG_PATH;
    return $cfg;
}

function json_input(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function clean(mixed $value, int $max = 200): string
{
    if (!is_string($value)) {
        return '';
    }
    $value = preg_replace('/\s+/u', ' ', $value) ?? '';
    $value = trim($value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    return substr($value, 0, $max);
}

function read_store(): array
{
    if (!is_file(STORE)) {
        return ['bookings' => []];
    }
    $parsed = json_decode((string) file_get_contents(STORE), true);
    $bookings = is_array($parsed['bookings'] ?? null) ? $parsed['bookings'] : [];
    return ['bookings' => $bookings];
}

function write_store(array $store): void
{
    $dir = dirname(STORE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $tmp = STORE . '.tmp';
    file_put_contents($tmp, json_encode($store, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    rename($tmp, STORE);
}

function start_admin_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'lifetime' => 60 * 60 * 12,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function require_admin(): void
{
    start_admin_session();
    if (empty($_SESSION['admin'])) {
        http_response_code(401);
        echo json_encode(['error' => 'unauthorized']);
        exit;
    }
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function rate_limit(string $key, int $limit, int $windowMs): bool
{
    $file = sys_get_temp_dir() . '/mango-rate.json';
    $now = (int) round(microtime(true) * 1000);
    $all = [];
    if (is_file($file)) {
        $all = json_decode((string) file_get_contents($file), true) ?: [];
    }
    $current = $all[$key] ?? null;
    if (!$current || ($current['resetAt'] ?? 0) < $now) {
        $all[$key] = ['count' => 1, 'resetAt' => $now + $windowMs];
        file_put_contents($file, json_encode($all));
        return true;
    }
    $current['count'] = (int) $current['count'] + 1;
    $all[$key] = $current;
    file_put_contents($file, json_encode($all));
    return $current['count'] <= $limit;
}
