<?php
/**
 * Vista de Configuración de Branding - Versión Extendida
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SESSION['usuario'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = "Personalización de Marca";
require_once 'layout/header.php';
?>

<div class="container-fluid px-4 py-5" style="max-width: 1400px; margin: 0 auto;">
    <!-- Header de la sección -->
    <div class="d-flex align-items-center mb-5 animate__animated animate__fadeIn">
        <div class="bg-primary bg-opacity-10 p-3 rounded-4 me-4">
            <i class="bi bi-palette-fill text-primary fs-1"></i>
        </div>
        <div>
            <h1 class="fw-bold mb-1" style="letter-spacing: -1px;">Control Visual Total</h1>
            <p class="text-muted mb-0">Modifica cada texto, imagen y color del sistema para adaptarlo a cualquier agencia.</p>
        </div>
    </div>

    <form id="form-branding-completo" class="row g-4">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <!-- COLUMNA IZQUIERDA: Textos y Colores -->
        <div class="col-lg-8">
            <!-- Sección: Identidad Básica -->
            <div class="card shadow-sm border-0 rounded-4 mb-4 animate__animated animate__fadeInLeft">
                <div class="card-body p-4 p-xl-5">
                    <h5 class="fw-bold mb-4 text-primary d-flex align-items-center">
                        <span class="bg-primary bg-opacity-10 p-2 rounded-3 me-3"><i class="bi bi-fonts"></i></span>
                        Identidad Básica y Colores
                    </h5>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold text-muted small text-uppercase">Nombre del Sistema</label>
                        <input type="text" class="form-control form-control-lg border-0 rounded-3 shadow-sm" name="nombre_sistema" value="<?= get_config('nombre_sistema') ?>" style="background: var(--bg); color: var(--text);">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Color Primario</label>
                            <div class="input-group">
                                <input type="color" class="form-control form-control-lg border-0 bg-transparent rounded-start-3 p-1" name="color_primario" id="color_primario" value="<?= get_config('color_primario', '#3b82f6') ?>" style="height: 50px;">
                                <input type="text" class="form-control form-control-lg border-0 rounded-end-3" id="color_primario_hex" value="<?= get_config('color_primario', '#3b82f6') ?>" readonly style="background: var(--bg);">
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Color de Acento</label>
                            <div class="input-group">
                                <input type="color" class="form-control form-control-lg border-0 bg-transparent rounded-start-3 p-1" name="color_acento" id="color_acento" value="<?= get_config('color_acento', '#1d4ed8') ?>" style="height: 50px;">
                                <input type="text" class="form-control form-control-lg border-0 rounded-end-3" id="color_acento_hex" value="<?= get_config('color_acento', '#1d4ed8') ?>" readonly style="background: var(--bg);">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sección: Textos de Pantallas -->
            <div class="card shadow-sm border-0 rounded-4 animate__animated animate__fadeInLeft" style="animation-delay: 0.1s;">
                <div class="card-body p-4 p-xl-5">
                    <h5 class="fw-bold mb-4 text-primary d-flex align-items-center">
                        <span class="bg-primary bg-opacity-10 p-2 rounded-3 me-3"><i class="bi bi-textarea-t"></i></span>
                        Textos de las Pantallas
                    </h5>

                    <!-- Login -->
                    <div class="row mb-4 p-4 rounded-4" style="background: var(--bg);">
                        <div class="col-12 mb-3"><span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill">PANTALLA DE LOGIN</span></div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small">Título Principal</label>
                            <input type="text" class="form-control border-0 shadow-sm" name="login_titulo" value="<?= get_config('login_titulo') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small">Descripción / Eslogan</label>
                            <textarea class="form-control border-0 shadow-sm" name="login_descripcion" rows="2"><?= get_config('login_descripcion') ?></textarea>
                        </div>
                    </div>

                    <!-- Welcome -->
                    <div class="row mb-4 p-4 rounded-4" style="background: var(--bg);">
                        <div class="col-12 mb-3"><span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill">PANTALLA DE BIENVENIDA</span></div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small">Título de Bienvenida</label>
                            <input type="text" class="form-control border-0 shadow-sm" name="welcome_titulo" value="<?= get_config('welcome_titulo') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small">Subtítulo Informativo</label>
                            <input type="text" class="form-control border-0 shadow-sm" name="welcome_descripcion" value="<?= get_config('welcome_descripcion') ?>">
                        </div>
                    </div>

                    <!-- Dashboard -->
                    <div class="row mb-4 p-4 rounded-4" style="background: var(--bg);">
                        <div class="col-12 mb-3"><span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2 rounded-pill">PANEL DE CONTROL (DASHBOARD)</span></div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small">Título del Panel</label>
                            <input type="text" class="form-control border-0 shadow-sm" name="dashboard_titulo" value="<?= get_config('dashboard_titulo') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small">Subtítulo Estratégico</label>
                            <input type="text" class="form-control border-0 shadow-sm" name="dashboard_subtitulo" value="<?= get_config('dashboard_subtitulo') ?>">
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="row p-4 rounded-4" style="background: var(--bg);">
                        <div class="col-12 mb-3"><span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2 rounded-pill">PIE DE PÁGINA / FOOTER</span></div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small">Copyright / Empresa</label>
                            <input type="text" class="form-control border-0 shadow-sm" name="footer_copyright" value="<?= get_config('footer_copyright') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted small">Versión / Etiqueta</label>
                            <input type="text" class="form-control border-0 shadow-sm" name="footer_version" value="<?= get_config('footer_version') ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: Imágenes -->
        <div class="col-lg-4">
            <!-- Logo Principal -->
            <div class="card shadow-sm border-0 rounded-4 mb-4 animate__animated animate__fadeInRight">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4 text-primary d-flex align-items-center">
                        <span class="bg-primary bg-opacity-10 p-2 rounded-3 me-3"><i class="bi bi-image"></i></span>
                        Logo Principal
                    </h5>
                    <div class="text-center mb-4 p-4 rounded-4 border border-dashed d-flex align-items-center justify-content-center position-relative" style="min-height: 180px; background: var(--bg);">
                        <img id="preview-logo_principal" src="<?= get_config('logo_principal') ?>" class="img-fluid" style="max-height: 100px; object-fit: contain;">
                        <div id="loader-logo_principal" class="position-absolute top-0 start-0 w-100 h-100 bg-white bg-opacity-75 d-none justify-content-center align-items-center">
                            <div class="spinner-border text-primary"></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-primary w-100 fw-bold rounded-pill mb-2" onclick="triggerUpload('logo_principal')">
                        <i class="bi bi-upload me-2"></i> Cambiar Logo
                    </button>
                    <input type="file" id="input-logo_principal" class="d-none" accept="image/*" onchange="subirImagen(this, 'logo_principal')">
                    <p class="text-center x-small text-muted mb-0">Formato PNG transparente recomendado.</p>
                </div>
            </div>


            <!-- Favicon -->
            <div class="card shadow-sm border-0 rounded-4 animate__animated animate__fadeInRight" style="animation-delay: 0.2s;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4 text-primary d-flex align-items-center">
                        <span class="bg-primary bg-opacity-10 p-2 rounded-3 me-3"><i class="bi bi-app"></i></span>
                        Favicon (Icono Pestaña)
                    </h5>
                    <div class="d-flex align-items-center p-3 rounded-4 mb-4" style="background: var(--bg);">
                        <div class="rounded-3 p-2 me-3 shadow-sm position-relative" style="background: var(--card-bg);">
                            <img id="preview-favicon" src="<?= get_config('favicon') ?>" style="width: 48px; height: 48px; object-fit: contain;">
                            <div id="loader-favicon" class="position-absolute top-0 start-0 w-100 h-100 bg-white bg-opacity-75 d-none justify-content-center align-items-center">
                                <div class="spinner-border spinner-border-sm text-primary"></div>
                            </div>
                        </div>
                        <div>
                            <p class="mb-0 fw-bold small">Favicon del Sistema</p>
                            <p class="mb-0 x-small text-muted">Aparece en la pestaña y marcadores.</p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-secondary w-100 fw-bold rounded-pill" onclick="triggerUpload('favicon')">
                        <i class="bi bi-upload me-2"></i> Cambiar Icono
                    </button>
                    <input type="file" id="input-favicon" class="d-none" accept="image/x-icon,image/png" onchange="subirImagen(this, 'favicon')">
                </div>
            </div>
            
            <!-- Botón Guardar Global -->
            <div class="d-grid gap-2 mt-5 animate__animated animate__pulse animate__infinite">
                <button type="submit" class="btn btn-primary btn-lg fw-bold rounded-pill shadow-lg py-3">
                    <i class="bi bi-check2-circle me-2"></i> Guardar Todos los Cambios
                </button>
            </div>
        </div>
    </form>
</div>

<style>
.x-small { font-size: 0.75rem; }
.transition-all { transition: all 0.3s ease; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-branding-completo');
    const colorPri = document.getElementById('color_primario');
    const colorAce = document.getElementById('color_acento');

    // Sincronizar inputs de color
    colorPri.addEventListener('input', (e) => document.getElementById('color_primario_hex').value = e.target.value);
    colorAce.addEventListener('input', (e) => document.getElementById('color_acento_hex').value = e.target.value);

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        fd.append('action', 'guardar');

        Swal.fire({
            title: 'Actualizando sistema...',
            text: 'Aplicando cambios visuales en tiempo real',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        fetch('../controllers/ConfigController.php?action=guardar', {
            method: 'POST',
            body: fd
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                Swal.fire({
                    title: '¡Sistema Personalizado!',
                    text: 'Los cambios se han aplicado correctamente a todo el software.',
                    icon: 'success',
                    confirmButtonText: 'Ver Resultados'
                }).then(() => location.reload());
            } else {
                Swal.fire('Error', res.error || 'No se pudieron guardar los cambios', 'error');
            }
        });
    });
});

function triggerUpload(id) {
    document.getElementById('input-' + id).click();
}

function subirImagen(input, tipo) {
    if (!input.files || !input.files[0]) return;
    
    const file = input.files[0];
    const fd = new FormData();
    fd.append('archivo', file);
    fd.append('tipo', tipo);
    fd.append('csrf_token', '<?= csrf_token() ?>');

    const loaderId = 'loader-' + tipo;
    document.getElementById(loaderId).classList.replace('d-none', 'd-flex');

    fetch('../controllers/ConfigController.php?action=subir_logo', {
        method: 'POST',
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        document.getElementById(loaderId).classList.replace('d-flex', 'd-none');
        if (res.success) {
            document.getElementById('preview-' + tipo).src = res.ruta + '?t=' + Date.now();
            Swal.fire({
                title: '¡Imagen Cargada!',
                text: 'Se visualiza el cambio, recuerda guardar para confirmar.',
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            Swal.fire('Error', res.error || 'Error al subir el archivo', 'error');
        }
    });
}
</script>

<?php require_once 'layout/footer.php'; ?>
