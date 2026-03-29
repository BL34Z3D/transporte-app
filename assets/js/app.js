/**
 * SGT - Sistema de Gestión de Tarifas
 * JavaScript principal con AJAX
 */

document.addEventListener('DOMContentLoaded', () => {
    // Configuración global de CSRF para jQuery
    if (window.jQuery) {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
    }

    // Token para fetch
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    // Interceptar el cierre de sesión para mostrar animación de carga
    const logoutBtn = document.querySelector('a[href*="action=logout"]');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const href = this.getAttribute('href');
            const userName = document.querySelector('.sidebar-footer .fw-bold')?.textContent || '';
            Swal.fire({
                title: '¡Hasta pronto' + (userName ? ', ' + userName : '') + '!',
                html: 'Saliendo de forma segura...',
                icon: 'success',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            setTimeout(() => { window.location.href = href; }, 1500); 
        });
    }

    const agenciaSelect = document.getElementById('agencia_id');
    const rutaSelect    = document.getElementById('ruta_id');
    const puebloSearch  = document.getElementById('buscar_pueblo_filtro');

    // Inicializar Select2 en rutas (modal) si existe
    if (document.getElementById('filtro_agencia') && window.jQuery) {
        $('#filtro_agencia').select2({ theme: 'bootstrap-5', width: '100%' });
    }
    if (document.getElementById('ruta_agencia_id') && window.jQuery) {
        $('#ruta_agencia_id').select2({ theme: 'bootstrap-5', width: '100%', dropdownParent: $('#modalRuta') });
    }

    // Solo en dashboard
    if (!agenciaSelect) return;

    // Cargar agencias al inicio
    fetch(`../controllers/AgenciaController.php?action=listar&_t=${Date.now()}`, {
        headers: { 'X-CSRF-TOKEN': getCsrfToken() }
    })

        .then(r => r.json())
        .then(data => {
            agenciaSelect.innerHTML = '<option value="">-- Seleccione Agencia --</option>';
            data.forEach(a => {
                agenciaSelect.innerHTML += `<option value="${a.id}">${a.nombre}</option>`;
            });
            
            if (window.jQuery) {
                $('#agencia_id').select2({ theme: 'bootstrap-5', width: '100%' });
                $('#ruta_id').select2({ theme: 'bootstrap-5', width: '100%' });

                $('#agencia_id').on('select2:select', function (e) { document.getElementById('agencia_id').dispatchEvent(new Event('change')); });
                $('#ruta_id').on('select2:select', function (e) { document.getElementById('ruta_id').dispatchEvent(new Event('change')); });
                
                $('#agencia_id').on('select2:unselect select2:clear', function (e) { 
                    document.getElementById('agencia_id').value = ''; 
                    document.getElementById('agencia_id').dispatchEvent(new Event('change')); 
                });
                $('#ruta_id').on('select2:unselect select2:clear', function (e) { 
                    document.getElementById('ruta_id').value = ''; 
                    document.getElementById('ruta_id').dispatchEvent(new Event('change')); 
                });
            }
        });

    // Al cambiar agencia → cargar rutas (AJAX sin recargar)
    agenciaSelect.addEventListener('change', (e) => {
        const agenciaId = e.target.value;

        if (!agenciaId) {
            rutaSelect.disabled = true;
            rutaSelect.innerHTML = '<option value="">-- Esperando selección --</option>';
            if (puebloSearch) {
                puebloSearch.disabled = true;
                puebloSearch.value = '';
            }
            if (window.jQuery) $('#ruta_id').val('').trigger('change.select2');
            limpiarTabla();
            return;
        }

        // Habilitar buscador de pueblos
        if (puebloSearch) {
            puebloSearch.disabled = false;
            puebloSearch.value = '';
        }

        fetch(`../controllers/RutaController.php?action=por_agencia&agencia_id=${agenciaId}&_t=${Date.now()}`, {
            headers: { 'X-CSRF-TOKEN': getCsrfToken() }
        })

            .then(r => r.json())
            .then(rutas => {
                rutaSelect.disabled = false;
                rutaSelect.innerHTML = '<option value="">-- Seleccione Ruta --</option>';
                rutas.forEach(r => {
                    rutaSelect.innerHTML += `<option value="${r.id}">${r.origen} → ${r.destino}</option>`;
                });
                if (window.jQuery) {
                    $('#ruta_id').trigger('change.select2');
                }
                limpiarTabla();
            });
    });

    // Filtro por pueblo
    if (puebloSearch) {
        const clearBtn = document.getElementById('btn-clear-search');
        let timeout = null;

        puebloSearch.addEventListener('input', (e) => {
            clearTimeout(timeout);
            const pueblo = e.target.value.trim();
            const agenciaId = agenciaSelect.value;
            
            // Mostrar/Ocultar botón de limpiar
            if (clearBtn) clearBtn.style.display = pueblo.length > 0 ? 'block' : 'none';

            if (pueblo.length < 3) {
                if (pueblo.length === 0) {
                    // Si limpia el campo, recargar todas las rutas de la agencia
                    agenciaSelect.dispatchEvent(new Event('change'));
                }
                return;
            }

            timeout = setTimeout(() => {
                fetch(`../controllers/RutaController.php?action=por_pueblo&agencia_id=${agenciaId}&pueblo=${pueblo}&_t=${Date.now()}`, {
                    headers: { 'X-CSRF-TOKEN': getCsrfToken() }
                })
                .then(r => r.json())
                .then(rutas => {
                    rutaSelect.innerHTML = rutas.length > 0 
                        ? '<option value="">-- Seleccione Ruta Encontrada --</option>'
                        : '<option value="">-- No se encontraron rutas --</option>';
                    
                    rutas.forEach(r => {
                        rutaSelect.innerHTML += `<option value="${r.id}">${r.origen} → ${r.destino}</option>`;
                    });
                    
                    if (window.jQuery) $('#ruta_id').trigger('change.select2');
                    limpiarTabla();
                });
            }, 300);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                puebloSearch.value = '';
                clearBtn.style.display = 'none';
                agenciaSelect.dispatchEvent(new Event('change'));
                puebloSearch.focus();
            });
        }
    }

    // Al cambiar ruta → cargar pueblos y tarifas (AJAX sin recargar)
    rutaSelect.addEventListener('change', (e) => {
        const rutaId = e.target.value;
        
        if (!rutaId) {
            limpiarTabla();
            return;
        }

        // Mostrar botón de administrar paradas si es admin
        if (typeof isAdmin !== 'undefined' && isAdmin) {
            const btnAd = document.getElementById('btn-admin-paradas');
            if (btnAd) btnAd.style.display = 'inline-block';
        }

        fetch(`../controllers/PuebloController.php?action=por_ruta&ruta_id=${rutaId}&_t=${Date.now()}`, {
            headers: { 'X-CSRF-TOKEN': getCsrfToken() }
        })

            .then(r => r.json())
            .then(pueblos => {
                const tbody = document.getElementById('tabla-tarifas');
                const badge = document.getElementById('badge-total');
                const printInfo = document.getElementById('print-ruta-info');

                if (printInfo) {
                    const agNombre = document.getElementById('agencia_id').options[document.getElementById('agencia_id').selectedIndex]?.text || '';
                    const rtNombre = rutaSelect.options[rutaSelect.selectedIndex]?.text || '';
                    printInfo.textContent = `Agencia: ${agNombre} | Ruta: ${rtNombre}`;
                }

                if (pueblos.length === 0) {
                    let colspan = (typeof isAdmin !== 'undefined' && isAdmin) ? 5 : 4;
                    tbody.innerHTML = `<tr><td colspan="${colspan}" class="text-center py-4 text-muted">No hay pueblos en esta ruta</td></tr>`;
                    badge.textContent = '';
                    return;
                }

                badge.textContent = pueblos.length + ' parada(s)';

                // Mostrar info de la Agencia (Sólo una vez arriba)
                const infoBox = document.getElementById('agencia-info-box');
                if (pueblos.length > 0 && pueblos[0].agencia_nombre) {
                    const p0 = pueblos[0];
                    infoBox.innerHTML = `
                        <div class="alert alert-info border-0 shadow-sm d-flex align-items-center justify-content-between p-3" style="border-radius: 15px; background: rgba(59, 130, 246, 0.05); border: 1px solid rgba(59, 130, 246, 0.1) !important;">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 45px; height: 45px;">
                                    <i class="bi bi-building fs-5"></i>
                                </div>
                                <div>
                                    <span class="text-muted small fw-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">Empresa / Taquilla</span>
                                    <h5 class="mb-0 fw-bold text-primary" style="letter-spacing: -0.5px;">${p0.agencia_nombre}</h5>
                                </div>
                            </div>
                            ${p0.agencia_whatsapp ? `
                            <a href="https://wa.me/57${p0.agencia_whatsapp.replace(/\D/g,'')}" target="_blank" class="btn btn-success fw-bold rounded-pill px-4 shadow-sm border-0" style="background: #25D366; transition: transform 0.2s;">
                                <i class="bi bi-whatsapp me-2"></i> Contactar Taquilla
                            </a>` : ''}
                        </div>
                    `;
                    infoBox.classList.remove('d-none');
                } else {
                    infoBox.classList.add('d-none');
                }

                tbody.innerHTML = pueblos.map((p, i) => {
                    let actionsHtml = '';
                    if (typeof isAdmin !== 'undefined' && isAdmin) {
                        actionsHtml = `
                        <td class="text-center hide-on-print">
                            <button class="btn btn-sm btn-outline-primary" onclick="abrirModalTarifa(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio_base}, ${p.precio_max})">
                                <i class="bi bi-pencil"></i>
                            </button>
                        </td>`;
                    }
                    
                    return `
                    <tr class="fila-tarifa" data-base="${p.precio_base}" data-max="${p.precio_max}">
                        <td class="hide-on-print">${i + 1}</td>
                        <td class="fw-medium">
                            <button class="btn btn-sm text-primary p-0 me-2 hide-on-print" onclick="verMapa('${p.nombre.replace(/'/g, "\\'")}')" title="Ver mapa">
                                <i class="bi bi-geo-alt-fill"></i>
                            </button>
                            ${p.nombre}
                        </td>
                        <td class="text-end precio-calculado val-min fw-bold hide-on-print" style="font-size: 1.05rem;">$${formatNumber(p.precio_base)}</td>
                        <td class="text-end precio-calculado val-max fw-bold" style="font-size: 1.05rem;">$${formatNumber(p.precio_max)}</td>
                        ${actionsHtml}
                    </tr>
                `;
                }).join('');

                // Aplicar porcentajes si ya hay valores
                calcularTarifas();
                
                // Actualizar gráfico si es necesario
                renderChartRutas();
            });
    });

    // Cargar gráfico inicial si estamos en dashboard
    if (document.getElementById('chartRutas')) {
        renderChartRutas();
        cargarStatsGlobales();
    }
});

