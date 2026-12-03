// Funciones comunes de formato, estados, horarios y vistas - FerraMotors

const FRANJAS_TALLER = [
    { inicio: '09:00', fin: '14:00' },
    { inicio: '16:00', fin: '20:00' }
];
const MARGEN_MINUTOS_TALLER = 30;

// Convierte 'YYYY-MM-DD HH:MM:SS' a 'DD/MM/YYYY HH:MM'
function formatearFechaHora(fechaSql) {
    if (!fechaSql) return '-';
    const partes = fechaSql.split(' ');
    const fecha = partes[0].split('-').reverse().join('/');
    const hora = partes[1] ? partes[1].slice(0, 5) : '';
    return `${fecha} ${hora}`.trim();
}

// Formatea un número a euros con 2 decimales
function formatearEuros(valor) {
    const num = parseFloat(valor || 0);
    return `${num.toFixed(2)} €`;
}

// Etiqueta HTML para el estado de una cita
function badgeEstadoCita(estado) {
    switch (estado) {
        case 'pendiente':
            return '<span class="pillEstado estadoPendiente">Pendiente</span>';
        case 'en_proceso':
            return '<span class="pillEstado estadoEnProceso">En Proceso</span>';
        case 'completada':
            return '<span class="pillEstado estadoFinalizada">Completada</span>';
        case 'cancelada':
            return '<span class="pillEstado estadoCancelada">Cancelada</span>';
        default:
            return `<span class="pillEstado">${estado}</span>`;
    }
}

// Alias por si algún archivo llama a obtenerBadgeEstadoCita
function obtenerBadgeEstadoCita(estado) {
    return badgeEstadoCita(estado);
}

// Etiqueta HTML para el estado de pago de una factura
function badgeEstadoPago(estado) {
    switch (estado) {
        case 'pendiente':
            return '<span class="pillEstado estadoPendiente">Pendiente</span>';
        case 'pagado':
            return '<span class="pillEstado estadoPagado">Pagada</span>';
        case 'anulado':
            return '<span class="pillEstado estadoAnulado">Anulada</span>';
        default:
            return `<span class="pillEstado">${estado}</span>`;
    }
}

// Alias por si algún archivo llama a obtenerBadgeEstadoPago
function obtenerBadgeEstadoPago(estado) {
    return badgeEstadoPago(estado);
}

// Convierte 'HH:MM' a minutos desde las 00:00
function horaAMinutos(horaStr) {
    const [horas, minutos] = horaStr.split(':').map(Number);
    return horas * 60 + minutos;
}

// Convierte minutos desde las 00:00 a 'HH:MM'
function minutosAHora(totalMinutos) {
    const horas = String(Math.floor(totalMinutos / 60)).padStart(2, '0');
    const minutos = String(totalMinutos % 60).padStart(2, '0');
    return `${horas}:${minutos}`;
}

// Genera los tramos de 30 minutos del horario del taller
function generarTramosHorario() {
    const tramos = [];
    FRANJAS_TALLER.forEach((franja) => {
        const inicioMin = horaAMinutos(franja.inicio);
        const finMin = horaAMinutos(franja.fin);
        for (let m = inicioMin; m < finMin; m += MARGEN_MINUTOS_TALLER) {
            tramos.push(minutosAHora(m));
        }
    });
    return tramos;
}

