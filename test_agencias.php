<?php
$_GET['action'] = 'listar';
$_POST = [];
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
require 'controllers/AgenciaController.php';
