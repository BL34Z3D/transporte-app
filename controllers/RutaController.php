<?php
/**
 * Controlador de Rutas
 * CRUD + filtrado por agencia vía AJAX
 */
session_start();
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}
session_write_close(); // Liberar el archivo de sesión para evitar bloqueos en AJAX

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    // Obtener rutas por agencia (AJAX)
    case 'por_agencia':
        $agencia_id = intval($_GET['agencia_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM rutas WHERE agencia_id = ? AND deleted_at IS NULL ORDER BY origen, destino");
        $stmt->execute([$agencia_id]);
        echo json_encode($stmt->fetchAll());
        break;

    // Obtener rutas de una agencia que contienen un pueblo específico
    case 'por_pueblo':
        $agencia_id = intval($_GET['agencia_id'] ?? 0);
        $pueblo_nombre = trim($_GET['pueblo'] ?? '');
        
        if ($agencia_id <= 0 || empty($pueblo_nombre)) {
            echo json_encode([]);
            break;
        }

        $stmt = $pdo->prepare("
            SELECT DISTINCT r.* 
            FROM rutas r
            JOIN ruta_pueblos rp ON r.id = rp.ruta_id
            JOIN pueblos p ON rp.pueblo_id = p.id
            WHERE r.agencia_id = ? 
              AND p.nombre LIKE ? 
              AND r.deleted_at IS NULL
            ORDER BY r.origen, r.destino
        ");
        $stmt->execute([$agencia_id, "%$pueblo_nombre%"]);
        echo json_encode($stmt->fetchAll());
        break;

    // Listar todas
    case 'listar':
        $stmt = $pdo->query("SELECT r.*, a.nombre as agencia_nombre FROM rutas r JOIN agencias a ON r.agencia_id = a.id WHERE r.deleted_at IS NULL AND a.deleted_at IS NULL ORDER BY a.nombre, r.origen");
        echo json_encode($stmt->fetchAll());
        break;

    // Crear ruta
    case 'crear':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $agencia_id = intval($_POST['agencia_id'] ?? 0);
        $origen     = trim($_POST['origen'] ?? '');
        $destino    = trim($_POST['destino'] ?? '');

        if ($agencia_id <= 0 || empty($origen) || empty($destino)) {
            echo json_encode(['error' => 'Todos los campos son obligatorios']);
            break;
        }

        $stmt = $pdo->prepare("INSERT INTO rutas (agencia_id, origen, destino) VALUES (?, ?, ?)");
        $stmt->execute([$agencia_id, $origen, $destino]);
        $ruta_id = $pdo->lastInsertId();
        audit_log('crear_ruta', 'rutas', $ruta_id, null, ['agencia_id' => $agencia_id, 'origen' => $origen, 'destino' => $destino]);

        // Paradas opcionales
        $pueblos_json = $_POST['pueblos'] ?? '[]';
        $pueblos_arr = json_decode($pueblos_json, true) ?: [];
        if (!empty($pueblos_arr)) {
            $stmt_p = $pdo->prepare("INSERT INTO ruta_pueblos (ruta_id, pueblo_id, orden) VALUES (?, ?, ?)");
            $orden = 1;
            foreach ($pueblos_arr as $p_id) {
                $stmt_p->execute([$ruta_id, intval($p_id), $orden++]);
            }
        }

        echo json_encode(['success' => true, 'id' => $ruta_id]);
        break;

    // Editar ruta
    case 'editar':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $id         = intval($_POST['id'] ?? 0);
        $agencia_id = intval($_POST['agencia_id'] ?? 0);
        $origen     = trim($_POST['origen'] ?? '');
        $destino    = trim($_POST['destino'] ?? '');

        if ($id <= 0 || $agencia_id <= 0 || empty($origen) || empty($destino)) {
            echo json_encode(['error' => 'Datos inválidos']);
            break;
        }

        // Obtener estado anterior
        $stmt_old = $pdo->prepare("SELECT * FROM rutas WHERE id = ?");
        $stmt_old->execute([$id]);
        $old = $stmt_old->fetch();

        $stmt = $pdo->prepare("UPDATE rutas SET agencia_id = ?, origen = ?, destino = ? WHERE id = ?");
        $stmt->execute([$agencia_id, $origen, $destino, $id]);
        audit_log('editar_ruta', 'rutas', $id, $old, ['agencia_id' => $agencia_id, 'origen' => $origen, 'destino' => $destino]);
        echo json_encode(['success' => true]);
        break;

    // Eliminar ruta
    case 'eliminar':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $id = intval($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE rutas SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$id]);
        audit_log('eliminar_ruta', 'rutas', $id, 'deleted_at is NULL', 'deleted_at = NOW()');
        echo json_encode(['success' => true]);
        break;

    // Eliminar múltiples rutas
    case 'eliminar_masivo':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $ids = $_POST['ids'] ?? [];
        if (empty($ids) || !is_array($ids)) {
            echo json_encode(['error' => 'No se seleccionaron registros']);
            break;
        }

        $count = 0;
        $stmt = $pdo->prepare("UPDATE rutas SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
        foreach ($ids as $id) {
            $id = intval($id);
            if ($id > 0) {
                $stmt->execute([$id]);
                audit_log('eliminar_ruta_masivo', 'rutas', $id, 'deleted_at is NULL', 'deleted_at = NOW()');
                $count++;
            }
        }
        echo json_encode(['success' => true, 'count' => $count]);
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
