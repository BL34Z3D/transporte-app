<?php
$_GET['action'] = 'por_ruta';
$_GET['ruta_id'] = 314;
$_SESSION['user_id'] = 1;
require_once 'controllers/PuebloController.php';
unlink(__FILE__);
