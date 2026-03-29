<?php require_once 'layout/header.php'; ?>

<div class="container-fluid py-4">
    <!-- Encabezado de la página -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 mb-lg-5 gap-4">
        <div>
            <h3 class="fw-bold mb-2" style="color: var(--primary); letter-spacing: -0.5px;"><i class="bi bi-geo-alt me-2 opacity-50"></i>Gestión de Pueblos / Ciudades</h3>
            <p class="text-muted mb-0" style="font-size: 1rem;">Administra los destinos y paradas intermedias</p>
        </div>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div class="d-flex gap-2">
                <button id="btn-eliminar-masivo" class="btn btn-outline-danger rounded-pill px-4 shadow-sm fw-bold transition-all d-none align-items-center" onclick="eliminarPueblosMasivo()" style="height: 48px;">
                    <i class="bi bi-trash me-2"></i> Eliminar <span id="count-seleccionados" class="ms-1 badge bg-danger">0</span>
                </button>
                <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold transition-all d-flex align-items-center" onclick="mostrarFormPueblo()" style="height: 48px;">
                    <i class="bi bi-plus-lg me-2"></i> Nuevo Pueblo / Ciudad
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
                    <input type="text" id="buscador_pueblos" class="form-control border-0 bg-transparent ps-2 shadow-none text-muted" placeholder="Filtrar por nombre..." onkeyup="filtrarPueblos()">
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
                            <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 60%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Nombre de Pueblo / Ciudad</th>
                            <th class="pb-3 text-center text-uppercase small fw-bold text-muted border-top-0" style="width: 30%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-pueblos">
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
document.addEventListener('DOMContentLoaded', cargarPueblos);

function cargarPueblos() {
    fetch('../controllers/PuebloController.php?action=listar')
        .then(r => r.json())
        .then(data => {
            const tbody = document.getElementById('tabla-pueblos');
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>No hay pueblos o ciudades registradas</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(p => {
                const actions = isAdmin ? `
                    <button class="btn btn-light text-primary rounded-circle shadow-sm border-0 me-2" style="width: 36px; height: 36px; padding: 0;" onclick="editarPueblo(${p.id}, '${p.nombre.replace(/'/g, "\\'")}')" title="Editar"><i class="bi bi-pencil-fill"></i></button>
                    <button class="btn btn-light text-danger rounded-circle shadow-sm border-0" style="width: 36px; height: 36px; padding: 0;" onclick="eliminarPueblo(${p.id}, '${p.nombre.replace(/'/g, "\\'")}')" title="Eliminar"><i class="bi bi-trash-fill"></i></button>
                ` : '<span class="badge bg-secondary bg-opacity-10 text-secondary border">Solo lectura</span>';
                
                const checkbox = isAdmin
                    ? `
                        <td class="ps-4">
                            <div class="form-check">
                                <input class="form-check-input check-item" type="checkbox" value="${p.id}" onchange="actualizarBotonesMasivos()">
                            </div>
                        </td>
                      `
                    : '';

                return `
                <tr class="transition-all" style="cursor: default;">
                    ${checkbox}
                    <td class="ps-4 fw-bold text-muted">#${p.id}</td>
                    <td class="fw-bold" style="font-size: 1.05rem;"><i class="bi bi-geo-alt text-primary me-2 opacity-50"></i>${p.nombre}</td>
                    <td class="text-center">${actions}</td>
                </tr>
                `;
            }).join('');
            actualizarBotonesMasivos();
        })
        .catch(() => {
            const tbody = document.getElementById('tabla-pueblos');
            tbody.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-danger">Error al cargar los pueblos</td></tr>';
        });
}

function mostrarFormPueblo(id = null, nombre = '') {
    Swal.fire({
        title: id ? 'Editar Pueblo / Ciudad' : 'Nuevo Pueblo / Ciudad',
        html: `
            <div class="mb-4 text-start mt-3">
                <label class="form-label fw-bold text-muted small text-uppercase mb-2" style="letter-spacing: 0.5px;"><i class="bi bi-geo-alt me-2 text-primary opacity-75"></i>Nombre del Destino *</label>
                <input type="text" id="pueblo_nombre" class="form-control form-control-lg border-0 shadow-none" value="${nombre}" style="border-radius: 12px; font-size: 1.1rem; padding: 15px 20px; background: rgba(var(--primary-rgb), 0.05);" required autocomplete="off">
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
            const nom = document.getElementById('pueblo_nombre').value.trim();
            if (!nom) {
                Swal.showValidationMessage('El nombre es obligatorio');
                return false;
            }
            return { id: id, nombre: nom };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            guardarPueblo(result.value.id, result.value.nombre);
        }
    });
}

function editarPueblo(id, nombre) {
    mostrarFormPueblo(id, nombre);
}

function guardarPueblo(id, nombre) {
    const fd = new FormData();
    fd.append('action', id ? 'editar' : 'crear');
    if (id) fd.append('id', id);
    fd.append('nombre', nombre);

    Swal.fire({ title: 'Guardando pueblo...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

    fetch('../controllers/PuebloController.php', { 
        method: 'POST', 
        body: fd,
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
    })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                cargarPueblos();
                Swal.fire('¡Guardado!', 'El pueblo ha sido guardado', 'success');
            } else Swal.fire('Error', res.error || 'Error al guardar', 'error');
        });
}

function eliminarPueblo(id, nombre) {
    Swal.fire({
        title: '¿Eliminar pueblo / ciudad?',
        text: '¿Seguro que deseas eliminar "' + nombre + '"?',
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
            
            Swal.fire({ title: 'Eliminando pueblo...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
            
            fetch('../controllers/PuebloController.php', { 
                method: 'POST', 
                body: fd,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
            })
                .then(() => {
                    cargarPueblos();
                    Swal.fire('¡Eliminado!', 'El pueblo ha sido eliminado.', 'success');
                });
        }
    });
}
function filtrarPueblos() {
    const input = document.getElementById('buscador_pueblos').value.toLowerCase();
    const filas = document.querySelectorAll('#tabla-pueblos tr');
    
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

function eliminarPueblosMasivo() {
    const ids = Array.from(document.querySelectorAll('.check-item:checked')).map(c => c.value);
    if (ids.length === 0) return;

    Swal.fire({
        title: '¿Eliminar ' + ids.length + ' pueblos?',
        text: 'Esta acción eliminará todos los pueblos seleccionados. No se puede deshacer.',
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

            fetch('../controllers/PuebloController.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    cargarPueblos();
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
