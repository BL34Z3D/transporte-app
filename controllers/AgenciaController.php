<?php
/**
 * Controlador de Agencias
 * CRUD completo + listado JSON para AJAX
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
    // Listar todas las agencias (JSON)
    case 'listar':
        $stmt = $pdo->query("SELECT * FROM agencias WHERE deleted_at IS NULL ORDER BY nombre");
        echo json_encode($stmt->fetchAll());
        break;

    // Crear agencia
    case 'crear':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $nombre   = trim($_POST['nombre'] ?? '');

        if (empty($nombre)) {
            echo json_encode(['error' => 'El nombre es obligatorio']);
            break;
        }

        $stmt = $pdo->prepare("INSERT INTO agencias (nombre) VALUES (?)");
        $stmt->execute([$nombre]);
        $agencia_id = $pdo->lastInsertId();
        audit_log('crear_agencia', 'agencias', $agencia_id, null, ['nombre' => $nombre]);
        echo json_encode(['success' => true, 'id' => $agencia_id]);
        break;

    // Editar agencia
    case 'editar':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $id       = intval($_POST['id'] ?? 0);
        $nombre   = trim($_POST['nombre'] ?? '');

        if ($id <= 0 || empty($nombre)) {
            echo json_encode(['error' => 'Datos inválidos']);
            break;
        }

        // Obtener estado anterior
        $stmt_old = $pdo->prepare("SELECT nombre FROM agencias WHERE id = ?");
        $stmt_old->execute([$id]);
        $old = $stmt_old->fetch();

        $stmt = $pdo->prepare("UPDATE agencias SET nombre = ? WHERE id = ?");
        $stmt->execute([$nombre, $id]);
        audit_log('editar_agencia', 'agencias', $id, $old, ['nombre' => $nombre]);
        echo json_encode(['success' => true]);
        break;

    // Eliminar agencia
    case 'eliminar':
        csrf_verify();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            break;
        }

        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['error' => 'ID inválido']);
            break;
        }

        try {
            $pdo->beginTransaction();

            // 1. Obtener todos los pueblos asociados a las rutas de esta agencia
            $stmt = $pdo->prepare("
                SELECT DISTINCT p.id, p.nombre, p.fuente 
                FROM pueblos p
                JOIN ruta_pueblos rp ON p.id = rp.pueblo_id
                JOIN rutas r ON rp.ruta_id = r.id
                WHERE r.agencia_id = ? AND p.deleted_at IS NULL
            ");
            $stmt->execute([$id]);
            $pueblos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $pueblos_borrados = [];
            $pueblos_mantenidos = [];

            foreach ($pueblos as $p) {
                // Verificar si el pueblo es usado por OTRAS agencias
                $stmtCheck = $pdo->prepare("
                    SELECT count(*) 
                    FROM ruta_pueblos rp
                    JOIN rutas r ON rp.ruta_id = r.id
                    WHERE rp.pueblo_id = ? AND r.agencia_id != ? AND r.deleted_at IS NULL
                ");
                $stmtCheck->execute([$p['id'], $id]);
                $isUsedElsewhere = $stmtCheck->fetchColumn() > 0;

                if ($p['fuente'] === 'excel' && !$isUsedElsewhere) {
                    // Borrar pueblo (soft delete)
                    $stmtDel = $pdo->prepare("UPDATE pueblos SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmtDel->execute([$p['id']]);
                    $pueblos_borrados[] = $p['nombre'];
                } else {
                    // Mantener pueblo (porque es manual o se usa en otro lado)
                    $pueblos_mantenidos[] = [
                        'nombre' => $p['nombre'],
                        'razon' => $p['fuente'] === 'manual' ? 'Manual' : 'Compartido'
                    ];
                }
            }

            // 2. Soft delete de la agencia
            $stmt = $pdo->prepare("UPDATE agencias SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$id]);

            $pdo->commit();

            audit_log('eliminar_agencia_inteligente', 'agencias', $id, null, [
                'pueblos_borrados' => $pueblos_borrados,
                'pueblos_mantenidos' => $pueblos_mantenidos
            ]);

            echo json_encode([
                'success' => true, 
                'deleted_towns' => $pueblos_borrados,
                'kept_towns' => $pueblos_mantenidos
            ]);

        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    // Eliminar múltiples agencias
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

        try {
            $pdo->beginTransaction();
            $count = 0;
            $total_borrados = [];
            $total_mantenidos = [];

            foreach ($ids as $id) {
                $id = intval($id);
                if ($id <= 0) continue;

                // 1. Obtener pueblos de esta agencia
                $stmt = $pdo->prepare("
                    SELECT DISTINCT p.id, p.nombre, p.fuente 
                    FROM pueblos p
                    JOIN ruta_pueblos rp ON p.id = rp.pueblo_id
                    JOIN rutas r ON rp.ruta_id = r.id
                    WHERE r.agencia_id = ? AND p.deleted_at IS NULL
                ");
                $stmt->execute([$id]);
                $pueblos = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($pueblos as $p) {
                    // Verificar si es usado por agencias FUERA del set de IDs a eliminar
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $stmtCheck = $pdo->prepare("
                        SELECT count(*) 
                        FROM ruta_pueblos rp
                        JOIN rutas r ON rp.ruta_id = r.id
                        WHERE rp.pueblo_id = ? AND r.agencia_id NOT IN ($placeholders) AND r.deleted_at IS NULL
                    ");
                    $stmtCheck->execute(array_merge([$p['id']], $ids));
                    $isUsedElsewhere = $stmtCheck->fetchColumn() > 0;

                    if ($p['fuente'] === 'excel' && !$isUsedElsewhere) {
                        $stmtDel = $pdo->prepare("UPDATE pueblos SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
                        $stmtDel->execute([$p['id']]);
                        $total_borrados[] = $p['nombre'];
                    } else {
                        // Evitar duplicados en la lista de mantenidos
                        if (!in_array($p['nombre'], array_column($total_mantenidos, 'nombre'))) {
                            $total_mantenidos[] = [
                                'nombre' => $p['nombre'],
                                'razon' => $p['fuente'] === 'manual' ? 'Manual' : 'Compartido'
                            ];
                        }
                    }
                }

                $stmt = $pdo->prepare("UPDATE agencias SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$id]);
                $count++;
            }

            $pdo->commit();
            
            // Limpiar duplicados de borrados (pueden aparecer si varias agencias eliminadas compartían un pueblo excel)
            $total_borrados = array_unique($total_borrados);

            echo json_encode([
                'success' => true, 
                'count' => $count,
                'deleted_towns' => array_values($total_borrados),
                'kept_towns' => $total_mantenidos
            ]);

        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    // Obtener una agencia por ID
    case 'obtener':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM agencias WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch() ?: ['error' => 'No encontrada']);
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
