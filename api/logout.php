<?php
require_once __DIR__ . '/lib.php';
mango_session_start();
$_SESSION = array();
if (session_id() !== '') {
    session_destroy();
}
if (!empty($_GET['redirect']) || (isset($_POST['redirect']) && $_POST['redirect'])) {
    header('Location: ../login.php');
    exit;
}
mango_json(array('ok' => true));
