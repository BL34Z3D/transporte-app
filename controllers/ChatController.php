<?php
require_once '../config/conexion.php';
session_start();

header('Content-Type: application/json');

$input = json_decode(file_get_contents("php://input"), true);
$message = mb_strtolower(trim($input['message'] ?? ''), 'UTF-8');

if (!$message) {
    echo json_encode(["status" => "error", "reply" => "Escribe algo, por favor."]);
    exit;
}

// Comando para reiniciar la búsqueda
if ($message === 'reiniciar' || $message === 'otro' || $message === 'buscar otro') {
    unset($_SESSION['chat_destino_id'], $_SESSION['chat_destino_nombre']);
    echo json_encode(["status" => "success", "reply" => "¡Entendido! Vamos de nuevo. ¿Qué **pueblo o ciudad de destino** estás buscando?"]);
    exit;
}

// --- FASE 2: Ya tenemos un destino, buscamos el origen ---
if (isset($_SESSION['chat_destino_id'])) {
    $destino_id = $_SESSION['chat_destino_id'];
    $destino_nombre = $_SESSION['chat_destino_nombre'];

    // 1. Identificar si el mensaje coincide con algún pueblo registrado (el origen del usuario)
    $stmt = $pdo->query("SELECT id, nombre FROM pueblos WHERE deleted_at IS NULL");
    $pueblos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $origen_pueblo = null;
    foreach ($pueblos as $p) {
        $nom = mb_strtolower($p['nombre'], 'UTF-8');
        if (strpos($nom, $message) !== false || strpos($message, $nom) !== false) {
            $origen_pueblo = $p;
            break;
        }
    }

    if (!$origen_pueblo) {
        echo json_encode(["status" => "success", "reply" => "No encontré el pueblo <b>'$message'</b> como origen. ¿Podrías ser más específico? (Ej: <i>Sincelejo</i>)"]);
        exit;
    }

    $origen_id = $origen_pueblo['id'];
    $origen_nombre = $origen_pueblo['nombre'];

    // 2. Buscar rutas que tengan AMBOS pueblos (Origen y Destino) en su recorrido
    // Consideramos rp.orden para paradas intermedias, 0 para r.origen y 999 para r.destino
    $sql = "SELECT DISTINCT r.origen as r_orig, r.destino as r_dest, a.nombre as agencia, a.whatsapp, t.precio_base
            FROM rutas r
            JOIN agencias a ON a.id = r.agencia_id
            LEFT JOIN ruta_pueblos rp1 ON rp1.ruta_id = r.id AND rp1.pueblo_id = ?
            LEFT JOIN ruta_pueblos rp2 ON rp2.ruta_id = r.id AND rp2.pueblo_id = ?
            LEFT JOIN tarifas t ON t.ruta_id = r.id AND t.pueblo_id = rp2.pueblo_id
            WHERE r.deleted_at IS NULL AND a.deleted_at IS NULL
              AND (
                  -- Caso 1: Ambos están en ruta_pueblos en el orden correcto
                  (rp1.id IS NOT NULL AND rp2.id IS NOT NULL AND rp1.orden < rp2.orden)
                  OR
                  -- Caso 2: Origen usuario = Origen ruta AND (Destino usuario = stop O Destino usuario = Destino ruta)
                  ((? LIKE CONCAT('%', r.origen, '%') OR r.origen LIKE ?) AND (rp2.id IS NOT NULL OR ? LIKE CONCAT('%', r.destino, '%') OR r.destino LIKE ?))
                  OR
                  -- Caso 3: Origen usuario = stop AND Destino usuario = Destino ruta
                  (rp1.id IS NOT NULL AND (? LIKE CONCAT('%', r.destino, '%') OR r.destino LIKE ?))
              )
            ORDER BY t.precio_base ASC";
    
    $stmt = $pdo->prepare($sql);
    
    // Nombres limpios para comparación flexible
    $on = trim($origen_nombre);
    $dn = trim($destino_nombre);
    $con = "%" . $on . "%";
    $cdn = "%" . $dn . "%";

    $stmt->execute([
        $origen_id, $destino_id, 
        $on, $con, $dn, $cdn,
        $dn, $cdn
    ]);
    $rutas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($rutas) > 0) {
        $reply = "✅ ¡Confirmado! Aquí tienes las opciones para viajar de <b>$origen_nombre</b> hacia <b>$destino_nombre</b>:<br><br>";
        foreach ($rutas as $r) {
            $reply .= "<div class='p-3 mb-3 rounded shadow-sm' style='background: var(--card-bg); border-left: 4px solid var(--primary);'>";
            $reply .= "🚩 La ruta <b>{$r['r_orig']} ➔ {$r['r_dest']}</b> permite viajar desde <b>$origen_nombre</b> hasta <b>$destino_nombre</b>.<br>";
            
            if ($r['precio_base']) {
                $base = number_format($r['precio_base'], 0, ',', '.');
                $reply .= "💵 <b>Precio estimado:</b> $ {$base}<br>";
            } else {
                $reply .= "💵 <b>Precio:</b> Consultar en taquilla.<br>";
            }
            $reply .= "🏢 <b>Operador:</b> {$r['agencia']}<br>";
            if (!empty($r['whatsapp'])) {
                $wa = preg_replace('/\D/', '', $r['whatsapp']);
                $reply .= "<a href='https://wa.me/57$wa' target='_blank' class='btn btn-sm btn-success mt-2 rounded-pill px-3 py-1' style='background: #25D366; border: none; font-size: 0.85rem; color: white; display: inline-block; text-decoration: none;'><i class='bi bi-whatsapp me-1'></i> Contactar Taquilla</a>";
            }
            $reply .= "</div>";
        }
        $reply .= "<hr><small>¿Deseas buscar otro destino? Escribe <b>'otro'</b> para reiniciar.</small>";
        
        // Reiniciar para la siguiente búsqueda
        unset($_SESSION['chat_destino_id'], $_SESSION['chat_destino_nombre']);
        
        echo json_encode(["status" => "success", "reply" => $reply]);
    } else {
        $msg = "Lo siento, actualmente no tenemos una ruta operativa que conecte directamente <b>$origen_nombre</b> con <b>$destino_nombre</b> en ese sentido. 😔<br><br><small>Indica otro <b>pueblo o ciudad de destino</b> para iniciar una nueva búsqueda.</small>";
        
        // Reiniciar para la siguiente búsqueda
        unset($_SESSION['chat_destino_id'], $_SESSION['chat_destino_nombre']);
        
        echo json_encode(["status" => "success", "reply" => $msg]);
    }
    exit;
}

