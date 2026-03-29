<?php
/**
 * Script de Configuración de Base de Datos (Expansión)
 * Ejecutar una sola vez para añadir nuevas tablas y columnas
 */
require_once __DIR__ . '/../config/conexion.php';

try {
    echo "Iniciando expansión de base de datos...\n";

    // 1. Crear tabla de Notificaciones
    $pdo->exec("CREATE TABLE IF NOT EXISTS notificaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        mensaje TEXT NOT NULL,
        tipo ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
        leida BOOLEAN DEFAULT FALSE,
        fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (usuario_id),
        INDEX (leida),
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");
    echo "- Tabla 'notificaciones' creada/verificada.\n";

    // 2. Agregar columna de distancia a ruta_pueblos para cálculos inteligentes
    // Verificar si la columna ya existe
    $stmt = $pdo->query("SHOW COLUMNS FROM ruta_pueblos LIKE 'distancia_km'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE ruta_pueblos ADD COLUMN distancia_km DECIMAL(10,2) DEFAULT 0.00 AFTER orden");
        echo "- Columna 'distancia_km' añadida a 'ruta_pueblos'.\n";
    }

    echo "Expansión completada con éxito.\n";

} catch (Exception $e) {
    die("Error en la configuración: " . $e->getMessage());
}
