<?php
session_start();
require_once '../config/conexion.php';

if (isset($_SESSION['user_id']) && !isset($_GET['login_success'])) {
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
    <title><?= get_config('nombre_sistema', 'SGT') ?> - Iniciar Sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="icon" type="image/x-icon" href="<?= get_config('favicon', '../imagenes/tickets_25323.ico') ?>" />
    <script>
        const savedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    <script src="../assets/js/theme.js" defer></script>
</head>
<body style="min-height: 100vh; font-family: 'Inter', sans-serif; margin: 0; padding: 0;">
    <div class="row w-100 g-0 m-0 p-0" style="min-height: 100vh;">
        
        <!-- Left Side: Brand Panel (Only visible on large screens) -->
        <div class="col-lg-5 col-xl-6 d-none d-lg-flex flex-column justify-content-center align-items-center position-relative" style="background: linear-gradient(135deg, #0f172a 0%, var(--primary) 100%); overflow: hidden;">
            <div class="position-absolute rounded-circle" style="width: 500px; height: 500px; background: rgba(255,255,255,0.03); top: -100px; left: -100px;"></div>
            <div class="position-absolute rounded-circle" style="width: 400px; height: 400px; background: rgba(255,255,255,0.02); bottom: -50px; right: -50px;"></div>

            <div class="text-center z-1 text-white px-5" style="max-width: 85%;">
                <div class="mb-5 p-4 rounded-circle d-inline-block shadow-lg" style="width: 200px; height: 200px; display: flex !important; justify-content: center; align-items: center; background-color: #ffffff !important;">
                    <img src="<?= get_config('logo_principal') ?>" alt="Logo" class="img-fluid" style="max-height: 120px; object-fit: contain;">
                </div>
                <h1 class="fw-bold display-5 mb-3" style="letter-spacing: -1px; text-shadow: 0 4px 10px rgba(0,0,0,0.3);"><?= get_config('login_titulo') ?></h1>
                <p class="lead text-white-50 mt-3" style="font-size: 1.15rem; line-height: 1.6;"><?= get_config('login_descripcion') ?></p>
            </div>
        </div>

        <!-- Right Side: Login Form -->
        <div class="col-12 col-lg-7 col-xl-6 d-flex flex-column justify-content-center align-items-center bg-body position-relative py-5">
            <!-- Theme Toggle -->
            <button class="btn border shadow-sm position-absolute top-0 end-0 m-4" id="btnThemeToggle" onclick="toggleTheme()" style="text-decoration: none; z-index: 10; border-radius: 50%; width: 45px; height: 45px; background-color: var(--card-bg); color: var(--text);" title="Alternar tema">
                <i class="bi bi-moon-fill fs-6" id="themeIcon"></i>
            </button>
            
            <div style="width: 100%; max-width: 420px;" class="px-4">
                
                <!-- Logo para móviles -->
                <div class="text-start mb-5 d-lg-none">
                    <div class="d-inline-block rounded-4 px-4 py-2 mb-3 shadow-sm border" style="background-color: #ffffff !important;">
                        <img src="<?= get_config('logo_principal', '../imagenes/torcoroma.png') ?>" alt="Logo" class="img-fluid border-0" style="max-height: 75px; object-fit: contain;">
                    </div>
                    <h3 class="fw-bold text-primary mb-0" style="letter-spacing: -0.5px;">Panel <?= get_config('nombre_sistema', 'SGT') ?></h3>
                </div>

                <div class="mb-5 text-start">
                    <h2 class="fw-bold mb-2" style="color: var(--text); letter-spacing: -1px;">¡Hola, bienvenido!</h2>
                    <p class="text-muted" style="font-size: 1rem;">Ingresa tus credenciales seguras para acceder.</p>
                </div>

                <!-- Las alertas ahora se manejan con SweetAlert2 al final del archivo -->

                <form action="../controllers/AuthController.php" method="POST" id="loginForm">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing: 0.5px;"><i class="bi bi-person me-2"></i>Usuario</label>
                        <div class="input-group input-group-lg shadow-sm" style="border-radius: 12px; overflow: hidden; border: 1px solid rgba(0,0,0,0.08);">
                            <span class="input-group-text bg-transparent border-0 text-muted ps-4 pe-2"><i class="bi bi-person-fill"></i></span>
                            <input type="text" name="usuario" class="form-control border-0 ps-2 shadow-none" placeholder="Ej. administrador" required autofocus style="font-size: 1rem; background: transparent !important;">
                        </div>
                    </div>

                    <div class="mb-5">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold text-muted small text-uppercase mb-0" style="letter-spacing: 0.5px;"><i class="bi bi-shield-lock me-2"></i>Contraseña</label>
                            <a href="forgot_password.php" class="small text-decoration-none fw-medium" style="color: var(--accent); transition: color 0.2s;">¿La olvidaste?</a>
                        </div>
                        <div class="input-group input-group-lg shadow-sm" style="border-radius: 12px; overflow: hidden; border: 1px solid rgba(0,0,0,0.08);">
                            <span class="input-group-text bg-transparent border-0 text-muted ps-4 pe-2"><i class="bi bi-key-fill"></i></span>
                            <input type="password" name="password" class="form-control border-0 ps-2 shadow-none" placeholder="••••••••" required style="font-size: 1rem; background: transparent !important;">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-lg w-100 fw-bold shadow-sm d-flex justify-content-center align-items-center gap-2" style="background-color: var(--primary); color: white; border-radius: 12px; padding: 15px; font-size: 1.05rem; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                        Ingresar de forma segura <i class="bi bi-arrow-right-circle-fill fs-5 ms-1"></i>
                    </button>
                    
                </form>

                <div class="text-start mt-5 pt-3">
                    <p class="text-muted small mb-0 fw-medium">&copy; <?= date('Y') ?> <?= get_config('nombre_sistema', 'Transportes Torcoroma') ?></p>
                    <p class="text-muted small opacity-50">Tecnología <?= get_config('nombre_sistema', 'SGT') ?> v2.0</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animación de carga para el login
            const form = document.getElementById('loginForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault(); 
                    Swal.fire({
                        title: 'Iniciando sesión...',
                        html: 'Verificando credenciales, por favor espere',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                    setTimeout(() => { form.submit(); }, 800);
                });
            }

            // Manejar animación de éxito post-login
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('login_success')) {
                Swal.fire({
                    title: "¡Ingreso exitoso!",
                    text: "Identidad verificada correctamente.",
                    icon: "success",
                    timer: 1000,
                    showConfirmButton: false,
                    timerProgressBar: true,
                    allowOutsideClick: false
                }).then(() => {
                    window.location.href = 'welcome.php';
                });
            }
            <?php if ($error): ?>
            Swal.fire({
                title: "¡Uy, algo falló!",
                text: <?= json_encode($error) ?>,
                icon: "error",
                draggable: true
            });
            <?php endif; ?>

            <?php if ($success): ?>
            Swal.fire({
                title: "¡Excelente!",
                text: <?= json_encode($success) ?>,
                icon: "success",
                draggable: true
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
