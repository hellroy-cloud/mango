<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Метод не поддерживается']);
    exit;
}

$store = read_store();
echo json_encode(['bookings' => $store['bookings']], JSON_UNESCAPED_UNICODE);
