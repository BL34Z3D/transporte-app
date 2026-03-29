<?php
/**
 * Controlador de Usuarios (solo administrador)
 * Permite crear/eliminar usuarios y listar para administración.
 */

session_start();
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'listar':
        $stmt = $pdo->query("SELECT id, usuario, role, created_at FROM usuarios WHERE deleted_at IS NULL ORDER BY id");
        echo json_encode($stmt->fetchAll());
        break;

    case 'crear':
        csrf_verify();
        $usuario = trim($_POST['usuario'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role = in_array($_POST['role'] ?? 'user', ['admin', 'user']) ? $_POST['role'] : 'user';

        if (empty($usuario) || empty($password)) {
            echo json_encode(['error' => 'Usuario y contraseña son obligatorios']);
            break;
        }

        // Verificar usuario único
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ? AND deleted_at IS NULL");
        $stmt->execute([$usuario]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['error' => 'El usuario ya existe']);
            break;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, role) VALUES (?, ?, ?)");
        $stmt->execute([$usuario, $hash, $role]);

        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
        break;

    case 'eliminar':
        csrf_verify();
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['error' => 'ID inválido']);
            break;
        }

        if ($id === intval($_SESSION['user_id'])) {
            echo json_encode(['error' => 'No puedes eliminar tu propio usuario']);
            break;
        }

        $stmt = $pdo->prepare("UPDATE usuarios SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
        break;

    case 'cambiar_rol':
        csrf_verify();
        $id = intval($_POST['id'] ?? 0);
        $role = in_array($_POST['role'] ?? '', ['admin', 'user']) ? $_POST['role'] : 'user';

        if ($id <= 0) {
            echo json_encode(['error' => 'ID inválido']);
            break;
        }

        $stmt = $pdo->prepare("UPDATE usuarios SET role = ? WHERE id = ?");
        $stmt->execute([$role, $id]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