function cargarStatsGlobales() {
    fetch('../controllers/DashboardController.php?action=stats')
        .then(r => r.json())
        .then(data => {
            if (data.error) return;
            document.getElementById('global-agencias').textContent = data.agencias;
            document.getElementById('global-rutas').textContent = data.rutas;
            document.getElementById('global-pueblos').textContent = data.pueblos;
            document.getElementById('global-usuarios').textContent = data.usuarios;
        });
}

let myChart = null;
function renderChartRutas() {
    const ctx = document.getElementById('chartRutas');
    if (!ctx) return;

    // Obtener datos del controlador de agencias para el gráfico
    fetch('../controllers/RutaController.php?action=listar', {
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') }
    })
    .then(r => r.json())
    .then(rutas => {
        const counts = {};
        rutas.forEach(r => {
            counts[r.agencia_nombre] = (counts[r.agencia_nombre] || 0) + 1;
        });

        const labels = Object.keys(counts);
        const data = Object.values(counts);

        if (myChart) myChart.destroy();
        myChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#06b6d4'],
                    borderWidth: 0,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20, font: { family: 'Inter', size: 11 } } },
                    tooltip: { backgroundColor: '#1e293b', padding: 12, cornerRadius: 10, titleFont: { size: 14 } }
                },
                cutout: '70%'
            }
        });
    });
}

