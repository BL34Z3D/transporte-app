<?php
/**
 * Controlador de Configuración
 * Gestiona personalización de marca (Branding)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SESSION['usuario'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'guardar':
        csrf_verify();
        
        $clavesPermitidas = [
            'nombre_sistema', 'color_primario', 'color_acento', 
            'login_titulo', 'login_descripcion', 
            'dashboard_titulo', 'dashboard_subtitulo',
            'welcome_titulo', 'welcome_descripcion',
            'footer_copyright', 'footer_version'
        ];

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?");
            
            foreach ($clavesPermitidas as $clave) {
                if (isset($_POST[$clave])) {
                    $stmt->execute([trim($_POST[$clave]), $clave]);
                }
            }
            
            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'subir_logo':
        csrf_verify();
        
        $tipo = $_POST['tipo'] ?? 'logo_principal';
        $tiposPermitidos = ['logo_principal', 'favicon', 'imagen_login'];
        
        if (!in_array($tipo, $tiposPermitidos)) {
            echo json_encode(['success' => false, 'error' => 'Tipo de imagen no permitido']);
            exit;
        }

        if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'error' => 'Error al subir archivo']);
            exit;
        }

        $uploadDir = __DIR__ . '/../assets/imagenes/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext = pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION);
        $filename = $tipo . '.' . $ext;
        $dest = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['archivo']['tmp_name'], $dest)) {
            $rutaWeb = '../assets/imagenes/' . $filename;
            $stmt = $pdo->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?");
            $stmt->execute([$rutaWeb, $tipo]);
            
            echo json_encode(['success' => true, 'ruta' => $rutaWeb]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No se pudo mover el archivo']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Acción no válida']);
        break;
}
