<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Aislamiento total para el usuario admin: siempre a configuración
if (isset($_SESSION['usuario']) && $_SESSION['usuario'] === 'admin' && basename($_SERVER['PHP_SELF']) !== 'configuracion.php') {
    header('Location: configuracion.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= get_config('nombre_sistema', 'SGTT') ?> - Sistema de Gestión de Tarifas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="icon" type="image/x-icon" href="<?= get_config('favicon', '../imagenes/tickets_25323.ico') ?>" />
    <script>
        const savedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="../assets/js/theme.js" defer></script>
    <style>
        :root {
            --sidebar-width: 280px;
            --primary: <?= get_config('color_primario', '#3b82f6') ?>;
            --primary-hover: <?= get_config('color_acento', '#1d4ed8') ?>;
        }
        .offcanvas {
            width: var(--sidebar-width) !important;
            border-right: none !important;
            box-shadow: 10px 0 30px rgba(0,0,0,0.1);
        }
        .offcanvas-body {
            padding: 0 !important;
            display: flex;
            flex-direction: column;
        }
        .nav-link-custom {
            padding: 12px 25px;
            display: flex;
            align-items: center;
            color: var(--text);
            text-decoration: none;
            transition: all 0.3s ease;
            gap: 15px;
            font-weight: 500;
            border-left: 4px solid transparent;
        }
        .nav-link-custom:hover, .nav-link-custom.active {
            background: rgba(var(--primary-rgb), 0.1);
            color: var(--primary);
            border-left-color: var(--primary);
        }
        .nav-link-custom i {
            font-size: 1.25rem;
            opacity: 0.7;
        }
        .sidebar-footer {
            margin-top: auto;
            border-top: 1px solid rgba(0,0,0,0.05);
            padding: 20px;
        }
        [data-bs-theme="dark"] .nav-link-custom { color: rgba(255,255,255,0.8); }
        [data-bs-theme="dark"] .nav-link-custom:hover { background: rgba(255,255,255,0.05); color: #fff; }
        [data-bs-theme="dark"] .sidebar-footer { border-top-color: rgba(255,255,255,0.05); }

        /* Estilo del botón de menú centralizado */
        .btn-menu-toggle {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            background: rgba(255,255,255,0.1) !important;
            border: none;
            color: rgba(255,255,255,0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-menu-toggle:hover {
            background: rgba(255,255,255,0.2) !important;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-logout:hover {
            background: rgba(239, 68, 68, 0.2) !important;
            color: #ff6b6b !important;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: var(--primary); height: 110px;">
        <div class="container-fluid">
            <div class="d-flex align-items-center">
                <?php if (basename($_SERVER['PHP_SELF']) !== 'welcome.php' && $_SESSION['usuario'] !== 'admin'): ?>
                    <button class="btn-menu-toggle me-3" type="button" onclick="window.history.back()" title="Volver">
                        <i class="bi bi-arrow-left fs-2"></i>
                    </button>
                <?php endif; ?>
                <button class="btn-menu-toggle me-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMain">
                    <i class="bi bi-list fs-2"></i>
                </button>
                <a class="navbar-brand fw-bold d-flex align-items-center m-0" href="welcome.php">
                    <div class="rounded-circle d-flex justify-content-center align-items-center me-3 shadow-sm" style="width: 90px; height: 90px; background-color: #ffffff !important; padding: 10px;">
                        <img src="<?= get_config('logo_principal', '../imagenes/torcoroma.png') ?>" alt="Logo" class="img-fluid" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                    </div>
                    <span class="fs-2 d-none d-sm-inline"><?= get_config('nombre_sistema', 'SGT Tarifas') ?></span>
                </a>

                <?php 
                $current_page = basename($_SERVER['PHP_SELF']);
                if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && $current_page === 'dashboard.php'): 
                ?>
                <div class="d-none d-lg-flex ms-4 gap-2 border-start ps-4 border-white border-opacity-10" style="height: 35px; align-items: center;">
                    <button class="btn btn-sm btn-outline-light rounded-pill px-3 border-opacity-50 hover-glow" onclick="abrirAjusteMasivo()" title="Ajuste Masivo de Precios" style="font-size: 0.75rem;">
                        <i class="bi bi-graph-up-arrow me-1"></i> <span class="fw-bold">PRECIOS</span>
                    </button>
                    <button class="btn btn-sm btn-outline-light rounded-pill px-3 border-opacity-50 hover-glow" onclick="ejecutarRespaldo()" title="Generar Backup y Enviar" style="font-size: 0.75rem;">
                        <i class="bi bi-database-check me-1"></i> <span class="fw-bold">BACKUP</span>
                    </button>
                    <button class="btn btn-sm btn-outline-light rounded-pill px-3 border-opacity-50 hover-glow" onclick="generarReporteGlobal()" title="Reportes" style="font-size: 0.75rem;">
                        <i class="bi bi-file-earmark-pdf me-1"></i> <span class="fw-bold">REPORTES</span>
                    </button>
                </div>
                <style>
                    .hover-glow { transition: all 0.3s ease; border: 1px solid rgba(255,255,255,0.2) !important; color: white !important; }
                    .hover-glow:hover, .hover-glow:focus, .hover-glow:active {
                        box-shadow: 0 0 20px rgba(255,255,255,0.2);
                        background: rgba(255,255,255,0.15) !important;
                        color: #ffffff !important;
                        transform: translateY(-1px);
                    }
                </style>
                <?php endif; ?>
            </div>
            
            <div class="d-flex align-items-center gap-2">
                <!-- Indicador de Usuario -->
                <div class="d-none d-md-flex align-items-center bg-white bg-opacity-10 px-3 py-2 rounded-pill me-2 border border-white border-opacity-10">
                    <i class="bi bi-person-circle me-2 fs-5 text-white-50"></i>
                    <span class="text-white fw-bold" style="letter-spacing: 0.5px;"><?= htmlspecialchars($_SESSION['usuario']) ?></span>
                </div>
                
                <!-- Notificaciones -->
                <div class="dropdown me-1">
                    <button class="btn-menu-toggle shadow-sm position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="btnNotifications">
                        <i class="bi bi-bell-fill fs-5 text-white-50"></i>
                        <?php
                        $stmt_notif = $pdo->prepare("SELECT COUNT(*) FROM notificaciones WHERE usuario_id = ? AND leida = FALSE AND mensaje LIKE '%Respaldo%'");
                        $stmt_notif->execute([$_SESSION['user_id']]);
                        $unread_count = $stmt_notif->fetchColumn();
                        if ($unread_count > 0):
                        ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="font-size: 0.65rem; margin-top: 5px; margin-left: -5px;">
                            <?= $unread_count ?>
                        </span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 py-0 overflow-hidden mt-3 animate__animated animate__fadeIn" style="width: 320px; border-radius: 15px; background: rgba(15, 23, 42, 0.98); backdrop-filter: blur(15px); border: 1px solid rgba(255,255,255,0.1) !important;">
                        <li class="bg-primary text-white p-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold"><i class="bi bi-bell me-2"></i>Notificaciones</span>
                            <span class="badge bg-white text-primary rounded-pill"><?= $unread_count ?> nuevas</span>
                        </li>
                        <div class="list-group list-group-flush overflow-auto border-0" style="max-height: 350px; background: transparent;">
                            <?php
                            $stmt_list = $pdo->prepare("SELECT * FROM notificaciones WHERE usuario_id = ? AND mensaje LIKE '%Respaldo%' ORDER BY fecha DESC LIMIT 5");
                            $stmt_list->execute([$_SESSION['user_id']]);
                            $notifs = $stmt_list->fetchAll();
                            
                            if (empty($notifs)):
                            ?>
                            <div class="p-4 text-center text-white-50">
                                <i class="bi bi-bell-slash fs-2 opacity-25 d-block mb-2"></i>
                                <small>No hay notificaciones de respaldo</small>
                            </div>
                            <?php else: foreach ($notifs as $n): ?>
                            <a href="#" class="list-group-item list-group-item-action p-3 border-0 border-bottom border-white-10 <?= $n['leida'] ? '' : 'bg-primary bg-opacity-10' ?>" style="background: transparent;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="fw-bold text-<?= $n['tipo'] == 'success' ? 'success' : ($n['tipo'] == 'info' ? 'info' : 'warning') ?> small text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                                        ● <?= $n['tipo'] ?>
                                    </span>
                                    <small class="text-white-50" style="font-size: 0.65rem;"><?= date('H:i', strtotime($n['fecha'])) ?></small>
                                </div>
                                <p class="mb-0 small text-white opacity-90 fw-light" style="line-height: 1.4;"><?= htmlspecialchars($n['mensaje']) ?></p>
                            </a>
                            <?php endforeach; endif; ?>
                        </div>
                        <li class="p-2 text-center" style="background: rgba(255,255,255,0.03);">
                             <a href="javascript:void(0)" onclick="marcarTodasLeidas()" class="text-primary small fw-bold text-decoration-none dropdown-item bg-transparent py-2">
                                <i class="bi bi-check-all me-1"></i> Marcar todas como leídas
                             </a>
                        </li>
                    </ul>
                </div>

                <!-- Botón Tema -->
                <button class="btn-menu-toggle shadow-sm" onclick="toggleTheme()" title="Alternar tema">
                    <i class="bi bi-moon-fill fs-5" id="themeIcon"></i>
                </button>

                <!-- Botón Salir -->
                <button class="btn-menu-toggle btn-logout shadow-sm text-white" onclick="confirmarSalida()" title="Cerrar Sesión">
                    <i class="bi bi-box-arrow-right fs-5"></i>
                </button>
            </div>
        </div>
    </nav>

    <!-- Sidebar Offcanvas -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarMain" aria-labelledby="sidebarMainLabel">
        <div class="offcanvas-header py-4 px-4 bg-primary text-white">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-white d-flex justify-content-center align-items-center me-3 shadow-sm" style="width: 50px; height: 50px; padding: 5px;">
                    <img src="<?= get_config('logo_principal', '../imagenes/torcoroma.png') ?>" alt="Logo" class="img-fluid">
                </div>
                <div>
                    <h5 class="offcanvas-title fw-bold mb-0" id="sidebarMainLabel">Menú Principal</h5>
                    <small class="opacity-75"><?= get_config('nombre_sistema', 'SGT') ?></small>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body py-4">
            <div class="px-4 mb-4">
                <label class="text-uppercase small fw-bold text-muted opacity-50 mb-3" style="letter-spacing: 1px;">Navegación</label>
                <div class="d-flex flex-column gap-1">
                    <?php if ($_SESSION['usuario'] !== 'admin'): ?>
                    <a href="welcome.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'welcome.php' ? 'active' : '' ?>">
                        <i class="bi bi-house-door"></i> Inicio
                    </a>
                    <a href="dashboard.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                        <i class="bi bi-speedometer2"></i> Panel de Control
                    </a>
                    <?php endif; ?>

                    <?php if ($_SESSION['usuario'] === 'admin'): ?>
                    <a href="configuracion.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'configuracion.php' ? 'active' : '' ?>">
                        <i class="bi bi-palette"></i> Personalizar Marca
                    </a>
                    <?php endif; ?>

                    <?php if ($_SESSION['usuario'] !== 'admin'): ?>
                    <a href="agencias.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'agencias.php' ? 'active' : '' ?>">
                        <i class="bi bi-building"></i> Agencias
                    </a>
                    <a href="rutas.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'rutas.php' ? 'active' : '' ?>">
                        <i class="bi bi-signpost-2"></i> Rutas
                    </a>
                    <a href="pueblos.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'pueblos.php' ? 'active' : '' ?>">
                        <i class="bi bi-geo-alt"></i> Pueblos / Ciudades
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && $_SESSION['usuario'] !== 'admin'): ?>
            <div class="px-4 mb-4">
                <label class="text-uppercase small fw-bold text-muted opacity-50 mb-3" style="letter-spacing: 1px;">Administración</label>
                <div class="d-flex flex-column gap-1">
                    <a href="users.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
                        <i class="bi bi-people"></i> Usuarios
                    </a>
                    <a href="trash.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'trash.php' ? 'active' : '' ?>">
                        <i class="bi bi-trash-fill"></i> Papelera
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <div class="px-4 mb-4 mt-auto">
                <label class="text-uppercase small fw-bold text-muted opacity-50 mb-3" style="letter-spacing: 1px;">Cuenta</label>
                <div class="d-flex flex-column gap-1">
                    <a href="profile.php" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>">
                        <i class="bi bi-person-gear"></i> Mi Perfil
                    </a>
                    <a href="javascript:void(0)" onclick="confirmarSalida()" class="nav-link-custom text-danger">
                        <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                    </a>
                </div>
            </div>

            <div class="sidebar-footer">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex justify-content-center align-items-center me-3" style="width: 45px; height: 45px;">
                        <i class="bi bi-person text-primary fs-4"></i>
                    </div>
                    <div class="overflow-hidden">
                        <p class="mb-0 fw-bold text-truncate" title="<?= htmlspecialchars($_SESSION['usuario']) ?>"><?= htmlspecialchars($_SESSION['usuario']) ?></p>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;"><?= $_SESSION['role'] ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmación de logout manejada con SweetAlert2 en app.js -->
