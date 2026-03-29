<?php require_once 'layout/header.php'; ?>

<div class="container-fluid py-4">
    <!-- Encabezado de la página -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 mb-lg-5 gap-4">
        <div>
            <h3 class="fw-bold mb-2" style="color: var(--text); letter-spacing: -0.5px;"><i class="bi bi-signpost-split me-2 text-primary opacity-75"></i>Gestión de Rutas</h3>
            <p class="text-muted mb-0" style="font-size: 1rem;">Administra las rutas y asignaciones de viaje</p>
        </div>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div class="d-flex gap-2">
                <button id="btn-eliminar-masivo" class="btn btn-outline-danger rounded-pill px-4 shadow-sm fw-bold transition-all d-none align-items-center" onclick="eliminarRutasMasivo()" style="height: 48px;">
                    <i class="bi bi-trash me-2"></i> Eliminar <span id="count-seleccionados" class="ms-1 badge bg-danger">0</span>
                </button>
                <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold transition-all d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalRuta" onclick="limpiarFormRuta()" style="height: 48px;">
                    <i class="bi bi-plus-lg me-2"></i> Nueva Ruta
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Filtro y Búsqueda -->
    <div class="card p-4 mb-4 shadow-sm border-0" style="border-radius: 20px; background: linear-gradient(135deg, var(--card-bg) 0%, rgba(59, 130, 246, 0.04) 100%);">
        <div class="row g-4 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 0.5px;"><i class="bi bi-building-fill me-2 text-primary opacity-75"></i>Agencia Responsable</label>
                <div class="input-group input-group-lg shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); background: var(--body-bg);">
                    <select id="filtro_agencia" class="form-select border-0 shadow-none bg-transparent" style="font-size: 1rem; color: var(--text);" onchange="cargarRutas()">
                        <option value="">-- Todas las agencias --</option>
                    </select>
                </div>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 0.5px;"><i class="bi bi-search me-2 text-primary opacity-75"></i>Buscar Ruta Específica</label>
                <div class="input-group input-group-lg shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); background: var(--body-bg);">
                    <span class="input-group-text bg-transparent border-0 text-muted ps-4 pe-2"><i class="bi bi-search"></i></span>
                    <input type="text" id="buscador_rutas" class="form-control border-0 bg-transparent ps-2 shadow-none text-muted" placeholder="Ej. origen, destino..." onkeyup="filtrarRutas()">
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla Principal -->
    <div class="card shadow-sm border-0" style="border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.02) !important;">
        <div class="card-body px-4 px-lg-5 py-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <th class="ps-4 pb-3 border-top-0" style="width: 40px; border-bottom: 2px solid rgba(0,0,0,0.05);">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="check-todo" onclick="toggleSeleccionarTodo(this)">
                                    </div>
                                </th>
                            <?php endif; ?>
                            <th class="ps-4 pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 10%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">ID</th>
                            <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 25%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Agencia</th>
                            <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 25%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Origen</th>
                            <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 25%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Destino</th>
                            <th class="pb-3 text-center text-uppercase small fw-bold text-muted border-top-0" style="width: 15%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-rutas">
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5 border-bottom-0">
                                <i class="bi bi-arrow-clockwise d-block mb-3 fs-3 spin-animation"></i>
                                <span class="fw-medium">Cargando registros...</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ruta -->
