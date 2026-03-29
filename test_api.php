<?php
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['action'] = 'listar';
require_once __DIR__ . '/controllers/RutaController.php';
