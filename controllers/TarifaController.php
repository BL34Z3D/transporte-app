<?php
/**
 * Controlador de Tarifas
 * Guardar/actualizar tarifas por ruta y pueblo
 */
session_start();
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}
session_write_close(); // Liberar el archivo de sesión para evitar bloqueos en AJAX

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        // Guardar o actualizar tarifa
        case 'guardar':
            csrf_verify();

            // Soportar entrada JSON o FormData
            $inputData = $_POST;
            if (empty($inputData)) {
                $rawInput = file_get_contents('php://input');
                $inputData = json_decode($rawInput, true) ?? [];
            }

            $ruta_id     = intval($inputData['ruta_id'] ?? 0);
            $pueblo_id   = intval($inputData['pueblo_id'] ?? 0);
            $precio_base = floatval($inputData['precio_base'] ?? 0);
            $precio_max  = floatval($inputData['precio_max'] ?? 0);

            if ($ruta_id <= 0 || $pueblo_id <= 0) {
                echo json_encode(['error' => 'Datos inválidos (Ruta/Pueblo ID faltante)']);
                break;
            }

            // Verificar si ya existe
            $stmt = $pdo->prepare("SELECT id, precio_base, precio_max FROM  tarifas WHERE ruta_id = ? AND pueblo_id = ?");
            $stmt->execute([$ruta_id, $pueblo_id]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE tarifas SET precio_base = ?, precio_max = ? WHERE id = ?");
                $stmt->execute([$precio_base, $precio_max, $existing['id']]);
                audit_log('editar_tarifa', 'tarifas', $existing['id'], 
                    ['precio_base' => $existing['precio_base'], 'precio_max' => $existing['precio_max']], 
                    ['precio_base' => $precio_base, 'precio_max' => $precio_max]
                );
            } else {
                $stmt = $pdo->prepare("INSERT INTO tarifas (ruta_id, pueblo_id, precio_base, precio_max) VALUES (?, ?, ?, ?)");
                $stmt->execute([$ruta_id, $pueblo_id, $precio_base, $precio_max]);
                $new_id = $pdo->lastInsertId();
                audit_log('crear_tarifa', 'tarifas', $new_id, null, ['ruta_id' => $ruta_id, 'pueblo_id' => $pueblo_id, 'precio_base' => $precio_base]);
            }
            echo json_encode(['success' => true]);
            break;

        default:
            echo json_encode(['error' => 'Acción no válida: ' . $action]);
    }
} catch (Throwable $e) {
    ob_clean(); // Limpiar cualquier salida previa (warnings/notices)
    echo json_encode(['success' => false, 'error' => 'Error de Servidor: ' . $e->getMessage()]);
}
