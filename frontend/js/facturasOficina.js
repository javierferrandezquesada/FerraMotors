// Controlador JS del listado de Facturación de Oficina - FerraMotors

const URL_FACTURAS_OFICINA_SW = '../../backend/endpoints/facturas_sw.php';

let citasPendientesFacturar = [];
let facturasOficina = [];

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion('oficina');
    if (!usuario) return;

    await refrescarModuloFacturacion();

    const filtroEstado = document.getElementById('filtroEstadoFacturaOficina');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', cargarFacturasOficina);
    }
});

async function refrescarModuloFacturacion() {
    await Promise.all([
        cargarCitasPendientesFacturar(),
        cargarFacturasOficina()
    ]);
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
                <button type="button" class="botonSecundario" onclick="window.location.href = 'emitirFactura.html?cita_id=${c.cita_id}'">Previsualizar / Emitir</button>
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
                    <button type="button" class="botonSecundario" onclick="window.location.href = 'verFactura.html?id=${f.id}'">Ver / Imprimir</button>
                    ${botonCobrar}
                </div>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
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
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar el estado de pago.');
    }
}
