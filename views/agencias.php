<?php require_once 'layout/header.php'; ?>

<div class="container-fluid py-4">
    <!-- Encabezado de la página -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 mb-lg-5 gap-4">
        <div>
            <h3 class="fw-bold mb-2" style="color: var(--text); letter-spacing: -0.5px;"><i class="bi bi-building me-2 text-primary opacity-75"></i>Gestión de Agencias</h3>
            <p class="text-muted mb-0" style="font-size: 1rem;">Administra las agencias de transporte del sistema</p>
        </div>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div class="d-flex gap-2">
                <button id="btn-eliminar-masivo" class="btn btn-outline-danger rounded-pill px-4 shadow-sm fw-bold transition-all d-none align-items-center" onclick="eliminarAgenciasMasivo()" style="height: 48px;">
                    <i class="bi bi-trash me-2"></i> Eliminar <span id="count-seleccionados" class="ms-1 badge bg-danger">0</span>
                </button>
                <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold transition-all d-flex align-items-center" onclick="mostrarFormAgencia()" style="height: 48px;">
                    <i class="bi bi-plus-lg me-2"></i> Nueva Agencia
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Filtro y Búsqueda -->
    <div class="card p-4 mb-4 shadow-sm border-0" style="border-radius: 20px; background: linear-gradient(135deg, var(--card-bg) 0%, rgba(59, 130, 246, 0.04) 100%);">
        <div class="row align-items-center">
            <div class="col-md-5">
                <label class="form-label fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 0.5px;"><i class="bi bi-search me-2 text-primary opacity-75"></i>Buscador Rápido</label>
                <div class="input-group input-group-lg shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); background: var(--body-bg);">
                    <span class="input-group-text bg-transparent border-0 text-muted ps-4 pe-2"><i class="bi bi-search"></i></span>
                    <input type="text" id="buscador_agencias" class="form-control border-0 bg-transparent ps-2 shadow-none text-muted" placeholder="Filtrar por nombre..." onkeyup="filtrarAgencias()">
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
                            <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 60%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Nombre de Agencia</th>
                            <th class="pb-3 text-center text-uppercase small fw-bold text-muted border-top-0" style="width: 30%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-agencias">
                        <tr>
                            <td colspan="4" class="text-center text-muted py-5 border-bottom-0">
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



<script>
const isAdmin = <?= json_encode($_SESSION['role'] === 'admin') ?>;

document.addEventListener('DOMContentLoaded', cargarAgencias);

function cargarAgencias() {
    fetch('../controllers/AgenciaController.php?action=listar')
        .then(r => r.json())
        .then(data => {
            const tbody = document.getElementById('tabla-agencias');
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>No hay agencias registradas</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(a => {
                const actions = isAdmin
                    ? `
                        <button class="btn btn-light text-primary rounded-circle shadow-sm border-0 me-2" style="width: 36px; height: 36px; padding: 0;" onclick="editarAgencia(${a.id})" title="Editar"><i class="bi bi-pencil-fill"></i></button>
                        <button class="btn btn-light text-danger rounded-circle shadow-sm border-0" style="width: 36px; height: 36px; padding: 0;" onclick="eliminarAgencia(${a.id}, '${a.nombre}')" title="Eliminar"><i class="bi bi-trash-fill"></i></button>
                      `
                    : '<span class="badge bg-secondary bg-opacity-10 text-secondary border">Solo lectura</span>';

                const checkbox = isAdmin
                    ? `
                        <td class="ps-4">
                            <div class="form-check">
                                <input class="form-check-input check-item" type="checkbox" value="${a.id}" onchange="actualizarBotonesMasivos()">
                            </div>
                        </td>
                      `
                    : '';

                return `
                    <tr class="transition-all" style="cursor: default;">
                        ${checkbox}
                        <td class="ps-4 fw-bold text-muted">#${a.id}</td>
                        <td class="fw-bold" style="font-size: 1.05rem;">${a.nombre}</td>
                        <td class="text-center">${actions}</td>
                    </tr>
                `;
            }).join('');
            actualizarBotonesMasivos();
        })
        .catch(() => {
            const tbody = document.getElementById('tabla-agencias');
            tbody.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-danger">Error al cargar las agencias</td></tr>';
        });
}


