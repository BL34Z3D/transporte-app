/**
 * Motor de Importación Masiva de Tarifas (Excel/CSV)
 * Requiere: SheetJS (xlsx.full.min.js) y SweetAlert2
 */

function descargarPlantilla() {
    // Definimos las cabeceras exactas que el sistema exige
    const headers = [
        "AGENCIA", 
        "RUTA_ORIGEN", 
        "RUTA_DESTINO", 
        "PARADA_PUEBLO", 
        "PRECIO_BASE", 
        "PRECIO_MAXIMO"
    ];

    // Datos de ejemplo para guiar al usuario (Estructura simplificada)
    const exampleData = [
        ["Taquilla Principal", "Bucaramanga", "Cúcuta", "Pamplona", 40000, 50000],
        ["", "", "", "Mutiscua", 25000, 30000],
        ["", "", "", "Cuestaboba", 15000, 20000]
    ];

    // Crear hoja de cálculo
    const ws = XLSX.utils.aoa_to_sheet([headers, ...exampleData]);
    
    // Estilizar anchos de columna para que se vea bien
    ws['!cols'] = [
        { wch: 25 }, { wch: 20 }, { wch: 20 }, { wch: 20 }, { wch: 15 }, { wch: 15 }
    ];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Plantilla_Tarifas");

    // Forzar la descarga
    XLSX.writeFile(wb, "Plantilla_Importacion_Torcoroma.xlsx");
}

function abrirImportador() {
    // Abrimos el Modal de Importación (Ya no descarga automáticamente)
    Swal.fire({
        title: 'Importación Masiva (Multi-Archivo)',
        html: `
            <div class="text-start mt-3">
                <div class="alert alert-success bg-success bg-opacity-10 border-0 d-flex align-items-center" style="border-radius: 12px;">
                    <i class="bi bi-check-circle-fill me-3 fs-3 text-success"></i>
                    <div class="text-success small fw-medium">
                        Selecciona el archivo Excel (<strong>.xlsx</strong>) que preparaste.<br>
                        Asegúrate de respetar el orden de las columnas de la plantilla.
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label fw-bold text-muted small text-uppercase mb-2"><i class="bi bi-file-earmark-spreadsheet me-2 text-success opacity-75"></i>Subir Archivos (.xlsx, .xls, .csv)</label>
                    <input class="form-control form-control-lg border-0 shadow-none" type="file" id="excel_file_input" accept=".xlsx, .xls, .csv" style="border-radius: 12px; font-size: 1.1rem; padding: 12px; background-color: var(--body-bg); color: var(--text);" multiple>
                </div>

                <div id="import_preview" class="mt-3 table-responsive d-none" style="max-height: 250px; border-radius: 12px; border: 1px solid rgba(0,0,0,0.05);">
                    <!-- Se inyectará la vista previa de la tabla aquí -->
                </div>
            </div>
        `,
        width: '700px',
        customClass: { 
            popup: 'rounded-4 border-0 shadow-lg',
            confirmButton: 'btn btn-success px-4 py-2 rounded-pill',
            cancelButton: 'btn btn-secondary px-4 py-2 rounded-pill'
        },
        buttonsStyling: false,
        didOpen: () => {
            document.getElementById('excel_file_input').addEventListener('change', async function(e) {
                const files = e.target.files;
                if (!files || files.length === 0) return;
                
                Swal.showLoading();
                window.allExcelData = [];
                let totalRowsFound = 0;
                let filesProcessed = 0;

                for (const file of files) {
                    try {
                        const data = await readFileAsBinary(file);
                        const workbook = XLSX.read(data, { type: 'binary' });
                        const sheet = workbook.Sheets[workbook.SheetNames[0]];
                        const json = XLSX.utils.sheet_to_json(sheet, { defval: "" });
                        
                        // Extraer agencia del nombre si es posible (ej: "RUTAS DESDE BARRANQUILLA")
                        const fileNameAgencia = file.name.replace(/RUTAS DESDE\s+/i, '').replace(/\.(xlsx|xls|csv)$/i, '').trim();
                        
                        const processed = validarYLimpiarDatos(json, fileNameAgencia);
                        window.allExcelData.push(...processed);
                        totalRowsFound += processed.length;
                        filesProcessed++;
                    } catch (err) {
                        console.error('Error procesando archivo:', file.name, err);
                    }
                }

                Swal.hideLoading();
                renderizarPreviewImportacion(window.allExcelData, filesProcessed);
            });
        },
        preConfirm: () => {
            if (!window.allExcelData || window.allExcelData.length === 0) {
                Swal.showValidationMessage('No hay datos válidos para importar. Asegúrate de que los archivos tengan el formato correcto.');
                return false;
            }
            return window.allExcelData;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            enviarImportacion(result.value);
        }
    });
}

