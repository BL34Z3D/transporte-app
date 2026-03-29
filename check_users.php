<?php
require_once 'config/conexion.php';
$stmt = $pdo->query("SELECT usuario, role FROM usuarios");
print_r($stmt->fetchAll());
