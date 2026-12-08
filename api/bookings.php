<?php
require_once __DIR__ . '/lib.php';
mango_require_admin_json();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    mango_json(array('error' => 'Метод не поддерживается'), 405);
}

$store = mango_read_store();
mango_json(array('bookings' => $store['bookings']));
