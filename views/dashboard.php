<?php require_once 'layout/header.php'; 

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
?>

<div class="container-fluid py-4">
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($success && $success !== 'Ingreso exitoso.'): ?>
            Swal.fire({
                title: "¡Hecho!",
                text: <?= json_encode($success) ?>,
                icon: "success",
                draggable: true
            });
            <?php endif; ?>

            <?php if ($error): ?>
            Swal.fire({
                title: "Error",
                text: <?= json_encode($error) ?>,
                icon: "error",
                draggable: true
            });
            <?php endif; ?>
        });
    </script>    <!-- Título Principal con Estilo -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 mb-lg-5 gap-4 hide-on-print">
        <div class="animate__animated animate__fadeInLeft">
            <h3 class="fw-bold mb-1" style="color: var(--text); letter-spacing: -1.5px; font-size: 2rem;">
                <i class="bi bi-grid-1x2-fill me-2 text-primary opacity-75"></i><?= get_config('dashboard_titulo') ?>
            </h3>
            <p class="text-muted mb-0 fw-medium"><?= get_config('dashboard_subtitulo') ?></p>
        </div>
        <div class="d-flex gap-3 animate__animated animate__fadeInRight">
            <?php if ($isAdmin): ?>
            <button class="btn btn-premium-secondary rounded-pill px-4" onclick="descargarPlantilla()">
                <i class="bi bi-download me-2"></i> Exportar Plantilla De Datos
            </button>
            <button class="btn btn-premium-primary rounded-pill px-4" onclick="abrirImportador()">
                <i class="bi bi-arrow-up-circle-fill me-2"></i> Importar Plantilla De Datos
            </button>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .btn-premium-primary {
            background: linear-gradient(135deg, var(--primary) 0%, #2563eb 100%);
            color: white; border: none; font-weight: 700; box-shadow: 0 4px 15px rgba(37, 99, 235, 0.2);
            transition: all 0.3s ease;
        }
        .btn-premium-primary:hover {
            transform: translateY(-2px); box-shadow: 0 8px 25px rgba(37, 99, 235, 0.3); color: white;
        }
        .btn-premium-secondary {
            background: rgba(var(--primary-rgb), 0.05);
            color: var(--primary); border: 1px solid rgba(var(--primary-rgb), 0.1); font-weight: 700;
            transition: all 0.3s ease;
        }
        .btn-premium-secondary:hover {
            background: rgba(var(--primary-rgb), 0.1); transform: translateY(-2px);
        }
    </style>

    <!-- Indicadores Globales (Rediseño Compacto Glassmorphism) -->
    <div class="row g-3 g-md-4 mb-5 hide-on-print">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card-premium p-3 d-flex align-items-center border shadow-sm h-100" style="border-radius: 20px; background: var(--card-bg); cursor: pointer;" onclick="location.href='agencias.php'">
                <div class="rounded-pill d-flex align-items-center justify-content-center me-3" style="width: 55px; height: 55px; background: rgba(var(--primary-rgb), 0.1); flex-shrink: 0;">
                    <i class="bi bi-building fs-3 text-primary"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="global-agencias" style="letter-spacing: -1.2px; font-size: 1.8rem;">...</h3>
                    <p class="text-muted small fw-bold text-uppercase mb-0" style="letter-spacing: 0.5px; font-size: 0.7rem;">Agencias</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card-premium p-3 d-flex align-items-center border shadow-sm h-100" style="border-radius: 20px; background: var(--card-bg); cursor: pointer;" onclick="location.href='rutas.php'">
                <div class="rounded-pill d-flex align-items-center justify-content-center me-3" style="width: 55px; height: 55px; background: rgba(var(--success-rgb), 0.1); flex-shrink: 0;">
                    <i class="bi bi-signpost-split fs-3 text-success"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="global-rutas" style="letter-spacing: -1.2px; font-size: 1.8rem;">...</h3>
                    <p class="text-muted small fw-bold text-uppercase mb-0" style="letter-spacing: 0.5px; font-size: 0.7rem;">Rutas Activas</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card-premium p-3 d-flex align-items-center border shadow-sm h-100" style="border-radius: 20px; background: var(--card-bg); cursor: pointer;" onclick="location.href='pueblos.php'">
                <div class="rounded-pill d-flex align-items-center justify-content-center me-3" style="width: 55px; height: 55px; background: rgba(var(--info-rgb), 0.1); flex-shrink: 0;">
                    <i class="bi bi-geo-alt fs-3 text-info"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="global-pueblos" style="letter-spacing: -1.2px; font-size: 1.8rem;">...</h3>
                    <p class="text-muted small fw-bold text-uppercase mb-0" style="letter-spacing: 0.5px; font-size: 0.7rem;">Destinos</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card-premium p-3 d-flex align-items-center border shadow-sm h-100" style="border-radius: 20px; background: var(--card-bg); cursor: pointer;" onclick="location.href='users.php'">
                <div class="rounded-pill d-flex align-items-center justify-content-center me-3" style="width: 55px; height: 55px; background: rgba(var(--warning-rgb), 0.1); flex-shrink: 0;">
                    <i class="bi bi-people fs-3 text-warning"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="global-usuarios" style="letter-spacing: -1.2px; font-size: 1.8rem;">...</h3>
                    <p class="text-muted small fw-bold text-uppercase mb-0" style="letter-spacing: 0.5px; font-size: 0.7rem;">Accesos</p>
                </div>
            </div>
        </div>
    </div>

    <style>
        .stat-card-premium {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(var(--primary-rgb), 0.05) !important;
            min-height: 90px;
        }
        .stat-card-premium:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.08) !important;
            background: linear-gradient(135deg, var(--card-bg) 0%, rgba(var(--primary-rgb), 0.02) 100%) !important;
        }
    </style>


    <!-- Barra de Búsqueda (Hero Style Premium) -->
    <div class="card p-4 p-lg-5 mb-5 shadow-lg border-0 hide-on-print animate__animated animate__fadeInUp" style="border-radius: 28px; background: linear-gradient(135deg, var(--card-bg) 0%, rgba(var(--primary-rgb), 0.03) 100%); border: 1px solid rgba(var(--primary-rgb), 0.08) !important; position: relative; overflow: hidden;">
        <div class="position-absolute top-0 end-0 bg-primary opacity-10 rounded-circle" style="width: 200px; height: 200px; transform: translate(30%, -30%); filter: blur(40px);"></div>
        <div class="row g-4 align-items-end position-relative z-1">
            <!-- Agencia -->
            <div class="col-md-4">
                <label class="form-label fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 0.5px;"><i class="bi bi-building-fill me-2 text-primary opacity-75"></i>1. Seleccionar Agencia</label>
                <div class="input-group input-group-lg shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); background: var(--body-bg);">
                    <select id="agencia_id" class="form-select border-0 shadow-none bg-transparent" style="font-size: 1rem; color: var(--text);">
                        <option value="">-- Buscar taquilla --</option>
                    </select>
                </div>
            </div>

            <!-- Buscador por Pueblo -->
            <div class="col-md-4">
                <label class="form-label fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 0.5px;"><i class="bi bi-geo-alt-fill me-2 text-primary opacity-75"></i>2. Filtrar por Pueblo</label>
                <div class="input-group input-group-lg shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); background: var(--body-bg);">
                    <span class="input-group-text bg-transparent border-0 pe-1"><i class="bi bi-search text-muted opacity-50"></i></span>
                    <input type="text" id="buscar_pueblo_filtro" class="form-control border-0 shadow-none bg-transparent ps-2" placeholder="Ej: Aguachica..." disabled style="font-size: 1rem; color: var(--text);">
                    <button class="btn border-0 py-0 px-3 text-muted opacity-50 hover-primary" type="button" id="btn-clear-search" style="display: none;">
                        <i class="bi bi-x-circle-fill"></i>
                    </button>
                </div>
            </div>

            <!-- Ruta -->
            <div class="col-md-4">
                <label class="form-label fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 0.5px;"><i class="bi bi-signpost-split-fill me-2 text-primary opacity-75"></i>3. Seleccionar Ruta</label>
                <div class="input-group input-group-lg shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); background: var(--body-bg);">
                    <select id="ruta_id" class="form-select border-0 shadow-none bg-transparent" disabled style="font-size: 1rem; color: var(--text);">
                        <option value="">-- Esperando selección --</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tarjetas Analíticas de Resumen (Ocultas hasta seleccionar ruta) -->
    <div class="row g-3 g-md-4 mb-4" id="tarjetas-estadisticas" style="display: none;">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm transition-all" style="border-radius: 16px; background-color: var(--card-bg);">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 50px; height: 50px;">
                        <i class="bi bi-geo-alt-fill fs-4"></i>
                    </div>
                    <div>
                        <p class="text-muted small fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">Destinos en Ruta</p>
                        <h3 class="fw-bold mb-0" id="stat-destinos" style="color: var(--text); letter-spacing: -1px;">0</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm transition-all" style="border-radius: 16px; background-color: var(--card-bg);">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 50px; height: 50px;">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <div>
                        <p class="text-muted small fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">Tarifa Máxima (Base)</p>
                        <h3 class="fw-bold mb-0" id="stat-max-precio" style="color: var(--text); letter-spacing: -1px;">$0</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm transition-all" style="border-radius: 16px; background-color: var(--card-bg);">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 50px; height: 50px;">
                        <i class="bi bi-graph-up-arrow fs-4"></i>
                    </div>
                    <div>
                        <p class="text-muted small fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">Promedio Mínimo</p>
                        <h3 class="fw-bold mb-0" id="stat-avg-precio" style="color: var(--text); letter-spacing: -1px;">$0</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Header Exclusivo para Impresión -->
    <div class="d-none d-print-flex flex-row align-items-center mb-4 border-bottom border-dark pb-3 w-100" style="padding-top: 10px; page-break-after: avoid; break-after: avoid;">
        <img src="../imagenes/torcoroma.png" alt="Torcoroma" style="height: 120px; object-fit: contain; margin-right: 20px;">
        <div class="ms-3 text-start">
            <h2 class="fw-bold mb-1" style="letter-spacing: -1px; font-size: 1.8rem;">Tarifario de Pasajes Oficial</h2>
            <p class="mb-1 text-dark" id="print-ruta-info" style="font-size: 1.15rem; font-weight: 600;"></p>
            <p class="mb-0 fw-medium text-muted" style="font-size: 1rem;">Transportes Torcoroma S.A.S</p>
        </div>
    </div>

    <!-- Tabla y Resultados a Ancho Completo -->
    <div class="row g-4" id="contenedor-tabla-principal">
        <!-- Gráfico Analítico (Nueva Sección) -->
        <div class="col-lg-4 hide-on-print" style="position: sticky; top: 100px; height: fit-content;">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 20px; overflow: hidden;">
                <div class="card-header bg-transparent border-0 pt-4 px-4">
                    <h5 class="fw-bold text-primary mb-0"><i class="bi bi-bar-chart-fill me-2 opacity-50"></i>Distribución de Rutas</h5>
                </div>
                <div class="card-body p-4 d-flex align-items-center justify-content-center">
                    <canvas id="chartRutas"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0" style="border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.02) !important;">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4 px-lg-5 hide-on-print">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4 mb-3">
                        <div class="d-flex align-items-center flex-wrap gap-3">
                            <h4 class="fw-bold mb-0 text-primary" style="letter-spacing: -0.5px;"><i class="bi bi-table me-2 opacity-50"></i>Tarifario Oficial</h4>
                            <span id="badge-total" class="badge bg-primary bg-opacity-10 text-primary px-4 py-2 rounded-pill shadow-sm fw-semibold" style="letter-spacing: 0.5px;"></span>
                            
                            <?php if ($isAdmin): ?>
                            <button class="btn btn-sm btn-outline-secondary ms-3 rounded-pill px-4 shadow-sm fw-medium transition-all" id="btn-admin-paradas" onclick="abrirModalAdminParadas()" style="display: none;">
                                <i class="bi bi-sliders me-2"></i>Estructurar Paradas
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold transition-all d-none d-md-flex align-items-center hide-on-print" id="btn-imprimir" onclick="window.print()" style="height: 48px; border-radius: 14px;">
                                <i class="bi bi-printer-fill me-2"></i> PDF/Imprimir
                            </button>
                            <div class="input-group shadow-sm hide-on-print" style="width: auto; min-width: 250px; border-radius: 14px; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); background: var(--body-bg);">
                                <span class="input-group-text bg-transparent border-0 text-muted ps-4 pe-2"><i class="bi bi-search"></i></span>
                                <input type="text" id="buscador_pueblos_dash" class="form-control border-0 bg-transparent ps-2 shadow-none text-muted" placeholder="Buscar destino..." onkeyup="filtrarPueblosDash()">
                            </div>
                        </div>
                    </div>

                    <!-- Ajustadores predefinidos (Trasladados desde arriba) -->
                    <div class="d-flex justify-content-md-end justify-content-start">
                        <div class="bg-body px-4 py-2 rounded-pill shadow-sm border d-flex align-items-center hint-box mb-2" style="min-width: 320px; width: fit-content;">
                            <i class="bi bi-percent text-primary me-3 pe-3 border-end border-opacity-25" style="font-size: 1.1rem;"></i>
                            <div class="d-flex justify-content-between align-items-center gap-3 w-100">
                                <div class="d-flex align-items-center">
                                    <label class="text-muted small mb-0 fw-semibold text-uppercase me-2" style="letter-spacing: 0.5px; font-size: 0.75rem;">Mín</label>
                                    <input type="number" id="porcentaje_min" class="form-control text-center fw-bold text-success border-0 bg-success bg-opacity-10 shadow-none ps-1 pe-0" value="0" step="0.1" style="border-radius: 8px; width: 60px; height: 35px;" oninput="calcularTarifas()">
                                </div>
                                <div class="d-flex align-items-center">
                                    <label class="text-muted small mb-0 fw-semibold text-uppercase me-2" style="letter-spacing: 0.5px; font-size: 0.75rem;">Máx</label>
                                    <input type="number" id="porcentaje_max" class="form-control text-center fw-bold text-danger border-0 bg-danger bg-opacity-10 shadow-none ps-1 pe-0" value="0" step="0.1" style="border-radius: 8px; width: 60px; height: 35px;" oninput="calcularTarifas()">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-body px-4 px-lg-5 py-4">
                    <!-- Información de Agencia (Se llena vía JS) -->
                    <div id="agencia-info-box" class="mb-4 d-none"></div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4 pb-3 text-uppercase small fw-bold text-muted border-top-0 hide-on-print" style="width: 5%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">#</th>
                                    <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 55%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Pueblo / Ciudad Destino</th>
                                    <th class="pb-3 text-end text-uppercase small fw-bold text-muted border-top-0 hide-on-print" style="width: 20%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Tarifa Base</th>
                                    <th class="pb-3 text-end text-uppercase small fw-bold text-muted border-top-0" style="width: 20%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Precio Máximo</th>
                                    <?php if ($isAdmin): ?>
                                    <th class="pb-3 text-center text-uppercase small fw-bold text-muted border-top-0 hide-on-print" style="width: 10%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Acciones</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody id="tabla-tarifas">
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5 border-bottom-0">
                                        <div class="py-5">
                                            <i class="bi bi-inbox text-muted opacity-25 d-block mb-4" style="font-size: 4.5rem;"></i>
                                            <h4 class="fw-semibold text-secondary mb-2" style="letter-spacing: -0.5px;">Aún no existen datos renderizados</h4>
                                            <p class="text-muted fs-6">Por favor selecciona la Agencia y la Ruta en la consola central.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>

    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Modal Administrar Paradas -->
