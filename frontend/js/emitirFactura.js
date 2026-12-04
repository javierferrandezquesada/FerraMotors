// Controlador JS de la pantalla Emitir Factura (Oficina) - FerraMotors

const URL_FACTURAS_EMITIR_SW = '../../backend/endpoints/facturas_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion(['oficina', 'administrador']);
    if (!usuario) return;

    // El ID de la cita llega en la URL: emitirFactura.html?cita_id=7
    const citaId = new URLSearchParams(window.location.search).get('cita_id');
    if (!citaId) {
        window.location.href = 'facturasOficina.html';
        return;
    }

    await cargarPrevisualizacion(citaId);

    const formEmitir = document.getElementById('formularioEmitirFactura');
    if (formEmitir) {
        formEmitir.addEventListener('submit', (event) => {
            event.preventDefault();
            confirmarEmisionFactura();
        });
    }
});

async function cargarPrevisualizacion(citaId) {
    // Datos de cliente y vehículo: se buscan en el listado de intervenciones pendientes de facturar
    const pendientes = await peticionAPI(URL_FACTURAS_EMITIR_SW, { accion: 'citas_pendientes_facturar' });
    const cita = (pendientes?.datos || []).find((c) => Number(c.cita_id) === Number(citaId));
    if (!cita) {
        alert('Esta intervención no está pendiente de facturar.');
        window.location.href = 'facturasOficina.html';
        return;
    }

    const respuesta = await peticionAPI(URL_FACTURAS_EMITIR_SW, {
        accion: 'previsualizar',
        cita_id: citaId
    });

    if (!respuesta || !respuesta.success) {
        alert(respuesta?.msg || 'No se pudo calcular el desglose de la intervención.');
        window.location.href = 'facturasOficina.html';
        return;
    }

    const calc = respuesta.datos;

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
}

async function confirmarEmisionFactura() {
    const citaId = document.getElementById('emitir_cita_id').value;
    const estadoPago = document.getElementById('emitir_estado_pago').value;
    if (!citaId) return;

    const respuesta = await peticionAPI(URL_FACTURAS_EMITIR_SW, {
        accion: 'generar',
        cita_id: citaId,
        estado_pago: estadoPago
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        window.location.href = 'facturasOficina.html';
    } else {
        alert(respuesta?.msg || 'No se pudo emitir la factura.');
    }
}
