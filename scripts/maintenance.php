<?php
/**
 * Script de Mantenimiento Automatizado
 * Puede ejecutarse vía Web (AutomationController) o vía CLI (Cron)
 */
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/mail_config.php';

/**
 * Envía un archivo por correo como adjunto
 */
function send_backup_email($filePath) {
    if (!file_exists($filePath)) return false;

    $to = MAIL_DESTINO;
    $subject = MAIL_ASUNTO_BACKUP . " - " . date('d/m/Y');
    $filename = basename($filePath);
    $content = file_get_contents($filePath);
    $content = chunk_split(base64_encode($content));
    
    $uid = md5(uniqid(time()));
    $header = "From: " . MAIL_REMITENTE . "\r\n";
    $header .= "MIME-Version: 1.0\r\n";
    $header .= "Content-Type: multipart/mixed; boundary=\"".$uid."\"\r\n\r\n";
    
    $message = "--".$uid."\r\n";
    $message .= "Content-type:text/plain; charset=iso-8859-1\r\n";
    $message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
    $message .= "Se adjunta el respaldo automático de la base de datos generado hoy.\r\n\r\n";
    $message .= "--".$uid."\r\n";
    $message .= "Content-Type: application/octet-stream; name=\"".$filename."\"\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n";
    $message .= "Content-Disposition: attachment; filename=\"".$filename."\"\r\n\r\n";
    $message .= $content."\r\n\r\n";
    $message .= "--".$uid."--";

    $sent = @mail($to, $subject, $message, $header);
    return $sent;
}

function ejecutarMantenimiento($pdo) {
    global $host, $user, $pass, $db;
    $results = [];

    // 1. Respaldo de Base de Datos Real (Usando mysqldump de WAMP)
    $backupDir = __DIR__ . '/../backups/';
    if (!is_dir($backupDir)) mkdir($backupDir, 0777, true);
    
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $backupPath = $backupDir . $filename;
    
    // Ruta al ejecutable de mysqldump en WAMP
    $mysqldump = 'C:\\wamp64\\bin\\mysql\\mysql9.1.0\\bin\\mysqldump.exe';
    
    // Construir comando (manejar password vacío)
    $passPart = empty($pass) ? "" : "--password=$pass";
    $command = "\"$mysqldump\" --user=$user $passPart --host=$host $db > \"$backupPath\" 2>&1";
    
    exec($command, $output, $return_var);
    
    if ($return_var === 0 && file_exists($backupPath)) {
        $sent = send_backup_email($backupPath);
        $results['backup'] = "Respaldo '$filename' generado y " . ($sent ? "enviado por correo." : "guardado localmente.");
        $results['backup_file'] = $filename;
    } else {
        $errorMsg = implode("\n", $output);
        $results['backup'] = "Error al generar respaldo: " . $errorMsg;
    }

    // 2. Archivado de Auditoría Antigua (> 6 meses)
    try {
        // Asegurar que existe la tabla de histórico
        $pdo->exec("CREATE TABLE IF NOT EXISTS auditoria_history LIKE auditoria");
        
        $stmtMove = $pdo->prepare("INSERT INTO auditoria_history 
                                   SELECT * FROM auditoria 
                                   WHERE fecha < DATE_SUB(NOW(), INTERVAL 6 MONTH)");
        $stmtMove->execute();
        $count = $stmtMove->rowCount();

        if ($count > 0) {
            $pdo->exec("DELETE FROM auditoria WHERE fecha < DATE_SUB(NOW(), INTERVAL 6 MONTH)");
            $results['audit_cleanup'] = "Se han archivado $count registros de auditoría antiguos.";
        } else {
            $results['audit_cleanup'] = "No se encontraron registros de auditoría para archivar.";
        }
    } catch (Exception $e) {
        $results['audit_cleanup'] = "Error en limpieza: " . $e->getMessage();
    }

    return $results;
}

// Si se ejecuta desde CLI
if (php_sapi_name() === 'cli') {
    $res = ejecutarMantenimiento($pdo);
    echo "MANTENIMIENTO COMPLETADO:\n";
    print_r($res);
}