function mostrarFormAgencia(id = null, nombre = '') {
    Swal.fire({
        title: id ? 'Editar Agencia' : 'Nueva Agencia',
        html: `
            <div class="mb-4 text-start mt-3">
                <label class="form-label fw-bold text-muted small text-uppercase mb-2" style="letter-spacing: 0.5px;"><i class="bi bi-building me-2 text-primary opacity-75"></i>Nombre de la Agencia *</label>
                <input type="text" id="agencia_nombre" class="form-control form-control-lg border-0 shadow-none" value="${nombre}" style="border-radius: 12px; font-size: 1.1rem; padding: 15px 20px; background: rgba(var(--primary-rgb), 0.05);" required autocomplete="off">
            </div>
        `,
        customClass: { 
            popup: 'rounded-4 border-0 shadow-lg',
            confirmButton: 'btn btn-primary px-4 py-2 rounded-pill',
            cancelButton: 'btn btn-secondary px-4 py-2 rounded-pill'
        },
        buttonsStyling: false,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonText: 'Guardar',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            const nom = document.getElementById('agencia_nombre').value.trim();
            if (!nom) {
                Swal.showValidationMessage('El nombre es obligatorio');
                return false;
            }
            return { id: id, nombre: nom };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            guardarAgencia(result.value.id, result.value.nombre);
        }
    });
}

function editarAgencia(id) {
    fetch('../controllers/AgenciaController.php?action=obtener&id=' + id)
        .then(r => r.json())
        .then(a => {
            mostrarFormAgencia(a.id, a.nombre);
        });
}

function guardarAgencia(id, nombre) {
    const formData = new FormData();
    formData.append('action', id ? 'editar' : 'crear');
    if (id) formData.append('id', id);
    formData.append('nombre', nombre);

    Swal.fire({ title: 'Guardando agencia...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

    fetch('../controllers/AgenciaController.php', { 
        method: 'POST', 
        body: formData,
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
    })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                cargarAgencias();
                Swal.fire('¡Guardado!', 'La agencia ha sido guardada', 'success');
            } else {
                Swal.fire('¡Error!', res.error || 'Error al guardar', 'error');
            }
        });
}

