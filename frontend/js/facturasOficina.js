// Controlador JS para Facturación de Oficina e Impresión - FerraMotors

const URL_FACTURAS_OFICINA_SW = '../../backend/endpoints/facturas_sw.php';

let citasPendientesFacturar = [];
let facturasOficina = [];

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion('oficina');

    if (!usuario) {
        return;
    }

    await refrescarModuloFacturacion();

    const filtroEstado = document.getElementById('filtroEstadoFacturaOficina');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', cargarFacturasOficina);
    }

    const btnCerrarPrev = document.getElementById('botonCerrarPrevisualizacion');
    if (btnCerrarPrev) {
        btnCerrarPrev.addEventListener('click', cerrarPrevisualizacionFactura);
    }

    const btnCerrarVisor = document.getElementById('botonCerrarVisorFactura');
    if (btnCerrarVisor) {
        btnCerrarVisor.addEventListener('click', cerrarVisorFactura);
    }

    const btnImprimir = document.getElementById('botonImprimirFactura');
    if (btnImprimir) {
        btnImprimir.addEventListener('click', () => window.print());
    }

    const formEmitir = document.getElementById('formularioEmitirFactura');
    if (formEmitir) {
        formEmitir.addEventListener('submit', (event) => {
            event.preventDefault();
            confirmarEmisionFactura();
        });
    }
});

// Recarga tanto las citas completadas sin factura como el historial emitido
async function refrescarModuloFacturacion() {
    await Promise.all([
        cargarCitasPendientesFacturar(),
        cargarFacturasOficina()
    ]);
    actualizarIndicadoresOficina();
}

// Actualiza los 4 contadores superiores
function actualizarIndicadoresOficina() {
    const pendientesCobro = facturasOficina.filter((f) => f.estado_pago === 'pendiente').length;
    const pagadas = facturasOficina.filter((f) => f.estado_pago === 'pagado').length;
    const volumenTotal = facturasOficina
        .filter((f) => f.estado_pago !== 'anulado')
        .reduce((acc, f) => acc + parseFloat(f.total || 0), 0);

    document.getElementById('resumenSinFacturar').textContent = citasPendientesFacturar.length;
    document.getElementById('resumenFacturasPendientes').textContent = pendientesCobro;
    document.getElementById('resumenFacturasPagadas').textContent = pagadas;
    document.getElementById('resumenImporteTotal').textContent = `${volumenTotal.toFixed(2)} €`;
}

