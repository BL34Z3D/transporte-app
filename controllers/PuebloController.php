<?php
/**
 * Controlador de Pueblos
 * CRUD + obtener pueblos por ruta con tarifas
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
    // Obtener pueblos de una ruta con tarifas (AJAX principal)
    case 'por_ruta':
        $ruta_id = intval($_GET['ruta_id'] ?? 0);
        $stmt = $pdo->prepare("
            SELECT p.id, p.nombre, rp.orden, rp.distancia_km,
                   COALESCE(t.precio_base, 0) as precio_base,
                   COALESCE(t.precio_max, 0) as precio_max,
                   a.whatsapp as agencia_whatsapp,
                   a.nombre as agencia_nombre
            FROM ruta_pueblos rp
            JOIN pueblos p ON rp.pueblo_id = p.id
            JOIN rutas r ON rp.ruta_id = r.id
            JOIN agencias a ON r.agencia_id = a.id
            LEFT JOIN tarifas t ON t.ruta_id = rp.ruta_id AND t.pueblo_id = p.id
            WHERE rp.ruta_id = ? AND p.deleted_at IS NULL
            ORDER BY rp.orden
        ");
        $stmt->execute([$ruta_id]);
        echo json_encode($stmt->fetchAll());
        break;

    // Listar todos los pueblos
    case 'listar':
        $stmt = $pdo->query("SELECT * FROM pueblos WHERE deleted_at IS NULL ORDER BY nombre");
        echo json_encode($stmt->fetchAll());
        break;

    // Crear pueblo
    case 'crear':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $nombre = trim($_POST['nombre'] ?? '');
        if (empty($nombre)) {
            echo json_encode(['error' => 'El nombre es obligatorio']);
            break;
        }
        $stmt = $pdo->prepare("INSERT INTO pueblos (nombre, fuente) VALUES (?, 'manual')");
        $stmt->execute([$nombre]);
        $pueblo_id = $pdo->lastInsertId();
        audit_log('crear_pueblo', 'pueblos', $pueblo_id, null, ['nombre' => $nombre]);
        echo json_encode(['success' => true, 'id' => $pueblo_id]);
        break;

    // Editar pueblo
    case 'editar':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $id     = intval($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        if ($id <= 0 || empty($nombre)) {
            echo json_encode(['error' => 'Datos inválidos']);
            break;
        }
        // Obtener estado anterior
        $stmt_old = $pdo->prepare("SELECT nombre FROM pueblos WHERE id = ?");
        $stmt_old->execute([$id]);
        $old = $stmt_old->fetch();

        $stmt = $pdo->prepare("UPDATE pueblos SET nombre = ? WHERE id = ?");
        $stmt->execute([$nombre, $id]);
        audit_log('editar_pueblo', 'pueblos', $id, $old, ['nombre' => $nombre]);
        echo json_encode(['success' => true]);
        break;

    // Eliminar pueblo
    case 'eliminar':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $id = intval($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE pueblos SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$id]);
        audit_log('eliminar_pueblo', 'pueblos', $id, 'deleted_at is NULL', 'deleted_at = NOW()');
        echo json_encode(['success' => true]);
        break;

    // Eliminar múltiples pueblos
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
        $stmt = $pdo->prepare("UPDATE pueblos SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
        foreach ($ids as $id) {
            $id = intval($id);
            if ($id > 0) {
                $stmt->execute([$id]);
                audit_log('eliminar_pueblo_masivo', 'pueblos', $id, 'deleted_at is NULL', 'deleted_at = NOW()');
                $count++;
            }
        }
        echo json_encode(['success' => true, 'count' => $count]);
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