/**
 * Recalcular tarifas con porcentajes en tiempo real
 * precio_min = precio_base + (precio_base * porcentaje_min / 100)
 * precio_max = precio_max_base + (precio_max_base * porcentaje_max / 100)
 */
function calcularTarifas() {
    const pMin = parseFloat(document.getElementById('porcentaje_min').value) || 0;
    const pMax = parseFloat(document.getElementById('porcentaje_max').value) || 0;

    let maxBase = 0;
    let sumBase = 0;
    let count = 0;

    document.querySelectorAll('.fila-tarifa').forEach(fila => {
        const base    = parseFloat(fila.dataset.base) || 0;
        const filaMaxBase = parseFloat(fila.dataset.max) || 0;

        const min = base + (base * pMin / 100);
        const max = filaMaxBase + (filaMaxBase * pMax / 100);

        if (max > maxBase) maxBase = max;
        sumBase += min;
        count++;

        const tdMin = fila.querySelector('.val-min');
        const tdMax = fila.querySelector('.val-max');

        tdMin.className = 'text-end val-min fw-bold hide-on-print';
        tdMin.style.fontSize = '1.05rem';
        if (pMin > 0) tdMin.innerHTML = `<span class="badge bg-success bg-opacity-10 text-success px-2 py-1 fs-6" style="border: 1px solid rgba(25, 135, 84, 0.2);"><i class="bi bi-arrow-up-short"></i> $${formatNumber(min)}</span>`;
        else if (pMin < 0) tdMin.innerHTML = `<span class="badge bg-danger bg-opacity-10 text-danger px-2 py-1 fs-6" style="border: 1px solid rgba(220, 53, 69, 0.2);"><i class="bi bi-arrow-down-short"></i> $${formatNumber(min)}</span>`;
        else { tdMin.textContent = '$' + formatNumber(min); tdMin.classList.add('precio-calculado'); }

        tdMax.className = 'text-end val-max fw-bold';
        tdMax.style.fontSize = '1.05rem';
        if (pMax > 0) tdMax.innerHTML = `<span class="badge bg-success bg-opacity-10 text-success px-2 py-1 fs-6" style="border: 1px solid rgba(25, 135, 84, 0.2);"><i class="bi bi-arrow-up-short"></i> $${formatNumber(max)}</span>`;
        else if (pMax < 0) tdMax.innerHTML = `<span class="badge bg-danger bg-opacity-10 text-danger px-2 py-1 fs-6" style="border: 1px solid rgba(220, 53, 69, 0.2);"><i class="bi bi-arrow-down-short"></i> $${formatNumber(max)}</span>`;
        else { tdMax.textContent = '$' + formatNumber(max); tdMax.classList.add('precio-calculado'); }
    });

    // Actualizar Tarjetas Analíticas
    const statsRow = document.getElementById('tarjetas-estadisticas');
    if (statsRow) {
        if (count > 0) {
            statsRow.style.display = 'flex';
            document.getElementById('stat-destinos').textContent = count;
            document.getElementById('stat-max-precio').textContent = '$' + formatNumber(maxBase);
            document.getElementById('stat-avg-precio').textContent = '$' + formatNumber(Math.round(sumBase / count));
        } else {
            statsRow.style.display = 'none';
        }
    }
}

