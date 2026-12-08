<?php
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');

function config()
{
    $cfg = mango_config();
    if ($cfg === null) {
        mango_json(array('error' => 'Создайте config.php из config.example.php'), 500);
    }
    return $cfg;
}

function json_input()
{
    return mango_json_input();
}

function clean($value, $max = 200)
{
    return mango_clean($value, $max);
}

function read_store()
{
    return mango_read_store();
}

function write_store($store)
{
    mango_write_store($store);
}

function start_admin_session()
{
    mango_session_start();
}

function require_admin()
{
    mango_require_admin_json();
}

function client_ip()
{
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
}

function rate_limit($key, $limit, $windowMs)
{
    $file = sys_get_temp_dir() . '/mango-rate.json';
    $now = (int) round(microtime(true) * 1000);
    $all = array();
    if (is_file($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) {
            $all = $decoded;
        }
    }
    $current = isset($all[$key]) ? $all[$key] : null;
    if (!$current || (isset($current['resetAt']) ? $current['resetAt'] : 0) < $now) {
        $all[$key] = array('count' => 1, 'resetAt' => $now + $windowMs);
        file_put_contents($file, json_encode($all));
        return true;
    }
    $current['count'] = (int) $current['count'] + 1;
    $all[$key] = $current;
    file_put_contents($file, json_encode($all));
    return $current['count'] <= $limit;
}
