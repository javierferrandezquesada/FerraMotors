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
    document.getElementById('contadorFacturasCliente').textContent = facturas.length;
    renderizarTablaFacturasCliente(facturas);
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
                <button type="button" class="botonSecundario" onclick="window.location.href = 'verFactura.html?id=${f.id}'">Ver / Imprimir</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}