function formatNumber(num) {
    return parseFloat(num).toLocaleString('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function limpiarTabla() {
    const tbody = document.getElementById('tabla-tarifas');
    const badge = document.getElementById('badge-total');
    
    // Ocultar tarjetas y botones
    const btnAd = document.getElementById('btn-admin-paradas');
    if (btnAd) btnAd.style.display = 'none';

    const reqBtnImprimir = document.getElementById('btn-imprimir');
    if(reqBtnImprimir) reqBtnImprimir.classList.add('d-none');
    
    const statsRow = document.getElementById('tarjetas-estadisticas');
    if (statsRow) statsRow.style.display = 'none';

    if (tbody) {
        tbody.innerHTML = `
        <tr>
            <td colspan="5" class="text-center text-muted py-5 border-bottom-0">
                <div class="py-5">
                    <i class="bi bi-inbox text-muted opacity-25 d-block mb-4" style="font-size: 4.5rem;"></i>
                    <h4 class="fw-semibold text-secondary mb-2" style="letter-spacing: -0.5px;">Aún no existen datos renderizados</h4>
                    <p class="text-muted fs-6">Por favor selecciona la Agencia y la Ruta en la consola central.</p>
                </div>
            </td>
        </tr>`;
    }
    if (badge) badge.textContent = '';
}

// Funciones para Admin: Editar Tarifas
function abrirModalTarifa(puebloId, puebloNombre, precioBase, precioMax) {
    Swal.fire({
        title: 'Editar Tarifa',
        html: `
            <div class="mb-3 text-center">
                <span class="fs-5 fw-bold" style="color: var(--accent);">${puebloNombre}</span>
            </div>
            <div class="mb-3 text-start">
                <label class="form-label fw-medium w-100">Precio Base ($) *</label>
                <input type="number" id="tarifa_precio_base" class="form-control" step="1" min="0" value="${precioBase || 0}" style="border: 1px solid #e2e8f0;" required>
            </div>
            <div class="mb-3 text-start">
                <label class="form-label fw-medium w-100">Precio Máximo Base ($) *</label>
                <input type="number" id="tarifa_precio_max" class="form-control" step="1" min="0" value="${precioMax || 0}" style="border: 1px solid #e2e8f0;" required>
                <small class="text-muted mt-1 d-block">Precio considerado para temporadas altas o máximos.</small>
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
        confirmButtonText: 'Guardar Tarifas',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            const base = document.getElementById('tarifa_precio_base').value;
            const max = document.getElementById('tarifa_precio_max').value;
            if (base === '' || max === '') {
                Swal.showValidationMessage('Todos los precios son obligatorios');
                return false;
            }
            return { pueblo_id: puebloId, precio_base: base, precio_max: max };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            guardarTarifa(result.value);
        }
    });
}

function guardarTarifa(data) {
    const rutaId = document.getElementById('ruta_id').value;
    
    const payload = {
        action: 'guardar',
        ruta_id: rutaId,
        pueblo_id: data.pueblo_id,
        precio_base: data.precio_base,
        precio_max: data.precio_max
    };
    
    Swal.fire({ title: 'Guardando tarifa...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

    // Cambiamos a jQuery AJAX para mayor compatibilidad
    $.ajax({
        url: `../controllers/TarifaController.php?_t=${Date.now()}`,
        type: 'POST',
        data: payload,
        dataType: 'json',
        success: function(res) {
            Swal.close();
            if (res.success) {
                // ACTUALIZACIÓN INSTANTÁNEA (Optimistic/Sync UI)
                // Buscamos la fila que se acaba de editar
                const filas = document.querySelectorAll('.fila-tarifa');
                let filaEditada = null;
                
                filas.forEach(f => {
                    // El onclick del botón contiene el puebloId
                    const btn = f.querySelector('button[onclick*="abrirModalTarifa"]');
                    if (btn && btn.getAttribute('onclick').includes(payload.pueblo_id + ',')) {
                        filaEditada = f;
                    }
                });

                if (filaEditada) {
                    // Actualizar atributos de datos para calcularTarifas()
                    filaEditada.dataset.base = payload.precio_base;
                    filaEditada.dataset.max = payload.precio_max;
                    
                    // Actualizar el botón Pencil con los nuevos valores para que la próxima edición sea correcta
                    const btnPencil = filaEditada.querySelector('button[onclick*="abrirModalTarifa"]');
                    if (btnPencil) {
                        const puebloNombre = btnPencil.getAttribute('onclick').split("'")[1];
                        btnPencil.setAttribute('onclick', `abrirModalTarifa(${payload.pueblo_id}, '${puebloNombre}', ${payload.precio_base}, ${payload.precio_max})`);
                    }

                    // Recalcular visualmente la fila y los stats
                    calcularTarifas();
                }

                Swal.fire({
                    title: '¡Tarifa Guardada!',
                    text: 'Los precios se han actualizado en pantalla.',
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });

                // De todas formas disparamos el refresh de fondo por si acaso
                $('#ruta_id').trigger('change');
            } else {
                Swal.fire('¡Error!', res.error || 'Error desconocido al guardar', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error("AJAX Error:", error, xhr.responseText);
            Swal.fire('Error Crítico', 'No se pudo contactar al servidor o el archivo no existe. Código: ' + xhr.status, 'error');
        }
    });
}

function filtrarPueblosDash() {
    const input = document.getElementById('buscador_pueblos_dash').value.toLowerCase();
    const filas = document.querySelectorAll('#tabla-tarifas tr.fila-tarifa');
    
    filas.forEach(fila => {
        const textoFila = fila.textContent.toLowerCase();
        fila.style.display = textoFila.includes(input) ? '' : 'none';
    });
}

// Funciones de Mapa con Leaflet
let leafletMap = null;
let leafletMarker = null;

function verMapa(puebloNombre) {
    const container = document.getElementById('map-container');
    if (!container) return;

    document.getElementById('modalMapaTitle').textContent = `Ubicación: ${puebloNombre}`;
    
    const modal = new bootstrap.Modal(document.getElementById('modalMapa'));
    modal.show();

    // Esperar a que el modal se muestre para inicializar el mapa (necesita dimensiones reales)
    document.getElementById('modalMapa').addEventListener('shown.bs.modal', function onShow() {
        if (!leafletMap) {
            leafletMap = L.map('map-container').setView([9.3047, -75.3978], 13); // Default Colombia/Sucre
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(leafletMap);
        }

        // Buscar coordenadas vía Nominatim (Geocoding gratuito)
        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(puebloNombre + ', Colombia')}`)
            .then(r => r.json())
            .then(data => {
                if (data && data.length > 0) {
                    const lat = parseFloat(data[0].lat);
                    const lon = parseFloat(data[0].lon);
                    
                    leafletMap.setView([lat, lon], 13);
                    
                    if (leafletMarker) leafletMap.removeLayer(leafletMarker);
                    leafletMarker = L.marker([lat, lon]).addTo(leafletMap)
                        .bindPopup(`<b>${puebloNombre}</b>`)
                        .openPopup();
                    
                    // Asegurar re-renderizado correcto
                    setTimeout(() => leafletMap.invalidateSize(), 200);
                }
            });
        
        // Quitar el listener para que no se duplique
        document.getElementById('modalMapa').removeEventListener('shown.bs.modal', onShow);
    }, { once: true });
}

