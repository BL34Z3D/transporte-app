<?php
$host    = 'localhost';
$db      = 'transporte_tarifas';
$user    = 'root';
$pass    = ''; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

/**
 * Genera un token CSRF si no existe
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida el token CSRF recibido
 * SOPORTA: $_POST['csrf_token'] o Header X-CSRF-TOKEN
 */
function csrf_verify() {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        echo json_encode(['error' => 'Token CSRF inválido. Recarga la página.']);
        exit;
    }
}

/**
 * Registra una acción en la bitácora
 */
function audit_log($accion, $tabla, $registro_id = null, $anterior = null, $nuevo = null) {
    global $pdo;
    $usuario_id = $_SESSION['user_id'] ?? null;
    $stmt = $pdo->prepare("INSERT INTO auditoria (usuario_id, accion, tabla, registro_id, valor_anterior, valor_nuevo) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $usuario_id, 
        $accion, 
        $tabla, 
        $registro_id, 
        is_array($anterior) ? json_encode($anterior) : $anterior, 
        is_array($nuevo) ? json_encode($nuevo) : $nuevo
    ]);
}

/**
 * Agrega una notificación para un usuario
 */
function add_notification($usuario_id, $mensaje, $tipo = 'info') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO notificaciones (usuario_id, mensaje, tipo) VALUES (?, ?, ?)");
    $stmt->execute([$usuario_id, $mensaje, $tipo]);
}
/**
 * Obtiene un valor de configuración desde la BD
 */
function get_config($clave, $default = '') {
    global $pdo;
    static $config_cache = [];
    
    if (isset($config_cache[$clave])) return $config_cache[$clave];
    
    try {
        $stmt = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = ?");
        $stmt->execute([$clave]);
        $val = $stmt->fetchColumn();
        
        if ($val === false || (trim($val) === '' && $default !== '')) {
            $config_cache[$clave] = $default;
        } else {
            $config_cache[$clave] = $val;
        }
        return $config_cache[$clave];
    } catch (Exception $e) {
        return $default;
    }
}
