<?php
session_start();
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
if (!$isAdmin) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado. Se requieren permisos de administrador.']);
    exit;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'agregar':
        csrf_verify();
        $ruta_id = intval($_POST['ruta_id'] ?? 0);
        $pueblo_id = intval($_POST['pueblo_id'] ?? 0);

        if ($ruta_id <= 0 || $pueblo_id <= 0) {
            echo json_encode(['error' => 'Ruta y Pueblo son obligatorios.']);
            break;
        }

        try {
            // Verificar si ya existe
            $check = $pdo->prepare("SELECT id FROM ruta_pueblos WHERE ruta_id = ? AND pueblo_id = ?");
            $check->execute([$ruta_id, $pueblo_id]);
            if ($check->rowCount() > 0) {
                echo json_encode(['error' => 'El pueblo ya existe en esta ruta.']);
                break;
            }

            // Obtener el máximo orden actual
            $stmt = $pdo->prepare("SELECT MAX(orden) as max_orden FROM ruta_pueblos WHERE ruta_id = ?");
            $stmt->execute([$ruta_id]);
            $row = $stmt->fetch();
            $nuevo_orden = ($row['max_orden'] ?? 0) + 1;

            $pdo->beginTransaction();

            // Insertar en ruta_pueblos
            $insertRp = $pdo->prepare("INSERT INTO ruta_pueblos (ruta_id, pueblo_id, orden) VALUES (?, ?, ?)");
            $insertRp->execute([$ruta_id, $pueblo_id, $nuevo_orden]);

            // Insertar tarifa base cero para evitar nulos
            $insertTarifa = $pdo->prepare("INSERT INTO tarifas (ruta_id, pueblo_id, precio_base, precio_max) VALUES (?, ?, 0, 0)");
            $insertTarifa->execute([$ruta_id, $pueblo_id]);

            $pdo->commit();
            echo json_encode(['success' => true, 'mensaje' => 'Pueblo agregado correcamente.']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['error' => 'Error al agregar el pueblo: ' . $e->getMessage()]);
        }
        break;

    case 'eliminar':
        csrf_verify();
        $ruta_id = intval($_POST['ruta_id'] ?? 0);
        $pueblo_id = intval($_POST['pueblo_id'] ?? 0);

        if ($ruta_id <= 0 || $pueblo_id <= 0) {
            echo json_encode(['error' => 'Ruta y Pueblo son obligatorios.']);
            break;
        }

        try {
            $pdo->beginTransaction();
            
            // Eliminar de ruta_pueblos
            $del1 = $pdo->prepare("DELETE FROM ruta_pueblos WHERE ruta_id = ? AND pueblo_id = ?");
            $del1->execute([$ruta_id, $pueblo_id]);

            // Eliminar de tarifas (en teoría tiene un ON DELETE CASCADE si ruta_id es llave, pero por seguridad)
            $del2 = $pdo->prepare("DELETE FROM tarifas WHERE ruta_id = ? AND pueblo_id = ?");
            $del2->execute([$ruta_id, $pueblo_id]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['error' => 'Error al eliminar el pueblo.']);
        }
        break;

    case 'reordenar':
        csrf_verify();
        $ruta_id = intval($_POST['ruta_id'] ?? 0);
        $orden_array = json_decode($_POST['orden_array'] ?? '[]', true);

        if ($ruta_id <= 0 || !is_array($orden_array) || empty($orden_array)) {
            echo json_encode(['error' => 'Datos inválidos para reordenar.']);
            break;
        }

        try {
            $pdo->beginTransaction();
            $updateStmt = $pdo->prepare("UPDATE ruta_pueblos SET orden = ?, distancia_km = ? WHERE ruta_id = ? AND pueblo_id = ?");
            
            // data_array = [ {pueblo_id: X, dist: Y}, ... ]
            $data_array = json_decode($_POST['data_array'] ?? '[]', true);

            foreach ($data_array as $index => $item) {
                $orden = $index + 1;
                $p_id = intval($item['pueblo_id'] ?? 0);
                $dist = floatval($item['dist'] ?? 0);
                if ($p_id > 0) {
                    $updateStmt->execute([$orden, $dist, $ruta_id, $p_id]);
                }
            }

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['error' => 'Error al guardar el nuevo orden.']);
        }
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