<div class="modal fade" id="modalRuta" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0" style="border-radius: 20px;">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fw-bold" id="modalRutaTitle" style="letter-spacing: -0.5px;">Nueva Ruta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="ruta_edit_id">
                <div class="mb-4 text-start">
                    <label class="form-label fw-bold opacity-75 small text-uppercase mb-2"><i class="bi bi-building me-2 text-primary"></i>Agencia Responsable *</label>
                    <select id="ruta_agencia_id" class="form-select form-select-lg border-0 shadow-none" style="border-radius: 12px; font-size: 1.1rem; padding: 15px 20px; background: rgba(var(--primary-rgb), 0.05);" required></select>
                </div>
                <div class="mb-4 text-start">
                    <label class="form-label fw-bold opacity-75 small text-uppercase mb-2"><i class="bi bi-geo-alt me-2 text-primary"></i>Origen *</label>
                    <input type="text" id="ruta_origen" class="form-control form-control-lg border-0 shadow-none" style="border-radius: 12px; font-size: 1.1rem; padding: 15px 20px; background: rgba(var(--primary-rgb), 0.05);" required>
                </div>
                <div class="mb-4 text-start">
                    <label class="form-label fw-bold opacity-75 small text-uppercase mb-2"><i class="bi bi-geo-alt-fill me-2 text-primary"></i>Destino *</label>
                    <input type="text" id="ruta_destino" class="form-control form-control-lg border-0 shadow-none" style="border-radius: 12px; font-size: 1.1rem; padding: 15px 20px; background: rgba(var(--primary-rgb), 0.05);" required>
                </div>
                <!-- Selector de Pueblos -->
                <div class="mb-3">
                    <label class="form-label fw-bold text-muted small text-uppercase mb-2"><i class="bi bi-map me-2 text-primary opacity-75"></i>Paradas / Pueblos que recorre</label>
                    <select id="ruta_pueblos" class="form-select" multiple="multiple" style="width: 100%;"></select>
                    <div class="form-text mt-2"><i class="bi bi-info-circle me-1"></i>Selecciona en orden los pueblos de esta ruta (opcional).</div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pb-4 pt-0 px-4 flex-nowrap">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-medium w-50" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold w-50" onclick="guardarRuta()">Guardar Ruta</button>
            </div>
        </div>
    </div>
</div>
<script>
window.onerror = function(msg, url, line) {
    if (window.Swal) Swal.fire('Error JS', `Línea ${line}: ${msg}`, 'error');
    else alert('Error JS en línea ' + line + ': ' + msg);
};

const isAdmin = <?= isset($_SESSION['role']) && $_SESSION['role'] === 'admin' ? 'true' : 'false' ?>;

document.addEventListener('DOMContentLoaded', () => {
    cargarAgenciasSelect();
    cargarRutas();
    cargarPueblosSelect();
});

function cargarPueblosSelect() {
    fetch('../controllers/PuebloController.php?action=listar')
        .then(r => r.json())
        .then(data => {
            if (data.error) return;
            const sel = document.getElementById('ruta_pueblos');
            sel.innerHTML = '';
            data.forEach(p => {
                sel.appendChild(new Option(p.nombre, p.id));
            });
            if (window.jQuery) {
                $('#ruta_pueblos').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalRuta'),
                    placeholder: '-- Busca y selecciona pueblos --',
                    allowClear: true
                });
            }
        }).catch(e => console.error("Error al cargar pueblos:", e));
}

function cargarAgenciasSelect() {
    fetch('../controllers/AgenciaController.php?action=listar')
        .then(r => r.json())
        .then(data => {
            if (data.error) return;
            const filtro = document.getElementById('filtro_agencia');
            const modal = document.getElementById('ruta_agencia_id');
            filtro.innerHTML = '<option value="">-- Todas las agencias --</option>';
            if (modal) modal.innerHTML = '';

            data.forEach(a => {
                filtro.appendChild(new Option(a.nombre, a.id));
                if (modal) modal.appendChild(new Option(a.nombre, a.id));
            });
            
            // Si app.js inicializó select2, sincronizar para repintar UI
            if (window.jQuery) {
                if ($('#filtro_agencia').hasClass("select2-hidden-accessible")) {
                    $('#filtro_agencia').trigger('change');
                }
                if (modal && $(modal).hasClass("select2-hidden-accessible")) {
                    $(modal).trigger('change');
                }    
            }
        }).catch(e => console.error("Error cargando agencias:", e));
}

