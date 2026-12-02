// Controlador JS para Facturación de Oficina e Impresión - FerraMotors

const URL_FACTURAS_OFICINA_SW = '../../backend/endpoints/facturas_sw.php';

let citasPendientesFacturar = [];
let facturasOficina = [];

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion();
    if (!usuario || !['oficina', 'administrador'].includes(usuario.rol)) {
        expulsarALogin();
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

async function refrescarModuloFacturacion() {
    await Promise.all([
        cargarCitasPendientesFacturar(),
        cargarFacturasOficina()
    ]);
    actualizarIndicadoresOficina();
}

function actualizarIndicadoresOficina() {
    const pendientesCobro = facturasOficina.filter((f) => f.estado_pago === 'pendiente').length;
    const pagadas = facturasOficina.filter((f) => f.estado_pago === 'pagado').length;
    const volumenTotal = facturasOficina
        .filter((f) => f.estado_pago !== 'anulado')
        .reduce((acc, f) => acc + parseFloat(f.total || 0), 0);

    document.getElementById('resumenSinFacturar').textContent = citasPendientesFacturar.length;
    document.getElementById('resumenFacturasPendientes').textContent = pendientesCobro;
    document.getElementById('resumenFacturasPagadas').textContent = pagadas;
    document.getElementById('resumenImporteTotal').textContent = formatearEuros(volumenTotal);
}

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
            <td>${parseFloat(c.horas_trabajo || 0).toFixed(2)} h</td>
            <td>${formatearEuros(c.importe_mano_obra)}</td>
            <td>${formatearEuros(c.importe_recambios)}</td>
            <td><strong>${formatearEuros(c.total)}</strong></td>
            <td>
                <button type="button" class="botonSecundario" onclick="abrirPrevisualizacionFactura(${c.cita_id})">Previsualizar / Emitir</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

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
            <td>${formatearEuros(f.subtotal)}</td>
            <td>${formatearEuros(f.cuota_iva)}</td>
            <td><strong>${formatearEuros(f.total)}</strong></td>
            <td>${badgeEstadoPago(f.estado_pago)}</td>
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
            <td>${parseFloat(calc.horas_trabajo || 0).toFixed(2)} h</td>
            <td>${formatearEuros(calc.precio_hora)}/h</td>
            <td><strong>${formatearEuros(calc.importe_mano_obra)}</strong></td>
        </tr>
    `;

    (calc.lineas_recambios || []).forEach((linea) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>[${linea.codigo}]</strong> ${linea.nombre}</td>
            <td>${linea.cantidad} uds.</td>
            <td>${formatearEuros(linea.precio)}</td>
            <td><strong>${formatearEuros(linea.subtotal)}</strong></td>
        `;
        cuerpoPrev.appendChild(tr);
    });

    document.getElementById('prevSubtotal').textContent = formatearEuros(calc.subtotal);
    document.getElementById('prevPorcentajeIva').textContent = parseFloat(calc.iva || 0).toFixed(0);
    document.getElementById('prevCuotaIva').textContent = formatearEuros(calc.cuota_iva);
    document.getElementById('prevTotal').textContent = formatearEuros(calc.total);

    const seccionPrev = document.getElementById('seccionPrevisualizarFactura');
    seccionPrev.classList.remove('oculto');
    seccionPrev.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cerrarPrevisualizacionFactura() {
    document.getElementById('seccionPrevisualizarFactura').classList.add('oculto');
    document.getElementById('formularioEmitirFactura').reset();
}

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

function renderizarDocumentoFactura(f) {
    document.getElementById('visorNumeroFactura').textContent = f.numero_factura;
    document.getElementById('contenedorDocumentoFactura').innerHTML = generarHtmlFactura(f);

    const seccionVisor = document.getElementById('seccionDetalleFactura');
    seccionVisor.classList.remove('oculto');
    seccionVisor.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cerrarVisorFactura() {
    document.getElementById('seccionDetalleFactura').classList.add('oculto');
}