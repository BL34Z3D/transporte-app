<?php
session_start();
require_once '../config/conexion.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGT - Recuperar contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="icon" type="image/x-icon" href="../imagenes/tickets_25323.ico" />
    <script>
        const savedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    <script src="../assets/js/theme.js" defer></script>
</head>
<body class="d-flex align-items-center justify-content-center position-relative auth-bg" style="min-height: 100vh;">
    <button class="btn btn-link text-white position-absolute top-0 end-0 m-3" id="btnThemeToggle" onclick="toggleTheme()" style="text-decoration: none; z-index: 10" title="Alternar tema">
        <i class="bi bi-moon-fill fs-4" id="themeIcon"></i>
    </button>
    <div class="card shadow-lg" style="width: 400px; border: none; border-radius: 16px;">
        <div class="card-body p-5">
            <div class="text-center mb-4">
                <div class="mb-3" style="font-size: 3rem; color: var(--accent);">
                    <i class="bi bi-key"></i>
                </div>
                <h3 class="fw-bold" style="color: var(--primary);">Recuperar contraseña</h3>
                <p class="text-muted">Ingresa tu usuario y una nueva contraseña.</p>
            </div>

            <!-- Las alertas ahora se manejan con SweetAlert2 al final del archivo -->

            <form action="../controllers/AuthController.php" method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                <div class="mb-3">
                    <label class="form-label fw-medium">Usuario</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="usuario" class="form-control" placeholder="Tu usuario" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Nueva contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="new_password" class="form-control" placeholder="Nueva contraseña" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-medium">Confirmar nueva contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirma tu contraseña" required>
                    </div>
                </div>

                <button type="submit" class="btn w-100 py-2 fw-medium" style="background-color: var(--primary); color: white; border-radius: 8px;">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer contraseña
                </button>
            </form>

            <p class="text-center text-muted mt-3" style="font-size: 0.8rem;">
                Volver a <a href="login.php">Iniciar sesión</a>
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($error): ?>
            Swal.fire({ title: "¡Uy, algo falló!", text: <?= json_encode($error) ?>, icon: "error", draggable: true });
            <?php endif; ?>

            <?php if ($success): ?>
            Swal.fire({ title: "¡Excelente!", text: <?= json_encode($success) ?>, icon: "success", draggable: true });
            <?php endif; ?>
        });
    </script>
</body>
</html>
