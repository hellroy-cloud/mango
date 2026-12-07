<?php
declare(strict_types=1);
require __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Метод не поддерживается']);
    exit;
}

if (!rate_limit('login:' . client_ip(), 8, 15 * 60 * 1000)) {
    http_response_code(429);
    echo json_encode(['error' => 'Слишком много попыток входа'], JSON_UNESCAPED_UNICODE);
    exit;
}

$cfg = config();
$body = json_input();
$username = clean($body['username'] ?? '', 80);
$password = (string) ($body['password'] ?? '');

if (!hash_equals((string) $cfg['admin_username'], $username) || !hash_equals((string) $cfg['admin_password'], $password)) {
    http_response_code(401);
    echo json_encode(['error' => 'Неверный логин или пароль'], JSON_UNESCAPED_UNICODE);
    exit;
}

start_admin_session();
$_SESSION['admin'] = true;
echo json_encode(['ok' => true]);
