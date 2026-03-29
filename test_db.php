<?php
require 'config/conexion.php';
try {
    $pdo->query('SELECT deleted_at FROM agencias LIMIT 1');
    echo 'Columna deleted_at existe en agencias.';
} catch (PDOException $e) {
    echo "ERROR SQL agencias: " . $e->getMessage() . "\n";
}

try {
    $pdo->query('SELECT deleted_at FROM rutas LIMIT 1');
    echo 'Columna deleted_at existe en rutas.';
} catch (PDOException $e) {
    echo "ERROR SQL rutas: " . $e->getMessage() . "\n";
}