// Genera el HTML del documento imprimible de una factura (usado en cliente y oficina)
function generarHtmlFactura(f) {
    const filasRecambios = (f.lineas_recambios || []).map((r) => `
        <tr>
            <td>${r.codigo}</td>
            <td>${r.nombre}</td>
            <td class="textoDerecha">${r.cantidad} uds.</td>
            <td class="textoDerecha">${formatearEuros(r.precio)}</td>
            <td class="textoDerecha">${formatearEuros(r.subtotal)}</td>
        </tr>
    `).join('');

    return `
        <article class="documentoFactura">
            <header class="cabeceraDocumentoFactura">
                <div class="datosTallerFactura">
                    <div class="marcaDocumentoFactura">
                        <img src="../img/logo.png" alt="FerraMotors" class="logoDocumentoFactura">
                        <div>
                            <h2>FERRAMOTORS TALLER MECÁNICO S.L.</h2>
                            <p>CIF: B-54982310 · Polígono Industrial El Campico, Nave 14</p>
                            <p>Tel: 966 123 456 · administracion@ferramotors.es</p>
                        </div>
                    </div>
                </div>
                <div class="metaDocumentoFactura">
                    <span class="etiquetaTipoDocumento">FACTURA OFICIAL</span>
                    <h3>${f.numero_factura}</h3>
                    <p><strong>Fecha emisión:</strong> ${formatearFechaHora(f.fecha)}</p>
                    <p><strong>Orden de trabajo:</strong> #${f.cita_id}</p>
                    <p><strong>Estado:</strong> ${String(f.estado_pago || '').toUpperCase()}</p>
                </div>
            </header>

            <section class="gridDatosDocumentoFactura">
                <div class="cajaDatosDocumento">
                    <h4>Datos del Cliente</h4>
                    <p><strong>Nombre:</strong> ${f.cliente_nombre}</p>
                    <p><strong>DNI / NIF:</strong> ${f.cliente_dni}</p>
                    <p><strong>Teléfono:</strong> ${f.cliente_telefono}</p>
                    <p><strong>Email:</strong> ${f.cliente_email}</p>
                </div>
                <div class="cajaDatosDocumento">
                    <h4>Datos del Vehículo e Intervención</h4>
                    <p><strong>Vehículo:</strong> ${f.vehiculo} (${f.vehiculo_tipo} · ${f.vehiculo_anio})</p>
                    <p><strong>Matrícula:</strong> ${f.matricula}</p>
                    <p><strong>Técnico asignado:</strong> ${f.mecanico_nombre}</p>
                    <p><strong>Motivo:</strong> ${f.motivo}</p>
                </div>
            </section>

            <table class="tablaDocumentoFactura">
                <thead>
                    <tr>
                        <th>Referencia</th>
                        <th>Concepto / Descripción</th>
                        <th class="textoDerecha">Cantidad</th>
                        <th class="textoDerecha">Precio Unit.</th>
                        <th class="textoDerecha">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>MO-TALLER</td>
                        <td>Mano de obra especializada en taller</td>
                        <td class="textoDerecha">${parseFloat(f.horas_trabajo || 0).toFixed(2)} h</td>
                        <td class="textoDerecha">${formatearEuros(f.precio_hora)}</td>
                        <td class="textoDerecha">${formatearEuros(f.importe_mano_obra)}</td>
                    </tr>
                    ${filasRecambios}
                </tbody>
            </table>

            <footer class="pieDocumentoFactura">
                <div class="notasLegalesFactura">
                    <p>Garantía de reparación conforme al Real Decreto 1457/1986 regulador de la actividad industrial en talleres de reparación de vehículos automóviles.</p>
                    <p>Gracias por confiar en FerraMotors.</p>
                </div>
                <div class="totalesDocumentoFactura">
                    <div class="lineaTotalFactura">
                        <span>Base Imponible:</span>
                        <strong>${formatearEuros(f.subtotal)}</strong>
                    </div>
                    <div class="lineaTotalFactura">
                        <span>IVA (${parseFloat(f.iva || 0).toFixed(0)}%):</span>
                        <strong>${formatearEuros(f.cuota_iva)}</strong>
                    </div>
                    <div class="lineaTotalFactura totalFinal">
                        <span>TOTAL FACTURA:</span>
                        <strong>${formatearEuros(f.total)}</strong>
                    </div>
                </div>
            </footer>
        </article>
    `;
}

// ============================================================================
// BARRA DE PAGINACIÓN COMÚN (SIEMPRE VISIBLE CON « ‹ 1 2 › »)
// ============================================================================
function pintarBotonesPaginacion(contenedor, paginaActual, totalPaginas, funcionCallback) {
    if (!contenedor) return;

    const total = Math.max(1, Number(totalPaginas) || 1);
    const actual = Math.min(Math.max(1, Number(paginaActual) || 1), total);
    const estiloBtn = 'width: auto; margin-top: 0; padding: 0.4rem 0.75rem;';
    const estiloDisabled = `${estiloBtn} opacity: 0.45; cursor: not-allowed;`;

    let html = '<div class="paginacion" style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">';

    // Primera (<<) y Anterior (<)
    html += `<button type="button" class="botonSecundario" style="${actual <= 1 ? estiloDisabled : estiloBtn}" ${actual <= 1 ? 'disabled' : ''} onclick="${funcionCallback}(1)" title="Primera página">&laquo;</button>`;
    html += `<button type="button" class="botonSecundario" style="${actual <= 1 ? estiloDisabled : estiloBtn}" ${actual <= 1 ? 'disabled' : ''} onclick="${funcionCallback}(${actual - 1})" title="Anterior">&lsaquo;</button>`;

    // Números de página (marcando la actual en rojo con botonPrincipal)
    for (let i = 1; i <= total; i++) {
        const clase = i === actual ? 'botonPrincipal' : 'botonSecundario';
        html += `<button type="button" class="${clase}" style="${estiloBtn}" onclick="${funcionCallback}(${i})">${i}</button>`;
    }

    // Siguiente (>) y Última (>>)
    html += `<button type="button" class="botonSecundario" style="${actual >= total ? estiloDisabled : estiloBtn}" ${actual >= total ? 'disabled' : ''} onclick="${funcionCallback}(${actual + 1})" title="Siguiente">&rsaquo;</button>`;
    html += `<button type="button" class="botonSecundario" style="${actual >= total ? estiloDisabled : estiloBtn}" ${actual >= total ? 'disabled' : ''} onclick="${funcionCallback}(${total})" title="Última página">&raquo;</button>`;

    html += `<span style="margin-left: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">Página ${actual} de ${total}</span>`;
    html += '</div>';

    contenedor.innerHTML = html;
}