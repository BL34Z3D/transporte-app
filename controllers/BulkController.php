<?php
require_once '../config/conexion.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}
session_write_close(); // Liberar sesión para evitar bloqueos

$action = $_GET['action'] ?? '';

if ($action === 'importar') {
    csrf_verify();

    $input = json_decode(file_get_contents('php://input'), true);
    $tarifas = $input['tarifas'] ?? [];

    if (empty($tarifas)) {
        echo json_encode(['success' => false, 'error' => 'No hay datos válidos para procesar en el servidor.']);
        exit;
    }

    try {
        // Comenzar la Transacción SQL para inserción masiva y atómica
        $pdo->beginTransaction();

        $count = 0;

        foreach ($tarifas as $t) {
            $agencia_nombre = strtoupper(trim($t['agencia']));
            $origen = strtoupper(trim($t['origen']));
            $destino = strtoupper(trim($t['destino']));
            $pueblo_nombre = strtoupper(trim($t['pueblo']));
            $precio_base = (float)$t['precio_base'];
            $precio_max = (float)$t['precio_max'];

            // 1. Obtener o crear Agencia
            $stmt = $pdo->prepare("SELECT id FROM agencias WHERE nombre = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$agencia_nombre]);
            $agencia = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($agencia) {
                $agencia_id = $agencia['id'];
            } else {
                $stmt = $pdo->prepare("INSERT INTO agencias (nombre) VALUES (?)");
                $stmt->execute([$agencia_nombre]);
                $agencia_id = $pdo->lastInsertId();
            }

            // 2. Obtener o crear Ruta
            $stmt = $pdo->prepare("SELECT id FROM rutas WHERE agencia_id = ? AND origen = ? AND destino = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$agencia_id, $origen, $destino]);
            $ruta = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($ruta) {
                $ruta_id = $ruta['id'];
            } else {
                $stmt = $pdo->prepare("INSERT INTO rutas (agencia_id, origen, destino) VALUES (?, ?, ?)");
                $stmt->execute([$agencia_id, $origen, $destino]);
                $ruta_id = $pdo->lastInsertId();
            }

            // 3. Obtener o crear Pueblo
            $stmt = $pdo->prepare("SELECT id FROM pueblos WHERE nombre = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$pueblo_nombre]);
            $pueblo = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($pueblo) {
                $pueblo_id = $pueblo['id'];
                // Asegurar que si está en el excel, se marque como fuente excel para permitir borrado inteligente
                $stmtUpd = $pdo->prepare("UPDATE pueblos SET fuente = 'excel' WHERE id = ? AND fuente = 'manual'");
                $stmtUpd->execute([$pueblo_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO pueblos (nombre, fuente) VALUES (?, 'excel')");
                $stmt->execute([$pueblo_nombre]);
                $pueblo_id = $pdo->lastInsertId();
            }

            // 4. Asegurar la relación Ruta -> Pueblo (para orden de paradas)
            $stmt = $pdo->prepare("SELECT id FROM ruta_pueblos WHERE ruta_id = ? AND pueblo_id = ? LIMIT 1");
            $stmt->execute([$ruta_id, $pueblo_id]);
            $ruta_pueblo = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ruta_pueblo) {
                // Calcular el siguiente orden
                $stmtO = $pdo->prepare("SELECT MAX(orden) as max_orden FROM ruta_pueblos WHERE ruta_id = ?");
                $stmtO->execute([$ruta_id]);
                $resO = $stmtO->fetch(PDO::FETCH_ASSOC);
                $next_orden = $resO['max_orden'] !== null ? $resO['max_orden'] + 1 : 1;

                $stmt = $pdo->prepare("INSERT INTO ruta_pueblos (ruta_id, pueblo_id, orden) VALUES (?, ?, ?)");
                $stmt->execute([$ruta_id, $pueblo_id, $next_orden]);
            }

            // 5. Crear o actualizar Tarifa
            $stmt = $pdo->prepare("SELECT id FROM tarifas WHERE ruta_id = ? AND pueblo_id = ? LIMIT 1");
            $stmt->execute([$ruta_id, $pueblo_id]);
            $tarifa = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($tarifa) {
                $stmt = $pdo->prepare("UPDATE tarifas SET precio_base = ?, precio_max = ? WHERE id = ?");
                $stmt->execute([$precio_base, $precio_max, $tarifa['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO tarifas (ruta_id, pueblo_id, precio_base, precio_max) VALUES (?, ?, ?, ?)");
                $stmt->execute([$ruta_id, $pueblo_id, $precio_base, $precio_max]);
            }

            $count++;
        }

        $pdo->commit();
        audit_log('importacion_masiva', 'varias', null, null, "Importadas $count tarifas");
        echo json_encode(['success' => true, 'counts' => ['tarifas' => $count]]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>
