<?php
require_once 'layout/header.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Acceso denegado.</div></div>";
    require_once 'layout/footer.php';
    exit;
}
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--primary);"><i class="bi bi-trash-fill me-2"></i>Papelera de Reciclaje</h4>
            <p class="text-muted mb-0">Restaura o elimina permanentemente los registros borrados (<span class="text-danger fw-bold">Solo Admin</span>)</p>
        </div>
    </div>

    <div class="card p-4">
        <!-- Pestañas (Tabs) -->
        <ul class="nav nav-tabs mb-4" id="trashTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="agencias-tab" data-bs-toggle="tab" data-bs-target="#agencias-panel" type="button" role="tab" aria-controls="agencias-panel" aria-selected="true" onclick="cargarPapelera('agencias')"><i class="bi bi-building me-2"></i>Agencias</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="rutas-tab" data-bs-toggle="tab" data-bs-target="#rutas-panel" type="button" role="tab" aria-controls="rutas-panel" aria-selected="false" onclick="cargarPapelera('rutas')"><i class="bi bi-signpost-2 me-2"></i>Rutas</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pueblos-tab" data-bs-toggle="tab" data-bs-target="#pueblos-panel" type="button" role="tab" aria-controls="pueblos-panel" aria-selected="false" onclick="cargarPapelera('pueblos')"><i class="bi bi-geo-alt me-2"></i>Pueblos</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="usuarios-tab" data-bs-toggle="tab" data-bs-target="#usuarios-panel" type="button" role="tab" aria-controls="usuarios-panel" aria-selected="false" onclick="cargarPapelera('usuarios')"><i class="bi bi-people me-2"></i>Usuarios</button>
            </li>
        </ul>

        <!-- Contenedor Único Dinámico -->
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr style="background-color: #f8fafc;" id="tabla-trash-head">
                        <th>ID</th>
                        <th>Detalle / Nombre</th>
                        <th>Fecha Eliminación</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tabla-trash-body">
                    <tr><td colspan="4" class="text-center py-4 text-muted">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
let currentEntity = 'agencias';

document.addEventListener('DOMContentLoaded', () => {
    cargarPapelera(currentEntity);
});

function cargarPapelera(entity) {
    currentEntity = entity;
    const tbody = document.getElementById('tabla-trash-body');
    const thead = document.getElementById('tabla-trash-head');
    
    // Adaptar las cabeceras dependiendo la entidad si es necesario
    if(entity === 'rutas') {
        thead.innerHTML = `<th>ID</th><th>Agencia</th><th>Ruta (Origen-Destino)</th><th>Eliminado el</th><th class="text-center">Acciones</th>`;
    } else {
        thead.innerHTML = `<th>ID</th><th>Nombre / Identificador</th><th>Eliminado el</th><th class="text-center">Acciones</th>`;
    }

    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">Cargando...</td></tr>';

    fetch('../controllers/TrashController.php?action=listar&entity=' + entity)
        .then(r => r.json())
        .then(data => {
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2"></i>La papelera está vacía para esta categoría</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(item => {
                let nombre = '';
                if(entity === 'agencias') nombre = item.nombre;
                if(entity === 'pueblos') nombre = item.nombre;
                if(entity === 'usuarios') nombre = item.usuario + ' (' + item.role + ')';
                
                let columnas = '';
                if(entity === 'rutas') {
                    columnas = `
                        <td>${item.id}</td>
                        <td class="fw-medium">${item.agencia_nombre || '(Agencia huérfana)'}</td>
                        <td>${item.origen} → ${item.destino}</td>
                        <td>${item.deleted_at}</td>
                    `;
                } else {
                    columnas = `
                        <td>${item.id}</td>
                        <td class="fw-medium">${nombre}</td>
                        <td><span class="badge bg-secondary">${item.deleted_at}</span></td>
                    `;
                }

                return `
                    <tr>
                        ${columnas}
                        <td class="text-center">
                            <button class="btn btn-sm text-white me-2 shadow-sm" style="background-color: var(--primary);" title="Restaurar" onclick="restaurarItem('${entity}', ${item.id})">
                                <i class="bi bi-arrow-return-left"></i> Restaurar
                            </button>
                            <button class="btn btn-sm btn-outline-danger shadow-sm" title="Eliminar definitivamente" onclick="eliminarDefinitivo('${entity}', ${item.id})">
                                <i class="bi bi-x-circle"></i> Destruir
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        })
        .catch(() => {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-danger">Error al cargar la papelera</td></tr>';
        });
}

function restaurarItem(entity, id) {
    Swal.fire({
        title: '¿Restaurar registro?',
        text: "El registro volverá a estar disponible en el sistema.",
        icon: 'info',
        showCancelButton: true,
        customClass: { confirmButton: 'btn btn-success px-4 py-2 rounded-pill', cancelButton: 'btn btn-secondary px-4 py-2 rounded-pill' },
        buttonsStyling: false,
        confirmButtonText: 'Sí, restaurar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'restaurar');
            formData.append('entity', entity);
            formData.append('id', id);

            Swal.fire({ title: 'Restaurando...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            fetch('../controllers/TrashController.php', { 
                method: 'POST', 
                body: formData,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
            })
                .then(r => r.json())
                .then(res => {
                    if(res.success) {
                        Swal.fire('¡Restaurado!', 'El registro fue restaurado exitosamente.', 'success');
                        cargarPapelera(currentEntity);
                    } else {
                        Swal.fire('Error', res.error || 'Error al restaurar', 'error');
                    }
                });
        }
    });
}

function eliminarDefinitivo(entity, id) {
    Swal.fire({
        title: '¿Eliminar permanentemente?',
        text: "Esta acción NO se puede deshacer. Los datos vinculados también se perderán definitivamente.",
        icon: 'warning',
        showCancelButton: true,
        customClass: { confirmButton: 'btn btn-danger px-4 py-2 rounded-pill', cancelButton: 'btn btn-secondary px-4 py-2 rounded-pill' },
        buttonsStyling: false,
        confirmButtonText: 'Sí, destruir',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'eliminar_definitivo');
            formData.append('entity', entity);
            formData.append('id', id);

            Swal.fire({ title: 'Eliminando permanentemente...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            fetch('../controllers/TrashController.php', { 
                method: 'POST', 
                body: formData,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
            })
                .then(r => r.json())
                .then(res => {
                    if(res.success) {
                        Swal.fire('¡Destruido!', 'El registro fue eliminado permanentemente.', 'success');
                        cargarPapelera(currentEntity);
                    } else {
                        Swal.fire('Error', res.error || 'Error al destruir', 'error');
                    }
                });
        }
    });
}
</script>

<?php require_once 'layout/footer.php'; ?>