<div class="modal fade" id="modalAdminParadas" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg" style="border: none; border-radius: 20px; box-shadow: 0 25px 50px rgba(0,0,0,0.15) !important;">
            <div class="modal-header bg-transparent px-5 pt-5 pb-4" style="border-bottom: 1px solid rgba(0,0,0,0.05);">
                <h4 class="modal-title fw-bold text-primary" style="letter-spacing: -0.5px;"><i class="bi bi-geo-alt-fill me-2 opacity-50"></i> ESTRUCTURADOR DE RUTAS</h4>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-5 py-4">
                <div class="alert py-3 px-4 mb-4 shadow-sm" style="background-color: var(--primary); color: white; border-radius: 12px; border: none;">
                    <i class="bi bi-info-circle-fill me-2 fs-5" style="vertical-align: middle;"></i>
                    Modifica el orden arrastrando o usando las flechas, y guarda cuando todo esté listo.
                </div>
                
                <div class="table-responsive mb-5 border rounded-4 overflow-hidden shadow-sm" style="border-color: rgba(0,0,0,0.05) !important;">
                    <table class="table table-hover align-middle mb-0 m-0">
                        <thead>
                            <tr style="background-color: rgba(0,0,0,0.02);">
                                <th class="text-uppercase small fw-bold text-muted ps-4 py-3 border-0" style="width: 50px; letter-spacing: 1px;">#</th>
                                <th class="text-uppercase small fw-bold text-muted py-3 border-0" style="letter-spacing: 1px;">Nombre de Parada Oficial</th>
                                <th class="text-uppercase small fw-bold text-muted py-3 border-0" style="width: 120px; letter-spacing: 1px;">Distancia (Km)</th>
                                <th class="text-center text-uppercase small fw-bold text-muted py-3 border-0" style="width: 150px; letter-spacing: 1px;">Controles</th>
                            </tr>
                        </thead>
                        <tbody id="lista-admin-paradas">
                            <!-- JS Inject -->
                        </tbody>
                    </table>
                </div>
                
                <div class="d-flex justify-content-end mb-5 gap-2">
                    <button class="btn btn-lg btn-outline-primary shadow-sm fw-bold rounded-pill px-4 transition-all" onclick="estimarPreciosInteligente()">
                        <i class="bi bi-magic me-2"></i> Cálculo Inteligente
                    </button>
                    <button class="btn btn-lg btn-success shadow-sm fw-bold rounded-pill px-5 transition-all w-100" style="max-width: fit-content;" onclick="guardarOrdenParadas()">
                        <i class="bi bi-check-circle-fill me-2"></i> Confirmar y Guardar
                    </button>
                </div>

                <div class="p-4 rounded-4" style="background-color: rgba(0,0,0,0.02); border: 1px solid rgba(0,0,0,0.05);">
                    <h6 class="fw-bold mb-3" style="color: var(--text); letter-spacing: -0.2px;"><i class="bi bi-plus-circle-dotted me-2 text-primary"></i>Añadir un nuevo destino al recorrido</h6>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-7 text-start">
                            <select id="Select_Buscador_PuebloGlobal" class="form-select form-select-lg shadow-none border-0" style="border-radius: 12px; font-size: 1rem;">
                                <option value="">Cargando catálogo global...</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <button class="btn btn-lg btn-primary w-100 fw-bold shadow-sm" style="border-radius: 12px; font-size: 1rem;" onclick="agregarParadaARuta()">
                                Insertar a la Ruta <i class="bi bi-plus ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>


<script>
const isAdmin = <?= json_encode($isAdmin) ?>;
</script>

<?php require_once 'layout/footer.php'; ?>
