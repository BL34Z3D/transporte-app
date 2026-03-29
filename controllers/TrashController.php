<?php
/**
 * Controlador de Papelera de Reciclaje (Soft Delete)
 */
session_start();
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}
session_write_close(); // Liberar sesión

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$entity = $_POST['entity'] ?? $_GET['entity'] ?? '';

$valid_entities = ['agencias', 'rutas', 'pueblos', 'usuarios'];
if (!in_array($entity, $valid_entities)) {
    echo json_encode(['error' => 'Entidad no válida']);
    exit;
}

switch ($action) {
    case 'listar':
        if ($entity === 'rutas') {
            $stmt = $pdo->query("SELECT r.*, a.nombre as agencia_nombre FROM rutas r LEFT JOIN agencias a ON r.agencia_id = a.id WHERE r.deleted_at IS NOT NULL ORDER BY r.deleted_at DESC");
        } else {
            $stmt = $pdo->query("SELECT * FROM $entity WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
        }
        echo json_encode($stmt->fetchAll());
        break;

    case 'restaurar':
        csrf_verify();

        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['error' => 'ID inválido']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE $entity SET deleted_at = NULL WHERE id = ?");
        $stmt->execute([$id]);
        audit_log('restaurar_papelera', $entity, $id, 'deleted_at is NOT NULL', 'deleted_at is NULL');
        echo json_encode(['success' => true]);
        break;

    case 'eliminar_definitivo':
        csrf_verify();

        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['error' => 'ID inválido']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM $entity WHERE id = ?");
        $stmt->execute([$id]);
        audit_log('eliminar_permanente', $entity, $id, 'deleted from DB');
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
