<?php
declare(strict_types=1);
require __DIR__ . '/common.php';

start_admin_session();
$_SESSION = [];
session_destroy();
echo json_encode(['ok' => true]);