// Funciones Administrar Paradas
function abrirModalAdminParadas() {
    const rutaId = document.getElementById('ruta_id').value;
    if (!rutaId) return;

    fetch(`../controllers/PuebloController.php?action=por_ruta&ruta_id=${rutaId}`, {
        headers: { 'X-CSRF-TOKEN': getCsrfToken() }
    })

        .then(r => r.json())
        .then(pueblos => {
            const tbody = document.getElementById('lista-admin-paradas');
            tbody.innerHTML = pueblos.map((p, i) => `
                <tr data-id="${p.id}" style="cursor: grab;" title="Arrastra para mover o usa las flechas">
                    <td class="orden-idx fw-bold text-muted">${i + 1}</td>
                    <td>${p.nombre}</td>
                    <td>
                        <input type="number" class="form-control form-control-sm rounded-pill dist-input shadow-none" value="${p.distancia_km || 0}" step="0.1" style="width: 90px; border-color: rgba(0,0,0,0.1);">
                    </td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm rounded-pill shadow-sm">
                            <button class="btn btn-light" title="Subir" onclick="moverParada(this, -1)"><i class="bi bi-chevron-up"></i></button>
                            <button class="btn btn-light" title="Bajar" onclick="moverParada(this, 1)"><i class="bi bi-chevron-down"></i></button>
                            <button class="btn btn-danger text-white" title="Quitar de la ruta" onclick="eliminarParadaRuta(${p.id})"><i class="bi bi-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `).join('');

            // Iniciar Select2
            if (!$('#Select_Buscador_PuebloGlobal').hasClass("select2-hidden-accessible")) {
                $('#Select_Buscador_PuebloGlobal').select2({ theme: 'bootstrap-5', width: '100%', dropdownParent: $('#modalAdminParadas') });
                fetch(`../controllers/PuebloController.php?action=listar`, {
                    headers: { 'X-CSRF-TOKEN': getCsrfToken() }
                })

                    .then(r => r.json())
                    .then(todos => {
                        const sel = document.getElementById('Select_Buscador_PuebloGlobal');
                        sel.innerHTML = '<option value="">-- Buscar un pueblo para añadir... --</option>';
                        todos.forEach(t => { sel.innerHTML += `<option value="${t.id}">${t.nombre}</option>`; });
                        $('#Select_Buscador_PuebloGlobal').trigger('change.select2');
                    });
            }

            // Iniciar Drag-and-Drop con SortableJS
            if (window.Sortable) {
                new Sortable(document.getElementById('lista-admin-paradas'), {
                    animation: 150,
                    ghostClass: 'bg-light',
                    onEnd: function () {
                        // Reindexar visualmente tras arrastrar
                        Array.from(document.getElementById('lista-admin-paradas').children).forEach((tr, i) => tr.querySelector('.orden-idx').textContent = i + 1);
                    }
                });
            }

            new bootstrap.Modal(document.getElementById('modalAdminParadas')).show();
        });
}

