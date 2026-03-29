<?php
/**
 * Controlador de Dashboard
 * Proporciona estadísticas globales y actividad reciente
 */
session_start();
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}
session_write_close();

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'stats':
            // Totales globales
            $agencias = $pdo->query("SELECT COUNT(*) FROM agencias WHERE deleted_at IS NULL")->fetchColumn();
            $rutas    = $pdo->query("SELECT COUNT(*) FROM rutas WHERE deleted_at IS NULL")->fetchColumn();
            $pueblos  = $pdo->query("SELECT COUNT(*) FROM pueblos WHERE deleted_at IS NULL")->fetchColumn();
            $usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();

            echo json_encode([
                'agencias' => $agencias,
                'rutas'    => $rutas,
                'pueblos'  => $pueblos,
                'usuarios' => $usuarios
            ]);
            break;

        case 'export':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['error' => 'No autorizado']);
                exit;
            }
            
            try {
                $query = "SELECT 
                            a.nombre as agencia,
                            r.origen,
                            r.destino,
                            p.nombre as pueblo,
                            t.precio_base,
                            t.precio_max
                          FROM tarifas t
                          JOIN rutas r ON t.ruta_id = r.id
                          JOIN agencias a ON r.agencia_id = a.id
                          JOIN pueblos p ON t.pueblo_id = p.id
                          WHERE t.deleted_at IS NULL 
                          AND r.deleted_at IS NULL 
                          AND a.deleted_at IS NULL 
                          AND p.deleted_at IS NULL
                          ORDER BY a.nombre, r.origen, r.destino, t.id";
                
                $stmt = $pdo->prepare($query);
                $stmt->execute();
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode($data);
            } catch (Exception $e) {
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;

        case 'activity':
            // Últimos 10 registros de auditoría
            $stmt = $pdo->query("SELECT a.accion as evento, a.created_at, u.usuario 
                                 FROM auditoria a 
                                 LEFT JOIN usuarios u ON a.usuario_id = u.id 
                                 ORDER BY a.created_at DESC 
                                 LIMIT 10");
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($logs);
            break;

        default:
            echo json_encode(['error' => 'Acción no válida']);
    }
} catch (Throwable $e) {
    echo json_encode(['error' => 'Error de Servidor: ' . $e->getMessage()]);
}