// Carga las órdenes de trabajo completadas que todavía no tienen factura
async function cargarCitasPendientesFacturar() {
    const cuerpoTabla = document.getElementById('cuerpoTablaPendientesFacturar');
    const respuesta = await peticionAPI(URL_FACTURAS_OFICINA_SW, {
        accion: 'citas_pendientes_facturar'
    });

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="9">${respuesta?.msg || 'Error al cargar citas pendientes.'}</td></tr>`;
        return;
    }

    citasPendientesFacturar = respuesta.datos || [];
    document.getElementById('contadorPendientesFacturar').textContent = citasPendientesFacturar.length;

    if (citasPendientesFacturar.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="9">No hay intervenciones completadas pendientes de facturar.</td></tr>';
        return;
    }

    cuerpoTabla.innerHTML = '';

    citasPendientesFacturar.forEach((c) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>#${c.cita_id}</strong></td>
            <td>${formatearFechaHora(c.fecha_hora)}</td>
            <td>${c.cliente_nombre}<br><small class="textoSecundarioPanel">${c.cliente_dni}</small></td>
            <td>${c.vehiculo}<br><small class="textoSecundarioPanel">${c.matricula}</small></td>
            <td>${parseFloat(c.horas_trabajo).toFixed(2)} h</td>
            <td>${parseFloat(c.importe_mano_obra).toFixed(2)} €</td>
            <td>${parseFloat(c.importe_recambios).toFixed(2)} €</td>
            <td><strong>${parseFloat(c.total).toFixed(2)} €</strong></td>
            <td>
                <button type="button" class="botonSecundario" onclick="abrirPrevisualizacionFactura(${c.cita_id})">Previsualizar / Emitir</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

// Carga las facturas emitidas aplicando filtro por estado si existe
async function cargarFacturasOficina() {
    const filtroEstado = document.getElementById('filtroEstadoFacturaOficina').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaFacturasOficina');

    const payload = { accion: 'listar' };
    if (filtroEstado) {
        payload.estado_pago = filtroEstado;
    }

    const respuesta = await peticionAPI(URL_FACTURAS_OFICINA_SW, payload);

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="9">${respuesta?.msg || 'Error al cargar facturas.'}</td></tr>`;
        return;
    }

    facturasOficina = respuesta.datos || [];
    document.getElementById('contadorFacturasOficina').textContent = facturasOficina.length;
    actualizarIndicadoresOficina();

    if (facturasOficina.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="9">No hay facturas emitidas con el filtro actual.</td></tr>';
        return;
    }

    cuerpoTabla.innerHTML = '';

    facturasOficina.forEach((f) => {
        const botonCobrar = f.estado_pago === 'pendiente'
            ? `<button type="button" class="botonSecundario" onclick="cambiarEstadoFactura(${f.id}, 'pagado')">Marcar Pagada</button>`
            : '';

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${f.numero_factura}</strong></td>
            <td>${formatearFechaHora(f.fecha)}</td>
            <td>${f.cliente_nombre}<br><small class="textoSecundarioPanel">${f.cliente_dni}</small></td>
            <td>${f.vehiculo}<br><small class="textoSecundarioPanel">${f.matricula}</small></td>
            <td>${parseFloat(f.subtotal).toFixed(2)} €</td>
            <td>${parseFloat(f.cuota_iva).toFixed(2)} €</td>
            <td><strong>${parseFloat(f.total).toFixed(2)} €</strong></td>
            <td>${obtenerBadgeEstadoPago(f.estado_pago)}</td>
            <td>
                <div class="grupoBotonesTabla">
                    <button type="button" class="botonSecundario" onclick="verFacturaImprimible(${f.id})">Ver / Imprimir</button>
                    ${botonCobrar}
                </div>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

// Abre el desglose previo antes de confirmar la creación de la factura
async function abrirPrevisualizacionFactura(citaId) {
    const cita = citasPendientesFacturar.find((c) => Number(c.cita_id) === Number(citaId));
    if (!cita) return;

    const respuesta = await peticionAPI(URL_FACTURAS_OFICINA_SW, {
        accion: 'previsualizar',
        cita_id: citaId
    });

    if (!respuesta || !respuesta.success) {
        alert(respuesta?.msg || 'No se pudo calcular el desglose de la intervención.');
        return;
    }

    const calc = respuesta.datos;
    cerrarVisorFactura();

    document.getElementById('prevCitaId').textContent = citaId;
    document.getElementById('emitir_cita_id').value = citaId;

    document.getElementById('datosClienteVehiculoPrev').innerHTML = `
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Cliente</span>
            <strong>${cita.cliente_nombre} (${cita.cliente_dni})</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Vehículo</span>
            <strong>${cita.vehiculo} (${cita.matricula})</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Intervención</span>
            <strong>${cita.motivo}</strong>
        </div>
    `;

    const cuerpoPrev = document.getElementById('cuerpoTablaPrevisualizacion');
    cuerpoPrev.innerHTML = `
        <tr>
            <td><strong>Mano de Obra Taller</strong> — Intervención mecánica</td>
            <td>${parseFloat(calc.horas_trabajo).toFixed(2)} h</td>
            <td>${parseFloat(calc.precio_hora).toFixed(2)} €/h</td>
            <td><strong>${parseFloat(calc.importe_mano_obra).toFixed(2)} €</strong></td>
        </tr>
    `;

    (calc.lineas_recambios || []).forEach((linea) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>[${linea.codigo}]</strong> ${linea.nombre}</td>
            <td>${linea.cantidad} uds.</td>
            <td>${parseFloat(linea.precio).toFixed(2)} €</td>
            <td><strong>${parseFloat(linea.subtotal).toFixed(2)} €</strong></td>
        `;
        cuerpoPrev.appendChild(tr);
    });

    document.getElementById('prevSubtotal').textContent = `${parseFloat(calc.subtotal).toFixed(2)} €`;
    document.getElementById('prevPorcentajeIva').textContent = parseFloat(calc.iva).toFixed(0);
    document.getElementById('prevCuotaIva').textContent = `${parseFloat(calc.cuota_iva).toFixed(2)} €`;
    document.getElementById('prevTotal').textContent = `${parseFloat(calc.total).toFixed(2)} €`;

    const seccionPrev = document.getElementById('seccionPrevisualizarFactura');
    seccionPrev.classList.remove('oculto');
    seccionPrev.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cerrarPrevisualizacionFactura() {
    document.getElementById('seccionPrevisualizarFactura').classList.add('oculto');
    document.getElementById('formularioEmitirFactura').reset();
}

// Emite definitivamente la factura en base de datos y abre su documento imprimible
async function confirmarEmisionFactura() {
    const citaId = document.getElementById('emitir_cita_id').value;
    const estadoPago = document.getElementById('emitir_estado_pago').value;

    if (!citaId) return;

    const respuesta = await peticionAPI(URL_FACTURAS_OFICINA_SW, {
        accion: 'generar',
        cita_id: citaId,
        estado_pago: estadoPago
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        cerrarPrevisualizacionFactura();
        await refrescarModuloFacturacion();
        if (respuesta.datos) {
            renderizarDocumentoFactura(respuesta.datos);
        }
    } else {
        alert(respuesta?.msg || 'No se pudo emitir la factura.');
    }
}

// Marca una factura como pagada tras confirmación
async function cambiarEstadoFactura(facturaId, nuevoEstado) {
    if (!confirm('¿Confirmas que el cliente ha abonado el importe total de esta factura?')) {
        return;
    }

    const respuesta = await peticionAPI(URL_FACTURAS_OFICINA_SW, {
        accion: 'actualizar_estado',
        id: facturaId,
        estado_pago: nuevoEstado
    });

    if (respuesta && respuesta.success) {
        await refrescarModuloFacturacion();
        const visorAbierto = !document.getElementById('seccionDetalleFactura').classList.contains('oculto');
        if (visorAbierto) {
            verFacturaImprimible(facturaId);
        }
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar el estado de pago.');
    }
}

// Consulta el detalle completo de una factura y muestra su formato imprimible
async function verFacturaImprimible(facturaId) {
    const respuesta = await peticionAPI(URL_FACTURAS_OFICINA_SW, {
        accion: 'detalle',
        id: facturaId
    });

    if (!respuesta || !respuesta.success || !respuesta.datos) {
        alert(respuesta?.msg || 'No se pudo cargar el detalle de la factura.');
        return;
    }

    cerrarPrevisualizacionFactura();
    renderizarDocumentoFactura(respuesta.datos);
}

// Construye la plantilla visual de factura lista para pantalla e impresión
function renderizarDocumentoFactura(f) {
    document.getElementById('visorNumeroFactura').textContent = f.numero_factura;

    const filasRecambios = (f.lineas_recambios || []).map((r) => `
        <tr>
            <td>${r.codigo}</td>
            <td>${r.nombre}</td>
            <td class="textoDerecha">${r.cantidad} uds.</td>
            <td class="textoDerecha">${parseFloat(r.precio).toFixed(2)} €</td>
            <td class="textoDerecha">${parseFloat(r.subtotal).toFixed(2)} €</td>
        </tr>
    `).join('');

    const contenedor = document.getElementById('contenedorDocumentoFactura');
    contenedor.innerHTML = `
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
                    <p><strong>Estado:</strong> ${f.estado_pago.toUpperCase()}</p>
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
                        <td class="textoDerecha">${parseFloat(f.horas_trabajo).toFixed(2)} h</td>
                        <td class="textoDerecha">${parseFloat(f.precio_hora).toFixed(2)} €</td>
                        <td class="textoDerecha">${parseFloat(f.importe_mano_obra).toFixed(2)} €</td>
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
                        <strong>${parseFloat(f.subtotal).toFixed(2)} €</strong>
                    </div>
                    <div class="lineaTotalFactura">
                        <span>IVA (${parseFloat(f.iva).toFixed(0)}%):</span>
                        <strong>${parseFloat(f.cuota_iva).toFixed(2)} €</strong>
                    </div>
                    <div class="lineaTotalFactura totalFinal">
                        <span>TOTAL FACTURA:</span>
                        <strong>${parseFloat(f.total).toFixed(2)} €</strong>
                    </div>
                </div>
            </footer>
        </article>
    `;

    const seccionVisor = document.getElementById('seccionDetalleFactura');
    seccionVisor.classList.remove('oculto');
    seccionVisor.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cerrarVisorFactura() {
    document.getElementById('seccionDetalleFactura').classList.add('oculto');
}

function formatearFechaHora(fechaSql) {
    if (!fechaSql) return '-';
    const partes = fechaSql.split(' ');
    const fecha = partes[0].split('-').reverse().join('/');
    const hora = partes[1] ? partes[1].slice(0, 5) : '';
    return `${fecha} ${hora}`.trim();
}

function obtenerBadgeEstadoPago(estado) {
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