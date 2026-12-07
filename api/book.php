<?php
declare(strict_types=1);
require __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Метод не поддерживается']);
    exit;
}

if (!rate_limit('book:' . client_ip(), 12, 60 * 60 * 1000)) {
    http_response_code(429);
    echo json_encode(['error' => 'Слишком много сообщений. Позвоните нам напрямую.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$body = json_input();
if (clean($body['company'] ?? '', 80) !== '') {
    echo json_encode(['ok' => true]);
    exit;
}

$name = clean($body['name'] ?? '', 80);
$phone = clean($body['phone'] ?? '', 30);
$email = clean($body['email'] ?? '', 80);
$message = clean($body['message'] ?? '', 800);
$service = clean($body['service'] ?? '', 80);
$specialist = clean($body['specialist'] ?? '', 80);

$fioRe = "/^[А-ЯЁA-Zа-яёa-z][А-ЯЁA-Zа-яёa-z\\-']+(?:\\s+[А-ЯЁA-Zа-яёa-z][А-ЯЁA-Zа-яёa-z\\-']+){1,3}$/u";
$phoneRe = '/^\+?[0-9()\-\s]{10,20}$/';
$digits = preg_replace('/\D/', '', $phone) ?? '';

if ($name === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Укажите ФИО'], JSON_UNESCAPED_UNICODE);
    exit;
}
$nameLen = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
if ($nameLen < 5 || !preg_match($fioRe, $name)) {
    http_response_code(400);
    echo json_encode(['error' => 'Введите фамилию, имя и отчество полностью'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($phone === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Укажите телефон'], JSON_UNESCAPED_UNICODE);
    exit;
}
$phoneOk = preg_match($phoneRe, $phone)
    && (
        (strlen($digits) === 11 && ($digits[0] === '7' || $digits[0] === '8'))
        || (strlen($digits) === 10 && $digits[0] === '9')
    );
if (!$phoneOk) {
    http_response_code(400);
    echo json_encode(['error' => 'Укажите корректный телефон'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Укажите корректный email'], JSON_UNESCAPED_UNICODE);
    exit;
}

$now = gmdate('c');
$booking = [
    'id' => bin2hex(random_bytes(8)),
    'name' => $name,
    'phone' => $phone,
    'email' => $email,
    'service' => $service,
    'specialist' => $specialist,
    'date' => '',
    'time' => '',
    'message' => $message,
    'status' => 'new',
    'createdAt' => $now,
    'updatedAt' => $now,
];

$store = read_store();
array_unshift($store['bookings'], $booking);
write_store($store);

echo json_encode(['ok' => true, 'id' => $booking['id']]);
