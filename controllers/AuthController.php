<?php
/**
 * Controlador de Autenticación
 * Maneja login y logout con sesiones PHP
 */
session_start();
require_once __DIR__ . '/../config/conexion.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        $usuario  = trim($_POST['usuario'] ?? '');
        $password = trim($_POST['password'] ?? '');

        // Nota: El login usualmente lleva CSRF si la sesión ya existe. 
        // Si no, csrf_token() lo crea en la vista y aquí se valida.
        csrf_verify();

        if (empty($usuario) || empty($password)) {
            $_SESSION['error'] = 'Todos los campos son obligatorios.';
            header('Location: ../views/login.php');
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, usuario, password, role FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['usuario'] = $user['usuario'];
            $_SESSION['role']    = $user['role'] ?? 'user';
            $_SESSION['success'] = 'Ingreso exitoso.';
            audit_log('login_exitoso', 'usuarios', $user['id']);
            
            // Redirigir de vuelta al login con un flag de éxito para mostrar la animación
            header('Location: ../views/login.php?login_success=1');
        } else {
            audit_log('login_fallido', 'usuarios', null, null, "Usuario intentado: $usuario");
            $_SESSION['error'] = 'Ingreso denegado. Verifica tus credenciales.';
            header('Location: ../views/login.php');
        }
        exit;

    case 'register':
        if (isset($_SESSION['user_id'])) {
            header('Location: ../views/welcome.php');
            exit;
        }
        csrf_verify();

        $usuario = trim($_POST['usuario'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm = trim($_POST['confirm_password'] ?? '');

        if (empty($usuario) || empty($password) || empty($confirm)) {
            $_SESSION['error'] = 'Todos los campos son obligatorios.';
            header('Location: ../views/register.php');
            exit;
        }

        if ($password !== $confirm) {
            $_SESSION['error'] = 'Las contraseñas no coinciden.';
            header('Location: ../views/register.php');
            exit;
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = 'El usuario ya existe.';
            header('Location: ../views/register.php');
            exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, role) VALUES (?, ?, 'user')");
        $stmt->execute([$usuario, $hash]);

        audit_log('registro_usuario', 'usuarios', $pdo->lastInsertId(), null, $usuario);
        $_SESSION['success'] = 'Cuenta creada. Ahora puedes iniciar sesión.';
        header('Location: ../views/login.php');
        exit;

    case 'reset_password':
        if (isset($_SESSION['user_id'])) {
            header('Location: ../views/welcome.php');
            exit;
        }
        csrf_verify();

        $usuario = trim($_POST['usuario'] ?? '');
        $new = trim($_POST['new_password'] ?? '');
        $confirm = trim($_POST['confirm_password'] ?? '');

        if (empty($usuario) || empty($new) || empty($confirm)) {
            $_SESSION['error'] = 'Todos los campos son obligatorios.';
            header('Location: ../views/forgot_password.php');
            exit;
        }

        if ($new !== $confirm) {
            $_SESSION['error'] = 'Las contraseñas no coinciden.';
            header('Location: ../views/forgot_password.php');
            exit;
        }

        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();

        if (!$user) {
            $_SESSION['error'] = 'Usuario no encontrado.';
            header('Location: ../views/forgot_password.php');
            exit;
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $user['id']]);

        audit_log('recuperar_password', 'usuarios', $user['id']);
        $_SESSION['success'] = 'Contraseña actualizada. Ahora puedes iniciar sesión.';
        header('Location: ../views/login.php');
        exit;

    case 'update_profile':
        if (!isset($_SESSION['user_id'])) {
            header('Location: ../views/login.php');
            exit;
        }
        csrf_verify();

        $newUsuario = trim($_POST['usuario'] ?? '');
        $current     = trim($_POST['current_password'] ?? '');
        $newPass     = trim($_POST['new_password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        if (empty($newUsuario) || empty($current)) {
            $_SESSION['error'] = 'El nombre de usuario y la contraseña actual son obligatorios.';
            header('Location: ../views/profile.php');
            exit;
        }

        // 1. Verificar contraseña actual
        $stmt = $pdo->prepare("SELECT usuario, password FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($current, $user['password'])) {
            $_SESSION['error'] = 'Contraseña actual incorrecta.';
            header('Location: ../views/profile.php');
            exit;
        }

        try {
            $pdo->beginTransaction();

            // 2. Si el usuario cambió, verificar disponibilidad
            if ($newUsuario !== $user['usuario']) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ? AND id != ?");
                $stmt->execute([$newUsuario, $_SESSION['user_id']]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('El nombre de usuario ya está en uso.');
                }
                
                $stmt = $pdo->prepare("UPDATE usuarios SET usuario = ? WHERE id = ?");
                $stmt->execute([$newUsuario, $_SESSION['user_id']]);
                $_SESSION['usuario'] = $newUsuario;
            }

            // 3. Si hay nueva contraseña, actualizarla
            if (!empty($newPass)) {
                if ($newPass !== $confirmPass) {
                    throw new Exception('Las nuevas contraseñas no coinciden.');
                }
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                $stmt->execute([$newHash, $_SESSION['user_id']]);
            }

            $pdo->commit();
            audit_log('perfil_actualizado', 'usuarios', $_SESSION['user_id']);
            $_SESSION['success'] = 'Perfil actualizado correctamente.';
            header('Location: ../views/profile.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = $e->getMessage();
            header('Location: ../views/profile.php');
        }
        exit;

    case 'change_password':

    case 'logout':
        audit_log('logout', 'usuarios', $_SESSION['user_id']);
        session_destroy();
        header('Location: ../views/login.php');
        exit;

    default:
        header('Location: ../views/login.php');
        exit;
}
