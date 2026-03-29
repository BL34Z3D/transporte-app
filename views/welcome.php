<?php require_once 'layout/header.php'; ?>

<div class="container py-5 mt-lg-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 text-center animate__animated animate__fadeIn">
            <!-- Logo Grande y Bienvenida -->
            <div class="mb-5">
                <h1 class="display-4 fw-bold mb-2" style="color: var(--primary);"><?= get_config('welcome_titulo') ?></h1>
                <p class="lead text-muted fs-4"><?= get_config('welcome_descripcion') ?></p>
            </div>

            <!-- Accesos Rápidos -->
            <div class="row g-4 mt-2">
                <div class="col-md-6 col-lg-3">
                    <a href="dashboard.php" class="text-decoration-none">
                        <div class="card h-100 border-0 shadow-sm welcome-card p-4 transition-all" style="border-radius: 20px;">
                            <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 70px; height: 70px;">
                                <i class="bi bi-speedometer2 fs-2 text-primary"></i>
                            </div>
                            <h5 class="fw-bold mb-2">Panel</h5>
                            <p class="small text-muted mb-0">Visualiza estadísticas y control general</p>
                        </div>
                    </a>
                </div>
                <div class="col-md-6 col-lg-3">
                    <a href="agencias.php" class="text-decoration-none">
                        <div class="card h-100 border-0 shadow-sm welcome-card p-4 transition-all" style="border-radius: 20px;">
                            <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 70px; height: 70px;">
                                <i class="bi bi-building fs-2 text-success"></i>
                            </div>
                            <h5 class="fw-bold mb-2">Agencias</h5>
                            <p class="small text-muted mb-0">Administra las sedes y cooperativas</p>
                        </div>
                    </a>
                </div>
                <div class="col-md-6 col-lg-3">
                    <a href="rutas.php" class="text-decoration-none">
                        <div class="card h-100 border-0 shadow-sm welcome-card p-4 transition-all" style="border-radius: 20px;">
                            <div class="rounded-circle bg-info bg-opacity-10 d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 70px; height: 70px;">
                                <i class="bi bi-signpost-2 fs-2 text-info"></i>
                            </div>
                            <h5 class="fw-bold mb-2">Rutas</h5>
                            <p class="small text-muted mb-0">Configura orígenes y destinos de viaje</p>
                        </div>
                    </a>
                </div>
                <div class="col-md-6 col-lg-3">
                    <a href="pueblos.php" class="text-decoration-none">
                        <div class="card h-100 border-0 shadow-sm welcome-card p-4 transition-all" style="border-radius: 20px;">
                            <div class="rounded-circle bg-warning bg-opacity-10 d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 70px; height: 70px;">
                                <i class="bi bi-geo-alt fs-2 text-warning"></i>
                            </div>
                            <h5 class="fw-bold mb-2">Destinos</h5>
                            <p class="small text-muted mb-0">Gestiona todos los pueblos y paradas</p>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Footer con estado -->
            <div class="mt-5 pt-4 text-muted small">
                <i class="bi bi-shield-check me-1"></i> Sesión segura iniciada correctamente como <strong><?= strtoupper($_SESSION['role']) ?></strong>
            </div>
        </div>
    </div>
</div>

<style>
.welcome-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: var(--card-bg);
    cursor: pointer;
}
.welcome-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.1) !important;
    background: var(--primary);
}
.welcome-card:hover h5, 
.welcome-card:hover p {
    color: white !important;
}
.welcome-card:hover .rounded-circle {
    background: rgba(255,255,255,0.2) !important;
}
.welcome-card:hover .rounded-circle i {
    color: white !important;
}
</style>

<?php require_once 'layout/footer.php'; ?>