function moverParada(btn, direccion) {
    const row = btn.closest('tr');
    const tbody = row.parentNode;
    if (direccion === -1 && row.previousElementSibling) {
        tbody.insertBefore(row, row.previousElementSibling);
    } else if (direccion === 1 && row.nextElementSibling) {
        tbody.insertBefore(row.nextElementSibling, row);
    }
    // Reindexar visualmente
    Array.from(tbody.children).forEach((tr, i) => tr.querySelector('.orden-idx').textContent = i + 1);
}

function guardarOrdenParadas() {
    const rutaId = document.getElementById('ruta_id').value;
    if (!rutaId) return;

    const data_array = Array.from(document.querySelectorAll('#lista-admin-paradas tr')).map(tr => ({
        pueblo_id: tr.dataset.id,
        dist: tr.querySelector('.dist-input').value || 0
    }));

    const fd = new FormData();
    fd.append('action', 'reordenar');
    fd.append('ruta_id', rutaId);
    fd.append('data_array', JSON.stringify(data_array));

    Swal.fire({ title: 'Guardando cambios...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

    fetch('../controllers/RutaPuebloController.php', { 
        method: 'POST', 
        body: fd,
        headers: { 'X-CSRF-TOKEN': getCsrfToken() }
    })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                Swal.fire({ title: '¡Guardado!', text: 'El orden y las distancias se han actualizado.', icon: 'success', timer: 1500 });
                cargarTarifas();
                bootstrap.Modal.getInstance(document.getElementById('modalAdminParadas')).hide();
            } else { Swal.fire('Error', res.error || 'Error desconocido', 'error'); }
        });
}