function cargarRutas() {
    const agenciaId = document.getElementById('filtro_agencia').value;
    let url = '../controllers/RutaController.php?action=listar';
    if (agenciaId) url = '../controllers/RutaController.php?action=por_agencia&agencia_id=' + agenciaId;

    fetch(url)
        .then(r => r.json())
        .then(data => {
            const tbody = document.getElementById('tabla-rutas');
            if (!Array.isArray(data) || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>No hay rutas registradas</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(r => {
                const actions = isAdmin ? `
                    <button class="btn btn-light text-primary rounded-circle shadow-sm border-0 me-2" style="width: 36px; height: 36px; padding: 0;" onclick="editarRuta(${r.id}, ${r.agencia_id}, '${r.origen.replace(/'/g,"\\'").replace(/"/g,"&quot;")}', '${r.destino.replace(/'/g,"\\'").replace(/"/g,"&quot;")}')" title="Editar"><i class="bi bi-pencil-fill"></i></button>
                    <button class="btn btn-light text-danger rounded-circle shadow-sm border-0" style="width: 36px; height: 36px; padding: 0;" onclick="eliminarRuta(${r.id})" title="Eliminar"><i class="bi bi-trash-fill"></i></button>
                ` : '<span class="badge bg-secondary bg-opacity-10 text-secondary border">Solo lectura</span>';

                const checkbox = isAdmin ? `
                    <td class="ps-4">
                        <div class="form-check">
                            <input class="form-check-input check-item" type="checkbox" value="${r.id}" onchange="actualizarBotonesMasivos()">
                        </div>
                    </td>
                ` : '';

                return `
                <tr class="transition-all" style="cursor: default;">
                    ${checkbox}
                    <td class="ps-4 fw-bold text-muted">#${r.id}</td>
                    <td class="fw-medium" style="color: var(--text);">${r.agencia_nombre || '-'}</td>
                    <td class="fw-bold" style="font-size: 1.05rem;">${r.origen}</td>
                    <td class="fw-bold" style="font-size: 1.05rem;"><i class="bi bi-arrow-right-short text-primary"></i> ${r.destino}</td>
                    <td class="text-center">${actions}</td>
                </tr>
                `;
            }).join('');
            actualizarBotonesMasivos();
        })
        .catch((e) => {
            console.error("Error cargando rutas:", e);
            const tbody = document.getElementById('tabla-rutas');
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-5 text-danger"><i class="bi bi-exclamation-triangle fs-1 d-block mb-3 opacity-25"></i>Error al conectar con el servidor</td></tr>';
        });
}

function limpiarFormRuta() {
    document.getElementById('modalRutaTitle').textContent = 'Nueva Ruta';
    document.getElementById('ruta_edit_id').value = '';
    document.getElementById('ruta_origen').value = '';
    document.getElementById('ruta_destino').value = '';
    
    if (window.jQuery) {
        $('#ruta_pueblos').val(null).trigger('change');
        $('#ruta_pueblos').closest('.mb-3').show();
        if ($('#ruta_agencia_id').hasClass("select2-hidden-accessible")) {
            $('#ruta_agencia_id').val('').trigger('change');
        }
    }
}

function editarRuta(id, agenciaId, origen, destino) {
    document.getElementById('modalRutaTitle').textContent = 'Editar Ruta';
    document.getElementById('ruta_edit_id').value = id;
    document.getElementById('ruta_agencia_id').value = agenciaId;
    document.getElementById('ruta_origen').value = origen;
    document.getElementById('ruta_destino').value = destino;
    
    if (window.jQuery) {
        if ($('#ruta_agencia_id').hasClass("select2-hidden-accessible")) {
            $('#ruta_agencia_id').val(agenciaId).trigger('change');
        }
        $('#ruta_pueblos').closest('.mb-3').hide();
    }
    
    new bootstrap.Modal(document.getElementById('modalRuta')).show();
}

function guardarRuta() {
    const id = document.getElementById('ruta_edit_id').value;
    const formData = new FormData();
    formData.append('action', id ? 'editar' : 'crear');
    if (id) formData.append('id', id);
    formData.append('agencia_id', document.getElementById('ruta_agencia_id').value);
    formData.append('origen', document.getElementById('ruta_origen').value);
    formData.append('destino', document.getElementById('ruta_destino').value);
    
    if (!id && window.jQuery) {
        const pueblos = $('#ruta_pueblos').val() || [];
        formData.append('pueblos', JSON.stringify(pueblos));
    }

    Swal.fire({ title: 'Guardando ruta...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

    fetch('../controllers/RutaController.php', { 
        method: 'POST', 
        body: formData,
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
    })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const modalEl = document.getElementById('modalRuta');
                const modalObj = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modalObj.hide();
                cargarRutas();
                if (window.Swal) Swal.fire('¡Guardado!', 'La ruta ha sido guardada', 'success');
            } else {
                if (window.Swal) Swal.fire('Error', res.error || 'Error al guardar', 'error');
            }
        }).catch(e => console.error(e));
}

