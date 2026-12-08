<?php
require_once __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mango_json(array('error' => 'Метод не поддерживается'), 405);
}

$cfg = mango_config();
if ($cfg === null) {
    mango_json(array('error' => 'Создайте config.php из config.example.php'), 500);
}

$body = mango_json_input();
if (!$body) {
    $body = $_POST;
}

$username = mango_clean(isset($body['username']) ? $body['username'] : '', 80);
$password = isset($body['password']) ? (string) $body['password'] : '';
$expectedUser = isset($cfg['admin_username']) ? (string) $cfg['admin_username'] : '';
$expectedPass = isset($cfg['admin_password']) ? (string) $cfg['admin_password'] : '';

if ($expectedUser === '' || $expectedPass === '' || !hash_equals($expectedUser, $username) || !hash_equals($expectedPass, $password)) {
    mango_json(array('error' => 'Неверный логин или пароль'), 401);
}

mango_session_start();
$_SESSION['mango_admin'] = true;
mango_json(array('ok' => true));