function estimarPreciosInteligente() {
    const rutaId = document.getElementById('ruta_id').value;
    if (!rutaId) return;

    Swal.fire({
        title: 'Cálculo Inteligente de Tarifas',
        text: "¿Deseas generar tarifas estimadas basadas en las distancias configuradas? (Factor Sugerido: $500/Km)",
        input: 'number',
        inputValue: 500,
        inputAttributes: { min: 100, step: 50 },
        showCancelButton: true,
        confirmButtonText: 'Generar ahora',
        cancelButtonText: 'Cancelar'
    }).then(result => {
        if (result.isConfirmed) {
            const fd = new FormData();
            fd.append('action', 'estimar_tarifas');
            fd.append('ruta_id', rutaId);
            fd.append('factor_km', result.value);

            Swal.fire({ title: 'Generando tarifas...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            fetch('../controllers/AutomationController.php', { 
                method: 'POST', 
                body: fd, 
                headers: { 'X-CSRF-TOKEN': getCsrfToken() } 
            })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        Swal.fire('¡Proceso completado!', `Se han generado ${res.count} nuevas tarifas basadas en la distancia.`, 'success')
                        .then(() => cargarTarifas());
                    } else {
                        Swal.fire('Error', res.error, 'error');
                    }
                });
        }
    });
}

