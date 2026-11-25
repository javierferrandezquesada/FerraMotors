// Controlador JS para Consulta e Impresión de Facturas del Cliente - FerraMotors

const URL_FACTURAS_CLIENTE_SW = '../../backend/endpoints/facturas_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');
    if (!cliente) return;

    await cargarFacturasCliente();

    const filtroEstado = document.getElementById('filtroEstadoFacturaCliente');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', cargarFacturasCliente);
    }

    const btnCerrarVisor = document.getElementById('botonCerrarVisorCliente');
    if (btnCerrarVisor) {
        btnCerrarVisor.addEventListener('click', () => {
            document.getElementById('seccionDetalleFacturaCliente').classList.add('oculto');
        });
    }

    const btnImprimir = document.getElementById('botonImprimirFacturaCliente');
    if (btnImprimir) {
        btnImprimir.addEventListener('click', () => window.print());
    }
});

async function cargarFacturasCliente() {
    const filtroEstado = document.getElementById('filtroEstadoFacturaCliente').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaFacturasCliente');

    const payload = { accion: 'listar' };
    if (filtroEstado) {
        payload.estado_pago = filtroEstado;
    }

    const respuesta = await peticionAPI(URL_FACTURAS_CLIENTE_SW, payload);
    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="10">${respuesta?.msg || 'No se pudieron cargar tus facturas.'}</td></tr>`;
        return;
    }

    const facturas = respuesta.datos || [];
    actualizarResumenCliente(facturas);
    renderizarTablaFacturasCliente(facturas);
}

function actualizarResumenCliente(facturas) {
    const pendientes = facturas.filter((f) => f.estado_pago === 'pendiente').length;
    const pagadas = facturas.filter((f) => f.estado_pago === 'pagado').length;
    const importeTotal = facturas
        .filter((f) => f.estado_pago !== 'anulado')
        .reduce((acc, f) => acc + parseFloat(f.total || 0), 0);

    document.getElementById('clienteFacturasPendientes').textContent = pendientes;
    document.getElementById('clienteFacturasPagadas').textContent = pagadas;
    document.getElementById('clienteFacturasTotal').textContent = facturas.length;
    document.getElementById('clienteImporteTotal').textContent = formatearEuros(importeTotal);
    document.getElementById('contadorFacturasCliente').textContent = facturas.length;
}

function renderizarTablaFacturasCliente(facturas) {
    const cuerpoTabla = document.getElementById('cuerpoTablaFacturasCliente');

    if (facturas.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="10">Aún no dispones de facturas emitidas.</td></tr>';
        return;
    }

    cuerpoTabla.innerHTML = '';
    facturas.forEach((f) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${f.numero_factura}</strong></td>
            <td>${formatearFechaHora(f.fecha)}</td>
            <td>${f.vehiculo}</td>
            <td><strong>${f.matricula}</strong></td>
            <td>${f.motivo}</td>
            <td>${formatearEuros(f.subtotal)}</td>
            <td>${formatearEuros(f.cuota_iva)}</td>
            <td><strong>${formatearEuros(f.total)}</strong></td>
            <td>${badgeEstadoPago(f.estado_pago)}</td>
            <td>
                <button type="button" class="botonSecundario" onclick="verFacturaCliente(${f.id})">Ver / Imprimir</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

async function verFacturaCliente(facturaId) {
    const respuesta = await peticionAPI(URL_FACTURAS_CLIENTE_SW, {
        accion: 'detalle',
        id: facturaId
    });

    if (!respuesta || !respuesta.success || !respuesta.datos) {
        alert(respuesta?.msg || 'No se pudo cargar el detalle de la factura.');
        return;
    }

    const f = respuesta.datos;
    document.getElementById('visorNumeroFacturaCliente').textContent = f.numero_factura;
    document.getElementById('contenedorDocumentoFacturaCliente').innerHTML = generarHtmlFactura(f);

    const seccionVisor = document.getElementById('seccionDetalleFacturaCliente');
    seccionVisor.classList.remove('oculto');
    seccionVisor.scrollIntoView({ behavior: 'smooth', block: 'start' });
}