function readFileAsBinary(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = (e) => resolve(e.target.result);
        reader.onerror = (e) => reject(e);
        reader.readAsBinaryString(file);
    });
}

function validarYLimpiarDatos(data, agenciaPorDefecto) {
    if (data.length === 0) return [];
    
    // Detectar si es el formato de "Reporte Torcoroma" (basado en la imagen)
    // Buscamos palabras clave en cualquier parte del archivo
    const isReportFormat = data.some(row => {
        const rowString = Object.values(row).join(' ').toUpperCase();
        return rowString.includes('TRAYECTO') || 
               rowString.includes('RUTA') || 
               rowString.includes('TORCOROMA') || 
               rowString.includes('NIT.') ||
               rowString.includes('TAQUILLA');
    });

    if (isReportFormat) {
        return parsearReporteTorcoroma(data, agenciaPorDefecto);
    }

    // Formato Estándar (Tabla simple)
    const cleanData = [];
    let lastAgencia = agenciaPorDefecto || '';
    let lastOrigen = '';
    let lastDestino = '';

    data.forEach((row) => {
        let ag = (row["AGENCIA"] || '').toString().trim();
        let ori = (row["RUTA_ORIGEN"] || '').toString().trim();
        let des = (row["RUTA_DESTINO"] || '').toString().trim();

        if (!ag) ag = lastAgencia; else lastAgencia = ag;
        if (!ori) ori = lastOrigen; else lastOrigen = ori;
        if (!des) des = lastDestino; else lastDestino = des;

        const pue = (row["PARADA_PUEBLO"] || '').toString().trim();
        const baseStr = (row["PRECIO_BASE"] || '').toString().trim();
        const maxStr = (row["PRECIO_MAXIMO"] || '').toString().trim();

        if (!pue || !baseStr) return;

        const base = parseFloat(baseStr.replace(/[^0-9.-]+/g, ""));
        const max = maxStr ? parseFloat(maxStr.replace(/[^0-9.-]+/g, "")) : base;

        if (!isNaN(base)) {
            cleanData.push({ agencia: ag, origen: ori, destino: des, pueblo: pue, precio_base: base, precio_max: max });
        }
    });
    return cleanData;
}

function parsearReporteTorcoroma(data, agenciaPorDefecto) {
    const cleanData = [];
    let currentOrigin = '';
    let currentDestino = '';
    let currentAgencia = agenciaPorDefecto || '';

    data.forEach((row) => {
        // Convertir toda la fila a un string para buscar keywords sin importar la columna
        const rowValues = Object.values(row).map(v => (v || '').toString().trim());
        const rowText = rowValues.join(' ').toUpperCase();

        // 1. Detectar Origen y Destino (ej: "ORIGEN: SINCELEJO - SUCRE DESTINO: CARTAGENA - BOLIVAR")
        if (rowText.includes('ORIGEN:') || rowText.includes('DESTINO:')) {
            // Intentar extraer el primer pueblo antes del guion
            const regOrigen = /ORIGEN:\s*([^-]+)/i;
            const regDestino = /DESTINO:\s*([^-]+)/i;
            
            const matchO = rowText.match(regOrigen);
            const matchD = rowText.match(regDestino);
            
            if (matchO) currentOrigin = matchO[1].trim();
            if (matchD) currentDestino = matchD[1].trim();
            return; // Ir a la siguiente fila
        }

        // 2. Detectar Fila de Precio (TRAYECTO)
        // Ejemplo: "TAQUILLA SINCELEJO - COROZAL - SUCRE"   "TIQUETE NORMAL"   "8.000"
        if (rowText.includes('TAQUILLA') || rowText.includes('TRAYECTO')) {
            // Buscamos si esta fila tiene un número que parezca un precio (generalmente al final o en columna Tarifa)
            const precioStr = rowValues.find(v => {
                const clean = v.replace(/[^0-9]/g, '');
                return clean.length >= 3; // Al menos dos ceros y un número
            });

            if (precioStr) {
                const precio = parseFloat(precioStr.replace(/[^0-9.-]+/g, ""));
                
                // Extraer Pueblo del trayecto
                // El trayecto suele ser el primer valor que contiene "TAQUILLA"
                const trayecto = rowValues.find(v => v.toUpperCase().includes('TAQUILLA')) || '';
                let pueblo = '';
                const trayectoParts = trayecto.split('-');
                
                if (trayectoParts.length >= 2) {
                    pueblo = trayectoParts[1].trim(); // El medio es el pueblo
                } else {
                    pueblo = trayecto.replace(/TAQUILLA/i, '').trim();
                }

                if (currentOrigin && currentDestino && pueblo && !isNaN(precio) && precio > 0) {
                    cleanData.push({
                        agencia: currentAgencia,
                        origen: currentOrigin,
                        destino: currentDestino,
                        pueblo: pueblo,
                        precio_base: precio,
                        precio_max: precio
                    });
                }
            }
        }
    });

    return cleanData;
}

