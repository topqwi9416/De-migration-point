<?php
require_once __DIR__ . '/../helpers/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $_SESSION = [];
    session_destroy();
    session_start();
    set_flash('info', 'Вы вышли из панели инспектора.');
}
redirect('index.php');