function agregarParadaARuta() {
    const rutaId = document.getElementById('ruta_id').value;
    const puebloId = document.getElementById('Select_Buscador_PuebloGlobal').value;

    if (!puebloId) { Swal.fire('Atención', 'Escoja un pueblo de la lista.', 'warning'); return; }

    const fd = new FormData();
    fd.append('action', 'agregar');
    fd.append('ruta_id', rutaId);
    fd.append('pueblo_id', puebloId);

    Swal.fire({ title: 'Agregando parada...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

    fetch('../controllers/RutaPuebloController.php', { 
        method: 'POST', 
        body: fd,
        headers: { 'X-CSRF-TOKEN': getCsrfToken() }
    })

        .then(r => r.json())
        .then(res => {
            if (res.success) {
                $('#Select_Buscador_PuebloGlobal').val('').trigger('change.select2');
                fetch(`../controllers/PuebloController.php?action=por_ruta&ruta_id=${rutaId}`, {
                    headers: { 'X-CSRF-TOKEN': getCsrfToken() }
                })

                    .then(rx => rx.json())
                    .then(pueblos => {
                        const tbody = document.getElementById('lista-admin-paradas');
                        tbody.innerHTML = pueblos.map((p, i) => `
                            <tr data-id="${p.id}" style="cursor: grab;" title="Arrastra para mover o usa las flechas">
                                <td class="orden-idx fw-bold text-muted" style="cursor: grab;">${i + 1}</td>
                                <td>${p.nombre}</td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm rounded-pill shadow-sm">
                                        <button class="btn btn-light" title="Subir" onclick="moverParada(this, -1)"><i class="bi bi-chevron-up"></i></button>
                                        <button class="btn btn-light" title="Bajar" onclick="moverParada(this, 1)"><i class="bi bi-chevron-down"></i></button>
                                        <button class="btn btn-danger text-white" title="Quitar de la ruta" onclick="eliminarParadaRuta(${p.id})"><i class="bi bi-trash"></i></button>
                                    </div>
                                </td>
                            </tr>`).join('');
                            
                        if (window.Sortable) {
                            new Sortable(tbody, {
                                animation: 150,
                                ghostClass: 'bg-light',
                                onEnd: function () {
                                    Array.from(tbody.children).forEach((tr, i) => tr.querySelector('.orden-idx').textContent = i + 1);
                                }
                            });
                        }
                        
                        document.getElementById('ruta_id').dispatchEvent(new Event('change'));
                    });
            } else { Swal.fire('Error', res.error || 'Ocurrió un error', 'error'); }
        });
}

function eliminarParadaRuta(puebloId) {
    Swal.fire({
        title: '¿Seguro?',
        text: '¿Deseas sacar esta parada de la ruta?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, sacarla',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const rutaId = document.getElementById('ruta_id').value;
            const fd = new FormData();
            fd.append('action', 'eliminar');
            fd.append('ruta_id', rutaId);
            fd.append('pueblo_id', puebloId);
        
            Swal.fire({ title: 'Eliminando parada...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
            
            fetch('../controllers/RutaPuebloController.php', { 
                method: 'POST', 
                body: fd,
                headers: { 'X-CSRF-TOKEN': getCsrfToken() }
            })

                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        const tr = document.querySelector(`#lista-admin-paradas tr[data-id="${puebloId}"]`);
                        if (tr) {
                            const tbody = tr.parentNode;
                            tr.remove();
                            Array.from(tbody.children).forEach((r, i) => r.querySelector('.orden-idx').textContent = i + 1);
                        }
                        document.getElementById('ruta_id').dispatchEvent(new Event('change'));
                        Swal.fire('Eliminada', 'La parada ha sido removida.', 'success');
                    } else { Swal.fire('Error', res.error || 'No se pudo eliminar', 'error'); }
                });
        }
    });
}

// Confirmación de Salida con SweetAlert2
function confirmarSalida() {
    Swal.fire({
        title: 'Confirmar salida',
        text: '¿Estás seguro de que deseas salir del sistema?',
        icon: 'warning',
        showCancelButton: true,
        customClass: { confirmButton: 'btn btn-danger px-4 py-2 rounded-pill', cancelButton: 'btn btn-secondary px-4 py-2 rounded-pill' },
        buttonsStyling: false,
        confirmButtonText: 'Sí, Salir',
        cancelButtonText: 'No, Continuar'
    }).then((result) => {
        if (result.isConfirmed) {
            const userName = document.querySelector('.sidebar-footer .fw-bold')?.textContent || '';
            Swal.fire({
                title: '¡Hasta pronto' + (userName ? ', ' + userName : '') + '!',
                html: 'Cerrando sesión de forma segura...',
                icon: 'success',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            setTimeout(() => {
                window.location.href = '../controllers/AuthController.php?action=logout';
            }, 1500);
        }
    });
}
function marcarNotificacionesLeidas() {
    fetch('../controllers/AutomationController.php?action=marcar_leidas')
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const badge = document.querySelector('#btnNotifications .badge');
                if (badge) badge.remove();
                document.querySelectorAll('.list-group-item.bg-light').forEach(item => {
                    item.classList.remove('bg-light', 'border-start', 'border-4', 'border-primary');
                    item.classList.add('bg-white', 'opacity-75');
                });
            }
        });
}
