<?php require_once 'layout/header.php';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 col-sm-10">
            <div class="card border-0 shadow-lg animate__animated animate__fadeInUp" style="border-radius: 20px;">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="bi bi-person-vcard fs-1 text-primary"></i>
                        </div>
                        <h3 class="fw-bold" style="color: var(--primary);">Mi Perfil</h3>
                        <p class="text-muted">Gestiona tu identidad y seguridad en el sistema</p>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            <?php if ($success): ?>
                            Swal.fire({ title: "¡Éxito!", text: <?= json_encode($success) ?>, icon: "success", timer: 3000, showConfirmButton: false });
                            <?php endif; ?>
                            <?php if ($error): ?>
                            Swal.fire({ title: "Error", text: <?= json_encode($error) ?>, icon: "error" });
                            <?php endif; ?>
                        });
                    </script>

                    <form action="../controllers/AuthController.php" method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                        <div class="row g-4">
                            <!-- Sección Usuario -->
                            <div class="col-12">
                                <label class="form-label fw-bold opacity-75 small text-uppercase" style="letter-spacing: 1px;">Usuario</label>
                                <div class="input-group">
                                    <span class="input-group-text border-0" style="background: rgba(var(--primary-rgb), 0.1); color: var(--primary);"><i class="bi bi-person"></i></span>
                                    <input type="text" name="usuario" class="form-control border-0 py-3" value="<?= htmlspecialchars($_SESSION['usuario']) ?>" required placeholder="Nombre de usuario" style="background: rgba(var(--primary-rgb), 0.05);">
                                </div>
                            </div>

                            <!-- Sección Seguridad -->
                            <div class="col-12 mt-4">
                                <hr class="opacity-10">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="bi bi-shield-lock me-2 text-primary"></i>
                                    <span class="fw-bold opacity-75 small text-uppercase" style="letter-spacing: 1px;">Cambiar Contraseña</span>
                                    <small class="ms-2 opacity-50 fw-normal">(opcional)</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-medium small text-muted">Nueva contraseña</label>
                                    <input type="password" name="new_password" class="form-control" placeholder="Dejar en blanco para no cambiar">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-medium small text-muted">Confirmar nueva contraseña</label>
                                    <input type="password" name="confirm_password" class="form-control" placeholder="Repite la nueva contraseña">
                                </div>
                            </div>

                            <!-- Verificación -->
                            <div class="col-12 mt-4">
                                <div class="alert alert-warning border-0 p-3 mb-4 d-flex align-items-center" style="background-color: rgba(255, 193, 7, 0.1); border-left: 4px solid #ffc107 !important; color: #ffc107;">
                                    <i class="bi bi-exclamation-triangle-fill me-3 fs-3"></i>
                                    <div class="small fw-medium">
                                        Para guardar cualquier cambio, debes ingresar tu <strong>contraseña actual</strong> por seguridad.
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold opacity-100">Contraseña actual</label>
                                    <input type="password" name="current_password" class="form-control form-control-lg border-primary border-opacity-25" required placeholder="Ingresa tu contraseña actual">
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold py-3" style="border-radius: 12px; box-shadow: 0 4px 15px rgba(var(--primary-rgb), 0.3);">
                                <i class="bi bi-save me-2"></i>Guardar Cambios
                            </button>
                            <a href="welcome.php" class="btn btn-link text-decoration-none text-muted fw-bold py-2">Cancelar y volver</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'layout/footer.php'; ?>
