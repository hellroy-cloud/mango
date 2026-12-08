<?php
if (!defined('MANGO_LIB')) {
    define('MANGO_LIB', true);
}

define('MANGO_STORE', dirname(__DIR__) . '/data/store.json');
define('MANGO_CONFIG', dirname(__DIR__) . '/config.php');

function mango_config()
{
    if (!is_file(MANGO_CONFIG)) {
        return null;
    }
    $cfg = require MANGO_CONFIG;
    return is_array($cfg) ? $cfg : null;
}

function mango_json_input()
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ? $raw : '', true);
    return is_array($data) ? $data : array();
}

function mango_clean($value, $max = 200)
{
    if (!is_string($value)) {
        return '';
    }
    $value = preg_replace('/\s+/u', ' ', $value);
    $value = trim($value ? $value : '');
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    return substr($value, 0, $max);
}

function mango_read_store()
{
    if (!is_file(MANGO_STORE)) {
        return array('bookings' => array());
    }
    $parsed = json_decode((string) file_get_contents(MANGO_STORE), true);
    $bookings = array();
    if (is_array($parsed) && isset($parsed['bookings']) && is_array($parsed['bookings'])) {
        $bookings = $parsed['bookings'];
    }
    return array('bookings' => $bookings);
}

function mango_write_store($store)
{
    $dir = dirname(MANGO_STORE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $tmp = MANGO_STORE . '.tmp';
    file_put_contents($tmp, json_encode($store, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    rename($tmp, MANGO_STORE);
}

function mango_session_start()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('mango_admin');
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(array(
            'lifetime' => 60 * 60 * 12,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ));
    } else {
        session_set_cookie_params(60 * 60 * 12, '/', '', $secure, true);
    }
    session_start();
}

function mango_is_admin()
{
    mango_session_start();
    return !empty($_SESSION['mango_admin']) || !empty($_SESSION['admin']);
}

function mango_require_admin_json()
{
    header('Content-Type: application/json; charset=utf-8');
    if (!mango_is_admin()) {
        http_response_code(401);
        echo json_encode(array('error' => 'unauthorized'));
        exit;
    }
}

function mango_json($data, $code = 200)
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function mango_statuses()
{
    return array(
        'new' => 'Новое',
        'confirmed' => 'Подтверждено',
        'done' => 'Отвечено',
        'cancelled' => 'Отклонено',
    );
}

function mango_find_booking_index($store, $id)
{
    foreach ($store['bookings'] as $i => $item) {
        if (isset($item['id']) && $item['id'] === $id) {
            return $i;
        }
    }
    return null;
}

function mango_update_booking($id, $patch)
{
    $store = mango_read_store();
    $index = mango_find_booking_index($store, $id);
    if ($index === null) {
        return null;
    }
    $booking = $store['bookings'][$index];
    $allowed = array('name', 'phone', 'email', 'service', 'specialist', 'date', 'time', 'duration', 'source', 'message', 'status');
    foreach ($allowed as $key) {
        if (array_key_exists($key, $patch)) {
            if ($key === 'duration') {
                $booking[$key] = max(30, min(240, (int) $patch[$key]));
                continue;
            }
            $max = $key === 'message' ? 800 : 80;
            $booking[$key] = mango_clean(is_string($patch[$key]) ? $patch[$key] : (string) $patch[$key], $max);
        }
    }
    $statuses = array_keys(mango_statuses());
    if (isset($booking['status']) && !in_array($booking['status'], $statuses, true)) {
        $booking['status'] = 'new';
    }
    $booking['updatedAt'] = gmdate('c');
    $store['bookings'][$index] = $booking;
    mango_write_store($store);
    return $booking;
}

function mango_delete_booking($id)
{
    $store = mango_read_store();
    $index = mango_find_booking_index($store, $id);
    if ($index === null) {
        return false;
    }
    array_splice($store['bookings'], $index, 1);
    mango_write_store($store);
    return true;
}

function mango_format_date($value)
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    if (!$ts) {
        return $value;
    }
    return date('d.m.Y H:i', $ts);
}
