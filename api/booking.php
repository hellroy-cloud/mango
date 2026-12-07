<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
require_admin();

$id = clean($_GET['id'] ?? '', 40);
if ($id === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Не указан id'], JSON_UNESCAPED_UNICODE);
    exit;
}

$store = read_store();
$index = null;
foreach ($store['bookings'] as $i => $item) {
    if (($item['id'] ?? '') === $id) {
        $index = $i;
        break;
    }
}

if ($index === null) {
    http_response_code(404);
    echo json_encode(['error' => 'Запись не найдена'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'DELETE') {
    array_splice($store['bookings'], $index, 1);
    write_store($store);
    echo json_encode(['ok' => true]);
    exit;
}

if ($method === 'PATCH' || $method === 'POST') {
    $body = json_input();
    $statuses = ['new', 'confirmed', 'done', 'cancelled'];
    $booking = $store['bookings'][$index];
    foreach (['name', 'phone', 'email', 'service', 'specialist', 'date', 'time'] as $key) {
        if (array_key_exists($key, $body)) {
            $booking[$key] = clean($body[$key], 80);
        }
    }
    if (array_key_exists('message', $body)) {
        $booking['message'] = clean($body['message'], 800);
    }
    if (isset($body['status'])) {
        $status = clean($body['status'], 20);
        if (!in_array($status, $statuses, true)) {
            http_response_code(400);
            echo json_encode(['error' => 'Некорректный статус'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $booking['status'] = $status;
    }
    $booking['updatedAt'] = gmdate('c');
    $store['bookings'][$index] = $booking;
    write_store($store);
    echo json_encode(['booking' => $booking], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Метод не поддерживается']);