function renderizarPreviewImportacion(data, numArchivos) {
    const preview = document.getElementById('import_preview');
    preview.innerHTML = '';
    preview.classList.remove('d-none');

    if (data.length === 0) {
        preview.innerHTML = '<div class="alert alert-warning m-3">No se encontraron datos válidos en los archivos seleccionados.</div>';
        return;
    }

    let summary = `
        <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-primary"><i class="bi bi-files me-2"></i> ${numArchivos} archivos detectados</span>
            <span class="badge bg-primary rounded-pill">${data.length} registros listos</span>
        </div>
        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
            <thead class="bg-white" style="position: sticky; top: 0; z-index: 10;">
                <tr>
                    <th class="ps-3 border-0">Agencia</th>
                    <th class="border-0">Ruta</th>
                    <th class="border-0">Pueblo</th>
                    <th class="text-end pe-3 border-0">Base / Max</th>
                </tr>
            </thead>
            <tbody>
    `;

    // Mostrar solo los primeros 50 para no colapsar el DOM
    const slice = data.slice(0, 50);
    summary += slice.map(row => `
        <tr>
            <td class="ps-3 small fw-bold text-truncate" style="max-width: 150px;">${row.agencia}</td>
            <td class="small text-muted">${row.origen} → ${row.destino}</td>
            <td class="fw-medium">${row.pueblo}</td>
            <td class="text-end pe-3 fw-bold">$${row.precio_base} / $${row.precio_max}</td>
        </tr>
    `).join('');

    if (data.length > 50) {
        summary += `<tr><td colspan="4" class="text-center py-2 text-muted small">... y ${data.length - 50} registros más</td></tr>`;
    }

    summary += '</tbody></table>';
    preview.innerHTML = summary;
    
    // Actualizar botón de confirmación
    const confirmBtn = Swal.getConfirmButton();
    confirmBtn.innerHTML = `<i class="bi bi-cloud-upload me-2"></i> Importar ${data.length} Registros`;
}

function enviarImportacion(jsonData) {
    Swal.fire({
        title: 'Procesando Magia...',
        html: 'Creando Agencias, Rutas, Pueblos y Tarifas en la base de datos.<br>Por favor no cierres esta ventana.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('../controllers/BulkController.php?action=importar', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        },
        body: JSON.stringify({ tarifas: jsonData })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            Swal.fire({
                icon: 'success',
                title: '¡Importación Masiva Exitosa!',
                html: `Se crearon/actualizaron correctamente las entidades.<br><strong>${res.counts.tarifas} Tarifas registradas.</strong>`,
                customClass: { confirmButton: 'btn btn-primary px-4 py-2 rounded-pill' },
                buttonsStyling: false
            }).then(() => {
                location.reload(); // Recargar para ver los cambios
            });
        } else {
            Swal.fire('Error Grave', res.error || 'Fallo desconocido en el servidor SQL.', 'error');
        }
    })
    .catch(e => {
        console.error(e);
        Swal.fire('Error Crítico', 'Fallo al contactar el controlador BulkController.php', 'error');
    });
}