function eliminarAgencia(id, nombre) {
    Swal.fire({
        title: '¿Eliminar agencia?',
        text: '¿Seguro que deseas eliminar la agencia "' + nombre + '"? Se eliminarán también sus rutas y tarifas.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'eliminar');
            formData.append('id', id);
            Swal.fire({ title: 'Eliminando agencia...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
            
            fetch('../controllers/AgenciaController.php', { 
                method: 'POST', 
                body: formData,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
            })
                .then(r => r.json())
                .then(res => {
                    cargarAgencias();
                    
                    if (res.success) {
                        let html = `<p>La agencia <strong>${nombre}</strong> ha sido eliminada correctamente.</p>`;
                        
                        // Detalle de pueblos eliminados (Excel)
                        if (res.deleted_towns && res.deleted_towns.length > 0) {
                            html += `<div class="text-start mt-3 p-3 bg-danger bg-opacity-10 rounded-3 small border-start border-3 border-danger">
                                        <div class="fw-bold text-danger mb-1"><i class="bi bi-trash-fill me-2"></i>Pueblos eliminados (Origen Excel):</div>
                                        <div class="text-muted d-flex flex-wrap gap-1">
                                            ${res.deleted_towns.map(t => `<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">${t}</span>`).join('')}
                                        </div>
                                     </div>`;
                        }
                        
                        // Detalle de pueblos mantenidos (Manual/Compartido)
                        if (res.kept_towns && res.kept_towns.length > 0) {
                            html += `<div class="text-start mt-3 p-3 bg-primary bg-opacity-10 rounded-3 small border-start border-3 border-primary">
                                        <div class="fw-bold text-primary mb-1"><i class="bi bi-shield-lock-fill me-2"></i>Pueblos conservados:</div>
                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                            ${res.kept_towns.map(t => `
                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" title="Razón: ${t.razon}">${t.nombre}</span>
                                            `).join('')}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            <i class="bi bi-info-circle me-1"></i> Los pueblos creados manualmente o compartidos con otras agencias no se eliminan para proteger la integridad del sistema.
                                        </div>
                                     </div>`;
                        }

                        Swal.fire({
                            icon: 'success',
                            title: '¡Proceso Completado!',
                            html: html,
                            customClass: { 
                                popup: 'rounded-4 border-0 shadow-lg',
                                confirmButton: 'btn btn-primary px-4 py-2 rounded-pill' 
                            },
                            buttonsStyling: false
                        });
                    } else {
                        Swal.fire('Error', res.error || 'Ocurrió un error al eliminar.', 'error');
                    }
                });
        }
    });
}

function filtrarAgencias() {
    const input = document.getElementById('buscador_agencias').value.toLowerCase();
    const filas = document.querySelectorAll('#tabla-agencias tr');
    
    filas.forEach(fila => {
        // Verificar si la fila es la de "Cargando" o "No hay agencias"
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

function eliminarAgenciasMasivo() {
    const ids = Array.from(document.querySelectorAll('.check-item:checked')).map(c => c.value);
    if (ids.length === 0) return;

    Swal.fire({
        title: '¿Eliminar ' + ids.length + ' agencias?',
        text: 'Esta acción eliminará todas las agencias seleccionadas junto con sus rutas y tarifas. No se puede deshacer.',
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

            fetch('../controllers/AgenciaController.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    cargarAgencias();
                    document.getElementById('check-todo').checked = false;
                    
                    let html = `<p>Se han eliminado <strong>${res.count}</strong> agencias correctamente.</p>`;
                    
                    if (res.deleted_towns && res.deleted_towns.length > 0) {
                        html += `<div class="text-start mt-3 p-3 bg-danger bg-opacity-10 rounded-3 small border-start border-3 border-danger">
                                    <div class="fw-bold text-danger mb-1"><i class="bi bi-trash-fill me-2"></i>Pueblos eliminados (Origen Excel):</div>
                                    <div class="text-muted d-flex flex-wrap gap-1">
                                        ${res.deleted_towns.map(t => `<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">${t}</span>`).join('')}
                                    </div>
                                 </div>`;
                    }
                    
                    if (res.kept_towns && res.kept_towns.length > 0) {
                        html += `<div class="text-start mt-3 p-3 bg-primary bg-opacity-10 rounded-3 small border-start border-3 border-primary">
                                    <div class="fw-bold text-primary mb-1"><i class="bi bi-shield-lock-fill me-2"></i>Pueblos conservados:</div>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        ${res.kept_towns.map(t => `
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" title="Razón: ${t.razon}">${t.nombre}</span>
                                        `).join('')}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <i class="bi bi-info-circle me-1"></i> Los pueblos manuales o compartidos con otras agencias (que no están siendo eliminadas) se conservan.
                                    </div>
                                 </div>`;
                    }

                    Swal.fire({
                        icon: 'success',
                        title: '¡Eliminación Masiva Completada!',
                        html: html,
                        customClass: { 
                            popup: 'rounded-4 border-0 shadow-lg',
                            confirmButton: 'btn btn-primary px-4 py-2 rounded-pill' 
                        },
                        buttonsStyling: false
                    });
                } else {
                    Swal.fire('¡Error!', res.error || 'Error al eliminar', 'error');
                }
            });
        }
    });
}
</script>

<?php require_once 'layout/footer.php'; ?>

