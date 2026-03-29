<!-- Modal Mapa Global -->
<div class="modal fade" id="modalMapa" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border: none; border-radius: 12px; overflow: hidden;">
            <div class="modal-header" style="border-bottom: 1px solid #f1f5f9;">
                <h5 class="modal-title fw-bold" id="modalMapaTitle">Ubicación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div id="map-container" style="height: 400px; width: 100%;"></div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- UI DEL CHATBOT - ASISTENTE DE PARADAS      -->
<!-- ========================================== -->
<!-- Botón Flotante -->
<div id="torcoroma-bot-btn" class="shadow-lg rounded-circle d-flex align-items-center justify-content-center" style="position: fixed; bottom: 30px; right: 30px; width: 65px; height: 65px; background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%); cursor: pointer; z-index: 1050; transition: transform 0.2s;" onclick="toggleChatbot()">
    <i class="bi bi-robot text-white fs-3"></i>
</div>

<!-- Ventana Chatbot -->
<div class="hide-on-print">
    <div id="torcoroma-bot-window" class="card shadow-lg border-0 d-none" style="position: fixed; bottom: 100px; right: 30px; width: 350px; height: 500px; z-index: 1050; border-radius: 20px; overflow: hidden; background: var(--card-bg); display: flex; flex-direction: column;">
        <!-- Header -->
        <div class="p-3 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%);">
            <div class="d-flex align-items-center">
                <div class="bg-white rounded-circle d-flex align-items-center justify-content-center me-2 shadow-sm" style="width: 40px; height: 40px;">
                    <i class="bi bi-robot text-primary fs-4"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Asistente de Destinos</h6>
                    <small style="opacity: 0.9; font-size: 0.75rem;"><span style="color: #6ee7b7;">●</span> En línea</small>
                </div>
            </div>
            <button class="btn btn-sm text-white ms-auto border-0" onclick="toggleChatbot()"><i class="bi bi-x-lg fs-5"></i></button>
        </div>
        
        <!-- Messages Area -->
        <div id="chat-messages" class="p-3 flex-grow-1" style="overflow-y: auto; background-color: var(--body-bg);">
            <div class="d-flex mb-3">
                <div class="p-3 rounded-4 shadow-sm" style="background: var(--card-bg); color: var(--text); border-bottom-left-radius: 4px !important; font-size: 0.95rem; max-width: 85%;">
                    👋 ¡Hola! Soy el asistente TorcoromaBot. Escribe el nombre de algún pueblo, municipio o ciudad y te diré si tenemos trayectos hacia allá.
                </div>
            </div>
        </div>
        
        <!-- Input Area -->
        <div class="p-3 border-top" style="background: var(--card-bg); border-color: rgba(0,0,0,0.05) !important;">
            <form id="chat-form" class="d-flex gap-2" onsubmit="enviarMensajeChat(event)">
                <input type="text" id="chat-input" class="form-control form-control-lg border-0 shadow-none" style="border-radius: 12px; background-color: var(--body-bg); color: var(--text); font-size: 0.95rem;" placeholder="Ej: Pamplona, Ayapel..." autocomplete="off">
                <button type="submit" class="btn btn-primary rounded-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 45px; height: 45px; flex-shrink: 0;"><i class="bi bi-send-fill"></i></button>
            </form>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
<!-- Modal Ajuste Masivo de Precios (Global) -->
<div class="modal fade" id="modalAjusteMasivo" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header bg-transparent px-4 pt-4 border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-graph-up-arrow me-2 text-primary"></i> Ajuste Masivo de Precios</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formAjusteMasivo">
                    <input type="hidden" name="action" value="ajuste_masivo">
                    <input type="hidden" name="csrf_token" value="<?= empty($_SESSION['csrf_token']) ? '' : $_SESSION['csrf_token'] ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">1. Alcance del Ajuste</label>
                        <select class="form-select rounded-pill" name="agencia_id" id="ajuste_agencia_id">
                            <option value="0">Todas las Agencias (Global)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">2. Tipo de Ajuste</label>
                        <div class="d-flex gap-2">
                            <input type="radio" class="btn-check" name="tipo_ajuste" id="tipo_p" value="porcentaje" checked>
                            <label class="btn btn-outline-primary rounded-pill flex-fill fw-bold" for="tipo_p">% Porcentaje</label>

                            <input type="radio" class="btn-check" name="tipo_ajuste" id="tipo_v" value="valor">
                            <label class="btn btn-outline-primary rounded-pill flex-fill fw-bold" for="tipo_v">$ Valor Fijo</label>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-muted text-uppercase">3. Operación y Valor</label>
                        <div class="input-group">
                            <select class="form-select shadow-none border" name="operacion" style="max-width: 140px; border-top-left-radius: 15px; border-bottom-left-radius: 15px;">
                                <option value="sumar">Incrementar (+)</option>
                                <option value="restar">Disminuir (-)</option>
                            </select>
                            <input type="number" class="form-control shadow-none border" name="valor" placeholder="Ej: 5 o 2000" required step="any" style="border-top-right-radius: 15px; border-bottom-right-radius: 15px;">
                        </div>
                    </div>
                    <div class="alert alert-warning py-2 small border-0 mb-0" style="border-radius: 12px;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Esta acción afectará todas las tarifas del alcance seleccionado.
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold" onclick="procesarAjusteMasivo()">Ejecutar Ajuste <i class="bi bi-lightning-fill ms-1"></i></button>
            </div>
        </div>
    </div>
