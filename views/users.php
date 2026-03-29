<?php require_once 'layout/header.php'; ?>

<div class="container-fluid py-4">
    <!-- Encabezado de la página -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 mb-lg-5 gap-4">
        <div>
            <h3 class="fw-bold mb-2" style="color: var(--text); letter-spacing: -0.5px;"><i class="bi bi-people me-2 text-primary opacity-75"></i>Gestión de Usuarios</h3>
            <p class="text-muted mb-0" style="font-size: 1rem;">Administra los accesos y credenciales del sistema</p>
        </div>
        <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold transition-all d-flex align-items-center" onclick="mostrarFormUsuario()" style="height: 48px;">
            <i class="bi bi-person-plus-fill me-2"></i> Nuevo Usuario
        </button>
    </div>

    <!-- Filtro y Búsqueda -->
    <div class="card p-4 mb-4 shadow-sm border-0" style="border-radius: 20px; background: linear-gradient(135deg, var(--card-bg) 0%, rgba(59, 130, 246, 0.04) 100%);">
        <div class="row align-items-center">
            <div class="col-md-5">
                <label class="form-label fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 0.5px;"><i class="bi bi-search me-2 text-primary opacity-75"></i>Buscador Rápido</label>
                <div class="input-group input-group-lg shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); background: var(--body-bg);">
                    <span class="input-group-text bg-transparent border-0 text-muted ps-4 pe-2"><i class="bi bi-search"></i></span>
                    <input type="text" id="buscador_usuarios" class="form-control border-0 bg-transparent ps-2 shadow-none text-muted" placeholder="Filtrar por usuario o rol..." onkeyup="filtrarUsuarios()">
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
                            <th class="ps-4 pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 10%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">ID</th>
                            <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 30%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Usuario / Nickname</th>
                            <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 20%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Nivel de Acceso</th>
                            <th class="pb-3 text-uppercase small fw-bold text-muted border-top-0" style="width: 25%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Fecha de Creación</th>
                            <th class="pb-3 text-center text-uppercase small fw-bold text-muted border-top-0" style="width: 15%; letter-spacing: 1px; border-bottom: 2px solid rgba(0,0,0,0.05);">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-usuarios">
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5 border-bottom-0">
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
    document.addEventListener('DOMContentLoaded', cargarUsuarios);

    function cargarUsuarios() {
        const tbody = document.getElementById('tabla-usuarios');
        fetch('../controllers/UserController.php?action=listar')
            .then(r => r.json())
            .then(data => {
                if (!data || data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>No hay usuarios registrados</td></tr>';
                    return;
                }
                tbody.innerHTML = data.map(u => {
                    const badgeRol = u.role === 'admin' 
                        ? '<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2" style="border-radius: 8px;">Administrador</span>' 
                        : '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2" style="border-radius: 8px;">Usuario Estándar</span>';
                    
                    return `
                    <tr class="transition-all" style="cursor: default;">
                        <td class="ps-4 fw-bold text-muted">#${u.id}</td>
                        <td class="fw-bold" style="font-size: 1.05rem;"><i class="bi bi-person-circle text-primary me-2 opacity-50"></i>${u.usuario}</td>
                        <td>${badgeRol}</td>
                        <td class="text-muted"><i class="bi bi-calendar3 me-2 opacity-50"></i>${u.created_at || 'N/A'}</td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-danger border-0 rounded-circle p-2 shadow-sm" onclick="eliminarUsuario(${u.id}, '${u.usuario.replace(/'/g, "\\'")}')" title="Eliminar Acceso">
                                <i class="bi bi-person-x-fill fs-5"></i>
                            </button>
                        </td>
                    </tr>`;
                }).join('');
            }).catch(e => {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-5 text-danger">Error al cargar datos</td></tr>';
            });
    }

    function mostrarFormUsuario() {
        Swal.fire({
            title: 'Nuevo Usuario',
            html: `
                <div class="text-start">
                    <label class="form-label fw-bold small text-uppercase mb-2 opacity-75" style="letter-spacing: 0.5px;">Usuario / Nickname</label>
                    <input type="text" id="usuario_nombre" class="form-control mb-4 shadow-sm border-0 py-3" placeholder="Ej. juan perez" 
                        style="border-radius: 12px; background: rgba(var(--primary-rgb), 0.05);">
                    
                    <label class="form-label fw-bold small text-uppercase mb-2 opacity-75" style="letter-spacing: 0.5px;">Contraseña Provisional</label>
                    <input type="password" id="usuario_password" class="form-control mb-4 shadow-sm border-0 py-3" placeholder="••••••••" 
                        style="border-radius: 12px; background: rgba(var(--primary-rgb), 0.05);">
                    
                    <label class="form-label fw-bold small text-uppercase mb-2 opacity-75" style="letter-spacing: 0.5px;">Nivel de Acceso</label>
                    <select id="usuario_rol" class="form-select shadow-sm border-0 py-3" 
                        style="border-radius: 12px; background: rgba(var(--primary-rgb), 0.05);">
                        <option value="user">Usuario Estándar (Lectura)</option>
                        <option value="admin">Administrador (Total)</option>
                    </select>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Crear Acceso',
            cancelButtonText: 'Cancelar',
            customClass: { confirmButton: 'btn btn-primary px-4 py-2 rounded-pill', cancelButton: 'btn btn-secondary px-4 py-2 rounded-pill' },
            preConfirm: () => {
                const user = document.getElementById('usuario_nombre').value.trim();
                const pass = document.getElementById('usuario_password').value;
                const rol = document.getElementById('usuario_rol').value;

                if (!user || !pass) {
                    Swal.showValidationMessage('Usuario y contraseña son obligatorios');
                    return false;
                }
                return { usuario: user, password: pass, role: rol };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                guardarUsuario(result.value.usuario, result.value.password, result.value.role);
            }
        });
    }

    function guardarUsuario(usuario, password, role) {
        const formData = new FormData();
        formData.append('action', 'crear');
        formData.append('usuario', usuario);
        formData.append('password', password);
        formData.append('role', role);

        Swal.fire({ title: 'Guardando usuario...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

        fetch('../controllers/UserController.php', { 
            method: 'POST', 
            body: formData,
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
        })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    cargarUsuarios();
                    Swal.fire('¡Guardado!', 'El usuario ha sido creado', 'success');
                } else {
                    Swal.fire('¡Error!', res.error || 'Error al guardar', 'error');
                }
            });
    }

    function eliminarUsuario(id, usuario) {
        Swal.fire({
            title: '¿Eliminar usuario?',
            text: '¿Seguro que deseas eliminar al usuario "' + usuario + '"?',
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

                Swal.fire({ title: 'Eliminando usuario...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

                fetch('../controllers/UserController.php', { 
                    method: 'POST', 
                    body: formData,
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
                })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            cargarUsuarios();
                            Swal.fire('¡Eliminado!', 'El usuario ha sido eliminado.', 'success');
                        } else {
                            Swal.fire('¡Error!', res.error || 'Error al eliminar', 'error');
                        }
                    });
            }
        });
    }

    function filtrarUsuarios() {
        const input = document.getElementById('buscador_usuarios').value.toLowerCase();
        const filas = document.querySelectorAll('#tabla-usuarios tr');
        filas.forEach(f => {
            if (f.cells.length === 1) return;
            f.style.display = f.textContent.toLowerCase().includes(input) ? '' : 'none';
        });
    }
</script>

<?php require_once 'layout/footer.php'; ?>