function eliminarRuta(id) {
    if (!window.Swal) return;
    Swal.fire({
        title: '¿Eliminar ruta?',
        text: '¿Seguro que deseas eliminar esta ruta?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const fd = new FormData();
            fd.append('action', 'eliminar');
            fd.append('id', id);
            Swal.fire({ title: 'Eliminando ruta...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
            
            fetch('../controllers/RutaController.php', { 
                method: 'POST', 
                body: fd,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
            })
                .then(() => {
                    cargarRutas();
                    Swal.fire('¡Eliminada!', 'La ruta ha sido eliminada.', 'success');
                }).catch(e => console.error(e));
        }
    });
}

function filtrarRutas() {
    const input = document.getElementById('buscador_rutas').value.toLowerCase();
    const filas = document.querySelectorAll('#tabla-rutas tr');
    
    filas.forEach(fila => {
        if (fila.cells.length <= 1) return;
        const textoFila = fila.textContent.toLowerCase();
        fila.style.display = textoFila.includes(input) ? '' : 'none';
    });
    actualizarBotonesMasivos();
}

function toggleSeleccionarTodo(master) {
    const checks = document.querySelectorAll('.check-item');
    checks.forEach(c => {
        const fila = c.closest('tr');
        if (fila.style.display !== 'none') {
            c.checked = master.checked;
        }
    });
    actualizarBotonesMasivos();
}

function actualizarBotonesMasivos() {
    const seleccionados = document.querySelectorAll('.check-item:checked').length;
    const btn = document.getElementById('btn-eliminar-masivo');
    const count = document.getElementById('count-seleccionados');
    
    if (btn && count) {
        if (seleccionados > 0) {
            btn.classList.remove('d-none');
            btn.classList.add('d-flex');
            count.textContent = seleccionados;
        } else {
            btn.classList.add('d-none');
            btn.classList.remove('d-flex');
        }
    }
}

function eliminarRutasMasivo() {
    const ids = Array.from(document.querySelectorAll('.check-item:checked')).map(c => c.value);
    if (ids.length === 0) return;

    Swal.fire({
        title: '¿Eliminar ' + ids.length + ' rutas?',
        text: 'Esta acción eliminará todas las rutas seleccionadas. No se puede deshacer.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar todo',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'eliminar_masivo');
            ids.forEach(id => formData.append('ids[]', id));

            Swal.fire({ title: 'Eliminando registros...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            fetch('../controllers/RutaController.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    cargarRutas();
                    document.getElementById('check-todo').checked = false;
                    Swal.fire('¡Eliminados!', res.count + ' registros eliminados correctamente', 'success');
                } else {
                    Swal.fire('¡Error!', res.error || 'Error al eliminar', 'error');
                }
            });
        }
    });
}
</script>
<?php require_once 'layout/footer.php'; ?>
