<?php
/**
 * Controlador de Automatización e Inteligencia
 * Maneja tareas masivas, cálculos inteligentes y mantenimiento
 */
session_start();
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}
session_write_close();

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
if (!$isAdmin) {
    http_response_code(403);
    echo json_encode(['error' => 'Acceso denegado']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        // Ajuste masivo por porcentaje o valor fijo
        case 'ajuste_masivo':
            csrf_verify();
            $agencia_id = intval($_POST['agencia_id'] ?? 0);
            $tipo       = $_POST['tipo_ajuste'] ?? 'porcentaje'; // 'porcentaje' o 'valor'
            $valor      = floatval($_POST['valor'] ?? 0);
            $operacion  = $_POST['operacion'] ?? 'sumar'; // 'sumar' o 'restar'

            if ($valor == 0) {
                echo json_encode(['error' => 'El valor de ajuste no puede ser cero']);
                break;
            }

            // Construir la consulta
            // Si agencia_id es 0, se aplica a todas las agencias
            $where = "";
            $params = [];
            if ($agencia_id > 0) {
                $where = " WHERE r.agencia_id = ?";
                $params[] = $agencia_id;
            }

            // JOIN con rutas para filtrar por agencia
            $sqlSelect = "SELECT t.id, t.precio_base, t.precio_max 
                          FROM tarifas t 
                          JOIN rutas r ON t.ruta_id = r.id 
                          $where";
            
            $stmt = $pdo->prepare($sqlSelect);
            $stmt->execute($params);
            $tarifas = $stmt->fetchAll();

            $actualizados = 0;
            $pdo->beginTransaction();

            foreach ($tarifas as $t) {
                $nuevo_base = $t['precio_base'];
                $nuevo_max  = $t['precio_max'];

                if ($tipo === 'porcentaje') {
                    $factor = ($operacion === 'sumar') ? (1 + ($valor / 100)) : (1 - ($valor / 100));
                    $nuevo_base = round($nuevo_base * $factor, -2); // Redondear a la centena más cercana
                    $nuevo_max  = round($nuevo_max * $factor, -2);
                } else {
                    $ajuste = ($operacion === 'sumar') ? $valor : -$valor;
                    $nuevo_base = $nuevo_base + $ajuste;
                    $nuevo_max  = $nuevo_max + $ajuste;
                }

                $stmtUpd = $pdo->prepare("UPDATE tarifas SET precio_base = ?, precio_max = ? WHERE id = ?");
                $stmtUpd->execute([$nuevo_base, $nuevo_max, $t['id']]);
                
                audit_log('ajuste_masivo_tarifa', 'tarifas', $t['id'], 
                    ['precio_base' => $t['precio_base'], 'precio_max' => $t['precio_max']], 
                    ['precio_base' => $nuevo_base, 'precio_max' => $nuevo_max]
                );
                $actualizados++;
            }

            $pdo->commit();
            add_notification($_SESSION['user_id'], "Se completó un ajuste masivo de tarifas ($operacion $valor). Afectó a $actualizados registros.", 'success');
            echo json_encode(['success' => true, 'count' => $actualizados]);
            break;

        case 'obtener_estadisticas_automatizacion':
            $stmt = $pdo->query("SELECT COUNT(*) FROM tarifas");
            $total_tarifas = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE accion LIKE 'ajuste_masivo%'");
            $historial_ajustes = $stmt->fetchColumn();
            
            echo json_encode([
                'total_tarifas' => $total_tarifas,
                'historial_ajustes' => $historial_ajustes
            ]);
            break;

        case 'ejecutar_mantenimiento':
            csrf_verify();
            set_time_limit(60); // Aumentar tiempo para el backup
            require_once __DIR__ . '/../scripts/maintenance.php';
            $res = ejecutarMantenimiento($pdo);
            
            $msg = $res['backup'] ?? 'Respaldo procesado.';
            add_notification($_SESSION['user_id'], "Mantenimiento completado: " . $msg, 'info');
            echo json_encode(['success' => true, 'results' => $res]);
            break;

        case 'descargar_backup':
            csrf_verify();
            set_time_limit(120);
            require_once __DIR__ . '/../scripts/maintenance.php';
            $res = ejecutarMantenimiento($pdo);
            
            $filename = $res['backup_file'] ?? '';
            $backupDir = __DIR__ . '/../backups/';
            $filePath = $backupDir . $filename;

            if ($filename && file_exists($filePath)) {
                // Registrar notificación del backup generado
                add_notification($_SESSION['user_id'], "Respaldo generado y descargado con éxito: " . $filename, 'success');
                
                // Limpiar cualquier salida previa
                if (ob_get_level()) ob_end_clean();
                
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($filePath));
                readfile($filePath);
                exit;
            } else {
                http_response_code(500);
                echo "Error: No se pudo generar el archivo de respaldo.";
            }
            break;

        case 'estimar_tarifas':
            csrf_verify();
            $ruta_id = intval($_POST['ruta_id'] ?? 0);
            $factor  = floatval($_POST['factor_km'] ?? 500); // 500 pesos por km por defecto
            
            if ($ruta_id <= 0) {
                echo json_encode(['error' => 'Ruta no válida']);
                break;
            }

            // Obtener paradas de la ruta
            $stmt = $pdo->prepare("SELECT rp.pueblo_id, rp.distancia_km 
                                   FROM ruta_pueblos rp 
                                   WHERE rp.ruta_id = ? 
                                   ORDER BY rp.orden");
            $stmt->execute([$ruta_id]);
            $paradas = $stmt->fetchAll();

            $generadas = 0;
            foreach ($paradas as $p) {
                if ($p['distancia_km'] > 0) {
                    $estimado = round($p['distancia_km'] * $factor, -2);
                    
                    // Solo insertar si no existe o actualizar si es 0
                    $stmtCheck = $pdo->prepare("SELECT id FROM tarifas WHERE ruta_id = ? AND pueblo_id = ?");
                    $stmtCheck->execute([$ruta_id, $p['pueblo_id']]);
                    if (!$stmtCheck->fetch()) {
                        $stmtIns = $pdo->prepare("INSERT INTO tarifas (ruta_id, pueblo_id, precio_base, precio_max) VALUES (?, ?, ?, ?)");
                        $stmtIns->execute([$ruta_id, $p['pueblo_id'], $estimado, $estimado + ($estimado * 0.2)]);
                        $generadas++;
                    }
                }
            }
            add_notification($_SESSION['user_id'], "Se estimaron $generadas nuevas tarifas para la ruta ID #$ruta_id base al factor de \$$factor/km.", 'success');
            echo json_encode(['success' => true, 'count' => $generadas]);
            break;

        case 'marcar_leidas':
            $stmt = $pdo->prepare("UPDATE notificaciones SET leida = TRUE WHERE usuario_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            echo json_encode(['success' => true]);
            break;

        default:
            echo json_encode(['error' => 'Acción no válida']);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['error' => $e->getMessage()]);
}
