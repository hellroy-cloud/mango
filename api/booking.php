<?php
require_once __DIR__ . '/lib.php';
mango_require_admin_json();

$body = mango_json_input();
if (!$body) {
    $body = $_POST;
}

$id = mango_clean(isset($_GET['id']) ? $_GET['id'] : '', 40);
if ($id === '' && isset($body['id'])) {
    $id = mango_clean($body['id'], 40);
}
if ($id === '') {
    mango_json(array('error' => 'Не указан id'), 400);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($body['action']) ? mango_clean($body['action'], 20) : '';

if ($method === 'DELETE' || $action === 'delete') {
    if (!mango_delete_booking($id)) {
        mango_json(array('error' => 'Запись не найдена'), 404);
    }
    mango_json(array('ok' => true));
}

if ($method === 'PATCH' || $method === 'POST' || $method === 'PUT') {
    if ($action === 'status' && isset($body['status'])) {
        $updated = mango_update_booking($id, array('status' => $body['status']));
    } else {
        $updated = mango_update_booking($id, $body);
    }
    if ($updated === null) {
        mango_json(array('error' => 'Запись не найдена'), 404);
    }
    mango_json(array('booking' => $updated));
}

mango_json(array('error' => 'Метод не поддерживается'), 405);