// --- FASE 1: Buscar el destino ---
try {
    $palabras_relleno = ['viajes', 'viaje', 'para', 'hay', 'donde', 'hacia', 'a', 'la', 'el', 'los', 'las', 'un', 'una', '?', '¿', 'busco', 'tienen', 'disponible', 'disponibles', 'pueblo', 'ciudad', 'municipio'];
    $partes_mensaje = explode(' ', $message);
    $palabras_clave = array_diff($partes_mensaje, $palabras_relleno);
    $termino_busqueda = trim(implode(' ', $palabras_clave));

    if (!$termino_busqueda) $termino_busqueda = str_replace(['?', '¿'], '', $message);

    $stmt = $pdo->query("SELECT id, nombre FROM pueblos WHERE deleted_at IS NULL");
    $pueblos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pueblo_encontrado = null;
    foreach ($pueblos as $p) {
        $nom = mb_strtolower($p['nombre'], 'UTF-8');
        if (strpos($nom, $termino_busqueda) !== false || strpos($message, $nom) !== false) {
            $pueblo_encontrado = $p;
            break;
        }
    }

    if (!$pueblo_encontrado) {
        echo json_encode(["status" => "success", "reply" => "Lo siento, no encuentro ese destino en nuestro sistema. ¿Podrías intentar con otro nombre? 🧐"]);
        exit;
    }

    $pid = $pueblo_encontrado['id'];
    $pnom = $pueblo_encontrado['nombre'];

    // Buscar qué rutas pasan por ese pueblo (incluyendo r.destino)
    $sql = "SELECT DISTINCT r.origen, r.destino, a.nombre as ag_name, a.whatsapp
            FROM rutas r
            LEFT JOIN ruta_pueblos rp ON rp.ruta_id = r.id AND rp.pueblo_id = ?
            JOIN agencias a ON a.id = r.agencia_id
            WHERE (rp.id IS NOT NULL OR r.destino = ? OR r.destino LIKE ?)
              AND r.deleted_at IS NULL AND a.deleted_at IS NULL
            LIMIT 5";
    
    $stmt = $pdo->prepare($sql);
    $clean_pnom = "%" . trim($pnom) . "%";
    $stmt->execute([$pid, $pnom, $clean_pnom]);
    $rutas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($rutas) === 0) {
        echo json_encode(["status" => "success", "reply" => "El destino <b>$pnom</b> existe, pero actualmente no tenemos rutas operativas que lleguen hasta allí. 😔"]);
        exit;
    }

    // Guardar en sesión
    $_SESSION['chat_destino_id'] = $pid;
    $_SESSION['chat_destino_nombre'] = $pnom;

    $reply = "✅ ¡He detectado que estas rutas llegan a <b>$pnom</b>!<br><br>";
    foreach ($rutas as $r) {
        $wa_link = '';
        if (!empty($r['whatsapp'])) {
            $wa = preg_replace('/\D/', '', $r['whatsapp']);
            $wa_link = " (<a href='https://wa.me/57$wa' target='_blank' style='color: #25D366; font-weight: bold;'>WhatsApp</a>)";
        }
        $reply .= "🚩 La ruta <b>{$r['origen']} ➔ {$r['destino']}</b> pasa por <b>$pnom</b>. <small>Operador: {$r['ag_name']}$wa_link</small><br>";
    }
    
    $reply .= "<br>🔔 <b>Para darte el precio exacto:</b> ¿Desde qué pueblo o ciudad quieres buscar salida?";

    echo json_encode(["status" => "success", "reply" => $reply]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "reply" => "Error de conexión."]);
}
?>