</div>

<script>
    function abrirAjusteMasivo() {
        const modalEl = document.getElementById('modalAjusteMasivo');
        if (!modalEl) return;
        const modal = new bootstrap.Modal(modalEl);
        
        const mainAgencia = document.getElementById('agencia_id');
        const modalAgencia = document.getElementById('ajuste_agencia_id');
        
        if (mainAgencia && modalAgencia) {
            modalAgencia.innerHTML = '<option value="0">Todas las Agencias (Global)</option>';
            Array.from(mainAgencia.options).forEach(opt => {
                if (opt.value && opt.value !== "") {
                    const newOpt = opt.cloneNode(true);
                    modalAgencia.appendChild(newOpt);
                }
            });
        }
        modal.show();
    }

    function procesarAjusteMasivo() {
        const form = document.getElementById('formAjusteMasivo');
        const fd = new FormData(form);
        if (!fd.get('valor') || fd.get('valor') <= 0) {
            Swal.fire('Error', 'Ingrese un valor válido', 'error');
            return;
        }

        Swal.fire({
            title: '¿Confirmar ajuste?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, ejecutar'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({ title: 'Procesando...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
                fetch('../controllers/AutomationController.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            Swal.fire('¡Éxito!', `Actualizadas ${res.count} tarifas.`, 'success').then(() => location.reload());
                        } else { Swal.fire('Error', res.error, 'error'); }
                    });
            }
        });
    }

    function ejecutarRespaldo() {
        Swal.fire({
            title: 'Generar Respaldo',
            text: "¿Deseas generar y descargar el archivo SQL de la base de datos?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, descargar ahora',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Notificar inicio
                Swal.fire({
                    title: 'Generando archivo...',
                    text: 'Esto puede tardar unos segundos dependiendo del tamaño de la base de datos.',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                // Crear formulario temporal para manejar el POST con CSRF para la descarga
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '../controllers/AutomationController.php';
                form.style.display = 'none';

                const actions = {
                    'action': 'descargar_backup',
                    'csrf_token': '<?= empty($_SESSION['csrf_token']) ? '' : $_SESSION['csrf_token'] ?>'
                };

                for (const key in actions) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = actions[key];
                    form.appendChild(input);
                }

                document.body.appendChild(form);
                
                // Enviar tras un pequeño delay para asegurar que el usuario vea el proceso
                setTimeout(() => {
                    form.submit();
                    document.body.removeChild(form);
                    Swal.close();
                    
                    // Notificación de seguimiento
                    setTimeout(() => {
                        Swal.fire({
                            title: '¡Proceso Iniciado!',
                            text: 'La descarga comenzará en breve. Revisa tu carpeta de descargas.',
                            icon: 'info',
                            timer: 3000
                        });
                    }, 500);
                }, 1500);
            }
        });
    }

    function marcarTodasLeidas() {
        const fd = new FormData();
        fd.append('action', 'marcar_leidas');
        fd.append('csrf_token', '<?= empty($_SESSION['csrf_token']) ? '' : $_SESSION['csrf_token'] ?>');
        
        fetch('../controllers/AutomationController.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    location.reload();
                }
            });
    }

    function generarReporteGlobal() {
        Swal.fire('Reportes', 'Función en desarrollo para la Fase 3.', 'info');
    }

    function limpiarAuditoria() {
        Swal.fire('Mantenimiento', 'La limpieza automática de logs antiguos está activa.', 'info');
    }
</script>
<?php endif; ?>

    <footer class="text-center py-3 mt-5 text-muted" style="font-size: 0.85rem;">
        &copy; <?= date('Y') ?> <?= get_config('footer_copyright') ?> - <?= get_config('footer_version') ?>
    </footer>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="../assets/js/app.js?v=<?= time() ?>"></script>
    <script src="../assets/js/importador.js?v=<?= time() ?>"></script>
    <script src="../assets/js/chatbot.js?v=<?= time() ?>"></script>
</body>
</html>
